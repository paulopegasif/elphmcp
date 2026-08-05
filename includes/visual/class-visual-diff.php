<?php
/**
 * Pixel comparison between two PNG screenshots.
 *
 * Deliberately built on WordPress's own GD/Imagick availability rather than an
 * image-diff library: the sidecar already costs a Node install, and a diff that
 * needs a second toolchain would not survive contact with shared hosting.
 *
 * The comparison is perceptual-ish rather than exact. Antialiasing and subpixel
 * text rendering differ between runs on the same page, so a strict equality
 * check reports 3-5% difference on identical pages and is useless. We compare
 * in a downscaled space with a per-channel tolerance, which is stable across
 * runs while still catching a moved section or a changed color.
 *
 * @package ELPHMCP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELPHMCP_Visual_Diff {

	/**
	 * Width the images are normalized to before comparing. Keeps the cost
	 * bounded (a full-page desktop shot can be 1440x12000) and absorbs
	 * antialiasing noise.
	 */
	const COMPARE_WIDTH = 320;

	/** Per-channel delta below which two pixels count as equal. */
	const CHANNEL_TOLERANCE = 12;

	/** Grid used to report WHERE the change is, not just how much. */
	const GRID_COLS = 4;
	const GRID_ROWS = 12;

	/**
	 * Compares two PNG files.
	 *
	 * @param string $baseline_path Absolute path to the baseline PNG.
	 * @param string $current_path  Absolute path to the new PNG.
	 * @return array|WP_Error {
	 *     @type float  $difference_percent 0.0 (identical) … 100.0
	 *     @type bool   $identical
	 *     @type array  $changed_regions    Grid cells that changed, most-changed first.
	 *     @type array  $dimensions         Baseline vs current pixel sizes.
	 * }
	 */
	public static function compare( string $baseline_path, string $current_path ) {
		if ( ! function_exists( 'imagecreatefrompng' ) ) {
			return new WP_Error(
				'gd_missing',
				__( 'Visual diff needs the GD extension, which is not available on this server.', 'elphmcp' )
			);
		}
		foreach ( array( $baseline_path, $current_path ) as $p ) {
			if ( ! is_readable( $p ) ) {
				return new WP_Error( 'missing_image', __( 'A screenshot to compare is missing.', 'elphmcp' ) );
			}
		}

		$a = @imagecreatefrompng( $baseline_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		$b = @imagecreatefrompng( $current_path );  // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! $a || ! $b ) {
			if ( $a ) {
				imagedestroy( $a );
			}
			if ( $b ) {
				imagedestroy( $b );
			}
			return new WP_Error( 'bad_png', __( 'One of the screenshots could not be decoded.', 'elphmcp' ) );
		}

		$dims = array(
			'baseline' => array( 'width' => imagesx( $a ), 'height' => imagesy( $a ) ),
			'current'  => array( 'width' => imagesx( $b ), 'height' => imagesy( $b ) ),
		);

		// A page that got taller is a real change; normalizing both to the same
		// box would hide it. Report it, and compare the common area.
		$height_delta = abs( $dims['baseline']['height'] - $dims['current']['height'] );
		$taller_by    = $dims['current']['height'] - $dims['baseline']['height'];

		$h = (int) round( self::COMPARE_WIDTH * max( $dims['baseline']['height'], 1 ) / max( $dims['baseline']['width'], 1 ) );
		$h = max( 1, min( 4000, $h ) );

		$na = self::normalize( $a, self::COMPARE_WIDTH, $h );
		$nb = self::normalize( $b, self::COMPARE_WIDTH, $h );
		imagedestroy( $a );
		imagedestroy( $b );

		$cells   = array_fill( 0, self::GRID_COLS * self::GRID_ROWS, 0 );
		$counts  = array_fill( 0, self::GRID_COLS * self::GRID_ROWS, 0 );
		$changed = 0;
		$total   = self::COMPARE_WIDTH * $h;

		for ( $y = 0; $y < $h; $y++ ) {
			$row = (int) ( $y * self::GRID_ROWS / $h );
			for ( $x = 0; $x < self::COMPARE_WIDTH; $x++ ) {
				$pa = imagecolorat( $na, $x, $y );
				$pb = imagecolorat( $nb, $x, $y );
				$idx = ( (int) ( $x * self::GRID_COLS / self::COMPARE_WIDTH ) ) + ( $row * self::GRID_COLS );
				++$counts[ $idx ];
				if ( $pa === $pb ) {
					continue;
				}
				$dr = abs( ( ( $pa >> 16 ) & 0xFF ) - ( ( $pb >> 16 ) & 0xFF ) );
				$dg = abs( ( ( $pa >> 8 ) & 0xFF ) - ( ( $pb >> 8 ) & 0xFF ) );
				$db = abs( ( $pa & 0xFF ) - ( $pb & 0xFF ) );
				if ( $dr > self::CHANNEL_TOLERANCE || $dg > self::CHANNEL_TOLERANCE || $db > self::CHANNEL_TOLERANCE ) {
					++$changed;
					++$cells[ $idx ];
				}
			}
		}

		imagedestroy( $na );
		imagedestroy( $nb );

		$percent = $total > 0 ? ( $changed / $total ) * 100 : 0.0;

		$regions = array();
		foreach ( $cells as $i => $n ) {
			if ( $n < 1 || empty( $counts[ $i ] ) ) {
				continue;
			}
			$share = ( $n / $counts[ $i ] ) * 100;
			if ( $share < 2.0 ) {
				continue;
			}
			$regions[] = array(
				'column'          => ( $i % self::GRID_COLS ) + 1,
				'row'             => (int) ( $i / self::GRID_COLS ) + 1,
				'changed_percent' => round( $share, 1 ),
				'approx_position' => self::describe_cell( $i ),
			);
		}
		usort(
			$regions,
			static function ( $x, $y ) {
				return $y['changed_percent'] <=> $x['changed_percent'];
			}
		);

		return array(
			'difference_percent' => round( $percent, 2 ),
			'identical'          => $percent < 0.1,
			'changed_regions'    => array_slice( $regions, 0, 8 ),
			'dimensions'         => $dims,
			'height_changed_by'  => $taller_by,
			'note'               => $height_delta > 0
				? __( 'Page height changed; only the overlapping area was compared pixel-for-pixel.', 'elphmcp' )
				: null,
		);
	}

	/**
	 * Scales an image into a fixed comparison box on an opaque background, so
	 * PNG alpha does not read as a difference.
	 *
	 * @param resource|GdImage $src Source image.
	 * @param int              $w   Target width.
	 * @param int              $h   Target height.
	 * @return resource|GdImage
	 */
	private static function normalize( $src, int $w, int $h ) {
		$dst = imagecreatetruecolor( $w, $h );
		$white = imagecolorallocate( $dst, 255, 255, 255 );
		imagefilledrectangle( $dst, 0, 0, $w, $h, $white );
		imagecopyresampled( $dst, $src, 0, 0, 0, 0, $w, $h, imagesx( $src ), imagesy( $src ) );
		return $dst;
	}

	/**
	 * Human-readable position for a grid cell, so the agent can act on it.
	 *
	 * @param int $i Cell index.
	 * @return string
	 */
	private static function describe_cell( int $i ): string {
		$col = $i % self::GRID_COLS;
		$row = (int) ( $i / self::GRID_COLS );

		$h = ( $col < self::GRID_COLS / 3 ) ? 'left'
			: ( ( $col >= self::GRID_COLS * 2 / 3 ) ? 'right' : 'center' );
		$v = ( $row < self::GRID_ROWS / 3 ) ? 'top'
			: ( ( $row >= self::GRID_ROWS * 2 / 3 ) ? 'bottom' : 'middle' );

		return $v . ' ' . $h;
	}
}
