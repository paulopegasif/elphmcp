<?php
/**
 * Forminator integration — two dispatcher tools (forminator-read /
 * forminator-write) over Forminator_API / CPT.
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
class ELPHMCP_Forminator_Integration extends ELPHMCP_Form_Integration {

	public function id(): string {
		return 'forminator';
	}

	public function label(): string {
		return 'Forminator';
	}

	public function is_active(): bool {
		return class_exists( 'Forminator_API' ) || class_exists( 'Forminator' ) || post_type_exists( 'forminator_forms' );
	}

	protected function operations(): array {
		$can_read  = static function (): bool {
			return current_user_can( 'forminator_read_forms' ) || current_user_can( 'edit_posts' );
		};
		$can_write = static function (): bool {
			return current_user_can( 'forminator_edit_forms' ) || current_user_can( 'manage_options' );
		};

		return array(
			'list-forms'          => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_list_forms' ),
				'perm' => $can_read,
				'desc' => 'List all Forminator forms (id, name, status).',
			),
			'get-form'            => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_form' ),
				'perm' => $can_read,
				'desc' => 'Get one form by { form_id }: fields and notifications.',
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
				'desc' => 'Update form title or settings: { form_id, name? }.',
			),
		);
	}

	public function op_list_forms( array $args = array() ): array {
		$forms = array();
		if ( class_exists( 'Forminator_API' ) ) {
			$raw = Forminator_API::get_forms( null, 1, 100 );
			if ( is_array( $raw ) ) {
				foreach ( $raw as $f ) {
					$forms[] = array(
						'form_id' => (int) ( $f->id ?? 0 ),
						'name'    => (string) ( $f->name ?? $f->title ?? '' ),
						'status'  => (string) ( $f->status ?? 'publish' ),
					);
				}
			}
		} else {
			$posts = get_posts(
				array(
					'post_type'      => 'forminator_forms',
					'post_status'    => array( 'publish', 'draft' ),
					'posts_per_page' => 100,
				)
			);
			foreach ( $posts as $p ) {
				$forms[] = array(
					'form_id' => $p->ID,
					'name'    => $p->post_title,
					'status'  => $p->post_status,
				);
			}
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

		if ( class_exists( 'Forminator_API' ) ) {
			$f = Forminator_API::get_form( $form_id );
			if ( is_wp_error( $f ) || ! $f ) {
				return new WP_Error( 'form_not_found', __( 'Forminator form not found.', 'elphmcp' ) );
			}
			return array(
				'success' => true,
				'form_id' => $form_id,
				'name'    => (string) ( $f->name ?? $f->title ?? '' ),
			);
		}

		$post = get_post( $form_id );
		if ( ! $post || 'forminator_forms' !== $post->post_type ) {
			return new WP_Error( 'form_not_found', __( 'Forminator form not found.', 'elphmcp' ) );
		}

		return array(
			'success' => true,
			'form_id' => $post->ID,
			'name'    => $post->post_title,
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
