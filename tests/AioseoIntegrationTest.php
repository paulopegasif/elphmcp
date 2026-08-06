<?php
/**
 * ELPHMCP_AIOSEO_Integration — the one adapter backed by a custom $wpdb
 * table instead of post/term meta. Exercises the stub wpdb in bootstrap.php.
 */

use PHPUnit\Framework\TestCase;

final class AioseoIntegrationTest extends TestCase {

	private ELPHMCP_AIOSEO_Integration $aioseo;

	protected function setUp(): void {
		elphmcp_test_reset();
		if ( ! defined( 'AIOSEO_VERSION' ) ) {
			define( 'AIOSEO_VERSION', '4.0' );
		}
		$GLOBALS['elphmcp_test']['caps'] = array( 'edit_posts', 'manage_options' );
		$post              = new stdClass();
		$post->ID          = 1;
		$GLOBALS['elphmcp_test']['posts'][1] = $post;
		$term              = new stdClass();
		$term->term_id     = 5;
		$GLOBALS['elphmcp_test']['terms'][5] = $term;
		$this->aioseo = new ELPHMCP_AIOSEO_Integration();
	}

	public function test_is_active_and_tool_names(): void {
		$this->assertTrue( $this->aioseo->is_active() );
		$this->assertSame( array( 'elphmcp/aioseo-read', 'elphmcp/aioseo-write' ), $this->aioseo->get_ability_names() );
	}

	public function test_get_post_seo_on_a_post_with_no_row_yet_returns_empty_seo(): void {
		$out = $this->aioseo->run_read( array( 'operation' => 'get-post-seo', 'arguments' => array( 'post_id' => 1 ) ) );
		$this->assertSame( '', $out['seo']['title'] );
		$this->assertFalse( $out['seo']['noindex'] );
	}

	public function test_update_inserts_a_new_row_then_get_reads_it_back(): void {
		$this->aioseo->run_write( array( 'operation' => 'update-post-seo', 'arguments' => array(
			'post_id' => 1,
			'title'   => 'AIOSEO Title',
			'noindex' => true,
		) ) );
		$this->assertArrayHasKey( 1, $GLOBALS['elphmcp_test']['aioseo_posts'] );

		$out = $this->aioseo->run_read( array( 'operation' => 'get-post-seo', 'arguments' => array( 'post_id' => 1 ) ) );
		$this->assertSame( 'AIOSEO Title', $out['seo']['title'] );
		$this->assertTrue( $out['seo']['noindex'] );
	}

	public function test_second_update_reuses_the_existing_row(): void {
		$this->aioseo->run_write( array( 'operation' => 'update-post-seo', 'arguments' => array( 'post_id' => 1, 'title' => 'First' ) ) );
		$this->aioseo->run_write( array( 'operation' => 'update-post-seo', 'arguments' => array( 'post_id' => 1, 'description' => 'Second desc' ) ) );

		$out = $this->aioseo->run_read( array( 'operation' => 'get-post-seo', 'arguments' => array( 'post_id' => 1 ) ) );
		// Title from the first write should survive the second, partial write.
		$this->assertSame( 'First', $out['seo']['title'] );
		$this->assertSame( 'Second desc', $out['seo']['description'] );
	}

	public function test_term_seo_round_trips_through_the_terms_table(): void {
		$this->aioseo->run_write( array( 'operation' => 'update-term-seo', 'arguments' => array( 'term_id' => 5, 'title' => 'Term SEO' ) ) );
		$out = $this->aioseo->run_read( array( 'operation' => 'get-term-seo', 'arguments' => array( 'term_id' => 5 ) ) );
		$this->assertSame( 'Term SEO', $out['seo']['title'] );
	}
}
