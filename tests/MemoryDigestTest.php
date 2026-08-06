<?php
/**
 * ELPHMCP_Memory_Digest — unit tests.
 */

use PHPUnit\Framework\TestCase;

final class MemoryDigestTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
	}

	public function test_generate_change_rollup_empty(): void {
		$res = ELPHMCP_Memory_Digest::generate_change_rollup( time() );
		$this->assertSame( 'No changes recorded in this window.', $res );
	}

	public function test_generate_change_rollup_with_entries(): void {
		if ( class_exists( 'ELPHMCP_Change_Log' ) ) {
			ELPHMCP_Change_Log::record(
				array(
					'domain'  => 'elementor',
					'action'  => 'edit',
					'target'  => 'Home Page',
					'summary' => 'Modified Home Page content',
				)
			);

			$res = ELPHMCP_Memory_Digest::generate_change_rollup( time() - 60 );
			$this->assertStringContainsString( '[ELEMENTOR]', $res );
			$this->assertStringContainsString( 'Home Page', $res );
		} else {
			$this->markTestSkipped( 'ELPHMCP_Change_Log not defined.' );
		}
	}
}
