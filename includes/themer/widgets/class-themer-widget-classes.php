<?php
/**
 * Themer dynamic Elementor widget classes (base + one thin subclass per element).
 *
 * Required only from Aria_Themer_Widgets::register_widgets(), i.e. inside
 * `elementor/widgets/register`, so \Elementor\Widget_Base is guaranteed loaded.
 * The base builds its content controls from the SAME descriptors the Gutenberg
 * blocks use (Aria_Themer_Blocks::blocks()) and renders through the shared
 * provider, plus a Style tab (color/typography/alignment) via Elementor selectors.
 *
 * @package Aria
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
abstract class Aria_Themer_Widget_Base extends \Elementor\Widget_Base {

	/** The catalog key (post-title, archive-loop, …). */
	abstract protected function aria_key(): string;

	/** The fully-qualified subclass names to register. */
	public static function widget_classes(): array {
		return array(
			'Aria_Themer_Widget_Post_Title',
			'Aria_Themer_Widget_Archive_Title',
			'Aria_Themer_Widget_Breadcrumbs',
			'Aria_Themer_Widget_Post_Meta',
			'Aria_Themer_Widget_Site_Logo',
			'Aria_Themer_Widget_Site_Title',
			'Aria_Themer_Widget_Nav_Menu',
			'Aria_Themer_Widget_Description',
			'Aria_Themer_Widget_Post_Content',
			'Aria_Themer_Widget_Archive_Loop',
		);
	}

	/** key => [title, eicon]. */
	private static function meta(): array {
		return array(
			'post-title'    => array( __( 'Post/Page Title', 'aria' ), 'eicon-post-title' ),
			'archive-title' => array( __( 'Archive Title', 'aria' ), 'eicon-archive-title' ),
			'breadcrumbs'   => array( __( 'Breadcrumbs', 'aria' ), 'eicon-navigation-horizontal' ),
			'post-meta'     => array( __( 'Post Meta', 'aria' ), 'eicon-post-info' ),
			'site-logo'     => array( __( 'Site Logo', 'aria' ), 'eicon-site-logo' ),
			'site-title'    => array( __( 'Site Title', 'aria' ), 'eicon-site-title' ),
			'nav-menu'      => array( __( 'Menu', 'aria' ), 'eicon-nav-menu' ),
			'description'   => array( __( 'Description', 'aria' ), 'eicon-text' ),
			'post-content'  => array( __( 'Post Content', 'aria' ), 'eicon-post-content' ),
			'archive-loop'  => array( __( 'Archive Posts', 'aria' ), 'eicon-posts-grid' ),
		);
	}

	public function get_name(): string {
		return 'aria-' . $this->aria_key();
	}

	public function get_title(): string {
		$m = self::meta();
		return $m[ $this->aria_key() ][0] ?? $this->aria_key();
	}

	public function get_icon(): string {
		$m = self::meta();
		return $m[ $this->aria_key() ][1] ?? 'eicon-code';
	}

	public function get_categories(): array {
		return array( Aria_Themer_Widgets::CATEGORY );
	}

	public function get_keywords(): array {
		return array( 'aria', 'themer', 'dynamic', 'theme', $this->aria_key() );
	}

	/** Build content controls from the shared descriptors, then the style tab. */
	protected function register_controls(): void {
		$key    = $this->aria_key();
		$blocks = class_exists( 'Aria_Themer_Blocks' ) ? Aria_Themer_Blocks::blocks() : array();
		$def    = $blocks[ $key ] ?? array( 'controls' => array(), 'attributes' => array() );

		$this->start_controls_section(
			'aria_content',
			array( 'label' => __( 'Content', 'aria' ), 'tab' => \Elementor\Controls_Manager::TAB_CONTENT )
		);

		foreach ( (array) $def['controls'] as $ctrl ) {
			$args = $this->control_args( $ctrl, $def['attributes'] ?? array() );
			if ( $args ) {
				$this->add_control( $ctrl['key'], $args );
			}
		}
		if ( empty( $def['controls'] ) ) {
			$this->add_control(
				'aria_note',
				array(
					'type' => \Elementor\Controls_Manager::RAW_HTML,
					'raw'  => esc_html__( 'Renders the current post content dynamically.', 'aria' ),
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
		$out   = array( '0' => __( ', Auto (first menu) , ', 'aria' ) );
		$menus = function_exists( 'wp_get_nav_menus' ) ? wp_get_nav_menus() : array();
		foreach ( $menus as $menu ) {
			$out[ (string) $menu->term_id ] = $menu->name;
		}
		return $out;
	}

	/** A shared Style tab: color, link color, typography, alignment. */
	private function register_style_controls(): void {
		$this->start_controls_section(
			'aria_style',
			array( 'label' => __( 'Style', 'aria' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE )
		);

		$this->add_responsive_control(
			'aria_align',
			array(
				'label'     => __( 'Alignment', 'aria' ),
				'type'      => \Elementor\Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => __( 'Left', 'aria' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Center', 'aria' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Right', 'aria' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array( '{{WRAPPER}}' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'aria_color',
			array(
				'label'     => __( 'Text color', 'aria' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .aria-dyn' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'aria_link_color',
			array(
				'label'     => __( 'Link color', 'aria' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .aria-dyn a' => 'color: {{VALUE}};' ),
			)
		);
		if ( class_exists( '\\Elementor\\Group_Control_Typography' ) ) {
			$this->add_group_control(
				\Elementor\Group_Control_Typography::get_type(),
				array(
					'name'     => 'aria_typography',
					'selector' => '{{WRAPPER}} .aria-dyn',
				)
			);
		}

		$this->end_controls_section();

		if ( 'archive-loop' === $this->aria_key() ) {
			$this->register_archive_loop_style();
		}
	}

	/** A "Cards" style section for the Archive Posts widget. */
	private function register_archive_loop_style(): void {
		$this->start_controls_section(
			'aria_cards',
			array( 'label' => __( 'Cards', 'aria' ), 'tab' => \Elementor\Controls_Manager::TAB_STYLE )
		);

		$this->add_responsive_control(
			'aria_gap',
			array(
				'label'      => __( 'Gap between cards', 'aria' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .aria-dyn-archive-loop' => '--aria-card-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'aria_media_width',
			array(
				'label'       => __( 'Image width (list)', 'aria' ),
				'type'        => \Elementor\Controls_Manager::SLIDER,
				'size_units'  => array( '%', 'px' ),
				'range'       => array( '%' => array( 'min' => 15, 'max' => 60 ), 'px' => array( 'min' => 120, 'max' => 480 ) ),
				'selectors'   => array( '{{WRAPPER}} .aria-dyn-archive-loop--list .aria-dyn-card-media' => 'flex-basis: {{SIZE}}{{UNIT}}; max-width: {{SIZE}}{{UNIT}};' ),
				'description' => __( 'Only affects the List layout.', 'aria' ),
			)
		);

		$this->add_control(
			'aria_card_bg',
			array(
				'label'     => __( 'Card background', 'aria' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .aria-dyn-card' => 'background: {{VALUE}};' ),
			)
		);
		if ( class_exists( '\\Elementor\\Group_Control_Border' ) ) {
			$this->add_group_control(
				\Elementor\Group_Control_Border::get_type(),
				array(
					'name'     => 'aria_card_border',
					'selector' => '{{WRAPPER}} .aria-dyn-card',
				)
			);
		}
		$this->add_responsive_control(
			'aria_card_radius',
			array(
				'label'      => __( 'Border radius', 'aria' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .aria-dyn-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow: hidden;' ),
			)
		);
		$this->add_responsive_control(
			'aria_card_padding',
			array(
				'label'      => __( 'Content padding', 'aria' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .aria-dyn-card-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		if ( class_exists( '\\Elementor\\Group_Control_Box_Shadow' ) ) {
			$this->add_group_control(
				\Elementor\Group_Control_Box_Shadow::get_type(),
				array(
					'name'     => 'aria_card_shadow',
					'selector' => '{{WRAPPER}} .aria-dyn-card',
				)
			);
		}

		$this->add_control(
			'aria_title_color',
			array(
				'label'     => __( 'Title color', 'aria' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .aria-dyn-card-title, {{WRAPPER}} .aria-dyn-card-title a' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'aria_meta_color',
			array(
				'label'     => __( 'Meta color', 'aria' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .aria-dyn-card-meta' => 'color: {{VALUE}}; opacity: 1;' ),
			)
		);
		$this->add_control(
			'aria_excerpt_color',
			array(
				'label'     => __( 'Excerpt color', 'aria' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .aria-dyn-card-excerpt' => 'color: {{VALUE}}; opacity: 1;' ),
			)
		);
		$this->add_control(
			'aria_more_color',
			array(
				'label'     => __( 'Read-more color', 'aria' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .aria-dyn-card-more' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/** Render via the shared provider (output already escaped in the provider). */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$args     = Aria_Themer_Dynamic::args_from( $this->aria_key(), is_array( $settings ) ? $settings : array() );
		echo Aria_Themer_Dynamic::render( $this->aria_key(), $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/** One thin subclass per element — the base does all the work. */
class Aria_Themer_Widget_Post_Title extends Aria_Themer_Widget_Base {
	protected function aria_key(): string { return 'post-title'; }
}
class Aria_Themer_Widget_Archive_Title extends Aria_Themer_Widget_Base {
	protected function aria_key(): string { return 'archive-title'; }
}
class Aria_Themer_Widget_Breadcrumbs extends Aria_Themer_Widget_Base {
	protected function aria_key(): string { return 'breadcrumbs'; }
}
class Aria_Themer_Widget_Post_Meta extends Aria_Themer_Widget_Base {
	protected function aria_key(): string { return 'post-meta'; }
}
class Aria_Themer_Widget_Site_Logo extends Aria_Themer_Widget_Base {
	protected function aria_key(): string { return 'site-logo'; }
}
class Aria_Themer_Widget_Site_Title extends Aria_Themer_Widget_Base {
	protected function aria_key(): string { return 'site-title'; }
}
class Aria_Themer_Widget_Nav_Menu extends Aria_Themer_Widget_Base {
	protected function aria_key(): string { return 'nav-menu'; }
}
class Aria_Themer_Widget_Description extends Aria_Themer_Widget_Base {
	protected function aria_key(): string { return 'description'; }
}
class Aria_Themer_Widget_Post_Content extends Aria_Themer_Widget_Base {
	protected function aria_key(): string { return 'post-content'; }
}
class Aria_Themer_Widget_Archive_Loop extends Aria_Themer_Widget_Base {
	protected function aria_key(): string { return 'archive-loop'; }
}
