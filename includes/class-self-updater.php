<?php
/**
 * Self-updater: installs a newer stable release on its own.
 *
 * WordPress's background auto-updater is not something a plugin can count on:
 * hosts such as Hostinger ship a must-use plugin that sets
 * `automatic_updater_disabled` and `auto_update_plugin` to false site-wide and
 * hide the "Enable auto-updates" column, because they run updates themselves —
 * for wordpress.org plugins. A plugin served from GitHub releases would then
 * never update unattended.
 *
 * So ELPHMCP updates itself: a twice-daily cron event asks the GitHub updater
 * for the latest stable release and, when it is newer, runs core's
 * Plugin_Upgrader on this plugin only. Running under cron is what core's own
 * auto-updater does, and it is what makes Plugin_Upgrader keep the plugin
 * active (it only deactivates outside cron) and wrap the swap in maintenance
 * mode. On by default; switch it off on the Dashboard tab or with
 * `define( 'ELPHMCP_DISABLE_SELF_UPDATE', true );`.
 *
 * @package ELPHMCP
 * @since   0.1.3
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELPHMCP_Self_Updater {

	/** Option holding '1' / '0'. Absent means enabled. */
	const OPTION = 'elphmcp_self_update';

	/** Option holding the last run: time, from, to, ok, message. */
	const OPTION_LAST = 'elphmcp_self_update_last';

	/** Cron hook. */
	const HOOK = 'elphmcp_self_update';

	/** admin-post action for the Dashboard toggle. */
	const ACTION_TOGGLE = 'elphmcp_toggle_self_update';

	/**
	 * Source of the latest release.
	 *
	 * @var ELPHMCP_GitHub_Updater
	 */
	private $github;

	/**
	 * @param ELPHMCP_GitHub_Updater $github Release source.
	 */
	public function __construct( ELPHMCP_GitHub_Updater $github ) {
		$this->github = $github;
	}

	/**
	 * Wire the cron event and the Dashboard toggle.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( self::HOOK, array( $this, 'run' ) );
		add_action( 'init', array( $this, 'sync_schedule' ) );
		add_action( 'admin_post_' . self::ACTION_TOGGLE, array( $this, 'handle_toggle' ) );
	}

	/**
	 * Whether self-updating is switched on.
	 *
	 * @return bool
	 */
	public static function is_enabled(): bool {
		if ( defined( 'ELPHMCP_DISABLE_SELF_UPDATE' ) && ELPHMCP_DISABLE_SELF_UPDATE ) {
			return false;
		}
		return '0' !== (string) get_option( self::OPTION, '1' );
	}

	/**
	 * Whether the constant forces it off (the toggle cannot change that).
	 *
	 * @return bool
	 */
	public static function is_locked_off(): bool {
		return defined( 'ELPHMCP_DISABLE_SELF_UPDATE' ) && ELPHMCP_DISABLE_SELF_UPDATE;
	}

	/**
	 * The last run, if any.
	 *
	 * @return array{time:int,from:string,to:string,ok:bool,message:string}|null
	 */
	public static function last_run(): ?array {
		$last = get_option( self::OPTION_LAST, null );
		return is_array( $last ) ? $last : null;
	}

	/**
	 * Keep the cron event in step with the setting.
	 *
	 * @return void
	 */
	public function sync_schedule(): void {
		$next = wp_next_scheduled( self::HOOK );
		if ( self::is_enabled() && ! $next ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', self::HOOK );
		} elseif ( ! self::is_enabled() && $next ) {
			wp_clear_scheduled_hook( self::HOOK );
		}
	}

	/**
	 * Decide whether an update should be installed now.
	 *
	 * @param array|null $release   Latest stable release, or null.
	 * @param string     $installed Installed version.
	 * @param bool       $core_will WordPress's own auto-updater will handle it.
	 * @return bool
	 */
	public static function should_update( ?array $release, string $installed, bool $core_will ): bool {
		if ( null === $release || empty( $release['package'] ) || empty( $release['version'] ) ) {
			return false;
		}
		if ( $core_will ) {
			return false; // Avoid two updaters racing on the same folder.
		}
		return version_compare( (string) $release['version'], $installed, '>' );
	}

	/**
	 * Whether WordPress's own background updater is going to update this plugin.
	 *
	 * @return bool
	 */
	private static function core_will_update(): bool {
		if ( apply_filters( 'automatic_updater_disabled', defined( 'AUTOMATIC_UPDATER_DISABLED' ) && AUTOMATIC_UPDATER_DISABLED ) ) {
			return false;
		}
		$enabled = (array) get_site_option( 'auto_update_plugins', array() );
		return in_array( ELPHMCP_BASENAME, $enabled, true );
	}

	/**
	 * Cron callback: install the latest stable release when it is newer.
	 *
	 * @return void
	 */
	public function run(): void {
		if ( ! self::is_enabled() ) {
			return;
		}

		$release = $this->github->get_latest_release();
		if ( ! self::should_update( $release, ELPHMCP_VERSION, self::core_will_update() ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

		// Only with direct filesystem access: a cron run cannot ask for FTP
		// credentials.
		if ( 'direct' !== get_filesystem_method() || ! WP_Filesystem() ) {
			$this->remember( $release['version'], false, 'Filesystem is not writable directly; update from the Plugins screen.' );
			return;
		}

		// Plugin_Upgrader reads the package from the update_plugins transient.
		$updates = get_site_transient( 'update_plugins' );
		if ( ! is_object( $updates ) ) {
			$updates = new stdClass();
		}
		if ( ! isset( $updates->response ) || ! is_array( $updates->response ) ) {
			$updates->response = array();
		}
		$updates->response[ ELPHMCP_BASENAME ] = $this->github->build_item( $release );
		set_site_transient( 'update_plugins', $updates );

		$upgrader = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
		$result   = $upgrader->upgrade( ELPHMCP_BASENAME );

		if ( true === $result ) {
			$this->remember( $release['version'], true, '' );
			return;
		}

		$message = is_wp_error( $result ) ? $result->get_error_message() : 'The upgrader did not complete.';
		if ( is_wp_error( $upgrader->skin->result ) ) {
			$message = $upgrader->skin->result->get_error_message();
		}
		$this->remember( $release['version'], false, $message );
	}

	/**
	 * Record the outcome for the Dashboard.
	 *
	 * @param string $to      Target version.
	 * @param bool   $ok      Whether it installed.
	 * @param string $message Error, when it did not.
	 * @return void
	 */
	private function remember( string $to, bool $ok, string $message ): void {
		update_option(
			self::OPTION_LAST,
			array(
				'time'    => time(),
				'from'    => ELPHMCP_VERSION,
				'to'      => $to,
				'ok'      => $ok,
				'message' => $message,
			),
			false
		);
	}

	/**
	 * Dashboard toggle.
	 *
	 * @return void
	 */
	public function handle_toggle(): void {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'elphmcp' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ACTION_TOGGLE );

		$enable = isset( $_POST['enable'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['enable'] ) );
		update_option( self::OPTION, $enable ? '1' : '0' );
		$this->sync_schedule();

		wp_safe_redirect( admin_url( 'admin.php?page=elphmcp' ) );
		exit;
	}
}
