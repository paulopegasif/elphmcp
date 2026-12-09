<?php
/**
 * Turnkey ELPHMCP settings sync.
 *
 * Collect a curated allowlist of ELPHMCP's own settings, push them to ELPHMCP Cloud,
 * and pull + apply them on another connected site. Gated on the
 * Cloud account's `syncSettings` entitlement. Never touches secrets or site-specific keys.
 *
 * @package ELPHMCP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELPHMCP_Settings_Sync {

	/**
	 * Curated, filterable allowlist of syncable settings. NEVER secrets, tokens,
	 * the cloud connection, the per-site UUID, audit logs, or notice state.
	 *
	 * @return string[]
	 */
	public static function sync_keys() {
		$keys = array(
			'elphmcp_disabled_tools',            // per-tool toggle grid
			'elementor_mcp_disabled_tools',         // legacy grid key
			'elphmcp_active_modules',            // module on/off
			'elphmcp_dispatcher_mode',           // compact tool mode
			'elphmcp_strict_schemas',            // behavior pref
			'elphmcp_content_mirror_enabled',    // content mirror opt-in
			'elphmcp_context_settings',          // discovery context prefs
			'elphmcp_module_themer_force_render', // themer render pref
			'elphmcp_memory_require_approval',   // memory prefs
			'elphmcp_memory_auto_summarize',
		);
		return array_values( array_unique( (array) apply_filters( 'elphmcp_settings_sync_keys', $keys ) ) );
	}

	/**
	 * { key => value } for allowlisted keys that are actually set.
	 *
	 * @return array
	 */
	public static function collect() {
		$out      = array();
		$sentinel = '__elphmcp_absent__';
		foreach ( self::sync_keys() as $key ) {
			$val = get_option( $key, $sentinel );
			if ( $sentinel !== $val ) {
				$out[ $key ] = $val;
			}
		}
		return $out;
	}

	/**
	 * Write only allowlisted keys from $data (defends against a tampered blob).
	 *
	 * @param array $data Incoming { key => value }.
	 * @return int Count of keys applied.
	 */
	public static function apply( array $data ) {
		$allow = array_flip( self::sync_keys() );
		$n     = 0;
		foreach ( $data as $key => $val ) {
			if ( isset( $allow[ $key ] ) ) {
				update_option( $key, $val );
				$n++;
			}
		}
		return $n;
	}

	/**
	 * Cloud gate: the connected account's `syncSettings` entitlement.
	 *
	 * @return bool
	 */
	public static function entitled() {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}
		if ( ! class_exists( 'ELPHMCP_Cloud_Sync' ) ) {
			return $cache = false;
		}
		$status = ELPHMCP_Cloud_Sync::status();
		$cache  = is_array( $status ) && ! empty( $status['limits']['syncSettings'] );
		return $cache;
	}

	/**
	 * Collect + push the settings blob to the cloud.
	 *
	 * @return array|\WP_Error
	 */
	public static function push() {
		$gate = self::gate();
		if ( is_wp_error( $gate ) ) {
			return $gate;
		}
		return ELPHMCP_Cloud_Sync::push_config( 'settings', self::collect() );
	}

	/**
	 * Pull the settings blob from the cloud and apply it.
	 *
	 * @return array|\WP_Error
	 */
	public static function pull_and_apply() {
		$gate = self::gate();
		if ( is_wp_error( $gate ) ) {
			return $gate;
		}
		$res = ELPHMCP_Cloud_Sync::pull_config( 'settings' );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$data    = isset( $res['data'] ) ? json_decode( (string) $res['data'], true ) : array();
		$applied = is_array( $data ) ? self::apply( $data ) : 0;
		return array( 'applied' => $applied );
	}

	/**
	 * Connection + entitlement precondition shared by push/pull.
	 *
	 * @return true|\WP_Error
	 */
	private static function gate() {
		if ( ! class_exists( 'ELPHMCP_Cloud' ) || ! ELPHMCP_Cloud::is_connected() ) {
			return new \WP_Error( 'not_connected', __( 'Connect to ELPHMCP Cloud first.', 'elphmcp' ) );
		}
		if ( ! self::entitled() ) {
			return new \WP_Error( 'not_entitled', __( 'Settings sync is not enabled for this Cloud account.', 'elphmcp' ) );
		}
		return true;
	}
}
