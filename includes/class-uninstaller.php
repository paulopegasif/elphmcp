<?php
/**
 * Uninstall cleanup.
 *
 * Called from uninstall.php, where the plugin itself is not loaded. Removes
 * plugin-owned options/transients/user-meta and, critically, the generated
 * executable PHP (custom widgets + PHP snippets) which must never survive an
 * uninstall.
 *
 * @package ELPHMCP
 * @since   2.1.0 (extracted from elphmcp_after_uninstall, since 1.6.1)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes plugin-owned data on uninstall.
 *
 * @since 2.1.0
 */
class ELPHMCP_Uninstaller {

	/**
	 * Runs the uninstall cleanup.
	 *
	 * @since 2.1.0
	 */
	public static function run(): void {
		delete_option( 'elphmcp_disabled_tools' );
		delete_option( 'elphmcp_low_tool_mode' );
		delete_option( 'elphmcp_defaults_applied' );
		delete_option( 'elphmcp_cloud_connection' );
		delete_option( 'elphmcp_site_uuid' );
		delete_option( 'elphmcp_cloud_base_url' );
		delete_transient( 'elphmcp_cloud_pending' );
		delete_transient( 'elphmcp_pro_prompts_bundle' );
		delete_transient( 'elphmcp_pro_templates_bundle' );
		delete_transient( 'elphmcp_pro_brand_kits_bundle' );
		// Drop the dismissal flags from every user.
		delete_metadata( 'user', 0, 'elphmcp_upgrade_notice_dismissed', '', true );
		delete_metadata( 'user', 0, 'elphmcp_community_notice_dismissed', '', true );
		// Brand-kit backups (elphmcp_kit_backup CPT) are intentionally LEFT in place
		// on uninstall — treated as recoverable user content so a user who removes
		// the plugin can still roll back their pre-kit brand after reinstalling.

		// Generated executable PHP must NOT survive uninstall. WordPress loads
		// uninstall.php on its own, without the plugin: no ELPHMCP_* constant,
		// no bootstrap. So everything the stores need is required here, by path.
		$dir = dirname( __DIR__ ) . '/includes/';
		require_once $dir . 'sandbox/class-sandbox-paths.php';
		require_once $dir . 'sandbox/interface-sandbox-artifact.php';
		require_once $dir . 'sandbox/class-sandbox-store.php';
		require_once $dir . 'class-php-snippet-store.php';
		require_once $dir . 'class-block-store.php';
		require_once $dir . 'class-widget-store.php';

		// Posts and files of each kind. Widgets go last: that one removes the
		// whole sandbox tree.
		ELPHMCP_PHP_Snippet_Store::uninstall_cleanup();
		ELPHMCP_Block_Store::instance()->uninstall_cleanup();
		ELPHMCP_Widget_Store::uninstall_cleanup();

		// Stock-image API keys are credentials; the rest are records of past activity.
		foreach ( array(
			'elphmcp_unsplash_access_key',
			'elphmcp_pexels_api_key',
			'elphmcp_pixabay_api_key',
			'elphmcp_changelog',
			'elphmcp_mcp_request_log',
			'elphmcp_self_update',
			'elphmcp_defaults_checked',
			'elphmcp_self_update_last',
		) as $option ) {
			delete_option( $option );
		}
		// The twice-daily update check (ELPHMCP_Self_Updater::HOOK).
		wp_clear_scheduled_hook( 'elphmcp_self_update' );

		// Project Memory entries and Themer templates are the user's own content
		// and stay in the database.

		delete_option( 'elphmcp_ai_models' );
		delete_metadata( 'user', 0, 'elphmcp_ai_keys', '', true );
		delete_metadata( 'user', 0, 'elphmcp_ai_defaults', '', true );
	}
}
