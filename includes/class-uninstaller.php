<?php
/**
 * Uninstall cleanup.
 *
 * Wired to Freemius's `after_uninstall` action from the bootstrap file. Removes
 * plugin-owned options/transients/user-meta and, critically, the generated
 * executable PHP (custom widgets + PHP snippets) which must never survive an
 * uninstall.
 *
 * @package Aria
 * @since   2.1.0 (extracted from aria_after_uninstall, since 1.6.1)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes plugin-owned data on uninstall.
 *
 * @since 2.1.0
 */
class Aria_Uninstaller {

	/**
	 * Runs the uninstall cleanup.
	 *
	 * @since 2.1.0
	 */
	public static function run(): void {
		delete_option( 'aria_disabled_tools' );
		delete_option( 'aria_low_tool_mode' );
		delete_option( 'aria_defaults_applied' );
		delete_option( 'aria_cloud_connection' );
		delete_option( 'aria_site_uuid' );
		delete_option( 'aria_cloud_base_url' );
		delete_transient( 'aria_cloud_pending' );
		delete_transient( 'aria_pro_prompts_bundle' );
		delete_transient( 'aria_pro_templates_bundle' );
		delete_transient( 'aria_pro_brand_kits_bundle' );
		// Drop the dismissal flags from every user.
		delete_metadata( 'user', 0, 'aria_upgrade_notice_dismissed', '', true );
		delete_metadata( 'user', 0, 'aria_community_notice_dismissed', '', true );
		// Brand-kit backups (aria_kit_backup CPT) are intentionally LEFT in place
		// on uninstall — treated as recoverable user content so a user who removes
		// the plugin can still roll back their pre-kit brand after reinstalling.

		// Widget Builder: generated executable PHP must NOT survive uninstall —
		// delete every aria_widget post and remove the uploads sandbox tree.
		if ( ! class_exists( 'Aria_Widget_Store' ) ) {
			require_once ARIA_DIR . 'includes/class-widget-store.php';
		}
		if ( class_exists( 'Aria_Widget_Store' ) ) {
			Aria_Widget_Store::uninstall_cleanup();
		}

		// PHP Snippets: generated executable PHP must NOT survive uninstall either.
		if ( ! class_exists( 'Aria_PHP_Snippet_Store' ) ) {
			require_once ARIA_DIR . 'includes/class-php-snippet-store.php';
		}
		if ( class_exists( 'Aria_PHP_Snippet_Store' ) ) {
			Aria_PHP_Snippet_Store::uninstall_cleanup();
		}

		// Block Builder: generated block source + registry must NOT survive
		// uninstall either. The store class ships in the private Pro overlay; on
		// a free install the file is absent, so resolve it defensively
		// (dual-root, same pattern as AI Chat below) instead of a hard require
		// that would fatal uninstall.
		if ( ! class_exists( 'Aria_Block_Store' ) && class_exists( 'Aria_Pro_Loader' ) ) {
			$aria_block_store = Aria_Pro_Loader::path( 'includes/class-block-store.php' );
			if ( '' !== $aria_block_store ) {
				require_once $aria_block_store;
			}
		}
		if ( class_exists( 'Aria_Block_Store' ) ) {
			Aria_Block_Store::uninstall_cleanup();
		}

		// Project Memory: guidance CPT + session/injection options + the rollup cron.
		if ( ! class_exists( 'Aria_Memory_Store' ) && class_exists( 'Aria_Pro_Loader' ) ) {
			$aria_memory_store = Aria_Pro_Loader::path( 'includes/memory/class-memory-store.php' );
			if ( '' !== $aria_memory_store ) {
				require_once $aria_memory_store;
			}
		}
		if ( class_exists( 'Aria_Memory_Store' ) ) {
			Aria_Memory_Store::uninstall_cleanup();
		}
		if ( ! class_exists( 'Aria_Memory_Summarizer' ) && class_exists( 'Aria_Pro_Loader' ) ) {
			$aria_memory_sz = Aria_Pro_Loader::path( 'includes/memory/class-memory-summarizer.php' );
			if ( '' !== $aria_memory_sz ) {
				require_once $aria_memory_sz;
			}
		}
		if ( class_exists( 'Aria_Memory_Summarizer' ) ) {
			( new Aria_Memory_Summarizer() )->unschedule();
		}

		// AI Chat: saved conversations + per-user API keys + cached model lists.
		// The store class ships in the private Pro overlay; on a free install the
		// file is absent, so resolve it defensively (dual-root) instead of a hard
		// require that would fatal uninstall. The option/meta deletes below still
		// clean up regardless.
		if ( ! class_exists( 'Aria_AI_Chat_Store' ) && class_exists( 'Aria_Pro_Loader' ) ) {
			$aria_store = Aria_Pro_Loader::path( 'includes/ai-chat/class-ai-chat-store.php' );
			if ( '' !== $aria_store ) {
				require_once $aria_store;
			}
		}
		if ( class_exists( 'Aria_AI_Chat_Store' ) ) {
			Aria_AI_Chat_Store::uninstall_cleanup();
		}
		delete_option( 'aria_ai_models' );
		delete_metadata( 'user', 0, 'aria_ai_keys', '', true );
		delete_metadata( 'user', 0, 'aria_ai_defaults', '', true );
	}
}
