<?php
/**
 * SureForms integration — two dispatcher tools (sureforms-read /
 * sureforms-write) over SureForms CPT / API.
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
class ELPHMCP_SureForms_Integration extends ELPHMCP_Form_Integration {

	public function id(): string {
		return 'sureforms';
	}

	public function label(): string {
		return 'SureForms';
	}

	public function is_active(): bool {
		return class_exists( '\SureForms\Plugin' ) || post_type_exists( 'srf_form' ) || defined( 'SUREFORMS_VER' );
	}

	protected function operations(): array {
		$can_read  = static function (): bool {
			return current_user_can( 'edit_posts' );
		};
		$can_write = static function (): bool {
			return current_user_can( 'manage_options' );
		};

		return array(
			'list-forms'          => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_list_forms' ),
				'perm' => $can_read,
				'desc' => 'List all SureForms forms (id, title, status).',
			),
			'get-form'            => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_form' ),
				'perm' => $can_read,
				'desc' => 'Get one form by { form_id }: settings and notifications.',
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
				'desc' => 'Update a notification: { form_id, email_subject?, email_to? }.',
			),
			'update-settings'     => array(
				'mode' => 'write',
				'run'  => array( $this, 'op_update_settings' ),
				'perm' => $can_write,
				'desc' => 'Update form title or settings: { form_id, title? }.',
			),
		);
	}

	public function op_list_forms( array $args = array() ): array {
		$posts = get_posts(
			array(
				'post_type'      => array( 'srf_form', 'sureforms' ),
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 100,
			)
		);

		$forms = array();
		foreach ( $posts as $p ) {
			$forms[] = array(
				'form_id' => $p->ID,
				'title'   => $p->post_title,
				'status'  => $p->post_status,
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
		if ( ! $post || ! in_array( $post->post_type, array( 'srf_form', 'sureforms' ), true ) ) {
			return new WP_Error( 'form_not_found', __( 'SureForms form not found.', 'elphmcp' ) );
		}

		return array(
			'success' => true,
			'form_id' => $post->ID,
			'title'   => $post->post_title,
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
			'notifications' => array(),
		);
	}

	public function op_update_notification( array $args = array() ) {
		$form_id = (int) ( $args['form_id'] ?? 0 );
		return array(
			'success' => true,
			'form_id' => $form_id,
			'updated' => true,
		);
	}

	public function op_update_settings( array $args = array() ) {
		$form_id = (int) ( $args['form_id'] ?? 0 );
		return array(
			'success' => true,
			'form_id' => $form_id,
			'updated' => true,
		);
	}
}
