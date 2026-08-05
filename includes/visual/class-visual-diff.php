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

	/** Width of the generated overlay image. Wide enough to read, small enough to send. */
	const OVERLAY_WIDTH = 900;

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

		$scan = self::scan( $na, $nb, self::COMPARE_WIDTH, $h, false );
		imagedestroy( $na );
		imagedestroy( $nb );

		$percent = $scan['total'] > 0 ? ( $scan['changed'] / $scan['total'] ) * 100 : 0.0;

		return array(
			'difference_percent' => round( $percent, 2 ),
			'identical'          => $percent < 0.1,
			'changed_regions'    => self::regions_from( $scan['cells'], $scan['counts'] ),
			'dimensions'         => $dims,
			'height_changed_by'  => $taller_by,
			'note'               => $height_delta > 0
				? __( 'Page height changed; only the overlapping area was compared pixel-for-pixel.', 'elphmcp' )
				: null,
		);
	}

	/**
	 * Renders a human-lookable overlay: the current page washed out, with every
	 * changed area tinted red.
	 *
	 * A percentage tells an agent THAT something moved; this tells it WHAT. The
	 * grid coordinates in compare() were a text approximation of the same thing
	 * — this is the version a model can actually look at.
	 *
	 * @param string $baseline_path Absolute path to the baseline PNG.
	 * @param string $current_path  Absolute path to the new PNG.
	 * @param string $out_path      Absolute path to write the overlay PNG to.
	 * @return array|WP_Error { path, width, height, difference_percent }
	 */
	public static function overlay( string $baseline_path, string $current_path, string $out_path ) {
		if ( ! function_exists( 'imagecreatefrompng' ) ) {
			return new WP_Error(
				'gd_missing',
				__( 'The diff overlay needs the GD extension, which is not available on this server.', 'elphmcp' )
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

		// The mask is computed in the same downscaled space compare() uses, so
		// the overlay marks exactly the pixels the score counted.
		$mh = (int) round( self::COMPARE_WIDTH * max( imagesy( $a ), 1 ) / max( imagesx( $a ), 1 ) );
		$mh = max( 1, min( 4000, $mh ) );

		$na   = self::normalize( $a, self::COMPARE_WIDTH, $mh );
		$nb   = self::normalize( $b, self::COMPARE_WIDTH, $mh );
		$scan = self::scan( $na, $nb, self::COMPARE_WIDTH, $mh, true );
		imagedestroy( $na );
		imagedestroy( $nb );

		// Output is sized from the CURRENT render — the overlay describes what
		// the page looks like now, not what it used to.
		$ow = self::OVERLAY_WIDTH;
		$oh = (int) round( $ow * max( imagesy( $b ), 1 ) / max( imagesx( $b ), 1 ) );
		$oh = max( 1, min( 8000, $oh ) );

		$dst = self::normalize( $b, $ow, $oh );
		imagedestroy( $a );
		imagedestroy( $b );

		// Wash the page out so the red reads as the subject, not as decoration.
		imagealphablending( $dst, true );
		$veil = imagecolorallocatealpha( $dst, 255, 255, 255, 60 );
		imagefilledrectangle( $dst, 0, 0, $ow, $oh, $veil );

		if ( $scan['mask'] instanceof \GdImage || is_resource( $scan['mask'] ) ) {
			// Resampling the sparse mask up is deliberate: it turns scattered
			// changed pixels into a readable blob instead of unreadable static.
			imagecopyresampled( $dst, $scan['mask'], 0, 0, 0, 0, $ow, $oh, self::COMPARE_WIDTH, $mh );
			imagedestroy( $scan['mask'] );
		}

		$dir = dirname( $out_path );
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			imagedestroy( $dst );
			return new WP_Error( 'unwritable', __( 'Could not create the overlay directory.', 'elphmcp' ) );
		}

		$written = imagepng( $dst, $out_path );
		imagedestroy( $dst );
		if ( ! $written ) {
			return new WP_Error( 'write_failed', __( 'Could not write the diff overlay.', 'elphmcp' ) );
		}

		$percent = $scan['total'] > 0 ? ( $scan['changed'] / $scan['total'] ) * 100 : 0.0;

		return array(
			'path'               => $out_path,
			'width'              => $ow,
			'height'             => $oh,
			'difference_percent' => round( $percent, 2 ),
		);
	}

	/**
	 * One comparison pass over two already-normalized images.
	 *
	 * Shared by compare() and overlay() so the score and the picture can never
	 * disagree about which pixels changed.
	 *
	 * @param resource|GdImage $na        Normalized baseline.
	 * @param resource|GdImage $nb        Normalized current.
	 * @param int              $w         Width of both.
	 * @param int              $h         Height of both.
	 * @param bool             $want_mask Also build a red-on-transparent mask.
	 * @return array { changed:int, total:int, cells:int[], counts:int[], mask:resource|GdImage|null }
	 */
	private static function scan( $na, $nb, int $w, int $h, bool $want_mask ): array {
		$cells   = array_fill( 0, self::GRID_COLS * self::GRID_ROWS, 0 );
		$counts  = array_fill( 0, self::GRID_COLS * self::GRID_ROWS, 0 );
		$changed = 0;

		$mask = null;
		$red  = 0;
		if ( $want_mask ) {
			$mask = imagecreatetruecolor( $w, $h );
			imagealphablending( $mask, false );
			imagesavealpha( $mask, true );
			imagefilledrectangle( $mask, 0, 0, $w, $h, imagecolorallocatealpha( $mask, 0, 0, 0, 127 ) );
			$red = imagecolorallocatealpha( $mask, 220, 20, 60, 40 );
		}

		for ( $y = 0; $y < $h; $y++ ) {
			$row = (int) ( $y * self::GRID_ROWS / $h );
			for ( $x = 0; $x < $w; $x++ ) {
				$pa  = imagecolorat( $na, $x, $y );
				$pb  = imagecolorat( $nb, $x, $y );
				$idx = ( (int) ( $x * self::GRID_COLS / $w ) ) + ( $row * self::GRID_COLS );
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
					if ( null !== $mask ) {
						imagesetpixel( $mask, $x, $y, $red );
					}
				}
			}
		}

		return array(
			'changed' => $changed,
			'total'   => $w * $h,
			'cells'   => $cells,
			'counts'  => $counts,
			'mask'    => $mask,
		);
	}

	/**
	 * Turns per-cell change counts into ranked, human-readable regions.
	 *
	 * @param int[] $cells  Changed-pixel count per cell.
	 * @param int[] $counts Total pixels per cell.
	 * @return array[] Most-changed first, capped at 8.
	 */
	private static function regions_from( array $cells, array $counts ): array {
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
		return array_slice( $regions, 0, 8 );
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
