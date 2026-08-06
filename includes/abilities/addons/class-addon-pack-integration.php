<?php
/**
 * Abstract base for Elementor Addon Widget Pack integrations.
 *
 * Each pack provides discovery over registered Elementor widgets matching its
 * prefix (e.g. `eael-`, `premium-`, `uael-`). Widgets are placed via the
 * generic `add-free-widget` tool, so pure packs only register a single Read
 * dispatcher tool (`<id>-read`).
 *
 * @package ELPHMCP
 * @since   3.6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @since 3.6.0
 */
abstract class ELPHMCP_Addon_Pack_Integration {

	abstract public function id(): string;

	abstract public function label(): string;

	abstract public function is_active(): bool;

	abstract public function prefix(): string;

	public function is_available(): bool {
		return $this->is_active();
	}

	public function read_tool(): string {
		return 'elphmcp/' . $this->id() . '-read';
	}

	public function get_ability_names(): array {
		return array( $this->read_tool() );
	}

	public function can_read(): bool {
		return current_user_can( 'edit_posts' );
	}

	public function register(): void {
		elphmcp_register_ability(
			$this->read_tool(),
			array(
				'label'               => $this->label() . ' Read',
				'description'         => sprintf(
					/* translators: %s: pack name */
					__( 'Read and discover %s widgets and schemas.', 'elphmcp' ),
					$this->label()
				),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'dispatch_read' ),
				'permission_callback' => array( $this, 'can_read' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'op'   => array( 'type' => 'string' ),
						'args' => array( 'type' => 'object' ),
					),
					'required'   => array( 'op' ),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
					'show_in_rest' => true,
				),
			)
		);
	}

	public function dispatch_read( array $params = array() ) {
		$op   = (string) ( $params['op'] ?? '' );
		$args = (array) ( $params['args'] ?? array() );

		switch ( $op ) {
			case 'list-widgets':
				return $this->op_list_widgets( $args );
			case 'get-widget-schema':
				return $this->op_get_widget_schema( $args );
			default:
				return new WP_Error(
					'invalid_operation',
					/* translators: %s: operation name */
					sprintf( __( 'Unknown read operation: %s', 'elphmcp' ), $op )
				);
		}
	}

	public function op_list_widgets( array $args = array() ): array {
		$prefix  = $this->prefix();
		$widgets = array();

		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->widgets_manager ) ) {
			$registered = \Elementor\Plugin::$instance->widgets_manager->get_widget_types();
			foreach ( $registered as $name => $widget_obj ) {
				if ( 0 === strpos( $name, $prefix ) ) {
					$widgets[] = array(
						'widget_type' => $name,
						'title'       => method_exists( $widget_obj, 'get_title' ) ? $widget_obj->get_title() : $name,
						'icon'        => method_exists( $widget_obj, 'get_icon' ) ? $widget_obj->get_icon() : 'eicon-code',
						'categories'  => method_exists( $widget_obj, 'get_categories' ) ? $widget_obj->get_categories() : array(),
					);
				}
			}
		}

		return array(
			'success' => true,
			'pack'    => $this->id(),
			'prefix'  => $prefix,
			'count'   => count( $widgets ),
			'widgets' => $widgets,
		);
	}

	public function op_get_widget_schema( array $args = array() ) {
		$type = (string) ( $args['widget_type'] ?? '' );
		if ( '' === $type ) {
			return new WP_Error( 'missing_type', __( 'Missing widget_type parameter.', 'elphmcp' ) );
		}

		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->widgets_manager ) ) {
			$widget_obj = \Elementor\Plugin::$instance->widgets_manager->get_widget_types( $type );
			if ( $widget_obj ) {
				$controls = method_exists( $widget_obj, 'get_controls' ) ? $widget_obj->get_controls() : array();
				return array(
					'success'     => true,
					'widget_type' => $type,
					'title'       => method_exists( $widget_obj, 'get_title' ) ? $widget_obj->get_title() : $type,
					'controls'    => $controls,
				);
			}
		}

		return array(
			'success'     => false,
			'widget_type' => $type,
			'message'     => __( 'Widget not found in registered Elementor widgets.', 'elphmcp' ),
		);
	}
}
