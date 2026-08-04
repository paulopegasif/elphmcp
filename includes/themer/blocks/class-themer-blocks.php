<?php
/**
 * Themer dynamic Gutenberg blocks.
 *
 * Registers server-rendered blocks (`elphmcp/post-title`, `elphmcp/archive-loop`, …)
 * that output dynamic content via ELPHMCP_Themer_Dynamic against the current
 * main query. Blocks carry native `supports` (align/color/typography/spacing/
 * border) so the editor's own controls handle styling; each block's own
 * attributes (tag, columns, which meta items, …) get an inline InspectorControls
 * panel from assets/js/themer-blocks.js (no build step). A `ServerSideRender`
 * preview shows real output in the editor.
 *
 * Registration uses the canonical `editor_script` pattern: one script owns the
 * client-side registerBlockType (edit/save); attributes + supports + per-block
 * controls are localized from PHP so nothing is hand-duplicated.
 *
 * @package ELPHMCP
 * @since   3.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @since 3.1.0
 */
class ELPHMCP_Themer_Blocks {

	const CATEGORY = 'elphmcp-themer';
	const SCRIPT   = 'elphmcp-themer-blocks';
	const STYLE    = 'elphmcp-themer-blocks';

	/** Register blocks, the block category, and editor assets. */
	public function init(): void {
		add_filter( 'block_categories_all', array( $this, 'register_category' ), 10, 1 );
		// The module boots on init:5, so init has already started — register now;
		// otherwise defer to init.
		if ( did_action( 'init' ) ) {
			$this->register_blocks();
		} else {
			add_action( 'init', array( $this, 'register_blocks' ) );
		}
	}

	/**
	 * Add an "ELPHMCP Themer" block category.
	 *
	 * @param array $categories Existing categories.
	 * @return array
	 */
	public function register_category( $categories ) {
		foreach ( (array) $categories as $cat ) {
			if ( isset( $cat['slug'] ) && self::CATEGORY === $cat['slug'] ) {
				return $categories;
			}
		}
		array_unshift(
			$categories,
			array(
				'slug'  => self::CATEGORY,
				'title' => __( 'ELPHMCP Themer', 'elphmcp' ),
				'icon'  => null,
			)
		);
		return $categories;
	}

	/**
	 * The block config: title, dashicon, attributes, supports, and the editor
	 * control descriptors, per block. Single source of truth for both PHP
	 * registration and the localized editor config.
	 *
	 * @return array
	 */
	public static function blocks(): array {
		$tags          = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' );
		$text_supports = array(
			'align'                => array( 'wide', 'full' ),
			'color'                => array( 'text' => true, 'background' => true, 'link' => true, 'gradients' => true ),
			'spacing'              => array( 'margin' => true, 'padding' => true ),
			'typography'           => array(
				'fontSize'                     => true,
				'lineHeight'                   => true,
				'__experimentalFontFamily'     => true,
				'__experimentalFontWeight'     => true,
				'__experimentalFontStyle'      => true,
				'__experimentalTextTransform'  => true,
				'__experimentalLetterSpacing'  => true,
				'__experimentalTextDecoration' => true,
			),
			'__experimentalBorder' => array( 'color' => true, 'radius' => true, 'style' => true, 'width' => true ),
		);
		$box_supports = array(
			'align'                => array( 'wide', 'full' ),
			'color'                => array( 'text' => true, 'background' => true, 'link' => true, 'gradients' => true ),
			'spacing'              => array( 'margin' => true, 'padding' => true, 'blockGap' => true ),
			'typography'           => array( 'fontSize' => true, 'lineHeight' => true ),
			'__experimentalBorder' => array( 'color' => true, 'radius' => true, 'style' => true, 'width' => true ),
		);

		$tag_ctrl = array( 'key' => 'tag', 'type' => 'select', 'label' => __( 'HTML tag', 'elphmcp' ), 'options' => $tags );

		return array(
			'post-title'    => array(
				'title'      => __( 'Post/Page Title', 'elphmcp' ),
				'icon'       => 'heading',
				'supports'   => $text_supports,
				'attributes' => array( 'tag' => array( 'type' => 'string', 'default' => 'h1' ), 'link' => array( 'type' => 'boolean', 'default' => false ) ),
				'controls'   => array( $tag_ctrl, array( 'key' => 'link', 'type' => 'toggle', 'label' => __( 'Link to post', 'elphmcp' ) ) ),
			),
			'archive-title' => array(
				'title'      => __( 'Archive Title', 'elphmcp' ),
				'icon'       => 'archive',
				'supports'   => $text_supports,
				'attributes' => array( 'tag' => array( 'type' => 'string', 'default' => 'h1' ), 'showPrefix' => array( 'type' => 'boolean', 'default' => false ) ),
				'controls'   => array( $tag_ctrl, array( 'key' => 'showPrefix', 'type' => 'toggle', 'label' => __( 'Show "Category:" prefix', 'elphmcp' ) ) ),
			),
			'breadcrumbs'   => array(
				'title'      => __( 'Breadcrumbs', 'elphmcp' ),
				'icon'       => 'admin-links',
				'supports'   => $text_supports,
				'attributes' => array( 'separator' => array( 'type' => 'string', 'default' => '/' ), 'homeLabel' => array( 'type' => 'string', 'default' => '' ) ),
				'controls'   => array(
					array( 'key' => 'separator', 'type' => 'text', 'label' => __( 'Separator', 'elphmcp' ) ),
					array( 'key' => 'homeLabel', 'type' => 'text', 'label' => __( 'Home label', 'elphmcp' ) ),
				),
			),
			'post-meta'     => array(
				'title'      => __( 'Post Meta', 'elphmcp' ),
				'icon'       => 'list-view',
				'supports'   => $text_supports,
				'attributes' => array(
					'showDate'       => array( 'type' => 'boolean', 'default' => true ),
					'showAuthor'     => array( 'type' => 'boolean', 'default' => true ),
					'showCategories' => array( 'type' => 'boolean', 'default' => true ),
					'showTags'       => array( 'type' => 'boolean', 'default' => false ),
					'showComments'   => array( 'type' => 'boolean', 'default' => false ),
				),
				'controls'   => array(
					array( 'key' => 'showDate', 'type' => 'toggle', 'label' => __( 'Date', 'elphmcp' ) ),
					array( 'key' => 'showAuthor', 'type' => 'toggle', 'label' => __( 'Author', 'elphmcp' ) ),
					array( 'key' => 'showCategories', 'type' => 'toggle', 'label' => __( 'Categories', 'elphmcp' ) ),
					array( 'key' => 'showTags', 'type' => 'toggle', 'label' => __( 'Tags', 'elphmcp' ) ),
					array( 'key' => 'showComments', 'type' => 'toggle', 'label' => __( 'Comments', 'elphmcp' ) ),
				),
			),
			'site-logo'     => array(
				'title'      => __( 'Site Logo', 'elphmcp' ),
				'icon'       => 'format-image',
				'supports'   => array( 'align' => array( 'left', 'center', 'right' ), 'spacing' => array( 'margin' => true, 'padding' => true ) ),
				'attributes' => array( 'maxWidth' => array( 'type' => 'number', 'default' => 160 ) ),
				'controls'   => array( array( 'key' => 'maxWidth', 'type' => 'number', 'label' => __( 'Max width (px)', 'elphmcp' ) ) ),
			),
			'site-title'    => array(
				'title'      => __( 'Site Title', 'elphmcp' ),
				'icon'       => 'admin-home',
				'supports'   => $text_supports,
				'attributes' => array( 'tag' => array( 'type' => 'string', 'default' => 'span' ), 'showTagline' => array( 'type' => 'boolean', 'default' => false ) ),
				'controls'   => array( $tag_ctrl, array( 'key' => 'showTagline', 'type' => 'toggle', 'label' => __( 'Show tagline', 'elphmcp' ) ) ),
			),
			'nav-menu'      => array(
				'title'      => __( 'Menu', 'elphmcp' ),
				'icon'       => 'menu',
				'supports'   => $box_supports,
				'attributes' => array( 'menuId' => array( 'type' => 'number', 'default' => 0 ) ),
				'controls'   => array( array( 'key' => 'menuId', 'type' => 'menu', 'label' => __( 'Menu', 'elphmcp' ) ) ),
			),
			'description'   => array(
				'title'      => __( 'Description', 'elphmcp' ),
				'icon'       => 'text',
				'supports'   => $text_supports,
				'attributes' => array( 'length' => array( 'type' => 'number', 'default' => 0 ) ),
				'controls'   => array( array( 'key' => 'length', 'type' => 'number', 'label' => __( 'Max words (0 = full)', 'elphmcp' ) ) ),
			),
			'post-content'  => array(
				'title'      => __( 'Post Content', 'elphmcp' ),
				'icon'       => 'media-document',
				'supports'   => $box_supports,
				'attributes' => array(),
				'controls'   => array(),
			),
			'archive-loop'  => array(
				'title'      => __( 'Archive Posts', 'elphmcp' ),
				'icon'       => 'grid-view',
				'supports'   => $box_supports,
				'attributes' => array(
					'layout'      => array( 'type' => 'string', 'default' => 'grid' ),
					'columns'     => array( 'type' => 'number', 'default' => 3 ),
					'showImage'   => array( 'type' => 'boolean', 'default' => true ),
					'showTitle'   => array( 'type' => 'boolean', 'default' => true ),
					'showExcerpt' => array( 'type' => 'boolean', 'default' => true ),
					'showMeta'    => array( 'type' => 'boolean', 'default' => true ),
					'showMore'    => array( 'type' => 'boolean', 'default' => true ),
					'moreText'    => array( 'type' => 'string', 'default' => '' ),
					'pagination'  => array( 'type' => 'boolean', 'default' => true ),
				),
				'controls'   => array(
					array( 'key' => 'layout', 'type' => 'select', 'label' => __( 'Layout', 'elphmcp' ), 'options' => array( 'grid', 'list' ) ),
					array( 'key' => 'columns', 'type' => 'number', 'label' => __( 'Columns (grid)', 'elphmcp' ) ),
					array( 'key' => 'showImage', 'type' => 'toggle', 'label' => __( 'Featured image', 'elphmcp' ) ),
					array( 'key' => 'showTitle', 'type' => 'toggle', 'label' => __( 'Title', 'elphmcp' ) ),
					array( 'key' => 'showExcerpt', 'type' => 'toggle', 'label' => __( 'Excerpt', 'elphmcp' ) ),
					array( 'key' => 'showMeta', 'type' => 'toggle', 'label' => __( 'Meta (date)', 'elphmcp' ) ),
					array( 'key' => 'showMore', 'type' => 'toggle', 'label' => __( 'Read-more link', 'elphmcp' ) ),
					array( 'key' => 'moreText', 'type' => 'text', 'label' => __( 'Read-more text', 'elphmcp' ) ),
					array( 'key' => 'pagination', 'type' => 'toggle', 'label' => __( 'Pagination', 'elphmcp' ) ),
				),
			),
		);
	}

	/** Register the editor script/style + every block. Hooked on init. */
	public function register_blocks(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		$js  = ELPHMCP_DIR . 'assets/js/themer-blocks.js';
		$css = ELPHMCP_DIR . 'assets/css/themer-blocks.css';
		$jsv = ( defined( 'WP_DEBUG' ) && WP_DEBUG && file_exists( $js ) ) ? (string) filemtime( $js ) : ELPHMCP_VERSION;
		$csv = ( defined( 'WP_DEBUG' ) && WP_DEBUG && file_exists( $css ) ) ? (string) filemtime( $css ) : ELPHMCP_VERSION;

		wp_register_script(
			self::SCRIPT,
			ELPHMCP_URL . 'assets/js/themer-blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
			$jsv,
			true
		);
		wp_register_style( self::STYLE, ELPHMCP_URL . 'assets/css/themer-blocks.css', array(), $csv );

		wp_localize_script(
			self::SCRIPT,
			'elphmcpThemerBlocks',
			array(
				'category' => self::CATEGORY,
				'blocks'   => self::editor_payload(),
				'menus'    => self::menu_choices(),
			)
		);

		foreach ( self::blocks() as $key => $def ) {
			if ( \WP_Block_Type_Registry::get_instance()->is_registered( 'elphmcp/' . $key ) ) {
				continue;
			}
			register_block_type(
				'elphmcp/' . $key,
				array(
					'api_version'     => 2,
					'title'           => $def['title'],
					'category'        => self::CATEGORY,
					'icon'            => $def['icon'],
					'attributes'      => $def['attributes'],
					'supports'        => $def['supports'],
					'editor_script'   => self::SCRIPT,
					'editor_style'    => self::STYLE,
					'style'           => self::STYLE,
					'render_callback' => static function ( $attributes ) use ( $key ) {
						return ELPHMCP_Themer_Blocks::render_block( $key, is_array( $attributes ) ? $attributes : array() );
					},
				)
			);
		}
	}

	/**
	 * The editor-side payload: title/icon/attributes/supports/controls per block,
	 * consumed by themer-blocks.js to registerBlockType on the client.
	 *
	 * @return array
	 */
	private static function editor_payload(): array {
		$out = array();
		foreach ( self::blocks() as $key => $def ) {
			$out[ $key ] = array(
				'title'      => $def['title'],
				'icon'       => $def['icon'],
				'attributes' => $def['attributes'],
				'supports'   => $def['supports'],
				'controls'   => $def['controls'],
			);
		}
		return $out;
	}

	/**
	 * Map a block's attributes to provider args, render, and wrap with the block
	 * supports' generated classes/styles.
	 *
	 * @param string $key        Block key.
	 * @param array  $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( string $key, array $attributes ): string {
		$args  = ELPHMCP_Themer_Dynamic::args_from( $key, $attributes );
		$inner = ELPHMCP_Themer_Dynamic::render( $key, $args );
		if ( '' === $inner ) {
			// In the editor preview, show the block name so it isn't invisible;
			// on the front end, render nothing.
			if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
				$titles = self::blocks();
				$inner  = '<span class="elphmcp-dyn-placeholder">' . esc_html( $titles[ $key ]['title'] ?? $key ) . '</span>';
			} else {
				return '';
			}
		}
		$wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes() : '';
		return '<div ' . $wrapper . '>' . $inner . '</div>';
	}

	/**
	 * Available nav menus for the menu picker.
	 *
	 * @return array<int,array{value:int,label:string}>
	 */
	private static function menu_choices(): array {
		$out   = array( array( 'value' => 0, 'label' => __( ', Auto (first menu) , ', 'elphmcp' ) ) );
		$menus = function_exists( 'wp_get_nav_menus' ) ? wp_get_nav_menus() : array();
		foreach ( $menus as $menu ) {
			$out[] = array( 'value' => (int) $menu->term_id, 'label' => $menu->name );
		}
		return $out;
	}
}
