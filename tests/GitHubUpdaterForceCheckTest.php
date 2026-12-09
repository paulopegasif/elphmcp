<?php
/**
 * "Check again" on Dashboard -> Updates must not be answered from the 6-hour
 * release cache, or a release published minutes ago stays invisible.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

if ( ! defined( 'ELPHMCP_BASENAME' ) ) {
	define( 'ELPHMCP_BASENAME', 'elphmcp/elphmcp.php' );
}

require_once ELPHMCP_DIR . 'includes/class-github-updater.php';

class GitHubUpdaterForceCheckTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
		$GLOBALS['elphmcp_test']['caps'][] = 'update_plugins';
		set_transient( ELPHMCP_GitHub_Updater::TRANSIENT, array( 'version' => '0.1.2' ) );
	}

	protected function tearDown(): void {
		unset( $_GET['force-check'] );
	}

	public function test_force_check_drops_the_cached_release(): void {
		$_GET['force-check'] = '1';
		( new ELPHMCP_GitHub_Updater() )->flush_on_force_check();

		$this->assertFalse( get_transient( ELPHMCP_GitHub_Updater::TRANSIENT ) );
	}

	public function test_a_plain_visit_keeps_the_cache(): void {
		( new ELPHMCP_GitHub_Updater() )->flush_on_force_check();

		$this->assertSame( array( 'version' => '0.1.2' ), get_transient( ELPHMCP_GitHub_Updater::TRANSIENT ) );
	}

	public function test_users_who_cannot_update_plugins_keep_the_cache(): void {
		$GLOBALS['elphmcp_test']['caps'] = array( 'edit_posts' );
		$_GET['force-check']             = '1';
		( new ELPHMCP_GitHub_Updater() )->flush_on_force_check();

		$this->assertSame( array( 'version' => '0.1.2' ), get_transient( ELPHMCP_GitHub_Updater::TRANSIENT ) );
	}
}
