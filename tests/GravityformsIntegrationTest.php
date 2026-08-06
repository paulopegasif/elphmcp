<?php
/**
 * ELPHMCP_GravityForms_Integration — unit tests.
 */

use PHPUnit\Framework\TestCase;

final class GravityformsIntegrationTest extends TestCase {

	/** @var ELPHMCP_GravityForms_Integration */
	private $adapter;

	protected function setUp(): void {
		elphmcp_test_reset();
		$this->adapter = new ELPHMCP_GravityForms_Integration();
	}

	public function test_basic_properties(): void {
		$this->assertSame( 'gravityforms', $this->adapter->id() );
		$this->assertSame( 'Gravity Forms', $this->adapter->label() );
	}

	public function test_registers_read_and_write_tools(): void {
		$this->adapter->register();
		$names = $this->adapter->get_ability_names();
		$this->assertCount( 2, $names );
		$this->assertContains( 'elphmcp/gravityforms-read', $names );
		$this->assertContains( 'elphmcp/gravityforms-write', $names );
	}

	public function test_op_list_forms(): void {
		$res = $this->adapter->op_list_forms();
		$this->assertTrue( $res['success'] );
	}
}
