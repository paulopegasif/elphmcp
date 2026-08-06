<?php
/**
 * Compiles a structured widget spec into a real `\Elementor\Widget_Base`
 * subclass's PHP source. Called by `ELPHMCP_Widget_Store::write_widget()`
 * (an existing free-tree call site whose contract this class satisfies).
 *
 * @package ELPHMCP
 * @since   3.9.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @since 3.9.0
 */
class ELPHMCP_Widget_Generator {

	/**
	 * @param array  $spec        Widget spec: { meta:{title,icon?,keywords?}, controls:[...], render:[...] }.
	 * @param string $class_name  Generated class name (caller-supplied, already unique).
	 * @param string $widget_name Elementor widget name/slug (caller-supplied, already unique).
	 * @param array  $handles     { style_handle?: string, script_handle?: string }.
	 * @return string|WP_Error PHP source on success.
	 */
	public static function generate( array $spec, string $class_name, string $widget_name, array $handles = array() ) {
		$check = ELPHMCP_Sandbox_Template_Compiler::validate( $spec );
		if ( ! $check['valid'] ) {
			return new WP_Error( 'invalid_spec', implode( ' ', $check['errors'] ) );
		}
		if ( ! preg_match( '/^[A-Za-z_][A-Za-z0-9_]*$/', $class_name ) ) {
			return new WP_Error( 'invalid_class_name', __( 'Invalid generated class name.', 'elphmcp' ) );
		}

		$controls         = (array) $spec['controls'];
		$controls_by_name = ELPHMCP_Sandbox_Template_Compiler::controls_by_name( $controls );
		$title            = isset( $spec['meta']['title'] ) ? (string) $spec['meta']['title'] : 'Custom Widget';
		$icon             = isset( $spec['meta']['icon'] ) && is_string( $spec['meta']['icon'] ) ? $spec['meta']['icon'] : 'eicon-code';
		$keywords         = array();
		if ( ! empty( $spec['meta']['keywords'] ) && is_array( $spec['meta']['keywords'] ) ) {
			foreach ( $spec['meta']['keywords'] as $k ) {
				if ( is_string( $k ) ) {
					$keywords[] = $k;
				}
			}
		}

		$lit = static function ( string $s ): string {
			return ELPHMCP_Sandbox_Template_Compiler::literal( $s );
		};

		$controls_php = self::compile_controls( $controls );
		$render_php   = ELPHMCP_Sandbox_Template_Compiler::compile_render_php(
			(array) $spec['render'],
			$controls_by_name,
			static function ( string $name, string $type ) use ( $lit ) {
				if ( 'image_url' === $type ) {
					return "( \$this->get_settings_for_display( {$lit( $name )} )['url'] ?? '' )";
				}
				if ( 'image_alt' === $type ) {
					return "( \$this->get_settings_for_display( {$lit( $name )} )['alt'] ?? '' )";
				}
				return "\$this->get_settings_for_display( {$lit( $name )} )";
			}
		);

		$keywords_php = self::php_array_of_strings( $keywords );
		$style_dep    = ! empty( $handles['style_handle'] ) ? self::php_array_of_strings( array( (string) $handles['style_handle'] ) ) : 'array()';
		$script_dep   = ! empty( $handles['script_handle'] ) ? self::php_array_of_strings( array( (string) $handles['script_handle'] ) ) : 'array()';

		$php = "<?php\n"
			. "// ELPHMCP generated widget. Do not edit: edits are ignored and fail the integrity check.\n"
			. "// Compiled from a structured spec — see the widget's \"View spec\" panel in ELPHMCP > Sandbox.\n"
			. "if ( ! defined( 'ABSPATH' ) ) { exit; }\n\n"
			. "if ( ! class_exists( '{$class_name}' ) ) {\n"
			. "class {$class_name} extends \\Elementor\\Widget_Base {\n\n"
			. "\tpublic function get_name() {\n\t\treturn {$lit( $widget_name )};\n\t}\n\n"
			. "\tpublic function get_title() {\n\t\treturn {$lit( $title )};\n\t}\n\n"
			. "\tpublic function get_icon() {\n\t\treturn {$lit( $icon )};\n\t}\n\n"
			. "\tpublic function get_categories() {\n\t\treturn array( 'elphmcp-custom' );\n\t}\n\n"
			. "\tpublic function get_keywords() {\n\t\treturn {$keywords_php};\n\t}\n\n"
			. "\tpublic function get_style_depends() {\n\t\treturn {$style_dep};\n\t}\n\n"
			. "\tpublic function get_script_depends() {\n\t\treturn {$script_dep};\n\t}\n\n"
			. "\tprotected function register_controls() {\n{$controls_php}\t}\n\n"
			. "\tprotected function render() {\n{$render_php}\t}\n"
			. "}\n"
			. "}\n";

		// Final guard: the compiled file must itself parse before it is ever
		// written to disk.
		if ( false === token_get_all( $php, TOKEN_PARSE ) ) {
			return new WP_Error( 'compile_failed', __( 'Generated widget PHP failed to parse.', 'elphmcp' ) );
		}

		return $php;
	}

	/**
	 * Compiles the register_controls() body: one add_control() call per
	 * spec control, mapped to \Elementor\Controls_Manager constants.
	 *
	 * @param array $controls Control spec list.
	 * @return string PHP statements.
	 */
	private static function compile_controls( array $controls ): string {
		$lit = static function ( string $s ): string {
			return ELPHMCP_Sandbox_Template_Compiler::literal( $s );
		};

		$out = "\t\t\$this->start_controls_section( '_section_content', array( 'label' => 'Content' ) );\n\n";

		foreach ( $controls as $control ) {
			$name  = (string) $control['name'];
			$type  = (string) $control['type'];
			$label = (string) $control['label'];
			$et    = ELPHMCP_Sandbox_Template_Compiler::CONTROL_TYPES[ $type ]['elementor'] ?? 'TEXT';

			$args = "array(\n\t\t\t\t'label' => {$lit( $label )},\n\t\t\t\t'type'  => \\Elementor\\Controls_Manager::{$et},\n";

			if ( isset( $control['default'] ) ) {
				if ( 'switch' === $type ) {
					$args .= "\t\t\t\t'default' => " . ( ! empty( $control['default'] ) ? "'yes'" : "''" ) . ",\n";
				} elseif ( 'number' === $type ) {
					$args .= "\t\t\t\t'default' => " . (float) $control['default'] . ",\n";
				} elseif ( is_string( $control['default'] ) ) {
					$args .= "\t\t\t\t'default' => {$lit( (string) $control['default'] )},\n";
				}
			}
			if ( 'select' === $type && ! empty( $control['options'] ) && is_array( $control['options'] ) ) {
				$args .= "\t\t\t\t'options' => array(\n";
				foreach ( $control['options'] as $opt_key => $opt_label ) {
					$args .= "\t\t\t\t\t{$lit( (string) $opt_key )} => {$lit( (string) $opt_label )},\n";
				}
				$args .= "\t\t\t\t),\n";
			}
			if ( 'switch' === $type ) {
				$args .= "\t\t\t\t'label_on'  => 'On',\n\t\t\t\t'label_off' => 'Off',\n\t\t\t\t'return_value' => 'yes',\n";
			}
			if ( ! empty( $control['placeholder'] ) && is_string( $control['placeholder'] ) ) {
				$args .= "\t\t\t\t'placeholder' => {$lit( (string) $control['placeholder'] )},\n";
			}
			$args .= "\t\t\t)";

			$out .= "\t\t\$this->add_control( {$lit( $name )}, {$args} );\n\n";
		}

		$out .= "\t\t\$this->end_controls_section();\n\n";

		return $out;
	}

	/**
	 * @param string[] $strings Strings.
	 * @return string PHP source for an array( 'a', 'b' ) literal.
	 */
	private static function php_array_of_strings( array $strings ): string {
		if ( empty( $strings ) ) {
			return 'array()';
		}
		$parts = array_map( array( 'ELPHMCP_Sandbox_Template_Compiler', 'literal' ), $strings );
		return 'array( ' . implode( ', ', $parts ) . ' )';
	}
}
