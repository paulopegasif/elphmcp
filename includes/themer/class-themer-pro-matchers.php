<?php
/**
 * Pro-tier display condition matchers.
 *
 * Adds granular matchers: post ID, term ID, author, and date.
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
class ELPHMCP_Themer_Pro_Matchers {

	/**
	 * Registers the Pro matchers.
	 *
	 * @param array $matchers Base matchers.
	 * @return array Augmented matchers.
	 */
	public static function register( array $matchers ): array {
		$pro = array(
			'post' => array(
				'specificity' => 30,
				'callback'    => static function ( array $rule, array $ctx ): bool {
					return ! empty( $ctx['is_singular'] ) && (int) $ctx['post_id'] === (int) ELPHMCP_Themer_Matcher_Registry::param( $rule );
				},
			),
			'tax' => array(
				'specificity' => 30,
				'callback'    => static function ( array $rule, array $ctx ): bool {
					$tax     = ELPHMCP_Themer_Matcher_Registry::param( $rule );
					$term_id = (int) ELPHMCP_Themer_Matcher_Registry::param2( $rule );
					if ( ! $tax || ! $term_id ) {
						return false;
					}
					$archive_match = ( ( $ctx['queried_taxonomy'] ?? '' ) === $tax && (int) ( $ctx['queried_term_id'] ?? 0 ) === $term_id );
					$post_match    = ( ! empty( $ctx['is_singular'] ) && isset( $ctx['term_ids'][ $tax ] ) && in_array( $term_id, $ctx['term_ids'][ $tax ], true ) );
					return $archive_match || $post_match;
				},
			),
			'term' => array(
				'specificity' => 30,
				'callback'    => static function ( array $rule, array $ctx ): bool {
					$term_id = (int) ELPHMCP_Themer_Matcher_Registry::param( $rule );
					if ( ! $term_id ) {
						return false;
					}
					$archive_match = ( (int) ( $ctx['queried_term_id'] ?? 0 ) === $term_id );
					$post_match    = false;
					if ( ! empty( $ctx['is_singular'] ) && ! empty( $ctx['term_ids'] ) ) {
						foreach ( $ctx['term_ids'] as $tax => $ids ) {
							if ( in_array( $term_id, $ids, true ) ) {
								$post_match = true;
								break;
							}
						}
					}
					return $archive_match || $post_match;
				},
			),
			'author' => array(
				'specificity' => 20,
				'callback'    => static function ( array $rule, array $ctx ): bool {
					return ! empty( $ctx['is_author'] );
				},
			),
			'author-archive' => array(
				'specificity' => 30,
				'callback'    => static function ( array $rule, array $ctx ): bool {
					return ! empty( $ctx['is_author'] ) && (int) ( $ctx['author_id'] ?? 0 ) === (int) ELPHMCP_Themer_Matcher_Registry::param( $rule );
				},
			),
			'date' => array(
				'specificity' => 20,
				'callback'    => static function ( array $rule, array $ctx ): bool {
					return ! empty( $ctx['is_date'] );
				},
			),
		);

		return array_merge( $matchers, $pro );
	}
}
