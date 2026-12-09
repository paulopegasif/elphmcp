<?php
/**
 * Brand Kits admin-ajax handlers: Apply and Restore.
 *
 * The Brand Kits tab posts two actions. This class answers them by routing
 * through the existing services: kits come from ELPHMCP_Free_Brand_Kits,
 * backups from ELPHMCP_Kit_Backup_Store, and every Elementor write goes
 * through ELPHMCP_System_Kit_Writer (Kit settings API + CSS cache clear).
 *
 * The request handling lives in handle_apply() / handle_restore(), which
 * return a result array instead of exiting, so it is unit-testable; the
 * ajax_* wrappers only turn that into a JSON response.
 *
 * @package ELPHMCP
 * @since   0.1.6
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin-ajax endpoints behind the Brand Kits tab.
 *
 * @since 0.1.6
 */
class ELPHMCP_Brand_Kits_Ajax {

	/** Apply action + nonce name. */
	const ACTION_APPLY = 'elphmcp_apply_brand_kit';

	/** Restore action + nonce name. */
	const ACTION_RESTORE = 'elphmcp_restore_brand_kit';

	/**
	 * Register the admin-ajax hooks.
	 */
	public static function register(): void {
		add_action( 'wp_ajax_' . self::ACTION_APPLY, array( self::class, 'ajax_apply' ) );
		add_action( 'wp_ajax_' . self::ACTION_RESTORE, array( self::class, 'ajax_restore' ) );
	}

	/**
	 * Admin-ajax: apply a bundled brand kit.
	 */
	public static function ajax_apply(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in handle_apply().
		self::send( self::handle_apply( wp_unslash( $_POST ) ) );
	}

	/**
	 * Admin-ajax: restore a brand-kit backup.
	 */
	public static function ajax_restore(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in handle_restore().
		self::send( self::handle_restore( wp_unslash( $_POST ) ) );
	}

	/**
	 * Apply request: optionally back up the current kit globals, then apply
	 * the bundled kit identified by `kit_slug` (+ optional `category_slug`).
	 *
	 * @param array $request Request fields (nonce, kit_slug, category_slug, backup).
	 * @return array{success: bool, data: array, status: int}
	 */
	public static function handle_apply( array $request ): array {
		$guard = self::guard( $request, self::ACTION_APPLY );
		if ( null !== $guard ) {
			return $guard;
		}

		$kit_slug = sanitize_key( (string) ( $request['kit_slug'] ?? '' ) );
		$cat_slug = sanitize_key( (string) ( $request['category_slug'] ?? '' ) );
		if ( '' === $kit_slug ) {
			return self::error( __( 'No brand kit was selected.', 'elphmcp' ), 400 );
		}

		$kit = ELPHMCP_Free_Brand_Kits::find_kit( $kit_slug, $cat_slug );
		if ( null === $kit ) {
			return self::error( __( 'That brand kit was not found.', 'elphmcp' ), 404 );
		}

		$no_elementor = self::require_elementor();
		if ( null !== $no_elementor ) {
			return $no_elementor;
		}

		$backup_id = 0;
		if ( ! empty( $request['backup'] ) && '0' !== (string) $request['backup'] ) {
			$title     = isset( $kit['title'] ) ? (string) $kit['title'] : $kit_slug;
			$backup_id = ELPHMCP_Kit_Backup_Store::create( $title );
			if ( is_wp_error( $backup_id ) ) {
				return self::error(
					/* translators: %s: error message */
					sprintf( __( 'Could not back up the current global settings, nothing was changed: %s', 'elphmcp' ), $backup_id->get_error_message() ),
					500
				);
			}
		}

		$result = ELPHMCP_System_Kit_Writer::apply_kit( $kit );
		if ( is_wp_error( $result ) ) {
			return self::error( $result->get_error_message(), 500 );
		}

		return array(
			'success' => true,
			'status'  => 200,
			'data'    => array(
				'kit_slug'  => $kit_slug,
				'kit_title' => isset( $kit['title'] ) ? (string) $kit['title'] : '',
				'backup_id' => (int) $backup_id,
				'applied'   => $result,
				'view_url'  => home_url( '/' ),
			),
		);
	}

	/**
	 * Restore request: write the chosen backup back onto the active kit.
	 * Backups are kept afterwards so the same restore point stays available.
	 *
	 * @param array $request Request fields (nonce, backup_id, full_clobber).
	 * @return array{success: bool, data: array, status: int}
	 */
	public static function handle_restore( array $request ): array {
		$guard = self::guard( $request, self::ACTION_RESTORE );
		if ( null !== $guard ) {
			return $guard;
		}

		$backup_id = absint( $request['backup_id'] ?? 0 );
		if ( $backup_id <= 0 ) {
			return self::error( __( 'No backup was selected.', 'elphmcp' ), 400 );
		}

		$snapshot = ELPHMCP_Kit_Backup_Store::get_snapshot( $backup_id );
		if ( is_wp_error( $snapshot ) ) {
			$status = 'not_found' === $snapshot->get_error_code() ? 404 : 422;
			return self::error( $snapshot->get_error_message(), $status );
		}

		$no_elementor = self::require_elementor();
		if ( null !== $no_elementor ) {
			return $no_elementor;
		}

		$full_clobber = ! empty( $request['full_clobber'] ) && '0' !== (string) $request['full_clobber'];

		$result = ELPHMCP_Kit_Backup_Store::restore( $backup_id, $full_clobber );
		if ( is_wp_error( $result ) ) {
			$status = 'not_found' === $result->get_error_code() ? 404 : 500;
			return self::error( $result->get_error_message(), $status );
		}

		return array(
			'success' => true,
			'status'  => 200,
			'data'    => array(
				'message'   => __( 'Global colors and typography restored from the backup.', 'elphmcp' ),
				'backup_id' => $backup_id,
				'restored'  => $result['restored'] ?? array(),
				'view_url'  => home_url( '/' ),
			),
		);
	}

	/**
	 * Shared checks: capability and nonce.
	 *
	 * @param array  $request Request fields.
	 * @param string $action  Nonce action.
	 * @return array|null Error result, or null when the request may proceed.
	 */
	private static function guard( array $request, string $action ): ?array {
		if ( ! current_user_can( 'manage_options' ) ) {
			return self::error( __( 'You do not have permission to do this.', 'elphmcp' ), 403 );
		}

		$nonce = isset( $request['nonce'] ) ? sanitize_text_field( (string) $request['nonce'] ) : '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, $action ) ) {
			return self::error( __( 'Security check failed. Reload the page and try again.', 'elphmcp' ), 403 );
		}

		return null;
	}

	/**
	 * Error result when Elementor is not loaded, else null.
	 *
	 * @return array|null
	 */
	private static function require_elementor(): ?array {
		if ( self::elementor_ready() ) {
			return null;
		}
		return self::error( __( 'Brand kits need Elementor. Install and activate Elementor, then try again.', 'elphmcp' ), 400 );
	}

	/**
	 * Whether Elementor is loaded with a kits manager the writer can use.
	 *
	 * @return bool
	 */
	private static function elementor_ready(): bool {
		return class_exists( '\Elementor\Plugin' )
			&& isset( \Elementor\Plugin::$instance )
			&& isset( \Elementor\Plugin::$instance->kits_manager );
	}

	/**
	 * Build an error result.
	 *
	 * @param string $message Human-readable message.
	 * @param int    $status  HTTP status.
	 * @return array{success: bool, data: array, status: int}
	 */
	private static function error( string $message, int $status ): array {
		return array(
			'success' => false,
			'status'  => $status,
			'data'    => array( 'message' => $message ),
		);
	}

	/**
	 * Emit a handler result as the JSON envelope admin.js expects.
	 *
	 * @param array $result Result from handle_apply() / handle_restore().
	 */
	private static function send( array $result ): void {
		if ( $result['success'] ) {
			wp_send_json_success( $result['data'], $result['status'] );
		}
		wp_send_json_error( $result['data'], $result['status'] );
	}
}
