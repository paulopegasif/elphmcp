<?php
/**
 * ELPHMCP_A11y_Abilities — audit findings over classic post_content (HTML
 * fallback path, no Elementor stubs required) and the fix-color-contrast
 * permission + dry-run/no-op paths.
 */

use PHPUnit\Framework\TestCase;

final class A11yAbilitiesTest extends TestCase {

	private ELPHMCP_A11y_Abilities $a11y;

	protected function setUp(): void {
		elphmcp_test_reset();
		$GLOBALS['elphmcp_test']['caps'] = array( 'edit_posts' );
		$this->a11y                      = new ELPHMCP_A11y_Abilities( new ELPHMCP_Data() );
	}

	private function make_post( int $id, string $content ): void {
		$post               = new stdClass();
		$post->ID           = $id;
		$post->post_title   = 'Test';
		$post->post_content = $content;
		$post->post_type    = 'post';
		$GLOBALS['elphmcp_test']['posts'][ $id ] = $post;
	}

	public function test_register_wires_both_abilities(): void {
		$this->a11y->register();
		$this->assertSame(
			array( 'elphmcp/audit-page-a11y', 'elphmcp/fix-color-contrast' ),
			$this->a11y->get_ability_names()
		);
	}

	public function test_audit_rejects_unknown_post(): void {
		$result = $this->a11y->execute_audit_page_a11y( array( 'post_id' => 999 ) );
		$this->assertInstanceOf( WP_Error::class, $result );
	}

	public function test_audit_flags_missing_alt_text(): void {
		$this->make_post( 1, '<img src="http://x/a.png" alt="">' );
		$out = $this->a11y->execute_audit_page_a11y( array( 'post_id' => 1 ) );
		$ids = array_column( $out['findings'], 'id' );
		$this->assertContains( 'images_missing_alt', $ids );
	}

	public function test_audit_passes_when_all_images_have_alt(): void {
		$this->make_post( 2, '<img src="http://x/a.png" alt="A description">' );
		$out = $this->a11y->execute_audit_page_a11y( array( 'post_id' => 2 ) );
		$ids = array_column( $out['findings'], 'id' );
		$this->assertContains( 'images_alt', $ids );
		$this->assertNotContains( 'images_missing_alt', $ids );
	}

	public function test_audit_flags_skipped_heading_levels(): void {
		$this->make_post( 3, '<h1>Title</h1><h4>Skipped to h4</h4>' );
		$out = $this->a11y->execute_audit_page_a11y( array( 'post_id' => 3 ) );
		$ids = array_column( $out['findings'], 'id' );
		$this->assertContains( 'heading_order', $ids );
	}

	public function test_audit_flags_generic_link_text(): void {
		$this->make_post( 4, '<a href="http://x/">Click here</a><a href="http://y/"></a>' );
		$out = $this->a11y->execute_audit_page_a11y( array( 'post_id' => 4 ) );
		$ids     = array_column( $out['findings'], 'id' );
		$msgs    = array_column( $out['findings'], 'message', 'id' );
		$this->assertContains( 'generic_link_text', $ids );
		$this->assertStringContainsString( '2', $msgs['generic_link_text'] );
	}

	public function test_audit_score_degrades_with_more_critical_findings(): void {
		$this->make_post( 5, '<img src="http://x/a.png" alt="">' );
		$out = $this->a11y->execute_audit_page_a11y( array( 'post_id' => 5 ) );
		$this->assertLessThan( 100, $out['score'] );
	}

	public function test_fix_color_contrast_dry_run_reports_no_fixes_without_elementor_data(): void {
		// No `_elementor_data` meta set, so the best-effort contrast scan has
		// nothing to walk — this exercises the "clean" path, not a false claim
		// of zero contrast issues on a real page.
		$this->make_post( 6, 'plain content' );
		$out = $this->a11y->execute_fix_color_contrast( array( 'post_id' => 6 ) );
		$this->assertFalse( $out['applied'] );
		$this->assertSame( array(), $out['fixes'] );
	}

	public function test_fix_color_contrast_apply_requires_edit_permission(): void {
		$this->make_post( 7, 'plain content' );
		$GLOBALS['elphmcp_test']['post_caps'][7] = false; // Explicitly denied.
		$out = $this->a11y->execute_fix_color_contrast( array( 'post_id' => 7, 'apply' => true ) );
		$this->assertInstanceOf( WP_Error::class, $out );
	}

	public function test_fix_color_contrast_rejects_unknown_post(): void {
		$out = $this->a11y->execute_fix_color_contrast( array( 'post_id' => 999 ) );
		$this->assertInstanceOf( WP_Error::class, $out );
	}
}
