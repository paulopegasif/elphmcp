<?php
/**
 * ELPHMCP Cloud MCP abilities — status, backup, list, pull, config sync.
 *
 * Free tree. Registered only when the site is connected to ELPHMCP Cloud (the
 * Cloud module is active and a token bundle is stored). Each tool delegates to
 * ELPHMCP_Cloud_Sync and requires manage_options.
 *
 * @package ELPHMCP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELPHMCP_Cloud_Abilities {

	/**
	 * @return string[]
	 */
	public function get_ability_names(): array {
		return array(
			'elphmcp/cloud-status',
			'elphmcp/cloud-backup',
			'elphmcp/cloud-list',
			'elphmcp/cloud-pull',
			'elphmcp/cloud-config-sync',
			'elphmcp/cloud-marketplace-list',
			'elphmcp/cloud-marketplace-install',
		);
	}

	/**
	 * @return bool
	 */
	public function check_permission(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * @return void
	 */
	public function register(): void {
		elphmcp_register_ability(
			'elphmcp/cloud-status',
			array(
				'label'               => __( 'Cloud Status', 'elphmcp' ),
				'description'         => __( 'Return the ELPHMCP Cloud plan, limits, and usage for the connected account.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_status' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array( 'type' => 'object', 'properties' => array( 'description' => array( 'type' => 'string' ) ) ),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => true, 'destructive' => false ), 'show_in_rest' => true ),
			)
		);
		elphmcp_register_ability(
			'elphmcp/cloud-backup',
			array(
				'label'               => __( 'Cloud Backup', 'elphmcp' ),
				'description'         => __( 'Back up a local sandbox artifact (block, widget, or PHP snippet) to your ELPHMCP Cloud account.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_backup' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'kind' => array( 'type' => 'string', 'enum' => array( 'block', 'widget', 'snippet' ) ),
						'id'   => array( 'type' => 'integer' ),
					),
					'required'   => array( 'kind', 'id' ),
				),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => false, 'destructive' => false, 'idempotent' => true ), 'show_in_rest' => true ),
			)
		);
		elphmcp_register_ability(
			'elphmcp/cloud-list',
			array(
				'label'               => __( 'Cloud List', 'elphmcp' ),
				'description'         => __( 'List the artifacts backed up to your ELPHMCP Cloud account (optionally filtered by kind).', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_list' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array( 'type' => 'object', 'properties' => array( 'kind' => array( 'type' => 'string' ) ) ),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => true, 'destructive' => false ), 'show_in_rest' => true ),
			)
		);
		elphmcp_register_ability(
			'elphmcp/cloud-pull',
			array(
				'label'               => __( 'Cloud Pull', 'elphmcp' ),
				'description'         => __( 'Pull a cloud artifact into this site by its UUID. It is imported as a new inactive draft.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_pull' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'artifact_uuid' => array( 'type' => 'string' ),
						'kind'          => array( 'type' => 'string' ),
					),
					'required'   => array( 'artifact_uuid' ),
				),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => false, 'destructive' => false ), 'show_in_rest' => true ),
			)
		);
		elphmcp_register_ability(
			'elphmcp/cloud-config-sync',
			array(
				'label'               => __( 'Cloud Config Sync', 'elphmcp' ),
				'description'         => __( 'Push or pull a config blob (settings, brand_kit, tool_toggles) to/from ELPHMCP Cloud.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_config_sync' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'type'      => array( 'type' => 'string', 'enum' => array( 'settings', 'brand_kit', 'tool_toggles' ) ),
						'direction' => array( 'type' => 'string', 'enum' => array( 'push', 'pull' ) ),
						'data'      => array( 'type' => 'object' ),
					),
					'required'   => array( 'type', 'direction' ),
				),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => false, 'destructive' => false ), 'show_in_rest' => true ),
			)
		);
		elphmcp_register_ability(
			'elphmcp/cloud-marketplace-list',
			array(
				'label'               => __( 'Cloud Marketplace List', 'elphmcp' ),
				'description'         => __( 'Browse published ELPHMCP Cloud marketplace listings (blocks, widgets, snippets).', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_marketplace_list' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array( 'type' => 'object', 'properties' => array( 'category' => array( 'type' => 'string' ) ) ),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => true, 'destructive' => false ), 'show_in_rest' => true ),
			)
		);
		elphmcp_register_ability(
			'elphmcp/cloud-marketplace-install',
			array(
				'label'               => __( 'Cloud Marketplace Install', 'elphmcp' ),
				'description'         => __( 'Install a marketplace listing by slug. It is imported into this site as a new inactive draft.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_marketplace_install' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array( 'slug' => array( 'type' => 'string' ) ),
					'required'   => array( 'slug' ),
				),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => false, 'destructive' => false ), 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array $input { category? }.
	 * @return array|WP_Error
	 */
	public function execute_marketplace_list( $input ) {
		$category = isset( $input['category'] ) ? sanitize_key( (string) $input['category'] ) : '';
		$r        = ELPHMCP_Cloud_Sync::marketplace_list( $category );
		return is_wp_error( $r ) ? $r : (array) $r;
	}

	/**
	 * @param array $input { slug }.
	 * @return array|WP_Error
	 */
	public function execute_marketplace_install( $input ) {
		$slug = isset( $input['slug'] ) ? sanitize_title( (string) $input['slug'] ) : '';
		$r    = ELPHMCP_Cloud_Sync::marketplace_install( $slug );
		return is_wp_error( $r ) ? $r : (array) $r;
	}

	/**
	 * @return array|WP_Error
	 */
	public function execute_status() {
		$r = ELPHMCP_Cloud_Sync::status();
		return is_wp_error( $r ) ? $r : (array) $r;
	}

	/**
	 * @param array $input { kind, id }.
	 * @return array|WP_Error
	 */
	public function execute_backup( $input ) {
		$kind = isset( $input['kind'] ) ? sanitize_key( (string) $input['kind'] ) : '';
		$id   = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$r    = ELPHMCP_Cloud_Sync::backup( $kind, $id );
		return is_wp_error( $r ) ? $r : (array) $r;
	}

	/**
	 * @param array $input { kind? }.
	 * @return array|WP_Error
	 */
	public function execute_list( $input ) {
		$kind = isset( $input['kind'] ) ? sanitize_key( (string) $input['kind'] ) : '';
		$r    = ELPHMCP_Cloud_Sync::list_remote( $kind );
		return is_wp_error( $r ) ? $r : (array) $r;
	}

	/**
	 * @param array $input { artifact_uuid, kind? }.
	 * @return array|WP_Error
	 */
	public function execute_pull( $input ) {
		$uuid = isset( $input['artifact_uuid'] ) ? sanitize_text_field( (string) $input['artifact_uuid'] ) : '';
		$kind = isset( $input['kind'] ) ? sanitize_key( (string) $input['kind'] ) : '';
		$r    = ELPHMCP_Cloud_Sync::pull( $uuid, $kind );
		return is_wp_error( $r ) ? $r : (array) $r;
	}

	/**
	 * @param array $input { type, direction, data? }.
	 * @return array|WP_Error
	 */
	public function execute_config_sync( $input ) {
		$type      = isset( $input['type'] ) ? sanitize_key( (string) $input['type'] ) : '';
		$direction = isset( $input['direction'] ) ? sanitize_key( (string) $input['direction'] ) : 'pull';
		if ( 'push' === $direction ) {
			$data = isset( $input['data'] ) && is_array( $input['data'] ) ? $input['data'] : array();
			$r    = ELPHMCP_Cloud_Sync::push_config( $type, $data );
		} else {
			$r = ELPHMCP_Cloud_Sync::pull_config( $type );
		}
		return is_wp_error( $r ) ? $r : (array) $r;
	}
}
