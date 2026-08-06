<?php
/**
 * Themer Pro power-up bootstrapper.
 *
 * Wires the granular display condition matchers, exclude rules, priority-based
 * ranking, and unlimited template quota into the free seams.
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
class ELPHMCP_Themer_Pro {

	/**
	 * Bootstraps the Pro display conditions hooks.
	 */
	public static function init(): void {
		// Wire matchers seam.
		add_filter( 'elphmcp_themer_matchers', array( 'ELPHMCP_Themer_Pro_Matchers', 'register' ) );

		// Wire selector validation/registration.
		add_filter( 'elphmcp_themer_selectors', array( self::class, 'register_selectors' ) );

		// Wire priority ranking.
		add_filter( 'elphmcp_themer_rank', array( self::class, 'register_ranker' ) );

		// Wire unlimited quota.
		add_filter( 'elphmcp_themer_quota', array( self::class, 'unlimit_quota' ) );

		// Bootstrap conditions schema filters.
		if ( class_exists( 'ELPHMCP_Themer_Pro_Conditions' ) ) {
			ELPHMCP_Themer_Pro_Conditions::init();
		}
	}

	/**
	 * Adds the Pro selectors to the valid list.
	 *
	 * @param array $selectors Base selectors.
	 * @return array Augmented list.
	 */
	public static function register_selectors( array $selectors ): array {
		$pro = array( 'post', 'tax', 'term', 'author', 'author-archive', 'date' );
		return array_merge( $selectors, $pro );
	}

	/**
	 * Returns the priority-based ranking function.
	 *
	 * @return callable
	 */
	public static function register_ranker(): callable {
		return static function ( array $row ): int {
			return (int) ( $row['priority'] ?? 0 );
		};
	}

	/**
	 * Lifts the template type quota to unlimited.
	 *
	 * @return int PHP_INT_MAX.
	 */
	public static function unlimit_quota(): int {
		return PHP_INT_MAX;
	}
}
