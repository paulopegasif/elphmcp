<?php
/**
 * Block Builder — 8 MCP abilities over ELPHMCP_Block_Store /
 * ELPHMCP_Block_Generator. Mirrors class-widget-builder-abilities.php for
 * Gutenberg: a structured spec compiles into a sandboxed block.json +
 * render.php pair, editable in the block editor via one shared,
 * hand-written editor script (never AI-generated). All eight ship
 * disabled-by-default (Pro; `manage_options`).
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
class ELPHMCP_Block_Builder_Abilities {

	/** @var string[] */
	private $ability_names = array();

	public function get_ability_names(): array {
		return $this->ability_names;
	}

	public function register(): void {
		$this->register_list_block_control_types();
		$this->register_validate_block_spec();
		$this->register_create_custom_block();
		$this->register_update_custom_block();
		$this->register_get_custom_block();
		$this->register_list_custom_blocks();
		$this->register_set_block_status();
		$this->register_delete_custom_block();
	}

	public function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	private function spec_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'meta'     => array( 'type' => 'object', 'description' => __( '{ title, icon?, category?, keywords?[] }.', 'elphmcp' ) ),
				'controls' => array( 'type' => 'array', 'description' => __( 'List of { name, type, label, default?, options? }, compiled into block.json attributes. Call list-block-control-types first for the allowed types.', 'elphmcp' ) ),
				'render'   => array( 'type' => 'array', 'description' => __( 'Declarative render tree: [{ tag, class?, control?, text?, children?[] }], compiled into render.php. tag from an allowlist; control references a declared control name (escaped per its type); text is a literal string (escaped).', 'elphmcp' ) ),
			),
			'required'   => array( 'controls', 'render' ),
		);
	}

	// ---------------------------------------------------------------
	// list-block-control-types
	// ---------------------------------------------------------------

	private function register_list_block_control_types(): void {
		$this->ability_names[] = 'elphmcp/list-block-control-types';
		elphmcp_register_ability(
			'elphmcp/list-block-control-types',
			array(
				'label'               => __( 'List Block Control Types', 'elphmcp' ),
				'description'         => __( 'Returns the attribute types and template syntax for building block specs. Call this before create-custom-block/validate-block-spec — the AI supplies structured spec data, never raw PHP.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_list_block_control_types' ),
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
	public function execute_list_block_control_types(): array {
		return array(
			'control_types' => array_keys( ELPHMCP_Sandbox_Template_Compiler::CONTROL_TYPES ),
			'render_tags'   => ELPHMCP_Sandbox_Template_Compiler::ALLOWED_TAGS,
			'spec_example'  => array(
				'meta'     => array( 'title' => 'Callout Box', 'icon' => 'megaphone', 'category' => 'elphmcp-custom' ),
				'controls' => array(
					array( 'name' => 'message', 'type' => 'text', 'label' => 'Message', 'default' => 'Sale ends soon!' ),
				),
				'render' => array(
					array( 'tag' => 'div', 'class' => 'elphmcp-callout', 'children' => array(
						array( 'tag' => 'span', 'control' => 'message' ),
					) ),
				),
			),
		);
	}

	// ---------------------------------------------------------------
	// validate-block-spec
	// ---------------------------------------------------------------

	private function register_validate_block_spec(): void {
		$this->ability_names[] = 'elphmcp/validate-block-spec';
		elphmcp_register_ability(
			'elphmcp/validate-block-spec',
			array(
				'label'               => __( 'Validate Block Spec', 'elphmcp' ),
				'description'         => __( 'Validates a block spec and dry-runs the generator without saving.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_validate_block_spec' ),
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
	public function execute_validate_block_spec( $input ): array {
		$spec  = is_array( $input['spec'] ?? null ) ? $input['spec'] : array();
		$check = ELPHMCP_Sandbox_Template_Compiler::validate( $spec );
		if ( ! $check['valid'] ) {
			return array( 'valid' => false, 'errors' => $check['errors'] );
		}
		$json = ELPHMCP_Block_Generator::generate_block_json( $spec, 'elphmcp-custom/block-preview' );
		if ( is_wp_error( $json ) ) {
			return array( 'valid' => false, 'errors' => array( $json->get_error_message() ) );
		}
		$render = ELPHMCP_Block_Generator::generate_render_php( $spec );
		if ( is_wp_error( $render ) ) {
			return array( 'valid' => false, 'errors' => array( $render->get_error_message() ) );
		}
		return array( 'valid' => true, 'errors' => array() );
	}

	// ---------------------------------------------------------------
	// create-custom-block
	// ---------------------------------------------------------------

	private function register_create_custom_block(): void {
		$this->ability_names[] = 'elphmcp/create-custom-block';
		elphmcp_register_ability(
			'elphmcp/create-custom-block',
			array(
				'label'               => __( 'Create Custom Block', 'elphmcp' ),
				'description'         => __( 'Generates a custom Gutenberg block from a spec into an isolated sandbox. Active by default (pass active:false for a draft a human must activate from ELPHMCP > Sandbox).', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_create_custom_block' ),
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
	public function execute_create_custom_block( $input ) {
		$spec   = is_array( $input['spec'] ?? null ) ? $input['spec'] : array();
		$active = ! isset( $input['active'] ) || ! empty( $input['active'] );
		return ELPHMCP_Block_Store::instance()->create( $spec, $active );
	}

	// ---------------------------------------------------------------
	// update-custom-block
	// ---------------------------------------------------------------

	private function register_update_custom_block(): void {
		$this->ability_names[] = 'elphmcp/update-custom-block';
		elphmcp_register_ability(
			'elphmcp/update-custom-block',
			array(
				'label'               => __( 'Update Custom Block', 'elphmcp' ),
				'description'         => __( 'Replaces a custom block\'s spec and regenerates its code.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_update_custom_block' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'block_id' => array( 'type' => 'integer' ),
						'spec'     => $this->spec_schema(),
					),
					'required'   => array( 'block_id', 'spec' ),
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
	public function execute_update_custom_block( $input ) {
		$id   = isset( $input['block_id'] ) ? (int) $input['block_id'] : 0;
		$spec = is_array( $input['spec'] ?? null ) ? $input['spec'] : array();
		return ELPHMCP_Block_Store::instance()->update( $id, $spec );
	}

	// ---------------------------------------------------------------
	// get-custom-block
	// ---------------------------------------------------------------

	private function register_get_custom_block(): void {
		$this->ability_names[] = 'elphmcp/get-custom-block';
		elphmcp_register_ability(
			'elphmcp/get-custom-block',
			array(
				'label'               => __( 'Get Custom Block', 'elphmcp' ),
				'description'         => __( 'Returns a custom block\'s spec, generated code, status, and last error.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_get_custom_block' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array( 'block_id' => array( 'type' => 'integer' ) ),
					'required'   => array( 'block_id' ),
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
	public function execute_get_custom_block( $input ) {
		$id      = isset( $input['block_id'] ) ? (int) $input['block_id'] : 0;
		$store   = ELPHMCP_Block_Store::instance();
		$summary = $store->summary( $id );
		if ( is_wp_error( $summary ) ) {
			return $summary;
		}
		$summary['spec']       = $store->get_spec( $id );
		$summary['block_json'] = $store->get_asset( $id, 'block.json' );
		$summary['render_php'] = $store->get_asset( $id, 'render.php' );
		return $summary;
	}

	// ---------------------------------------------------------------
	// list-custom-blocks
	// ---------------------------------------------------------------

	private function register_list_custom_blocks(): void {
		$this->ability_names[] = 'elphmcp/list-custom-blocks';
		elphmcp_register_ability(
			'elphmcp/list-custom-blocks',
			array(
				'label'               => __( 'List Custom Blocks', 'elphmcp' ),
				'description'         => __( 'Lists all generated custom blocks with their status.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_list_custom_blocks' ),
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
	public function execute_list_custom_blocks( $input ): array {
		$status = isset( $input['status'] ) ? (string) $input['status'] : 'any';
		return array( 'blocks' => ELPHMCP_Block_Store::instance()->list_blocks( $status ) );
	}

	// ---------------------------------------------------------------
	// set-block-status
	// ---------------------------------------------------------------

	private function register_set_block_status(): void {
		$this->ability_names[] = 'elphmcp/set-block-status';
		elphmcp_register_ability(
			'elphmcp/set-block-status',
			array(
				'label'               => __( 'Set Block Status', 'elphmcp' ),
				'description'         => __( 'Activates or deactivates a custom block.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_set_block_status' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'block_id' => array( 'type' => 'integer' ),
						'status'   => array( 'type' => 'string', 'enum' => array( 'active', 'draft' ) ),
					),
					'required'   => array( 'block_id', 'status' ),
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
	public function execute_set_block_status( $input ) {
		$id     = isset( $input['block_id'] ) ? (int) $input['block_id'] : 0;
		$status = isset( $input['status'] ) ? (string) $input['status'] : '';
		return ELPHMCP_Block_Store::instance()->set_status( $id, $status );
	}

	// ---------------------------------------------------------------
	// delete-custom-block
	// ---------------------------------------------------------------

	private function register_delete_custom_block(): void {
		$this->ability_names[] = 'elphmcp/delete-custom-block';
		elphmcp_register_ability(
			'elphmcp/delete-custom-block',
			array(
				'label'               => __( 'Delete Custom Block', 'elphmcp' ),
				'description'         => __( 'Permanently deletes a custom block and its sandbox files. Requires confirm:true.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_delete_custom_block' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'block_id' => array( 'type' => 'integer' ),
						'confirm'  => array( 'type' => 'boolean' ),
					),
					'required'   => array( 'block_id' ),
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
	public function execute_delete_custom_block( $input ) {
		if ( empty( $input['confirm'] ) ) {
			return new WP_Error( 'confirmation_required', __( 'This operation is irreversible. Pass confirm:true to proceed.', 'elphmcp' ), array( 'status' => 400 ) );
		}
		$id = isset( $input['block_id'] ) ? (int) $input['block_id'] : 0;
		return ELPHMCP_Block_Store::instance()->delete( $id );
	}
}
