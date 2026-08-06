<?php
/**
 * ELPHMCP_Page_Snapshot_Pro — wires the free `elphmcp_page_snapshot_sections`
 * seam to the SEO/A11y audits.
 */

use PHPUnit\Framework\TestCase;

final class PageSnapshotProTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
		$GLOBALS['elphmcp_test']['caps'] = array( 'edit_posts' );
		ELPHMCP_Page_Snapshot_Pro::init();
	}

	private function make_post( int $id, string $content ): void {
		$post               = new stdClass();
		$post->ID           = $id;
		$post->post_title   = 'Snap';
		$post->post_content = $content;
		$post->post_type    = 'post';
		$GLOBALS['elphmcp_test']['posts'][ $id ] = $post;
	}

	public function test_supplies_a11y_and_seo_sections_when_requested(): void {
		$this->make_post( 1, '<h1>Title</h1><p>' . str_repeat( 'word ', 320 ) . '</p>' );
		$out = apply_filters( 'elphmcp_page_snapshot_sections', array(), 1, array( 'a11y', 'seo' ), array() );

		$this->assertArrayHasKey( 'a11y', $out );
		$this->assertArrayHasKey( 'seo', $out );
		$this->assertTrue( $out['a11y']['available'] );
		$this->assertTrue( $out['seo']['available'] );
		$this->assertArrayHasKey( 'score', $out['a11y'] );
		$this->assertArrayHasKey( 'score', $out['seo'] );
	}

	public function test_skips_sections_not_requested(): void {
		$this->make_post( 2, 'x' );
		$out = apply_filters( 'elphmcp_page_snapshot_sections', array(), 2, array( 'a11y' ), array() );
		$this->assertArrayHasKey( 'a11y', $out );
		$this->assertArrayNotHasKey( 'seo', $out );
	}

	public function test_denies_without_edit_posts_capability(): void {
		$GLOBALS['elphmcp_test']['caps'] = array();
		$this->make_post( 3, 'x' );
		$out = apply_filters( 'elphmcp_page_snapshot_sections', array(), 3, array( 'a11y', 'seo' ), array() );
		$this->assertFalse( $out['a11y']['available'] );
		$this->assertSame( 'permission', $out['a11y']['reason'] );
	}

	public function test_passes_keyword_through_to_seo_audit(): void {
		$this->make_post( 4, '<h1>x</h1>We sell widgets here.' );
		$out = apply_filters( 'elphmcp_page_snapshot_sections', array(), 4, array( 'seo' ), array( 'keyword' => 'widgets' ) );
		$ids = array_column( $out['seo']['findings'], 'id' );
		$this->assertContains( 'keyword_present', $ids );
	}
}
