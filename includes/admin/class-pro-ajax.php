<?php
/**
 * Pro-tier AJAX handler.
 *
 * Handles object search (posts, terms, users/authors) for the display conditions builder.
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
class ELPHMCP_Pro_Ajax {

	/**
	 * Register AJAX hooks.
	 */
	public static function register(): void {
		add_action( 'wp_ajax_elphmcp_themer_object_search', array( self::class, 'ajax_object_search' ) );
	}

	/**
	 * Performs search queries for posts, taxonomies, and users.
	 */
	public static function ajax_object_search(): void {
		check_ajax_referer( 'elphmcp_themer_object_search', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden', 'elphmcp' ) ), 403 );
		}

		// Read parameters.
		$q         = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		$type      = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
		$taxonomy  = isset( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) : '';
		$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';

		$results = array();

		// Decide search mode.
		if ( 'author' === $type || 'author' === $post_type || 'author' === $taxonomy || 'author-archive' === $type ) {
			$users = get_users(
				array(
					'search'         => '*' . $q . '*',
					'search_columns' => array( 'user_login', 'user_nicename', 'display_name' ),
					'number'         => 20,
				)
			);
			foreach ( $users as $u ) {
				$results[] = array(
					'id'   => $u->ID,
					'text' => $u->display_name . ' (@' . $u->user_login . ')',
				);
			}
		} elseif ( ! empty( $taxonomy ) || 'taxonomy' === $type || 'tax-archive' === $type ) {
			$tax   = ! empty( $taxonomy ) ? $taxonomy : $type;
			$terms = get_terms(
				array(
					'taxonomy'   => $tax,
					'name__like' => $q,
					'number'     => 20,
					'hide_empty' => false,
				)
			);
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $t ) {
					$results[] = array(
						'id'   => $t->term_id,
						'text' => $t->name,
					);
				}
			}
		} else {
			$pt    = ! empty( $post_type ) ? $post_type : 'any';
			$posts = get_posts(
				array(
					'post_type'      => $pt,
					's'              => $q,
					'posts_per_page' => 20,
				)
			);
			foreach ( $posts as $p ) {
				$results[] = array(
					'id'   => $p->ID,
					'text' => $p->post_title . ' (ID: ' . $p->ID . ')',
				);
			}
		}

		wp_send_json(
			array(
				'success' => true,
				'data'    => array( 'results' => $results ),
				'results' => $results,
			)
		);
	}
}
