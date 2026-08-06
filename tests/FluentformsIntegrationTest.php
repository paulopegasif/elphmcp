<?php
/**
 * ELPHMCP_FluentForms_Integration — unit tests.
 */

use PHPUnit\Framework\TestCase;

final class FluentformsIntegrationTest extends TestCase {

	/** @var ELPHMCP_FluentForms_Integration */
	private $adapter;

	protected function setUp(): void {
		elphmcp_test_reset();
		$this->adapter = new ELPHMCP_FluentForms_Integration();
	}

	public function test_basic_properties(): void {
		$this->assertSame( 'fluentforms', $this->adapter->id() );
		$this->assertSame( 'Fluent Forms', $this->adapter->label() );
	}

	public function test_registers_read_and_write_tools(): void {
		$this->adapter->register();
		$names = $this->adapter->get_ability_names();
		$this->assertCount( 2, $names );
		$this->assertContains( 'elphmcp/fluentforms-read', $names );
		$this->assertContains( 'elphmcp/fluentforms-write', $names );
	}

	public function test_op_list_forms(): void {
		$res = $this->adapter->op_list_forms();
		$this->assertTrue( $res['success'] );
	}
}
