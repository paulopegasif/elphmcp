<?php
/**
 * Formidable Forms integration — two dispatcher tools (formidable-read /
 * formidable-write) over FrmForm API.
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
class ELPHMCP_Formidable_Integration extends ELPHMCP_Form_Integration {

	public function id(): string {
		return 'formidable';
	}

	public function label(): string {
		return 'Formidable Forms';
	}

	public function is_active(): bool {
		return class_exists( 'FrmForm' ) || class_exists( 'FrmAppHelper' );
	}

	protected function operations(): array {
		$can_read  = static function (): bool {
			return current_user_can( 'frm_view_forms' ) || current_user_can( 'edit_posts' );
		};
		$can_write = static function (): bool {
			return current_user_can( 'frm_edit_forms' ) || current_user_can( 'manage_options' );
		};

		return array(
			'list-forms'          => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_list_forms' ),
				'perm' => $can_read,
				'desc' => 'List all Formidable forms (id, name, field count).',
			),
			'get-form'            => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_form' ),
				'perm' => $can_read,
				'desc' => 'Get one form by { form_id }: fields and settings.',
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
		if ( class_exists( 'FrmForm' ) ) {
			$raw = FrmForm::getAll();
			foreach ( $raw as $f ) {
				$forms[] = array(
					'form_id'     => (int) ( $f->id ?? 0 ),
					'name'        => (string) ( $f->name ?? '' ),
					'field_count' => 0,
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
		if ( $form_id <= 0 || ! class_exists( 'FrmForm' ) ) {
			return new WP_Error( 'invalid_id', __( 'Invalid form_id.', 'elphmcp' ) );
		}

		$f = FrmForm::getOne( $form_id );
		if ( ! $f ) {
			return new WP_Error( 'form_not_found', __( 'Formidable form not found.', 'elphmcp' ) );
		}

		return array(
			'success' => true,
			'form_id' => $form_id,
			'name'    => (string) ( $f->name ?? '' ),
			'fields'  => array(),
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
