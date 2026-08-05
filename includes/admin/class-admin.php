<?php
/**
 * Admin settings page for MCP Tools for Elementor.
 *
 * Provides a UI to toggle individual MCP tools on/off and view
 * connection information for various MCP clients.
 *
 * @package ELPHMCP
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin page orchestrator.
 *
 * @since 1.0.0
 */
class ELPHMCP_Admin {

	/**
	 * Hook suffixes returned by add_menu_page() / add_submenu_page(),
	 * used to scope asset enqueues to our screens only.
	 *
	 * @var string[]
	 */
	private $hook_suffixes = array();

	/**
	 * Option name for storing disabled tools.
	 *
	 * @var string
	 */
	const OPTION_DISABLED_TOOLS = 'elphmcp_disabled_tools';

	/**
	 * Settings group name.
	 *
	 * @var string
	 */
	const SETTINGS_GROUP = 'elphmcp_settings';

	/**
	 * Dedicated settings group for the "Activate Abilities API for ELPHMCP" server
	 * gate. Kept separate from SETTINGS_GROUP so the Connection-tab toggle form
	 * submits only that option and can't wipe the Tools-page options on save.
	 *
	 * @since 1.7.4
	 * @var string
	 */
	const SETTINGS_GROUP_SERVER = 'elphmcp_server_settings';

	/** Settings group for the Context page. */
	const SETTINGS_GROUP_CONTEXT = 'elphmcp_context_settings';

	/** Settings group for the Modules tab (active-modules list + each module's knobs). */
	const SETTINGS_GROUP_MODULES = 'elphmcp_modules_settings';

	/**
	 * Settings group for third-party service credentials (stock-image provider
	 * keys). Separate from SETTINGS_GROUP_SERVER so the "3rd Party Services"
	 * sub-tab form saves independently of the server-gate toggles.
	 *
	 * @var string
	 */
	const SETTINGS_GROUP_SERVICES = 'elphmcp_services_settings';

	/**
	 * Page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'elphmcp';

	/**
	 * Map of sub-screen slug => label. The first entry is the dashboard
	 * (rendered when the parent menu item is clicked).
	 *
	 * @var array<string, string>|null
	 */
	private $submenus = null;

	/**
	 * Returns the map of submenu slugs to translated labels.
	 *
	 * Initialised lazily so the strings are localised at call time.
	 *
	 * @return array<string, string>
	 */
	/**
	 * Whether a module-backed admin tab should show. Visible when the module is
	 * not registered (free build / no overlay → keep the tab, e.g. an upsell) or
	 * it is active and available; hidden when registered but off or unavailable.
	 *
	 * @param string $module_id Module id.
	 * @return bool
	 */
	private function module_tab_visible( string $module_id ): bool {
		if ( ! class_exists( 'ELPHMCP_Modules_Registry' ) ) {
			return true;
		}
		$module = ELPHMCP_Modules_Registry::instance()->get( $module_id );
		if ( ! $module ) {
			return true;
		}
		return $module->is_active() && $module->is_available();
	}

	/**
	 * Whether the AI Chat submenu tab should show.
	 *
	 * @return bool
	 */
	private function ai_chat_tab_visible(): bool {
		return $this->module_tab_visible( 'ai-chat' );
	}

	/**
	 * Whether the Project Memory submenu tab should show (module active + Pro).
	 *
	 * @since 3.7.0
	 *
	 * @return bool
	 */
	public function memory_tab_visible(): bool {
		return $this->module_tab_visible( 'memory' );
	}

	/**
	 * Dashicon class for a tab id, used by the in-header nav. Falls back to a
	 * generic marker for unknown ids.
	 *
	 * @param string $tab_id Tab id as returned by get_active_tab().
	 * @return string Dashicon class.
	 */
	public static function tab_icon( string $tab_id ): string {
		$icons = array(
			'dashboard'  => 'dashicons-dashboard',
			'tools'      => 'dashicons-admin-tools',
			'history'    => 'dashicons-undo',
			'modules'    => 'dashicons-screenoptions',
			'connection' => 'dashicons-admin-links',
			'ai-chat'    => 'dashicons-format-chat',
			'context'    => 'dashicons-info-outline',
			'memory'     => 'dashicons-database',
			'prompts'    => 'dashicons-lightbulb',
			'templates'  => 'dashicons-layout',
			'brand-kits' => 'dashicons-art',
			'skills'     => 'dashicons-superhero',
			'widgets'    => 'dashicons-editor-code',
			'mcp-log'    => 'dashicons-list-view',
			'changelog'  => 'dashicons-backup',
		);
		return $icons[ $tab_id ] ?? 'dashicons-marker';
	}

	private function get_submenus(): array {
		if ( null === $this->submenus ) {
			$this->submenus = array(
				self::PAGE_SLUG                 => __( 'Dashboard', 'elphmcp' ),
				self::PAGE_SLUG . '-modules'    => __( 'Modules', 'elphmcp' ),
				self::PAGE_SLUG . '-tools'      => __( 'Tools', 'elphmcp' ),
				self::PAGE_SLUG . '-connection' => __( 'Connection', 'elphmcp' ),
				self::PAGE_SLUG . '-ai-chat'    => __( 'AI Chat', 'elphmcp' ),
				self::PAGE_SLUG . '-context'    => __( 'Context', 'elphmcp' ),
				self::PAGE_SLUG . '-memory'     => __( 'Memory', 'elphmcp' ),
				self::PAGE_SLUG . '-prompts'    => __( 'Prompts', 'elphmcp' ),
				self::PAGE_SLUG . '-templates'  => __( 'Templates', 'elphmcp' ),
				self::PAGE_SLUG . '-brand-kits' => __( 'Brand Kits', 'elphmcp' ),
				self::PAGE_SLUG . '-skills'     => __( 'Skills', 'elphmcp' ),
				self::PAGE_SLUG . '-widgets'    => __( 'Sandbox', 'elphmcp' ),
				self::PAGE_SLUG . '-marketplace' => __( 'Marketplace', 'elphmcp' ),
				self::PAGE_SLUG . '-mcp-log'    => __( 'MCP Log', 'elphmcp' ),
				self::PAGE_SLUG . '-history'    => __( 'History', 'elphmcp' ),
				self::PAGE_SLUG . '-changelog'  => __( 'Changelog', 'elphmcp' ),
			);
			if ( ! $this->ai_chat_tab_visible() ) {
				unset( $this->submenus[ self::PAGE_SLUG . '-ai-chat' ] );
			}
			// Marketplace is a Cloud feature — drop the tab when the Cloud module is off.
			if ( ! ( class_exists( 'ELPHMCP_Cloud_Module' ) && ELPHMCP_Cloud_Module::is_enabled() ) ) {
				unset( $this->submenus[ self::PAGE_SLUG . '-marketplace' ] );
			}
			if ( ! $this->memory_tab_visible() ) {
				unset( $this->submenus[ self::PAGE_SLUG . '-memory' ] );
			}
			// Module-backed tabs: drop each when its module is off/unavailable.
			foreach ( array( 'prompts', 'templates', 'brand-kits' ) as $elphmcp_mod_id ) {
				if ( ! $this->module_tab_visible( $elphmcp_mod_id ) ) {
					unset( $this->submenus[ self::PAGE_SLUG . '-' . $elphmcp_mod_id ] );
				}
			}
		}
		return $this->submenus;
	}

	/**
	 * Determine which sub-screen is active from $_GET['page'].
	 *
	 * @return string One of 'tools', 'connection', 'prompts', 'changelog'.
	 */
	private function get_active_tab(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		switch ( $page ) {
			case self::PAGE_SLUG . '-tools':
				return 'tools';
			case self::PAGE_SLUG . '-history':
				return 'history';
			case self::PAGE_SLUG . '-modules':
				return 'modules';
			case self::PAGE_SLUG . '-connection':
				return 'connection';
			case self::PAGE_SLUG . '-ai-chat':
				return 'ai-chat';
			case self::PAGE_SLUG . '-context':
				return 'context';
			case self::PAGE_SLUG . '-memory':
				return 'memory';
			case self::PAGE_SLUG . '-prompts':
				return 'prompts';
			case self::PAGE_SLUG . '-templates':
				return 'templates';
			case self::PAGE_SLUG . '-brand-kits':
				return 'brand-kits';
			case self::PAGE_SLUG . '-skills':
				return 'skills';
			case self::PAGE_SLUG . '-widgets':
				return 'widgets';
			case self::PAGE_SLUG . '-marketplace':
				return 'marketplace';
			case self::PAGE_SLUG . '-mcp-log':
				return 'mcp-log';
			case self::PAGE_SLUG . '-changelog':
				return 'changelog';
			default:
				return 'dashboard';
		}
	}

	/**
	 * Initialize hooks.
	 *
	 * @since 1.0.0
	 */
	public function init(): void {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'maybe_apply_default_disabled_tools' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_head', array( $this, 'print_menu_icon_style' ) );
		add_action( 'wp_ajax_elphmcp_create_app_password', array( $this, 'ajax_create_app_password' ) );
		add_action( 'wp_ajax_elphmcp_toggle_widget', array( $this, 'ajax_toggle_widget' ) );
		add_action( 'wp_ajax_elphmcp_delete_widget', array( $this, 'ajax_delete_widget' ) );
		add_action( 'wp_ajax_elphmcp_toggle_block', array( $this, 'ajax_toggle_block' ) );
		add_action( 'wp_ajax_elphmcp_delete_block', array( $this, 'ajax_delete_block' ) );
		add_action( 'wp_ajax_elphmcp_backup_artifact', array( $this, 'ajax_backup_artifact' ) );
		add_action( 'wp_ajax_elphmcp_push_update', array( $this, 'ajax_push_update' ) );
		add_action( 'wp_ajax_elphmcp_marketplace_state', array( $this, 'ajax_marketplace_state' ) );
		add_action( 'wp_ajax_elphmcp_resync_cloud', array( $this, 'ajax_resync_cloud' ) );
		add_action( 'wp_ajax_elphmcp_memory_set_status', array( $this, 'ajax_memory_set_status' ) );
		add_action( 'wp_ajax_elphmcp_memory_save_guidance', array( $this, 'ajax_memory_save_guidance' ) );
		add_action( 'wp_ajax_elphmcp_memory_save_settings', array( $this, 'ajax_memory_save_settings' ) );
		add_action( 'wp_ajax_elphmcp_save_php_snippet', array( $this, 'ajax_save_php_snippet' ) );
		add_action( 'wp_ajax_elphmcp_toggle_php_snippet', array( $this, 'ajax_toggle_php_snippet' ) );
		add_action( 'wp_ajax_elphmcp_delete_php_snippet', array( $this, 'ajax_delete_php_snippet' ) );
		add_action( 'admin_post_elphmcp_download_mcpb', array( $this, 'handle_download_mcpb' ) );
		add_action( 'admin_post_' . self::ACTION_DISMISS_PROMPTS_NOTICE, array( $this, 'handle_dismiss_prompts_notice' ) );
		add_action( 'admin_post_' . self::ACTION_ROLLBACK_CHANGE, array( $this, 'handle_rollback_change' ) );
		add_action( 'admin_post_' . self::ACTION_DELETE_CHANGE, array( $this, 'handle_delete_change' ) );
		add_action( 'admin_post_' . self::ACTION_CLEAR_CHANGES, array( $this, 'handle_clear_changes' ) );
		add_action( 'admin_post_' . self::ACTION_REVOKE_OAUTH, array( $this, 'handle_revoke_oauth_client' ) );
		add_action( 'admin_post_' . self::ACTION_EXPORT_ARTIFACT, array( $this, 'handle_export_artifact' ) );
		add_action( 'admin_post_' . self::ACTION_IMPORT_ARTIFACT, array( $this, 'handle_import_artifact' ) );
		add_action( 'admin_post_elphmcp_settings_push', array( $this, 'handle_settings_push' ) );
		add_action( 'admin_post_elphmcp_settings_pull', array( $this, 'handle_settings_pull' ) );
		add_action( 'admin_post_elphmcp_marketplace_install', array( $this, 'handle_marketplace_install' ) );
	}

	/** Nonce action for the .mcpb bundle download. */
	const NONCE_DOWNLOAD_MCPB = 'elphmcp_download_mcpb';

	/** admin-post action that dismisses the "prompts rewritten" notice. */
	const ACTION_DISMISS_PROMPTS_NOTICE = 'elphmcp_dismiss_prompts_notice';

	/** admin-post action that rolls back a change from the History tab. */
	const ACTION_ROLLBACK_CHANGE = 'elphmcp_rollback_change';

	/** admin-post action that deletes one entry from the History ledger. */
	const ACTION_DELETE_CHANGE = 'elphmcp_delete_change';

	/** admin-post action that clears the whole History ledger. */
	const ACTION_CLEAR_CHANGES = 'elphmcp_clear_changes';

	/** Nonce action shared by the sandbox artifact export/import admin-post handlers. */
	const NONCE_SANDBOX_BUNDLE = 'elphmcp_sandbox_bundle';

	/** admin-post action that streams a sandbox artifact as a portable JSON bundle download. */
	const ACTION_EXPORT_ARTIFACT = 'elphmcp_export_artifact';

	/** admin-post action that imports an uploaded sandbox artifact bundle. */
	const ACTION_IMPORT_ARTIFACT = 'elphmcp_import_artifact';

	/**
	 * admin-post action: revoke all tokens for one OAuth client.
	 *
	 * @var string
	 */
	const ACTION_REVOKE_OAUTH = 'elphmcp_revoke_oauth_client';

	/**
	 * Nonce-protected URL that rolls back one change-ledger entry.
	 *
	 * @since 3.3.0
	 * @param string $id Change id.
	 * @return string
	 */
	public static function rollback_change_url( string $id ): string {
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=' . self::ACTION_ROLLBACK_CHANGE . '&change=' . rawurlencode( $id ) ),
			self::ACTION_ROLLBACK_CHANGE . '_' . $id
		);
	}

	/**
	 * Roll back a change from the History tab, then bounce back with a notice.
	 *
	 * @since 3.3.0
	 */
	public function handle_rollback_change(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'elphmcp' ), '', array( 'response' => 403 ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce verified just below against the per-id action.
		$id = isset( $_GET['change'] ) ? sanitize_text_field( wp_unslash( $_GET['change'] ) ) : '';
		check_admin_referer( self::ACTION_ROLLBACK_CHANGE . '_' . $id );

		$result = class_exists( 'ELPHMCP_Change_Log' ) ? ELPHMCP_Change_Log::rollback( $id ) : new WP_Error( 'unavailable', 'unavailable' );
		$status = is_wp_error( $result )
			? 'error&msg=' . rawurlencode( $result->get_error_message() )
			: 'ok';

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-history&rollback=' . $status ) );
		exit;
	}

	/**
	 * Nonce'd URL that deletes one History entry.
	 *
	 * @since 3.4.2
	 * @param string $id Entry id.
	 * @return string
	 */
	public static function delete_change_url( string $id ): string {
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=' . self::ACTION_DELETE_CHANGE . '&change=' . rawurlencode( $id ) ),
			self::ACTION_DELETE_CHANGE . '_' . $id
		);
	}

	/**
	 * Nonce'd URL that clears the whole History ledger.
	 *
	 * @since 3.4.2
	 * @return string
	 */
	public static function clear_changes_url(): string {
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=' . self::ACTION_CLEAR_CHANGES ),
			self::ACTION_CLEAR_CHANGES
		);
	}

	/**
	 * Delete one entry from the History ledger, then bounce back with a notice.
	 *
	 * @since 3.4.2
	 */
	public function handle_delete_change(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'elphmcp' ), '', array( 'response' => 403 ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce verified just below against the per-id action.
		$id = isset( $_GET['change'] ) ? sanitize_text_field( wp_unslash( $_GET['change'] ) ) : '';
		check_admin_referer( self::ACTION_DELETE_CHANGE . '_' . $id );

		$deleted = class_exists( 'ELPHMCP_Change_Log' ) && ELPHMCP_Change_Log::delete( $id );

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-history&deleted=' . ( $deleted ? '1' : '0' ) ) );
		exit;
	}

	/**
	 * Clear the whole History ledger, then bounce back with a notice.
	 *
	 * @since 3.4.2
	 */
	public function handle_clear_changes(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'elphmcp' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ACTION_CLEAR_CHANGES );

		$count = class_exists( 'ELPHMCP_Change_Log' ) ? ELPHMCP_Change_Log::clear() : 0;

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-history&cleared=' . (int) $count ) );
		exit;
	}

	/**
	 * Push the local ELPHMCP settings to ELPHMCP Cloud (paid Cloud feature).
	 */
	public function handle_settings_push(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'elphmcp' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'elphmcp_settings_sync' );
		$res = class_exists( 'ELPHMCP_Settings_Sync' ) ? ELPHMCP_Settings_Sync::push() : new \WP_Error( 'unavailable', '' );
		$this->redirect_settings_sync( is_wp_error( $res ) ? 'err' : 'push' );
	}

	/**
	 * Pull the ELPHMCP settings from ELPHMCP Cloud and apply them (paid Cloud feature).
	 */
	public function handle_settings_pull(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'elphmcp' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'elphmcp_settings_sync' );
		$res = class_exists( 'ELPHMCP_Settings_Sync' ) ? ELPHMCP_Settings_Sync::pull_and_apply() : new \WP_Error( 'unavailable', '' );
		$this->redirect_settings_sync( is_wp_error( $res ) ? 'err' : 'pull' );
	}

	/**
	 * Back up a Sandbox artifact (block/widget/snippet) to ELPHMCP Cloud. AJAX.
	 */
	public function ajax_backup_artifact(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'elphmcp' ) ), 403 );
		}
		$kind   = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';
		$nonces = array(
			'widget'  => 'elphmcp_widgets',
			'block'   => 'elphmcp_blocks',
			'snippet' => 'elphmcp_php_snippets',
		);
		if ( ! isset( $nonces[ $kind ] ) || ! check_ajax_referer( $nonces[ $kind ], 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'elphmcp' ) ), 403 );
		}
		$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		if ( ! $id || ! class_exists( 'ELPHMCP_Cloud_Sync' ) ) {
			wp_send_json_error( array( 'message' => __( 'Nothing to save.', 'elphmcp' ) ) );
		}
		$res = ELPHMCP_Cloud_Sync::backup( $kind, $id );
		if ( is_wp_error( $res ) ) {
			$msg = ( 'not_connected' === $res->get_error_code() )
				? __( 'Connect this site to ELPHMCP Cloud first.', 'elphmcp' )
				: $res->get_error_message();
			wp_send_json_error( array( 'message' => $msg ) );
		}
		// Record that this artifact now exists in the cloud + the checksum of what
		// was pushed (to later detect local edits), and refresh its marketplace
		// state so the buttons reflect reality.
		update_post_meta( $id, '_elphmcp_cloud_pushed', time() );
		self::store_artifact_checksum( $kind, $id );
		self::refresh_marketplace_state( $kind, $id );
		$payload            = self::cloud_action_payload( $kind, $id );
		$payload['message'] = __( 'Saved to cloud.', 'elphmcp' );
		wp_send_json_success( $payload );
	}

	/** Nonce action for a sandbox artifact kind. */
	private static function cloud_nonce_action( string $kind ): string {
		$map = array( 'widget' => 'elphmcp_widgets', 'block' => 'elphmcp_blocks', 'snippet' => 'elphmcp_php_snippets' );
		return $map[ $kind ] ?? '';
	}

	/** Cache the current content checksum as the last-pushed checksum. */
	private static function store_artifact_checksum( string $kind, int $id ): void {
		$sum = self::artifact_checksum( $kind, $id );
		if ( '' !== $sum ) {
			update_post_meta( $id, '_elphmcp_cloud_checksum', $sum );
		}
	}

	/** Current content checksum for an artifact ('' if unresolvable). */
	private static function artifact_checksum( string $kind, int $id ): string {
		if ( ! class_exists( 'ELPHMCP_Sandbox_Cloud_Abilities' ) ) {
			return '';
		}
		$art = ( new ELPHMCP_Sandbox_Cloud_Abilities() )->resolve_artifact( $kind );
		return $art ? (string) $art->checksum( $id ) : '';
	}

	/** True when local content differs from what was last pushed to the cloud. */
	private static function artifact_changed( string $kind, int $id ): bool {
		if ( ! get_post_meta( $id, '_elphmcp_cloud_pushed', true ) ) {
			return false;
		}
		$pushed = (string) get_post_meta( $id, '_elphmcp_cloud_checksum', true );
		if ( '' === $pushed ) {
			return false; // unknown baseline → treat as unchanged
		}
		return self::artifact_checksum( $kind, $id ) !== $pushed;
	}

	/**
	 * Fetch marketplace state from the cloud and cache the useful bits locally.
	 * Best-effort — returns the state array, or null on any error.
	 */
	private static function refresh_marketplace_state( string $kind, int $id ): ?array {
		if ( ! class_exists( 'ELPHMCP_Cloud_Sync' ) ) {
			return null;
		}
		$state = ELPHMCP_Cloud_Sync::marketplace_state( $kind, $id );
		if ( is_wp_error( $state ) || ! is_array( $state ) ) {
			return null;
		}
		$slug = isset( $state['slug'] ) ? (string) $state['slug'] : '';
		if ( '' !== $slug ) {
			update_post_meta( $id, '_elphmcp_marketplace_slug', $slug );
			update_post_meta( $id, '_elphmcp_marketplace_status', (string) ( $state['status'] ?? '' ) );
			update_post_meta( $id, '_elphmcp_marketplace_pending', ! empty( $state['hasPendingUpdate'] ) ? 1 : 0 );
		} else {
			delete_post_meta( $id, '_elphmcp_marketplace_slug' );
			delete_post_meta( $id, '_elphmcp_marketplace_status' );
			delete_post_meta( $id, '_elphmcp_marketplace_pending' );
		}
		return $state;
	}

	/**
	 * Verify the artifact still exists as a CLOUD BACKUP (separate from any
	 * marketplace listing). If it was deleted remotely, clear the local
	 * "pushed" flag so the button reverts from "Saved" to "Save to Cloud".
	 *
	 * Only a definitive 404/410 resets the state — transient errors (network,
	 * 5xx, not-connected) leave it untouched so a blip never drops a real save.
	 */
	private static function verify_cloud_backup( string $kind, int $id ): void {
		if ( ! get_post_meta( $id, '_elphmcp_cloud_pushed', true ) ) {
			return; // nothing claims to be pushed.
		}
		if ( ! class_exists( 'ELPHMCP_Cloud_Client' ) || ! class_exists( 'ELPHMCP_Sandbox_Cloud_Abilities' ) ) {
			return;
		}
		$art  = ( new ELPHMCP_Sandbox_Cloud_Abilities() )->resolve_artifact( $kind );
		$uuid = $art ? (string) $art->uuid( $id ) : '';
		if ( '' === $uuid ) {
			return;
		}
		$res = ELPHMCP_Cloud_Client::get( '/api/cloud/v1/artifacts/' . rawurlencode( $uuid ) );
		if ( is_wp_error( $res ) && in_array( $res->get_error_code(), array( 'cloud_http_404', 'cloud_http_410' ), true ) ) {
			delete_post_meta( $id, '_elphmcp_cloud_pushed' );
			delete_post_meta( $id, '_elphmcp_cloud_checksum' );
		}
	}

	/** JS payload describing an artifact's cloud/marketplace state (from cached meta). */
	public static function cloud_action_payload( string $kind, int $id ): array {
		$slug   = (string) get_post_meta( $id, '_elphmcp_marketplace_slug', true );
		$status = (string) get_post_meta( $id, '_elphmcp_marketplace_status', true );
		return array(
			'kind'               => $kind,
			'id'                 => $id,
			'pushed'             => (bool) get_post_meta( $id, '_elphmcp_cloud_pushed', true ),
			'changed'            => self::artifact_changed( $kind, $id ),
			'slug'               => $slug,
			'status'             => $status,
			'published'          => ( 'published' === $status ),
			'has_pending_update' => (bool) get_post_meta( $id, '_elphmcp_marketplace_pending', true ),
			'publish_url'        => class_exists( 'ELPHMCP_Cloud_Sync' ) ? ELPHMCP_Cloud_Sync::publish_url( $kind, $id ) : '',
			'view_url'           => ( '' !== $slug && class_exists( 'ELPHMCP_Cloud_Sync' ) ) ? ELPHMCP_Cloud_Sync::marketplace_view_url( $slug ) : '',
		);
	}

	/**
	 * Renders the Sandbox cloud/marketplace button cluster. The correct buttons
	 * are shown server-side (works without JS); sandbox-cloud.js refines them
	 * after refreshing state. Visibility is toggled via inline display because
	 * WordPress's `.button` (display:inline-block) overrides the [hidden] attr.
	 */
	public static function render_sandbox_cloud_actions( string $kind, int $id ): string {
		if ( ! class_exists( 'ELPHMCP_Cloud' ) || ! ELPHMCP_Cloud::is_connected() ) {
			return '';
		}
		$s     = self::cloud_action_payload( $kind, $id );
		$nonce = wp_create_nonce( self::cloud_nonce_action( $kind ) );

		$pushed    = ! empty( $s['pushed'] );
		$published = ! empty( $s['published'] );
		$changed   = ! empty( $s['changed'] );
		$has_slug  = '' !== (string) $s['slug'];
		$pending   = ! empty( $s['has_pending_update'] );

		// Save button label/state. Hidden once published (updates go via Push update).
		$save_show = true;
		$save_dis  = false;
		if ( ! $pushed ) {
			$save_txt = __( 'Save to Cloud', 'elphmcp' );
		} elseif ( $published ) {
			$save_show = false;
			$save_txt  = __( 'Save to Cloud', 'elphmcp' );
		} elseif ( $changed ) {
			$save_txt = __( 'Update cloud', 'elphmcp' );
		} else {
			$save_txt = __( 'Saved', 'elphmcp' );
			$save_dis = true;
		}
		$publish_show = $pushed && ! $has_slug;
		$view_show    = $has_slug;
		$update_show  = $published && $changed && ! $pending;

		$tag_txt = '';
		if ( $pending ) {
			$tag_txt = __( 'Update in review', 'elphmcp' );
		} elseif ( $has_slug && 'pending' === (string) $s['status'] ) {
			$tag_txt = __( 'In review', 'elphmcp' );
		} elseif ( $published && ! $changed ) {
			$tag_txt = __( 'Up to date', 'elphmcp' );
		}

		$hide = static function ( bool $show ): string {
			return $show ? '' : ' style="display:none"';
		};
		$icon = static function ( string $d ): string {
			return '<span class="dashicons dashicons-' . esc_attr( $d ) . '" aria-hidden="true"></span>';
		};

		ob_start();
		?>
		<span class="elphmcp-sb-cloud" data-kind="<?php echo esc_attr( $kind ); ?>" data-id="<?php echo esc_attr( (string) $id ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>" data-state="<?php echo esc_attr( (string) wp_json_encode( $s ) ); ?>">
			<button type="button" class="button elphmcp-sb-save"<?php echo $hide( $save_show ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php disabled( $save_dis ); ?>
				data-t-save="<?php echo esc_attr__( 'Save to Cloud', 'elphmcp' ); ?>"
				data-t-update="<?php echo esc_attr__( 'Update cloud', 'elphmcp' ); ?>"
				data-t-saved="<?php echo esc_attr__( 'Saved', 'elphmcp' ); ?>"><?php
				echo $icon( 'backup' ) . '<span class="elphmcp-sb-txt">' . esc_html( $save_txt ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?></button>
			<a class="button button-primary elphmcp-sb-publish" href="<?php echo esc_url( $s['publish_url'] ); ?>" target="_blank" rel="noopener"<?php echo $hide( $publish_show ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php
				echo $icon( 'upload' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				esc_html_e( 'Publish to Marketplace', 'elphmcp' );
			?></a>
			<a class="button elphmcp-sb-view" href="<?php echo esc_url( $s['view_url'] ); ?>" target="_blank" rel="noopener"<?php echo $hide( $view_show ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php
				echo $icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				esc_html_e( 'View on Marketplace', 'elphmcp' );
			?></a>
			<button type="button" class="button button-primary elphmcp-sb-update"<?php echo $hide( $update_show ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php
				echo $icon( 'update' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				esc_html_e( 'Push update', 'elphmcp' );
			?></button>
			<span class="elphmcp-sb-tag"<?php echo $hide( '' !== $tag_txt ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				data-t-inreview="<?php echo esc_attr__( 'Update in review', 'elphmcp' ); ?>"
				data-t-pending="<?php echo esc_attr__( 'In review', 'elphmcp' ); ?>"
				data-t-uptodate="<?php echo esc_attr__( 'Up to date', 'elphmcp' ); ?>"><?php echo esc_html( $tag_txt ); ?></span>
			<span class="elphmcp-sb-msg" aria-live="polite"></span>
		</span>
		<?php
		return (string) ob_get_clean();
	}

	/** Push an update to an already-published marketplace listing. AJAX. */
	public function ajax_push_update(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'elphmcp' ) ), 403 );
		}
		$kind = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';
		$na   = self::cloud_nonce_action( $kind );
		if ( '' === $na || ! check_ajax_referer( $na, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'elphmcp' ) ), 403 );
		}
		$id        = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		$changelog = isset( $_POST['changelog'] ) ? sanitize_textarea_field( wp_unslash( $_POST['changelog'] ) ) : '';
		if ( ! $id || ! class_exists( 'ELPHMCP_Cloud_Sync' ) ) {
			wp_send_json_error( array( 'message' => __( 'Nothing to update.', 'elphmcp' ) ) );
		}
		$res = ELPHMCP_Cloud_Sync::push_update( $kind, $id, $changelog );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}
		self::store_artifact_checksum( $kind, $id );
		self::refresh_marketplace_state( $kind, $id );
		$payload            = self::cloud_action_payload( $kind, $id );
		$payload['message'] = __( 'Update pushed — pending review.', 'elphmcp' );
		wp_send_json_success( $payload );
	}

	/** Refresh + return an artifact's marketplace state. AJAX (page-load sync). */
	public function ajax_marketplace_state(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'elphmcp' ) ), 403 );
		}
		$kind = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';
		$na   = self::cloud_nonce_action( $kind );
		if ( '' === $na || ! check_ajax_referer( $na, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'elphmcp' ) ), 403 );
		}
		$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'Missing id.', 'elphmcp' ) ) );
		}
		self::refresh_marketplace_state( $kind, $id );
		wp_send_json_success( self::cloud_action_payload( $kind, $id ) );
	}

	/**
	 * Full resync of an artifact's cloud state: verify the backup still exists
	 * remotely (self-heals a stale "Saved" after a cloud-side delete) AND refresh
	 * its marketplace listing state. Drives the "Refresh cloud status" button.
	 */
	public function ajax_resync_cloud(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden.', 'elphmcp' ) ), 403 );
		}
		$kind = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';
		$na   = self::cloud_nonce_action( $kind );
		if ( '' === $na || ! check_ajax_referer( $na, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'elphmcp' ) ), 403 );
		}
		$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'Missing id.', 'elphmcp' ) ) );
		}
		self::verify_cloud_backup( $kind, $id );
		self::refresh_marketplace_state( $kind, $id );
		$payload            = self::cloud_action_payload( $kind, $id );
		$payload['message'] = __( 'Cloud status refreshed.', 'elphmcp' );
		wp_send_json_success( $payload );
	}

	/**
	 * Install a marketplace listing into this site (as a draft artifact).
	 */
	public function handle_marketplace_install(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'elphmcp' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'elphmcp_marketplace_install' );
		$slug = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';
		$back = admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-marketplace' );

		$res = ( '' !== $slug && class_exists( 'ELPHMCP_Cloud_Sync' ) )
			? ELPHMCP_Cloud_Sync::marketplace_install( $slug )
			: new \WP_Error( 'bad_request', '' );

		if ( is_wp_error( $res ) ) {
			$data   = $res->get_error_data();
			$status = is_array( $data ) ? (int) ( $data['status'] ?? 0 ) : 0;
			$q      = ( 402 === $status || 'pro_required' === $res->get_error_message() ) ? 'pro' : 'err';
			wp_safe_redirect( add_query_arg( 'mk', $q, $back ) );
			exit;
		}
		$post_id = is_array( $res ) ? (int) ( $res['id'] ?? 0 ) : 0;
		wp_safe_redirect( add_query_arg( array( 'mk' => 'installed', 'mk_id' => $post_id ), $back ) );
		exit;
	}

	/**
	 * Redirect back to the Connection tab after a settings-sync action.
	 *
	 * @param string $status push|pull|err.
	 */
	private function redirect_settings_sync( string $status ): void {
		$back = wp_get_referer();
		if ( ! $back ) {
			$back = admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-connection' );
		}
		wp_safe_redirect( add_query_arg( 'synced', $status, $back ) );
		exit;
	}

	/**
	 * Revoke every token issued to an OAuth client (disconnects it).
	 */
	public function handle_revoke_oauth_client(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'elphmcp' ), '', array( 'response' => 403 ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce verified just below against the per-client action.
		$client_id = isset( $_GET['client'] ) ? sanitize_text_field( wp_unslash( $_GET['client'] ) ) : '';
		check_admin_referer( self::ACTION_REVOKE_OAUTH . '_' . $client_id );

		if ( '' !== $client_id && class_exists( 'ELPHMCP_OAuth_Store' ) ) {
			ELPHMCP_OAuth_Store::revoke_client( $client_id );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-connection&oauth_revoked=1#elphmcp-conn-main' ) );
		exit;
	}

	/**
	 * User meta flag recording that the current user has dismissed the notice
	 * announcing the rewritten (v2) prompt library. Per-user, not per-site, so
	 * one administrator dismissing it does not hide it from the others.
	 *
	 * Suffixed with the library generation: a future rewrite bumps the key and
	 * the notice surfaces again rather than staying permanently dismissed.
	 *
	 * @since 3.2.0
	 */
	const META_PROMPTS_NOTICE_DISMISSED = 'elphmcp_prompts_v2_notice_dismissed';

	/**
	 * Whether the current user has dismissed the rewritten-prompts notice.
	 *
	 * @since 3.2.0
	 * @return bool
	 */
	public static function prompts_notice_dismissed(): bool {
		return (bool) get_user_meta( get_current_user_id(), self::META_PROMPTS_NOTICE_DISMISSED, true );
	}

	/**
	 * Nonce-protected URL that dismisses the rewritten-prompts notice.
	 *
	 * @since 3.2.0
	 * @return string
	 */
	public static function prompts_notice_dismiss_url(): string {
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=' . self::ACTION_DISMISS_PROMPTS_NOTICE ),
			self::ACTION_DISMISS_PROMPTS_NOTICE
		);
	}

	/**
	 * Persist the dismissal, then bounce back to the Prompts screen.
	 *
	 * @since 3.2.0
	 */
	public function handle_dismiss_prompts_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'elphmcp' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( self::ACTION_DISMISS_PROMPTS_NOTICE );

		update_user_meta( get_current_user_id(), self::META_PROMPTS_NOTICE_DISMISSED, '1' );

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-prompts' ) );
		exit;
	}

	/**
	 * Option that records which version of the default disabled-tools seeding
	 * has been applied. Stored as an integer-ish string: legacy '1' = the
	 * original Pro-widget defaults; '2' adds the SEO/A11y Pro MCP tools.
	 */
	const OPTION_DEFAULTS_APPLIED = 'elphmcp_defaults_applied';

	/**
	 * Current defaults-seeding version. Bump when a new batch of slugs should
	 * ship disabled-by-default; add a guarded step in
	 * maybe_apply_default_disabled_tools() for the new version.
	 *
	 * @since 1.8.0
	 */
	const DEFAULTS_VERSION = 26;

	/**
	 * SEO/A11y Pro MCP tool slugs that ship disabled-by-default (v2 defaults).
	 *
	 * @since 1.8.0
	 *
	 * @return string[]
	 */
	public static function seo_a11y_tool_slugs(): array {
		return array(
			'elphmcp/audit-page-seo',
			'elphmcp/extract-keywords-from-content',
			'elphmcp/generate-meta-tags',
			'elphmcp/generate-schema-markup',
			'elphmcp/set-social-image',
			'elphmcp/audit-page-a11y',
			'elphmcp/fix-color-contrast',
			'elphmcp/add-alt-text-from-context',
		);
	}

	/**
	 * Widget Builder Pro MCP tool slugs that ship disabled-by-default (v3).
	 *
	 * @since 1.9.0
	 *
	 * @return string[]
	 */
	public static function widget_builder_tool_slugs(): array {
		return array(
			'elphmcp/list-control-types',
			'elphmcp/validate-widget-spec',
			'elphmcp/create-custom-widget',
			'elphmcp/update-custom-widget',
			'elphmcp/get-custom-widget',
			'elphmcp/list-custom-widgets',
			'elphmcp/set-widget-status',
			'elphmcp/delete-custom-widget',
		);
	}

	/**
	 * Block Builder Pro MCP tool slugs that ship disabled-by-default (v24).
	 *
	 * @since 3.7.0
	 *
	 * @return string[]
	 */
	public static function block_tool_slugs(): array {
		return array(
			'elphmcp/list-block-control-types',
			'elphmcp/validate-block-spec',
			'elphmcp/create-custom-block',
			'elphmcp/update-custom-block',
			'elphmcp/get-custom-block',
			'elphmcp/list-custom-blocks',
			'elphmcp/set-block-status',
			'elphmcp/delete-custom-block',
		);
	}

	/**
	 * Project Memory Pro MCP tool slugs that ship disabled-by-default (v25). The
	 * always-on value (approved-guidance injection) works with these tools off.
	 *
	 * @since 3.7.0
	 *
	 * @return string[]
	 */
	public static function memory_tool_slugs(): array {
		return array(
			'elphmcp/recall',
			'elphmcp/remember',
			'elphmcp/save-session-summary',
		);
	}

	/**
	 * Which internal Sandbox pillar to render. The Sandbox parent page
	 * (?page=elphmcp-widgets) is a 3-card overview; each pillar's full
	 * management UI lives at ?page=elphmcp-widgets&view=<pillar> — a route
	 * deliberately not exposed as its own wp-admin menu entry.
	 *
	 * @since 3.7.0
	 *
	 * @return string One of 'overview' | 'blocks' | 'widgets' | 'snippets'.
	 */
	public static function sandbox_view(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view switch, no state change.
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'overview';
		return in_array( $view, array( 'overview', 'blocks', 'widgets', 'snippets' ), true ) ? $view : 'overview';
	}

	/**
	 * The PHP Snippet (Sandbox) tool slugs. Free, but powerful, so they ship
	 * disabled-by-default and the admin opts in on the Tools tab.
	 *
	 * @since 2.1.0
	 *
	 * @return string[]
	 */
	public static function php_snippet_tool_slugs(): array {
		return array(
			'elphmcp/validate-php-snippet',
			'elphmcp/create-php-snippet',
			'elphmcp/update-php-snippet',
			'elphmcp/get-php-snippet',
			'elphmcp/list-php-snippets',
			'elphmcp/delete-php-snippet',
		);
	}

	/**
	 * Themer PHP-template tool slugs. The whole feature is gated behind a master
	 * switch (off by default), and even once enabled these 5 tools ship
	 * disabled-by-default like the PHP Snippets — the admin opts in on the Tools tab.
	 *
	 * @since 3.1.0
	 *
	 * @return string[]
	 */
	public static function themer_php_tool_slugs(): array {
		return array(
			'elphmcp/create-theme-php-template',
			'elphmcp/list-theme-php-templates',
			'elphmcp/get-theme-php-template',
			'elphmcp/update-theme-php-template',
			'elphmcp/delete-theme-php-template',
		);
	}

	/**
	 * The 9 Plugins & Themes mutation tool slugs. Powerful (install/delete/
	 * activate), so they ship disabled-by-default; reads stay enabled. The admin
	 * opts in on the Tools tab.
	 *
	 * @since 3.0.0
	 *
	 * @return string[]
	 */
	public static function package_write_tool_slugs(): array {
		return array(
			'elphmcp/install-plugin',
			'elphmcp/activate-plugin',
			'elphmcp/deactivate-plugin',
			'elphmcp/update-plugin',
			'elphmcp/delete-plugin',
			'elphmcp/install-theme',
			'elphmcp/switch-theme',
			'elphmcp/update-theme',
			'elphmcp/delete-theme',
		);
	}

	/**
	 * Media tool slugs that ship disabled-by-default. Only delete-media (the
	 * destructive, effectively-permanent op); get-media / update-media stay on.
	 *
	 * @since 3.0.0
	 *
	 * @return string[]
	 */
	public static function media_write_tool_slugs(): array {
		return array( 'elphmcp/delete-media' );
	}

	/**
	 * Users mutation tool slugs that ship disabled-by-default. The reads
	 * (list-users/get-user) stay enabled. The admin opts in on the Tools tab.
	 *
	 * @since 3.0.0
	 *
	 * @return string[]
	 */
	public static function user_write_tool_slugs(): array {
		return array( 'elphmcp/create-user', 'elphmcp/update-user' );
	}

	/**
	 * Filesystem mutation tool slugs that ship disabled-by-default. The reads
	 * (read-file/list-directory/search-files) stay enabled.
	 *
	 * @since 3.0.0
	 * @return string[]
	 */
	public static function filesystem_write_tool_slugs(): array {
		return array( 'elphmcp/write-file', 'elphmcp/edit-file', 'elphmcp/delete-file' );
	}

	/**
	 * Database mutation tool slugs that ship disabled-by-default. The reads
	 * (list-tables/describe-table/query) stay enabled.
	 *
	 * @since 3.0.0
	 * @return string[]
	 */
	public static function database_write_tool_slugs(): array {
		return array( 'elphmcp/insert-row', 'elphmcp/update-rows', 'elphmcp/delete-rows' );
	}

	/**
	 * The ACF dispatcher tool slugs. The domain registers as two dispatcher
	 * tools (acf-read enabled by default, acf-write disabled by default); the
	 * 15 operations live behind them. Both slugs are excluded from the drift
	 * guard since the domain only registers when ACF (free or Pro) is active.
	 *
	 * @since 3.2.1
	 * @return string[]
	 */
	public static function acf_tool_slugs(): array {
		return array(
			'elphmcp/acf-read',
			'elphmcp/acf-write',
		);
	}

	/**
	 * The WooCommerce integration's dispatcher slugs (drift-guard exclusion).
	 *
	 * @since 3.4.2
	 * @return string[]
	 */
	public static function woo_tool_slugs(): array {
		return array(
			'elphmcp/woo-read',
			'elphmcp/woo-write',
		);
	}

	/**
	 * The Meta Box dispatcher tool slugs. The domain registers as two dispatcher
	 * tools (metabox-read enabled by default, metabox-write disabled by default);
	 * the operations live behind them. Both slugs are excluded from the drift
	 * guard since the domain only registers when Meta Box is active.
	 *
	 * @since 3.4.2
	 * @return string[]
	 */
	public static function metabox_tool_slugs(): array {
		return array(
			'elphmcp/metabox-read',
			'elphmcp/metabox-write',
		);
	}

	/**
	 * The pre-release per-operation ACF slugs (the earlier 15-tool layout).
	 * Kept only so the defaults step can strip them from the stored option on
	 * sites that seeded them before the 2-dispatcher consolidation.
	 *
	 * @since 3.2.1
	 * @return string[]
	 */
	public static function legacy_acf_operation_slugs(): array {
		return array(
			'elphmcp/list-acf-field-groups',
			'elphmcp/get-acf-field-group',
			'elphmcp/list-acf-options-pages',
			'elphmcp/get-acf-fields',
			'elphmcp/update-acf-fields',
			'elphmcp/create-acf-field-group',
			'elphmcp/update-acf-field-group',
			'elphmcp/list-acf-post-types',
			'elphmcp/get-acf-post-type',
			'elphmcp/create-acf-post-type',
			'elphmcp/update-acf-post-type',
			'elphmcp/list-acf-taxonomies',
			'elphmcp/get-acf-taxonomy',
			'elphmcp/create-acf-taxonomy',
			'elphmcp/update-acf-taxonomy',
		);
	}

	/**
	 * Seeds default disabled-tools on install/upgrade so new Pro tool batches
	 * ship off-by-default (keeping sites under client tool caps), then records
	 * the applied version. Each version step adds ONLY its newly-introduced
	 * slugs, so prior user enable/disable choices are preserved (union merge).
	 *
	 * @since 1.6.0
	 */
	/**
	 * The Themes-domain dispatcher slugs (Active Theme + framework packs). Both
	 * write dispatchers ship disabled-by-default; the per-framework packs are
	 * env-gated (register only when that framework is active). Excluded from the
	 * F-019 drift guard for that reason.
	 *
	 * @since 3.4.0
	 * @return string[]
	 */
	public static function theme_tool_slugs(): array {
		return array(
			'elphmcp/theme-read',
			'elphmcp/theme-write',
			'elphmcp/astra-read',
			'elphmcp/astra-write',
			'elphmcp/spectra-read',
			'elphmcp/spectra-write',
		);
	}

	public function maybe_apply_default_disabled_tools(): void {
		$applied = (int) get_option( self::OPTION_DEFAULTS_APPLIED, 0 );
		if ( $applied >= self::DEFAULTS_VERSION ) {
			return;
		}

		$existing = get_option( self::OPTION_DISABLED_TOOLS, array() );
		if ( ! is_array( $existing ) ) {
			$existing = array();
		}

		$add = array();

		// v1 — every Pro-badged tool. Only seeded on a truly fresh install
		// (applied < 1); re-running on an upgrade would clobber user re-enables.
		if ( $applied < 1 ) {
			foreach ( $this->get_all_tools() as $category ) {
				foreach ( $category['tools'] as $slug => $tool ) {
					if ( in_array( 'pro', $tool['badges'], true ) || in_array( 'elementor-pro', $tool['badges'], true ) ) {
						$add[] = $slug;
					}
				}
			}
		}

		// v2 — SEO/A11y Pro MCP tools ship disabled-by-default. Adding only the
		// new slugs means an existing user's other choices survive the upgrade.
		if ( $applied < 2 ) {
			$add = array_merge( $add, self::seo_a11y_tool_slugs() );
		}

		// v3 — Widget Builder Pro MCP tools ship disabled-by-default.
		if ( $applied < 3 ) {
			$add = array_merge( $add, self::widget_builder_tool_slugs() );
		}

		// v4 — PHP Snippet (Sandbox) MCP tools ship disabled-by-default.
		if ( $applied < 4 ) {
			$add = array_merge( $add, self::php_snippet_tool_slugs() );
		}

		// v5 — Widget consolidation (3.0.0). The 62 per-widget Pro slugs seeded
		// disabled in v1 no longer exist; strip them so they don't linger in the
		// stored option. add-pro-widget is a single tool, left ENABLED by default
		// (it only registers when Elementor Pro is active anyway).
		if ( $applied < 5 ) {
			$existing = array_values( array_diff( $existing, self::removed_widget_tool_slugs() ) );
		}

		// v6 — Plugins & Themes mutation tools ship disabled-by-default
		// (powerful: install/activate/deactivate/update/delete). Reads stay on.
		if ( $applied < 6 ) {
			$add = array_merge( $add, self::package_write_tool_slugs() );
		}

		// v7 — delete-media ships disabled-by-default (permanent deletion).
		if ( $applied < 7 ) {
			$add = array_merge( $add, self::media_write_tool_slugs() );
		}

		// v8 — Users mutation tools ship disabled-by-default (account changes).
		if ( $applied < 8 ) {
			$add = array_merge( $add, self::user_write_tool_slugs() );
		}

		// v9 — Filesystem mutation tools ship disabled-by-default (write/edit/delete).
		if ( $applied < 9 ) {
			$add = array_merge( $add, self::filesystem_write_tool_slugs() );
		}

		// v10 — Database mutation tools ship disabled-by-default (insert/update/delete).
		if ( $applied < 10 ) {
			$add = array_merge( $add, self::database_write_tool_slugs() );
		}

		// v11 — Themer PHP-template tools ship disabled-by-default (raw PHP; gated
		// behind the master switch too). The admin opts in on the Tools tab.
		if ( $applied < 11 ) {
			$add = array_merge( $add, self::themer_php_tool_slugs() );
		}

		// v14 — ACF is exposed as two dispatcher tools (acf-read / acf-write).
		// The write dispatcher ships disabled-by-default; the read dispatcher
		// stays on. Also strip any pre-release per-operation ACF slugs left in
		// the stored option from the earlier 15-tool layout. (Supersedes the
		// v12/v13 per-tool ACF seeding, which targeted slugs that no longer
		// exist as individual tools.)
		if ( $applied < 14 ) {
			$existing = array_values( array_diff( $existing, self::legacy_acf_operation_slugs() ) );
			$add[]    = 'elphmcp/acf-write';
		}

		// v15 — set-social-image (Pro SEO) ships disabled-by-default, consistent
		// with the rest of the SEO/A11y toolkit.
		if ( $applied < 15 ) {
			$add[] = 'elphmcp/set-social-image';
		}

		// v16 — Themes-domain write dispatchers ship disabled-by-default (theme_mod
		// writes + child-theme creation; per-framework settings writes). Reads on.
		if ( $applied < 16 ) {
			$add[] = 'elphmcp/theme-write';
			$add[] = 'elphmcp/astra-write';
		}

		// v17 — Spectra Blocks write dispatcher (add-block) ships disabled-by-default.
		if ( $applied < 17 ) {
			$add[] = 'elphmcp/spectra-write';
		}

		// v18 — WP-CLI tools (run + background jobs) ship disabled-by-default
		// (command execution surface). All four are off until the admin opts in.
		if ( $applied < 18 ) {
			$add = array_merge( $add, ELPHMCP_WPCLI_Abilities::slugs() );
		}

		// v19 — WooCommerce + Meta Box write dispatchers ship disabled-by-default.
		// Woo write is the money/PII surface; Meta Box write edits custom-field
		// values. Both read dispatchers stay enabled.
		if ( $applied < 19 ) {
			$add[] = 'elphmcp/woo-write';
			$add[] = 'elphmcp/metabox-write';
		}

		// v20 — Forms domain writes ship disabled-by-default (all six plugins).
		// Reads stay enabled; the five Pro reads render locked on free builds via
		// the get_all_tools() Pro-lock post-process.
		if ( $applied < 20 ) {
			$add[] = 'elphmcp/cf7-write';
			$add[] = 'elphmcp/wpforms-write';
			$add[] = 'elphmcp/gravityforms-write';
			$add[] = 'elphmcp/fluentforms-write';
			$add[] = 'elphmcp/ninjaforms-write';
			$add[] = 'elphmcp/formidable-write';
		}

		// v21 — MetForm + SureForms writes disabled-by-default.
		if ( $applied < 21 ) {
			$add[] = 'elphmcp/metform-write';
			$add[] = 'elphmcp/sureforms-write';
		}

		// v22 — SEO-plugin writes disabled-by-default (all 7 plugins).
		if ( $applied < 22 ) {
			$add[] = 'elphmcp/slimseo-write';
			$add[] = 'elphmcp/yoast-write';
			$add[] = 'elphmcp/rankmath-write';
			$add[] = 'elphmcp/aioseo-write';
			$add[] = 'elphmcp/seopress-write';
			$add[] = 'elphmcp/seoframework-write';
			$add[] = 'elphmcp/surerank-write';
		}

		// v23 — Elementor addon domain. Only UAE has a write tool; Essential and
		// Premium Addons are discovery-only (placement stays on add-free-widget),
		// so there is nothing of theirs to disable.
		if ( $applied < 23 ) {
			$add[] = 'elphmcp/uae-write';
		}

		// v24 — Block Builder Pro MCP tools ship disabled-by-default (author executable
		// block code; same posture as the Widget Builder + PHP Snippets).
		if ( $applied < 24 ) {
			$add = array_merge( $add, self::block_tool_slugs() );
		}

		// v25 — Project Memory Pro MCP tools ship disabled-by-default. The always-on
		// value (approved-guidance injection) works with the tools off.
		if ( $applied < 25 ) {
			$add = array_merge( $add, self::memory_tool_slugs() );
		}

		// v26 — Forminator write (delete-entry) disabled-by-default.
		if ( $applied < 26 ) {
			$add[] = 'elphmcp/forminator-write';
		}

		$merged = array_values( array_unique( array_merge( $existing, $add ) ) );
		update_option( self::OPTION_DISABLED_TOOLS, $merged );
		update_option( self::OPTION_DEFAULTS_APPLIED, (string) self::DEFAULTS_VERSION );
	}

	/**
	 * The per-widget convenience tool slugs removed in 3.0.0 (widget
	 * consolidation). Used by the v5 defaults step to clear orphaned disabled
	 * entries from the stored option.
	 *
	 * @since 3.0.0
	 *
	 * @return string[]
	 */
	public static function removed_widget_tool_slugs(): array {
		return array(
			'elphmcp/add-widget',
			'elphmcp/add-heading', 'elphmcp/add-text-editor', 'elphmcp/add-image',
			'elphmcp/add-button', 'elphmcp/add-video', 'elphmcp/add-icon',
			'elphmcp/add-spacer', 'elphmcp/add-divider', 'elphmcp/add-icon-box',
			'elphmcp/add-accordion', 'elphmcp/add-alert', 'elphmcp/add-counter',
			'elphmcp/add-google-maps', 'elphmcp/add-icon-list', 'elphmcp/add-image-box',
			'elphmcp/add-image-carousel', 'elphmcp/add-progress', 'elphmcp/add-social-icons',
			'elphmcp/add-star-rating', 'elphmcp/add-tabs', 'elphmcp/add-testimonial',
			'elphmcp/add-toggle', 'elphmcp/add-html', 'elphmcp/add-menu-anchor',
			'elphmcp/add-shortcode', 'elphmcp/add-rating', 'elphmcp/add-text-path',
			'elphmcp/add-form', 'elphmcp/add-posts-grid', 'elphmcp/add-countdown',
			'elphmcp/add-price-table', 'elphmcp/add-flip-box', 'elphmcp/add-animated-headline',
			'elphmcp/add-call-to-action', 'elphmcp/add-slides', 'elphmcp/add-testimonial-carousel',
			'elphmcp/add-price-list', 'elphmcp/add-gallery', 'elphmcp/add-share-buttons',
			'elphmcp/add-table-of-contents', 'elphmcp/add-blockquote', 'elphmcp/add-lottie',
			'elphmcp/add-hotspot', 'elphmcp/add-nav-menu', 'elphmcp/add-loop-grid',
			'elphmcp/add-loop-carousel', 'elphmcp/add-media-carousel', 'elphmcp/add-nested-tabs',
			'elphmcp/add-nested-accordion', 'elphmcp/add-portfolio', 'elphmcp/add-author-box',
			'elphmcp/add-login', 'elphmcp/add-code-highlight', 'elphmcp/add-reviews',
			'elphmcp/add-off-canvas', 'elphmcp/add-progress-tracker', 'elphmcp/add-search',
			'elphmcp/add-wc-products', 'elphmcp/add-wc-add-to-cart', 'elphmcp/add-wc-cart',
			'elphmcp/add-wc-checkout', 'elphmcp/add-wc-menu-cart',
		);
	}

	/**
	 * Add the settings page under the Settings menu.
	 *
	 * @since 1.0.0
	 */
	public function add_settings_page(): void {
		$this->hook_suffixes[] = add_menu_page(
			__( 'MCP Tools for Elementor', 'elphmcp' ),
			__( 'ELPHMCP', 'elphmcp' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' ),
			ELPHMCP_URL . 'assets/img/logo.svg',
			58
		);

		foreach ( $this->get_submenus() as $slug => $label ) {
			$this->hook_suffixes[] = add_submenu_page(
				self::PAGE_SLUG,
				$label,
				$label,
				'manage_options',
				$slug,
				array( $this, 'render_page' )
			);
		}

		// Changelog is surfaced as an app-bar button in the header, not the
		// sidebar. We deliberately do NOT remove_submenu_page() it: that drops
		// the page from $submenu, which breaks both user_can_access_admin_page()
		// (parent no longer resolves) and the render hook (admin.php recomputes
		// the page hook to a name with no attached callback → "Cannot load").
		// Instead the sidebar <li> is hidden with CSS in print_menu_icon_style(),
		// so the page stays a normal, fully-renderable submenu reachable by URL.
	}

	/**
	 * Print a tiny inline style on every admin page that constrains our menu
	 * icon to native-dashicon dimensions.
	 *
	 * WordPress renders a PNG menu icon at its natural size, which makes our
	 * 64×64 brand icon overflow the 34px-tall sidebar row. The native dashicon
	 * box is 20×20 with a small vertical inset — replicating that here keeps
	 * the icon visually aligned with Posts/Pages/etc. We inject globally
	 * (not via the ELPHMCP page enqueue) because the WP sidebar shows on every
	 * admin screen, not just ours.
	 *
	 * @since 1.7.2
	 */
	public function print_menu_icon_style(): void {
		echo '<style>'
			. '#toplevel_page_' . esc_attr( self::PAGE_SLUG ) . ' .wp-menu-image img{'
			. 'width:20px;height:20px;padding:7px 0 0;object-fit:contain;opacity:.95;'
			. '}'
			. '#toplevel_page_' . esc_attr( self::PAGE_SLUG ) . ':hover .wp-menu-image img,'
			. '#toplevel_page_' . esc_attr( self::PAGE_SLUG ) . '.current .wp-menu-image img,'
			. '#toplevel_page_' . esc_attr( self::PAGE_SLUG ) . '.wp-has-current-submenu .wp-menu-image img{'
			. 'opacity:1;'
			. '}'
			// Changelog lives in the header app-bar, not the sidebar. It stays a
			// real submenu (so it renders + is URL-accessible); we only hide its
			// sidebar row. :has() hides the whole <li>; the anchor rule is a
			// fallback for browsers without :has() (collapses the row to 0).
			. '#toplevel_page_' . esc_attr( self::PAGE_SLUG ) . ' .wp-submenu li:has(> a[href$="page=' . esc_attr( self::PAGE_SLUG ) . '-changelog"]),'
			. '#toplevel_page_' . esc_attr( self::PAGE_SLUG ) . ' .wp-submenu a[href$="page=' . esc_attr( self::PAGE_SLUG ) . '-changelog"],'
			// History also lives in the app-bar (next to Changelog), not the sidebar.
			. '#toplevel_page_' . esc_attr( self::PAGE_SLUG ) . ' .wp-submenu li:has(> a[href$="page=' . esc_attr( self::PAGE_SLUG ) . '-history"]),'
			. '#toplevel_page_' . esc_attr( self::PAGE_SLUG ) . ' .wp-submenu a[href$="page=' . esc_attr( self::PAGE_SLUG ) . '-history"]{'
			. 'display:none !important;'
			. '}'
			. '</style>';
	}

	/**
	 * Register the settings with the WordPress Settings API.
	 *
	 * @since 1.0.0
	 */
	public function register_settings(): void {
		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_DISABLED_TOOLS,
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => array( $this, 'sanitize_disabled_tools' ),
			)
		);

		// Compact tool mode (dispatcher) — Tools tab. OFF by default; surfaces 3
		// meta-tools (list-tools / get-tool-schema / call-tool) instead of every
		// individual tool for clients that cap the tool count. Registered under the
		// Tools form group so its toggle lives alongside the per-tool grid.
		register_setting(
			self::SETTINGS_GROUP,
			ELPHMCP_Plugin::OPTION_DISPATCHER_MODE,
			array(
				'type'              => 'string',
				'default'           => '0',
				'sanitize_callback' => static function ( $value ) {
					return '1' === (string) $value ? '1' : '0';
				},
			)
		);

		// Themer PHP Templates master switch (Tools tab). Off by default — the
		// feature lets AI author raw PHP region templates, so the admin opts in.
		register_setting(
			self::SETTINGS_GROUP,
			ELPHMCP_Themer_PHP::OPTION_ENABLED,
			array(
				'type'              => 'string',
				'default'           => '0',
				'sanitize_callback' => static function ( $value ) {
					return '1' === (string) $value ? '1' : '0';
				},
			)
		);

		// Content mirror auto-export (Tools tab). Off by default — when on, saving an
		// Elementor page/template also writes its JSON to uploads/elphmcp-content-mirror/
		// for external version control. The MCP export/restore tools work regardless.
		register_setting(
			self::SETTINGS_GROUP,
			ELPHMCP_Content_Mirror::OPTION_ENABLED,
			array(
				'type'              => 'string',
				'default'           => '0',
				'sanitize_callback' => static function ( $value ) {
					return '1' === (string) $value ? '1' : '0';
				},
			)
		);

		// Automatic visual verification (Tools tab). Off by default — it renders
		// the page in a headless browser before and after each edit, which costs
		// seconds per write. The result is attached to the change-ledger entry.
		register_setting(
			self::SETTINGS_GROUP,
			ELPHMCP_Visual_Ledger::OPTION_ENABLED,
			array(
				'type'              => 'string',
				'default'           => '0',
				'sanitize_callback' => static function ( $value ) {
					return '1' === (string) $value ? '1' : '0';
				},
			)
		);

		// Explicit Node.js binary for the render sidecar (Tools tab). Only needed
		// when node is not on PATH and not in one of the probed locations.
		register_setting(
			self::SETTINGS_GROUP,
			ELPHMCP_Visual_Runner::NODE_PATH_OPTION,
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => static function ( $value ) {
					$value = trim( str_replace( "\0", '', sanitize_text_field( (string) $value ) ) );
					if ( '' === $value ) {
						return '';
					}
					// Absolute paths only. A bare "node" would be resolved by the
					// shell against whatever PATH the web server happens to have,
					// which is exactly the ambiguity this setting exists to remove.
					if ( ! preg_match( '#^(/|[A-Za-z]:[\\\\/])#', $value ) ) {
						return '';
					}
					return $value;
				},
			)
		);

		// "Activate Abilities API for ELPHMCP" server gate (Connection tab). On by
		// default; an absent checkbox on submit sanitizes to '0' (off).
		register_setting(
			self::SETTINGS_GROUP_SERVER,
			ELPHMCP_Plugin::OPTION_SERVER_ENABLED,
			array(
				'type'              => 'string',
				'default'           => '1',
				'sanitize_callback' => static function ( $value ) {
					return '1' === (string) $value ? '1' : '0';
				},
			)
		);

		// OAuth sign-in for MCP clients (Connection tab). No stored default — the
		// effective default is "on when HTTPS", enforced by
		// ELPHMCP_OAuth_Server (is_available). The form posts a hidden 0 +
		// checkbox 1 so an unchecked box saves '0'.
		register_setting(
			self::SETTINGS_GROUP_SERVER,
			ELPHMCP_OAuth_Server::OPTION_ENABLED,
			array(
				'type'              => 'string',
				'sanitize_callback' => static function ( $value ) {
					return '1' === (string) $value ? '1' : '0';
				},
			)
		);

		// OpenAI-strict tool schemas (Connection tab). OFF by default — it's only
		// for OpenAI-compatible strict function-calling clients (CrewAI, etc.) and
		// would otherwise break Gemini/Antigravity. (GitHub #42)
		register_setting(
			self::SETTINGS_GROUP_SERVER,
			'elphmcp_strict_schemas',
			array(
				'type'              => 'string',
				'default'           => '0',
				'sanitize_callback' => static function ( $value ) {
					return '1' === (string) $value ? '1' : '0';
				},
			)
		);

		// WP-CLI base command (Connection → 3rd Party Services) — the `wp` launcher
		// used for the shell / background-job path over HTTP (e.g. "wp" or
		// "php /path/to/wp-cli.phar"). Empty = in-process only (WP-CLI stdio).
		register_setting(
			self::SETTINGS_GROUP_SERVICES,
			'elphmcp_wpcli_command',
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => static function ( $value ) {
					return sanitize_text_field( (string) $value );
				},
			)
		);

		// Stock-image provider API keys (Connection → 3rd Party Services sub-tab)
		// — power the stock-image tools (search-images / add-stock-image). All
		// three are free keys. Registered in their own group so that sub-tab's
		// form saves without touching the server-gate toggles. Keys are stored
		// encrypted at rest (ELPHMCP_Secret) and never rendered back to the
		// form: the field posts empty when unchanged (we keep the stored value),
		// a per-field "__clear" checkbox removes it, and a new value is encrypted.
		foreach ( array( ELPHMCP_Unsplash_Client::OPTION, ELPHMCP_Pexels_Client::OPTION, ELPHMCP_Pixabay_Client::OPTION ) as $elphmcp_stock_option ) {
			register_setting(
				self::SETTINGS_GROUP_SERVICES,
				$elphmcp_stock_option,
				array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => static function ( $value ) use ( $elphmcp_stock_option ) {
						// phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php verifies the settings-group nonce before this runs.
						if ( ! empty( $_POST[ $elphmcp_stock_option . '__clear' ] ) ) {
							return '';
						}
						$value = sanitize_text_field( (string) $value );
						if ( '' === $value ) {
							// Unchanged (masked) submit — keep the stored value.
							return (string) get_option( $elphmcp_stock_option, '' );
						}
						// The Settings API can run this callback twice per save;
						// don't re-encrypt an already-encrypted token (would nest).
						if ( ELPHMCP_Secret::is_encrypted( $value ) ) {
							return $value;
						}
						return ELPHMCP_Secret::encrypt( $value );
					},
				)
			);
		}

		// Context page — the site-wide guidance + its on/off toggle.
		register_setting(
			self::SETTINGS_GROUP_CONTEXT,
			ELPHMCP_Site_Context::OPTION_CONTEXT,
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => static function ( $value ) {
					$value = sanitize_textarea_field( (string) $value );
					return mb_substr( $value, 0, ELPHMCP_Site_Context::MAX_CHARS );
				},
			)
		);
		register_setting(
			self::SETTINGS_GROUP_CONTEXT,
			ELPHMCP_Site_Context::OPTION_ENABLED,
			array(
				'type'              => 'string',
				'default'           => '1',
				'sanitize_callback' => static function ( $value ) {
					return '1' === (string) $value ? '1' : '0';
				},
			)
		);

		// Modules tab — the active-modules list + each registered module's own
		// option keys (declared by the module's settings_fields()).
		register_setting(
			self::SETTINGS_GROUP_MODULES,
			ELPHMCP_Module::OPTION_ACTIVE,
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => static function ( $value ) {
					$value = is_array( $value ) ? $value : array();
					return array_values( array_map( 'sanitize_key', $value ) );
				},
			)
		);
		if ( class_exists( 'ELPHMCP_Modules_Registry' ) ) {
			foreach ( ELPHMCP_Modules_Registry::instance()->all() as $elphmcp_module ) {
				// Each module's keys live in the module's own group so its overlay
				// settings form saves independently of the active-modules toggles.
				$elphmcp_group = $elphmcp_module->settings_group();
				foreach ( $elphmcp_module->settings_fields() as $elphmcp_key => $elphmcp_args ) {
					register_setting( $elphmcp_group, $elphmcp_key, $elphmcp_args );
				}
			}
		}
	}

	/**
	 * Sanitize the disabled tools option value.
	 *
	 * The form submits an array of enabled tool slugs. We compute the
	 * disabled list as the difference between all known tools and the
	 * enabled ones submitted.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $input The raw form input.
	 * @return string[] Sanitized array of disabled tool slugs.
	 */
	public function sanitize_disabled_tools( $input ): array {
		$all_tools = $this->get_all_tool_slugs();

		// Only when the Tools settings form is being submitted do we INVERT the
		// posted "enabled" checkboxes into a disabled list. We read the enabled
		// set straight from $_POST (not from $input) so this callback is
		// IDEMPOTENT: WordPress re-runs sanitize_option a second time via
		// add_option() the first time the option is created, and inverting
		// $input twice would zero the result (all -> none). It also keeps
		// programmatic update_option() calls (e.g. the default-disabled seeder)
		// from being inverted at all.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php verifies the settings nonce before sanitization runs.
		$is_settings_form = isset( $_POST['option_page'] )
			&& self::SETTINGS_GROUP === sanitize_text_field( wp_unslash( $_POST['option_page'] ) );

		if ( $is_settings_form ) {
			$enabled = array();
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( isset( $_POST[ self::OPTION_DISABLED_TOOLS ] ) && is_array( $_POST[ self::OPTION_DISABLED_TOOLS ] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Missing
				$enabled = array_map( 'sanitize_text_field', wp_unslash( $_POST[ self::OPTION_DISABLED_TOOLS ] ) );
			}
			// Disabled = all tools minus the ones that were checked (enabled).
			return array_values( array_diff( $all_tools, $enabled ) );
		}

		// Any other context: $input is already the final disabled list (e.g. the
		// default-disabled seeder). Clean against the known slugs and return —
		// this is idempotent, so a second sanitize pass leaves it unchanged.
		if ( ! is_array( $input ) ) {
			return array();
		}
		return array_values( array_intersect( $all_tools, array_map( 'sanitize_text_field', $input ) ) );
	}

	/**
	 * Enqueue admin CSS on our settings page only.
	 *
	 * @since 1.0.0
	 *
	 * @param string $hook The current admin page hook.
	 */
	public function enqueue_assets( string $hook ): void {
		if ( ! in_array( $hook, $this->hook_suffixes, true ) ) {
			return;
		}

		$css_path = ELPHMCP_DIR . 'assets/css/admin.css';
		$js_path  = ELPHMCP_DIR . 'assets/js/admin.js';

		// Some security software and hosts rename or quarantine .js files on
		// upload (admin.js -> admin.j_), which makes the script 404 and silently
		// breaks JS-driven features like the Connection-tab config generator. If
		// the asset is missing, warn the admin with an actionable fix instead of
		// failing silently. (GitHub #44)
		if ( ! file_exists( $js_path ) ) {
			add_action( 'admin_notices', array( $this, 'notice_missing_js_asset' ) );
		}

		// Use filemtime in dev (when WP_DEBUG is on) so iterating on CSS/JS doesn't get stuck
		// behind a cached file under the same plugin version. Falls back to ELPHMCP_VERSION.
		$css_ver = ( defined( 'WP_DEBUG' ) && WP_DEBUG && file_exists( $css_path ) ) ? filemtime( $css_path ) : ELPHMCP_VERSION;
		$js_ver  = ( defined( 'WP_DEBUG' ) && WP_DEBUG && file_exists( $js_path ) ) ? filemtime( $js_path ) : ELPHMCP_VERSION;

		if ( file_exists( $css_path ) ) {
			wp_enqueue_style(
				'elementor-mcp-admin',
				ELPHMCP_URL . 'assets/css/admin.css',
				array(),
				$css_ver
			);
		}

		// No script on disk -> nothing to enqueue or localize (the notice above
		// tells the admin how to fix it).
		if ( ! file_exists( $js_path ) ) {
			return;
		}

		wp_enqueue_script(
			'elementor-mcp-admin',
			ELPHMCP_URL . 'assets/js/admin.js',
			array(),
			$js_ver,
			true
		);

		// Sandbox cloud/marketplace button state machine (no-op unless the page
		// renders .elphmcp-sb-cloud clusters).
		$sb_js = ELPHMCP_DIR . 'assets/js/sandbox-cloud.js';
		if ( file_exists( $sb_js ) ) {
			wp_enqueue_script( 'elphmcp-sandbox-cloud', ELPHMCP_URL . 'assets/js/sandbox-cloud.js', array(), (string) filemtime( $sb_js ), true );
		}

		wp_localize_script(
			'elementor-mcp-admin',
			'elphmcpToolsAdmin',
			array(
				'copied'      => __( 'Copied!', 'elphmcp' ),
				'copy'        => __( 'Copy', 'elphmcp' ),
				'download'    => __( 'Download', 'elphmcp' ),
				'mcpEndpoint' => rest_url( 'mcp/elphmcp-server' ),
				'oauthEnabled' => class_exists( 'ELPHMCP_OAuth_Server' ) && ELPHMCP_OAuth_Server::is_enabled(),
				'oauthSignin'  => __( 'The next time your AI client connects, your browser opens so you can authorize it. Approve to finish connecting.', 'elphmcp' ),
				/* translators: %s: client label */
				'genFirst'     => __( 'Generate your credentials above, the config for %s then appears here.', 'elphmcp' ),
				'siteUrl'     => site_url(),
				'restMeUrl'   => rest_url( 'wp/v2/users/me' ),
				// Only the filename — never the absolute server path. The proxy runs
				// on the CLIENT machine, so the server path is both useless to the
				// user and a needless path disclosure (F-020). The UI points users at
				// the npx runner or their own local copy of the proxy.
				'proxyPath'   => 'mcp-proxy.mjs',
				// Connection auth self-test (#41).
				'authTesting' => __( 'Testing…', 'elphmcp' ),
				'authOk'      => __( '✓ Authentication works, your AI client should connect successfully.', 'elphmcp' ),
				'authFail'    => __( '✗ Authentication failed (HTTP %d). If the credentials are correct, your server is stripping the Authorization header, see the fix below.', 'elphmcp' ),
				'authError'   => __( 'Could not reach the REST API to test. Check the site URL and that the REST API is enabled.', 'elphmcp' ),
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'createPwNonce' => wp_create_nonce( 'elphmcp_create_app_password' ),
				'trackPromptNonce' => wp_create_nonce( 'elphmcp_track_prompt_copy' ),
				'generating'    => __( 'Generating…', 'elphmcp' ),
				'pwCreated'     => __( 'Application password created, save it below, it is shown only once.', 'elphmcp' ),
				'syncing'       => __( 'Syncing…', 'elphmcp' ),
				// Brand Kits.
				'applying'      => __( 'Applying…', 'elphmcp' ),
				'restoring'     => __( 'Restoring…', 'elphmcp' ),
				/* translators: %s: brand kit title */
				'applyKitTitle' => __( 'Apply "%s" brand kit?', 'elphmcp' ),
				/* translators: %s: brand kit title */
				'kitApplied'    => __( '%s applied.', 'elphmcp' ),
				'restoreConfirm'     => __( 'Restore global colors and typography from this backup?', 'elphmcp' ),
				'viewSite'           => __( 'View site →', 'elphmcp' ),
				// Connection-tab client picker + .mcpb bundle.
				'connectionClients'  => self::connection_clients(),
				'mcpbNonce'          => wp_create_nonce( self::NONCE_DOWNLOAD_MCPB ),
				'adminPostUrl'       => admin_url( 'admin-post.php' ),
				'siteContextBase'      => ELPHMCP_Site_Context::default_base(),
				'siteContextDelimiter' => ELPHMCP_Site_Context::DELIMITER,
			)
		);

		// Modules tab: the bulk-optimizer progress UI.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only page routing.
		if ( isset( $_GET['page'] ) && ( self::PAGE_SLUG . '-modules' ) === sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			$bulk_path = ELPHMCP_DIR . 'assets/js/modules-bulk.js';
			if ( file_exists( $bulk_path ) && class_exists( 'ELPHMCP_Bulk_Optimizer' ) ) {
				$bulk_ver = ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? filemtime( $bulk_path ) : ELPHMCP_VERSION;
				wp_enqueue_script( 'elphmcp-modules-bulk', ELPHMCP_URL . 'assets/js/modules-bulk.js', array(), $bulk_ver, true );
				wp_localize_script(
					'elphmcp-modules-bulk',
					'elphmcpToolsModules',
					array(
						'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
						'nonce'         => wp_create_nonce( ELPHMCP_Bulk_Optimizer::NONCE ),
						'batchAction'   => ELPHMCP_Bulk_Optimizer::ACTION_BATCH,
						'restoreAction' => ELPHMCP_Bulk_Optimizer::ACTION_RESTORE,
						'batchSize'     => 10,
						'optimizing'    => __( 'Optimizing…', 'elphmcp' ),
						'restoring'     => __( 'Restoring…', 'elphmcp' ),
						'done'          => __( 'Done', 'elphmcp' ),
						'unsaved'       => __( 'Unsaved changes, click Save Modules to apply.', 'elphmcp' ),
					)
				);
			}
		}
	}

	/**
	 * Admin notice shown when assets/js/admin.js is missing from the plugin
	 * folder — usually because security software or a host renamed/quarantined
	 * the .js file on upload (e.g. admin.js -> admin.j_). Without it, JS-driven
	 * features (the Connection-tab config generator, tool toggles, etc.) silently
	 * do nothing, so we surface a precise, actionable message. (GitHub #44)
	 *
	 * @since 2.1.0
	 */
	public function notice_missing_js_asset(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Detect a mangled copy so we can name the exact file to restore.
		$dir     = ELPHMCP_DIR . 'assets/js/';
		$mangled = '';
		foreach ( array( 'admin.j_', 'admin.js_', 'admin._s', 'admin.js.quarantine' ) as $candidate ) {
			if ( file_exists( $dir . $candidate ) ) {
				$mangled = $candidate;
				break;
			}
		}

		echo '<div class="notice notice-error"><p><strong>ELPHMCP:</strong> ';
		echo esc_html__( 'A required script is missing, assets/js/admin.js was not found in the plugin folder, so admin features like the Connection-tab config generator will not work.', 'elphmcp' );
		echo ' ';
		if ( '' !== $mangled ) {
			printf(
				/* translators: %s: the mangled filename found, e.g. admin.j_ */
				esc_html__( 'It looks like security software renamed it to assets/js/%s, rename that file back to admin.js.', 'elphmcp' ),
				esc_html( $mangled )
			);
		} else {
			echo esc_html__( 'Some security software and hosts rename or quarantine .js files on upload. Re-upload a fresh copy of the plugin from the official release, and restore assets/js/admin.js if your host renamed it.', 'elphmcp' );
		}
		echo '</p></div>';
	}

	/**
	 * AJAX: create a fresh Application Password for a chosen administrator.
	 *
	 * Returns the chunked plaintext password once so the Connection tab can drop
	 * it straight into the generated client configs — no profile visit needed.
	 *
	 * @since 1.8.3
	 */
	public function ajax_create_app_password(): void {
		check_ajax_referer( 'elphmcp_create_app_password', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'elphmcp' ) ), 403 );
		}

		$user_id = isset( $_POST['user_id'] ) ? absint( wp_unslash( $_POST['user_id'] ) ) : 0;
		if ( ! $user_id ) {
			wp_send_json_error( array( 'message' => __( 'No user selected.', 'elphmcp' ) ), 400 );
		}

		$user = get_userdata( $user_id );
		if ( ! $user ) {
			wp_send_json_error( array( 'message' => __( 'That user no longer exists.', 'elphmcp' ) ), 404 );
		}

		// Only administrators, and only those the current user is allowed to edit.
		if ( ! user_can( $user, 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Application passwords can only be generated for administrator accounts here.', 'elphmcp' ) ), 403 );
		}
		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot manage application passwords for this user.', 'elphmcp' ) ), 403 );
		}

		if ( ! class_exists( 'WP_Application_Passwords' ) ) {
			wp_send_json_error( array( 'message' => __( 'Application Passwords are not supported on this WordPress version.', 'elphmcp' ) ), 400 );
		}

		// Application passwords only authenticate over HTTPS (or a local environment),
		// so refuse to mint one that could not actually be used to connect.
		if ( ! is_ssl() && 'local' !== wp_get_environment_type() ) {
			wp_send_json_error(
				array(
					'message' => __( 'Application Passwords require HTTPS. Load this site over https:// (or use the WP-CLI connection method for local development).', 'elphmcp' ),
				),
				400
			);
		}

		$app_name = sprintf(
			/* translators: %s: current date and time */
			__( 'ELPHMCP (MCP), %s', 'elphmcp' ),
			gmdate( 'Y-m-d H:i' )
		);

		$created = \WP_Application_Passwords::create_new_application_password( $user_id, array( 'name' => $app_name ) );

		if ( is_wp_error( $created ) ) {
			wp_send_json_error( array( 'message' => $created->get_error_message() ), 400 );
		}

		$raw_password = isset( $created[0] ) ? $created[0] : '';
		if ( '' === $raw_password ) {
			wp_send_json_error( array( 'message' => __( 'Could not create an application password.', 'elphmcp' ) ), 500 );
		}

		wp_send_json_success(
			array(
				'username' => $user->user_login,
				'password' => \WP_Application_Passwords::chunk_password( $raw_password ),
				'name'     => $app_name,
			)
		);
	}

	/**
	 * AJAX: activate/deactivate a generated widget from the Widget Builder tab.
	 *
	 * @since 1.9.0
	 */
	public function ajax_toggle_widget(): void {
		check_ajax_referer( 'elphmcp_widgets', 'nonce' );
		if ( ! class_exists( 'ELPHMCP_Widget_Store' ) || ! ELPHMCP_Widget_Store::user_has_access() ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'elphmcp' ) ), 403 );
		}
		$widget_id = isset( $_POST['widget_id'] ) ? absint( wp_unslash( $_POST['widget_id'] ) ) : 0;
		$status    = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
		if ( ! $widget_id || ! in_array( $status, array( 'active', 'draft' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'elphmcp' ) ), 400 );
		}
		$res = ELPHMCP_Widget_Store::set_status( $widget_id, $status );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}
		wp_send_json_success( $res );
	}

	/**
	 * AJAX: delete a generated widget from the Widget Builder tab.
	 *
	 * @since 1.9.0
	 */
	public function ajax_delete_widget(): void {
		check_ajax_referer( 'elphmcp_widgets', 'nonce' );
		if ( ! class_exists( 'ELPHMCP_Widget_Store' ) || ! ELPHMCP_Widget_Store::user_has_access() ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'elphmcp' ) ), 403 );
		}
		$widget_id = isset( $_POST['widget_id'] ) ? absint( wp_unslash( $_POST['widget_id'] ) ) : 0;
		if ( ! $widget_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'elphmcp' ) ), 400 );
		}
		$res = ELPHMCP_Widget_Store::delete( $widget_id );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}
		wp_send_json_success( $res );
	}

	/**
	 * AJAX: activate/deactivate a generated Gutenberg block from the Blocks tab.
	 *
	 * @since 3.7.0
	 */
	public function ajax_toggle_block(): void {
		check_ajax_referer( 'elphmcp_blocks', 'nonce' );
		if ( ! class_exists( 'ELPHMCP_Block_Store' ) || ! ELPHMCP_Block_Store::user_has_access() ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'elphmcp' ) ), 403 );
		}
		$block_id = isset( $_POST['block_id'] ) ? absint( wp_unslash( $_POST['block_id'] ) ) : 0;
		$status   = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
		if ( ! $block_id || ! in_array( $status, array( 'active', 'draft' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'elphmcp' ) ), 400 );
		}
		$res = ELPHMCP_Block_Store::instance()->set_status( $block_id, $status );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}
		wp_send_json_success( $res );
	}

	/**
	 * AJAX: delete a generated Gutenberg block from the Blocks tab.
	 *
	 * @since 3.7.0
	 */
	public function ajax_delete_block(): void {
		check_ajax_referer( 'elphmcp_blocks', 'nonce' );
		if ( ! class_exists( 'ELPHMCP_Block_Store' ) || ! ELPHMCP_Block_Store::user_has_access() ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'elphmcp' ) ), 403 );
		}
		$block_id = isset( $_POST['block_id'] ) ? absint( wp_unslash( $_POST['block_id'] ) ) : 0;
		if ( ! $block_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'elphmcp' ) ), 400 );
		}
		$res = ELPHMCP_Block_Store::instance()->delete( $block_id );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}
		wp_send_json_success( $res );
	}

	/**
	 * Guards a Memory AJAX request (nonce + Pro/cap). wp_die/returns on failure.
	 *
	 * @since 3.7.0
	 */
	private function memory_ajax_guard(): void {
		check_ajax_referer( 'elphmcp_memory', 'nonce' );
		if ( ! class_exists( 'ELPHMCP_Memory_Store' ) || ! ELPHMCP_Memory_Store::user_has_access() ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'elphmcp' ) ), 403 );
		}
	}

	/**
	 * AJAX: approve/reject/toggle a guidance entry from the Memory tab.
	 *
	 * @since 3.7.0
	 */
	public function ajax_memory_set_status(): void {
		$this->memory_ajax_guard();
		$id     = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
		if ( ! $id || ! in_array( $status, array( 'publish', 'pending', 'draft', 'trash' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'elphmcp' ) ), 400 );
		}
		$ok = ELPHMCP_Memory_Store::instance()->set_guidance_status( $id, $status );
		$ok ? wp_send_json_success( array( 'id' => $id, 'status' => $status ) )
			: wp_send_json_error( array( 'message' => __( 'Not found.', 'elphmcp' ) ), 400 );
	}

	/**
	 * AJAX: create (admin, approved) or edit a guidance entry from the Memory tab.
	 *
	 * @since 3.7.0
	 */
	public function ajax_memory_save_guidance(): void {
		$this->memory_ajax_guard();
		$store = ELPHMCP_Memory_Store::instance();
		$id    = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		$type  = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		$body  = isset( $_POST['body'] ) ? sanitize_textarea_field( wp_unslash( $_POST['body'] ) ) : '';
		if ( ! in_array( $type, ELPHMCP_Memory_Store::TYPES, true ) || '' === trim( $body ) ) {
			wp_send_json_error( array( 'message' => __( 'A type and non-empty guidance are required.', 'elphmcp' ) ), 400 );
		}
		if ( $id > 0 ) {
			$store->update_guidance( $id, array( 'type' => $type, 'body' => $body, 'title' => wp_trim_words( $body, 8, '' ) ) );
			wp_send_json_success( array( 'id' => $id ) );
		}
		$new = $store->add_guidance( array(
			'title'  => wp_trim_words( $body, 8, '' ),
			'body'   => $body,
			'type'   => $type,
			'source' => 'admin',
			'status' => 'publish',
		) );
		is_wp_error( $new )
			? wp_send_json_error( array( 'message' => $new->get_error_message() ), 400 )
			: wp_send_json_success( array( 'id' => (int) $new ) );
	}

	/**
	 * AJAX: persist Memory settings (auto-summarize, require-approval).
	 *
	 * @since 3.7.0
	 */
	public function ajax_memory_save_settings(): void {
		$this->memory_ajax_guard();
		if ( isset( $_POST['auto_summarize'] ) ) {
			update_option( 'elphmcp_memory_auto_summarize', '1' === sanitize_text_field( wp_unslash( $_POST['auto_summarize'] ) ) ? '1' : '0' );
		}
		if ( isset( $_POST['require_approval'] ) ) {
			update_option( 'elphmcp_memory_require_approval', '1' === sanitize_text_field( wp_unslash( $_POST['require_approval'] ) ) ? '1' : '0' );
		}
		wp_send_json_success( array( 'saved' => true ) );
	}

	/**
	 * AJAX: create or update a PHP snippet draft from the Sandbox tab. Validates
	 * and refuses critical findings (returning them so the form can show why).
	 *
	 * @since 2.1.0
	 */
	public function ajax_save_php_snippet(): void {
		check_ajax_referer( 'elphmcp_php_snippets', 'nonce' );
		if ( ! class_exists( 'ELPHMCP_PHP_Snippet_Store' ) || ! ELPHMCP_PHP_Snippet_Store::can_edit() ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to manage PHP snippets (requires manage_options and unfiltered_html).', 'elphmcp' ) ), 403 );
		}
		$id = isset( $_POST['snippet_id'] ) ? absint( wp_unslash( $_POST['snippet_id'] ) ) : 0;
		// Code is raw PHP: keep it verbatim (unslash only). It is never executed
		// here — it is validated and stored; execution requires later activation.
		$args = array(
			'title'    => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '',
			'code'     => isset( $_POST['code'] ) ? wp_unslash( (string) $_POST['code'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- raw PHP source, validated by the snippet validator, never executed here.
			'context'  => isset( $_POST['context'] ) ? sanitize_key( wp_unslash( $_POST['context'] ) ) : 'shortcode',
			'hook'     => isset( $_POST['hook'] ) ? sanitize_text_field( wp_unslash( $_POST['hook'] ) ) : '',
			'priority' => isset( $_POST['priority'] ) ? absint( wp_unslash( $_POST['priority'] ) ) : 10,
		);

		$res = $id
			? ELPHMCP_PHP_Snippet_Store::update( $id, $args )
			: ELPHMCP_PHP_Snippet_Store::create_draft( $args );

		if ( is_wp_error( $res ) ) {
			$data    = $res->get_error_data();
			$payload = array( 'message' => $res->get_error_message() );
			if ( is_array( $data ) && isset( $data['validation'] ) ) {
				$payload['validation'] = $data['validation'];
			}
			wp_send_json_error( $payload, 400 );
		}
		wp_send_json_success( $res );
	}

	/**
	 * AJAX: activate/deactivate a PHP snippet (the human approval gate).
	 * Activation re-validates and writes the executable file.
	 *
	 * @since 2.1.0
	 */
	public function ajax_toggle_php_snippet(): void {
		check_ajax_referer( 'elphmcp_php_snippets', 'nonce' );
		if ( ! class_exists( 'ELPHMCP_PHP_Snippet_Store' ) || ! ELPHMCP_PHP_Snippet_Store::can_edit() ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'elphmcp' ) ), 403 );
		}
		$id     = isset( $_POST['snippet_id'] ) ? absint( wp_unslash( $_POST['snippet_id'] ) ) : 0;
		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
		if ( ! $id || ! in_array( $status, array( 'active', 'draft' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'elphmcp' ) ), 400 );
		}
		$res = ELPHMCP_PHP_Snippet_Store::set_status( $id, $status );
		if ( is_wp_error( $res ) ) {
			$data    = $res->get_error_data();
			$payload = array( 'message' => $res->get_error_message() );
			if ( is_array( $data ) && isset( $data['validation'] ) ) {
				$payload['validation'] = $data['validation'];
			}
			wp_send_json_error( $payload, 400 );
		}
		wp_send_json_success( $res );
	}

	/**
	 * AJAX: delete a PHP snippet from the Sandbox tab.
	 *
	 * @since 2.1.0
	 */
	public function ajax_delete_php_snippet(): void {
		check_ajax_referer( 'elphmcp_php_snippets', 'nonce' );
		if ( ! class_exists( 'ELPHMCP_PHP_Snippet_Store' ) || ! ELPHMCP_PHP_Snippet_Store::can_edit() ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'elphmcp' ) ), 403 );
		}
		$id = isset( $_POST['snippet_id'] ) ? absint( wp_unslash( $_POST['snippet_id'] ) ) : 0;
		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'elphmcp' ) ), 400 );
		}
		$res = ELPHMCP_PHP_Snippet_Store::delete( $id );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}
		wp_send_json_success( $res );
	}

	/**
	 * admin-post.php callback: build + stream a Claude Desktop .mcpb bundle
	 * with the chosen admin's credentials baked in. POST body: user_id,
	 * app_password, _elphmcp_nonce. Halts execution at the end.
	 *
	 * @since 3.0.0
	 */
	public function handle_download_mcpb(): void {
		if (
			! isset( $_POST['_elphmcp_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_elphmcp_nonce'] ) ), self::NONCE_DOWNLOAD_MCPB )
		) {
			wp_die( esc_html__( 'Invalid request.', 'elphmcp' ), '', array( 'response' => 403 ) );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to download this.', 'elphmcp' ), '', array( 'response' => 403 ) );
		}

		$user_id = isset( $_POST['user_id'] ) ? absint( wp_unslash( $_POST['user_id'] ) ) : 0;
		$user    = $user_id ? get_userdata( $user_id ) : false;
		if ( ! $user || ! current_user_can( 'edit_user', $user_id ) || ! user_can( $user_id, 'manage_options' ) ) {
			wp_die( esc_html__( 'Pick a valid administrator account.', 'elphmcp' ), '', array( 'response' => 400 ) );
		}

		// The app password was generated on the page (Step 1) and POSTed back —
		// same-origin, nonce-gated, the admin's own credential.
		$app_password = isset( $_POST['app_password'] ) ? sanitize_text_field( wp_unslash( $_POST['app_password'] ) ) : '';
		if ( '' === $app_password ) {
			wp_die( esc_html__( 'Generate an Application Password first, then download the bundle.', 'elphmcp' ), '', array( 'response' => 400 ) );
		}

		$manifest = ELPHMCP_Mcpb_Builder::build_manifest( home_url(), $user->user_login, $app_password );
		$tmp      = ELPHMCP_Mcpb_Builder::build_zip( $manifest );
		if ( is_wp_error( $tmp ) ) {
			wp_die( esc_html( $tmp->get_error_message() ), '', array( 'response' => 500 ) );
		}

		// Safety net: the temp file holds a live Application Password. Guarantee
		// it is removed even if streaming aborts (fatal, memory limit, etc.) —
		// the explicit unlink after readfile() handles the normal fast path.
		register_shutdown_function(
			static function () use ( $tmp ) {
				if ( file_exists( $tmp ) ) {
					@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				}
			}
		);

		$host     = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$filename = 'elphmcp-' . sanitize_file_name( $host ?: 'site' ) . '.mcpb';

		nocache_headers();
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . filesize( $tmp ) );
		header( 'X-Content-Type-Options: nosniff' );
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}
		readfile( $tmp );
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		exit;
	}

	/**
	 * Nonce'd admin-post URL that exports one sandbox artifact (block/widget/
	 * snippet) as a portable JSON bundle download. Mirrors delete_change_url().
	 *
	 * @since 3.7.0
	 *
	 * @param string $kind One of 'block' | 'widget' | 'snippet'.
	 * @param int    $id   The artifact's local post ID.
	 * @return string
	 */
	public static function sandbox_export_url( string $kind, int $id ): string {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION_EXPORT_ARTIFACT,
					'kind'   => $kind,
					'id'     => $id,
				),
				admin_url( 'admin-post.php' )
			),
			self::NONCE_SANDBOX_BUNDLE
		);
	}

	/**
	 * admin-post.php callback: stream one sandbox artifact (custom block,
	 * custom widget, or PHP snippet) as a portable, checksum-verified JSON
	 * bundle download. GET: kind, id, _wpnonce. Halts execution at the end.
	 *
	 * Reuses ELPHMCP_Sandbox_Cloud_Abilities::resolve_artifact() — the same
	 * resolver the MCP export-sandbox-artifact tool uses — so a block export
	 * cleanly fails here (no fatal) on a site without the Pro overlay.
	 *
	 * @since 3.7.0
	 */
	public function handle_export_artifact(): void {
		check_admin_referer( self::NONCE_SANDBOX_BUNDLE );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'elphmcp' ), '', array( 'response' => 403 ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already verified above via check_admin_referer().
		$kind = isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already verified above via check_admin_referer().
		$id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;

		if ( ! in_array( $kind, ELPHMCP_Sandbox_Bundle::KINDS, true ) ) {
			wp_die( esc_html__( 'Unsupported sandbox artifact kind.', 'elphmcp' ), '', array( 'response' => 400 ) );
		}

		$artifact = ( new ELPHMCP_Sandbox_Cloud_Abilities() )->resolve_artifact( $kind );
		if ( null === $artifact ) {
			wp_die( esc_html__( 'That artifact kind is unavailable on this site (it may require ELPHMCP Pro).', 'elphmcp' ), '', array( 'response' => 400 ) );
		}

		$bundle = $artifact->to_bundle( $id );
		if ( is_wp_error( $bundle ) ) {
			wp_die( esc_html( $bundle->get_error_message() ), '', array( 'response' => 400 ) );
		}

		$filename = sanitize_file_name( 'elphmcp-' . $kind . '-' . $id . '.json' );

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}
		echo wp_json_encode( $bundle, JSON_PRETTY_PRINT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- streamed JSON download body, not HTML.
		exit;
	}

	/**
	 * admin-post.php callback: import an uploaded sandbox artifact bundle
	 * (custom block, custom widget, or PHP snippet) as a new local draft.
	 * POST (multipart): the `bundle` file upload, `_wpnonce`. Redirects back
	 * to the pillar view for the imported kind with a minimal notice query
	 * arg. Halts execution at the end.
	 *
	 * Validates the upload (present, no error, size-capped, .json extension,
	 * decodes to an array) then defers to ELPHMCP_Sandbox_Bundle::validate()
	 * (schema version, kind, checksum) before resolving the artifact and
	 * calling apply_bundle() — a block import on a non-Pro site resolves to
	 * null and redirects with a clean notice, never a fatal.
	 *
	 * @since 3.7.0
	 */
	public function handle_import_artifact(): void {
		check_admin_referer( self::NONCE_SANDBOX_BUNDLE );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'elphmcp' ), '', array( 'response' => 403 ) );
		}

		$back = menu_page_url( 'elphmcp-widgets', false );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- $_FILES superglobal; every field is validated below before use.
		$file = isset( $_FILES['bundle'] ) && is_array( $_FILES['bundle'] ) ? $_FILES['bundle'] : array();

		if ( empty( $file ) || ! isset( $file['error'] ) || UPLOAD_ERR_OK !== $file['error'] ) {
			wp_safe_redirect( add_query_arg( 'import_error', rawurlencode( __( 'No bundle file was uploaded, or the upload failed.', 'elphmcp' ) ), $back ) );
			exit;
		}

		$max_bytes = 2 * MB_IN_BYTES;
		if ( ! isset( $file['size'] ) || $file['size'] <= 0 || $file['size'] > $max_bytes ) {
			wp_safe_redirect( add_query_arg( 'import_error', rawurlencode( __( 'The bundle file is empty or larger than 2 MB.', 'elphmcp' ) ), $back ) );
			exit;
		}

		$name = isset( $file['name'] ) ? sanitize_file_name( wp_unslash( $file['name'] ) ) : '';
		if ( '.json' !== strtolower( substr( $name, -5 ) ) ) {
			wp_safe_redirect( add_query_arg( 'import_error', rawurlencode( __( 'The bundle must be a .json file.', 'elphmcp' ) ), $back ) );
			exit;
		}

		$tmp_name = isset( $file['tmp_name'] ) ? wp_unslash( $file['tmp_name'] ) : '';
		if ( '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
			wp_safe_redirect( add_query_arg( 'import_error', rawurlencode( __( 'The upload could not be read.', 'elphmcp' ) ), $back ) );
			exit;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading a validated PHP-upload tmp file (is_uploaded_file() checked above), not a remote URL.
		$contents = file_get_contents( $tmp_name );
		$data     = ( false !== $contents ) ? json_decode( $contents, true ) : null;

		if ( ! is_array( $data ) ) {
			wp_safe_redirect( add_query_arg( 'import_error', rawurlencode( __( 'The bundle is not valid JSON.', 'elphmcp' ) ), $back ) );
			exit;
		}

		$valid = ELPHMCP_Sandbox_Bundle::validate( $data );
		if ( is_wp_error( $valid ) ) {
			wp_safe_redirect( add_query_arg( 'import_error', rawurlencode( $valid->get_error_message() ), $back ) );
			exit;
		}

		$kind     = (string) $data['kind'];
		$artifact = ( new ELPHMCP_Sandbox_Cloud_Abilities() )->resolve_artifact( $kind );
		if ( null === $artifact ) {
			wp_safe_redirect(
				add_query_arg(
					'import_error',
					rawurlencode(
						sprintf(
							/* translators: %s: artifact kind (e.g. "block") */
							__( 'The "%s" artifact kind requires ELPHMCP Pro.', 'elphmcp' ),
							$kind
						)
					),
					$back
				)
			);
			exit;
		}

		$new_id = $artifact->apply_bundle( $data );
		if ( is_wp_error( $new_id ) ) {
			wp_safe_redirect( add_query_arg( 'import_error', rawurlencode( $new_id->get_error_message() ), $back ) );
			exit;
		}

		$view_by_kind = array(
			'block'   => 'blocks',
			'widget'  => 'widgets',
			'snippet' => 'snippets',
		);
		$view         = isset( $view_by_kind[ $kind ] ) ? $view_by_kind[ $kind ] : 'overview';

		wp_safe_redirect(
			add_query_arg(
				array(
					'view'     => $view,
					'imported' => '1',
				),
				$back
			)
		);
		exit;
	}

	/**
	 * Build the headline stat cards shown on the Dashboard.
	 *
	 * Always includes Total Tools, Active, and Pro Tools. Prompts, Brand Kits,
	 * and Templates are appended only when their module is active (and, for the
	 * Pro-gated counts, when a value is available) — mirroring the module-tab
	 * visibility rules. Each entry is `key`/`value`/`label`; the view maps `key`
	 * to an icon.
	 *
	 * @since 3.1.0
	 * @return array<int,array{key:string,value:int,label:string}>
	 */
	public function get_dashboard_stats(): array {
		$stats = array(
			array( 'key' => 'tools', 'value' => (int) $this->get_total_tool_count(), 'label' => __( 'Total Tools', 'elphmcp' ) ),
			array( 'key' => 'active', 'value' => (int) $this->get_enabled_tool_count(), 'label' => __( 'Active', 'elphmcp' ) ),
		);

		// Count Pro tools.
		$pro_count = 0;
		foreach ( $this->get_all_tools() as $category ) {
			foreach ( $category['tools'] as $tool ) {
				if ( in_array( 'pro', $tool['badges'], true ) || in_array( 'elementor-pro', $tool['badges'], true ) ) {
					$pro_count++;
				}
			}
		}
		$stats[] = array( 'key' => 'pro', 'value' => $pro_count, 'label' => __( 'Pro Tools', 'elphmcp' ) );

		// Count prompts. For Pro sites with a synced bundle, use the actual
		// premium-library count (matches the Prompts tab). Otherwise count the
		// bundled sample files in prompts/.
		if ( $this->module_tab_visible( 'prompts' ) ) {
			$prompt_count = 0;
			if ( class_exists( 'ELPHMCP_Pro_Prompts' ) && ELPHMCP_Pro_Prompts::user_has_access() ) {
				$prompt_count = ELPHMCP_Pro_Prompts::cached_count();
			}
			if ( 0 === $prompt_count ) {
				$prompts_dir  = ELPHMCP_DIR . 'prompts/';
				$prompt_files = is_dir( $prompts_dir ) ? glob( $prompts_dir . '*.md' ) : array();
				$prompt_count = count( $prompt_files );
			}
			$stats[] = array( 'key' => 'prompts', 'value' => (int) $prompt_count, 'label' => __( 'Prompts', 'elphmcp' ) );
		}

		// Brand kits: Pro shows the cached remote library count; everyone else
		// shows the bundled free-kit count (applying is a free feature).
		if ( $this->module_tab_visible( 'brand-kits' ) ) {
			$brand_kit_count = 0;
			$show_brand_kits = false;
			if ( class_exists( 'ELPHMCP_Pro_Brand_Kits' ) && ELPHMCP_Pro_Brand_Kits::user_has_access() ) {
				$brand_kit_count = ELPHMCP_Pro_Brand_Kits::count_cached_kits();
				$show_brand_kits = true;
			} elseif ( class_exists( 'ELPHMCP_Free_Brand_Kits' ) ) {
				$brand_kit_count = ELPHMCP_Free_Brand_Kits::count_kits();
				$show_brand_kits = $brand_kit_count > 0;
			}
			if ( $show_brand_kits ) {
				$stats[] = array( 'key' => 'brand-kits', 'value' => (int) $brand_kit_count, 'label' => __( 'Brand Kits', 'elphmcp' ) );
			}
		}

		// Templates: Pro shows the templates-library total (sum across
		// categories). Hidden for free users and when the bundle can't be fetched.
		if ( $this->module_tab_visible( 'templates' ) && class_exists( 'ELPHMCP_Pro_Templates' ) && ELPHMCP_Pro_Templates::user_has_access() ) {
			$template_count  = 0;
			$elphmcp_tpl_bundle = ELPHMCP_Pro_Templates::get_bundle();
			if ( ! is_wp_error( $elphmcp_tpl_bundle ) && is_array( $elphmcp_tpl_bundle ) && ! empty( $elphmcp_tpl_bundle['categories'] ) ) {
				foreach ( $elphmcp_tpl_bundle['categories'] as $elphmcp_tpl_cat ) {
					$template_count += is_array( $elphmcp_tpl_cat['templates'] ?? null ) ? count( $elphmcp_tpl_cat['templates'] ) : 0;
				}
			}
			if ( $template_count > 0 ) {
				$stats[] = array( 'key' => 'templates', 'value' => $template_count, 'label' => __( 'Templates', 'elphmcp' ) );
			}
		}

		return $stats;
	}

	/**
	 * Render the settings page.
	 *
	 * @since 1.0.0
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$active_tab = $this->get_active_tab();

		?>
		<div class="wrap elementor-mcp-admin">
			<h1><?php esc_html_e( 'MCP Tools for WordPress & Page Builders', 'elphmcp' ); ?></h1>

			<?php
			// Success notice after a Settings API save (options.php redirects back
			// with settings-updated=true). Shown for any ELPHMCP settings tab.
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- options.php verifies the settings nonce before redirecting.
			if ( isset( $_GET['settings-updated'] ) && 'true' === sanitize_text_field( wp_unslash( $_GET['settings-updated'] ) ) ) :
				?>
				<div class="notice notice-success is-dismissible">
					<p><strong><?php esc_html_e( 'Settings saved.', 'elphmcp' ); ?></strong></p>
				</div>
				<?php
			endif;
			?>

			<?php
			// No paid tier in this distribution: never render an upgrade CTA.
			$elphmcp_show_upgrade = false;
			?>

			<!-- Rotating promo / announcement bar -->
			<?php
			$elphmcp_anncs = array(
				array(
					'key'   => 'cloud',
					'badge' => __( 'New', 'elphmcp' ),
					'icon'  => 'dashicons-cloud',
					'title' => __( 'ELPHMCP Cloud is live', 'elphmcp' ),
					'text'  => __( 'Back up, sync and sell your blocks, widgets and snippets across every site you run.', 'elphmcp' ),
					'cta'   => __( 'Explore Cloud', 'elphmcp' ),
					'url'   => 'https://github.com/paulopegasif/elphmcp',
				),
			);
			if ( $elphmcp_show_upgrade ) {
				$elphmcp_anncs[] = array(
					'key'   => 'ltd',
					'badge' => __( 'Limited', 'elphmcp' ),
					'icon'  => 'dashicons-clock',
					'title' => __( 'Lifetime deal ends soon', 'elphmcp' ),
					'text'  => __( 'Pay once, own ELPHMCP Pro forever — this lifetime deal is going away for good.', 'elphmcp' ),
					'cta'   => __( 'Get the LTD', 'elphmcp' ),
					'url'   => function_exists( 'elphmcp_upgrade_url' ) ? elphmcp_upgrade_url() : 'https://github.com/paulopegasif/elphmcp',
				);
			}
			$elphmcp_annc_rotate = count( $elphmcp_anncs ) > 1;
			?>
			<div class="elphmcp-annc" data-elphmcp-annc data-rotate="<?php echo $elphmcp_annc_rotate ? '1' : '0'; ?>">
				<div class="elphmcp-annc-slides">
					<?php foreach ( $elphmcp_anncs as $elphmcp_i => $elphmcp_a ) : ?>
						<a class="elphmcp-annc-slide elphmcp-annc-slide--<?php echo esc_attr( $elphmcp_a['key'] ); ?><?php echo 0 === $elphmcp_i ? ' is-active' : ''; ?>" href="<?php echo esc_url( $elphmcp_a['url'] ); ?>" target="_blank" rel="noopener">
							<span class="elphmcp-annc-badge"><?php echo esc_html( $elphmcp_a['badge'] ); ?></span>
							<span class="elphmcp-annc-icon dashicons <?php echo esc_attr( $elphmcp_a['icon'] ); ?>" aria-hidden="true"></span>
							<span class="elphmcp-annc-text"><strong><?php echo esc_html( $elphmcp_a['title'] ); ?></strong> <?php echo esc_html( $elphmcp_a['text'] ); ?></span>
							<span class="elphmcp-annc-cta"><?php echo esc_html( $elphmcp_a['cta'] ); ?><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></span>
						</a>
					<?php endforeach; ?>
				</div>
				<?php if ( $elphmcp_annc_rotate ) : ?>
					<div class="elphmcp-annc-dots">
						<?php foreach ( $elphmcp_anncs as $elphmcp_i => $elphmcp_a ) : ?>
							<button type="button" class="elphmcp-annc-dot<?php echo 0 === $elphmcp_i ? ' is-active' : ''; ?>" data-i="<?php echo (int) $elphmcp_i; ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: announcement number */ __( 'Announcement %d', 'elphmcp' ), $elphmcp_i + 1 ) ); ?>"></button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
			<script>
			( function () {
				var b = document.querySelector( '[data-elphmcp-annc]' );
				if ( ! b ) { return; }
				var slides = b.querySelectorAll( '.elphmcp-annc-slide' ), dots = b.querySelectorAll( '.elphmcp-annc-dot' ), i = 0, t;
				function go( n ) { i = ( n + slides.length ) % slides.length; slides.forEach( function ( s, x ) { s.classList.toggle( 'is-active', x === i ); } ); dots.forEach( function ( d, x ) { d.classList.toggle( 'is-active', x === i ); } ); }
				function reset() { if ( b.getAttribute( 'data-rotate' ) !== '1' ) { return; } clearInterval( t ); t = setInterval( function () { go( i + 1 ); }, 7000 ); }
				dots.forEach( function ( d ) { d.addEventListener( 'click', function () { go( parseInt( d.getAttribute( 'data-i' ), 10 ) ); reset(); } ); } );
				reset();
			} )();
			</script>

			<!-- App bar -->
			<div class="elphmcp-appbar">
				<div class="elphmcp-appbar-brand">
					<img class="elphmcp-appbar-logo" src="<?php echo esc_url( ELPHMCP_URL . 'assets/img/logo.svg' ); ?>" alt="" />
					<span class="elphmcp-appbar-title elphmcp-appbar-title--full"><?php esc_html_e( 'MCP Tools for WordPress & Page Builders', 'elphmcp' ); ?></span>
					<span class="elphmcp-appbar-title elphmcp-appbar-title--short"><?php esc_html_e( 'MCP Tools', 'elphmcp' ); ?></span>
					<span class="elphmcp-appbar-version">v<?php echo esc_html( ELPHMCP_VERSION ); ?></span>
				</div>
				<div class="elphmcp-appbar-actions">
					<a class="elphmcp-appbar-changelog<?php echo 'mcp-log' === $active_tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-mcp-log' ) ); ?>">
						<span class="dashicons dashicons-list-view" aria-hidden="true"></span>
						<?php esc_html_e( 'MCP Log', 'elphmcp' ); ?>
					</a>
					<a class="elphmcp-appbar-changelog<?php echo 'history' === $active_tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-history' ) ); ?>">
						<span class="dashicons dashicons-clock" aria-hidden="true"></span>
						<?php esc_html_e( 'History', 'elphmcp' ); ?>
					</a>
					<a class="elphmcp-appbar-changelog<?php echo 'changelog' === $active_tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-changelog' ) ); ?>">
						<span class="dashicons dashicons-backup" aria-hidden="true"></span>
						<?php esc_html_e( 'Changelog', 'elphmcp' ); ?>
					</a>
					<?php if ( self::affiliation_page_available() ) : ?>
						<a class="elphmcp-appbar-changelog" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-affiliation' ) ); ?>">
							<span class="dashicons dashicons-money-alt" aria-hidden="true"></span>
							<?php esc_html_e( 'Affiliate', 'elphmcp' ); ?>
						</a>
					<?php endif; ?>
					<?php if ( $elphmcp_show_upgrade ) : ?>
						<a class="elphmcp-appbar-upgrade" href="<?php echo esc_url( elphmcp_upgrade_url() ); ?>" target="_blank" rel="noopener noreferrer">
							<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
							<?php esc_html_e( 'Upgrade to Pro', 'elphmcp' ); ?>
						</a>
					<?php endif; ?>
					<div class="elphmcp-help-menu">
						<button type="button" class="elphmcp-help-toggle" aria-haspopup="true">
							<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
							<?php esc_html_e( 'Get Help', 'elphmcp' ); ?>
							<span class="dashicons dashicons-arrow-down-alt2 elphmcp-help-caret" aria-hidden="true"></span>
						</button>
						<div class="elphmcp-help-dropdown" role="menu">
							<a role="menuitem" href="https://support.msrbuilds.com/" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-sos" aria-hidden="true"></span><?php esc_html_e( 'Ticket Support', 'elphmcp' ); ?></a>
							<a role="menuitem" href="https://github.com/paulopegasif/elphmcp#readme" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-book" aria-hidden="true"></span><?php esc_html_e( 'Documentation', 'elphmcp' ); ?></a>
							<a role="menuitem" href="https://www.facebook.com/groups/elphmcp" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-groups" aria-hidden="true"></span><?php esc_html_e( 'Community', 'elphmcp' ); ?></a>
							<a role="menuitem" href="https://discord.gg/vJfksd3S9j" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-format-chat" aria-hidden="true"></span><?php esc_html_e( 'Discord', 'elphmcp' ); ?></a>
							<a role="menuitem" href="https://github.com/paulopegasif/elphmcp#readme" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-video-alt3" aria-hidden="true"></span><?php esc_html_e( 'Tutorials', 'elphmcp' ); ?></a>
						</div>
					</div>
				</div>
			</div>

			<!-- Tab nav -->
						<div class="elphmcp-appnav-wrap">
				<button type="button" class="elphmcp-appnav-arrow elphmcp-appnav-arrow--prev" aria-label="<?php esc_attr_e( 'Scroll tabs left', 'elphmcp' ); ?>" hidden><span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span></button>
<nav class="elphmcp-appnav" aria-label="<?php esc_attr_e( 'ELPHMCP sections', 'elphmcp' ); ?>">
				<?php
				foreach ( $this->get_submenus() as $elphmcp_slug => $elphmcp_label ) :
					$elphmcp_tab_id = ( self::PAGE_SLUG === $elphmcp_slug ) ? 'dashboard' : substr( $elphmcp_slug, strlen( self::PAGE_SLUG . '-' ) );
					// Changelog + History + MCP Log live in the app-bar top-right, not the tab nav.
					if ( 'changelog' === $elphmcp_tab_id || 'history' === $elphmcp_tab_id || 'mcp-log' === $elphmcp_tab_id ) {
						continue;
					}
					$elphmcp_is_on = ( $elphmcp_tab_id === $active_tab );
					?>
					<a class="elphmcp-appnav-item<?php echo $elphmcp_is_on ? ' is-active' : ''; ?>"
						href="<?php echo esc_url( admin_url( 'admin.php?page=' . $elphmcp_slug ) ); ?>"
						<?php echo $elphmcp_is_on ? 'aria-current="page"' : ''; ?>>
						<span class="dashicons <?php echo esc_attr( self::tab_icon( $elphmcp_tab_id ) ); ?>" aria-hidden="true"></span>
						<span class="elphmcp-appnav-label"><?php echo esc_html( $elphmcp_label ); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>
				<button type="button" class="elphmcp-appnav-arrow elphmcp-appnav-arrow--next" aria-label="<?php esc_attr_e( 'Scroll tabs right', 'elphmcp' ); ?>" hidden><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></button>
			</div>

			<!-- Content -->
			<div class="tab-content<?php echo 'dashboard' === $active_tab ? ' tab-content--flush' : ''; ?>">
				<?php
				if ( 'dashboard' === $active_tab ) {
					include ELPHMCP_DIR . 'includes/admin/views/page-dashboard.php';
				} elseif ( 'modules' === $active_tab ) {
					include ELPHMCP_DIR . 'includes/admin/views/page-modules.php';
				} elseif ( 'connection' === $active_tab ) {
					include ELPHMCP_DIR . 'includes/admin/views/page-connection.php';
				} elseif ( 'ai-chat' === $active_tab && $this->ai_chat_tab_visible() ) {
					$elphmcp_pro_view = ELPHMCP_Pro_Loader::path( 'includes/admin/views/page-ai-chat.php' );
					if ( '' !== $elphmcp_pro_view ) {
						include $elphmcp_pro_view;
					} else {
						$elphmcp_unavailable_feature = __( 'AI Chat', 'elphmcp' );
						include ELPHMCP_DIR . 'includes/admin/views/page-unavailable.php';
					}
				} elseif ( 'context' === $active_tab ) {
					include ELPHMCP_DIR . 'includes/admin/views/page-context.php';
				} elseif ( 'memory' === $active_tab && $this->memory_tab_visible() ) {
					$elphmcp_mem_view = ELPHMCP_Pro_Loader::path( 'includes/admin/views/page-memory.php' );
					if ( '' !== $elphmcp_mem_view ) {
						include $elphmcp_mem_view;
					}
				} elseif ( 'prompts' === $active_tab && $this->module_tab_visible( 'prompts' ) ) {
					include ELPHMCP_DIR . 'includes/admin/views/page-prompts.php';
				} elseif ( 'templates' === $active_tab && $this->module_tab_visible( 'templates' ) ) {
					include ELPHMCP_DIR . 'includes/admin/views/page-templates.php';
				} elseif ( 'brand-kits' === $active_tab && $this->module_tab_visible( 'brand-kits' ) ) {
					include ELPHMCP_DIR . 'includes/admin/views/page-brand-kits.php';
				} elseif ( 'skills' === $active_tab ) {
					$elphmcp_pro_view = ELPHMCP_Pro_Loader::path( 'includes/admin/views/page-skills.php' );
					if ( '' !== $elphmcp_pro_view ) {
						include $elphmcp_pro_view;
					} else {
						$elphmcp_unavailable_feature = __( 'Skills', 'elphmcp' );
						include ELPHMCP_DIR . 'includes/admin/views/page-unavailable.php';
					}
				} elseif ( 'history' === $active_tab ) {
					include ELPHMCP_DIR . 'includes/admin/views/page-history.php';
				} elseif ( 'widgets' === $active_tab ) {
					include ELPHMCP_DIR . 'includes/admin/views/page-widgets.php';
				} elseif ( 'marketplace' === $active_tab ) {
					include ELPHMCP_DIR . 'includes/admin/views/page-marketplace.php';
				} elseif ( 'mcp-log' === $active_tab ) {
					include ELPHMCP_DIR . 'includes/admin/views/page-mcp-log.php';
				} elseif ( 'changelog' === $active_tab ) {
					include ELPHMCP_DIR . 'includes/admin/views/page-changelog.php';
				} else {
					include ELPHMCP_DIR . 'includes/admin/views/page-tools.php';
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * The ordered platform sub-tabs for the Tools page. Keyed by the `platform`
	 * value a category carries; the value is the display label. A future page
	 * builder is added by giving its categories a new platform value and adding
	 * a matching entry here.
	 *
	 * @since 3.0.0
	 * @return array<string,string>
	 */
	public static function platform_tabs(): array {
		return array(
			'elementor' => __( 'Elementor', 'elphmcp' ),
			'wordpress' => __( 'WordPress', 'elphmcp' ),
			'plugins'   => __( 'Plugins', 'elphmcp' ),
			'themes'    => __( 'Themes', 'elphmcp' ),
			'gutenberg' => __( 'Gutenberg', 'elphmcp' ),
		);
	}

	/**
	 * Plugin-integration groups, in display order. Categories on the Plugins tab
	 * carry a `group` key naming one of these; page-tools.php clusters each
	 * plugin card under its group heading so the tab stays organized as the
	 * number of integrations grows. A category with no (or an unknown) group
	 * renders inline, ungrouped.
	 *
	 * @since 3.4.3
	 * @return array<string,array{label:string,desc:string}>
	 */
	public static function plugin_groups(): array {
		return array(
			'dynamic'   => array(
				'label' => __( 'Dynamic Content', 'elphmcp' ),
				'desc'  => __( 'Custom fields & metadata, read and write dynamic content.', 'elphmcp' ),
			),
			'ecommerce' => array(
				'label' => __( 'E-Commerce', 'elphmcp' ),
				'desc'  => __( 'Stores, products, orders, and customers.', 'elphmcp' ),
			),
			'forms'     => array(
				'label' => __( 'Forms', 'elphmcp' ),
				'desc'  => __( 'Form definitions and submissions.', 'elphmcp' ),
			),
			'seo'       => array(
				'label' => __( 'SEO', 'elphmcp' ),
				'desc'  => __( 'Read & write the SEO metadata your SEO plugin stores.', 'elphmcp' ),
			),
			'addons'    => array(
				'label' => __( 'Elementor Addons', 'elphmcp' ),
				'desc'  => __( 'Discover addon widget packs, and manage Ultimate Addons for Elementor templates.', 'elphmcp' ),
			),
			'other'     => array(
				'label' => __( 'Other Integrations', 'elphmcp' ),
				'desc'  => __( 'Additional plugin integrations.', 'elphmcp' ),
			),
		);
	}

	/**
	 * Connection-tab client registry: the single source of truth for the
	 * client cards grid + per-client reveal. `methods` declares WHICH options
	 * a client supports; the actual JSON/CLI/prompt strings are assembled
	 * client-side in admin.js from the generated credentials.
	 *
	 * `cli` is a printf-style template with these tokens, substituted in JS:
	 *   %ENDPOINT% (REST MCP url), %B64% (base64 user:app-password).
	 *
	 * @since 3.0.0
	 * @return array<int,array<string,mixed>>
	 */
	public static function connection_clients(): array {
		$claude_cli = 'claude mcp add --transport http %NAME% "%ENDPOINT%" --header "Authorization: Basic %B64%"';
		$codex_cli  = 'codex mcp add %NAME% --transport http --url "%ENDPOINT%" --header "Authorization=Basic %B64%"';

		// OAuth-mode setup per client — the browser sign-in supplies auth, so no
		// password. Shapes: 'cmd' (terminal command), 'connector' (custom-connector
		// UI), 'config' (a config-file snippet). %NAME%/%ENDPOINT% are filled in JS.
		$oauth_claude_code = array(
			'type' => 'cmd',
			'cmd'  => 'claude mcp add %NAME% --transport http %ENDPOINT%',
		);
		$oauth_claude_desktop = array(
			'type' => 'connector',
			'app'  => __( 'Claude Desktop', 'elphmcp' ),
		);
		$oauth_claude_ai = array(
			'type'     => 'connector',
			'app'      => 'claude.ai',
			'deeplink' => 'claude-ai',
			'note'     => __( 'Works in the browser and in Claude Desktop.', 'elphmcp' ),
		);
		$oauth_cursor = array(
			'type'     => 'config',
			'lang'     => 'json',
			'paths'    => array(
				array( 'path' => '~/.cursor/mcp.json', 'label' => __( 'Global', 'elphmcp' ) ),
				array( 'path' => '.cursor/mcp.json', 'label' => __( 'Project', 'elphmcp' ) ),
			),
			'template' => "{\n    \"mcpServers\": {\n        \"%NAME%\": {\n            \"url\": \"%ENDPOINT%\"\n        }\n    }\n}",
			'deeplink' => 'cursor',
		);
		// The ChatGPT App signs in through its own MCP UI (Add server → Streamable
		// HTTP → Authenticate), not a config file — config.toml has no OAuth path.
		$oauth_codex = array(
			'type'  => 'steps',
			'steps' => array(
				array(
					'title' => __( 'a. Open the MCP settings', 'elphmcp' ),
					'desc'  => __( 'In the ChatGPT app, go to File → Settings → Plugins, switch to the MCP tab, and click “Add server”.', 'elphmcp' ),
				),
				array(
					'title' => __( 'b. Choose Streamable HTTP', 'elphmcp' ),
					'desc'  => __( 'Set Type to “Streamable HTTP”, then enter a name and this server URL:', 'elphmcp' ),
				),
				array( 'title' => __( 'Name', 'elphmcp' ), 'copy' => '%NAME%' ),
				array( 'title' => __( 'URL', 'elphmcp' ), 'copy' => '%ENDPOINT%' ),
				array(
					'title' => __( 'c. Save, then Authenticate', 'elphmcp' ),
					'desc'  => __( 'Click Save. An “Authenticate” button appears on the server row, click it, then “Approve” on the consent screen that opens. Your site is now connected and you can start chatting.', 'elphmcp' ),
				),
			),
		);
		$oauth_antigravity = array(
			'type'     => 'config',
			'lang'     => 'json',
			'paths'    => array(
				array( 'path' => '~/.gemini/antigravity/mcp_config.json', 'label' => __( 'macOS / Linux', 'elphmcp' ) ),
				array( 'path' => '%USERPROFILE%\\.gemini\\antigravity\\mcp_config.json', 'label' => __( 'Windows', 'elphmcp' ) ),
			),
			'template' => "{\n    \"mcpServers\": {\n        \"%NAME%\": {\n            \"command\": \"npx\",\n            \"args\": [\n                \"-y\",\n                \"mcp-remote\",\n                \"%ENDPOINT%\"\n            ]\n        }\n    }\n}",
		);
		$oauth_mcp_remote = array(
			'type' => 'cmd',
			'cmd'  => 'npx -y mcp-remote %ENDPOINT%',
		);
		// OpenClaw CLI — `openclaw mcp set <name> '<json>'` writes straight to
		// ~/.openclaw/openclaw.json (mcp.servers). Basic-auth via the headers map.
		$openclaw_cli   = 'openclaw mcp set %NAME% \'{"url":"%ENDPOINT%","transport":"streamable-http","headers":{"Authorization":"Basic %B64%"}}\'';
		// OpenClaw OAuth: same shape with auth:oauth; `openclaw mcp login` runs the flow.
		$oauth_openclaw = array(
			'type'      => 'config',
			'lang'      => 'json',
			'paths'     => array( array( 'path' => '~/.openclaw/openclaw.json', 'label' => '' ) ),
			// The "mcp" property (not a whole object) — openclaw.json usually has
			// other keys already; add this, or drop the server under an existing
			// mcp.servers.
			'template'  => "\"mcp\": {\n    \"servers\": {\n        \"%NAME%\": {\n            \"url\": \"%ENDPOINT%\",\n            \"transport\": \"streamable-http\",\n            \"auth\": \"oauth\"\n        }\n    }\n}",
			'merge_msg' => __( 'openclaw.json usually already has other settings. Add this "mcp" block, or if you already have one, add the server inside its "servers".', 'elphmcp' ),
			'note'      => __( 'After saving, run  openclaw mcp login %NAME%  to authorize through your browser.', 'elphmcp' ),
		);
		// Hermes uses ~/.hermes/config.yaml (mcp_servers). OAuth mode is url-only —
		// the server initiates the browser sign-in on first connect.
		$oauth_hermes = array(
			'type'     => 'config',
			'lang'     => 'yaml',
			'paths'    => array( array( 'path' => '~/.hermes/config.yaml', 'label' => '' ) ),
			'template' => "mcp_servers:\n  %NAME%:\n    url: \"%ENDPOINT%\"",
		);

		// Codex's "Connect to a custom MCP" UI form — a field-by-field mapping so
		// users know which Connection value goes where. %ENDPOINT%/%B64% are filled
		// with the live endpoint + Basic-auth token in JS (escaped). HTML tags are
		// kept outside the translation calls so they are not escaped.
		$codex_guide = '<p class="description">'
			. esc_html__( 'Prefer the ChatGPT App\'s UI? Choose “Connect to a custom MCP” → “Streamable HTTP”, then fill the form like this:', 'elphmcp' )
			. '</p>'
			. '<table class="elphmcp-conn-guide"><tbody>'
			. '<tr><th>' . esc_html__( 'Name', 'elphmcp' ) . '</th><td><code>%NAME%</code></td></tr>'
			. '<tr><th>' . esc_html__( 'Transport', 'elphmcp' ) . '</th><td>' . esc_html__( 'Streamable HTTP', 'elphmcp' ) . '</td></tr>'
			. '<tr><th>' . esc_html__( 'URL', 'elphmcp' ) . '</th><td><code>%ENDPOINT%</code></td></tr>'
			. '<tr><th>' . esc_html__( 'Bearer token env var', 'elphmcp' ) . '</th><td>' . esc_html__( 'Leave blank, ELPHMCP uses a WordPress Application Password (HTTP Basic), not a bearer token.', 'elphmcp' ) . '</td></tr>'
			. '<tr><th>' . esc_html__( 'Headers', 'elphmcp' ) . '</th><td>' . esc_html__( 'Key', 'elphmcp' ) . ' <code>Authorization</code> &middot; ' . esc_html__( 'Value', 'elphmcp' ) . ' <code>Basic %B64%</code></td></tr>'
			. '</tbody></table>'
			. '<p class="description">' . esc_html__( 'Then Save. The config blocks below do the same thing, “direct HTTP” for the URL + header approach, or the “Node proxy / npx” config if the HTTP transport gives you handshake trouble.', 'elphmcp' ) . '</p>';

		return array(
			array(
				'id'      => 'claude-desktop',
				'label'   => __( 'Claude Desktop', 'elphmcp' ),
				'icon'    => 'desktop',
				'image'   => 'claude.png',
				'methods' => array( 'bundle' => true, 'cli' => null, 'ai_prompt' => true, 'json' => array( 'npx', 'http' ) ),
				'oauth'   => $oauth_claude_desktop,
			),
			array(
				'id'      => 'claude-ai',
				'label'   => __( 'Claude.ai', 'elphmcp' ),
				'icon'    => 'admin-site-alt3',
				'image'   => 'claude.png',
				'methods' => array( 'bundle' => false, 'cli' => null, 'ai_prompt' => true, 'json' => array( 'remote' ) ),
				'oauth'   => $oauth_claude_ai,
			),
			array(
				'id'      => 'claude-code',
				'label'   => __( 'Claude Code', 'elphmcp' ),
				'icon'    => 'editor-code',
				'image'   => 'claude.png',
				'methods' => array( 'bundle' => false, 'cli' => $claude_cli, 'ai_prompt' => false, 'json' => array( 'npx', 'http' ) ),
				'oauth'   => $oauth_claude_code,
			),
			array(
				'id'      => 'cursor',
				'label'   => __( 'Cursor', 'elphmcp' ),
				'icon'    => 'editor-code',
				'image'   => 'cursor.png',
				'methods' => array( 'bundle' => false, 'cli' => null, 'ai_prompt' => true, 'json' => array( 'http' ) ),
				'oauth'   => $oauth_cursor,
			),
			array(
				'id'          => 'codex',
				'label'       => __( 'ChatGPT App', 'elphmcp' ),
				'icon'        => 'editor-code',
				'image'       => 'gpt.png',
				'guide_title' => __( 'Using the ChatGPT App “Custom MCP” form', 'elphmcp' ),
				'guide'       => $codex_guide,
				'methods'     => array( 'bundle' => false, 'cli' => $codex_cli, 'ai_prompt' => false, 'json' => array( 'toml', 'toml-stdio' ) ),
				'oauth'       => $oauth_codex,
			),
			array(
				'id'      => 'antigravity',
				'label'   => __( 'Antigravity', 'elphmcp' ),
				'icon'    => 'editor-code',
				'image'   => 'antigravity.png',
				'methods' => array( 'bundle' => false, 'cli' => null, 'ai_prompt' => false, 'json' => array( 'http' ) ),
				'oauth'   => $oauth_antigravity,
			),
			array(
				'id'      => 'openclaw',
				'label'   => __( 'OpenClaw', 'elphmcp' ),
				'icon'    => 'editor-code',
				'methods' => array( 'bundle' => false, 'cli' => $openclaw_cli, 'ai_prompt' => false, 'json' => array( 'openclaw-http', 'openclaw-npx' ) ),
				'oauth'   => $oauth_openclaw,
			),
			array(
				'id'      => 'hermes',
				'label'   => __( 'Hermes', 'elphmcp' ),
				'icon'    => 'editor-code',
				'methods' => array( 'bundle' => false, 'cli' => null, 'ai_prompt' => false, 'json' => array( 'hermes-http', 'hermes-npx' ) ),
				'oauth'   => $oauth_hermes,
			),
			array(
				'id'      => 'mcp-remote',
				'label'   => __( 'npx mcp-remote', 'elphmcp' ),
				'icon'    => 'admin-links',
				'methods' => array( 'bundle' => false, 'cli' => null, 'ai_prompt' => false, 'json' => array( 'remote' ) ),
				'oauth'   => $oauth_mcp_remote,
			),
		);
	}

	/**
	 * Group a tool-category map into one bucket per platform tab, preserving
	 * category order within each bucket. A category with a missing or unknown
	 * `platform` falls into the default ('elementor') bucket.
	 *
	 * @since 3.0.0
	 * @param array $categories Category map (id => category array) from get_all_tools().
	 * @return array<string,array> [ 'elementor' => [...], 'wordpress' => [...] ]
	 */
	public static function partition_by_platform( array $categories ): array {
		$buckets = array();
		foreach ( array_keys( self::platform_tabs() ) as $tab_id ) {
			$buckets[ $tab_id ] = array();
		}
		foreach ( $categories as $id => $cat ) {
			$platform = ( isset( $cat['platform'] ) && isset( $buckets[ $cat['platform'] ] ) ) ? $cat['platform'] : 'elementor';
			$buckets[ $platform ][ $id ] = $cat;
		}
		// Sort danger categories (filesystem/database) to the end of their tab —
		// the most powerful/destructive groups live at the bottom. Relative order
		// is otherwise preserved.
		foreach ( $buckets as $tab_id => $cats ) {
			$normal = array();
			$danger = array();
			foreach ( $cats as $id => $cat ) {
				if ( ! empty( $cat['danger'] ) ) {
					$danger[ $id ] = $cat;
				} else {
					$normal[ $id ] = $cat;
				}
			}
			$buckets[ $tab_id ] = $normal + $danger;
		}
		return $buckets;
	}

	/**
	 * Whether a tool category belongs to the Elementor platform (the default
	 * when no platform key is set), i.e. it is unavailable when Elementor
	 * is inactive.
	 *
	 * @since 3.0.0
	 *
	 * @param array $category A get_all_tools() category entry.
	 * @return bool
	 */
	public static function is_elementor_category( array $category ): bool {
		return 'elementor' === ( $category['platform'] ?? 'elementor' );
	}

	/**
	 * Whether the Astra theme integration's tools are available (Astra is the
	 * active parent theme). When false the admin greys out + disables the Astra
	 * toggles, the same way Elementor tools are gated when Elementor is inactive.
	 *
	 * @since 3.4.0
	 *
	 * @return bool
	 */
	public static function astra_available(): bool {
		return function_exists( 'get_template' ) && 'astra' === get_template();
	}

	/**
	 * Whether the WooCommerce integration's tools are available (WooCommerce
	 * installed and active).
	 *
	 * @since 3.4.2
	 * @return bool
	 */
	public static function woo_available(): bool {
		return class_exists( 'WooCommerce' ) || function_exists( 'WC' );
	}

	/**
	 * Form-plugin availability — mirrors each adapter's is_active() so the admin
	 * card greys out its toggles when the plugin is inactive. Detection is
	 * reconciled with the adapter's own is_active() in the adapter tasks.
	 *
	 * @since 3.5.0
	 */
	public static function cf7_available(): bool {
		return class_exists( 'WPCF7_ContactForm' ) || defined( 'WPCF7_VERSION' );
	}

	/** @since 3.5.0 */
	public static function wpforms_available(): bool {
		return function_exists( 'wpforms' );
	}

	/** @since 3.5.0 */
	public static function gravityforms_available(): bool {
		return class_exists( 'GFForms' ) || class_exists( 'GFAPI' );
	}

	/** @since 3.5.0 */
	public static function fluentforms_available(): bool {
		return defined( 'FLUENTFORM_VERSION' ) || function_exists( 'wpFluentForm' );
	}

	/** @since 3.5.0 */
	public static function ninjaforms_available(): bool {
		return function_exists( 'Ninja_Forms' );
	}

	/** @since 3.5.0 */
	public static function formidable_available(): bool {
		return class_exists( 'FrmForm' ) || class_exists( 'FrmAppHelper' );
	}

	/** @since 3.5.0 */
	public static function metform_available(): bool {
		return defined( 'METFORM_VERSION' ) || post_type_exists( 'metform-form' );
	}

	/** @since 3.5.0 */
	public static function sureforms_available(): bool {
		return defined( 'SRFM_VER' ) || post_type_exists( 'sureforms_form' );
	}

	/** @since 3.8.0 */
	public static function forminator_available(): bool {
		return class_exists( 'Forminator_API' ) || defined( 'FORMINATOR_VERSION' );
	}

	/**
	 * SEO-plugin availability — mirrors each adapter's is_active() so the admin
	 * card greys out its toggles when the plugin is inactive. Reconciled with the
	 * adapter's own is_active() in the adapter tasks.
	 *
	 * @since 3.5.0
	 */
	public static function slimseo_available(): bool {
		return defined( 'SLIM_SEO_VER' ) || class_exists( '\\SlimSEO\\Plugin' );
	}

	/** @since 3.5.0 */
	public static function yoast_available(): bool {
		return defined( 'WPSEO_VERSION' );
	}

	/** @since 3.5.0 */
	public static function rankmath_available(): bool {
		return class_exists( 'RankMath' ) || defined( 'RANK_MATH_VERSION' );
	}

	/** @since 3.5.0 */
	public static function aioseo_available(): bool {
		return function_exists( 'aioseo' ) || defined( 'AIOSEO_VERSION' );
	}

	/** @since 3.5.0 */
	public static function seopress_available(): bool {
		return defined( 'SEOPRESS_VERSION' );
	}

	/** @since 3.5.0 */
	public static function seoframework_available(): bool {
		return defined( 'THE_SEO_FRAMEWORK_VERSION' ) || function_exists( 'tsf' );
	}

	/** @since 3.5.0 */
	public static function surerank_available(): bool {
		return defined( 'SURERANK_VERSION' ) || class_exists( '\\SureRank\\Inc\\Meta_Data' );
	}

	/**
	 * The 14 SEO dispatcher slugs — drift-guard exclusion (registered only when
	 * their plugin is active / Pro).
	 *
	 * @since 3.5.0
	 * @return string[]
	 */
	public static function seo_tool_slugs(): array {
		return array(
			'elphmcp/slimseo-read',
			'elphmcp/slimseo-write',
			'elphmcp/yoast-read',
			'elphmcp/yoast-write',
			'elphmcp/rankmath-read',
			'elphmcp/rankmath-write',
			'elphmcp/aioseo-read',
			'elphmcp/aioseo-write',
			'elphmcp/seopress-read',
			'elphmcp/seopress-write',
			'elphmcp/seoframework-read',
			'elphmcp/seoframework-write',
			'elphmcp/surerank-read',
			'elphmcp/surerank-write',
		);
	}

	/**
	 * The 12 Forms dispatcher slugs — drift-guard exclusion (registered only when
	 * their plugin is active / Pro, so the drift guard must not flag them as
	 * "missing" tools).
	 *
	 * @since 3.5.0
	 * @return string[]
	 */
	/**
	 * Elementor addon-domain tool slugs (Pro).
	 *
	 * The two widget packs contribute a single read tool each: they exist for
	 * discovery and curation, because their widgets are placed with the generic
	 * add-free-widget tool. HFE is a data plugin and keeps the read/write pair.
	 *
	 * @since 3.6.0
	 * @return string[]
	 */
	public static function addon_tool_slugs(): array {
		return array(
			'elphmcp/essential-addons-read',
			'elphmcp/premium-addons-read',
			'elphmcp/uae-read',
			'elphmcp/uae-write',
		);
	}

	/**
	 * True when Essential Addons (Lite or Pro) is active.
	 *
	 * @since 3.6.0
	 * @return bool
	 */
	public static function essential_addons_available(): bool {
		return defined( 'EAEL_PLUGIN_VERSION' )
			|| class_exists( '\Essential_Addons_Elementor\Classes\Bootstrap' );
	}

	/**
	 * True when Premium Addons is active.
	 *
	 * @since 3.6.0
	 * @return bool
	 */
	public static function premium_addons_available(): bool {
		return defined( 'PREMIUM_ADDONS_VERSION' )
			|| defined( 'PREMIUM_ADDONS_FILE' )
			|| class_exists( 'PremiumAddons\Includes\Addons_Integration' );
	}

	/**
	 * True when the free Ultimate Addons for Elementor plugin (formerly Header
	 * Footer Elementor) is active. Its own identifiers still say HFE.
	 *
	 * This is what gates TEMPLATES: the `elementor-hf` CPT and its `ehf_*`
	 * display-condition meta belong to the free plugin.
	 *
	 * @since 3.6.2
	 * @return bool
	 */
	public static function uae_templates_available(): bool {
		return class_exists( 'Header_Footer_Elementor' ) || post_type_exists( 'elementor-hf' );
	}

	/**
	 * True when UAE Pro is active.
	 *
	 * UAE Pro ("Ultimate Addons for Elementor Pro", slug `ultimate-elementor`)
	 * is a SEPARATE standalone plugin, not an add-on to the free one, and can be
	 * installed on its own.
	 *
	 * @since 3.6.2
	 * @return bool
	 */
	public static function uae_pro_available(): bool {
		return defined( 'UAEL_VER' ) || class_exists( 'UAEL_Loader' );
	}

	/**
	 * True when either UAE plugin is active.
	 *
	 * @since 3.6.0
	 * @return bool
	 */
	public static function uae_available(): bool {
		return self::uae_templates_available() || self::uae_pro_available();
	}

	public static function form_tool_slugs(): array {
		return array(
			'elphmcp/cf7-read',
			'elphmcp/cf7-write',
			'elphmcp/wpforms-read',
			'elphmcp/wpforms-write',
			'elphmcp/gravityforms-read',
			'elphmcp/gravityforms-write',
			'elphmcp/fluentforms-read',
			'elphmcp/fluentforms-write',
			'elphmcp/ninjaforms-read',
			'elphmcp/ninjaforms-write',
			'elphmcp/formidable-read',
			'elphmcp/formidable-write',
			'elphmcp/metform-read',
			'elphmcp/metform-write',
			'elphmcp/sureforms-read',
			'elphmcp/sureforms-write',
			'elphmcp/forminator-read',
			'elphmcp/forminator-write',
		);
	}

	/**
	 * Whether Freemius's Affiliation page actually exists right now.
	 *
	 * We hide the Affiliation submenu (see the `is_submenu_visible` filter in
	 * the bootstrap) and link to it from the header instead. Hiding keeps the
	 * page URL-reachable, BUT Freemius only *registers* its submenu pages when
	 * `should_add_submenu_or_action_links()` passes — which is false in
	 * **activation mode**. A fresh install (free especially) sits in activation
	 * mode until the user opts in or skips, so the page doesn't exist yet and
	 * linking to it yields "Sorry, you are not allowed to access this page."
	 * Mirror Freemius's own condition so the link only shows when it works.
	 *
	 * @since 3.4.2
	 * @return bool
	 */
	public static function affiliation_page_available(): bool {
		return false;
	}

	/**
	 * Whether the Spectra Blocks integration's tools are available (the Spectra
	 * plugin — Ultimate Addons for Gutenberg — is installed and active).
	 *
	 * @since 3.4.0
	 *
	 * @return bool
	 */
	public static function spectra_available(): bool {
		return class_exists( 'ELPHMCP_Spectra_Catalog' ) && ELPHMCP_Spectra_Catalog::is_active();
	}

	/**
	 * Whether Spectra is set to generate separate CSS/JS files (as opposed to its
	 * default inline CSS). In file mode, pages an AI builds or edits over MCP can
	 * render with stale cached CSS until the assets are regenerated — so the combo
	 * section shows a heads-up to switch to inline while building.
	 *
	 * @since 3.4.0
	 *
	 * @return bool
	 */
	public static function spectra_file_generation_on(): bool {
		if ( ! self::spectra_available() ) {
			return false;
		}
		// Spectra's default is inline CSS; treat an absent option as inline.
		if ( class_exists( 'UAGB_Admin_Helper' ) && method_exists( 'UAGB_Admin_Helper', 'get_admin_settings_option' ) ) {
			return 'enabled' === UAGB_Admin_Helper::get_admin_settings_option( '_uagb_allow_file_generation', 'disabled' );
		}
		return 'enabled' === get_option( '_uagb_allow_file_generation', 'disabled' );
	}

	/**
	 * The Astra + Spectra section notice, or null. Returns an actionable warning
	 * only when Spectra's separate-file CSS generation is on (the state that
	 * causes stale styling for AI-built pages).
	 *
	 * @since 3.4.0
	 *
	 * @return array{type:string,message:string}|null
	 */
	public static function spectra_file_generation_notice(): ?array {
		if ( ! self::spectra_file_generation_on() ) {
			return null;
		}
		return array(
			'type'    => 'warning',
			'message' => __( 'Spectra is set to generate separate CSS files. When an AI builds or edits pages over MCP, those cached files can go stale and a page may look unstyled until they are rebuilt. While building with AI, turn OFF Spectra → Settings → Asset Generation → File Generation (use inline CSS), or click "Regenerate Assets" there after edits.', 'elphmcp' ),
		);
	}

	/**
	 * Returns the categories with the Elementor-platform ones removed. Used for
	 * truthful tool counts when Elementor is inactive (those tools never register).
	 *
	 * @since 3.0.0
	 *
	 * @param array $categories get_all_tools() output.
	 * @return array
	 */
	public static function filter_out_elementor( array $categories ): array {
		return array_filter(
			$categories,
			static function ( $cat ) {
				return ! self::is_elementor_category( $cat );
			}
		);
	}

	/**
	 * Get all tools grouped by category for the UI.
	 *
	 * Returns the curated catalog (see get_tool_catalog()) and, under WP_DEBUG,
	 * cross-checks it against the live ability registry so the hand-maintained
	 * catalog can't silently drift from the actually-registered tools (F-019).
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, array{label: string, tools: array<string, array{label: string, description: string, badges: string[]}>}> Grouped tools.
	 */
	public function get_all_tools(): array {
		$catalog = $this->get_tool_catalog();

		// F-019 drift guard: the catalog carries admin-UI metadata (labels,
		// descriptions, badges) the bare ability registry doesn't have, so it
		// stays curated rather than derived. To stop it drifting, cross-check
		// each catalog slug against the live registry and log any that isn't a
		// registered ability (a renamed/removed tool, or env-gated).
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && class_exists( 'WP_Abilities_Registry' ) ) {
			$elphmcp_registry = WP_Abilities_Registry::get_instance();
			// Tools that only register when their module/feature/flag is on are
			// legitimately absent — skip them so the guard flags genuine drift
			// (renamed/removed tools) and not expected environment-gating.
			$elphmcp_conditional = array_merge(
				self::themer_php_tool_slugs(),
				self::acf_tool_slugs(),
				self::woo_tool_slugs(),
				self::metabox_tool_slugs(),
				self::form_tool_slugs(),
				self::seo_tool_slugs(),
				self::addon_tool_slugs(),
				self::theme_tool_slugs(),
				self::seo_a11y_tool_slugs(),
				self::widget_builder_tool_slugs(),
				self::block_tool_slugs(),
				self::memory_tool_slugs(),
				array( 'elphmcp/resize-media' )
			);
			foreach ( $catalog as $elphmcp_group ) {
				foreach ( array_keys( $elphmcp_group['tools'] ?? array() ) as $elphmcp_slug ) {
					// is_registered() is a silent isset() check — unlike wp_get_ability()
					// / get_registered(), it does not _doing_it_wrong() "Ability not
					// found" for env-gated tools, which was flooding debug.log (#71).
					if ( ! $elphmcp_registry->is_registered( $elphmcp_slug )
						&& ! in_array( $elphmcp_slug, $elphmcp_conditional, true ) ) {
						// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
						error_log( '[ELPHMCP] get_all_tools: catalog tool "' . $elphmcp_slug . '" is not in the ability registry (drift or environment-gated).' );
					}
				}
			}
		}

		// Pro sections are always present in the catalog so free users see the
		// (locked) Pro surface. On a build without a usable Pro license, lock
		// every tool in a `pro` category — disable its toggle and swap in a
		// "Requires ELPHMCP Pro" note — and ensure it carries the `pro` badge. On a
		// licensed build the category's own availability (e.g. WooCommerce active)
		// is left untouched, and the abilities themselves stay license-gated.
		$elphmcp_is_pro = true;
		foreach ( $catalog as &$elphmcp_pro_cat ) {
			if ( empty( $elphmcp_pro_cat['pro'] ) || empty( $elphmcp_pro_cat['tools'] ) ) {
				continue;
			}
			foreach ( $elphmcp_pro_cat['tools'] as &$elphmcp_pro_tool ) {
				if ( empty( $elphmcp_pro_tool['badges'] ) || ! is_array( $elphmcp_pro_tool['badges'] ) ) {
					$elphmcp_pro_tool['badges'] = array();
				}
				if ( ! in_array( 'pro', $elphmcp_pro_tool['badges'], true ) ) {
					array_unshift( $elphmcp_pro_tool['badges'], 'pro' );
				}
				if ( ! $elphmcp_is_pro ) {
					$elphmcp_pro_tool['available']        = false;
					$elphmcp_pro_tool['unavailable_note'] = __( 'Requires ELPHMCP Pro.', 'elphmcp' );
				}
			}
			unset( $elphmcp_pro_tool );
		}
		unset( $elphmcp_pro_cat );

		return $catalog;
	}

	/**
	 * The curated admin tool catalog: every tool grouped by category with its
	 * label, description, and badges for the Tools admin screen. This is the
	 * source of the admin-UI metadata; get_all_tools() keeps it honest against
	 * the ability registry.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, array{label: string, tools: array<string, array{label: string, description: string, badges: string[]}>}> Grouped tools.
	 */
	private function get_tool_catalog(): array {
		$tools = array(
			'query'            => array(
				'platform' => 'elementor',
				'label' => __( 'Query & Discovery', 'elphmcp' ),
				'tools' => array(
					'elphmcp/list-widgets'         => array(
						'label'       => __( 'List Widgets', 'elphmcp' ),
						'description' => __( 'Lists all available Elementor widget types and their names.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/get-widget-schema'    => array(
						'label'       => __( 'Get Widget Schema', 'elphmcp' ),
						'description' => __( 'Returns the JSON schema for a specific widget type.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/get-page-structure'   => array(
						'label'       => __( 'Get Page Structure', 'elphmcp' ),
						'description' => __( 'Returns the full Elementor element tree for a page.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/get-page-snapshot'    => array(
						'label'       => __( 'Get Page Snapshot', 'elphmcp' ),
						'description' => __( 'One normalized page digest: structure, tokens-in-use, responsive overrides, content outline, SEO-lite (+ opt-in performance/a11y/seo).', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/get-element-settings' => array(
						'label'       => __( 'Get Element Settings', 'elphmcp' ),
						'description' => __( 'Returns the settings of a specific element by ID.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/list-pages'           => array(
						'label'       => __( 'List Pages', 'elphmcp' ),
						'description' => __( 'Lists all pages/posts that use Elementor.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/list-templates'       => array(
						'label'       => __( 'List Templates', 'elphmcp' ),
						'description' => __( 'Lists all saved Elementor templates.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/get-global-settings'  => array(
						'label'       => __( 'Get Global Settings', 'elphmcp' ),
						'description' => __( 'Returns global colors, typography, and theme settings.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
				),
			),
			'gutenberg_blocks' => array(
				'platform' => 'gutenberg',
				'label' => __( 'Gutenberg Blocks', 'elphmcp' ),
				'tools' => array(
					'elphmcp/list-blocks'      => array(
						'label'       => __( 'List Blocks', 'elphmcp' ),
						'description' => __( 'Lists registered block types (name, title, category).', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/get-block-schema' => array(
						'label'       => __( 'Get Block Schema', 'elphmcp' ),
						'description' => __( 'Returns a block\'s attributes, supports, and a markup example.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/get-post-blocks'  => array(
						'label'       => __( 'Get Post Blocks', 'elphmcp' ),
						'description' => __( 'Returns a post\'s block tree with an index path per block.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/list-patterns'    => array(
						'label'       => __( 'List Patterns', 'elphmcp' ),
						'description' => __( 'Lists registered block patterns.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/add-block'        => array(
						'label'       => __( 'Add Block', 'elphmcp' ),
						'description' => __( 'Inserts block markup into a post at a position.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/update-block'     => array(
						'label'       => __( 'Update Block', 'elphmcp' ),
						'description' => __( 'Replaces the block at an index path with new markup.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/remove-block'     => array(
						'label'       => __( 'Remove Block', 'elphmcp' ),
						'description' => __( 'Deletes the block at an index path.', 'elphmcp' ),
						'badges'      => array( 'destructive' ),
					),
					'elphmcp/move-block'       => array(
						'label'       => __( 'Move Block', 'elphmcp' ),
						'description' => __( 'Moves a block to a new position.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/duplicate-block'  => array(
						'label'       => __( 'Duplicate Block', 'elphmcp' ),
						'description' => __( 'Clones the block at a path and inserts the copy after it.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/insert-pattern'   => array(
						'label'       => __( 'Insert Pattern', 'elphmcp' ),
						'description' => __( 'Inserts a registered block pattern into a post.', 'elphmcp' ),
						'badges'      => array(),
					),
				),
			),
			'wp_nav_menus'     => array(
				'platform' => 'wordpress',
				'label' => __( 'Navigation Menus', 'elphmcp' ),
				'tools' => array(
					'elphmcp/menu-read'  => array(
						'label'       => __( 'Menu Read', 'elphmcp' ),
						'description' => __( 'Read nav menus: list menus, get a menu\'s nested item tree, list theme locations, render a menu to HTML. Call with no operation to list read operations.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/menu-write' => array(
						'label'       => __( 'Menu Write', 'elphmcp' ),
						'description' => __( 'Manage nav menus: create/rename/delete menus, assign theme locations, and add/update/delete/reorder items. Call with no operation to list write operations.', 'elphmcp' ),
						'badges'      => array(),
					),
				),
			),
			'wp_content'       => array(
				'platform' => 'wordpress',
				'label' => __( 'WordPress Content', 'elphmcp' ),
				'tools' => array(
					'elphmcp/list-post-types' => array(
						'label'       => __( 'List Post Types', 'elphmcp' ),
						'description' => __( 'Lists registered post types (posts, pages, CPTs).', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/list-taxonomies' => array(
						'label'       => __( 'List Taxonomies', 'elphmcp' ),
						'description' => __( 'Lists taxonomies and optionally their terms.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/create-post'     => array(
						'label'       => __( 'Create Post', 'elphmcp' ),
						'description' => __( 'Creates a post/page/CPT with content, terms, meta, featured image.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/get-post'        => array(
						'label'       => __( 'Get Post', 'elphmcp' ),
						'description' => __( 'Returns a post\'s content, terms, meta, and featured image.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/update-post'     => array(
						'label'       => __( 'Update Post', 'elphmcp' ),
						'description' => __( 'Partial update of a post/page/CPT.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/list-posts'      => array(
						'label'       => __( 'List Posts', 'elphmcp' ),
						'description' => __( 'Lists/searches posts, pages, or any CPT (compact).', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/delete-post'     => array(
						'label'       => __( 'Delete Post', 'elphmcp' ),
						'description' => __( 'Trashes (or force-deletes) a post.', 'elphmcp' ),
						'badges'      => array( 'destructive' ),
					),
					'elphmcp/set-post-terms'  => array(
						'label'       => __( 'Set Post Terms', 'elphmcp' ),
						'description' => __( 'Assigns category/tag/custom terms to a post.', 'elphmcp' ),
						'badges'      => array(),
					),
				),
			),
			'wp_settings'      => array(
				'platform' => 'wordpress',
				'label' => __( 'WordPress Settings', 'elphmcp' ),
				'tools' => array(
					'elphmcp/get-settings'    => array(
						'label'       => __( 'Get Settings', 'elphmcp' ),
						'description' => __( 'Reads curated site settings (general, reading, writing, discussion, media, permalinks).', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/update-settings' => array(
						'label'       => __( 'Update Settings', 'elphmcp' ),
						'description' => __( 'Updates curated site settings; auto-flushes rewrite rules on permalink changes.', 'elphmcp' ),
						'badges'      => array(),
					),
				),
			),
			'performance'      => array(
				'platform' => 'wordpress',
				'label' => __( 'Performance & Security', 'elphmcp' ),
				'tools' => array(
					'elphmcp/analyze-performance' => array(
						'label'       => __( 'Analyze Performance', 'elphmcp' ),
						'description' => __( 'Audits server config, WordPress internals, and a target page; returns a scored report with recommendations.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/scan-security' => array(
						'label'       => __( 'Scan Security', 'elphmcp' ),
						'description' => __( 'Scans for malware heuristics, core file integrity, configuration hardening, and outdated/abandoned software; returns a scored report with recommendations.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
				),
			),
			'visual'           => array(
				'platform' => 'wordpress',
				'label' => __( 'Visual Verification', 'elphmcp' ),
				'tools' => array(
					'elphmcp/screenshot-page'      => array(
						'label'       => __( 'Screenshot Page', 'elphmcp' ),
						'description' => __( 'Renders a page in a headless browser and returns the screenshot as an image, so the agent can see what it built.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/check-responsive'     => array(
						'label'       => __( 'Check Responsive', 'elphmcp' ),
						'description' => __( 'Renders across breakpoints and reports overflow, element collisions, low contrast, broken images, tiny text, and console errors.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/save-visual-baseline' => array(
						'label'       => __( 'Save Visual Baseline', 'elphmcp' ),
						'description' => __( 'Stores the current appearance of a page as the reference for later comparisons.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/visual-diff'          => array(
						'label'       => __( 'Visual Diff', 'elphmcp' ),
						'description' => __( 'Re-renders and compares against the baseline; returns a difference score, the changed regions, or a red-tinted overlay image.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
				),
			),
			'filesystem'       => array(
				'platform' => 'wordpress',
				'danger'   => true,
				'label' => __( 'Filesystem', 'elphmcp' ),
				'tools' => array(
					'elphmcp/read-file'      => array( 'label' => __( 'Read File', 'elphmcp' ),      'description' => __( 'Read a file in the WordPress install.', 'elphmcp' ),          'badges' => array( 'read-only' ) ),
					'elphmcp/list-directory' => array( 'label' => __( 'List Directory', 'elphmcp' ), 'description' => __( 'List a directory in the WordPress install.', 'elphmcp' ),      'badges' => array( 'read-only' ) ),
					'elphmcp/search-files'   => array( 'label' => __( 'Search Files', 'elphmcp' ),   'description' => __( 'Search file contents across the install.', 'elphmcp' ),        'badges' => array( 'read-only' ) ),
					'elphmcp/write-file'     => array( 'label' => __( 'Write File', 'elphmcp' ),     'description' => __( 'Create/overwrite a file (backs up first). Disabled by default.', 'elphmcp' ), 'badges' => array() ),
					'elphmcp/edit-file'      => array( 'label' => __( 'Edit File', 'elphmcp' ),      'description' => __( 'Replace a string in a file (backs up first). Disabled by default.', 'elphmcp' ),  'badges' => array() ),
					'elphmcp/delete-file'    => array( 'label' => __( 'Delete File', 'elphmcp' ),    'description' => __( 'Delete a file (backs up; needs confirm). Disabled by default.', 'elphmcp' ),     'badges' => array() ),
				),
			),
			'database'         => array(
				'platform' => 'wordpress',
				'danger'   => true,
				'label' => __( 'Database', 'elphmcp' ),
				'tools' => array(
					'elphmcp/list-tables'    => array( 'label' => __( 'List Tables', 'elphmcp' ),    'description' => __( 'List database tables with sizes.', 'elphmcp' ),                'badges' => array( 'read-only' ) ),
					'elphmcp/describe-table' => array( 'label' => __( 'Describe Table', 'elphmcp' ), 'description' => __( 'Show a table\'s columns and keys.', 'elphmcp' ),               'badges' => array( 'read-only' ) ),
					'elphmcp/query'          => array( 'label' => __( 'Query (read-only)', 'elphmcp' ), 'description' => __( 'Run a read-only SQL query (SELECT/SHOW/etc.).', 'elphmcp' ), 'badges' => array( 'read-only' ) ),
					'elphmcp/insert-row'     => array( 'label' => __( 'Insert Row', 'elphmcp' ),     'description' => __( 'Insert a row (parameterized). Disabled by default.', 'elphmcp' ),   'badges' => array() ),
					'elphmcp/update-rows'    => array( 'label' => __( 'Update Rows', 'elphmcp' ),    'description' => __( 'Update rows matching a WHERE. Disabled by default.', 'elphmcp' ),   'badges' => array() ),
					'elphmcp/delete-rows'    => array( 'label' => __( 'Delete Rows', 'elphmcp' ),    'description' => __( 'Delete rows matching a WHERE (confirm). Disabled by default.', 'elphmcp' ), 'badges' => array() ),
				),
			),
			'wpcli'            => array(
				'platform' => 'wordpress',
				'danger'   => true,
				'label' => __( 'WP-CLI', 'elphmcp' ),
				'tools' => array(
					'elphmcp/run-wp-cli'       => array( 'label' => __( 'Run WP-CLI Command', 'elphmcp' ), 'description' => __( 'Run a wp-cli command (blocklist-guarded: no eval/shell/raw-SQL/config-writes). Disabled by default.', 'elphmcp' ), 'badges' => array() ),
					'elphmcp/dispatch-wp-cli'  => array( 'label' => __( 'Dispatch WP-CLI Job', 'elphmcp' ), 'description' => __( 'Run a wp-cli command as a detached background job (long migrations / bulk tasks). Disabled by default.', 'elphmcp' ), 'badges' => array() ),
					'elphmcp/get-wp-cli-job'   => array( 'label' => __( 'Get WP-CLI Job', 'elphmcp' ), 'description' => __( 'Poll a background job\'s status, exit code, and output.', 'elphmcp' ), 'badges' => array( 'read-only' ) ),
					'elphmcp/list-wp-cli-jobs' => array( 'label' => __( 'List WP-CLI Jobs', 'elphmcp' ), 'description' => __( 'List recent WP-CLI background jobs.', 'elphmcp' ), 'badges' => array( 'read-only' ) ),
				),
			),
			'transactions'     => array(
				'platform' => 'wordpress',
				'label' => __( 'Changes & Rollback', 'elphmcp' ),
				'tools' => array(
					'elphmcp/list-changes'    => array( 'label' => __( 'List Changes', 'elphmcp' ),    'description' => __( 'List recent AI-made changes (Elementor/filesystem/database), newest first.', 'elphmcp' ), 'badges' => array( 'read-only' ) ),
					'elphmcp/get-change'      => array( 'label' => __( 'Get Change', 'elphmcp' ),      'description' => __( 'Full detail of one change-ledger entry, including its rollback reference.', 'elphmcp' ), 'badges' => array( 'read-only' ) ),
					'elphmcp/rollback-change' => array( 'label' => __( 'Roll Back Change', 'elphmcp' ), 'description' => __( 'Undo one recorded change by id (page/file/database). Only reverts changes ELPHMCP recorded.', 'elphmcp' ), 'badges' => array() ),
				),
			),
			'search'           => array(
				'platform' => 'wordpress',
				'label' => __( 'Content Search', 'elphmcp' ),
				'tools' => array(
					'elphmcp/search-content'  => array( 'label' => __( 'Search Content', 'elphmcp' ),  'description' => __( 'Search the site\'s pages, templates, widgets, and global styles to reuse existing content.', 'elphmcp' ), 'badges' => array( 'read-only' ) ),
					'elphmcp/reindex-search'  => array( 'label' => __( 'Reindex Search', 'elphmcp' ),  'description' => __( 'Rebuild the content-search index (also updates on save).', 'elphmcp' ), 'badges' => array() ),
				),
			),
			'content_mirror'   => array(
				'platform' => 'wordpress',
				'label' => __( 'Content Mirror (Git)', 'elphmcp' ),
				'tools' => array(
					'elphmcp/export-content'        => array( 'label' => __( 'Export Content', 'elphmcp' ),        'description' => __( 'Export page/template content to git-trackable JSON files.', 'elphmcp' ), 'badges' => array() ),
					'elphmcp/restore-content'       => array( 'label' => __( 'Restore Content', 'elphmcp' ),       'description' => __( 'Restore a page/template from its mirror file (file-based undo).', 'elphmcp' ), 'badges' => array() ),
					'elphmcp/list-content-exports'  => array( 'label' => __( 'List Content Exports', 'elphmcp' ), 'description' => __( 'List the mirror files on disk.', 'elphmcp' ), 'badges' => array( 'read-only' ) ),
				),
			),
			'wp_packages'      => array(
				'platform' => 'wordpress',
				'label' => __( 'Plugins & Themes', 'elphmcp' ),
				'tools' => array(
					'elphmcp/list-plugins'      => array(
						'label'       => __( 'List Plugins', 'elphmcp' ),
						'description' => __( 'Lists installed plugins, status, versions, and updates.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/search-plugins'    => array(
						'label'       => __( 'Search Plugins', 'elphmcp' ),
						'description' => __( 'Searches the wordpress.org plugin directory.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/install-plugin'    => array(
						'label'       => __( 'Install Plugin', 'elphmcp' ),
						'description' => __( 'Installs a plugin from wordpress.org by slug.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/activate-plugin'   => array(
						'label'       => __( 'Activate Plugin', 'elphmcp' ),
						'description' => __( 'Activates an installed plugin.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/deactivate-plugin' => array(
						'label'       => __( 'Deactivate Plugin', 'elphmcp' ),
						'description' => __( 'Deactivates a plugin (never ELPHMCP or Elementor).', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/update-plugin'     => array(
						'label'       => __( 'Update Plugin', 'elphmcp' ),
						'description' => __( 'Updates a plugin to the latest wordpress.org version.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/delete-plugin'     => array(
						'label'       => __( 'Delete Plugin', 'elphmcp' ),
						'description' => __( 'Permanently deletes an inactive plugin.', 'elphmcp' ),
						'badges'      => array( 'destructive' ),
					),
					'elphmcp/list-themes'       => array(
						'label'       => __( 'List Themes', 'elphmcp' ),
						'description' => __( 'Lists installed themes, active status, and updates.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/search-themes'     => array(
						'label'       => __( 'Search Themes', 'elphmcp' ),
						'description' => __( 'Searches the wordpress.org theme directory.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/install-theme'     => array(
						'label'       => __( 'Install Theme', 'elphmcp' ),
						'description' => __( 'Installs a theme from wordpress.org by slug.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/switch-theme'      => array(
						'label'       => __( 'Switch Theme', 'elphmcp' ),
						'description' => __( 'Activates an installed theme.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/update-theme'      => array(
						'label'       => __( 'Update Theme', 'elphmcp' ),
						'description' => __( 'Updates a theme to the latest wordpress.org version.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/delete-theme'      => array(
						'label'       => __( 'Delete Theme', 'elphmcp' ),
						'description' => __( 'Permanently deletes an inactive theme.', 'elphmcp' ),
						'badges'      => array( 'destructive' ),
					),
				),
			),
			'wp_users'         => array(
				'platform' => 'wordpress',
				'label' => __( 'Users', 'elphmcp' ),
				'tools' => array(
					'elphmcp/list-users'   => array(
						'label'       => __( 'List Users', 'elphmcp' ),
						'description' => __( 'Lists users (admin-only); filter by role/search.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/get-user'     => array(
						'label'       => __( 'Get User', 'elphmcp' ),
						'description' => __( 'Returns one user\'s profile detail.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/create-user'  => array(
						'label'       => __( 'Create User', 'elphmcp' ),
						'description' => __( 'Creates a non-admin user; auto-password + email.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/update-user'  => array(
						'label'       => __( 'Update User', 'elphmcp' ),
						'description' => __( 'Edits a non-admin user\'s profile (no role/password; admins refused).', 'elphmcp' ),
						'badges'      => array(),
					),
				),
			),
			'wp_acf'           => array(
				'platform' => 'plugins',
				'group'    => 'dynamic',
				'label'    => __( 'ACF (Advanced Custom Fields)', 'elphmcp' ),
				'note'     => __( 'Plugin integrations are exposed as two tools, one Read, one Write. The AI calls a tool with an operation name; each tool bundles the operations listed on its card. Toggle a tool to allow or block all of its operations at once. Post-type & taxonomy operations need ACF 6.1+.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/acf-read'  => array(
						'label'       => __( 'ACF Read', 'elphmcp' ),
						'description' => __( 'Read Advanced Custom Fields data, field groups, field values, options pages, and (ACF 6.1+) ACF-managed post types and taxonomies.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
						'operations'  => array(
							'list-field-groups',
							'get-field-group',
							'list-options-pages',
							'get-fields',
							'list-post-types',
							'get-post-type',
							'list-taxonomies',
							'get-taxonomy',
						),
					),
					'elphmcp/acf-write' => array(
						'label'       => __( 'ACF Write', 'elphmcp' ),
						'description' => __( 'Write Advanced Custom Fields data, field values, field groups, and (ACF 6.1+) ACF-managed post types and taxonomies. No delete operations; slugs and field keys are immutable.', 'elphmcp' ),
						'badges'      => array(),
						'operations'  => array(
							'update-fields',
							'create-field-group',
							'update-field-group',
							'create-post-type',
							'update-post-type',
							'create-taxonomy',
							'update-taxonomy',
						),
					),
				),
			),
			'wp_woo'           => array(
				'platform' => 'plugins',
				'group'    => 'ecommerce',
				'pro'      => true,
				'label'    => __( 'WooCommerce', 'elphmcp' ),
				'note'     => __( 'WooCommerce is exposed as two tools, one Read, one Write, over the full wc/v3 API (~120 operations). The AI calls a tool with an operation name; toggle a tool to allow or block all of its operations at once. Money/irreversible operations (refunds, deletes, batch) additionally require confirm:true. Requires WooCommerce active.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/woo-read'  => array(
						'label'            => __( 'WooCommerce Read', 'elphmcp' ),
						'description'      => __( 'Read products, variations, orders, refunds, customers, coupons, reports, settings, shipping, taxes, webhooks, and system status. Call the tool with no operation to list all read operations.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'list-products', 'get-order', 'list-orders', 'list-customers', 'list-coupons', 'report-sales', 'get-settings', 'list-webhooks', 'system-status', '… ~58 read operations' ),
						'available'        => self::woo_available(),
						'unavailable_note' => __( 'Install & activate WooCommerce to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/woo-write' => array(
						'label'            => __( 'WooCommerce Write', 'elphmcp' ),
						'description'      => __( 'Create, update, and delete products, orders, refunds, customers, coupons, settings, shipping, taxes, and webhooks. Refunds/deletes/batch require confirm:true. Call the tool with no operation to list all write operations.', 'elphmcp' ),
						'badges'           => array( 'destructive' ),
						'operations'       => array( 'create-product', 'update-order', 'create-refund', 'create-customer', 'delete-order', 'update-setting', '… ~59 write operations' ),
						'available'        => self::woo_available(),
						'unavailable_note' => __( 'Install & activate WooCommerce to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_metabox'       => array(
				'platform' => 'plugins',
				'group'    => 'dynamic',
				'label'    => __( 'Meta Box', 'elphmcp' ),
				'note'     => __( 'Plugin integrations are exposed as two tools, one Read, one Write. The AI calls a tool with an operation name; each tool bundles the operations listed on its card. Toggle a tool to allow or block all of its operations at once.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/metabox-read'  => array(
						'label'       => __( 'Meta Box Read', 'elphmcp' ),
						'description' => __( 'Read Meta Box data, field groups, field definitions, and field values for posts and other supported object types.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
						'operations'  => array(
							'list-field-groups',
							'get-field-group',
							'get-fields',
						),
					),
					'elphmcp/metabox-write' => array(
						'label'       => __( 'Meta Box Write', 'elphmcp' ),
						'description' => __( 'Write Meta Box field values. No delete operations; unknown fields are skipped, not created.', 'elphmcp' ),
						'badges'      => array(),
						'operations'  => array(
							'update-fields',
						),
					),
				),
			),
			'wp_ea'            => array(
				'platform' => 'plugins',
				'group'    => 'addons',
				'pro'      => true,
				'label'    => __( 'Essential Addons for Elementor', 'elphmcp' ),
				'note'     => __( 'Discovery for the Essential Addons widget pack. Its widgets are placed with the standard Add Free Widget tool, so this adds no widget-adding tool of its own, just the catalog and a readable schema (an addon widget can carry 400+ controls).', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/essential-addons-read' => array(
						'label'            => __( 'Essential Addons Read', 'elphmcp' ),
						'description'      => __( 'List Essential Addons widgets registered on this site and inspect a widget\'s content controls.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'list-widgets', 'get-widget-schema' ),
						'available'        => self::essential_addons_available(),
						'unavailable_note' => __( 'Install & activate Essential Addons for Elementor to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_premium'       => array(
				'platform' => 'plugins',
				'group'    => 'addons',
				'pro'      => true,
				'label'    => __( 'Premium Addons for Elementor', 'elphmcp' ),
				'note'     => __( 'Discovery for the Premium Addons widget pack. As with Essential Addons, widgets are placed with the standard Add Free Widget tool; this supplies the catalog and a curated schema.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/premium-addons-read' => array(
						'label'            => __( 'Premium Addons Read', 'elphmcp' ),
						'description'      => __( 'List Premium Addons widgets registered on this site and inspect a widget\'s content controls.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'list-widgets', 'get-widget-schema' ),
						'available'        => self::premium_addons_available(),
						'unavailable_note' => __( 'Install & activate Premium Addons for Elementor to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_uae'           => array(
				'platform' => 'plugins',
				'group'    => 'addons',
				'pro'      => true,
				'label'    => __( 'Ultimate Addons for Elementor', 'elphmcp' ),
				'note'     => __( 'Ultimate Addons for Elementor (UAE, formerly Header Footer Elementor) exposed as two tools, one Read, one Write. UAE is both a widget pack and a template plugin: reads discover its widgets and list header/footer templates with their display conditions; writes create, update, retarget and delete templates. Widgets are placed, and template content built, with the normal Elementor tools. Delete requires confirm:true.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/uae-read'  => array(
						'label'            => __( 'Ultimate Addons for Elementor Read', 'elphmcp' ),
						'description'      => self::uae_templates_available()
							? __( 'Discover UAE widgets, and list its header/footer/block templates with their type, status and display conditions.', 'elphmcp' )
							: __( 'Discover the UAE widgets registered on this site and inspect the content controls of a widget.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => self::uae_templates_available()
							? array( 'list-widgets', 'get-widget-schema', 'list-templates', 'get-template' )
							: array( 'list-widgets', 'get-widget-schema' ),
						'available'        => self::uae_available(),
						'unavailable_note' => __( 'Install & activate Ultimate Addons for Elementor to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/uae-write' => array(
						'label'            => __( 'Ultimate Addons for Elementor Write', 'elphmcp' ),
						'description'      => __( 'Create, update, retarget and delete UAE templates. These render site-wide, so this tool is off by default and delete needs confirmation.', 'elphmcp' ),
						'badges'           => array( 'destructive' ),
						'operations'       => array( 'create-template', 'update-template', 'set-display-conditions', 'delete-template' ),
						'available'        => self::uae_templates_available(),
						'unavailable_note' => self::uae_pro_available()
							? __( 'UAE templates come from the free Ultimate Addons for Elementor plugin. UAE Pro on its own supplies widgets, which the Read tool already covers.', 'elphmcp' )
							: __( 'Install & activate Ultimate Addons for Elementor to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_cf7'           => array(
				'platform' => 'plugins',
				'group'    => 'forms',
				'label'    => __( 'Contact Form 7', 'elphmcp' ),
				'note'     => __( 'Contact Form 7 exposed as two tools, one Read, one Write. Reads list forms, fields, mail templates and messages; writes update mail, messages, and settings. CF7 stores no submissions, so there are no entry operations.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/cf7-read'  => array(
						'label'            => __( 'Contact Form 7 Read', 'elphmcp' ),
						'description'      => __( 'Read CF7 forms, fields, mail templates, messages, and settings.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'list-forms', 'get-form', 'list-notifications', 'get-settings' ),
						'available'        => self::cf7_available(),
						'unavailable_note' => __( 'Install & activate Contact Form 7 to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/cf7-write' => array(
						'label'            => __( 'Contact Form 7 Write', 'elphmcp' ),
						'description'      => __( 'Update CF7 mail templates, messages, and additional settings.', 'elphmcp' ),
						'badges'           => array(),
						'operations'       => array( 'update-notification', 'update-messages', 'update-form-settings' ),
						'available'        => self::cf7_available(),
						'unavailable_note' => __( 'Install & activate Contact Form 7 to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_wpforms'       => array(
				'platform' => 'plugins',
				'group'    => 'forms',
				'pro'      => true,
				'label'    => __( 'WPForms', 'elphmcp' ),
				'note'     => __( 'WPForms exposed as two tools, one Read, one Write. Reads cover forms, fields, notifications, and entries (entries require WPForms Pro); writes update settings/notifications and manage entries. Requires WPForms active.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/wpforms-read'  => array(
						'label'            => __( 'WPForms Read', 'elphmcp' ),
						'description'      => __( 'Read WPForms forms, fields, notifications, and entries (entries require WPForms Pro).', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'list-forms', 'get-form', 'list-notifications', 'list-entries', 'get-entry', 'get-settings' ),
						'available'        => self::wpforms_available(),
						'unavailable_note' => __( 'Install & activate WPForms to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/wpforms-write' => array(
						'label'            => __( 'WPForms Write', 'elphmcp' ),
						'description'      => __( 'Update WPForms notifications, set entry status, and delete entries (confirm:true). Entry operations require WPForms Pro.', 'elphmcp' ),
						'badges'           => array( 'destructive' ),
						'operations'       => array( 'update-notification', 'update-entry-status', 'delete-entry' ),
						'available'        => self::wpforms_available(),
						'unavailable_note' => __( 'Install & activate WPForms to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_gravityforms'  => array(
				'platform' => 'plugins',
				'group'    => 'forms',
				'pro'      => true,
				'label'    => __( 'Gravity Forms', 'elphmcp' ),
				'note'     => __( 'Gravity Forms exposed as two tools, one Read, one Write, over the GFAPI. Reads cover forms, fields, notifications, and entries; writes set entry status and delete entries. Requires Gravity Forms active.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/gravityforms-read'  => array(
						'label'            => __( 'Gravity Forms Read', 'elphmcp' ),
						'description'      => __( 'Read Gravity Forms forms, fields, notifications, and entries.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'list-forms', 'get-form', 'list-notifications', 'list-entries', 'get-entry', 'get-settings' ),
						'available'        => self::gravityforms_available(),
						'unavailable_note' => __( 'Install & activate Gravity Forms to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/gravityforms-write' => array(
						'label'            => __( 'Gravity Forms Write', 'elphmcp' ),
						'description'      => __( 'Set Gravity Forms entry status (active/spam/trash) and delete entries (confirm:true).', 'elphmcp' ),
						'badges'           => array( 'destructive' ),
						'operations'       => array( 'update-entry-status', 'delete-entry' ),
						'available'        => self::gravityforms_available(),
						'unavailable_note' => __( 'Install & activate Gravity Forms to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_fluentforms'   => array(
				'platform' => 'plugins',
				'group'    => 'forms',
				'pro'      => true,
				'label'    => __( 'Fluent Forms', 'elphmcp' ),
				'note'     => __( 'Fluent Forms exposed as two tools, one Read, one Write. Reads cover forms, fields, and submissions; writes set submission status and delete submissions. Requires Fluent Forms active.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/fluentforms-read'  => array(
						'label'            => __( 'Fluent Forms Read', 'elphmcp' ),
						'description'      => __( 'Read Fluent Forms forms, fields, and submissions.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'list-forms', 'get-form', 'list-entries', 'get-entry' ),
						'available'        => self::fluentforms_available(),
						'unavailable_note' => __( 'Install & activate Fluent Forms to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/fluentforms-write' => array(
						'label'            => __( 'Fluent Forms Write', 'elphmcp' ),
						'description'      => __( 'Set Fluent Forms submission status and delete submissions (confirm:true).', 'elphmcp' ),
						'badges'           => array( 'destructive' ),
						'operations'       => array( 'update-entry-status', 'delete-entry' ),
						'available'        => self::fluentforms_available(),
						'unavailable_note' => __( 'Install & activate Fluent Forms to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_ninjaforms'    => array(
				'platform' => 'plugins',
				'group'    => 'forms',
				'pro'      => true,
				'label'    => __( 'Ninja Forms', 'elphmcp' ),
				'note'     => __( 'Ninja Forms exposed as two tools, one Read, one Write. Reads cover forms, fields, and submissions; writes delete submissions. Requires Ninja Forms active.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/ninjaforms-read'  => array(
						'label'            => __( 'Ninja Forms Read', 'elphmcp' ),
						'description'      => __( 'Read Ninja Forms forms, fields, and submissions.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'list-forms', 'get-form', 'list-entries', 'get-entry' ),
						'available'        => self::ninjaforms_available(),
						'unavailable_note' => __( 'Install & activate Ninja Forms to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/ninjaforms-write' => array(
						'label'            => __( 'Ninja Forms Write', 'elphmcp' ),
						'description'      => __( 'Delete Ninja Forms submissions (confirm:true).', 'elphmcp' ),
						'badges'           => array( 'destructive' ),
						'operations'       => array( 'delete-entry' ),
						'available'        => self::ninjaforms_available(),
						'unavailable_note' => __( 'Install & activate Ninja Forms to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_formidable'    => array(
				'platform' => 'plugins',
				'group'    => 'forms',
				'pro'      => true,
				'label'    => __( 'Formidable Forms', 'elphmcp' ),
				'note'     => __( 'Formidable Forms exposed as two tools, one Read, one Write. Reads cover forms, fields, notifications, and entries; writes update notifications and delete entries. Requires Formidable Forms active.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/formidable-read'  => array(
						'label'            => __( 'Formidable Forms Read', 'elphmcp' ),
						'description'      => __( 'Read Formidable forms, fields, notifications, and entries.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'list-forms', 'get-form', 'list-notifications', 'list-entries', 'get-entry' ),
						'available'        => self::formidable_available(),
						'unavailable_note' => __( 'Install & activate Formidable Forms to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/formidable-write' => array(
						'label'            => __( 'Formidable Forms Write', 'elphmcp' ),
						'description'      => __( 'Delete Formidable entries (confirm:true).', 'elphmcp' ),
						'badges'           => array( 'destructive' ),
						'operations'       => array( 'delete-entry' ),
						'available'        => self::formidable_available(),
						'unavailable_note' => __( 'Install & activate Formidable Forms to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_metform'       => array(
				'platform' => 'plugins',
				'group'    => 'forms',
				'pro'      => true,
				'label'    => __( 'MetForm', 'elphmcp' ),
				'note'     => __( 'MetForm exposed as two tools, one Read, one Write. Reads cover forms, fields, and entries; writes delete entries. Requires MetForm (and Elementor) active.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/metform-read'  => array(
						'label'            => __( 'MetForm Read', 'elphmcp' ),
						'description'      => __( 'Read MetForm forms, fields, and entries.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'list-forms', 'get-form', 'list-entries', 'get-entry' ),
						'available'        => self::metform_available(),
						'unavailable_note' => __( 'Install & activate MetForm to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/metform-write' => array(
						'label'            => __( 'MetForm Write', 'elphmcp' ),
						'description'      => __( 'Delete MetForm entries (confirm:true).', 'elphmcp' ),
						'badges'           => array( 'destructive' ),
						'operations'       => array( 'delete-entry' ),
						'available'        => self::metform_available(),
						'unavailable_note' => __( 'Install & activate MetForm to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_sureforms'     => array(
				'platform' => 'plugins',
				'group'    => 'forms',
				'pro'      => true,
				'label'    => __( 'SureForms', 'elphmcp' ),
				'note'     => __( 'SureForms exposed as two tools, one Read, one Write. Reads cover forms, fields, and entries; writes set entry status and delete entries. Requires SureForms active.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/sureforms-read'  => array(
						'label'            => __( 'SureForms Read', 'elphmcp' ),
						'description'      => __( 'Read SureForms forms, fields, and entries.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'list-forms', 'get-form', 'list-entries', 'get-entry' ),
						'available'        => self::sureforms_available(),
						'unavailable_note' => __( 'Install & activate SureForms to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/sureforms-write' => array(
						'label'            => __( 'SureForms Write', 'elphmcp' ),
						'description'      => __( 'Set SureForms entry status and delete entries (confirm:true).', 'elphmcp' ),
						'badges'           => array( 'destructive' ),
						'operations'       => array( 'update-entry-status', 'delete-entry' ),
						'available'        => self::sureforms_available(),
						'unavailable_note' => __( 'Install & activate SureForms to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_forminator'    => array(
				'platform' => 'plugins',
				'group'    => 'forms',
				'pro'      => true,
				'label'    => __( 'Forminator', 'elphmcp' ),
				'note'     => __( 'Forminator exposed as two tools, one Read, one Write. Reads cover forms (id, name, shortcode, fields) and submissions; writes delete a submission. Requires Forminator active.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/forminator-read'  => array(
						'label'            => __( 'Forminator Read', 'elphmcp' ),
						'description'      => __( 'Read Forminator forms, fields, shortcodes, and submissions.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'list-forms', 'get-form', 'list-entries', 'get-entry' ),
						'available'        => self::forminator_available(),
						'unavailable_note' => __( 'Install & activate Forminator to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/forminator-write' => array(
						'label'            => __( 'Forminator Write', 'elphmcp' ),
						'description'      => __( 'Delete a Forminator submission (confirm:true).', 'elphmcp' ),
						'badges'           => array( 'destructive' ),
						'operations'       => array( 'delete-entry' ),
						'available'        => self::forminator_available(),
						'unavailable_note' => __( 'Install & activate Forminator to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_slimseo'       => array(
				'platform' => 'plugins',
				'group'    => 'seo',
				'label'    => __( 'Slim SEO', 'elphmcp' ),
				'note'     => __( 'Slim SEO exposed as two tools, one Read, one Write. Read and write the SEO metadata (title, description, canonical, robots, social) Slim SEO stores for posts and terms, plus its site settings.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/slimseo-read'  => array(
						'label'            => __( 'Slim SEO Read', 'elphmcp' ),
						'description'      => __( 'Read Slim SEO post/term SEO metadata and site settings.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'get-post-seo', 'get-term-seo', 'get-settings' ),
						'available'        => self::slimseo_available(),
						'unavailable_note' => __( 'Install & activate Slim SEO to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/slimseo-write' => array(
						'label'            => __( 'Slim SEO Write', 'elphmcp' ),
						'description'      => __( 'Update Slim SEO post/term SEO metadata.', 'elphmcp' ),
						'badges'           => array(),
						'operations'       => array( 'update-post-seo', 'update-term-seo' ),
						'available'        => self::slimseo_available(),
						'unavailable_note' => __( 'Install & activate Slim SEO to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_yoast'         => array(
				'platform' => 'plugins',
				'group'    => 'seo',
				'pro'      => true,
				'label'    => __( 'Yoast SEO', 'elphmcp' ),
				'note'     => __( 'Yoast SEO exposed as two tools, one Read, one Write. Read and write the SEO metadata (title, description, canonical, robots, social, focus keyword) Yoast stores for posts and terms, plus site settings.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/yoast-read'  => array(
						'label'            => __( 'Yoast SEO Read', 'elphmcp' ),
						'description'      => __( 'Read Yoast post/term SEO metadata and site settings.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'get-post-seo', 'get-term-seo', 'get-settings' ),
						'available'        => self::yoast_available(),
						'unavailable_note' => __( 'Install & activate Yoast SEO to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/yoast-write' => array(
						'label'            => __( 'Yoast SEO Write', 'elphmcp' ),
						'description'      => __( 'Update Yoast post/term SEO metadata.', 'elphmcp' ),
						'badges'           => array(),
						'operations'       => array( 'update-post-seo', 'update-term-seo' ),
						'available'        => self::yoast_available(),
						'unavailable_note' => __( 'Install & activate Yoast SEO to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_rankmath'      => array(
				'platform' => 'plugins',
				'group'    => 'seo',
				'pro'      => true,
				'label'    => __( 'Rank Math', 'elphmcp' ),
				'note'     => __( 'Rank Math exposed as two tools, one Read, one Write. Read/write post & term SEO metadata and site settings; also read schema (structured data).', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/rankmath-read'  => array(
						'label'            => __( 'Rank Math Read', 'elphmcp' ),
						'description'      => __( 'Read Rank Math post/term SEO metadata, schema, and site settings.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'get-post-seo', 'get-term-seo', 'get-schema', 'get-settings' ),
						'available'        => self::rankmath_available(),
						'unavailable_note' => __( 'Install & activate Rank Math to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/rankmath-write' => array(
						'label'            => __( 'Rank Math Write', 'elphmcp' ),
						'description'      => __( 'Update Rank Math post/term SEO metadata.', 'elphmcp' ),
						'badges'           => array(),
						'operations'       => array( 'update-post-seo', 'update-term-seo' ),
						'available'        => self::rankmath_available(),
						'unavailable_note' => __( 'Install & activate Rank Math to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_aioseo'        => array(
				'platform' => 'plugins',
				'group'    => 'seo',
				'pro'      => true,
				'label'    => __( 'All in One SEO', 'elphmcp' ),
				'note'     => __( 'All in One SEO exposed as two tools, one Read, one Write. Read/write post SEO metadata and read schema (structured data) + site settings.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/aioseo-read'  => array(
						'label'            => __( 'All in One SEO Read', 'elphmcp' ),
						'description'      => __( 'Read AIOSEO post SEO metadata, schema, and site settings.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'get-post-seo', 'get-schema', 'get-settings' ),
						'available'        => self::aioseo_available(),
						'unavailable_note' => __( 'Install & activate All in One SEO to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/aioseo-write' => array(
						'label'            => __( 'All in One SEO Write', 'elphmcp' ),
						'description'      => __( 'Update AIOSEO post SEO metadata.', 'elphmcp' ),
						'badges'           => array(),
						'operations'       => array( 'update-post-seo' ),
						'available'        => self::aioseo_available(),
						'unavailable_note' => __( 'Install & activate All in One SEO to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_seopress'      => array(
				'platform' => 'plugins',
				'group'    => 'seo',
				'pro'      => true,
				'label'    => __( 'SEOPress', 'elphmcp' ),
				'note'     => __( 'SEOPress exposed as two tools, one Read, one Write. Read/write post & term SEO metadata and site settings; also read schema (structured data).', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/seopress-read'  => array(
						'label'            => __( 'SEOPress Read', 'elphmcp' ),
						'description'      => __( 'Read SEOPress post/term SEO metadata, schema, and site settings.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'get-post-seo', 'get-term-seo', 'get-settings', 'get-schema' ),
						'available'        => self::seopress_available(),
						'unavailable_note' => __( 'Install & activate SEOPress to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/seopress-write' => array(
						'label'            => __( 'SEOPress Write', 'elphmcp' ),
						'description'      => __( 'Update SEOPress post/term SEO metadata.', 'elphmcp' ),
						'badges'           => array(),
						'operations'       => array( 'update-post-seo', 'update-term-seo' ),
						'available'        => self::seopress_available(),
						'unavailable_note' => __( 'Install & activate SEOPress to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_seoframework'  => array(
				'platform' => 'plugins',
				'group'    => 'seo',
				'pro'      => true,
				'label'    => __( 'The SEO Framework', 'elphmcp' ),
				'note'     => __( 'The SEO Framework exposed as two tools, one Read, one Write. Read and write the SEO metadata (title, description, canonical, robots, social) it stores for posts and terms.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/seoframework-read'  => array(
						'label'            => __( 'The SEO Framework Read', 'elphmcp' ),
						'description'      => __( 'Read The SEO Framework post/term SEO metadata.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'get-post-seo', 'get-term-seo' ),
						'available'        => self::seoframework_available(),
						'unavailable_note' => __( 'Install & activate The SEO Framework to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/seoframework-write' => array(
						'label'            => __( 'The SEO Framework Write', 'elphmcp' ),
						'description'      => __( 'Update The SEO Framework post/term SEO metadata.', 'elphmcp' ),
						'badges'           => array(),
						'operations'       => array( 'update-post-seo', 'update-term-seo' ),
						'available'        => self::seoframework_available(),
						'unavailable_note' => __( 'Install & activate The SEO Framework to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'wp_surerank'      => array(
				'platform' => 'plugins',
				'group'    => 'seo',
				'pro'      => true,
				'label'    => __( 'SureRank', 'elphmcp' ),
				'note'     => __( 'SureRank exposed as two tools, one Read, one Write. Read and write the SEO metadata (title, description, canonical, robots, social) SureRank stores for posts and terms.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/surerank-read'  => array(
						'label'            => __( 'SureRank Read', 'elphmcp' ),
						'description'      => __( 'Read SureRank post/term SEO metadata and site settings.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'get-post-seo', 'get-term-seo', 'get-settings' ),
						'available'        => self::surerank_available(),
						'unavailable_note' => __( 'Install & activate SureRank to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/surerank-write' => array(
						'label'            => __( 'SureRank Write', 'elphmcp' ),
						'description'      => __( 'Update SureRank post/term SEO metadata.', 'elphmcp' ),
						'badges'           => array(),
						'operations'       => array( 'update-post-seo', 'update-term-seo' ),
						'available'        => self::surerank_available(),
						'unavailable_note' => __( 'Install & activate SureRank to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'theme_active'     => array(
				'platform' => 'themes',
				'label'    => __( 'Active Theme', 'elphmcp' ),
				'note'     => __( 'Theme integrations are exposed as two tools, one Read, one Write, that bundle internal operations. The AI calls a tool with an operation name; toggle a tool to allow or block all of its operations at once.', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/theme-read'  => array(
						'label'       => __( 'Theme Read', 'elphmcp' ),
						'description' => __( 'Read the active theme: context (framework, block-theme, supports, menu locations, child status) and theme_mod values.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
						'operations'  => array( 'get-theme-context', 'get-mods' ),
					),
					'elphmcp/theme-write' => array(
						'label'       => __( 'Theme Write', 'elphmcp' ),
						'description' => __( 'Set theme_mod values and create + activate a child theme so the agent can edit theme files (create-child-theme requires confirm:true).', 'elphmcp' ),
						'badges'      => array(),
						'operations'  => array( 'set-mods', 'create-child-theme' ),
					),
				),
			),
			'theme_astra_spectra' => array(
				'platform' => 'themes',
				'label'    => __( 'Astra + Spectra', 'elphmcp' ),
				'note'     => __( 'The Astra theme and its Spectra blocks companion, grouped as one pack. Astra tools manage the theme\'s settings (enabled only when Astra is the active theme); Spectra tools give the block catalog + insertion (enabled only when the Spectra plugin is active). Toggles for an inactive component are disabled until you install and activate it.', 'elphmcp' ),
				'notice'   => self::spectra_file_generation_notice(),
				'tools'    => array(
					'elphmcp/astra-read'    => array(
						'label'            => __( 'Astra Read', 'elphmcp' ),
						'description'      => __( 'Read Astra settings (colors, typography, layout, header/footer) with value + type/label/group metadata.', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'get-settings' ),
						'available'        => self::astra_available(),
						'unavailable_note' => __( 'Activate the Astra theme to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/astra-write'   => array(
						'label'            => __( 'Astra Write', 'elphmcp' ),
						'description'      => __( 'Write Astra settings; non-allowlisted keys are reported in skipped[].', 'elphmcp' ),
						'badges'           => array(),
						'operations'       => array( 'update-settings' ),
						'available'        => self::astra_available(),
						'unavailable_note' => __( 'Activate the Astra theme to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/spectra-read'  => array(
						'label'            => __( 'Spectra Read', 'elphmcp' ),
						'description'      => __( 'Catalog of available Spectra blocks (list-blocks) and each block\'s real attributes + example markup (get-block-schema).', 'elphmcp' ),
						'badges'           => array( 'read-only' ),
						'operations'       => array( 'list-blocks', 'get-block-schema' ),
						'available'        => self::spectra_available(),
						'unavailable_note' => __( 'Install & activate the Spectra plugin to enable this tool.', 'elphmcp' ),
					),
					'elphmcp/spectra-write' => array(
						'label'            => __( 'Spectra Write', 'elphmcp' ),
						'description'      => __( 'Insert a Spectra block into a post with a generated block_id (add-block); Spectra applies its own defaults.', 'elphmcp' ),
						'badges'           => array(),
						'operations'       => array( 'add-block' ),
						'available'        => self::spectra_available(),
						'unavailable_note' => __( 'Install & activate the Spectra plugin to enable this tool.', 'elphmcp' ),
					),
				),
			),
			'page'             => array(
				'platform' => 'elementor',
				'label' => __( 'Page Management', 'elphmcp' ),
				'tools' => array(
					'elphmcp/create-page'          => array(
						'label'       => __( 'Create Page', 'elphmcp' ),
						'description' => __( 'Creates a new WordPress page with Elementor enabled.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/update-page-settings' => array(
						'label'       => __( 'Update Page Settings', 'elphmcp' ),
						'description' => __( 'Updates Elementor page-level settings (layout, canvas, etc).', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/delete-page-content'  => array(
						'label'       => __( 'Delete Page Content', 'elphmcp' ),
						'description' => __( 'Removes all Elementor content from a page.', 'elphmcp' ),
						'badges'      => array( 'destructive' ),
					),
					'elphmcp/import-template'      => array(
						'label'       => __( 'Import Template', 'elphmcp' ),
						'description' => __( 'Imports an Elementor template JSON into a page.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/export-page'          => array(
						'label'       => __( 'Export Page', 'elphmcp' ),
						'description' => __( 'Exports a page\'s Elementor data as JSON.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
				),
			),
			'layout'           => array(
				'platform' => 'elementor',
				'label' => __( 'Layout & Structure', 'elphmcp' ),
				'tools' => array(
					'elphmcp/add-container'     => array(
						'label'       => __( 'Add Container', 'elphmcp' ),
						'description' => __( 'Adds a new flexbox container to a page or inside another container.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/move-element'      => array(
						'label'       => __( 'Move Element', 'elphmcp' ),
						'description' => __( 'Moves an element to a new parent or position.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/remove-element'    => array(
						'label'       => __( 'Remove Element', 'elphmcp' ),
						'description' => __( 'Removes an element and all its children from the page.', 'elphmcp' ),
						'badges'      => array( 'destructive' ),
					),
					'elphmcp/duplicate-element'    => array(
						'label'       => __( 'Duplicate Element', 'elphmcp' ),
						'description' => __( 'Creates a deep copy of an element and inserts it after the original.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/update-container'     => array(
						'label'       => __( 'Update Container', 'elphmcp' ),
						'description' => __( 'Updates settings on an existing container element.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/get-container-schema' => array(
						'label'       => __( 'Get Container Schema', 'elphmcp' ),
						'description' => __( 'Returns the JSON schema for container settings.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/find-element'         => array(
						'label'       => __( 'Find Element', 'elphmcp' ),
						'description' => __( 'Finds elements by type, settings, or CSS class within a page.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/update-element'       => array(
						'label'       => __( 'Update Element', 'elphmcp' ),
						'description' => __( 'Updates settings on any element (widget or container) by ID. Also writes v4 atomic styles / editor_settings when included.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/batch-update'         => array(
						'label'       => __( 'Batch Update', 'elphmcp' ),
						'description' => __( 'Applies multiple element updates in a single call.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/set-element-label'    => array(
						'label'       => __( 'Set Element Label', 'elphmcp' ),
						'description' => __( 'Sets an element\'s Navigator label (editor_settings.title).', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/reorder-elements'     => array(
						'label'       => __( 'Reorder Elements', 'elphmcp' ),
						'description' => __( 'Reorders child elements within a container.', 'elphmcp' ),
						'badges'      => array(),
					),
				),
			),
			'widgets'          => array(
				'platform' => 'elementor',
				'label' => __( 'Widgets', 'elphmcp' ),
				'tools' => array(
					'elphmcp/add-free-widget' => array(
						'label'       => __( 'Add Widget', 'elphmcp' ),
						'description' => __( 'Adds any free/core Elementor widget by type (discover with list-widgets / get-widget-schema).', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/add-pro-widget'  => array(
						'label'       => __( 'Add Pro Widget', 'elphmcp' ),
						'description' => __( 'Adds an Elementor Pro / WooCommerce widget by type. Registers only when Elementor Pro is active.', 'elphmcp' ),
						'badges'      => array( 'elementor-pro' ),
					),
					'elphmcp/update-widget'   => array(
						'label'       => __( 'Update Widget', 'elphmcp' ),
						'description' => __( 'Updates settings on an existing widget (partial merge).', 'elphmcp' ),
						'badges'      => array(),
					),
				),
			),
			'template'         => array(
				'platform' => 'elementor',
				'label' => __( 'Templates', 'elphmcp' ),
				'tools' => array(
					'elphmcp/save-as-template' => array(
						'label'       => __( 'Save as Template', 'elphmcp' ),
						'description' => __( 'Saves the current page content as a reusable template.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/apply-template'       => array(
						'label'       => __( 'Apply Template', 'elphmcp' ),
						'description' => __( 'Applies a saved template to a target page.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/create-elementor-theme-template' => array(
						'label'       => __( 'Create Elementor Theme Template', 'elphmcp' ),
						'description' => __( 'Creates a native Elementor Pro theme builder template (header, footer, single, archive, etc). For the builder-agnostic ELPHMCP Themer, use create-theme-template.', 'elphmcp' ),
						'badges'      => array( 'elementor-pro' ),
					),
					'elphmcp/set-elementor-template-conditions' => array(
						'label'       => __( 'Set Elementor Template Conditions', 'elphmcp' ),
						'description' => __( 'Sets display conditions on a native Elementor Pro theme builder template.', 'elphmcp' ),
						'badges'      => array( 'elementor-pro' ),
					),
					'elphmcp/list-dynamic-tags'    => array(
						'label'       => __( 'List Dynamic Tags', 'elphmcp' ),
						'description' => __( 'Lists all available dynamic tags and their categories.', 'elphmcp' ),
						'badges'      => array( 'elementor-pro', 'read-only' ),
					),
					'elphmcp/set-dynamic-tag'      => array(
						'label'       => __( 'Set Dynamic Tag', 'elphmcp' ),
						'description' => __( 'Sets a dynamic tag on a specific element setting.', 'elphmcp' ),
						'badges'      => array( 'elementor-pro' ),
					),
					'elphmcp/create-popup'         => array(
						'label'       => __( 'Create Popup', 'elphmcp' ),
						'description' => __( 'Creates an Elementor popup template.', 'elphmcp' ),
						'badges'      => array( 'elementor-pro' ),
					),
					'elphmcp/set-popup-settings'   => array(
						'label'       => __( 'Set Popup Settings', 'elphmcp' ),
						'description' => __( 'Sets triggers, conditions, and timing on a popup template.', 'elphmcp' ),
						'badges'      => array( 'elementor-pro' ),
					),
				),
			),
			'global'           => array(
				'platform' => 'elementor',
				'label' => __( 'Global Settings', 'elphmcp' ),
				'tools' => array(
					'elphmcp/update-global-colors'     => array(
						'label'       => __( 'Update Global Colors', 'elphmcp' ),
						'description' => __( 'Updates the site-wide Elementor color palette.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/update-global-typography' => array(
						'label'       => __( 'Update Global Typography', 'elphmcp' ),
						'description' => __( 'Updates the site-wide Elementor typography presets.', 'elphmcp' ),
						'badges'      => array(),
					),
				),
			),
			'composite'        => array(
				'platform' => 'elementor',
				'label' => __( 'Composite', 'elphmcp' ),
				'tools' => array(
					'elphmcp/build-page' => array(
						'label'       => __( 'Build Page', 'elphmcp' ),
						'description' => __( 'Creates a complete page from a declarative structure in one call.', 'elphmcp' ),
						'badges'      => array(),
					),
				),
			),
			'stock_images'     => array(
				'platform' => 'wordpress',
				'label' => __( 'Stock & Media Images', 'elphmcp' ),
				'tools' => array(
					'elphmcp/list-media'       => array(
						'label'       => __( 'List Media', 'elphmcp' ),
						'description' => __( 'Lists and searches images already in the WordPress Media Library (the site\'s own uploads).', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/get-media'        => array(
						'label'       => __( 'Get Media', 'elphmcp' ),
						'description' => __( 'Full detail of one attachment (sizes, metadata, alt/caption).', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/update-media'     => array(
						'label'       => __( 'Update Media', 'elphmcp' ),
						'description' => __( 'Edit an attachment\'s alt text, title, caption, description.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/resize-media'     => array(
						'label'       => __( 'Resize Media', 'elphmcp' ),
						'description' => __( 'Resize a Media Library image in place (scale to fit or crop), reversible via backup. Registers only when the Image Optimization module is enabled.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/delete-media'     => array(
						'label'       => __( 'Delete Media', 'elphmcp' ),
						'description' => __( 'Delete an attachment (permanent; requires confirm).', 'elphmcp' ),
						'badges'      => array( 'destructive' ),
					),
					'elphmcp/search-images'    => array(
						'label'       => __( 'Search Images', 'elphmcp' ),
						'description' => __( 'Searches a stock-photo provider (Unsplash, Pexels, or Pixabay) for images. Core WordPress tool, available without Elementor. Needs a free provider API key (Connection tab).', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/sideload-image'   => array(
						'label'       => __( 'Sideload Image', 'elphmcp' ),
						'description' => __( 'Downloads an external image URL into the WordPress Media Library. Core WordPress tool, available without Elementor.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/add-stock-image'  => array(
						'label'       => __( 'Add Stock Image', 'elphmcp' ),
						'description' => __( 'Searches, downloads, and adds a stock image to the page in one call.', 'elphmcp' ),
						'badges'      => array(),
					),
				),
			),
			'svg_icons'        => array(
				'platform' => 'elementor',
				'label' => __( 'SVG Icons', 'elphmcp' ),
				'tools' => array(
					'elphmcp/upload-svg-icon'  => array(
						'label'       => __( 'Upload SVG Icon', 'elphmcp' ),
						'description' => __( 'Uploads an SVG icon (from URL or raw markup) for use with icon/icon-box widgets.', 'elphmcp' ),
						'badges'      => array(),
					),
				),
			),
			'custom_code'      => array(
				'platform' => 'elementor',
				'label' => __( 'Custom Code', 'elphmcp' ),
				'tools' => array(
					'elphmcp/add-custom-css'     => array(
						'label'       => __( 'Add Custom CSS', 'elphmcp' ),
						'description' => __( 'Adds custom CSS to a specific element or the entire page.', 'elphmcp' ),
						'badges'      => array( 'elementor-pro' ),
					),
					'elphmcp/add-custom-js'      => array(
						'label'       => __( 'Add Custom JavaScript', 'elphmcp' ),
						'description' => __( 'Adds a JavaScript snippet to a page via an HTML widget.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/add-code-snippet'   => array(
						'label'       => __( 'Add Code Snippet', 'elphmcp' ),
						'description' => __( 'Creates a site-wide Custom Code snippet for head/body injection.', 'elphmcp' ),
						'badges'      => array( 'elementor-pro' ),
					),
					'elphmcp/list-code-snippets' => array(
						'label'       => __( 'List Code Snippets', 'elphmcp' ),
						'description' => __( 'Lists all existing Custom Code snippets.', 'elphmcp' ),
						'badges'      => array( 'elementor-pro', 'read-only' ),
					),
				),
			),
		);

		// Atomic elements (Elementor 4.0+). The underlying abilities are only
		// registered when Elementor >= 4.0 is active, so we mirror that gate
		// here to avoid showing toggles for tools that don't exist.
		if ( class_exists( 'ELPHMCP_Atomic_Props' ) && ELPHMCP_Atomic_Props::is_atomic_supported() ) {
			$tools['atomic_layout'] = array(
				'platform' => 'elementor',
				'label' => __( 'Atomic Layout (Elementor 4.0+)', 'elphmcp' ),
				'tools' => array(
					'elphmcp/detect-elementor-version' => array(
						'label'       => __( 'Detect Elementor Version', 'elphmcp' ),
						'description' => __( 'Returns the Elementor version and whether atomic elements are supported.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/list-global-classes'      => array(
						'label'       => __( 'List Global Classes', 'elphmcp' ),
						'description' => __( 'Resolves Class Manager "g-" class IDs to their names and CSS properties.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/add-flexbox'              => array(
						'label'       => __( 'Add Flexbox', 'elphmcp' ),
						'description' => __( 'Adds an atomic flexbox container (e-flexbox).', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/add-div-block'            => array(
						'label'       => __( 'Add Div Block', 'elphmcp' ),
						'description' => __( 'Adds an atomic div-block container (e-div-block).', 'elphmcp' ),
						'badges'      => array(),
					),
				),
			);

			$tools['atomic_widgets'] = array(
				'platform' => 'elementor',
				'label' => __( 'Atomic Widgets (Elementor 4.0+)', 'elphmcp' ),
				'tools' => array(
					'elphmcp/add-atomic-widget'    => array(
						'label'       => __( 'Add Atomic Widget', 'elphmcp' ),
						'description' => __( 'Universal: adds any atomic widget by type with raw $$type settings.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/update-atomic-widget' => array(
						'label'       => __( 'Update Atomic Widget', 'elphmcp' ),
						'description' => __( 'Universal: partial-merge update on an existing atomic widget.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/add-atomic-heading'   => array(
						'label'       => __( 'Add Atomic Heading', 'elphmcp' ),
						'description' => __( 'Adds an atomic heading element (e-heading).', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/add-atomic-paragraph' => array(
						'label'       => __( 'Add Atomic Paragraph', 'elphmcp' ),
						'description' => __( 'Adds an atomic paragraph element (e-paragraph).', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/add-atomic-button'    => array(
						'label'       => __( 'Add Atomic Button', 'elphmcp' ),
						'description' => __( 'Adds an atomic button element (e-button).', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/add-atomic-image'     => array(
						'label'       => __( 'Add Atomic Image', 'elphmcp' ),
						'description' => __( 'Adds an atomic image element (e-image).', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/add-atomic-svg'       => array(
						'label'       => __( 'Add Atomic SVG', 'elphmcp' ),
						'description' => __( 'Adds an atomic SVG element (e-svg).', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/add-atomic-youtube'   => array(
						'label'       => __( 'Add Atomic YouTube', 'elphmcp' ),
						'description' => __( 'Adds an atomic YouTube embed (e-youtube).', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/add-atomic-video'     => array(
						'label'       => __( 'Add Atomic Video', 'elphmcp' ),
						'description' => __( 'Adds an atomic self-hosted video (e-self-hosted-video).', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/add-atomic-divider'   => array(
						'label'       => __( 'Add Atomic Divider', 'elphmcp' ),
						'description' => __( 'Adds an atomic divider element (e-divider).', 'elphmcp' ),
						'badges'      => array(),
					),
				),
			);
		}

		// Brand Kits (Pro). Only shown to licensed sites — the underlying
		// abilities register only for Pro, matching this gate. No 'pro' badge so
		// they are NOT auto-disabled by maybe_apply_default_disabled_tools (this
		// is a headline Pro feature, on by default for licensed users).
		if (
			class_exists( 'ELPHMCP_Pro_Brand_Kits' )
			&& ELPHMCP_Pro_Brand_Kits::user_has_access()
		) {
			$tools['brand_kits'] = array(
				'platform' => 'elementor',
				'label' => __( 'Brand Kits', 'elphmcp' ),
				'tools' => array(
					'elphmcp/list-brand-kits'           => array(
						'label'       => __( 'List Brand Kits', 'elphmcp' ),
						'description' => __( 'Lists available premium brand kits from the cached library.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/apply-brand-kit'           => array(
						'label'       => __( 'Apply Brand Kit', 'elphmcp' ),
						'description' => __( 'Applies a brand kit: replaces system colors + typography site-wide.', 'elphmcp' ),
						'badges'      => array( 'destructive' ),
					),
					'elphmcp/replace-system-colors'     => array(
						'label'       => __( 'Replace System Colors', 'elphmcp' ),
						'description' => __( 'Replaces the four Elementor system color slots atomically.', 'elphmcp' ),
						'badges'      => array( 'destructive' ),
					),
					'elphmcp/replace-system-typography' => array(
						'label'       => __( 'Replace System Typography', 'elphmcp' ),
						'description' => __( 'Replaces the four Elementor system typography slots atomically.', 'elphmcp' ),
						'badges'      => array( 'destructive' ),
					),
				),
			);
		}

		// PHP Code Snippets (Sandbox) — free, but capability-gated and powerful,
		// so all six ship disabled-by-default (maybe_apply_default_disabled_tools
		// v4) and the admin re-enables them here. There is no "activate" tool: an
		// AI can only create drafts; a human admin activates them on the Sandbox tab.
		$tools['php_snippets'] = array(
			'platform' => 'wordpress',
			'label' => __( 'PHP Snippets (Sandbox)', 'elphmcp' ),
			'tools' => array(
				'elphmcp/validate-php-snippet' => array(
					'label'       => __( 'Validate PHP Snippet', 'elphmcp' ),
					'description' => __( 'Statically checks snippet code (parse + security scan) without storing or running it.', 'elphmcp' ),
					'badges'      => array( 'read-only' ),
				),
				'elphmcp/create-php-snippet'   => array(
					'label'       => __( 'Create PHP Snippet', 'elphmcp' ),
					'description' => __( 'Creates an INACTIVE draft snippet (validated; an admin must activate it before it runs).', 'elphmcp' ),
					'badges'      => array(),
				),
				'elphmcp/update-php-snippet'   => array(
					'label'       => __( 'Update PHP Snippet', 'elphmcp' ),
					'description' => __( 'Updates a snippet\'s code/settings and re-validates.', 'elphmcp' ),
					'badges'      => array(),
				),
				'elphmcp/get-php-snippet'      => array(
					'label'       => __( 'Get PHP Snippet', 'elphmcp' ),
					'description' => __( 'Returns a snippet\'s code, status, shortcode, and validation report.', 'elphmcp' ),
					'badges'      => array( 'read-only' ),
				),
				'elphmcp/list-php-snippets'    => array(
					'label'       => __( 'List PHP Snippets', 'elphmcp' ),
					'description' => __( 'Lists PHP snippets with their status and run context.', 'elphmcp' ),
					'badges'      => array( 'read-only' ),
				),
				'elphmcp/delete-php-snippet'   => array(
					'label'       => __( 'Delete PHP Snippet', 'elphmcp' ),
					'description' => __( 'Permanently deletes a snippet and its sandbox file.', 'elphmcp' ),
					'badges'      => array( 'destructive' ),
				),
			),
		);

		// Sandbox Cloud (export/import) — free, always-on. Lets a sandbox artifact
		// (custom widget/block/snippet) be exported as a portable bundle and
		// imported on another site, so authored sandbox code isn't stuck to one
		// install. Both read/write in nature but low-risk (data movement, not
		// arbitrary execution) — enabled-by-default, unlike the sandboxes themselves.
		$tools['sandbox_cloud'] = array(
			'platform' => 'wordpress',
			'label' => __( 'Sandbox Cloud (Export / Import)', 'elphmcp' ),
			'tools' => array(
				'elphmcp/export-sandbox-artifact' => array(
					'label'       => __( 'Export Sandbox Artifact', 'elphmcp' ),
					'description' => __( 'Exports a custom widget/block/snippet as a portable bundle.', 'elphmcp' ),
					'badges'      => array( 'read-only' ),
				),
				'elphmcp/import-sandbox-artifact' => array(
					'label'       => __( 'Import Sandbox Artifact', 'elphmcp' ),
					'description' => __( 'Imports a sandbox artifact bundle produced by export-sandbox-artifact.', 'elphmcp' ),
					'badges'      => array(),
				),
			),
		);

		// Project Memory (Pro) — recall/remember/save-session-summary. Disabled by
		// default; the approved-guidance injection works with these off.
		$tools['memory'] = array(
			'platform' => 'wordpress',
			'pro'      => true,
			'label'    => __( 'Project Memory (Pro)', 'elphmcp' ),
			'tools'    => array(
				'elphmcp/recall' => array(
					'label'       => __( 'Recall Project Memory', 'elphmcp' ),
					'description' => __( 'Read approved guidance + recent session summaries so the agent does not re-guess site context.', 'elphmcp' ),
					'badges'      => array( 'pro', 'read-only' ),
				),
				'elphmcp/remember' => array(
					'label'       => __( 'Remember Guidance', 'elphmcp' ),
					'description' => __( 'Propose one guardrail/fact/convention/instruction. Stored pending until a human approves it.', 'elphmcp' ),
					'badges'      => array( 'pro' ),
				),
				'elphmcp/save-session-summary' => array(
					'label'       => __( 'Save Session Summary', 'elphmcp' ),
					'description' => __( 'Record a session summary; the plugin attaches a factual digest of the actual changes.', 'elphmcp' ),
					'badges'      => array( 'pro' ),
				),
			),
		);

		// Themer PHP Templates — free, capability-gated + master-switch-gated;
		// disabled by default. AI authors DRAFTS; a human attaches one in a
		// template metabox (the execution gate). Registered only when the Themer
		// module is active, alongside where the feature actually lives.
		if ( class_exists( 'ELPHMCP_Themer_Module' ) && ELPHMCP_Themer_Module::is_enabled() ) {
			$tools['themer_php'] = array(
				'platform' => 'wordpress',
				'label'    => __( 'Themer PHP Templates', 'elphmcp' ),
				'tools'    => array(
					'elphmcp/create-theme-php-template' => array(
						'label'       => __( 'Create Theme PHP Template', 'elphmcp' ),
						'description' => __( 'Create a validated DRAFT PHP region template (never runs until a human attaches it).', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/list-theme-php-templates'  => array(
						'label'       => __( 'List Theme PHP Templates', 'elphmcp' ),
						'description' => __( 'List draft PHP templates.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/get-theme-php-template'    => array(
						'label'       => __( 'Get Theme PHP Template', 'elphmcp' ),
						'description' => __( 'Return one PHP template with its validation report.', 'elphmcp' ),
						'badges'      => array( 'read-only' ),
					),
					'elphmcp/update-theme-php-template' => array(
						'label'       => __( 'Update Theme PHP Template', 'elphmcp' ),
						'description' => __( 'Update a PHP template and re-validate.', 'elphmcp' ),
						'badges'      => array(),
					),
					'elphmcp/delete-theme-php-template' => array(
						'label'       => __( 'Delete Theme PHP Template', 'elphmcp' ),
						'description' => __( 'Delete a PHP template and its sandbox file.', 'elphmcp' ),
						'badges'      => array( 'destructive' ),
					),
				),
			);
		}

		// SEO & Accessibility toolkit (Pro) + Widget Builder (Pro). ALWAYS added
		// to the catalog so free users see the (locked) Pro surface; get_all_tools()
		// flags each 'pro' category "Requires ELPHMCP Pro" and disables its toggles on
		// free builds, and the abilities themselves stay license-gated. Bare block
		// keeps the two category assignments grouped.
		{
			$tools['seo'] = array(
				'platform' => 'wordpress',
				'pro'      => true,
				'label' => __( 'SEO', 'elphmcp' ),
				'tools' => array(
					'elphmcp/audit-page-seo'                => array(
						'label'       => __( 'Audit Page SEO', 'elphmcp' ),
						'description' => __( 'Scored on-page SEO report (H1, title/meta, canonical, alts, links, word count).', 'elphmcp' ),
						'badges'      => array( 'pro', 'read-only' ),
					),
					'elphmcp/extract-keywords-from-content' => array(
						'label'       => __( 'Extract Keywords', 'elphmcp' ),
						'description' => __( 'Frequency keyword + phrase extraction from page content.', 'elphmcp' ),
						'badges'      => array( 'pro', 'read-only' ),
					),
					'elphmcp/generate-meta-tags'            => array(
						'label'       => __( 'Generate Meta Tags', 'elphmcp' ),
						'description' => __( 'Proposes (apply:true writes to Yoast/Rank Math) an SEO title and meta description. Dry-run by default.', 'elphmcp' ),
						'badges'      => array( 'pro' ),
					),
					'elphmcp/generate-schema-markup'        => array(
						'label'       => __( 'Generate Schema Markup', 'elphmcp' ),
						'description' => __( 'Generates (apply:true injects) JSON-LD structured data (Article, LocalBusiness, FAQPage, etc.). Dry-run by default.', 'elphmcp' ),
						'badges'      => array( 'pro' ),
					),
					'elphmcp/set-social-image'              => array(
						'label'       => __( 'Set Social Image', 'elphmcp' ),
						'description' => __( 'Sets the Open Graph + Twitter share image (Yoast / Rank Math) so link previews use the image you choose, not the first content image.', 'elphmcp' ),
						'badges'      => array( 'pro' ),
					),
				),
			);

			$tools['a11y'] = array(
				'platform' => 'elementor',
				'label' => __( 'Accessibility', 'elphmcp' ),
				'tools' => array(
					'elphmcp/audit-page-a11y'           => array(
						'label'       => __( 'Audit Page Accessibility', 'elphmcp' ),
						'description' => __( 'WCAG-oriented report: contrast, alts, heading order, link text, form labels.', 'elphmcp' ),
						'badges'      => array( 'pro', 'read-only' ),
					),
					'elphmcp/fix-color-contrast'        => array(
						'label'       => __( 'Fix Color Contrast', 'elphmcp' ),
						'description' => __( 'Proposes (apply:true to write) adjusted text colors so failing pairs meet WCAG AA. Dry-run by default.', 'elphmcp' ),
						'badges'      => array( 'pro', 'destructive' ),
					),
					'elphmcp/add-alt-text-from-context' => array(
						'label'       => __( 'Add Alt Text from Context', 'elphmcp' ),
						'description' => __( 'Proposes (apply:true to write) alt text for images lacking it, from filename/heading/title. Dry-run by default.', 'elphmcp' ),
						'badges'      => array( 'pro', 'destructive' ),
					),
				),
			);

			$tools['widget_builder'] = array(
				'platform' => 'elementor',
				'pro'      => true,
				'label' => __( 'Widget Builder (Pro)', 'elphmcp' ),
				'tools' => array(
					'elphmcp/list-control-types'   => array(
						'label'       => __( 'List Control Types', 'elphmcp' ),
						'description' => __( 'Returns the control types and template syntax for building widget specs.', 'elphmcp' ),
						'badges'      => array( 'pro', 'read-only' ),
					),
					'elphmcp/validate-widget-spec' => array(
						'label'       => __( 'Validate Widget Spec', 'elphmcp' ),
						'description' => __( 'Validates a widget spec and dry-runs the generator without saving.', 'elphmcp' ),
						'badges'      => array( 'pro', 'read-only' ),
					),
					'elphmcp/create-custom-widget' => array(
						'label'       => __( 'Create Custom Widget', 'elphmcp' ),
						'description' => __( 'Generates a custom Elementor widget from a spec into an isolated sandbox and activates it.', 'elphmcp' ),
						'badges'      => array( 'pro' ),
					),
					'elphmcp/update-custom-widget' => array(
						'label'       => __( 'Update Custom Widget', 'elphmcp' ),
						'description' => __( 'Replaces a custom widget\'s spec and regenerates its code.', 'elphmcp' ),
						'badges'      => array( 'pro' ),
					),
					'elphmcp/get-custom-widget'    => array(
						'label'       => __( 'Get Custom Widget', 'elphmcp' ),
						'description' => __( 'Returns a custom widget\'s spec, generated PHP, status, and last error.', 'elphmcp' ),
						'badges'      => array( 'pro', 'read-only' ),
					),
					'elphmcp/list-custom-widgets'  => array(
						'label'       => __( 'List Custom Widgets', 'elphmcp' ),
						'description' => __( 'Lists all generated custom widgets with their status.', 'elphmcp' ),
						'badges'      => array( 'pro', 'read-only' ),
					),
					'elphmcp/set-widget-status'    => array(
						'label'       => __( 'Set Widget Status', 'elphmcp' ),
						'description' => __( 'Activates or deactivates a custom widget.', 'elphmcp' ),
						'badges'      => array( 'pro' ),
					),
					'elphmcp/delete-custom-widget' => array(
						'label'       => __( 'Delete Custom Widget', 'elphmcp' ),
						'description' => __( 'Permanently deletes a custom widget and its sandbox file.', 'elphmcp' ),
						'badges'      => array( 'pro', 'destructive' ),
					),
				),
			);

			$tools['block_builder'] = array(
				'platform' => 'gutenberg',
				'pro'      => true,
				'label' => __( 'Block Builder (Pro)', 'elphmcp' ),
				'tools' => array(
					'elphmcp/list-block-control-types' => array(
						'label'       => __( 'List Block Control Types', 'elphmcp' ),
						'description' => __( 'Returns the attribute types and template syntax for building block specs.', 'elphmcp' ),
						'badges'      => array( 'pro', 'read-only' ),
					),
					'elphmcp/validate-block-spec'      => array(
						'label'       => __( 'Validate Block Spec', 'elphmcp' ),
						'description' => __( 'Validates a block spec and dry-runs the generator without saving.', 'elphmcp' ),
						'badges'      => array( 'pro', 'read-only' ),
					),
					'elphmcp/create-custom-block'      => array(
						'label'       => __( 'Create Custom Block', 'elphmcp' ),
						'description' => __( 'Generates a custom Gutenberg block from a spec into an isolated sandbox and activates it.', 'elphmcp' ),
						'badges'      => array( 'pro' ),
					),
					'elphmcp/update-custom-block'      => array(
						'label'       => __( 'Update Custom Block', 'elphmcp' ),
						'description' => __( 'Replaces a custom block\'s spec and regenerates its code.', 'elphmcp' ),
						'badges'      => array( 'pro' ),
					),
					'elphmcp/get-custom-block'          => array(
						'label'       => __( 'Get Custom Block', 'elphmcp' ),
						'description' => __( 'Returns a custom block\'s spec, generated code, status, and last error.', 'elphmcp' ),
						'badges'      => array( 'pro', 'read-only' ),
					),
					'elphmcp/list-custom-blocks'        => array(
						'label'       => __( 'List Custom Blocks', 'elphmcp' ),
						'description' => __( 'Lists all generated custom blocks with their status.', 'elphmcp' ),
						'badges'      => array( 'pro', 'read-only' ),
					),
					'elphmcp/set-block-status'          => array(
						'label'       => __( 'Set Block Status', 'elphmcp' ),
						'description' => __( 'Activates or deactivates a custom block.', 'elphmcp' ),
						'badges'      => array( 'pro' ),
					),
					'elphmcp/delete-custom-block'       => array(
						'label'       => __( 'Delete Custom Block', 'elphmcp' ),
						'description' => __( 'Permanently deletes a custom block and its sandbox file.', 'elphmcp' ),
						'badges'      => array( 'pro', 'destructive' ),
					),
				),
			);
		}

		return $tools;
	}

	/**
	 * Get a flat list of all tool slugs.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] All tool slugs.
	 */
	public function get_all_tool_slugs(): array {
		$slugs = array();
		foreach ( $this->get_all_tools() as $category ) {
			foreach ( $category['tools'] as $slug => $tool ) {
				$slugs[] = $slug;
			}
		}
		return $slugs;
	}

	/**
	 * Returns only the slugs of tools whose platform group is currently active.
	 *
	 * When Elementor is inactive, Elementor-platform tools are excluded because
	 * they are never registered and must not inflate "X of Y enabled" stats.
	 * Use get_all_tool_slugs() (unfiltered) anywhere the full canonical list is
	 * needed for data-management purposes (e.g. sanitize_disabled_tools).
	 *
	 * @since 3.0.0
	 *
	 * @return string[]
	 */
	public function get_available_tool_slugs(): array {
		$categories = $this->get_all_tools();
		if ( ! ELPHMCP_Bootstrap::elementor_active() ) {
			$categories = self::filter_out_elementor( $categories );
		}
		$slugs = array();
		foreach ( $categories as $category ) {
			foreach ( $category['tools'] as $slug => $tool ) {
				$slugs[] = $slug;
			}
		}
		return $slugs;
	}

	/**
	 * Count enabled tools.
	 *
	 * @since 1.0.0
	 *
	 * @return int Number of enabled tools.
	 */
	public function get_enabled_tool_count(): int {
		$all = $this->get_available_tool_slugs();

		$disabled = get_option( self::OPTION_DISABLED_TOOLS, array() );
		if ( ! is_array( $disabled ) ) {
			$disabled = array();
		}

		return count( array_diff( $all, $disabled ) );
	}

	/**
	 * Count total tools.
	 *
	 * @since 1.0.0
	 *
	 * @return int Total number of tools.
	 */
	public function get_total_tool_count(): int {
		return count( $this->get_available_tool_slugs() );
	}
}
