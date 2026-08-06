<?php
/**
 * ELPHMCP_RankMath_Integration — dispatch, post + term field mapping, and
 * the shared robots-array merge (noindex/nofollow packed together).
 */

use PHPUnit\Framework\TestCase;

final class RankMathIntegrationTest extends TestCase {

	private ELPHMCP_RankMath_Integration $rankmath;

	protected function setUp(): void {
		elphmcp_test_reset();
		if ( ! defined( 'RANK_MATH_VERSION' ) ) {
			define( 'RANK_MATH_VERSION', '1.0' );
		}
		$GLOBALS['elphmcp_test']['caps'] = array( 'edit_posts', 'manage_options' );
		$post              = new stdClass();
		$post->ID          = 1;
		$GLOBALS['elphmcp_test']['posts'][1] = $post;
		$term              = new stdClass();
		$term->term_id     = 5;
		$GLOBALS['elphmcp_test']['terms'][5] = $term;
		$this->rankmath = new ELPHMCP_RankMath_Integration();
	}

	public function test_is_active_and_tool_names(): void {
		$this->assertTrue( $this->rankmath->is_active() );
		$this->assertSame( array( 'elphmcp/rankmath-read', 'elphmcp/rankmath-write' ), $this->rankmath->get_ability_names() );
	}

	public function test_update_then_get_post_seo_round_trips(): void {
		$this->rankmath->run_write( array( 'operation' => 'update-post-seo', 'arguments' => array(
			'post_id' => 1,
			'title'   => 'RM Title',
			'noindex' => true,
		) ) );
		$out = $this->rankmath->run_read( array( 'operation' => 'get-post-seo', 'arguments' => array( 'post_id' => 1 ) ) );
		$this->assertSame( 'RM Title', $out['seo']['title'] );
		$this->assertTrue( $out['seo']['noindex'] );
		$this->assertFalse( $out['seo']['nofollow'] );
	}

	public function test_robots_array_preserves_nofollow_when_only_noindex_changes(): void {
		$this->rankmath->run_write( array( 'operation' => 'update-post-seo', 'arguments' => array( 'post_id' => 1, 'noindex' => true, 'nofollow' => true ) ) );
		$this->rankmath->run_write( array( 'operation' => 'update-post-seo', 'arguments' => array( 'post_id' => 1, 'noindex' => false ) ) );
		$out = $this->rankmath->run_read( array( 'operation' => 'get-post-seo', 'arguments' => array( 'post_id' => 1 ) ) );
		$this->assertFalse( $out['seo']['noindex'] );
		$this->assertTrue( $out['seo']['nofollow'] );
	}

	public function test_term_seo_round_trips_via_plain_term_meta(): void {
		$this->rankmath->run_write( array( 'operation' => 'update-term-seo', 'arguments' => array( 'term_id' => 5, 'title' => 'Term Title' ) ) );
		$out = $this->rankmath->run_read( array( 'operation' => 'get-term-seo', 'arguments' => array( 'term_id' => 5 ) ) );
		$this->assertSame( 'Term Title', $out['seo']['title'] );
		$this->assertSame( 'Term Title', $GLOBALS['elphmcp_test']['term_meta'][5]['rank_math_title'] );
	}

	public function test_rejects_unknown_term(): void {
		$out = $this->rankmath->run_read( array( 'operation' => 'get-term-seo', 'arguments' => array( 'term_id' => 999 ) ) );
		$this->assertInstanceOf( WP_Error::class, $out );
	}
}
