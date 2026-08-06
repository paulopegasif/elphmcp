<?php
/**
 * ELPHMCP_PremiumAddons_Integration — unit tests.
 */

use PHPUnit\Framework\TestCase;

final class PremiumAddonsIntegrationTest extends TestCase {

	/** @var ELPHMCP_PremiumAddons_Integration */
	private $adapter;

	protected function setUp(): void {
		elphmcp_test_reset();
		$this->adapter = new ELPHMCP_PremiumAddons_Integration();
	}

	public function test_basic_properties(): void {
		$this->assertSame( 'premium-addons', $this->adapter->id() );
		$this->assertSame( 'Premium Addons for Elementor', $this->adapter->label() );
		$this->assertSame( 'premium-', $this->adapter->prefix() );
	}

	public function test_registers_read_tool(): void {
		$this->adapter->register();
		$names = $this->adapter->get_ability_names();
		$this->assertCount( 1, $names );
		$this->assertContains( 'elphmcp/premium-addons-read', $names );
	}

	public function test_op_list_widgets(): void {
		$res = $this->adapter->op_list_widgets();
		$this->assertTrue( $res['success'] );
		$this->assertSame( 'premium-', $res['prefix'] );
	}
}
