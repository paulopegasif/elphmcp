<?php
/**
 * Tests for the filesystem guard: confinement to the WordPress root (traversal,
 * symlinks, null bytes), secret files, the write gate and backup names.
 *
 * Uses a real temporary directory, since confinement is about what realpath()
 * resolves, not about strings.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

require_once ELPHMCP_DIR . 'includes/class-filesystem-guard.php';

class FilesystemGuardTest extends TestCase {

	private string $base;
	private string $root;
	private string $outside;

	protected function setUp(): void {
		elphmcp_test_reset();
		$this->base    = realpath( sys_get_temp_dir() ) . '/elphmcp-fsguard-' . bin2hex( random_bytes( 4 ) );
		$this->root    = $this->base . '/wp';
		$this->outside = $this->base . '/outside';
		mkdir( $this->root . '/wp-content/uploads', 0777, true );
		mkdir( $this->outside, 0777, true );
		file_put_contents( $this->root . '/index.php', '<?php' );
		file_put_contents( $this->outside . '/secret.txt', 'secret' );
	}

	protected function tearDown(): void {
		$it = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $this->base, FilesystemIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $it as $f ) {
			( $f->isDir() && ! $f->isLink() ) ? rmdir( $f->getPathname() ) : unlink( $f->getPathname() );
		}
		rmdir( $this->base );
	}

	private function resolve( string $path ) {
		return ELPHMCP_Filesystem_Guard::resolve_path( $path, $this->root );
	}

	private function code( $r ): string {
		return is_wp_error( $r ) ? $r->get_error_code() : 'ok';
	}

	public function test_paths_inside_the_root_resolve(): void {
		$this->assertSame( $this->root . '/index.php', $this->resolve( 'index.php' ) );
		$this->assertSame( $this->root . '/index.php', $this->resolve( $this->root . '/index.php' ), 'absolute path inside' );
		$this->assertSame( $this->root . '/wp-content/new.txt', $this->resolve( 'wp-content/new.txt' ), 'a file to be created' );
		$this->assertSame( $this->root . '/index.php', $this->resolve( 'wp-content/../index.php' ) );
		$this->assertSame( $this->root, $this->resolve( '.' ) );
	}

	public function test_traversal_and_absolute_paths_outside_are_refused(): void {
		$this->assertSame( 'outside_root', $this->code( $this->resolve( '../outside/secret.txt' ) ) );
		$this->assertSame( 'outside_root', $this->code( $this->resolve( 'wp-content/../../outside/secret.txt' ) ) );
		$this->assertSame( 'outside_root', $this->code( $this->resolve( $this->outside . '/secret.txt' ) ) );
		$this->assertSame( 'outside_root', $this->code( $this->resolve( '../outside/new.txt' ) ), 'creating outside' );
		$this->assertSame( 'outside_root', $this->code( $this->resolve( '..' ) ) );
	}

	public function test_a_sibling_folder_sharing_the_prefix_is_outside(): void {
		mkdir( $this->base . '/wp-old' );
		file_put_contents( $this->base . '/wp-old/x.txt', 'x' );
		$this->assertSame( 'outside_root', $this->code( $this->resolve( $this->base . '/wp-old/x.txt' ) ) );
	}

	public function test_invalid_and_missing_parents_are_refused(): void {
		$this->assertSame( 'invalid_path', $this->code( $this->resolve( '' ) ) );
		$this->assertSame( 'invalid_path', $this->code( $this->resolve( "index.php\0.txt" ) ) );
		$this->assertSame( 'parent_missing', $this->code( $this->resolve( 'no/such/dir/file.txt' ) ) );
	}

	public function test_symlinks_are_judged_by_where_they_point(): void {
		symlink( $this->outside, $this->root . '/wp-content/link-dir' );
		symlink( $this->outside . '/secret.txt', $this->root . '/wp-content/link-file.txt' );
		symlink( $this->outside . '/not-yet.txt', $this->root . '/wp-content/dangling.txt' );
		symlink( $this->root . '/index.php', $this->root . '/wp-content/inside-link.php' );

		$this->assertSame( 'outside_root', $this->code( $this->resolve( 'wp-content/link-dir/secret.txt' ) ) );
		$this->assertSame( 'outside_root', $this->code( $this->resolve( 'wp-content/link-dir/new.txt' ) ), 'create through a linked folder' );
		$this->assertSame( 'outside_root', $this->code( $this->resolve( 'wp-content/link-file.txt' ) ) );
		// realpath() fails on a dangling link, but writing to it would create the target outside.
		$this->assertSame( 'outside_root', $this->code( $this->resolve( 'wp-content/dangling.txt' ) ) );
		$this->assertSame( $this->root . '/index.php', $this->resolve( 'wp-content/inside-link.php' ) );
	}

	public function test_secret_files_and_their_copies_are_unreadable(): void {
		foreach ( array(
			'wp-config.php', 'WP-CONFIG.PHP', 'wp-config.php.bak', 'wp-config.php~', 'wp-config.old',
			'wp-config-local.php', 'wp-config-sample.php', '.env', '.env.production', '.htpasswd',
			'auth.json', '.netrc', 'id_rsa', 'id_ed25519', '.git/config', 'wp-content/plugins/x/.git/HEAD',
		) as $f ) {
			$this->assertTrue( ELPHMCP_Filesystem_Guard::is_read_protected( $this->root . '/' . $f ), $f );
		}
		foreach ( array( '.htaccess', 'index.php', 'wp-content/themes/x/style.css', 'environment.php', '.gitignore' ) as $f ) {
			$this->assertFalse( ELPHMCP_Filesystem_Guard::is_read_protected( $this->root . '/' . $f ), $f );
		}
	}

	public function test_core_config_files_are_write_protected_and_filterable(): void {
		$this->assertTrue( ELPHMCP_Filesystem_Guard::is_protected( $this->root . '/wp-config.php' ) );
		$this->assertTrue( ELPHMCP_Filesystem_Guard::is_protected( $this->root . '/sub/.HTACCESS' ) );
		$this->assertFalse( ELPHMCP_Filesystem_Guard::is_protected( $this->root . '/index.php' ) );
		add_filter( 'elphmcp_fs_protected_paths', static fn( $p ) => array_merge( $p, array( 'index.php' ) ) );
		$this->assertTrue( ELPHMCP_Filesystem_Guard::is_protected( $this->root . '/index.php' ) );
	}

	public function test_writes_need_the_capability_and_file_editing_on(): void {
		$this->assertTrue( ELPHMCP_Filesystem_Guard::check_writes( true, false ) );
		$this->assertInstanceOf( WP_Error::class, ELPHMCP_Filesystem_Guard::check_writes( false, false ) );
		$this->assertInstanceOf( WP_Error::class, ELPHMCP_Filesystem_Guard::check_writes( true, true ) );
		$this->assertInstanceOf( WP_Error::class, ELPHMCP_Filesystem_Guard::check_writes( false, true ) );
	}

	public function test_backup_names_are_flat_and_safe(): void {
		$this->assertSame( '20261214-120000-wp-content-themes-x-functions.php', ELPHMCP_Filesystem_Guard::backup_name( '/wp-content/themes/x/functions.php', '20261214-120000' ) );
		$this->assertSame( 'T-..-..-etc-passwd', ELPHMCP_Filesystem_Guard::backup_name( '../../etc/passwd', 'T' ) );
		$this->assertSame( 'T-a-b-c.txt', ELPHMCP_Filesystem_Guard::backup_name( 'a b\\c.txt', 'T' ) );
		$this->assertStringNotContainsString( '/', ELPHMCP_Filesystem_Guard::backup_name( '../../etc/passwd', 'T' ) );
	}

	public function test_binary_content_is_not_treated_as_text(): void {
		$this->assertTrue( ELPHMCP_Filesystem_Guard::is_utf8( '' ) );
		$this->assertTrue( ELPHMCP_Filesystem_Guard::is_utf8( "Olá, situação\n" ) );
		$this->assertFalse( ELPHMCP_Filesystem_Guard::is_utf8( "PK\x03\x04\0\0" ) );
		$this->assertFalse( ELPHMCP_Filesystem_Guard::is_utf8( "\xff\xfe" ) );
	}
}
