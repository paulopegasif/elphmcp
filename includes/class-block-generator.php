<?php
/**
 * Compiles a structured block spec into a `block.json` metadata array and a
 * `render.php` server-render body. Called by `ELPHMCP_Block_Store`.
 *
 * The block ships with NO per-block editor script — every generated block
 * shares one hand-written, security-reviewed editor script
 * (`assets/js/sandbox-block-editor.js`, plugin-shipped, never AI-generated)
 * that renders generic Inspector controls from the block's own `attributes`
 * + `elphmcpControls` metadata and previews via core's `<ServerSideRender>`,
 * which calls back into `render.php` on the server. The AI-authored spec
 * only ever produces JSON attributes and the render tree below — same
 * "structured data in, escaped PHP out" contract as the widget generator.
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
class ELPHMCP_Block_Generator {

	/** Control type => Gutenberg attribute `type`. */
	const ATTRIBUTE_TYPES = array(
		'text'     => 'string',
		'textarea' => 'string',
		'wysiwyg'  => 'string',
		'url'      => 'string',
		'color'    => 'string',
		'number'   => 'number',
		'select'   => 'string',
		'switch'   => 'boolean',
		'image'    => 'object',
	);

	/**
	 * @param array  $spec       Block spec: { meta:{title,icon?,category?,keywords?}, controls:[...], render:[...] }.
	 * @param string $block_name Full block name, e.g. `elphmcp-custom/block-42` (caller-supplied, already unique).
	 * @return array|WP_Error Decoded block.json data on success.
	 */
	public static function generate_block_json( array $spec, string $block_name ) {
		$check = ELPHMCP_Sandbox_Template_Compiler::validate( $spec );
		if ( ! $check['valid'] ) {
			return new WP_Error( 'invalid_spec', implode( ' ', $check['errors'] ) );
		}
		if ( ! preg_match( '#^[a-z][a-z0-9-]*/[a-z][a-z0-9-]*$#', $block_name ) ) {
			return new WP_Error( 'invalid_block_name', __( 'Invalid generated block name.', 'elphmcp' ) );
		}

		$attributes = array();
		$controls_meta = array();
		foreach ( (array) $spec['controls'] as $control ) {
			$name = (string) $control['name'];
			$type = (string) $control['type'];

			$attr = array( 'type' => self::ATTRIBUTE_TYPES[ $type ] ?? 'string' );
			if ( 'image' === $type ) {
				$attr['default'] = array(
					'id'  => 0,
					'url' => '',
					'alt' => '',
				);
			} elseif ( 'switch' === $type ) {
				$attr['default'] = ! empty( $control['default'] );
			} elseif ( 'number' === $type ) {
				$attr['default'] = isset( $control['default'] ) ? (float) $control['default'] : 0;
			} else {
				$attr['default'] = isset( $control['default'] ) && is_string( $control['default'] ) ? $control['default'] : '';
			}
			$attributes[ $name ] = $attr;

			$controls_meta[] = array(
				'name'    => $name,
				'type'    => $type,
				'label'   => (string) ( $control['label'] ?? $name ),
				'options' => ( 'select' === $type && ! empty( $control['options'] ) && is_array( $control['options'] ) ) ? $control['options'] : null,
			);
		}

		$title    = isset( $spec['meta']['title'] ) ? (string) $spec['meta']['title'] : 'Custom Block';
		$icon     = isset( $spec['meta']['icon'] ) && is_string( $spec['meta']['icon'] ) ? $spec['meta']['icon'] : 'block-default';
		$category = isset( $spec['meta']['category'] ) && is_string( $spec['meta']['category'] ) ? $spec['meta']['category'] : 'elphmcp-custom';
		$keywords = array();
		if ( ! empty( $spec['meta']['keywords'] ) && is_array( $spec['meta']['keywords'] ) ) {
			foreach ( $spec['meta']['keywords'] as $k ) {
				if ( is_string( $k ) ) {
					$keywords[] = $k;
				}
			}
		}

		return array(
			'apiVersion'      => 3,
			'name'            => $block_name,
			'title'           => $title,
			'category'        => $category,
			'icon'            => $icon,
			'keywords'        => $keywords,
			'description'     => __( 'A custom block compiled by ELPHMCP from an AI-authored spec.', 'elphmcp' ),
			'attributes'      => $attributes,
			// Custom, non-standard key: read by the shared editor script to know
			// which generic Inspector control to render per attribute. Ignored
			// by WordPress core, which only validates known block.json keys
			// loosely — harmless to carry.
			'elphmcpControls' => $controls_meta,
			'render'          => 'file:./render.php',
			'supports'        => array(
				'html'   => false,
				'anchor' => true,
			),
		);
	}

	/**
	 * @param array $spec Block spec (same shape as generate_block_json()).
	 * @return string|WP_Error PHP source for render.php on success.
	 */
	public static function generate_render_php( array $spec ) {
		$check = ELPHMCP_Sandbox_Template_Compiler::validate( $spec );
		if ( ! $check['valid'] ) {
			return new WP_Error( 'invalid_spec', implode( ' ', $check['errors'] ) );
		}

		$controls_by_name = ELPHMCP_Sandbox_Template_Compiler::controls_by_name( (array) $spec['controls'] );
		$lit              = static function ( string $s ): string {
			return ELPHMCP_Sandbox_Template_Compiler::literal( $s );
		};

		$body = ELPHMCP_Sandbox_Template_Compiler::compile_render_php(
			(array) $spec['render'],
			$controls_by_name,
			static function ( string $name, string $type ) use ( $lit ) {
				if ( 'image_url' === $type ) {
					return "( \$attributes[ {$lit( $name )} ]['url'] ?? '' )";
				}
				if ( 'image_alt' === $type ) {
					return "( \$attributes[ {$lit( $name )} ]['alt'] ?? '' )";
				}
				return "( \$attributes[ {$lit( $name )} ] ?? '' )";
			}
		);

		// WordPress requires render.php to ECHO its output (it wraps the include
		// in its own ob_start()/require()/ob_get_clean() and ignores any return
		// value) — see the "must echo, not return" trap noted for this feature.
		$php = "<?php\n"
			. "// ELPHMCP generated block render. Do not edit: edits are ignored and fail the integrity check.\n"
			. "// \$attributes and \$block_wrapper are supplied by WordPress's block render pipeline.\n"
			. "if ( ! defined( 'ABSPATH' ) ) { exit; }\n\n"
			. "echo '<div ' . get_block_wrapper_attributes() . '>';\n"
			. $body
			. "echo '</div>';\n";

		if ( false === token_get_all( $php, TOKEN_PARSE ) ) {
			return new WP_Error( 'compile_failed', __( 'Generated block render.php failed to parse.', 'elphmcp' ) );
		}

		return $php;
	}
}
