<?php
/**
 * Agent Project Memory Store.
 *
 * Manages the custom post type `elphmcp_memory` where status acts as the trust
 * gate: `pending` proposed entries (not visible to agent) and `publish` approved
 * entries (injected into discovery context).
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
class ELPHMCP_Memory_Store {

	/** Singleton instance. */
	private static ?ELPHMCP_Memory_Store $instance = null;

	/** Supported memory types. */
	public const TYPES = array(
		'guidance',
		'session',
		'guardrail',
		'fact',
		'convention',
		'instruction',
	);

	/**
	 * Returns the singleton instance.
	 *
	 * @return ELPHMCP_Memory_Store
	 */
	public static function instance(): ELPHMCP_Memory_Store {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Checks if the current user has access to manage memory.
	 *
	 * @return bool
	 */
	public static function user_has_access(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		// Register CPT.
		add_action( 'init', array( $this, 'register_post_type' ) );
	}

	/**
	 * Registers the `elphmcp_memory` custom post type.
	 */
	public function register_post_type(): void {
		register_post_type(
			'elphmcp_memory',
			array(
				'labels'              => array(
					'name'          => __( 'Project Memory', 'elphmcp' ),
					'singular_name' => __( 'Memory Entry', 'elphmcp' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'exclude_from_search' => true,
				'supports'            => array( 'title', 'editor' ),
				'rewrite'             => false,
				'query_var'           => false,
			)
		);
	}

	/**
	 * Adds a new guidance or memory entry.
	 *
	 * @param array $args Entry properties.
	 * @return int|WP_Error Post ID on success, WP_Error on failure.
	 */
	public function add_guidance( array $args ) {
		$body   = (string) ( $args['body'] ?? '' );
		$title  = (string) ( $args['title'] ?? wp_trim_words( $body, 8, '' ) );
		$type   = (string) ( $args['type'] ?? 'guidance' );
		$source = (string) ( $args['source'] ?? 'agent' );
		$status = (string) ( $args['status'] ?? 'pending' );

		if ( '' === trim( $body ) ) {
			return new WP_Error( 'empty_body', __( 'Guidance content cannot be empty.', 'elphmcp' ) );
		}

		$post_id = wp_insert_post(
			array(
				'post_type'   => 'elphmcp_memory',
				'post_status' => $status,
				'post_title'  => $title,
				'post_content' => $body,
			)
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		update_post_meta( $post_id, '_elphmcp_memory_type', $type );
		update_post_meta( $post_id, '_elphmcp_memory_source', $source );

		return $post_id;
	}

	/**
	 * Updates an existing memory entry.
	 *
	 * @param int   $id   Post ID.
	 * @param array $args Updated properties.
	 * @return bool True on success, false on failure.
	 */
	public function update_guidance( int $id, array $args ): bool {
		$post = get_post( $id );
		if ( ! $post || 'elphmcp_memory' !== $post->post_type ) {
			return false;
		}

		$update = array( 'ID' => $id );

		if ( isset( $args['body'] ) ) {
			$update['post_content'] = (string) $args['body'];
		}
		if ( isset( $args['title'] ) ) {
			$update['post_title'] = (string) $args['title'];
		}
		if ( isset( $args['status'] ) ) {
			$update['post_status'] = (string) $args['status'];
		}

		$result = wp_update_post( $update );
		if ( is_wp_error( $result ) || 0 === $result ) {
			return false;
		}

		if ( isset( $args['type'] ) ) {
			update_post_meta( $id, '_elphmcp_memory_type', (string) $args['type'] );
		}
		if ( isset( $args['source'] ) ) {
			update_post_meta( $id, '_elphmcp_memory_source', (string) $args['source'] );
		}

		return true;
	}

	/**
	 * Sets the status of a memory entry.
	 *
	 * @param int    $id     Post ID.
	 * @param string $status New status.
	 * @return bool True on success, false on failure.
	 */
	public function set_guidance_status( int $id, string $status ): bool {
		return $this->update_guidance( $id, array( 'status' => $status ) );
	}

	/**
	 * Retrieves memory entries based on query args.
	 *
	 * @param array $args Query arguments.
	 * @return WP_Post[] Memory entries.
	 */
	public function get_guidance( array $args = array() ): array {
		$defaults = array(
			'post_type'      => 'elphmcp_memory',
			'post_status'    => array( 'publish', 'pending', 'draft' ),
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		$query_args = array_merge( $defaults, $args );
		return get_posts( $query_args );
	}

	/**
	 * Retrieves approved guidance memory entries (status: publish).
	 *
	 * @return WP_Post[] Approved guidance entries.
	 */
	public function get_approved_guidance(): array {
		return $this->get_guidance(
			array(
				'post_status' => 'publish',
				'meta_query'  => array(
					array(
						'key'     => '_elphmcp_memory_type',
						'value'   => 'session',
						'compare' => '!=',
					),
				),
			)
		);
	}
}
