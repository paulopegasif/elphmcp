<?php
/**
 * Tests for the 0.1.12 security hardening: per-post access on every tool,
 * disabled tools on every route, the SQL guard, secret files, the snippet
 * validator, and OAuth registration bounds.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

require_once ELPHMCP_DIR . 'includes/class-schema-compat.php';
require_once ELPHMCP_DIR . 'includes/class-post-authorization.php';
require_once ELPHMCP_DIR . 'includes/class-elementor-kses.php';
require_once ELPHMCP_DIR . 'includes/sql/class-sql-lexer.php';
require_once ELPHMCP_DIR . 'includes/sql/class-sql-policy.php';
require_once ELPHMCP_DIR . 'includes/class-database-guard.php';
require_once ELPHMCP_DIR . 'includes/class-filesystem-guard.php';
require_once ELPHMCP_DIR . 'includes/class-php-snippet-validator.php';
require_once ELPHMCP_DIR . 'includes/oauth/class-oauth-clients.php';

class SecurityHardeningTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
		// Post 7 belongs to someone else; 99 does not exist.
		ELPHMCP_Post_Read_Access::use_checker( static fn( $id ) => 99 === $id ? null : 7 !== $id );
		ELPHMCP_Post_Read_Access::use_editor( static fn( $kind, $id ) => 99 === $id ? null : 7 !== $id );
	}

	protected function tearDown(): void {
		ELPHMCP_Post_Read_Access::use_checker( null );
		ELPHMCP_Post_Read_Access::use_editor( null );
		ELPHMCP_Elementor_Kses::use_kses( null );
		elphmcp_test_reset();
	}

	/** Runs a tool body through the shared wrapper. */
	private function call( string $name, bool $readonly, array $input ) {
		$wrap = new ReflectionMethod( 'ELPHMCP_Schema_Compat', 'wrap_execute_callback' );
		return $wrap->invoke( null, static fn() => array( 'ran' => true ), $name, $readonly )( $input );
	}

	public function test_tools_refuse_posts_the_user_may_not_open(): void {
		$this->assertSame( 'cannot_read_post', $this->call( 'elphmcp/get-post', true, array( 'post_id' => 7 ) )->get_error_code() );
		$this->assertSame( 'cannot_edit_post', $this->call( 'elphmcp/x', false, array( 'post_id' => 7 ) )->get_error_code() );
		$this->assertSame( 'cannot_edit_term', $this->call( 'elphmcp/x', false, array( 'term_id' => 7 ) )->get_error_code() );
		// The tools read absint(), so a negative id names the same post.
		$this->assertSame( 'cannot_read_post', $this->call( 'elphmcp/get-post', true, array( 'post_id' => -7 ) )->get_error_code() );
		// A dispatcher's inner arguments count too.
		$this->assertSame( 'cannot_edit_post', $this->call( 'elphmcp/seo-write', false, array( 'arguments' => array( 'post_id' => '7' ) ) )->get_error_code() );
	}

	public function test_allowed_and_missing_posts_reach_the_tool(): void {
		$this->assertSame( array( 'ran' => true ), $this->call( 'elphmcp/get-post', true, array( 'post_id' => 5 ) ) );
		$this->assertSame( array( 'ran' => true ), $this->call( 'elphmcp/get-post', true, array( 'post_id' => 99 ) ) );
		// call-tool leaves the check to the inner tool, which knows if it reads or writes.
		$this->assertSame( array( 'ran' => true ), $this->call( 'elphmcp/call-tool', false, array( 'arguments' => array( 'post_id' => 7 ) ) ) );
	}

	public function test_a_disabled_tool_never_runs(): void {
		update_option( 'elphmcp_disabled_tools', array( 'elphmcp/write-file' ) );
		$this->assertSame( 'tool_disabled', $this->call( 'elphmcp/write-file', false, array() )->get_error_code() );
		$this->assertSame( array( 'ran' => true ), $this->call( 'elphmcp/read-file', true, array() ) );
	}

	public function test_elementor_data_is_filtered_without_unfiltered_html(): void {
		ELPHMCP_Elementor_Kses::use_kses( static fn( $s ) => strip_tags( $s ) );
		$data = array( array( 'settings' => array( 'html' => '<script>x</script>', 'size' => 3 ) ) );
		$this->assertSame( array( array( 'settings' => array( 'html' => 'x', 'size' => 3 ) ) ), ELPHMCP_Elementor_Kses::filter( $data ) );
		$GLOBALS['elphmcp_test']['caps'][] = 'unfiltered_html';
		$this->assertSame( $data, ELPHMCP_Elementor_Kses::filter( $data ) );
	}

	/** @dataProvider rejected_sql */
	public function test_sql_guard_rejects( string $sql ): void {
		$this->assertInstanceOf( WP_Error::class, ELPHMCP_Database_Guard::is_read_only_sql( $sql ) );
	}

	public static function rejected_sql(): array {
		return array(
			array( 'DELETE FROM wp_posts' ),
			array( 'SELECT 1; DROP TABLE wp_posts' ),
			array( 'SELECT SLEEP(10)' ),
			array( "SELECT 1 INTO OUTFILE '/tmp/x'" ),
			array( 'SELECT @a := 1' ),
			array( 'SELECT 1 /*!50000 + 1 */' ),
		);
	}

	public function test_sql_guard_protects_secret_tables_and_allows_normal_reads(): void {
		$t = array( 'wp_users', 'wp_usermeta' );
		$this->assertTrue( ELPHMCP_Database_Guard::query_touches_tables( 'SELECT user_pass FROM `wp_users`', $t ) );
		$this->assertTrue( ELPHMCP_Database_Guard::query_touches_tables( 'SELECT * FROM wp_posts p JOIN WP_USERS u ON u.ID=p.post_author', $t ) );
		$this->assertFalse( ELPHMCP_Database_Guard::query_touches_tables( "SELECT * FROM wp_posts WHERE post_title = 'wp_users'", $t ) );
		$this->assertTrue( ELPHMCP_Database_Guard::references_system_schema( 'SELECT * FROM mysql.user' ) );
		$this->assertTrue( ELPHMCP_Database_Guard::is_read_only_sql( "SELECT ID FROM wp_posts WHERE post_title LIKE '%delete%' ORDER BY ID" ) );
	}

	public function test_sql_rows_are_bounded_in_the_database(): void {
		$this->assertSame( "SELECT 1 FROM t\n LIMIT 11", ELPHMCP_Database_Guard::bound_sql( 'SELECT 1 FROM t;', 11 ) );
		$this->assertSame( 'SELECT 1 FROM t LIMIT 5', ELPHMCP_Database_Guard::bound_sql( 'SELECT 1 FROM t LIMIT 5', 11 ) );
		$this->assertInstanceOf( WP_Error::class, ELPHMCP_Database_Guard::bound_sql( 'SELECT 1 FROM t LIMIT 5000', 11 ) );
	}

	public function test_secret_files_are_not_readable(): void {
		foreach ( array( 'wp-config.php', 'wp-config.php.bak', '.env', '.env.local', '.git/config', 'sub/auth.json' ) as $f ) {
			$this->assertTrue( ELPHMCP_Filesystem_Guard::is_read_protected( '/srv/wp/' . $f ), $f );
		}
		foreach ( array( '.htaccess', 'index.php', 'wp-content/themes/x/style.css' ) as $f ) {
			$this->assertFalse( ELPHMCP_Filesystem_Guard::is_read_protected( '/srv/wp/' . $f ), $f );
		}
	}

	public function test_backups_are_private_and_never_copied_again(): void {
		$dir = ELPHMCP_Filesystem_Guard::backup_dir();
		$this->assertMatchesRegularExpression( '#/elphmcp-fs-backups-[0-9a-f]{20}$#', $dir );
		wp_mkdir_p( ABSPATH );
		$file = ABSPATH . 'elphmcp-hardening.php';
		file_put_contents( $file, 'x' );
		$copy = ELPHMCP_Filesystem_Guard::backup( $file );
		$this->assertIsString( $copy );
		$this->assertStringEndsWith( '.php.bak', $copy );
		$this->assertFileExists( $dir . '/.htaccess' );
		$this->assertSame( '', ELPHMCP_Filesystem_Guard::backup( $copy ) );
		// A path stored before the move resolves by name.
		$this->assertSame( $copy, ELPHMCP_Filesystem_Guard::locate_backup( '/old/uploads/' . basename( $copy, '.bak' ) ) );
		unlink( $copy );
		unlink( $file );
	}

	public function test_snippet_validator_catches_indirect_calls(): void {
		$fn = 'sys' . 'tem';
		foreach ( array( "\\$fn( 'id' );", "array_map( '$fn', array( 'id' ) );" ) as $code ) {
			$report = ELPHMCP_PHP_Snippet_Validator::validate( $code );
			$this->assertContains( 'critical', array_column( $report['findings'], 'severity' ), $code );
		}
	}

	public function test_oauth_registration_is_bounded(): void {
		$uri = 'https://app.example/cb';
		$ok  = ELPHMCP_OAuth_Clients::validate_registration( array( 'client_name' => str_repeat( 'a', 500 ), 'redirect_uris' => array( $uri ) ) );
		$this->assertSame( 191, strlen( $ok['client_name'] ) );
		$this->assertInstanceOf( WP_Error::class, ELPHMCP_OAuth_Clients::validate_registration( array( 'redirect_uris' => array_fill( 0, 11, $uri ) ) ) );
		$this->assertInstanceOf( WP_Error::class, ELPHMCP_OAuth_Clients::validate_registration( array( 'redirect_uris' => array( $uri . str_repeat( 'a', 600 ) ) ) ) );
	}
}
