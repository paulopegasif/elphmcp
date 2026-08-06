<?php
/**
 * ELPHMCP_SureRank_Integration — dispatch and the single-meta-array field
 * mapping. See the class docblock: field names are a best-effort default,
 * not yet live-verified against a real SureRank install.
 */

use PHPUnit\Framework\TestCase;

final class SureRankIntegrationTest extends TestCase {

	private ELPHMCP_SureRank_Integration $surerank;

	protected function setUp(): void {
		elphmcp_test_reset();
		if ( ! defined( 'SURERANK_VERSION' ) ) {
			define( 'SURERANK_VERSION', '1.0' );
		}
		$GLOBALS['elphmcp_test']['caps'] = array( 'edit_posts', 'manage_options' );
		$post              = new stdClass();
		$post->ID          = 1;
		$GLOBALS['elphmcp_test']['posts'][1] = $post;
		$this->surerank = new ELPHMCP_SureRank_Integration();
	}

	public function test_is_active_and_tool_names(): void {
		$this->assertTrue( $this->surerank->is_active() );
		$this->assertSame( array( 'elphmcp/surerank-read', 'elphmcp/surerank-write' ), $this->surerank->get_ability_names() );
	}

	public function test_update_then_get_round_trips(): void {
		$this->surerank->run_write( array( 'operation' => 'update-post-seo', 'arguments' => array(
			'post_id' => 1,
			'title'   => 'SR Title',
			'noindex' => true,
		) ) );
		$out = $this->surerank->run_read( array( 'operation' => 'get-post-seo', 'arguments' => array( 'post_id' => 1 ) ) );
		$this->assertSame( 'SR Title', $out['seo']['title'] );
		$this->assertTrue( $out['seo']['noindex'] );
		$this->assertSame(
			'SR Title',
			$GLOBALS['elphmcp_test']['post_meta'][1][ ELPHMCP_SureRank_Integration::META_KEY ]['page_title']
		);
	}

	public function test_missing_post_id_is_a_validation_error(): void {
		$out = $this->surerank->run_read( array( 'operation' => 'get-post-seo', 'arguments' => array() ) );
		$this->assertInstanceOf( WP_Error::class, $out );
		$this->assertSame( 'missing_argument', $out->get_error_code() );
	}

	public function test_settings_read_returns_array(): void {
		$out = $this->surerank->run_read( array( 'operation' => 'get-settings' ) );
		$this->assertIsArray( $out['settings'] );
	}
}
