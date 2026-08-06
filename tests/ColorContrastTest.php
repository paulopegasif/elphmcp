<?php
/**
 * ELPHMCP_Color_Contrast — pure WCAG math, no WordPress dependency.
 */

use PHPUnit\Framework\TestCase;

final class ColorContrastTest extends TestCase {

	public function test_hex_to_rgb_handles_short_and_long_forms(): void {
		$this->assertSame( array( 255, 255, 255 ), ELPHMCP_Color_Contrast::hex_to_rgb( '#fff' ) );
		$this->assertSame( array( 255, 255, 255 ), ELPHMCP_Color_Contrast::hex_to_rgb( '#ffffff' ) );
		$this->assertSame( array( 0, 0, 0 ), ELPHMCP_Color_Contrast::hex_to_rgb( '000000' ) );
	}

	public function test_hex_to_rgb_rejects_malformed_input(): void {
		$this->assertNull( ELPHMCP_Color_Contrast::hex_to_rgb( 'not-a-color' ) );
		$this->assertNull( ELPHMCP_Color_Contrast::hex_to_rgb( '#12345' ) );
	}

	public function test_black_on_white_is_max_contrast(): void {
		$ratio = ELPHMCP_Color_Contrast::contrast_ratio( '#000000', '#ffffff' );
		$this->assertEqualsWithDelta( 21.0, $ratio, 0.01 );
	}

	public function test_same_color_has_no_contrast(): void {
		$ratio = ELPHMCP_Color_Contrast::contrast_ratio( '#777777', '#777777' );
		$this->assertEqualsWithDelta( 1.0, $ratio, 0.01 );
	}

	public function test_contrast_ratio_is_null_for_invalid_colors(): void {
		$this->assertNull( ELPHMCP_Color_Contrast::contrast_ratio( 'nope', '#fff' ) );
	}

	public function test_passes_aa_thresholds(): void {
		$this->assertTrue( ELPHMCP_Color_Contrast::passes_aa( 4.5 ) );
		$this->assertFalse( ELPHMCP_Color_Contrast::passes_aa( 4.49 ) );
		$this->assertTrue( ELPHMCP_Color_Contrast::passes_aa( 3.0, true ) );
		$this->assertFalse( ELPHMCP_Color_Contrast::passes_aa( 2.9, true ) );
	}

	public function test_passes_aaa_thresholds(): void {
		$this->assertTrue( ELPHMCP_Color_Contrast::passes_aaa( 7.0 ) );
		$this->assertFalse( ELPHMCP_Color_Contrast::passes_aaa( 6.9 ) );
	}

	public function test_suggest_fix_returns_already_passing_color_unchanged(): void {
		$fix = ELPHMCP_Color_Contrast::suggest_fix( '#000000', '#ffffff' );
		$this->assertTrue( $fix['passes'] );
		$this->assertSame( '#000000', $fix['color'] );
	}

	public function test_suggest_fix_darkens_toward_black_on_light_background(): void {
		// Light gray text on white — fails AA; background is light, so the
		// fix should move the foreground toward black and end up passing.
		$fix = ELPHMCP_Color_Contrast::suggest_fix( '#cccccc', '#ffffff' );
		$this->assertNotNull( $fix );
		$this->assertTrue( $fix['passes'] );
		$this->assertGreaterThanOrEqual( 4.5, $fix['ratio'] );
		// Darkened, not lightened.
		$rgb = ELPHMCP_Color_Contrast::hex_to_rgb( $fix['color'] );
		$this->assertLessThan( 0xcc, $rgb[0] );
	}

	public function test_suggest_fix_lightens_toward_white_on_dark_background(): void {
		$fix = ELPHMCP_Color_Contrast::suggest_fix( '#333333', '#000000' );
		$this->assertNotNull( $fix );
		$this->assertTrue( $fix['passes'] );
		$rgb = ELPHMCP_Color_Contrast::hex_to_rgb( $fix['color'] );
		$this->assertGreaterThan( 0x33, $rgb[0] );
	}

	public function test_suggest_fix_returns_null_for_invalid_colors(): void {
		$this->assertNull( ELPHMCP_Color_Contrast::suggest_fix( 'not-hex', '#fff' ) );
	}
}
