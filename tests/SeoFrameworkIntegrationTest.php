<?php
/**
 * ELPHMCP_SEOFramework_Integration — dispatch and the `_genesis_*` /
 * `_social_image_*` field mapping.
 */

use PHPUnit\Framework\TestCase;

final class SeoFrameworkIntegrationTest extends TestCase {

	private ELPHMCP_SEOFramework_Integration $tsf;

	protected function setUp(): void {
		elphmcp_test_reset();
		if ( ! defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) {
			define( 'THE_SEO_FRAMEWORK_VERSION', '5.0' );
		}
		$GLOBALS['elphmcp_test']['caps'] = array( 'edit_posts', 'manage_options' );
		$post              = new stdClass();
		$post->ID          = 1;
		$GLOBALS['elphmcp_test']['posts'][1] = $post;
		$this->tsf = new ELPHMCP_SEOFramework_Integration();
	}

	public function test_is_active_and_tool_names(): void {
		$this->assertTrue( $this->tsf->is_active() );
		$this->assertSame( array( 'elphmcp/seoframework-read', 'elphmcp/seoframework-write' ), $this->tsf->get_ability_names() );
	}

	public function test_update_then_get_round_trips(): void {
		$this->tsf->run_write( array( 'operation' => 'update-post-seo', 'arguments' => array(
			'post_id'  => 1,
			'title'    => 'TSF Title',
			'og_image' => 'http://x/img.jpg',
			'nofollow' => true,
		) ) );
		$out = $this->tsf->run_read( array( 'operation' => 'get-post-seo', 'arguments' => array( 'post_id' => 1 ) ) );
		$this->assertSame( 'TSF Title', $out['seo']['title'] );
		$this->assertSame( 'http://x/img.jpg', $out['seo']['og_image'] );
		$this->assertTrue( $out['seo']['nofollow'] );
		$this->assertSame( '1', $GLOBALS['elphmcp_test']['post_meta'][1]['_genesis_nofollow'] );
	}

	public function test_settings_read_returns_array(): void {
		$out = $this->tsf->run_read( array( 'operation' => 'get-settings' ) );
		$this->assertIsArray( $out['settings'] );
	}
}
