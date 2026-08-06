<?php
/**
 * ELPHMCP_UAE_Integration — unit tests.
 */

use PHPUnit\Framework\TestCase;

final class UaeIntegrationTest extends TestCase {

	/** @var ELPHMCP_UAE_Integration */
	private $adapter;

	protected function setUp(): void {
		elphmcp_test_reset();
		$this->adapter = new ELPHMCP_UAE_Integration();
	}

	public function test_basic_properties(): void {
		$this->assertSame( 'uae', $this->adapter->id() );
		$this->assertSame( 'Ultimate Addons for Elementor', $this->adapter->label() );
		$this->assertSame( 'uael-', $this->adapter->prefix() );
	}

	public function test_registers_read_and_write_tools_when_templates_available(): void {
		$this->adapter->register();
		$names = $this->adapter->get_ability_names();
		$this->assertContains( 'elphmcp/uae-read', $names );
		if ( $this->adapter->templates_available() ) {
			$this->assertContains( 'elphmcp/uae-write', $names );
		}
	}

	public function test_op_list_widgets(): void {
		$res = $this->adapter->op_list_widgets();
		$this->assertTrue( $res['success'] );
		$this->assertSame( 'uael-', $res['prefix'] );
	}
}
