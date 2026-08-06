<?php
/**
 * MCP Memory Abilities.
 *
 * Exposes recall, remember, and save-session-summary tools.
 *
 * @package ELPHMCP
 * @since   3.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @since 3.7.0
 */
class ELPHMCP_Memory_Abilities {

	/**
	 * Returns the registered tool names.
	 *
	 * @return string[]
	 */
	public function get_ability_names(): array {
		return array(
			'elphmcp/recall',
			'elphmcp/remember',
			'elphmcp/save-session-summary',
		);
	}

	/**
	 * Registers the memory tools.
	 */
	public function register(): void {
		elphmcp_register_ability(
			'elphmcp/recall',
			array(
				'label'               => __( 'Recall Project Memory', 'elphmcp' ),
				'description'         => __( 'Read active project memory guidance and session summary history.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'tool_recall' ),
				'permission_callback' => array( $this, 'can_recall' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'limit' => array( 'type' => 'integer' ),
					),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
					'show_in_rest' => true,
				),
			)
		);

		elphmcp_register_ability(
			'elphmcp/remember',
			array(
				'label'               => __( 'Remember Guidance', 'elphmcp' ),
				'description'         => __( 'Propose a new rule, fact, guardrail, or convention to the project memory. Lands as pending until approved by an admin.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'tool_remember' ),
				'permission_callback' => array( $this, 'can_remember' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'body' => array( 'type' => 'string' ),
						'type' => array( 'type' => 'string' ),
					),
					'required'   => array( 'body' ),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => false, 'destructive' => false, 'idempotent' => false ),
					'show_in_rest' => true,
				),
			)
		);

		elphmcp_register_ability(
			'elphmcp/save-session-summary',
			array(
				'label'               => __( 'Save Session Summary', 'elphmcp' ),
				'description'         => __( 'Save a summary of the current session work, including a rollup digest of actual changes from the change ledger.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'tool_save_session_summary' ),
				'permission_callback' => array( $this, 'can_remember' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'summary'      => array( 'type' => 'string' ),
						'digest_since' => array( 'type' => 'integer' ),
					),
					'required'   => array( 'summary' ),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => false, 'destructive' => false, 'idempotent' => false ),
					'show_in_rest' => true,
				),
			)
		);
	}

	public function can_recall(): bool {
		return current_user_can( 'edit_posts' );
	}

	public function can_remember(): bool {
		return current_user_can( 'edit_posts' );
	}

	public function tool_recall( array $params = array() ): array {
		$store     = ELPHMCP_Memory_Store::instance();
		$guidances = $store->get_approved_guidance();

		$limit    = (int) ( $params['limit'] ?? 5 );
		$sessions = $store->get_guidance(
			array(
				'post_status'    => 'publish',
				'meta_key'       => '_elphmcp_memory_type',
				'meta_value'     => 'session',
				'posts_per_page' => $limit,
			)
		);

		$memory_list = array();
		foreach ( $guidances as $g ) {
			$memory_list[] = array(
				'id'      => $g->ID,
				'type'    => (string) get_post_meta( $g->ID, '_elphmcp_memory_type', true ),
				'content' => $g->post_content,
			);
		}

		$session_list = array();
		foreach ( $sessions as $s ) {
			$session_list[] = array(
				'id'      => $s->ID,
				'date'    => $s->post_date,
				'summary' => $s->post_content,
			);
		}

		return array(
			'success'  => true,
			'guidance' => $memory_list,
			'sessions' => $session_list,
		);
	}

	public function tool_remember( array $params = array() ) {
		$body = trim( (string) ( $params['body'] ?? '' ) );
		$type = sanitize_key( (string) ( $params['type'] ?? 'guidance' ) );

		if ( '' === $body ) {
			return new WP_Error( 'empty_body', __( 'Guidance content cannot be empty.', 'elphmcp' ) );
		}

		$store   = ELPHMCP_Memory_Store::instance();
		$post_id = $store->add_guidance(
			array(
				'body'   => $body,
				'type'   => $type,
				'source' => 'agent',
				'status' => 'pending',
			)
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		return array(
			'success' => true,
			'id'      => $post_id,
			'status'  => 'pending',
			'message' => __( 'Guidance entry proposed successfully. Pending admin approval.', 'elphmcp' ),
		);
	}

	public function tool_save_session_summary( array $params = array() ) {
		$summary      = trim( (string) ( $params['summary'] ?? '' ) );
		$digest_since = (int) ( $params['digest_since'] ?? 0 );

		if ( '' === $summary ) {
			return new WP_Error( 'empty_summary', __( 'Session summary cannot be empty.', 'elphmcp' ) );
		}

		// If no digest_since is provided, default to last 24 hours.
		if ( 0 === $digest_since ) {
			$digest_since = time() - ( 24 * 3600 );
		}

		$digest = ELPHMCP_Memory_Digest::generate_change_rollup( $digest_since );

		$full_body  = $summary . "\n\n### " . __( 'Factual Change Log', 'elphmcp' ) . "\n" . $digest;
		$title      = sprintf(
			/* translators: %s: current formatted date */
			__( 'Session Summary — %s', 'elphmcp' ),
			gmdate( 'Y-m-d H:i:s' )
		);

		$post_id = ELPHMCP_Memory_Summarizer::save_session(
			array(
				'title' => $title,
				'body'  => $full_body,
			)
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		return array(
			'success' => true,
			'id'      => $post_id,
			'message' => __( 'Session summary saved successfully.', 'elphmcp' ),
		);
	}
}
