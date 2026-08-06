<?php
/**
 * ELPHMCP_EssentialAddons_Integration — unit tests.
 */

use PHPUnit\Framework\TestCase;

final class EssentialAddonsIntegrationTest extends TestCase {

	/** @var ELPHMCP_EssentialAddons_Integration */
	private $adapter;

	protected function setUp(): void {
		elphmcp_test_reset();
		$this->adapter = new ELPHMCP_EssentialAddons_Integration();
	}

	public function test_basic_properties(): void {
		$this->assertSame( 'essential-addons', $this->adapter->id() );
		$this->assertSame( 'Essential Addons for Elementor', $this->adapter->label() );
		$this->assertSame( 'eael-', $this->adapter->prefix() );
	}

	public function test_registers_read_tool(): void {
		$this->adapter->register();
		$names = $this->adapter->get_ability_names();
		$this->assertCount( 1, $names );
		$this->assertContains( 'elphmcp/essential-addons-read', $names );
	}

	public function test_op_list_widgets(): void {
		$res = $this->adapter->op_list_widgets();
		$this->assertTrue( $res['success'] );
		$this->assertSame( 'eael-', $res['prefix'] );
	}
}
