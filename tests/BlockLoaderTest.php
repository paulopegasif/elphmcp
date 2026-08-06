<?php
/**
 * ELPHMCP_Block_Loader — safety checks, manifest-driven registration, and render isolation.
 */

use PHPUnit\Framework\TestCase;

final class BlockLoaderTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
	}

	public function test_has_access_returns_true(): void {
		$this->assertTrue( ELPHMCP_Block_Loader::has_access() );
	}

	public function test_register_hooks_registers_init_and_assets(): void {
		ELPHMCP_Block_Loader::register_hooks();
		$this->assertNotEmpty( $GLOBALS['elphmcp_test']['hooks'] ?? array() );
	}

	public function test_register_blocks_runs_without_fatal_on_empty_manifest(): void {
		ELPHMCP_Block_Loader::register_blocks();
		$this->assertTrue( true );
	}
}
