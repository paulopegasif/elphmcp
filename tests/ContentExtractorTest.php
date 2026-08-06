<?php
/**
 * ELPHMCP_Content_Extractor — pure element-tree / HTML extraction, no
 * WordPress dependency for the from_elements()/from_html() paths.
 */

use PHPUnit\Framework\TestCase;

final class ContentExtractorTest extends TestCase {

	public function test_from_elements_collects_classic_heading_and_text(): void {
		$elements = array(
			array(
				'id'         => 'a1',
				'elType'     => 'widget',
				'widgetType' => 'heading',
				'settings'   => array( 'title' => 'Hello <b>World</b>', 'header_size' => 'h1' ),
			),
			array(
				'id'         => 'a2',
				'elType'     => 'widget',
				'widgetType' => 'text-editor',
				'settings'   => array( 'editor' => 'Some body copy here.' ),
			),
		);

		$out = ELPHMCP_Content_Extractor::from_elements( $elements );

		$this->assertSame( 'h1', $out['headings'][0]['tag'] );
		$this->assertSame( 'Hello World', $out['headings'][0]['text'] );
		$this->assertStringContainsString( 'Some body copy here.', $out['text'] );
	}

	public function test_from_elements_collects_classic_image_with_missing_alt(): void {
		$elements = array(
			array(
				'id'         => 'b1',
				'elType'     => 'widget',
				'widgetType' => 'image',
				'settings'   => array( 'image' => array( 'id' => 5, 'url' => 'http://x/y.jpg', 'alt' => '' ) ),
			),
		);
		$out = ELPHMCP_Content_Extractor::from_elements( $elements );
		$this->assertCount( 1, $out['images'] );
		$this->assertSame( '', $out['images'][0]['alt'] );
	}

	public function test_from_elements_collects_classic_link(): void {
		$elements = array(
			array(
				'id'       => 'c1',
				'elType'   => 'widget',
				'settings' => array( 'title' => 'Click here', 'link' => array( 'url' => 'http://x/' ) ),
			),
		);
		$out = ELPHMCP_Content_Extractor::from_elements( $elements );
		$this->assertCount( 1, $out['links'] );
		$this->assertSame( 'http://x/', $out['links'][0]['url'] );
		$this->assertSame( 'Click here', $out['links'][0]['text'] );
	}

	public function test_from_elements_walks_nested_children(): void {
		$elements = array(
			array(
				'id'       => 'root',
				'elType'   => 'container',
				'elements' => array(
					array(
						'id'         => 'nested',
						'elType'     => 'widget',
						'widgetType' => 'heading',
						'settings'   => array( 'title' => 'Nested Heading' ),
					),
				),
			),
		);
		$out = ELPHMCP_Content_Extractor::from_elements( $elements );
		$this->assertCount( 1, $out['headings'] );
		$this->assertSame( 'Nested Heading', $out['headings'][0]['text'] );
	}

	public function test_from_html_extracts_headings_images_and_links(): void {
		$html = '<h1>Title</h1><p>Body text.</p><img src="http://x/a.png" alt="A pic"><a href="http://x/">Home</a>';
		$out  = ELPHMCP_Content_Extractor::from_html( $html );

		$this->assertSame( 'h1', $out['headings'][0]['tag'] );
		$this->assertSame( 'Title', $out['headings'][0]['text'] );
		$this->assertSame( 'http://x/a.png', $out['images'][0]['url'] );
		$this->assertSame( 'A pic', $out['images'][0]['alt'] );
		$this->assertSame( 'http://x/', $out['links'][0]['url'] );
		$this->assertSame( 'Home', $out['links'][0]['text'] );
		$this->assertStringContainsString( 'Body text.', $out['text'] );
	}

	public function test_strip_removes_tags_and_collapses_whitespace(): void {
		$this->assertSame( 'Hello World', ELPHMCP_Content_Extractor::strip( "<p>Hello   \n\n World</p>" ) );
	}

	public function test_count_words(): void {
		$this->assertSame( 0, ELPHMCP_Content_Extractor::count_words( '' ) );
		$this->assertSame( 3, ELPHMCP_Content_Extractor::count_words( 'one two three' ) );
	}

	public function test_snippet_safe_truncates_on_word_boundary(): void {
		$text = str_repeat( 'word ', 40 ); // 200 chars.
		$cut  = ELPHMCP_Content_Extractor::snippet_safe( $text, 50 );
		$this->assertLessThanOrEqual( 51, strlen( $cut ) ); // +1 for the ellipsis char (multibyte).
		$this->assertStringEndsWith( '…', $cut );
		$this->assertStringNotContainsString( '  ', $cut );
	}

	public function test_snippet_safe_returns_short_text_unchanged(): void {
		$this->assertSame( 'short', ELPHMCP_Content_Extractor::snippet_safe( 'short', 50 ) );
	}
}
