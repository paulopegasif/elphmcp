<?php
/**
 * Aria Cloud module (free, on by default). Boots the OAuth client admin flow.
 *
 * @package Aria
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Aria_Cloud_Module extends Aria_Module {
	public function id(): string {
		return 'cloud';
	}

	public function title(): string {
		return __( 'Aria Cloud', 'aria' );
	}

	public function description(): string {
		return __( 'Connect this site to your Aria Cloud account to back up and sync your work.', 'aria' );
	}

	public function tier(): string {
		return 'free';
	}

	public function default_active(): bool {
		return true;
	}

	public function register(): void {
		Aria_Cloud_Connect::init();
	}

	public function render_settings(): void {
		echo '<p>' . esc_html__( 'Connect or disconnect on the Connection tab.', 'aria' ) . '</p>';
	}

	public function settings_url(): string {
		return admin_url( 'admin.php?page=aria-connection#aria-conn-main' );
	}

	/**
	 * Static gate for the Connection-tab card (runs before init:5).
	 *
	 * @return bool
	 */
	public static function is_enabled(): bool {
		$active = (array) get_option( Aria_Module::OPTION_ACTIVE, array() );
		return in_array( 'cloud', $active, true );
	}
}
