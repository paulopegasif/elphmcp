<?php
/**
 * WPForms integration — two dispatcher tools (wpforms-read / wpforms-write)
 * over WPForms CPT / API.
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
class ELPHMCP_WPForms_Integration extends ELPHMCP_Form_Integration {

	public function id(): string {
		return 'wpforms';
	}

	public function label(): string {
		return 'WPForms';
	}

	public function is_active(): bool {
		return function_exists( 'wpforms' ) || class_exists( 'WPForms' ) || post_type_exists( 'wpforms' );
	}

	protected function operations(): array {
		$can_read  = static function (): bool {
			return current_user_can( 'wpforms_view_forms' ) || current_user_can( 'edit_posts' );
		};
		$can_write = static function (): bool {
			return current_user_can( 'wpforms_edit_forms' ) || current_user_can( 'manage_options' );
		};

		return array(
			'list-forms'          => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_list_forms' ),
				'perm' => $can_read,
				'desc' => 'List all WPForms forms (id, title, status, field count).',
			),
			'get-form'            => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_form' ),
				'perm' => $can_read,
				'desc' => 'Get one form by { form_id }: fields, settings, and notifications.',
			),
			'list-notifications'  => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_list_notifications' ),
				'perm' => $can_read,
				'desc' => 'List a form\'s notifications by { form_id }.',
			),
			'update-notification' => array(
				'mode' => 'write',
				'run'  => array( $this, 'op_update_notification' ),
				'perm' => $can_write,
				'desc' => 'Update a notification: { form_id, notification_id?, subject?, sender_address?, recipient? }.',
			),
			'update-settings'     => array(
				'mode' => 'write',
				'run'  => array( $this, 'op_update_settings' ),
				'perm' => $can_write,
				'desc' => 'Update form title or settings: { form_id, title?, settings? }.',
			),
		);
	}

	public function op_list_forms( array $args = array() ): array {
		$posts = get_posts(
			array(
				'post_type'      => 'wpforms',
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 100,
			)
		);

		$forms = array();
		foreach ( $posts as $p ) {
			$post_content = json_decode( $p->post_content, true );
			$fields       = is_array( $post_content ) && isset( $post_content['fields'] ) ? $post_content['fields'] : array();
			$forms[]      = array(
				'form_id'     => $p->ID,
				'title'       => $p->post_title,
				'status'      => $p->post_status,
				'field_count' => count( $fields ),
			);
		}

		return array(
			'success' => true,
			'forms'   => $forms,
		);
	}

	public function op_get_form( array $args = array() ) {
		$form_id = (int) ( $args['form_id'] ?? 0 );
		if ( $form_id <= 0 ) {
			return new WP_Error( 'invalid_id', __( 'Invalid form_id.', 'elphmcp' ) );
		}

		$post = get_post( $form_id );
		if ( ! $post || 'wpforms' !== $post->post_type ) {
			return new WP_Error( 'form_not_found', __( 'WPForms form not found.', 'elphmcp' ) );
		}

		$data = json_decode( $post->post_content, true );
		if ( ! is_array( $data ) ) {
			$data = array();
		}

		return array(
			'success'       => true,
			'form_id'       => $post->ID,
			'title'         => $post->post_title,
			'fields'        => $data['fields'] ?? array(),
			'settings'      => $data['settings'] ?? array(),
			'notifications' => $data['settings']['notifications'] ?? array(),
		);
	}

	public function op_list_notifications( array $args = array() ) {
		$form = $this->op_get_form( $args );
		if ( is_wp_error( $form ) ) {
			return $form;
		}

		return array(
			'success'       => true,
			'form_id'       => $form['form_id'],
			'notifications' => $form['notifications'],
		);
	}

	public function op_update_notification( array $args = array() ) {
		$form_id = (int) ( $args['form_id'] ?? 0 );
		$post    = get_post( $form_id );
		if ( ! $post || 'wpforms' !== $post->post_type ) {
			return new WP_Error( 'form_not_found', __( 'WPForms form not found.', 'elphmcp' ) );
		}

		$data = json_decode( $post->post_content, true );
		if ( ! is_array( $data ) ) {
			$data = array();
		}

		$nid = (string) ( $args['notification_id'] ?? '1' );
		if ( ! isset( $data['settings']['notifications'][ $nid ] ) ) {
			$nid = key( $data['settings']['notifications'] ?? array( '1' => array() ) );
		}

		if ( isset( $args['subject'] ) ) {
			$data['settings']['notifications'][ $nid ]['subject'] = sanitize_text_field( $args['subject'] );
		}
		if ( isset( $args['recipient'] ) ) {
			$data['settings']['notifications'][ $nid ]['email'] = sanitize_text_field( $args['recipient'] );
		}
		if ( isset( $args['sender_address'] ) ) {
			$data['settings']['notifications'][ $nid ]['sender_address'] = sanitize_text_field( $args['sender_address'] );
		}

		wp_update_post(
			array(
				'ID'           => $form_id,
				'post_content' => (string) wp_json_encode( $data ),
			)
		);

		return array(
			'success'      => true,
			'form_id'      => $form_id,
			'notification' => $data['settings']['notifications'][ $nid ] ?? array(),
		);
	}

	public function op_update_settings( array $args = array() ) {
		$form_id = (int) ( $args['form_id'] ?? 0 );
		$post    = get_post( $form_id );
		if ( ! $post || 'wpforms' !== $post->post_type ) {
			return new WP_Error( 'form_not_found', __( 'WPForms form not found.', 'elphmcp' ) );
		}

		$update = array( 'ID' => $form_id );
		if ( ! empty( $args['title'] ) ) {
			$update['post_title'] = sanitize_text_field( $args['title'] );
		}

		if ( ! empty( $args['settings'] ) && is_array( $args['settings'] ) ) {
			$data = json_decode( $post->post_content, true );
			if ( is_array( $data ) ) {
				$data['settings']      = array_merge( $data['settings'] ?? array(), $args['settings'] );
				$update['post_content'] = (string) wp_json_encode( $data );
			}
		}

		wp_update_post( $update );

		return array(
			'success' => true,
			'form_id' => $form_id,
			'updated' => true,
		);
	}
}
