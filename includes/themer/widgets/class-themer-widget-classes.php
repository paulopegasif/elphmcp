<?php
/**
 * Themer dynamic Elementor widget classes (base + one thin subclass per element).
 *
 * Required only from ELPHMCP_Themer_Widgets::register_widgets(), i.e. inside
 * `elementor/widgets/register`, so \Elementor\Widget_Base is guaranteed loaded.
 * The base builds its content controls from the SAME descriptors the Gutenberg
 * blocks use (ELPHMCP_Themer_Blocks::blocks()) and renders through the shared
 * provider, plus a Style tab (color/typography/alignment) via Elementor selectors.
 *
 * @package ELPHMCP
 * @since   3.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\\Elementor\\Widget_Base' ) ) {
	return;
}

/**
 * Base dynamic widget. Subclasses only declare their catalog key.
 *
 * @since 3.1.0
 */
abstract class ELPHMCP_Themer_Widget_Base extends \Elementor\Widget_Base {

	/** The catalog key (post-title, archive-loop, …). */
	abstract protected function elphmcp_key(): string;

	/** The fully-qualified subclass names to register. */
	public static function widget_classes(): array {
		return array(
			'ELPHMCP_Themer_Widget_Post_Title',
			'ELPHMCP_Themer_Widget_Archive_Title',
			'ELPHMCP_Themer_Widget_Breadcrumbs',
			'ELPHMCP_Themer_Widget_Post_Meta',
			'ELPHMCP_Themer_Widget_Site_Logo',
			'ELPHMCP_Themer_Widget_Site_Title',
			'ELPHMCP_Themer_Widget_Nav_Menu',
			'ELPHMCP_Themer_Widget_Description',
			'ELPHMCP_Themer_Widget_Post_Content',
			'ELPHMCP_Themer_Widget_Archive_Loop',
		);
	}

	/** key => [title, eicon]. */
	private static function meta(): array {
		return array(
			'post-title'    => array( __( 'Post/Page Title', 'elphmcp' ), 'eicon-post-title' ),
			'archive-title' => array( __( 'Archive Title', 'elphmcp' ), 'eicon-archive-title' ),
			'breadcrumbs'   => array( __( 'Breadcrumbs', 'elphmcp' ), 'eicon-navigation-horizontal' ),
			'post-meta'     => array( __( 'Post Meta', 'elphmcp' ), 'eicon-post-info' ),
			'site-logo'     => array( __( 'Site Logo', 'elphmcp' ), 'eicon-site-logo' ),
			'site-title'    => array( __( 'Site Title', 'elphmcp' ), 'eicon-site-title' ),
			'nav-menu'      => array( __( 'Menu', 'elphmcp' ), 'eicon-nav-menu' ),
			'description'   => array( __( 'Description', 'elphmcp' ), 'eicon-text' ),
			'post-content'  => array( __( 'Post Content', 'elphmcp' ), 'eicon-post-content' ),
			'archive-loop'  => array( __( 'Archive Posts', 'elphmcp' ), 'eicon-posts-grid' ),
		);
	}

	public function get_name(): string {
		return 'elphmcp-' . $this->elphmcp_key();
	}

	public function get_title(): string {
		$m = self::meta();
		return $m[ $this->elphmcp_key() ][0] ?? $this->elphmcp_key();
	}

	public function get_icon(): string {
		$m = self::meta();
		return $m[ $this->elphmcp_key() ][1] ?? 'eicon-code';
	}

	public function get_categories(): array {
		return array( ELPHMCP_Themer_Widgets::CATEGORY );
	}

	public function get_keywords(): array {
		return array( 'elphmcp', 'themer', 'dynamic', 'theme', $this->elphmcp_key() );
	}

	/** Build content controls from the shared descriptors, then the style tab. */
	protected function register_controls(): void {
		$key    = $this->elphmcp_key();
		$blocks = class_exists( 'ELPHMCP_Themer_Blocks' ) ? ELPHMCP_Themer_Blocks::blocks() : array();
		$def    = $blocks[ $key ] ?? array( 'controls' => array(), 'attributes' => array() );

		$this->start_controls_section(
			'elphmcp_content',
			array( 'label' => __( 'Content', 'elphmcp' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT )
		);

		foreach ( (array) $def['controls'] as $ctrl ) {
			$args = $this->control_args( $ctrl, $def['attributes'] ?? array() );
			if ( $args ) {
				$this->add_control( $ctrl['key'], $args );
			}
		}
		if ( empty( $def['controls'] ) ) {
			$this->add_control(
				'elphmcp_note',
				array(
					'type' => \Elementor\Controls_Manager::RAW_HTML,
					'raw'  => esc_html__( 'Renders the current post content dynamically.', 'elphmcp' ),
				)
			);
		}
		$this->end_controls_section();

		$this->register_style_controls();
	}

	/**
	 * Map a shared control descriptor to Elementor control args.
	 *
	 * @param array $ctrl  Descriptor ({key,type,label,options}).
	 * @param array $attrs The block attributes (for defaults).
	 * @return array|null
	 */
	private function control_args( array $ctrl, array $attrs ): ?array {
		$key     = $ctrl['key'];
		$default = $attrs[ $key ]['default'] ?? null;

		switch ( $ctrl['type'] ) {
			case 'select':
				$options = array();
				foreach ( (array) ( $ctrl['options'] ?? array() ) as $opt ) {
					$options[ $opt ] = ucfirst( $opt );
				}
				return array(
					'label'   => $ctrl['label'],
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => $options,
					'default' => (string) $default,
				);
			case 'toggle':
				return array(
					'label'        => $ctrl['label'],
					'type'         => \Elementor\Controls_Manager::SWITCHER,
					'default'      => $default ? 'yes' : '',
					'return_value' => 'yes',
				);
			case 'text':
				return array(
					'label'   => $ctrl['label'],
					'type'    => \Elementor\Controls_Manager::TEXT,
					'default' => (string) $default,
				);
			case 'number':
				return array(
					'label'   => $ctrl['label'],
					'type'    => \Elementor\Controls_Manager::NUMBER,
					'default' => (int) $default,
					'min'     => 0,
				);
			case 'menu':
				return array(
					'label'   => $ctrl['label'],
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => $this->menu_options(),
					'default' => '0',
				);
		}
		return null;
	}

	/** Available nav menus for the menu picker. */
	private function menu_options(): array {
		$out   = array( '0' => __( ', Auto (first menu) , ', 'elphmcp' ) );
		$menus = function_exists( 'wp_get_nav_menus' ) ? wp_get_nav_menus() : array();
		foreach ( $menus as $menu ) {
			$out[ (string) $menu->term_id ] = $menu->name;
		}
		return $out;
	}

	/** A shared Style tab: color, link color, typography, alignment. */
	private function register_style_controls(): void {
		$this->start_controls_section(
			'elphmcp_style',
			array( 'label' => __( 'Style', 'elphmcp' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE )
		);

		$this->add_responsive_control(
			'elphmcp_align',
			array(
				'label'     => __( 'Alignment', 'elphmcp' ),
				'type'      => \Elementor\Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'elphmcp' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'elphmcp' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'elphmcp' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array( '{{WRAPPER}}' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'elphmcp_color',
			array(
				'label'     => __( 'Text color', 'elphmcp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .elphmcp-dyn' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'elphmcp_link_color',
			array(
				'label'     => __( 'Link color', 'elphmcp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .elphmcp-dyn a' => 'color: {{VALUE}};' ),
			)
		);
		if ( class_exists( '\\Elementor\\Group_Control_Typography' ) ) {
			$this->add_group_control(
				\Elementor\Group_Control_Typography::get_type(),
				array(
					'name'     => 'elphmcp_typography',
					'selector' => '{{WRAPPER}} .elphmcp-dyn',
				)
			);
		}

		$this->end_controls_section();

		if ( 'archive-loop' === $this->elphmcp_key() ) {
			$this->register_archive_loop_style();
		}
	}

	/** A "Cards" style section for the Archive Posts widget. */
	private function register_archive_loop_style(): void {
		$this->start_controls_section(
			'elphmcp_cards',
			array( 'label' => __( 'Cards', 'elphmcp' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE )
		);

		$this->add_responsive_control(
			'elphmcp_gap',
			array(
				'label'      => __( 'Gap between cards', 'elphmcp' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .elphmcp-dyn-archive-loop' => '--elphmcp-card-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'elphmcp_media_width',
			array(
				'label'       => __( 'Image width (list)', 'elphmcp' ),
				'type'        => \Elementor\Controls_Manager::SLIDER,
				'size_units'  => array( '%', 'px' ),
				'range'       => array( '%' => array( 'min' => 15, 'max' => 60 ), 'px' => array( 'min' => 120, 'max' => 480 ) ),
				'selectors'   => array( '{{WRAPPER}} .elphmcp-dyn-archive-loop--list .elphmcp-dyn-card-media' => 'flex-basis: {{SIZE}}{{UNIT}}; max-width: {{SIZE}}{{UNIT}};' ),
				'description' => __( 'Only affects the List layout.', 'elphmcp' ),
			)
		);

		$this->add_control(
			'elphmcp_card_bg',
			array(
				'label'     => __( 'Card background', 'elphmcp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .elphmcp-dyn-card' => 'background: {{VALUE}};' ),
			)
		);
		if ( class_exists( '\\Elementor\\Group_Control_Border' ) ) {
			$this->add_group_control(
				\Elementor\Group_Control_Border::get_type(),
				array(
					'name'     => 'elphmcp_card_border',
					'selector' => '{{WRAPPER}} .elphmcp-dyn-card',
				)
			);
		}
		$this->add_responsive_control(
			'elphmcp_card_radius',
			array(
				'label'      => __( 'Border radius', 'elphmcp' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .elphmcp-dyn-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow: hidden;' ),
			)
		);
		$this->add_responsive_control(
			'elphmcp_card_padding',
			array(
				'label'      => __( 'Content padding', 'elphmcp' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .elphmcp-dyn-card-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		if ( class_exists( '\\Elementor\\Group_Control_Box_Shadow' ) ) {
			$this->add_group_control(
				\Elementor\Group_Control_Box_Shadow::get_type(),
				array(
					'name'     => 'elphmcp_card_shadow',
					'selector' => '{{WRAPPER}} .elphmcp-dyn-card',
				)
			);
		}

		$this->add_control(
			'elphmcp_title_color',
			array(
				'label'     => __( 'Title color', 'elphmcp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .elphmcp-dyn-card-title, {{WRAPPER}} .elphmcp-dyn-card-title a' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'elphmcp_meta_color',
			array(
				'label'     => __( 'Meta color', 'elphmcp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .elphmcp-dyn-card-meta' => 'color: {{VALUE}}; opacity: 1;' ),
			)
		);
		$this->add_control(
			'elphmcp_excerpt_color',
			array(
				'label'     => __( 'Excerpt color', 'elphmcp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .elphmcp-dyn-card-excerpt' => 'color: {{VALUE}}; opacity: 1;' ),
			)
		);
		$this->add_control(
			'elphmcp_more_color',
			array(
				'label'     => __( 'Read-more color', 'elphmcp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .elphmcp-dyn-card-more' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/** Render via the shared provider (output already escaped in the provider). */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$args     = ELPHMCP_Themer_Dynamic::args_from( $this->elphmcp_key(), is_array( $settings ) ? $settings : array() );
		echo ELPHMCP_Themer_Dynamic::render( $this->elphmcp_key(), $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/** One thin subclass per element — the base does all the work. */
class ELPHMCP_Themer_Widget_Post_Title extends ELPHMCP_Themer_Widget_Base {
	protected function elphmcp_key(): string { return 'post-title'; }
}
class ELPHMCP_Themer_Widget_Archive_Title extends ELPHMCP_Themer_Widget_Base {
	protected function elphmcp_key(): string { return 'archive-title'; }
}
class ELPHMCP_Themer_Widget_Breadcrumbs extends ELPHMCP_Themer_Widget_Base {
	protected function elphmcp_key(): string { return 'breadcrumbs'; }
}
class ELPHMCP_Themer_Widget_Post_Meta extends ELPHMCP_Themer_Widget_Base {
	protected function elphmcp_key(): string { return 'post-meta'; }
}
class ELPHMCP_Themer_Widget_Site_Logo extends ELPHMCP_Themer_Widget_Base {
	protected function elphmcp_key(): string { return 'site-logo'; }
}
class ELPHMCP_Themer_Widget_Site_Title extends ELPHMCP_Themer_Widget_Base {
	protected function elphmcp_key(): string { return 'site-title'; }
}
class ELPHMCP_Themer_Widget_Nav_Menu extends ELPHMCP_Themer_Widget_Base {
	protected function elphmcp_key(): string { return 'nav-menu'; }
}
class ELPHMCP_Themer_Widget_Description extends ELPHMCP_Themer_Widget_Base {
	protected function elphmcp_key(): string { return 'description'; }
}
class ELPHMCP_Themer_Widget_Post_Content extends ELPHMCP_Themer_Widget_Base {
	protected function elphmcp_key(): string { return 'post-content'; }
}
class ELPHMCP_Themer_Widget_Archive_Loop extends ELPHMCP_Themer_Widget_Base {
	protected function elphmcp_key(): string { return 'archive-loop'; }
}
