<?php
/**
 * ELPHMCP_Widget_Generator — compiles a spec into Widget_Base PHP source.
 * Elementor itself isn't loaded in this harness, so these tests check the
 * emitted PHP structurally (parses, contains the expected calls) rather
 * than by instantiating the class.
 */

use PHPUnit\Framework\TestCase;

final class WidgetGeneratorTest extends TestCase {

	private function spec(): array {
		return array(
			'meta'     => array( 'title' => 'My Widget', 'icon' => 'eicon-star', 'keywords' => array( 'hero' ) ),
			'controls' => array(
				array( 'name' => 'heading', 'type' => 'text', 'label' => 'Heading', 'default' => 'Hi' ),
				array( 'name' => 'featured', 'type' => 'switch', 'label' => 'Featured', 'default' => true ),
			),
			'render'   => array(
				array( 'tag' => 'div', 'class' => 'my-widget', 'children' => array(
					array( 'tag' => 'h2', 'control' => 'heading' ),
				) ),
			),
		);
	}

	public function test_generates_parseable_php(): void {
		$php = ELPHMCP_Widget_Generator::generate( $this->spec(), 'ELPHMCP_Widget_99', 'elphmcp_custom_99' );
		$this->assertIsString( $php );
		$this->assertNotFalse( token_get_all( $php, TOKEN_PARSE ) );
	}

	public function test_generated_class_extends_widget_base_and_names_are_embedded(): void {
		$php = ELPHMCP_Widget_Generator::generate( $this->spec(), 'ELPHMCP_Widget_99', 'elphmcp_custom_99' );
		$this->assertStringContainsString( 'class ELPHMCP_Widget_99 extends \\Elementor\\Widget_Base', $php );
		$this->assertStringContainsString( "return 'elphmcp_custom_99';", $php );
		$this->assertStringContainsString( "return 'My Widget';", $php );
		$this->assertStringContainsString( "return 'eicon-star';", $php );
	}

	public function test_text_control_is_escaped_with_esc_html_in_render(): void {
		$php = ELPHMCP_Widget_Generator::generate( $this->spec(), 'ELPHMCP_Widget_99', 'elphmcp_custom_99' );
		$this->assertMatchesRegularExpression( "/esc_html\\( \\\$this->get_settings_for_display\\( 'heading' \\) \\)/", $php );
	}

	public function test_switch_control_default_becomes_yes_string(): void {
		$php = ELPHMCP_Widget_Generator::generate( $this->spec(), 'ELPHMCP_Widget_99', 'elphmcp_custom_99' );
		$this->assertStringContainsString( "'default' => 'yes'", $php );
	}

	public function test_style_and_script_dependency_arrays_are_embedded(): void {
		$php = ELPHMCP_Widget_Generator::generate( $this->spec(), 'ELPHMCP_Widget_99', 'elphmcp_custom_99', array(
			'style_handle'  => 'elphmcp-widget-99-style',
			'script_handle' => 'elphmcp-widget-99-script',
		) );
		$this->assertStringContainsString( "array( 'elphmcp-widget-99-style' )", $php );
		$this->assertStringContainsString( "array( 'elphmcp-widget-99-script' )", $php );
	}

	public function test_rejects_invalid_spec(): void {
		$out = ELPHMCP_Widget_Generator::generate( array( 'controls' => array(), 'render' => array() ), 'ELPHMCP_Widget_1', 'x' );
		$this->assertInstanceOf( WP_Error::class, $out );
		$this->assertSame( 'invalid_spec', $out->get_error_code() );
	}

	public function test_rejects_invalid_class_name(): void {
		$out = ELPHMCP_Widget_Generator::generate( $this->spec(), '1; system("x")', 'x' );
		$this->assertInstanceOf( WP_Error::class, $out );
		$this->assertSame( 'invalid_class_name', $out->get_error_code() );
	}

	public function test_hostile_control_name_cannot_break_out_of_generated_php(): void {
		$spec = $this->spec();
		// A hostile "name" would already be rejected by validate() for failing the
		// snake_case pattern — confirm that rejection actually happens rather than
		// silently compiling something dangerous.
		$spec['controls'][0]['name'] = "x'); system('rm -rf /'); //";
		$out = ELPHMCP_Widget_Generator::generate( $spec, 'ELPHMCP_Widget_1', 'x' );
		$this->assertInstanceOf( WP_Error::class, $out );
	}
}
