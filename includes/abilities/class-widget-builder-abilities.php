<?php
/**
 * Widget Builder — 8 MCP abilities over ELPHMCP_Widget_Store /
 * ELPHMCP_Widget_Generator. Lets a connected agent design a custom
 * Elementor widget from a structured spec; the plugin compiles it into a
 * sandboxed `Widget_Base` subclass. All eight ship disabled-by-default
 * (Pro; `manage_options`), per the Tools tab catalog.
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
class ELPHMCP_Widget_Builder_Abilities {

	/** @var string[] */
	private $ability_names = array();

	public function get_ability_names(): array {
		return $this->ability_names;
	}

	public function register(): void {
		$this->register_list_control_types();
		$this->register_validate_widget_spec();
		$this->register_create_custom_widget();
		$this->register_update_custom_widget();
		$this->register_get_custom_widget();
		$this->register_list_custom_widgets();
		$this->register_set_widget_status();
		$this->register_delete_custom_widget();
	}

	public function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	private function spec_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'meta'     => array( 'type' => 'object', 'description' => __( '{ title, icon?, keywords?[] }.', 'elphmcp' ) ),
				'controls' => array( 'type' => 'array', 'description' => __( 'List of { name, type, label, default?, options?, placeholder? }. Call list-control-types first for the allowed types.', 'elphmcp' ) ),
				'render'   => array( 'type' => 'array', 'description' => __( 'Declarative render tree: [{ tag, class?, control?, text?, children?[] }]. tag from an allowlist (div/span/p/h1-6/a/img/button/ul/ol/li); control references a declared control name (its value is escaped per its type); text is a literal string (escaped).', 'elphmcp' ) ),
				'styles'   => array( 'type' => 'string', 'description' => __( 'Optional raw CSS, enqueued as the widget\'s own stylesheet.', 'elphmcp' ) ),
				'scripts'  => array( 'type' => 'string', 'description' => __( 'Optional raw JS, enqueued as the widget\'s own script.', 'elphmcp' ) ),
			),
			'required'   => array( 'controls', 'render' ),
		);
	}

	// ---------------------------------------------------------------
	// list-control-types
	// ---------------------------------------------------------------

	private function register_list_control_types(): void {
		$this->ability_names[] = 'elphmcp/list-control-types';
		elphmcp_register_ability(
			'elphmcp/list-control-types',
			array(
				'label'               => __( 'List Control Types', 'elphmcp' ),
				'description'         => __( 'Returns the control types and template syntax for building widget specs. Call this before create-custom-widget/validate-widget-spec — the AI supplies structured spec data, never raw PHP; the plugin compiles it with per-control-type escaping.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_list_control_types' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'input_schema'        => array( 'type' => 'object', 'properties' => array() ),
				'meta'                => array(
					'annotations'  => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * @return array
	 */
	public function execute_list_control_types(): array {
		return array(
			'control_types' => array_keys( ELPHMCP_Sandbox_Template_Compiler::CONTROL_TYPES ),
			'render_tags'   => ELPHMCP_Sandbox_Template_Compiler::ALLOWED_TAGS,
			'spec_example'  => array(
				'meta'     => array( 'title' => 'Announcement Bar', 'icon' => 'eicon-megaphone' ),
				'controls' => array(
					array( 'name' => 'message', 'type' => 'text', 'label' => 'Message', 'default' => 'Sale ends soon!' ),
					array( 'name' => 'link', 'type' => 'url', 'label' => 'Link' ),
				),
				'render' => array(
					array( 'tag' => 'div', 'class' => 'elphmcp-announcement', 'children' => array(
						array( 'tag' => 'span', 'control' => 'message' ),
					) ),
				),
			),
		);
	}

	// ---------------------------------------------------------------
	// validate-widget-spec
	// ---------------------------------------------------------------

	private function register_validate_widget_spec(): void {
		$this->ability_names[] = 'elphmcp/validate-widget-spec';
		elphmcp_register_ability(
			'elphmcp/validate-widget-spec',
			array(
				'label'               => __( 'Validate Widget Spec', 'elphmcp' ),
				'description'         => __( 'Validates a widget spec and dry-runs the generator without saving. Use this to catch spec errors before create-custom-widget.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_validate_widget_spec' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array( 'spec' => $this->spec_schema() ),
					'required'   => array( 'spec' ),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array
	 */
	public function execute_validate_widget_spec( $input ): array {
		$spec  = is_array( $input['spec'] ?? null ) ? $input['spec'] : array();
		$check = ELPHMCP_Sandbox_Template_Compiler::validate( $spec );
		if ( ! $check['valid'] ) {
			return array( 'valid' => false, 'errors' => $check['errors'] );
		}
		$php = ELPHMCP_Widget_Generator::generate( $spec, 'ELPHMCP_Widget_Preview', 'elphmcp_preview' );
		if ( is_wp_error( $php ) ) {
			return array( 'valid' => false, 'errors' => array( $php->get_error_message() ) );
		}
		return array( 'valid' => true, 'errors' => array() );
	}

	// ---------------------------------------------------------------
	// create-custom-widget
	// ---------------------------------------------------------------

	private function register_create_custom_widget(): void {
		$this->ability_names[] = 'elphmcp/create-custom-widget';
		elphmcp_register_ability(
			'elphmcp/create-custom-widget',
			array(
				'label'               => __( 'Create Custom Widget', 'elphmcp' ),
				'description'         => __( 'Generates a custom Elementor widget from a spec into an isolated sandbox. Active by default (pass active:false for a draft a human must activate from ELPHMCP > Sandbox). A widget that would error in Elementor is automatically demoted to draft.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_create_custom_widget' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'spec'   => $this->spec_schema(),
						'active' => array( 'type' => 'boolean', 'description' => __( 'Default true.', 'elphmcp' ) ),
					),
					'required'   => array( 'spec' ),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => false, 'destructive' => false, 'idempotent' => false ),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_create_custom_widget( $input ) {
		$spec   = is_array( $input['spec'] ?? null ) ? $input['spec'] : array();
		$active = ! isset( $input['active'] ) || ! empty( $input['active'] );
		return ELPHMCP_Widget_Store::create( $spec, $active );
	}

	// ---------------------------------------------------------------
	// update-custom-widget
	// ---------------------------------------------------------------

	private function register_update_custom_widget(): void {
		$this->ability_names[] = 'elphmcp/update-custom-widget';
		elphmcp_register_ability(
			'elphmcp/update-custom-widget',
			array(
				'label'               => __( 'Update Custom Widget', 'elphmcp' ),
				'description'         => __( 'Replaces a custom widget\'s spec and regenerates its code. If the widget was active, it is re-validated and demoted to draft if the new spec would break Elementor.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_update_custom_widget' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'widget_id' => array( 'type' => 'integer' ),
						'spec'      => $this->spec_schema(),
					),
					'required'   => array( 'widget_id', 'spec' ),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => false, 'destructive' => false, 'idempotent' => false ),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_update_custom_widget( $input ) {
		$id   = isset( $input['widget_id'] ) ? (int) $input['widget_id'] : 0;
		$spec = is_array( $input['spec'] ?? null ) ? $input['spec'] : array();
		return ELPHMCP_Widget_Store::update( $id, $spec );
	}

	// ---------------------------------------------------------------
	// get-custom-widget
	// ---------------------------------------------------------------

	private function register_get_custom_widget(): void {
		$this->ability_names[] = 'elphmcp/get-custom-widget';
		elphmcp_register_ability(
			'elphmcp/get-custom-widget',
			array(
				'label'               => __( 'Get Custom Widget', 'elphmcp' ),
				'description'         => __( 'Returns a custom widget\'s spec, generated PHP, status, and last error.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_get_custom_widget' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array( 'widget_id' => array( 'type' => 'integer' ) ),
					'required'   => array( 'widget_id' ),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_get_custom_widget( $input ) {
		$id      = isset( $input['widget_id'] ) ? (int) $input['widget_id'] : 0;
		$summary = ELPHMCP_Widget_Store::summary( $id );
		if ( is_wp_error( $summary ) ) {
			return $summary;
		}
		$summary['spec'] = ELPHMCP_Widget_Store::get_spec( $id );
		$summary['php']  = ELPHMCP_Widget_Store::get_php( $id );
		return $summary;
	}

	// ---------------------------------------------------------------
	// list-custom-widgets
	// ---------------------------------------------------------------

	private function register_list_custom_widgets(): void {
		$this->ability_names[] = 'elphmcp/list-custom-widgets';
		elphmcp_register_ability(
			'elphmcp/list-custom-widgets',
			array(
				'label'               => __( 'List Custom Widgets', 'elphmcp' ),
				'description'         => __( 'Lists all generated custom widgets with their status.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_list_custom_widgets' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array( 'status' => array( 'type' => 'string', 'enum' => array( 'active', 'draft', 'any' ) ) ),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array
	 */
	public function execute_list_custom_widgets( $input ): array {
		$status = isset( $input['status'] ) ? (string) $input['status'] : 'any';
		return array( 'widgets' => ELPHMCP_Widget_Store::list_widgets( $status ) );
	}

	// ---------------------------------------------------------------
	// set-widget-status
	// ---------------------------------------------------------------

	private function register_set_widget_status(): void {
		$this->ability_names[] = 'elphmcp/set-widget-status';
		elphmcp_register_ability(
			'elphmcp/set-widget-status',
			array(
				'label'               => __( 'Set Widget Status', 'elphmcp' ),
				'description'         => __( 'Activates or deactivates a custom widget. Activation re-validates the compiled widget and refuses if it would error in Elementor.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_set_widget_status' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'widget_id' => array( 'type' => 'integer' ),
						'status'    => array( 'type' => 'string', 'enum' => array( 'active', 'draft' ) ),
					),
					'required'   => array( 'widget_id', 'status' ),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => false, 'destructive' => false, 'idempotent' => true ),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_set_widget_status( $input ) {
		$id     = isset( $input['widget_id'] ) ? (int) $input['widget_id'] : 0;
		$status = isset( $input['status'] ) ? (string) $input['status'] : '';
		return ELPHMCP_Widget_Store::set_status( $id, $status );
	}

	// ---------------------------------------------------------------
	// delete-custom-widget
	// ---------------------------------------------------------------

	private function register_delete_custom_widget(): void {
		$this->ability_names[] = 'elphmcp/delete-custom-widget';
		elphmcp_register_ability(
			'elphmcp/delete-custom-widget',
			array(
				'label'               => __( 'Delete Custom Widget', 'elphmcp' ),
				'description'         => __( 'Permanently deletes a custom widget and its sandbox file. Requires confirm:true.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_delete_custom_widget' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'widget_id' => array( 'type' => 'integer' ),
						'confirm'   => array( 'type' => 'boolean' ),
					),
					'required'   => array( 'widget_id' ),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => false, 'destructive' => true, 'idempotent' => true ),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_delete_custom_widget( $input ) {
		if ( empty( $input['confirm'] ) ) {
			return new WP_Error( 'confirmation_required', __( 'This operation is irreversible. Pass confirm:true to proceed.', 'elphmcp' ), array( 'status' => 400 ) );
		}
		$id = isset( $input['widget_id'] ) ? (int) $input['widget_id'] : 0;
		return ELPHMCP_Widget_Store::delete( $id );
	}
}
