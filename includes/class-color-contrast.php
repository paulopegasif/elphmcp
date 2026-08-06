<?php
/**
 * WCAG color contrast math.
 *
 * Pure functions — no WordPress dependency — so the Accessibility toolkit
 * (and the free page-snapshot performance section, if it ever wants a
 * cheap contrast pass) can compute and, where a fix is requested, propose
 * a corrected color.
 *
 * @package ELPHMCP
 * @since   3.9.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @since 3.9.0
 */
class ELPHMCP_Color_Contrast {

	/**
	 * Parses a hex color (#rgb, #rrggbb, with or without '#') to [r,g,b].
	 *
	 * @param string $hex Hex color.
	 * @return array{0:int,1:int,2:int}|null
	 */
	public static function hex_to_rgb( string $hex ): ?array {
		$hex = ltrim( trim( $hex ), '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			return null;
		}
		return array(
			hexdec( substr( $hex, 0, 2 ) ),
			hexdec( substr( $hex, 2, 2 ) ),
			hexdec( substr( $hex, 4, 2 ) ),
		);
	}

	/**
	 * @param array{0:int,1:int,2:int} $rgb RGB triple.
	 * @return string '#rrggbb'
	 */
	public static function rgb_to_hex( array $rgb ): string {
		return sprintf( '#%02x%02x%02x', self::clamp_byte( $rgb[0] ), self::clamp_byte( $rgb[1] ), self::clamp_byte( $rgb[2] ) );
	}

	/**
	 * @param int $v Byte value.
	 * @return int Clamped to [0,255].
	 */
	private static function clamp_byte( int $v ): int {
		return max( 0, min( 255, $v ) );
	}

	/**
	 * WCAG relative luminance (sRGB).
	 *
	 * @param array{0:int,1:int,2:int} $rgb RGB triple (0-255 each).
	 * @return float 0.0-1.0
	 */
	public static function relative_luminance( array $rgb ): float {
		$chan = array();
		foreach ( $rgb as $c ) {
			$c      = $c / 255;
			$chan[] = ( $c <= 0.03928 ) ? ( $c / 12.92 ) : ( ( ( $c + 0.055 ) / 1.055 ) ** 2.4 );
		}
		return 0.2126 * $chan[0] + 0.7152 * $chan[1] + 0.0722 * $chan[2];
	}

	/**
	 * WCAG contrast ratio between two hex colors. 1.0 (no contrast) to 21.0
	 * (black on white).
	 *
	 * @param string $hex_a First color.
	 * @param string $hex_b Second color.
	 * @return float|null Null when either color fails to parse.
	 */
	public static function contrast_ratio( string $hex_a, string $hex_b ): ?float {
		$a = self::hex_to_rgb( $hex_a );
		$b = self::hex_to_rgb( $hex_b );
		if ( null === $a || null === $b ) {
			return null;
		}
		$la = self::relative_luminance( $a );
		$lb = self::relative_luminance( $b );
		$lighter = max( $la, $lb );
		$darker  = min( $la, $lb );
		return ( $lighter + 0.05 ) / ( $darker + 0.05 );
	}

	/**
	 * @param float $ratio      From contrast_ratio().
	 * @param bool  $large_text 18pt+/14pt-bold+ text uses a lower threshold.
	 * @return bool
	 */
	public static function passes_aa( float $ratio, bool $large_text = false ): bool {
		return $ratio >= ( $large_text ? 3.0 : 4.5 );
	}

	/**
	 * @param float $ratio      From contrast_ratio().
	 * @param bool  $large_text 18pt+/14pt-bold+ text uses a lower threshold.
	 * @return bool
	 */
	public static function passes_aaa( float $ratio, bool $large_text = false ): bool {
		return $ratio >= ( $large_text ? 4.5 : 7.0 );
	}

	/**
	 * Proposes an adjusted foreground color — stepping it toward black or
	 * white, whichever the original is already closer to — that clears the
	 * requested WCAG level against a fixed background. Never touches the
	 * background: the caller almost always doesn't control it (inherited /
	 * theme / image).
	 *
	 * @param string $fg_hex     Failing foreground color.
	 * @param string $bg_hex     Background it sits on.
	 * @param bool   $large_text Use the large-text threshold.
	 * @param string $level      'AA' or 'AAA'.
	 * @return array{color:string,ratio:float,passes:bool}|null Null when either
	 *         color fails to parse.
	 */
	public static function suggest_fix( string $fg_hex, string $bg_hex, bool $large_text = false, string $level = 'AA' ): ?array {
		$fg = self::hex_to_rgb( $fg_hex );
		$bg = self::hex_to_rgb( $bg_hex );
		if ( null === $fg || null === $bg ) {
			return null;
		}

		$target = ( 'AAA' === strtoupper( $level ) )
			? ( $large_text ? 4.5 : 7.0 )
			: ( $large_text ? 3.0 : 4.5 );

		$ratio = self::contrast_ratio( $fg_hex, $bg_hex );
		if ( null !== $ratio && $ratio >= $target ) {
			return array(
				'color'  => strtolower( $fg_hex ),
				'ratio'  => round( $ratio, 2 ),
				'passes' => true,
			);
		}

		// Step the foreground toward black or white — whichever direction
		// increases contrast against this background — 5% at a time.
		$toward_black = self::relative_luminance( $bg ) > 0.5;
		$best         = $fg;
		$best_ratio    = $ratio ?? 0.0;

		for ( $step = 1; $step <= 20; $step++ ) {
			$t   = $step / 20;
			$cand = $toward_black
				? array( self::lerp( $fg[0], 0, $t ), self::lerp( $fg[1], 0, $t ), self::lerp( $fg[2], 0, $t ) )
				: array( self::lerp( $fg[0], 255, $t ), self::lerp( $fg[1], 255, $t ), self::lerp( $fg[2], 255, $t ) );

			$cand_hex = self::rgb_to_hex( $cand );
			$r        = self::contrast_ratio( $cand_hex, $bg_hex );
			if ( null === $r ) {
				continue;
			}
			$best        = $cand;
			$best_ratio  = $r;
			if ( $r >= $target ) {
				break;
			}
		}

		return array(
			'color'  => self::rgb_to_hex( $best ),
			'ratio'  => round( $best_ratio, 2 ),
			'passes' => $best_ratio >= $target,
		);
	}

	/**
	 * @param int   $from Start value.
	 * @param int   $to   End value.
	 * @param float $t    0.0-1.0.
	 * @return int
	 */
	private static function lerp( int $from, int $to, float $t ): int {
		return (int) round( $from + ( $to - $from ) * $t );
	}
}
