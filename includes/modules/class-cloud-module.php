<?php
/**
 * ELPHMCP Cloud module (free, on by default). Boots the OAuth client admin flow.
 *
 * @package ELPHMCP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELPHMCP_Cloud_Module extends ELPHMCP_Module {
	public function id(): string {
		return 'cloud';
	}

	public function title(): string {
		return __( 'ELPHMCP Cloud', 'elphmcp' );
	}

	public function description(): string {
		return __( 'Connect this site to your ELPHMCP Cloud account to back up and sync your work.', 'elphmcp' );
	}

	public function tier(): string {
		return 'free';
	}

	public function default_active(): bool {
		return true;
	}

	public function register(): void {
		ELPHMCP_Cloud_Connect::init();
	}

	public function render_settings(): void {
		echo '<p>' . esc_html__( 'Connect or disconnect on the Connection tab.', 'elphmcp' ) . '</p>';
	}

	public function settings_url(): string {
		return admin_url( 'admin.php?page=elphmcp-connection#elphmcp-conn-main' );
	}

	/**
	 * Static gate for the Connection-tab card (runs before init:5).
	 *
	 * @return bool
	 */
	public static function is_enabled(): bool {
		$active = (array) get_option( ELPHMCP_Module::OPTION_ACTIVE, array() );
		return in_array( 'cloud', $active, true );
	}
}
