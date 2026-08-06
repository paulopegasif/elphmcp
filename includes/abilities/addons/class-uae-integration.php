<?php
/**
 * Ultimate Addons for Elementor (UAE) integration.
 *
 * Handles both the standalone Pro widget pack (`uael-*` widgets) and the free
 * Header Footer Elementor plugin (`elementor-hf` templates and `hfe-*` widgets).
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
class ELPHMCP_UAE_Integration extends ELPHMCP_Addon_Pack_Integration {

	public function id(): string {
		return 'uae';
	}

	public function label(): string {
		return 'Ultimate Addons for Elementor';
	}

	public function prefix(): string {
		return 'uael-';
	}

	public function templates_available(): bool {
		return class_exists( 'Header_Footer_Elementor' ) || defined( 'HFE_VER' ) || post_type_exists( 'elementor-hf' );
	}

	public function pro_pack_available(): bool {
		return defined( 'UAEL_VER' ) || class_exists( 'UAEL_Loader' );
	}

	public function is_active(): bool {
		return $this->templates_available() || $this->pro_pack_available();
	}

	public function write_tool(): string {
		return 'elphmcp/uae-write';
	}

	public function get_ability_names(): array {
		if ( $this->templates_available() ) {
			return array( $this->read_tool(), $this->write_tool() );
		}
		return array( $this->read_tool() );
	}

	public function can_write(): bool {
		return current_user_can( 'manage_options' );
	}

	public function register(): void {
		parent::register();

		if ( $this->templates_available() ) {
			elphmcp_register_ability(
				$this->write_tool(),
				array(
					'label'               => $this->label() . ' Write',
					'description'         => __( 'Create, update, and manage Header Footer Elementor templates and display conditions.', 'elphmcp' ),
					'category'            => 'elphmcp',
					'execute_callback'    => array( $this, 'dispatch_write' ),
					'permission_callback' => array( $this, 'can_write' ),
					'input_schema'        => array(
						'type'       => 'object',
						'properties' => array(
							'op'   => array( 'type' => 'string' ),
							'args' => array( 'type' => 'object' ),
						),
						'required'   => array( 'op' ),
					),
					'meta'                => array(
						'annotations'  => array( 'readonly' => false, 'destructive' => true, 'idempotent' => false ),
						'show_in_rest' => true,
					),
				)
			);
		}
	}

	public function dispatch_read( array $params = array() ) {
		$op   = (string) ( $params['op'] ?? '' );
		$args = (array) ( $params['args'] ?? array() );

		if ( 'list-templates' === $op || 'get-template' === $op ) {
			if ( ! $this->templates_available() ) {
				return new WP_Error( 'templates_unavailable', __( 'Header Footer Elementor templates are not available on this site.', 'elphmcp' ) );
			}
			return 'list-templates' === $op ? $this->op_list_templates( $args ) : $this->op_get_template( $args );
		}

		return parent::dispatch_read( $params );
	}

	public function dispatch_write( array $params = array() ) {
		$op   = (string) ( $params['op'] ?? '' );
		$args = (array) ( $params['args'] ?? array() );

		switch ( $op ) {
			case 'create-template':
				return $this->op_create_template( $args );
			case 'update-template':
				return $this->op_update_template( $args );
			case 'delete-template':
				return $this->op_delete_template( $args );
			default:
				return new WP_Error(
					'invalid_operation',
					/* translators: %s: operation name */
					sprintf( __( 'Unknown write operation: %s', 'elphmcp' ), $op )
				);
		}
	}

	public function op_list_templates( array $args = array() ): array {
		$posts = get_posts(
			array(
				'post_type'      => 'elementor-hf',
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 100,
			)
		);

		$templates = array();
		foreach ( $posts as $p ) {
			$type        = get_post_meta( $p->ID, 'ehf_template_type', true );
			$templates[] = array(
				'template_id' => $p->ID,
				'title'       => $p->post_title,
				'type'        => (string) ( $type ?: 'type_header' ),
				'status'      => $p->post_status,
			);
		}

		return array(
			'success'   => true,
			'templates' => $templates,
		);
	}

	public function op_get_template( array $args = array() ) {
		$id = (int) ( $args['template_id'] ?? 0 );
		if ( $id <= 0 ) {
			return new WP_Error( 'invalid_id', __( 'Invalid template_id.', 'elphmcp' ) );
		}

		$post = get_post( $id );
		if ( ! $post || 'elementor-hf' !== $post->post_type ) {
			return new WP_Error( 'not_found', __( 'HFE template not found.', 'elphmcp' ) );
		}

		return array(
			'success'     => true,
			'template_id' => $post->ID,
			'title'       => $post->post_title,
			'type'        => (string) get_post_meta( $post->ID, 'ehf_template_type', true ),
		);
	}

	public function op_create_template( array $args = array() ) {
		$title = sanitize_text_field( (string) ( $args['title'] ?? __( 'HFE Template', 'elphmcp' ) ) );
		$type  = sanitize_text_field( (string) ( $args['type'] ?? 'type_header' ) );

		$id = wp_insert_post(
			array(
				'post_type'   => 'elementor-hf',
				'post_status' => 'publish',
				'post_title'  => $title,
			)
		);

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		update_post_meta( $id, 'ehf_template_type', $type );

		return array(
			'success'     => true,
			'template_id' => $id,
			'title'       => $title,
			'type'        => $type,
		);
	}

	public function op_update_template( array $args = array() ) {
		$id   = (int) ( $args['template_id'] ?? 0 );
		$post = get_post( $id );
		if ( ! $post || 'elementor-hf' !== $post->post_type ) {
			return new WP_Error( 'not_found', __( 'HFE template not found.', 'elphmcp' ) );
		}

		if ( ! empty( $args['title'] ) ) {
			wp_update_post(
				array(
					'ID'         => $id,
					'post_title' => sanitize_text_field( $args['title'] ),
				)
			);
		}

		if ( ! empty( $args['type'] ) ) {
			update_post_meta( $id, 'ehf_template_type', sanitize_text_field( $args['type'] ) );
		}

		return array(
			'success'     => true,
			'template_id' => $id,
			'updated'     => true,
		);
	}

	public function op_delete_template( array $args = array() ) {
		$id   = (int) ( $args['template_id'] ?? 0 );
		$post = get_post( $id );
		if ( ! $post || 'elementor-hf' !== $post->post_type ) {
			return new WP_Error( 'not_found', __( 'HFE template not found.', 'elphmcp' ) );
		}

		wp_delete_post( $id, true );

		return array(
			'success'     => true,
			'template_id' => $id,
			'deleted'     => true,
		);
	}
}
