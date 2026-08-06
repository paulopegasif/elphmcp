<?php
/**
 * ELPHMCP_Seo_Abilities — dispatch, scoring, and the proposal-only generators.
 * Uses classic post_content (not Elementor JSON) so ELPHMCP_Content_Extractor
 * exercises its HTML fallback path with no Elementor stubs required.
 */

use PHPUnit\Framework\TestCase;

final class SeoAbilitiesTest extends TestCase {

	private ELPHMCP_Seo_Abilities $seo;

	protected function setUp(): void {
		elphmcp_test_reset();
		$GLOBALS['elphmcp_test']['caps'] = array( 'edit_posts', 'upload_files' );
		$this->seo                       = new ELPHMCP_Seo_Abilities( new ELPHMCP_Data() );
	}

	private function make_post( int $id, string $title, string $content ): void {
		$post              = new stdClass();
		$post->ID          = $id;
		$post->post_title  = $title;
		$post->post_content = $content;
		$post->post_type   = 'post';
		$post->post_author = 1;
		$GLOBALS['elphmcp_test']['posts'][ $id ] = $post;
	}

	public function test_register_wires_all_five_abilities(): void {
		$this->seo->register();
		$this->assertSame(
			array(
				'elphmcp/audit-page-seo',
				'elphmcp/generate-meta-tags',
				'elphmcp/generate-schema-markup',
				'elphmcp/extract-keywords',
				'elphmcp/set-social-image',
			),
			$this->seo->get_ability_names()
		);
		$this->assertCount( 5, $GLOBALS['elphmcp_test']['abilities'] );
		$this->assertArrayHasKey( 'elphmcp/audit-page-seo', $GLOBALS['elphmcp_test']['abilities'] );
	}

	public function test_audit_rejects_unknown_post(): void {
		$result = $this->seo->execute_audit_page_seo( array( 'post_id' => 999 ) );
		$this->assertInstanceOf( WP_Error::class, $result );
	}

	public function test_audit_flags_missing_h1_and_thin_content(): void {
		$this->make_post( 1, '', 'Too short.' );
		$out = $this->seo->execute_audit_page_seo( array( 'post_id' => 1 ) );

		$ids = array_column( $out['findings'], 'id' );
		$this->assertContains( 'no_h1', $ids );
		$this->assertContains( 'thin_content', $ids );
		$this->assertContains( 'title_missing', $ids );
		$this->assertContains( 'description_missing', $ids );
		$this->assertLessThan( 100, $out['score'] );
		$this->assertSame( 'F', $out['grade'] );
	}

	public function test_audit_scores_a_healthy_page_highly(): void {
		$body = '<h1>Great Page</h1><p>' . str_wrap_words( 320 ) . '</p>';
		$this->make_post( 2, 'A Great, Well Sized SEO Title', $body );
		$GLOBALS['elphmcp_test']['post_meta'][2] = array(
			'_yoast_wpseo_metadesc' => str_repeat( 'x', 100 ),
			'_yoast_wpseo_canonical' => 'http://example.test/p/2',
		);

		$out = $this->seo->execute_audit_page_seo( array( 'post_id' => 2 ) );
		$ids = array_column( $out['findings'], 'id' );
		$this->assertContains( 'h1', $ids );
		$this->assertContains( 'canonical', $ids );
		$this->assertGreaterThanOrEqual( 80, $out['score'] );
	}

	public function test_audit_checks_target_keyword_presence(): void {
		$this->make_post( 3, 'Widgets For Sale', 'We sell the best widgets in town.' );
		$out = $this->seo->execute_audit_page_seo( array( 'post_id' => 3, 'keyword' => 'widgets' ) );
		$ids = array_column( $out['findings'], 'id' );
		$this->assertContains( 'keyword_present', $ids );

		$out2 = $this->seo->execute_audit_page_seo( array( 'post_id' => 3, 'keyword' => 'gadgets' ) );
		$ids2 = array_column( $out2['findings'], 'id' );
		$this->assertContains( 'keyword_absent', $ids2 );
	}

	public function test_extract_keywords_filters_stop_words_and_ranks_by_frequency(): void {
		$this->make_post( 4, 'x', 'apple apple apple the a an banana banana' );
		$out = $this->seo->execute_extract_keywords( array( 'post_id' => 4 ) );
		$this->assertSame( 'apple', $out['keywords'][0]['word'] );
		$this->assertSame( 3, $out['keywords'][0]['count'] );
		foreach ( $out['keywords'] as $kw ) {
			$this->assertNotContains( $kw['word'], ELPHMCP_Seo_Abilities::STOP_WORDS );
		}
	}

	public function test_generate_meta_tags_front_loads_keyword_and_respects_length_caps(): void {
		$this->make_post( 5, 'A Post About Things', str_repeat( 'Lorem ipsum dolor sit amet. ', 20 ) );
		$out = $this->seo->execute_generate_meta_tags( array( 'post_id' => 5, 'keyword' => 'gizmos' ) );
		$this->assertLessThanOrEqual( 60, mb_strlen( $out['proposed']['title'] ) );
		$this->assertLessThanOrEqual( 155, mb_strlen( $out['proposed']['description'] ) );
		$this->assertStringStartsWith( 'gizmos', $out['proposed']['title'] );
	}

	public function test_generate_schema_markup_faq_page(): void {
		$this->make_post( 6, 'FAQ', 'x' );
		$out = $this->seo->execute_generate_schema_markup( array(
			'post_id' => 6,
			'type'    => 'FAQPage',
			'faqs'    => array( array( 'question' => 'Q1?', 'answer' => 'A1.' ) ),
		) );
		$this->assertSame( 'FAQPage', $out['jsonld']['@type'] );
		$this->assertCount( 1, $out['jsonld']['mainEntity'] );
	}

	public function test_generate_schema_markup_rejects_unknown_type(): void {
		$this->make_post( 7, 'x', 'x' );
		$out = $this->seo->execute_generate_schema_markup( array( 'post_id' => 7, 'type' => 'Nonsense' ) );
		$this->assertInstanceOf( WP_Error::class, $out );
	}

	private function make_attachment( int $id, string $url ): void {
		$post              = new stdClass();
		$post->ID          = $id;
		$post->post_type   = 'attachment';
		$GLOBALS['elphmcp_test']['posts'][ $id ] = $post;
		$GLOBALS['elphmcp_test']['attachments'][ $id ] = $url;
	}

	public function test_set_social_image_writes_and_sets_thumbnail(): void {
		$this->make_post( 8, 'x', 'x' );
		$this->make_attachment( 50, 'http://x/social.jpg' );
		$out = $this->seo->execute_set_social_image( array( 'post_id' => 8, 'attachment_id' => 50 ) );
		$this->assertSame( 'http://x/social.jpg', $out['image_url'] );
		$this->assertSame( 50, $GLOBALS['elphmcp_test']['thumbnails'][8] );
	}

	public function test_set_social_image_rejects_non_attachment(): void {
		$this->make_post( 9, 'x', 'x' );
		$out = $this->seo->execute_set_social_image( array( 'post_id' => 9, 'attachment_id' => 12345 ) );
		$this->assertInstanceOf( WP_Error::class, $out );
	}
}

if ( ! function_exists( 'str_wrap_words' ) ) {
	/**
	 * Test helper: returns N space-separated words, for word-count fixtures.
	 */
	function str_wrap_words( int $n ): string {
		return trim( str_repeat( 'word ', $n ) );
	}
}
