<?php
/**
 * System Kit Abilities — 3 MCP abilities for inspecting and updating the
 * active Elementor System Kit (system colors, typography, custom tokens,
 * theme style defaults, and kit presets).
 *
 * All tools require `manage_options` capability. Writes route exclusively
 * through `ELPHMCP_System_Kit_Writer`.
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
class ELPHMCP_System_Kit_Abilities {

	/** @var string[] */
	private $ability_names = array();

	public function get_ability_names(): array {
		return $this->ability_names;
	}

	public function register(): void {
		$this->register_get_system_kit();
		$this->register_inspect_system_kit();
		$this->register_apply_system_kit_preset();
	}

	public function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Retrieve active Elementor Kit document instance if available.
	 *
	 * @return \Elementor\Core\Kits\Documents\Kit|null|\WP_Error
	 */
	private function get_active_kit_document() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return null;
		}

		$elementor = \Elementor\Plugin::$instance;
		if ( ! isset( $elementor->kits_manager ) || ! method_exists( $elementor->kits_manager, 'get_active_kit' ) ) {
			return null;
		}

		$kit = $elementor->kits_manager->get_active_kit();
		if ( ! $kit ) {
			return null;
		}

		return $kit;
	}

	// -------------------------------------------------------------------------
	// get-system-kit
	// -------------------------------------------------------------------------

	private function register_get_system_kit(): void {
		$name = 'elphmcp/get-system-kit';
		$this->ability_names[] = $name;

		elphmcp_register_ability(
			$name,
			array(
				'label'       => __( 'Get System Kit Settings', 'elphmcp' ),
				'description' => __( 'Reads the full active Elementor System Kit configuration, including system colors, system typography, custom tokens, and active kit ID.', 'elphmcp' ),
				'category'    => 'elphmcp',
				'input_schema' => array(
					'type'       => 'object',
					'properties' => array(
						'include_raw' => array(
							'type'        => 'boolean',
							'description' => __( 'Whether to include raw unformatted control settings from the kit document.', 'elphmcp' ),
						),
					),
				),
				'execute_callback' => array( $this, 'handle_get_system_kit' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'output_schema' => array( 'type' => 'object' ),
				'meta'        => array(
					'annotations'  => array(
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					),
					'show_in_rest' => true,
				),
			)
		);
	}

	public function handle_get_system_kit( array $params = array() ) {
		$include_raw = ! empty( $params['include_raw'] );
		$kit         = $this->get_active_kit_document();

		if ( is_wp_error( $kit ) ) {
			return $kit;
		}

		if ( ! $kit ) {
			return array(
				'success' => false,
				'message' => __( 'Elementor or an active Elementor Kit was not detected on this site.', 'elphmcp' ),
			);
		}

		$settings          = method_exists( $kit, 'get_settings' ) ? $kit->get_settings() : array();
		$system_colors     = isset( $settings['system_colors'] ) && is_array( $settings['system_colors'] ) ? $settings['system_colors'] : array();
		$system_typo       = isset( $settings['system_typography'] ) && is_array( $settings['system_typography'] ) ? $settings['system_typography'] : array();
		$custom_colors     = isset( $settings['custom_colors'] ) && is_array( $settings['custom_colors'] ) ? $settings['custom_colors'] : array();
		$custom_typo       = isset( $settings['custom_typography'] ) && is_array( $settings['custom_typography'] ) ? $settings['custom_typography'] : array();

		$response = array(
			'success'           => true,
			'kit_id'            => method_exists( $kit, 'get_id' ) ? $kit->get_id() : 0,
			'kit_title'         => method_exists( $kit, 'get_main_post' ) && $kit->get_main_post() ? $kit->get_main_post()->post_title : '',
			'system_colors'     => $system_colors,
			'system_typography' => $system_typo,
			'custom_colors'     => $custom_colors,
			'custom_typography' => $custom_typo,
		);

		if ( $include_raw ) {
			$response['raw_settings'] = $settings;
		}

		return $response;
	}

	// -------------------------------------------------------------------------
	// inspect-system-kit
	// -------------------------------------------------------------------------

	private function register_inspect_system_kit(): void {
		$name = 'elphmcp/inspect-system-kit';
		$this->ability_names[] = $name;

		elphmcp_register_ability(
			$name,
			array(
				'label'       => __( 'Inspect System Kit Key', 'elphmcp' ),
				'description' => __( 'Inspects a specific key or setting group inside the active Elementor System Kit.', 'elphmcp' ),
				'category'    => 'elphmcp',
				'input_schema' => array(
					'type'       => 'object',
					'properties' => array(
						'key' => array(
							'type'        => 'string',
							'description' => __( 'The specific setting key to inspect (e.g. "system_colors", "space_between_widgets", "container_width").', 'elphmcp' ),
						),
					),
					'required'   => array( 'key' ),
				),
				'execute_callback' => array( $this, 'handle_inspect_system_kit' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'output_schema' => array( 'type' => 'object' ),
				'meta'        => array(
					'annotations'  => array(
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					),
					'show_in_rest' => true,
				),
			)
		);
	}

	public function handle_inspect_system_kit( array $params = array() ) {
		if ( empty( $params['key'] ) ) {
			return new WP_Error( 'missing_param', __( 'The "key" parameter is required.', 'elphmcp' ) );
		}

		$key = sanitize_text_field( $params['key'] );
		$kit = $this->get_active_kit_document();

		if ( is_wp_error( $kit ) ) {
			return $kit;
		}

		if ( ! $kit ) {
			return array(
				'success' => false,
				'message' => __( 'Elementor or an active Elementor Kit was not detected on this site.', 'elphmcp' ),
			);
		}

		$val = method_exists( $kit, 'get_settings' ) ? $kit->get_settings( $key ) : null;

		return array(
			'success' => true,
			'key'     => $key,
			'value'   => $val,
		);
	}

	// -------------------------------------------------------------------------
	// apply-system-kit-preset
	// -------------------------------------------------------------------------

	private function register_apply_system_kit_preset(): void {
		$name = 'elphmcp/apply-system-kit-preset';
		$this->ability_names[] = $name;

		elphmcp_register_ability(
			$name,
			array(
				'label'       => __( 'Apply System Kit Preset', 'elphmcp' ),
				'description' => __( 'Applies a complete brand-kit preset (colors + typography + custom colors) to the active Elementor Kit via ELPHMCP_System_Kit_Writer.', 'elphmcp' ),
				'category'    => 'elphmcp',
				'input_schema' => array(
					'type'       => 'object',
					'properties' => array(
						'slug'          => array( 'type' => 'string' ),
						'title'         => array( 'type' => 'string' ),
						'colors'        => array(
							'type'        => 'object',
							'description' => __( 'Must include primary, secondary, text, accent: { color: "#hex", title?: string }', 'elphmcp' ),
						),
						'typography'    => array(
							'type'        => 'object',
							'description' => __( 'Must include primary, secondary, text, accent: typography settings object', 'elphmcp' ),
						),
						'custom_colors' => array(
							'type'        => 'array',
							'description' => __( 'Optional array of custom colors [{ _id, title, color }]', 'elphmcp' ),
						),
					),
					'required'   => array( 'colors', 'typography' ),
				),
				'execute_callback' => array( $this, 'handle_apply_system_kit_preset' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'output_schema' => array( 'type' => 'object' ),
				'meta'        => array(
					'annotations'  => array(
						'readonly'    => false,
						'destructive' => true,
						'idempotent'  => true,
					),
					'show_in_rest' => true,
				),
			)
		);
	}

	public function handle_apply_system_kit_preset( array $params = array() ) {
		if ( ! class_exists( 'ELPHMCP_System_Kit_Writer' ) ) {
			return new WP_Error( 'missing_writer', __( 'ELPHMCP_System_Kit_Writer is not loaded.', 'elphmcp' ) );
		}

		return ELPHMCP_System_Kit_Writer::apply_kit( $params );
	}
}
