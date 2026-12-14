<?php
/**
 * Elementor data written by a user without unfiltered_html goes through wp_kses_post on every
 * string, as Elementor's own Document::save() does (Utils::kses_post_deep()).
 *
 * ELPHMCP falls back to a direct meta write when the native save cannot run (WP-CLI, REST, a
 * widget not registered in this context), and that write skipped Elementor's filter, so an
 * editor, or a site administrator on a multisite network, could store scripts in an HTML
 * widget through MCP (security review 2026-12-01). ELPHMCP_Data filters before either path.
 *
 * @package ELPHMCP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ELPHMCP_Elementor_Kses {

	/** @var callable|null Test seam: stands in for wp_kses_post(). */
	private static $kses = null;

	public static function use_kses( ?callable $kses ): void {
		self::$kses = $kses;
	}

	/**
	 * The data as Elementor itself would store it for the current user.
	 *
	 * @param mixed $data Element tree or page settings.
	 * @return mixed
	 */
	public static function filter( $data ) {
		if ( current_user_can( 'unfiltered_html' ) ) {
			return $data;
		}
		return self::deep( $data );
	}

	/** @param mixed $data */
	private static function deep( $data ) {
		if ( is_string( $data ) ) {
			$kses = self::$kses ? self::$kses : 'wp_kses_post';
			return (string) call_user_func( $kses, $data );
		}
		if ( is_array( $data ) ) {
			foreach ( $data as $key => $value ) {
				$data[ $key ] = self::deep( $value );
			}
		}
		return $data;
	}
}
