<?php
/**
 * Project Memory as a module.
 *
 * Controls the runtime activation of the Project Memory CPT, injectors, and MCP tools.
 *
 * @package ELPHMCP
 * @since   3.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @since 3.7.0
 */
class ELPHMCP_Memory_Module extends ELPHMCP_Module {

	public function id(): string {
		return 'memory';
	}

	public function title(): string {
		return __( 'Project Memory', 'elphmcp' );
	}

	public function description(): string {
		return __( 'Remember site context across sessions. Allows agents to recall approved guidelines and record session rollups.', 'elphmcp' );
	}

	public function tier(): string {
		return 'pro';
	}

	public function default_active(): bool {
		return true;
	}

	public function register(): void {
		if ( class_exists( 'ELPHMCP_Memory_Injector' ) ) {
			ELPHMCP_Memory_Injector::init();
		}
	}

	public function render_settings(): void {
		// Module toggle is the whole control; settings are rendered in the dedicated sub-tab.
	}

	public function settings_url(): string {
		return admin_url( 'admin.php?page=' . ELPHMCP_Admin::PAGE_SLUG . '-memory' );
	}

	/**
	 * Static check to see if the module is active.
	 *
	 * @return bool
	 */
	public static function is_enabled(): bool {
		$active = (array) get_option( ELPHMCP_Module::OPTION_ACTIVE, array() );
		return in_array( 'memory', $active, true );
	}
}
