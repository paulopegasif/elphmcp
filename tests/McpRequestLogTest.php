<?php
/**
 * MCP request log (Bug report Issue 5).
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../includes/class-mcp-request-log.php';

class McpRequestLogTest extends TestCase {

	protected function setUp(): void {
		ELPHMCP_MCP_Request_Log::clear();
		update_option( ELPHMCP_MCP_Request_Log::COUNTS_OPTION, array() );
		ELPHMCP_MCP_Request_Log::$debug_override = null;
	}

	protected function tearDown(): void {
		ELPHMCP_MCP_Request_Log::$debug_override = null;
	}

	public function test_record_appends_and_reads_back(): void {
		ELPHMCP_MCP_Request_Log::record( array( 'tool' => 'list-plugins', 'status' => '200', 'ms' => 42, 'req_id' => 'req_1' ) );
		$log = ELPHMCP_MCP_Request_Log::all();
		$this->assertCount( 1, $log );
		$this->assertSame( 'list-plugins', $log[0]['tool'] );
		$this->assertSame( 42, $log[0]['ms'] );
	}

	public function test_cap_drops_oldest(): void {
		for ( $i = 0; $i < ELPHMCP_MCP_Request_Log::MAX_COUNT + 5; $i++ ) {
			ELPHMCP_MCP_Request_Log::record( array( 'tool' => 't' . $i, 'status' => 'ok' ) );
		}
		$log = ELPHMCP_MCP_Request_Log::all();
		$this->assertCount( ELPHMCP_MCP_Request_Log::MAX_COUNT, $log );
		$this->assertSame( 't5', $log[0]['tool'], 'oldest 5 dropped' );
	}

	public function test_error_kept_only_under_debug(): void {
		ELPHMCP_MCP_Request_Log::$debug_override = false;
		ELPHMCP_MCP_Request_Log::record( array( 'tool' => 'x', 'status' => 'error', 'error' => 'boom' ) );
		$this->assertArrayNotHasKey( 'error', ELPHMCP_MCP_Request_Log::all()[0] );

		ELPHMCP_MCP_Request_Log::clear();
		ELPHMCP_MCP_Request_Log::$debug_override = true;
		ELPHMCP_MCP_Request_Log::record( array( 'tool' => 'x', 'status' => 'error', 'error' => 'boom' ) );
		$this->assertSame( 'boom', ELPHMCP_MCP_Request_Log::all()[0]['error'] );
	}

	// ---- Calls in the last 7 days ------------------------------------------

	/** Store counter state directly. */
	private function seed_counts( string $since, array $days ): void {
		update_option( ELPHMCP_MCP_Request_Log::COUNTS_OPTION, array( 'since' => strtotime( $since . ' UTC' ), 'days' => $days ) );
	}

	public function test_only_tool_calls_are_counted(): void {
		foreach ( array( 'elphmcp-list-pages', 'initialize', 'tools/list', 'ping', '', 'elphmcp-build-page' ) as $tool ) {
			ELPHMCP_MCP_Request_Log::record( array( 'tool' => $tool ) );
		}
		ELPHMCP_MCP_Request_Log::record( array( 'tool' => 'elphmcp-list-pages', 'status' => '401' ) );
		$this->assertSame( array( 'count' => 2, 'at_least' => false ), ELPHMCP_MCP_Request_Log::calls_last_week() );
	}

	public function test_clearing_the_log_does_not_lower_the_count(): void {
		ELPHMCP_MCP_Request_Log::record( array( 'tool' => 'elphmcp-list-pages' ) );
		ELPHMCP_MCP_Request_Log::record( array( 'tool' => 'elphmcp-list-pages' ) );
		ELPHMCP_MCP_Request_Log::clear();
		$this->assertSame( array( 'count' => 2, 'at_least' => true ), ELPHMCP_MCP_Request_Log::calls_last_week() );
	}

	public function test_the_counter_is_exact_once_it_covers_the_period(): void {
		$now = strtotime( '2026-03-20 15:00:00 UTC' );
		$this->seed_counts( '2026-03-13 23:00', array( '2026-03-13' => 900, '2026-03-14' => 5, '2026-03-20' => 300 ) );
		$this->assertSame( array( 'count' => 305, 'at_least' => false ), ELPHMCP_MCP_Request_Log::calls_last_week( $now ) );
	}

	public function test_after_an_upgrade_the_log_fills_in_for_the_young_counter(): void {
		$now = strtotime( '2026-03-20 15:00:00 UTC' );
		$this->seed_counts( '2026-03-20 14:00', array( '2026-03-20' => 1 ) );
		$row = array( 'ts' => $now - 3 * DAY_IN_SECONDS, 'tool' => 'elphmcp-list-pages' );

		update_option( ELPHMCP_MCP_Request_Log::OPTION, array_fill( 0, 40, $row ) );
		$this->assertSame( array( 'count' => 40, 'at_least' => false ), ELPHMCP_MCP_Request_Log::calls_last_week( $now ) );

		// Full, and not reaching back 7 days: a minimum.
		update_option( ELPHMCP_MCP_Request_Log::OPTION, array_fill( 0, ELPHMCP_MCP_Request_Log::MAX_COUNT, $row ) );
		$this->assertSame( array( 'count' => 100, 'at_least' => true ), ELPHMCP_MCP_Request_Log::calls_last_week( $now ) );
	}

	public function test_old_days_are_dropped(): void {
		$start = strtotime( '2026-03-01 12:00:00 UTC' );
		for ( $i = 0; $i < 12; $i++ ) {
			ELPHMCP_MCP_Request_Log::count_call( $start + $i * DAY_IN_SECONDS );
		}
		$days = get_option( ELPHMCP_MCP_Request_Log::COUNTS_OPTION )['days'];
		$this->assertCount( ELPHMCP_MCP_Request_Log::COUNT_DAYS, $days );
		$this->assertArrayHasKey( '2026-03-12', $days );
		$this->assertArrayNotHasKey( '2026-03-04', $days );
		$this->assertSame( 7, ELPHMCP_MCP_Request_Log::calls_last_week( $start + 11 * DAY_IN_SECONDS )['count'] );
	}

	public function test_a_corrupt_counter_never_breaks_recording(): void {
		foreach ( array( 'garbage', array( 'since' => 'x', 'days' => 'y' ), array( 'days' => array( '2026-03-01' => array() ) ) ) as $bad ) {
			update_option( ELPHMCP_MCP_Request_Log::COUNTS_OPTION, $bad );
			ELPHMCP_MCP_Request_Log::clear();
			ELPHMCP_MCP_Request_Log::record( array( 'tool' => 'elphmcp-list-pages' ) );
			$this->assertSame( 1, ELPHMCP_MCP_Request_Log::calls_last_week()['count'] );
		}
	}
}
