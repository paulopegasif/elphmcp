<?php
/**
 * ELPHMCP_Memory_Module — unit tests.
 */

use PHPUnit\Framework\TestCase;

final class MemoryModuleTest extends TestCase {

	/** @var ELPHMCP_Memory_Module */
	private $module;

	protected function setUp(): void {
		elphmcp_test_reset();
		$this->module = new ELPHMCP_Memory_Module();
	}

	public function test_basic_properties(): void {
		$this->assertSame( 'memory', $this->module->id() );
		$this->assertSame( 'Project Memory', $this->module->title() );
		$this->assertSame( 'pro', $this->module->tier() );
		$this->assertTrue( $this->module->default_active() );
	}

	public function test_is_enabled(): void {
		$GLOBALS['elphmcp_test']['options'][ ELPHMCP_Module::OPTION_ACTIVE ] = array();
		$this->assertFalse( ELPHMCP_Memory_Module::is_enabled() );

		$GLOBALS['elphmcp_test']['options'][ ELPHMCP_Module::OPTION_ACTIVE ][] = 'memory';
		$this->assertTrue( ELPHMCP_Memory_Module::is_enabled() );
	}
}
