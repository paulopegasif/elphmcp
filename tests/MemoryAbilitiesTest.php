<?php
/**
 * ELPHMCP_Memory_Abilities — unit tests.
 */

use PHPUnit\Framework\TestCase;

final class MemoryAbilitiesTest extends TestCase {

	/** @var ELPHMCP_Memory_Abilities */
	private $abilities;

	protected function setUp(): void {
		elphmcp_test_reset();
		$this->abilities = new ELPHMCP_Memory_Abilities();
	}

	public function test_get_ability_names(): void {
		$names = $this->abilities->get_ability_names();
		$this->assertCount( 3, $names );
		$this->assertContains( 'elphmcp/recall', $names );
		$this->assertContains( 'elphmcp/remember', $names );
		$this->assertContains( 'elphmcp/save-session-summary', $names );
	}

	public function test_register_abilities(): void {
		$this->abilities->register();
		$this->assertTrue( isset( $GLOBALS['elphmcp_test']['abilities']['elphmcp/recall'] ) );
		$this->assertTrue( isset( $GLOBALS['elphmcp_test']['abilities']['elphmcp/remember'] ) );
		$this->assertTrue( isset( $GLOBALS['elphmcp_test']['abilities']['elphmcp/save-session-summary'] ) );
	}

	public function test_tool_recall_success(): void {
		$res = $this->abilities->tool_recall();
		$this->assertTrue( $res['success'] );
		$this->assertIsArray( $res['guidance'] );
		$this->assertIsArray( $res['sessions'] );
	}

	public function test_tool_remember_success(): void {
		$res = $this->abilities->tool_remember( array( 'body' => 'Remember this rule' ) );
		$this->assertTrue( $res['success'] );
		$this->assertSame( 'pending', $res['status'] );
	}

	public function test_tool_save_session_summary_success(): void {
		$res = $this->abilities->tool_save_session_summary( array( 'summary' => 'Session was productive' ) );
		$this->assertTrue( $res['success'] );
	}
}
