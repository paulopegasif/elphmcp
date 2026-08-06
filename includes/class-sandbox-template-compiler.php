<?php
/**
 * Shared spec validation + PHP code assembly for the Widget and Block
 * generators.
 *
 * The security contract (stated in the Sandbox admin UI copy, and load-bearing
 * for everything below): the AI supplies a STRUCTURED SPEC — a list of typed
 * controls and a declarative render tree — never raw PHP or raw HTML. This
 * compiler is the only place that turns spec data into PHP source, and it does
 * so by emitting calls to WordPress's own escaping functions chosen from the
 * control's declared type, never by interpolating spec strings into PHP
 * syntax positions. A render tree can only reference tags from a fixed
 * allowlist and controls that were actually declared; nothing here evaluates,
 * includes, or otherwise executes anything the spec contains.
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
class ELPHMCP_Sandbox_Template_Compiler {

	/**
	 * Supported control types => { escape: WP escaping function name or null
	 * for non-string-rendered types, elementor: the Elementor \Controls_Manager
	 * constant name for widget generation }.
	 */
	const CONTROL_TYPES = array(
		'text'     => array( 'escape' => 'esc_html', 'elementor' => 'TEXT' ),
		'textarea' => array( 'escape' => 'esc_html', 'elementor' => 'TEXTAREA' ),
		'wysiwyg'  => array( 'escape' => 'wp_kses_post', 'elementor' => 'WYSIWYG' ),
		'url'      => array( 'escape' => 'esc_url', 'elementor' => 'URL' ),
		'image'    => array( 'escape' => null, 'elementor' => 'MEDIA' ),
		'color'    => array( 'escape' => 'esc_attr', 'elementor' => 'COLOR' ),
		'number'   => array( 'escape' => 'esc_html', 'elementor' => 'NUMBER' ),
		'select'   => array( 'escape' => 'esc_html', 'elementor' => 'SELECT' ),
		'switch'   => array( 'escape' => null, 'elementor' => 'SWITCHER' ),
	);

	/** Render-tree tags allowed to appear in a compiled template. */
	const ALLOWED_TAGS = array( 'div', 'span', 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'a', 'img', 'button', 'ul', 'ol', 'li' );

	/** Void tags — never receive children/content. */
	const VOID_TAGS = array( 'img' );

	/**
	 * Validates a widget/block spec's `controls` + `render` shape. Does not
	 * check business-specific fields (title, icon, ...) — callers validate
	 * those themselves since widgets and blocks differ there.
	 *
	 * @param array $spec Spec array with `controls` and `render` keys.
	 * @return array{valid:bool,errors:string[]}
	 */
	public static function validate( array $spec ): array {
		$errors   = array();
		$controls = is_array( $spec['controls'] ?? null ) ? $spec['controls'] : array();
		$names    = array();

		if ( empty( $controls ) ) {
			$errors[] = 'spec.controls must be a non-empty array.';
		}

		foreach ( $controls as $i => $control ) {
			if ( ! is_array( $control ) ) {
				$errors[] = "controls[{$i}] must be an object.";
				continue;
			}
			$name = isset( $control['name'] ) ? (string) $control['name'] : '';
			$type = isset( $control['type'] ) ? (string) $control['type'] : '';
			if ( '' === $name || ! preg_match( '/^[a-z][a-z0-9_]{0,63}$/', $name ) ) {
				$errors[] = "controls[{$i}].name must be a lowercase snake_case identifier.";
			} elseif ( in_array( $name, $names, true ) ) {
				$errors[] = "controls[{$i}].name '{$name}' is duplicated.";
			} else {
				$names[] = $name;
			}
			if ( ! isset( self::CONTROL_TYPES[ $type ] ) ) {
				$errors[] = "controls[{$i}].type '{$type}' is not supported. Allowed: " . implode( ', ', array_keys( self::CONTROL_TYPES ) ) . '.';
			}
			if ( empty( $control['label'] ) ) {
				$errors[] = "controls[{$i}].label is required.";
			}
			if ( 'select' === $type && empty( $control['options'] ) ) {
				$errors[] = "controls[{$i}] of type select requires a non-empty options map.";
			}
		}

		$render = is_array( $spec['render'] ?? null ) ? $spec['render'] : array();
		if ( empty( $render ) ) {
			$errors[] = 'spec.render must be a non-empty array of render nodes.';
		}
		self::validate_render_nodes( $render, self::controls_by_name( $controls ), $errors, 'render' );

		return array(
			'valid'  => empty( $errors ),
			'errors' => $errors,
		);
	}

	/**
	 * @param array                $nodes         Render tree nodes at this level.
	 * @param array<string,array>  $controls_by_name Declared controls, keyed by name.
	 * @param string[]             $errors        Accumulator (by reference).
	 * @param string               $path          Human path for error messages.
	 */
	private static function validate_render_nodes( array $nodes, array $controls_by_name, array &$errors, string $path ): void {
		foreach ( $nodes as $i => $node ) {
			$p = "{$path}[{$i}]";
			if ( ! is_array( $node ) ) {
				$errors[] = "{$p} must be an object.";
				continue;
			}
			if ( isset( $node['text'] ) ) {
				continue; // Literal text node — nothing further to validate.
			}
			$tag = isset( $node['tag'] ) ? (string) $node['tag'] : '';
			if ( ! in_array( $tag, self::ALLOWED_TAGS, true ) ) {
				$errors[] = "{$p}.tag '{$tag}' is not allowed. Allowed: " . implode( ', ', self::ALLOWED_TAGS ) . '.';
			}
			if ( isset( $node['control'] ) && ! isset( $controls_by_name[ (string) $node['control'] ] ) ) {
				$errors[] = "{$p}.control '{$node['control']}' does not match any declared control name.";
			}
			if ( 'img' === $tag ) {
				$img_type = $controls_by_name[ (string) ( $node['control'] ?? '' ) ]['type'] ?? '';
				if ( 'image' !== $img_type ) {
					$errors[] = "{$p} of tag 'img' must set control to a control of type image.";
				}
			}
			if ( in_array( $tag, self::VOID_TAGS, true ) && ! empty( $node['children'] ) ) {
				$errors[] = "{$p}.tag '{$tag}' cannot have children.";
			}
			if ( ! empty( $node['children'] ) && is_array( $node['children'] ) ) {
				self::validate_render_nodes( $node['children'], $controls_by_name, $errors, "{$p}.children" );
			}
		}
	}

	/**
	 * Emits a PHP-safe string literal via var_export — the only mechanism
	 * this compiler uses to place spec-supplied strings into generated PHP,
	 * so a spec value can never break out of a string context.
	 *
	 * @param string $value Value.
	 * @return string PHP source for a string literal.
	 */
	public static function literal( string $value ): string {
		return var_export( $value, true );
	}

	/**
	 * Compiles a render tree into a PHP statement list that `echo`s the
	 * markup, escaping every control-sourced value per its declared type.
	 *
	 * @param array    $nodes         Render tree.
	 * @param array    $controls_by_name Control name => control spec (for type lookup).
	 * @param callable $value_expr    fn(string $control_name, string $type): string — PHP
	 *                                expression (source, not value) that reads the control's
	 *                                current value in the generated context (widget settings
	 *                                array vs. block attributes array).
	 * @return string PHP statements (no enclosing braces).
	 */
	public static function compile_render_php( array $nodes, array $controls_by_name, callable $value_expr ): string {
		$out = '';
		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}
			if ( isset( $node['text'] ) ) {
				$out .= 'echo esc_html( ' . self::literal( (string) $node['text'] ) . " );\n";
				continue;
			}

			$tag   = (string) ( $node['tag'] ?? 'div' );
			$class = isset( $node['class'] ) ? preg_replace( '/[^a-zA-Z0-9_\- ]/', '', (string) $node['class'] ) : '';
			$open  = '<' . $tag;
			if ( '' !== $class ) {
				$open .= ' class="' . esc_attr( $class ) . '"';
			}

			if ( 'img' === $tag ) {
				$control = isset( $node['control'] ) ? (string) $node['control'] : '';
				$type    = $controls_by_name[ $control ]['type'] ?? '';
				if ( 'image' !== $type ) {
					continue; // Validated upstream; defensive no-op if reached anyway.
				}
				$src_expr = call_user_func( $value_expr, $control, 'image_url' );
				$alt_expr = call_user_func( $value_expr, $control, 'image_alt' );
				$out     .= 'echo ' . self::literal( $open . ' src="' ) . " . esc_url( {$src_expr} ) . " . self::literal( '" alt="' ) . " . esc_attr( {$alt_expr} ) . " . self::literal( '" />' ) . ";\n";
				continue;
			}

			$out .= 'echo ' . self::literal( $open . '>' ) . ";\n";

			if ( isset( $node['control'] ) ) {
				$control = (string) $node['control'];
				$type    = $controls_by_name[ $control ]['type'] ?? 'text';
				$escape  = self::CONTROL_TYPES[ $type ]['escape'] ?? 'esc_html';
				$expr    = call_user_func( $value_expr, $control, $type );
				$out    .= "echo {$escape}( {$expr} );\n";
			} elseif ( ! empty( $node['children'] ) && is_array( $node['children'] ) ) {
				$out .= self::compile_render_php( $node['children'], $controls_by_name, $value_expr );
			}

			if ( ! in_array( $tag, self::VOID_TAGS, true ) ) {
				$out .= 'echo ' . self::literal( '</' . $tag . '>' ) . ";\n";
			}
		}
		return $out;
	}

	/**
	 * Index a control list by name for compile_render_php()'s type lookups.
	 *
	 * @param array $controls Control spec list.
	 * @return array<string,array>
	 */
	public static function controls_by_name( array $controls ): array {
		$out = array();
		foreach ( $controls as $control ) {
			if ( is_array( $control ) && isset( $control['name'] ) ) {
				$out[ (string) $control['name'] ] = $control;
			}
		}
		return $out;
	}
}
