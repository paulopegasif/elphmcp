<?php
/**
 * ELPHMCP_System_Kit_Abilities — tests system kit inspection and preset application tools.
 */

use PHPUnit\Framework\TestCase;

final class SystemKitAbilitiesTest extends TestCase {

	/** @var ELPHMCP_System_Kit_Abilities */
	private $abilities;

	protected function setUp(): void {
		elphmcp_test_reset();
		$this->abilities = new ELPHMCP_System_Kit_Abilities();
	}

	public function test_registers_three_abilities(): void {
		$this->abilities->register();
		$names = $this->abilities->get_ability_names();
		$this->assertCount( 3, $names );
		$this->assertContains( 'elphmcp/get-system-kit', $names );
		$this->assertContains( 'elphmcp/inspect-system-kit', $names );
		$this->assertContains( 'elphmcp/apply-system-kit-preset', $names );
	}

	public function test_group_ships_disabled(): void {
		$steps = ELPHMCP_Admin::default_disabled_tool_steps( array() );
		$this->abilities->register();
		$this->assertEqualsCanonicalizing( $this->abilities->get_ability_names(), $steps[27] );
	}

	public function test_can_manage_checks_capability(): void {
		$this->assertTrue( $this->abilities->can_manage() );
	}

	public function test_handle_get_system_kit_returns_graceful_response_without_elementor(): void {
		$res = $this->abilities->handle_get_system_kit();
		$this->assertIsArray( $res );
		$this->assertFalse( $res['success'] );
	}

	public function test_handle_inspect_system_kit_requires_key(): void {
		$res = $this->abilities->handle_inspect_system_kit( array() );
		$this->assertInstanceOf( WP_Error::class, $res );
	}
}
