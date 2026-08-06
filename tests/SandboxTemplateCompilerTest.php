<?php
/**
 * ELPHMCP_Sandbox_Template_Compiler — spec validation and render-tree-to-PHP
 * compilation. The security-critical class: every assertion here is really
 * checking "does spec data ever land somewhere other than inside an
 * esc_*()/wp_kses_post() call or a var_export() string literal."
 */

use PHPUnit\Framework\TestCase;

final class SandboxTemplateCompilerTest extends TestCase {

	private function valid_spec(): array {
		return array(
			'controls' => array(
				array( 'name' => 'title_text', 'type' => 'text', 'label' => 'Title', 'default' => 'Hello' ),
			),
			'render' => array(
				array( 'tag' => 'div', 'class' => 'box', 'children' => array(
					array( 'tag' => 'h2', 'control' => 'title_text' ),
				) ),
			),
		);
	}

	public function test_valid_spec_passes(): void {
		$out = ELPHMCP_Sandbox_Template_Compiler::validate( $this->valid_spec() );
		$this->assertTrue( $out['valid'] );
		$this->assertSame( array(), $out['errors'] );
	}

	public function test_rejects_empty_controls(): void {
		$spec = $this->valid_spec();
		$spec['controls'] = array();
		$out = ELPHMCP_Sandbox_Template_Compiler::validate( $spec );
		$this->assertFalse( $out['valid'] );
	}

	public function test_rejects_unknown_control_type(): void {
		$spec = $this->valid_spec();
		$spec['controls'][0]['type'] = 'raw_php'; // Not in the allowlist.
		$out = ELPHMCP_Sandbox_Template_Compiler::validate( $spec );
		$this->assertFalse( $out['valid'] );
		$this->assertStringContainsString( 'not supported', implode( ' ', $out['errors'] ) );
	}

	public function test_rejects_duplicate_control_names(): void {
		$spec = $this->valid_spec();
		$spec['controls'][] = array( 'name' => 'title_text', 'type' => 'text', 'label' => 'Dup' );
		$out = ELPHMCP_Sandbox_Template_Compiler::validate( $spec );
		$this->assertFalse( $out['valid'] );
		$this->assertStringContainsString( 'duplicated', implode( ' ', $out['errors'] ) );
	}

	public function test_rejects_disallowed_render_tag(): void {
		$spec = $this->valid_spec();
		$spec['render'][0]['children'][0]['tag'] = 'script';
		$out = ELPHMCP_Sandbox_Template_Compiler::validate( $spec );
		$this->assertFalse( $out['valid'] );
		$this->assertStringContainsString( 'not allowed', implode( ' ', $out['errors'] ) );
	}

	public function test_rejects_render_node_referencing_unknown_control(): void {
		$spec = $this->valid_spec();
		$spec['render'][0]['children'][0]['control'] = 'does_not_exist';
		$out = ELPHMCP_Sandbox_Template_Compiler::validate( $spec );
		$this->assertFalse( $out['valid'] );
		$this->assertStringContainsString( 'does not match any declared control', implode( ' ', $out['errors'] ) );
	}

	public function test_rejects_img_without_image_control(): void {
		$spec = $this->valid_spec();
		$spec['render'][] = array( 'tag' => 'img' );
		$out = ELPHMCP_Sandbox_Template_Compiler::validate( $spec );
		$this->assertFalse( $out['valid'] );
	}

	public function test_rejects_children_on_void_tag(): void {
		$spec = $this->valid_spec();
		$spec['controls'][] = array( 'name' => 'photo', 'type' => 'image', 'label' => 'Photo' );
		$spec['render'][]   = array( 'tag' => 'img', 'control' => 'photo', 'children' => array( array( 'text' => 'nope' ) ) );
		$out = ELPHMCP_Sandbox_Template_Compiler::validate( $spec );
		$this->assertFalse( $out['valid'] );
		$this->assertStringContainsString( 'cannot have children', implode( ' ', $out['errors'] ) );
	}

	public function test_select_requires_options(): void {
		$spec = $this->valid_spec();
		$spec['controls'][] = array( 'name' => 'align', 'type' => 'select', 'label' => 'Align' );
		$out = ELPHMCP_Sandbox_Template_Compiler::validate( $spec );
		$this->assertFalse( $out['valid'] );
	}

	public function test_literal_escapes_a_php_breakout_attempt_via_var_export(): void {
		$hostile = "'; system('rm -rf /'); //";
		$php     = ELPHMCP_Sandbox_Template_Compiler::literal( $hostile );
		// var_export must produce a self-contained, escaped string literal —
		// evaluating it must yield the exact original string back, never execute.
		$value = eval( 'return ' . $php . ';' );
		$this->assertSame( $hostile, $value );
	}

	public function test_compile_render_php_never_emits_raw_control_value_unescaped(): void {
		$controls_by_name = ELPHMCP_Sandbox_Template_Compiler::controls_by_name( array(
			array( 'name' => 'body', 'type' => 'wysiwyg', 'label' => 'Body' ),
		) );
		$php = ELPHMCP_Sandbox_Template_Compiler::compile_render_php(
			array( array( 'tag' => 'div', 'control' => 'body' ) ),
			$controls_by_name,
			static function ( string $name, string $type ): string {
				return "\$settings['{$name}']";
			}
		);
		// The wysiwyg control must be wrapped in wp_kses_post(), never echoed bare.
		$this->assertStringContainsString( "wp_kses_post( \$settings['body'] )", $php );
		$this->assertStringNotContainsString( "echo \$settings['body'];", $php );
	}

	public function test_compiled_render_php_is_syntactically_valid_inside_a_function(): void {
		$controls_by_name = ELPHMCP_Sandbox_Template_Compiler::controls_by_name( array(
			array( 'name' => 'title_text', 'type' => 'text', 'label' => 'Title' ),
		) );
		$body = ELPHMCP_Sandbox_Template_Compiler::compile_render_php(
			$this->valid_spec()['render'],
			$controls_by_name,
			static function ( string $name ): string {
				return "\$settings['{$name}']";
			}
		);
		$wrapped = "<?php\nfunction elphmcp_test_render( \$settings ) {\n{$body}}\n";
		$this->assertNotFalse( token_get_all( $wrapped, TOKEN_PARSE ) );
	}
}
