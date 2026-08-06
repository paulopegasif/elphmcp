<?php
/**
 * ELPHMCP_SEOPress_Integration — dispatch and the inverted robots-checkbox
 * mapping (`_seopress_robots_index` = 'yes' means noindex=true).
 */

use PHPUnit\Framework\TestCase;

final class SeoPressIntegrationTest extends TestCase {

	private ELPHMCP_SEOPress_Integration $seopress;

	protected function setUp(): void {
		elphmcp_test_reset();
		if ( ! defined( 'SEOPRESS_VERSION' ) ) {
			define( 'SEOPRESS_VERSION', '7.0' );
		}
		$GLOBALS['elphmcp_test']['caps'] = array( 'edit_posts', 'manage_options' );
		$post              = new stdClass();
		$post->ID          = 1;
		$GLOBALS['elphmcp_test']['posts'][1] = $post;
		$this->seopress = new ELPHMCP_SEOPress_Integration();
	}

	public function test_is_active_and_tool_names(): void {
		$this->assertTrue( $this->seopress->is_active() );
		$this->assertSame( array( 'elphmcp/seopress-read', 'elphmcp/seopress-write' ), $this->seopress->get_ability_names() );
	}

	public function test_noindex_writes_the_inverted_seopress_checkbox_value(): void {
		$this->seopress->run_write( array( 'operation' => 'update-post-seo', 'arguments' => array( 'post_id' => 1, 'noindex' => true ) ) );
		$this->assertSame( 'yes', $GLOBALS['elphmcp_test']['post_meta'][1]['_seopress_robots_index'] );

		$out = $this->seopress->run_read( array( 'operation' => 'get-post-seo', 'arguments' => array( 'post_id' => 1 ) ) );
		$this->assertTrue( $out['seo']['noindex'] );
	}

	public function test_update_then_get_round_trips_title_and_description(): void {
		$this->seopress->run_write( array( 'operation' => 'update-post-seo', 'arguments' => array(
			'post_id'     => 1,
			'title'       => 'SP Title',
			'description' => 'SP Desc',
		) ) );
		$out = $this->seopress->run_read( array( 'operation' => 'get-post-seo', 'arguments' => array( 'post_id' => 1 ) ) );
		$this->assertSame( 'SP Title', $out['seo']['title'] );
		$this->assertSame( 'SP Desc', $out['seo']['description'] );
	}

	public function test_missing_post_id_is_a_validation_error(): void {
		$out = $this->seopress->run_read( array( 'operation' => 'get-post-seo', 'arguments' => array() ) );
		$this->assertInstanceOf( WP_Error::class, $out );
		$this->assertSame( 'missing_argument', $out->get_error_code() );
	}
}
