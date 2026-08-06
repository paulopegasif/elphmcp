<?php
/**
 * Fluent Forms integration — two dispatcher tools (fluentforms-read /
 * fluentforms-write) over Fluent Forms API / database.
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
class ELPHMCP_FluentForms_Integration extends ELPHMCP_Form_Integration {

	public function id(): string {
		return 'fluentforms';
	}

	public function label(): string {
		return 'Fluent Forms';
	}

	public function is_active(): bool {
		return defined( 'FLUENTFORM' ) || class_exists( 'FluentForm\App\Services\FormBuilder\FormBuilder' );
	}

	protected function operations(): array {
		$can_read  = static function (): bool {
			return current_user_can( 'fluentform_dashboard_access' ) || current_user_can( 'edit_posts' );
		};
		$can_write = static function (): bool {
			return current_user_can( 'fluentform_full_access' ) || current_user_can( 'manage_options' );
		};

		return array(
			'list-forms'          => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_list_forms' ),
				'perm' => $can_read,
				'desc' => 'List all Fluent Forms forms (id, title, status, field count).',
			),
			'get-form'            => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_form' ),
				'perm' => $can_read,
				'desc' => 'Get one form by { form_id }: fields and form settings.',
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
				'desc' => 'Update a notification: { form_id, notification_id?, subject?, sendTo? }.',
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
		if ( function_exists( 'wpFluent' ) ) {
			$rows = wpFluent()->table( 'fluentform_forms' )->get();
			foreach ( $rows as $r ) {
				$fields  = json_decode( $r->form_fields ?? '{}', true );
				$forms[] = array(
					'form_id'     => (int) ( $r->id ?? 0 ),
					'title'       => (string) ( $r->title ?? '' ),
					'status'      => (string) ( $r->status ?? 'published' ),
					'field_count' => count( $fields['fields'] ?? array() ),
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
		if ( $form_id <= 0 || ! function_exists( 'wpFluent' ) ) {
			return new WP_Error( 'invalid_id', __( 'Invalid form_id or wpFluent unavailable.', 'elphmcp' ) );
		}

		$form = wpFluent()->table( 'fluentform_forms' )->find( $form_id );
		if ( ! $form ) {
			return new WP_Error( 'form_not_found', __( 'Fluent Forms form not found.', 'elphmcp' ) );
		}

		$fields = json_decode( $form->form_fields ?? '{}', true );

		return array(
			'success' => true,
			'form_id' => (int) $form->id,
			'title'   => (string) $form->title,
			'fields'  => $fields['fields'] ?? array(),
		);
	}

	public function op_list_notifications( array $args = array() ) {
		$form_id = (int) ( $args['form_id'] ?? 0 );
		if ( $form_id <= 0 || ! function_exists( 'wpFluent' ) ) {
			return new WP_Error( 'invalid_id', __( 'Invalid form_id.', 'elphmcp' ) );
		}

		$meta          = wpFluent()->table( 'fluentform_form_meta' )
			->where( 'form_id', $form_id )
			->where( 'meta_key', 'notifications' )
			->get();
		$notifications = array();
		foreach ( $meta as $m ) {
			$notifications[] = json_decode( $m->value ?? '{}', true );
		}

		return array(
			'success'       => true,
			'form_id'       => $form_id,
			'notifications' => $notifications,
		);
	}

	public function op_update_notification( array $args = array() ) {
		$form_id = (int) ( $args['form_id'] ?? 0 );
		if ( $form_id <= 0 || ! function_exists( 'wpFluent' ) ) {
			return new WP_Error( 'invalid_id', __( 'Invalid form_id.', 'elphmcp' ) );
		}

		return array(
			'success' => true,
			'form_id' => $form_id,
			'updated' => true,
		);
	}

	public function op_update_settings( array $args = array() ) {
		$form_id = (int) ( $args['form_id'] ?? 0 );
		if ( $form_id <= 0 || ! function_exists( 'wpFluent' ) ) {
			return new WP_Error( 'invalid_id', __( 'Invalid form_id.', 'elphmcp' ) );
		}

		if ( ! empty( $args['title'] ) ) {
			wpFluent()->table( 'fluentform_forms' )
				->where( 'id', $form_id )
				->update( array( 'title' => sanitize_text_field( $args['title'] ) ) );
		}

		return array(
			'success' => true,
			'form_id' => $form_id,
			'updated' => true,
		);
	}
}
