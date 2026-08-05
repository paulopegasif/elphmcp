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
}
