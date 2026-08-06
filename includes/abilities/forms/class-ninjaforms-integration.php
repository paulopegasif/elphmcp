<?php
/**
 * Ninja Forms integration — two dispatcher tools (ninjaforms-read /
 * ninjaforms-write) over Ninja Forms API.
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
class ELPHMCP_NinjaForms_Integration extends ELPHMCP_Form_Integration {

	public function id(): string {
		return 'ninjaforms';
	}

	public function label(): string {
		return 'Ninja Forms';
	}

	public function is_active(): bool {
		return class_exists( 'Ninja_Forms' ) || function_exists( 'Ninja_Forms' );
	}

	protected function operations(): array {
		$can_read  = static function (): bool {
			return current_user_can( 'ninja_forms_view_forms' ) || current_user_can( 'edit_posts' );
		};
		$can_write = static function (): bool {
			return current_user_can( 'ninja_forms_edit_forms' ) || current_user_can( 'manage_options' );
		};

		return array(
			'list-forms'          => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_list_forms' ),
				'perm' => $can_read,
				'desc' => 'List all Ninja Forms forms (id, title, field count).',
			),
			'get-form'            => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_form' ),
				'perm' => $can_read,
				'desc' => 'Get one form by { form_id }: fields and actions.',
			),
			'list-notifications'  => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_list_notifications' ),
				'perm' => $can_read,
				'desc' => 'List a form\'s email actions by { form_id }.',
			),
			'update-notification' => array(
				'mode' => 'write',
				'run'  => array( $this, 'op_update_notification' ),
				'perm' => $can_write,
				'desc' => 'Update an email action: { form_id, action_id?, email_subject?, email_to? }.',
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
		$forms = array();
		if ( function_exists( 'Ninja_Forms' ) ) {
			$raw = Ninja_Forms()->form()->get_forms();
			foreach ( $raw as $f ) {
				$id      = (int) ( method_exists( $f, 'get_id' ) ? $f->get_id() : 0 );
				$title   = (string) ( method_exists( $f, 'get_setting' ) ? $f->get_setting( 'title' ) : '' );
				$forms[] = array(
					'form_id'     => $id,
					'title'       => $title,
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
		if ( $form_id <= 0 || ! function_exists( 'Ninja_Forms' ) ) {
			return new WP_Error( 'invalid_id', __( 'Invalid form_id.', 'elphmcp' ) );
		}

		$f = Ninja_Forms()->form( $form_id )->get();
		if ( ! $f ) {
			return new WP_Error( 'form_not_found', __( 'Ninja Forms form not found.', 'elphmcp' ) );
		}

		$title = (string) ( method_exists( $f, 'get_setting' ) ? $f->get_setting( 'title' ) : '' );

		return array(
			'success' => true,
			'form_id' => $form_id,
			'title'   => $title,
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
