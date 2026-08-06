<?php
/**
 * ELPHMCP_Yoast_Integration — dispatch + field mapping over the postmeta
 * stubs. Term ops require WPSEO_Taxonomy_Meta, which isn't stubbed, so
 * those exercise the "unsupported" branch rather than a full round trip.
 */

use PHPUnit\Framework\TestCase;

final class YoastIntegrationTest extends TestCase {

	private ELPHMCP_Yoast_Integration $yoast;

	protected function setUp(): void {
		elphmcp_test_reset();
		if ( ! defined( 'WPSEO_VERSION' ) ) {
			define( 'WPSEO_VERSION', '20.0' );
		}
		$GLOBALS['elphmcp_test']['caps'] = array( 'edit_posts', 'manage_options' );
		$post              = new stdClass();
		$post->ID          = 1;
		$post->post_type   = 'post';
		$GLOBALS['elphmcp_test']['posts'][1] = $post;
		$this->yoast = new ELPHMCP_Yoast_Integration();
	}

	public function test_is_active_and_tool_names(): void {
		$this->assertTrue( $this->yoast->is_active() );
		$this->assertSame( array( 'elphmcp/yoast-read', 'elphmcp/yoast-write' ), $this->yoast->get_ability_names() );
	}

	public function test_catalog_lists_read_operations(): void {
		$out = $this->yoast->run_read( array() );
		$names = array_column( $out['operations'], 'operation' );
		$this->assertContains( 'get-post-seo', $names );
		$this->assertContains( 'get-term-seo', $names );
	}

	public function test_update_then_get_post_seo_round_trips(): void {
		$this->yoast->run_write( array( 'operation' => 'update-post-seo', 'arguments' => array(
			'post_id' => 1,
			'title'   => 'My Title',
			'noindex' => true,
		) ) );
		$out = $this->yoast->run_read( array( 'operation' => 'get-post-seo', 'arguments' => array( 'post_id' => 1 ) ) );
		$this->assertSame( 'My Title', $out['seo']['title'] );
		$this->assertTrue( $out['seo']['noindex'] );
		$this->assertSame( '1', $GLOBALS['elphmcp_test']['post_meta'][1]['_yoast_wpseo_meta-robots-noindex'] );
	}

	public function test_get_post_seo_rejects_unknown_post(): void {
		$out = $this->yoast->run_read( array( 'operation' => 'get-post-seo', 'arguments' => array( 'post_id' => 999 ) ) );
		$this->assertInstanceOf( WP_Error::class, $out );
	}

	public function test_term_seo_reports_unsupported_without_taxonomy_meta_class(): void {
		$out = $this->yoast->run_read( array( 'operation' => 'get-term-seo', 'arguments' => array( 'term_id' => 1, 'taxonomy' => 'category' ) ) );
		$this->assertInstanceOf( WP_Error::class, $out );
		$this->assertSame( 'unsupported', $out->get_error_code() );
	}
}
