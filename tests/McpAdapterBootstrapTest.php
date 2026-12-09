<?php
/**
 * Version-aware claiming of the WP\MCP namespace.
 *
 * Regression guard: when the bundled adapter was older than the one Elementor
 * 4.4 ships, prepending ours unconditionally sheared the namespace and every
 * REST request fataled. The resolver must step aside for a newer copy.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

require_once ELPHMCP_DIR . 'includes/class-mcp-adapter-bootstrap.php';

class McpAdapterBootstrapTest extends TestCase {

	/** @var string[] */
	private $tmp = array();

	protected function setUp(): void {
		if ( class_exists( 'WP\\MCP\\Core\\McpAdapter', false ) ) {
			$this->markTestSkipped( 'An adapter class is already declared in this process.' );
		}
	}

	protected function tearDown(): void {
		unset( $GLOBALS['jetpack_autoloader_loader'] );
		spl_autoload_unregister( array( 'ELPHMCP_Adapter_Bootstrap', 'autoload_bundled' ) );
		foreach ( $this->tmp as $file ) {
			@unlink( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
	}

	public function test_bundled_version_constant_matches_vendored_adapter(): void {
		$file = ELPHMCP_DIR . 'vendor/wordpress/mcp-adapter/includes/Core/McpAdapter.php';
		$this->assertSame( ELPHMCP_Adapter_Bootstrap::BUNDLED_VERSION, ELPHMCP_Adapter_Bootstrap::read_adapter_version( $file ) );
	}

	public function test_claims_namespace_when_no_other_copy_exists(): void {
		ELPHMCP_Adapter_Bootstrap::preload_bundled_namespace();
		$this->assertTrue( $this->is_registered() );
	}

	public function test_steps_aside_for_a_newer_jetpack_managed_copy(): void {
		$this->fake_jetpack_copy( '99.0.0' );
		ELPHMCP_Adapter_Bootstrap::preload_bundled_namespace();
		$this->assertFalse( $this->is_registered(), 'A newer copy must win; forcing ours shears the namespace.' );
	}

	public function test_claims_namespace_over_an_older_jetpack_managed_copy(): void {
		$this->fake_jetpack_copy( '0.1.0' );
		ELPHMCP_Adapter_Bootstrap::preload_bundled_namespace();
		$this->assertTrue( $this->is_registered() );
	}

	public function test_a_previous_claim_is_withdrawn_once_a_newer_copy_appears(): void {
		ELPHMCP_Adapter_Bootstrap::preload_bundled_namespace();
		$this->assertTrue( $this->is_registered() );

		$this->fake_jetpack_copy( '99.0.0' );
		ELPHMCP_Adapter_Bootstrap::preload_bundled_namespace();
		$this->assertFalse( $this->is_registered() );
	}

	public function test_read_adapter_version_handles_unreadable_files(): void {
		$this->assertSame( '', ELPHMCP_Adapter_Bootstrap::read_adapter_version( '/nonexistent/McpAdapter.php' ) );
	}

	private function fake_jetpack_copy( string $version ): void {
		$file = tempnam( sys_get_temp_dir(), 'mcpadapter' );
		file_put_contents( $file, "<?php\nnamespace WP\\MCP\\Core;\nclass McpAdapter { public const VERSION = '{$version}'; }\n" );
		$this->tmp[] = $file;

		$GLOBALS['jetpack_autoloader_loader'] = new class( $file ) {
			private $file;
			public function __construct( string $file ) {
				$this->file = $file;
			}
			public function find_class_file( $class_name ) {
				return 'WP\\MCP\\Core\\McpAdapter' === $class_name ? $this->file : null;
			}
		};
	}

	private function is_registered(): bool {
		foreach ( spl_autoload_functions() as $fn ) {
			if ( is_array( $fn ) && 'ELPHMCP_Adapter_Bootstrap' === $fn[0] && 'autoload_bundled' === $fn[1] ) {
				return true;
			}
		}
		return false;
	}
}
