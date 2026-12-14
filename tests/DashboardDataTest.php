<?php
/**
 * Tests for the activity rows shown on the Dashboard.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

require_once ELPHMCP_DIR . 'includes/admin/class-admin.php';

class DashboardDataTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
	}

	public function test_activity_is_newest_first_limited_and_includes_the_check_as_a_read(): void {
		$changes = array();
		for ( $i = 1; $i <= 8; $i++ ) {
			$changes[] = array( 'ts' => $i * 10, 'action' => 'write-file', 'target' => "f$i", 'rolled_back' => 7 === $i );
		}
		$check = array( 'post_id' => 5, 'tool' => 'check-responsive', 'time' => 75 );
		$rows  = ELPHMCP_Admin::recent_activity( $changes, $check, 3 );

		$this->assertSame( array( 'applied', 'read', 'reverted' ), array_column( $rows, 'state' ) );
		$this->assertSame( '(#5)', $rows[1]['target'] );

		$check['tool'] = 'auto-verify';
		$this->assertNotContains( 'read', array_column( ELPHMCP_Admin::recent_activity( $changes, $check, 3 ), 'state' ) );
	}
}
