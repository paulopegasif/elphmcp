<?php
/**
 * ELPHMCP_WPForms_Integration — unit tests.
 */

use PHPUnit\Framework\TestCase;

final class WpformsIntegrationTest extends TestCase {

	/** @var ELPHMCP_WPForms_Integration */
	private $adapter;

	protected function setUp(): void {
		elphmcp_test_reset();
		$this->adapter = new ELPHMCP_WPForms_Integration();
	}

	public function test_basic_properties(): void {
		$this->assertSame( 'wpforms', $this->adapter->id() );
		$this->assertSame( 'WPForms', $this->adapter->label() );
		$this->assertTrue( $this->adapter->is_active() );
	}

	public function test_registers_read_and_write_tools(): void {
		$this->adapter->register();
		$names = $this->adapter->get_ability_names();
		$this->assertCount( 2, $names );
		$this->assertContains( 'elphmcp/wpforms-read', $names );
		$this->assertContains( 'elphmcp/wpforms-write', $names );
	}

	public function test_op_list_forms(): void {
		$res = $this->adapter->op_list_forms();
		$this->assertTrue( $res['success'] );
		$this->assertIsArray( $res['forms'] );
	}
}
