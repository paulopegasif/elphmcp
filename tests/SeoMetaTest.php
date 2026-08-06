<?php
/**
 * ELPHMCP_Seo_Meta — read/write against the fixture-driven post_meta stubs.
 */

use PHPUnit\Framework\TestCase;

final class SeoMetaTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
	}

	public function test_read_falls_back_to_generic_key_when_no_plugin_meta(): void {
		$GLOBALS['elphmcp_test']['post_meta'][10] = array(
			ELPHMCP_Seo_Meta::FALLBACK_KEY => array( 'title' => 'Fallback Title', 'description' => 'Fallback desc' ),
		);
		$out = ELPHMCP_Seo_Meta::read( 10 );
		$this->assertSame( 'fallback', $out['source'] );
		$this->assertSame( 'Fallback Title', $out['title'] );
	}

	public function test_read_prefers_yoast_meta_when_present(): void {
		$GLOBALS['elphmcp_test']['post_meta'][11] = array(
			'_yoast_wpseo_title'    => 'Yoast Title',
			'_yoast_wpseo_metadesc' => 'Yoast Desc',
		);
		$out = ELPHMCP_Seo_Meta::read( 11 );
		$this->assertSame( 'yoast', $out['source'] );
		$this->assertSame( 'Yoast Title', $out['title'] );
	}

	public function test_read_prefers_rankmath_when_yoast_absent(): void {
		$GLOBALS['elphmcp_test']['post_meta'][12] = array(
			'rank_math_title'       => 'RM Title',
			'rank_math_description' => 'RM Desc',
		);
		$out = ELPHMCP_Seo_Meta::read( 12 );
		$this->assertSame( 'rankmath', $out['source'] );
	}

	public function test_write_social_image_uses_fallback_when_no_seo_plugin(): void {
		$GLOBALS['elphmcp_test']['attachments'][99] = 'http://x/img.jpg';
		$result = ELPHMCP_Seo_Meta::write_social_image( 20, 99 );
		$this->assertIsArray( $result );
		$this->assertSame( 'fallback', $result['written_to'] );
		$this->assertSame( 'http://x/img.jpg', $result['image_url'] );
		$this->assertSame( 99, $GLOBALS['elphmcp_test']['thumbnails'][20] );
	}

	public function test_write_social_image_rejects_unresolvable_attachment(): void {
		$result = ELPHMCP_Seo_Meta::write_social_image( 21, 404 );
		$this->assertInstanceOf( WP_Error::class, $result );
	}

	public function test_write_social_image_does_not_override_existing_thumbnail(): void {
		$GLOBALS['elphmcp_test']['attachments'][5]  = 'http://x/new.jpg';
		$GLOBALS['elphmcp_test']['thumbnails'][22]  = 1; // Already has a featured image.
		ELPHMCP_Seo_Meta::write_social_image( 22, 5 );
		$this->assertSame( 1, $GLOBALS['elphmcp_test']['thumbnails'][22] );
	}
}
