<?php
/**
 * Gravity Forms integration — two dispatcher tools (gravityforms-read /
 * gravityforms-write) over the GFAPI class.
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
class ELPHMCP_GravityForms_Integration extends ELPHMCP_Form_Integration {

	public function id(): string {
		return 'gravityforms';
	}

	public function label(): string {
		return 'Gravity Forms';
	}

	public function is_active(): bool {
		return class_exists( 'GFAPI' ) || class_exists( 'GFForms' );
	}

	protected function operations(): array {
		$can_read  = static function (): bool {
			return current_user_can( 'gform_full_access' ) || current_user_can( 'edit_posts' );
		};
		$can_write = static function (): bool {
			return current_user_can( 'gform_full_access' ) || current_user_can( 'manage_options' );
		};

		return array(
			'list-forms'          => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_list_forms' ),
				'perm' => $can_read,
				'desc' => 'List all Gravity Forms forms (id, title, is_active, field count).',
			),
			'get-form'            => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_form' ),
				'perm' => $can_read,
				'desc' => 'Get one form by { form_id }: fields, notifications, and confirmations.',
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
				'desc' => 'Update a notification: { form_id, notification_id?, subject?, to?, fromName? }.',
			),
			'update-settings'     => array(
				'mode' => 'write',
				'run'  => array( $this, 'op_update_settings' ),
				'perm' => $can_write,
				'desc' => 'Update form title or settings: { form_id, title?, description? }.',
			),
		);
	}

	public function op_list_forms( array $args = array() ): array {
		if ( ! class_exists( 'GFAPI' ) ) {
			return array( 'success' => false, 'forms' => array() );
		}

		$raw   = GFAPI::get_forms();
		$forms = array();
		if ( is_array( $raw ) ) {
			foreach ( $raw as $f ) {
				$forms[] = array(
					'form_id'     => (int) ( $f['id'] ?? 0 ),
					'title'       => (string) ( $f['title'] ?? '' ),
					'is_active'   => (bool) ( $f['is_active'] ?? true ),
					'field_count' => count( $f['fields'] ?? array() ),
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
		if ( $form_id <= 0 || ! class_exists( 'GFAPI' ) ) {
			return new WP_Error( 'invalid_id', __( 'Invalid form_id or GFAPI missing.', 'elphmcp' ) );
		}

		$form = GFAPI::get_form( $form_id );
		if ( ! $form ) {
			return new WP_Error( 'form_not_found', __( 'Gravity Forms form not found.', 'elphmcp' ) );
		}

		return array(
			'success'       => true,
			'form_id'       => (int) ( $form['id'] ?? 0 ),
			'title'         => (string) ( $form['title'] ?? '' ),
			'fields'        => $form['fields'] ?? array(),
			'notifications' => $form['notifications'] ?? array(),
			'confirmations' => $form['confirmations'] ?? array(),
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
		if ( $form_id <= 0 || ! class_exists( 'GFAPI' ) ) {
			return new WP_Error( 'invalid_id', __( 'Invalid form_id.', 'elphmcp' ) );
		}

		$form = GFAPI::get_form( $form_id );
		if ( ! $form ) {
			return new WP_Error( 'form_not_found', __( 'Form not found.', 'elphmcp' ) );
		}

		$nid = (string) ( $args['notification_id'] ?? '' );
		if ( '' === $nid && ! empty( $form['notifications'] ) ) {
			$nid = key( $form['notifications'] );
		}

		if ( isset( $form['notifications'][ $nid ] ) ) {
			if ( isset( $args['subject'] ) ) {
				$form['notifications'][ $nid ]['subject'] = sanitize_text_field( $args['subject'] );
			}
			if ( isset( $args['to'] ) ) {
				$form['notifications'][ $nid ]['to'] = sanitize_text_field( $args['to'] );
			}
			if ( isset( $args['fromName'] ) ) {
				$form['notifications'][ $nid ]['fromName'] = sanitize_text_field( $args['fromName'] );
			}

			GFAPI::update_form( $form );
		}

		return array(
			'success'      => true,
			'form_id'      => $form_id,
			'notification' => $form['notifications'][ $nid ] ?? array(),
		);
	}

	public function op_update_settings( array $args = array() ) {
		$form_id = (int) ( $args['form_id'] ?? 0 );
		if ( $form_id <= 0 || ! class_exists( 'GFAPI' ) ) {
			return new WP_Error( 'invalid_id', __( 'Invalid form_id.', 'elphmcp' ) );
		}

		$form = GFAPI::get_form( $form_id );
		if ( ! $form ) {
			return new WP_Error( 'form_not_found', __( 'Form not found.', 'elphmcp' ) );
		}

		if ( ! empty( $args['title'] ) ) {
			$form['title'] = sanitize_text_field( $args['title'] );
		}
		if ( isset( $args['description'] ) ) {
			$form['description'] = sanitize_text_field( $args['description'] );
		}

		GFAPI::update_form( $form );

		return array(
			'success' => true,
			'form_id' => $form_id,
			'updated' => true,
		);
	}
}
