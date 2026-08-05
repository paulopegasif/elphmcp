<?php
/**
 * Tests for the perceptual screenshot comparison.
 *
 * The diff is the part of the visual loop most likely to be quietly wrong: too
 * strict and every re-render reports a change (making it useless), too loose
 * and a real regression slips through. These tests pin both ends.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

require_once ELPHMCP_DIR . 'includes/visual/class-visual-diff.php';

class VisualDiffTest extends TestCase {

	/** @var string[] Paths to clean up. */
	private $tmp = array();

	protected function setUp(): void {
		elphmcp_test_reset();
		if ( ! function_exists( 'imagecreatetruecolor' ) ) {
			$this->markTestSkipped( 'GD is not available.' );
		}
	}

	protected function tearDown(): void {
		foreach ( $this->tmp as $p ) {
			if ( file_exists( $p ) ) {
				unlink( $p );
			}
		}
		$this->tmp = array();
	}

	/**
	 * Writes a PNG: a solid background with an optional filled block.
	 *
	 * @param int        $w     Width.
	 * @param int        $h     Height.
	 * @param array      $bg    Background rgb.
	 * @param array|null $block [x, y, w, h, r, g, b] or null.
	 * @return string Path.
	 */
	private function png( int $w, int $h, array $bg, ?array $block = null ): string {
		$im = imagecreatetruecolor( $w, $h );
		imagefilledrectangle( $im, 0, 0, $w, $h, imagecolorallocate( $im, $bg[0], $bg[1], $bg[2] ) );
		if ( $block ) {
			imagefilledrectangle(
				$im,
				$block[0],
				$block[1],
				$block[0] + $block[2],
				$block[1] + $block[3],
				imagecolorallocate( $im, $block[4], $block[5], $block[6] )
			);
		}
		$path = tempnam( sys_get_temp_dir(), 'elphshot' ) . '.png';
		imagepng( $im, $path );
		imagedestroy( $im );
		$this->tmp[] = $path;
		return $path;
	}

	public function test_identical_images_report_zero_difference(): void {
		$a = $this->png( 400, 800, array( 255, 255, 255 ), array( 20, 20, 100, 100, 10, 20, 30 ) );
		$b = $this->png( 400, 800, array( 255, 255, 255 ), array( 20, 20, 100, 100, 10, 20, 30 ) );

		$r = ELPHMCP_Visual_Diff::compare( $a, $b );

		$this->assertIsArray( $r );
		$this->assertTrue( $r['identical'] );
		$this->assertSame( 0.0, $r['difference_percent'] );
		$this->assertSame( array(), $r['changed_regions'] );
	}

	public function test_imperceptible_color_shift_is_not_reported(): void {
		// Antialiasing and subpixel rendering move channels by a few units
		// between runs. A diff that flags this is unusable in practice.
		$a = $this->png( 400, 800, array( 255, 255, 255 ), array( 20, 20, 200, 200, 100, 100, 100 ) );
		$b = $this->png( 400, 800, array( 255, 255, 255 ), array( 20, 20, 200, 200, 106, 105, 104 ) );

		$r = ELPHMCP_Visual_Diff::compare( $a, $b );

		$this->assertTrue( $r['identical'], 'A sub-tolerance shift must not count as a change.' );
	}

	public function test_a_real_color_change_is_reported(): void {
		$a = $this->png( 400, 800, array( 255, 255, 255 ), array( 20, 20, 200, 200, 20, 40, 200 ) );
		$b = $this->png( 400, 800, array( 255, 255, 255 ), array( 20, 20, 200, 200, 220, 40, 20 ) );

		$r = ELPHMCP_Visual_Diff::compare( $a, $b );

		$this->assertFalse( $r['identical'] );
		$this->assertGreaterThan( 5.0, $r['difference_percent'] );
		$this->assertNotEmpty( $r['changed_regions'] );
	}

	public function test_it_reports_where_the_change_is(): void {
		// Block near the bottom of a tall image -> the region should say bottom.
		$a = $this->png( 400, 1200, array( 255, 255, 255 ) );
		$b = $this->png( 400, 1200, array( 255, 255, 255 ), array( 10, 1050, 380, 120, 0, 0, 0 ) );

		$r = ELPHMCP_Visual_Diff::compare( $a, $b );

		$this->assertFalse( $r['identical'] );
		$positions = wp_list_pluck( $r['changed_regions'], 'approx_position' );
		$this->assertNotEmpty( $positions );
		foreach ( $positions as $p ) {
			$this->assertStringContainsString( 'bottom', $p, 'A change at the page foot must localize to the bottom.' );
		}
	}

	public function test_height_growth_is_surfaced(): void {
		$a = $this->png( 400, 800, array( 255, 255, 255 ) );
		$b = $this->png( 400, 1400, array( 255, 255, 255 ) );

		$r = ELPHMCP_Visual_Diff::compare( $a, $b );

		$this->assertSame( 600, $r['height_changed_by'] );
		$this->assertNotNull( $r['note'] );
		$this->assertSame( 800, $r['dimensions']['baseline']['height'] );
		$this->assertSame( 1400, $r['dimensions']['current']['height'] );
	}

	public function test_missing_file_is_an_error_not_a_crash(): void {
		$a = $this->png( 100, 100, array( 255, 255, 255 ) );

		$r = ELPHMCP_Visual_Diff::compare( $a, '/nonexistent/nope.png' );

		$this->assertInstanceOf( 'WP_Error', $r );
		$this->assertSame( 'missing_image', $r->get_error_code() );
	}

	public function test_undecodable_png_is_an_error_not_a_crash(): void {
		$a   = $this->png( 100, 100, array( 255, 255, 255 ) );
		$bad = tempnam( sys_get_temp_dir(), 'elphbad' ) . '.png';
		file_put_contents( $bad, 'this is definitely not a png' );
		$this->tmp[] = $bad;

		$r = ELPHMCP_Visual_Diff::compare( $a, $bad );

		$this->assertInstanceOf( 'WP_Error', $r );
		$this->assertSame( 'bad_png', $r->get_error_code() );
	}

	// -----------------------------------------------------------------------
	// Overlay — the picture version of the same comparison.
	// -----------------------------------------------------------------------

	/**
	 * A path in the temp dir that will be cleaned up.
	 *
	 * @return string
	 */
	private function out_path(): string {
		$path        = tempnam( sys_get_temp_dir(), 'elphover' ) . '.png';
		$this->tmp[] = $path;
		return $path;
	}

	public function test_overlay_writes_a_readable_png_sized_from_the_current_render(): void {
		$a   = $this->png( 400, 800, array( 255, 255, 255 ) );
		$b   = $this->png( 400, 1200, array( 255, 255, 255 ), array( 10, 100, 380, 200, 0, 0, 0 ) );
		$out = $this->out_path();

		$r = ELPHMCP_Visual_Diff::overlay( $a, $b, $out );

		$this->assertIsArray( $r );
		$this->assertSame( $out, $r['path'] );
		$this->assertSame( ELPHMCP_Visual_Diff::OVERLAY_WIDTH, $r['width'] );
		// 400x1200 is 1:3, so the overlay keeps that aspect at the fixed width.
		$this->assertSame( ELPHMCP_Visual_Diff::OVERLAY_WIDTH * 3, $r['height'] );

		$size = getimagesize( $out );
		$this->assertSame( $r['width'], $size[0] );
		$this->assertSame( $r['height'], $size[1] );
		$this->assertSame( 'image/png', $size['mime'] );
	}

	public function test_overlay_and_compare_agree_on_how_much_changed(): void {
		// The score and the picture come from one scan pass; if they ever
		// disagree, the overlay is marking pixels the percentage did not count.
		$a = $this->png( 400, 800, array( 255, 255, 255 ), array( 20, 20, 200, 200, 20, 40, 200 ) );
		$b = $this->png( 400, 800, array( 255, 255, 255 ), array( 20, 20, 200, 200, 220, 40, 20 ) );

		$cmp  = ELPHMCP_Visual_Diff::compare( $a, $b );
		$over = ELPHMCP_Visual_Diff::overlay( $a, $b, $this->out_path() );

		$this->assertSame( $cmp['difference_percent'], $over['difference_percent'] );
	}

	public function test_overlay_tints_the_changed_area_and_leaves_the_rest_alone(): void {
		// White page; the current render blackens a band across the top third.
		$a = $this->png( 400, 900, array( 255, 255, 255 ) );
		$b = $this->png( 400, 900, array( 255, 255, 255 ), array( 0, 0, 399, 250, 0, 0, 0 ) );

		$out = $this->out_path();
		ELPHMCP_Visual_Diff::overlay( $a, $b, $out );

		$im = imagecreatefrompng( $out );
		$w  = imagesx( $im );
		$h  = imagesy( $im );

		// Inside the changed band: red must dominate the other channels.
		$hit = imagecolorat( $im, (int) ( $w / 2 ), (int) ( $h * 0.1 ) );
		$hr  = ( $hit >> 16 ) & 0xFF;
		$hg  = ( $hit >> 8 ) & 0xFF;
		$hb  = $hit & 0xFF;
		$this->assertGreaterThan( $hg + 20, $hr, 'The changed region must read as red.' );
		$this->assertGreaterThan( $hb + 20, $hr );

		// Untouched area: still neutral, just washed out. No red bleed.
		$miss = imagecolorat( $im, (int) ( $w / 2 ), (int) ( $h * 0.8 ) );
		$mr   = ( $miss >> 16 ) & 0xFF;
		$mg   = ( $miss >> 8 ) & 0xFF;
		$this->assertLessThan( 12, abs( $mr - $mg ), 'Unchanged pixels must not be tinted.' );

		imagedestroy( $im );
	}

	public function test_overlay_of_an_unchanged_page_stays_neutral(): void {
		$a = $this->png( 400, 800, array( 255, 255, 255 ), array( 20, 20, 100, 100, 10, 20, 30 ) );
		$b = $this->png( 400, 800, array( 255, 255, 255 ), array( 20, 20, 100, 100, 10, 20, 30 ) );

		$out = $this->out_path();
		$r   = ELPHMCP_Visual_Diff::overlay( $a, $b, $out );

		$this->assertSame( 0.0, $r['difference_percent'] );

		$im  = imagecreatefrompng( $out );
		$mid = imagecolorat( $im, (int) ( imagesx( $im ) / 2 ), (int) ( imagesy( $im ) * 0.6 ) );
		$this->assertSame( ( $mid >> 16 ) & 0xFF, ( $mid >> 8 ) & 0xFF, 'Nothing changed, so nothing may be tinted.' );
		imagedestroy( $im );
	}

	public function test_overlay_reports_a_missing_source_instead_of_crashing(): void {
		$a = $this->png( 100, 100, array( 255, 255, 255 ) );

		$r = ELPHMCP_Visual_Diff::overlay( $a, '/nonexistent/nope.png', $this->out_path() );

		$this->assertInstanceOf( 'WP_Error', $r );
		$this->assertSame( 'missing_image', $r->get_error_code() );
	}

	public function test_overlay_reports_an_undecodable_source_instead_of_crashing(): void {
		$a   = $this->png( 100, 100, array( 255, 255, 255 ) );
		$bad = tempnam( sys_get_temp_dir(), 'elphbad' ) . '.png';
		file_put_contents( $bad, 'not a png at all' );
		$this->tmp[] = $bad;

		$r = ELPHMCP_Visual_Diff::overlay( $a, $bad, $this->out_path() );

		$this->assertInstanceOf( 'WP_Error', $r );
		$this->assertSame( 'bad_png', $r->get_error_code() );
	}
}
