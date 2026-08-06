<?php
/**
 * ELPHMCP_Memory_Injector — unit tests.
 */

use PHPUnit\Framework\TestCase;

final class MemoryInjectorTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
		$GLOBALS['elphmcp_test']['options'][ ELPHMCP_Module::OPTION_ACTIVE ] = array( 'memory' );
	}

	public function test_inject_memory_empty(): void {
		$context = ELPHMCP_Memory_Injector::inject_memory( '' );
		$this->assertSame( '', $context );
	}

	public function test_inject_memory_with_approved_entries(): void {
		$store = ELPHMCP_Memory_Store::instance();
		$store->add_guidance(
			array(
				'body'   => 'Do not use red color.',
				'type'   => 'guidance',
				'status' => 'publish',
			)
		);

		$context = ELPHMCP_Memory_Injector::inject_memory( 'Original Context' );
		$this->assertStringContainsString( 'Original Context', $context );
		$this->assertStringContainsString( '## Project memory', $context );
		$this->assertStringContainsString( 'Do not use red color.', $context );
	}
}
