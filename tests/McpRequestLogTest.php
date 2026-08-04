<?php
/**
 * MCP request log (Bug report Issue 5).
 *
 * @package Aria
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../includes/class-mcp-request-log.php';

class McpRequestLogTest extends TestCase {

	protected function setUp(): void {
		Aria_MCP_Request_Log::clear();
		Aria_MCP_Request_Log::$debug_override = null;
	}

	protected function tearDown(): void {
		Aria_MCP_Request_Log::$debug_override = null;
	}

	public function test_record_appends_and_reads_back(): void {
		Aria_MCP_Request_Log::record( array( 'tool' => 'list-plugins', 'status' => '200', 'ms' => 42, 'req_id' => 'req_1' ) );
		$log = Aria_MCP_Request_Log::all();
		$this->assertCount( 1, $log );
		$this->assertSame( 'list-plugins', $log[0]['tool'] );
		$this->assertSame( 42, $log[0]['ms'] );
	}

	public function test_cap_drops_oldest(): void {
		for ( $i = 0; $i < Aria_MCP_Request_Log::MAX_COUNT + 5; $i++ ) {
			Aria_MCP_Request_Log::record( array( 'tool' => 't' . $i, 'status' => 'ok' ) );
		}
		$log = Aria_MCP_Request_Log::all();
		$this->assertCount( Aria_MCP_Request_Log::MAX_COUNT, $log );
		$this->assertSame( 't5', $log[0]['tool'], 'oldest 5 dropped' );
	}

	public function test_error_kept_only_under_debug(): void {
		Aria_MCP_Request_Log::$debug_override = false;
		Aria_MCP_Request_Log::record( array( 'tool' => 'x', 'status' => 'error', 'error' => 'boom' ) );
		$this->assertArrayNotHasKey( 'error', Aria_MCP_Request_Log::all()[0] );

		Aria_MCP_Request_Log::clear();
		Aria_MCP_Request_Log::$debug_override = true;
		Aria_MCP_Request_Log::record( array( 'tool' => 'x', 'status' => 'error', 'error' => 'boom' ) );
		$this->assertSame( 'boom', Aria_MCP_Request_Log::all()[0]['error'] );
	}
}
