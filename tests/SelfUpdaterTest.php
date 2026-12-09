<?php
/**
 * Tests for the self-updater's decisions.
 *
 * The install itself is core's Plugin_Upgrader; what is ours is deciding when
 * to run it. Getting that wrong either never updates (the reason this exists:
 * hosts disable WordPress's auto-updater) or races core's updater on the same
 * folder.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

require_once ELPHMCP_DIR . 'includes/class-self-updater.php';

class SelfUpdaterTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
	}

	private function release( string $version, string $package = 'https://example.test/elphmcp.zip' ): array {
		return array( 'version' => $version, 'package' => $package );
	}

	public function test_updates_when_a_newer_stable_release_exists(): void {
		$this->assertTrue( ELPHMCP_Self_Updater::should_update( $this->release( '0.1.3' ), '0.1.2', false ) );
	}

	public function test_a_dev_build_updates_to_the_same_stable_number(): void {
		$this->assertTrue( ELPHMCP_Self_Updater::should_update( $this->release( '0.1.2' ), '0.1.2-dev', false ) );
	}

	public function test_no_update_when_current_or_older(): void {
		$this->assertFalse( ELPHMCP_Self_Updater::should_update( $this->release( '0.1.2' ), '0.1.2', false ) );
		$this->assertFalse( ELPHMCP_Self_Updater::should_update( $this->release( '0.1.1' ), '0.1.2', false ) );
	}

	public function test_no_update_without_a_release_or_package(): void {
		$this->assertFalse( ELPHMCP_Self_Updater::should_update( null, '0.1.2', false ) );
		$this->assertFalse( ELPHMCP_Self_Updater::should_update( $this->release( '0.1.3', '' ), '0.1.2', false ) );
	}

	public function test_steps_aside_when_core_will_update_it(): void {
		$this->assertFalse( ELPHMCP_Self_Updater::should_update( $this->release( '0.1.3' ), '0.1.2', true ) );
	}

	public function test_enabled_by_default_and_follows_the_option(): void {
		$this->assertTrue( ELPHMCP_Self_Updater::is_enabled() );

		update_option( ELPHMCP_Self_Updater::OPTION, '0' );
		$this->assertFalse( ELPHMCP_Self_Updater::is_enabled() );

		update_option( ELPHMCP_Self_Updater::OPTION, '1' );
		$this->assertTrue( ELPHMCP_Self_Updater::is_enabled() );
	}
}
