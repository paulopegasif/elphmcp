<?php
/**
 * Agent Project Memory Summarizer.
 *
 * Manages the session summary rollup lists and enforces the session-summary history cap.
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
class ELPHMCP_Memory_Summarizer {

	/** Default capacity for stored session summaries. */
	public const DEFAULT_CAP = 20;

	/**
	 * Saves a session rollup and trims older logs to fit the capacity cap.
	 *
	 * @param array $args Summary parameters (title, body).
	 * @return int|WP_Error Saved post ID or WP_Error.
	 */
	public static function save_session( array $args ) {
		$store = ELPHMCP_Memory_Store::instance();

		// Add new session summary entry.
		$post_id = $store->add_guidance(
			array(
				'title'  => $args['title'] ?? __( 'Session Summary', 'elphmcp' ),
				'body'   => $args['body'] ?? '',
				'type'   => 'session',
				'source' => 'agent',
				'status' => 'publish',
			)
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		// Enforce capacity cap.
		self::enforce_capacity();

		return $post_id;
	}

	/**
	 * Trims session summary logs to the configured limit.
	 */
	public static function enforce_capacity(): void {
		$cap   = (int) get_option( 'elphmcp_memory_sessions', self::DEFAULT_CAP );
		$store = ELPHMCP_Memory_Store::instance();

		$sessions = $store->get_guidance(
			array(
				'post_status' => 'any',
				'meta_query'  => array(
					array(
						'key'   => '_elphmcp_memory_type',
						'value' => 'session',
					),
				),
				'orderby'     => 'date',
				'order'       => 'DESC', // Newest first.
			)
		);

		if ( count( $sessions ) > $cap ) {
			$to_delete = array_slice( $sessions, $cap );
			foreach ( $to_delete as $p ) {
				wp_delete_post( $p->ID, true );
			}
		}
	}
}
