<?php
/**
 * WordPress Users management MCP abilities.
 *
 * Four tools — list-users, get-user (read), create-user, update-user (write) —
 * for SAFE user management. The security boundary is the design: no delete tool,
 * no role changes, passwords are auto-generated and emailed (never returned), and
 * a strict privilege guard means agents can only create non-admin accounts and
 * can never edit any user that holds admin-level capabilities.
 *
 * @package ELPHMCP
 * @since   3.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and implements the WordPress user abilities.
 *
 * @since 3.0.0
 */
class ELPHMCP_User_Abilities {

	/** @since 3.0.0 @var string[] */
	private $ability_names = array();

	/** @since 3.0.0 @return string[] */
	public function get_ability_names(): array {
		return $this->ability_names;
	}

	/** @since 3.0.0 */
	public function register(): void {
		$this->register_list_users();
		$this->register_get_user();
		$this->register_create_user();
		$this->register_update_user();
	}

	// -------------------------------------------------------------------
	// Permission callbacks
	// -------------------------------------------------------------------

	public function can_list(): bool { return current_user_can( 'list_users' ); }
	public function can_create(): bool { return current_user_can( 'create_users' ); }
	public function can_edit(): bool { return current_user_can( 'edit_users' ); }

	// -------------------------------------------------------------------
	// Privilege guard
	// -------------------------------------------------------------------

	/**
	 * Capabilities that mark a role or user as admin-grade (protected).
	 *
	 * @since 3.0.0
	 * @return string[]
	 */
	private static function protected_caps(): array {
		return array( 'manage_options', 'promote_users', 'edit_users', 'delete_users', 'manage_network' );
	}

	/**
	 * Whether a role slug carries any admin-level capability.
	 *
	 * @since 3.0.0
	 * @param string $role_slug
	 * @return bool
	 */
	private function role_has_admin_caps( string $role_slug ): bool {
		$role = function_exists( 'get_role' ) ? get_role( $role_slug ) : null;
		if ( ! $role || empty( $role->capabilities ) || ! is_array( $role->capabilities ) ) {
			return false;
		}
		foreach ( self::protected_caps() as $cap ) {
			if ( ! empty( $role->capabilities[ $cap ] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a user holds any admin-level capability (untouchable via MCP).
	 *
	 * @since 3.0.0
	 * @param int $user_id
	 * @return bool
	 */
	private function user_has_admin_caps( int $user_id ): bool {
		foreach ( self::protected_caps() as $cap ) {
			if ( user_can( $user_id, $cap ) ) {
				return true;
			}
		}
		return false;
	}

	// -------------------------------------------------------------------
	// list-users
	// -------------------------------------------------------------------

	private function register_list_users(): void {
		$this->ability_names[] = 'elphmcp/list-users';
		elphmcp_register_ability(
			'elphmcp/list-users',
			array(
				'label'               => __( 'List Users', 'elphmcp' ),
				'description'         => __( 'Lists WordPress users (admin-only). Filter by role or search text; paginated. Returns id, username, display name, email, roles, registration date, and post count. Never returns passwords or auth data.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_list_users' ),
				'permission_callback' => array( $this, 'can_list' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'role'     => array( 'type' => 'string', 'description' => __( 'Filter by role slug (e.g. author).', 'elphmcp' ) ),
						'search'   => array( 'type' => 'string', 'description' => __( 'Search login/email/display name.', 'elphmcp' ) ),
						'per_page' => array( 'type' => 'integer', 'description' => __( '1-100. Default: 20.', 'elphmcp' ) ),
						'page'     => array( 'type' => 'integer', 'description' => __( 'Default: 1.', 'elphmcp' ) ),
						'orderby'  => array( 'type' => 'string', 'enum' => array( 'registered', 'display_name', 'ID' ) ),
						'order'    => array( 'type' => 'string', 'enum' => array( 'ASC', 'DESC' ) ),
					),
				),
				'output_schema'       => array( 'type' => 'object', 'properties' => array(
					'users' => array( 'type' => 'array', 'items' => array( 'type' => 'object' ) ),
					'total' => array( 'type' => 'integer' ), 'pages' => array( 'type' => 'integer' ), 'page' => array( 'type' => 'integer' ),
				) ),
				'meta'                => array( 'annotations' => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ), 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array
	 */
	public function execute_list_users( $input ): array {
		$per_page = max( 1, min( 100, absint( $input['per_page'] ?? 20 ) ) );
		$page     = max( 1, absint( $input['page'] ?? 1 ) );
		$orderby  = in_array( $input['orderby'] ?? '', array( 'registered', 'display_name', 'ID' ), true ) ? $input['orderby'] : 'registered';
		$order    = ( isset( $input['order'] ) && 'ASC' === strtoupper( (string) $input['order'] ) ) ? 'ASC' : 'DESC';

		$args = array(
			'number'  => $per_page,
			'paged'   => $page,
			'orderby' => $orderby,
			'order'   => $order,
		);
		if ( ! empty( $input['role'] ) ) {
			$args['role'] = sanitize_key( $input['role'] );
		}
		if ( ! empty( $input['search'] ) ) {
			$args['search']         = '*' . sanitize_text_field( $input['search'] ) . '*';
			$args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
		}

		$query = new \WP_User_Query( $args );
		$rows  = array();
		foreach ( (array) $query->get_results() as $u ) {
			$rows[] = $this->format_user_row( $u );
		}
		$total = (int) $query->get_total();
		return array(
			'users' => $rows,
			'total' => $total,
			'pages' => (int) ceil( $total / $per_page ),
			'page'  => $page,
		);
	}

	/**
	 * Compact public row for list-users.
	 *
	 * @param object $u WP_User-like.
	 * @return array
	 */
	private function format_user_row( $u ): array {
		return array(
			'id'           => (int) ( $u->ID ?? 0 ),
			'username'     => (string) ( $u->user_login ?? '' ),
			'display_name' => (string) ( $u->display_name ?? '' ),
			'email'        => (string) ( $u->user_email ?? '' ),
			'roles'        => array_values( (array) ( $u->roles ?? array() ) ),
			'registered'   => (string) ( $u->user_registered ?? '' ),
			'post_count'   => function_exists( 'count_user_posts' ) ? (int) count_user_posts( (int) ( $u->ID ?? 0 ) ) : 0,
		);
	}

	// -------------------------------------------------------------------
	// get-user
	// -------------------------------------------------------------------

	private function register_get_user(): void {
		$this->ability_names[] = 'elphmcp/get-user';
		elphmcp_register_ability(
			'elphmcp/get-user',
			array(
				'label'               => __( 'Get User', 'elphmcp' ),
				'description'         => __( 'Returns one user\'s detail: username, email, display name, first/last name, URL, description, roles, registration date, post count, and an is_admin flag (true users are off-limits to update-user). Never returns passwords or auth data.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_get_user' ),
				'permission_callback' => array( $this, 'can_list' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array( 'id' => array( 'type' => 'integer', 'description' => __( 'User ID.', 'elphmcp' ) ) ),
					'required'   => array( 'id' ),
				),
				'output_schema'       => array( 'type' => 'object', 'properties' => array(
					'id' => array( 'type' => 'integer' ), 'username' => array( 'type' => 'string' ),
					'email' => array( 'type' => 'string' ), 'display_name' => array( 'type' => 'string' ),
					'first_name' => array( 'type' => 'string' ), 'last_name' => array( 'type' => 'string' ),
					'nickname' => array( 'type' => 'string' ), 'url' => array( 'type' => 'string' ),
					'description' => array( 'type' => 'string' ), 'roles' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
					'registered' => array( 'type' => 'string' ), 'post_count' => array( 'type' => 'integer' ),
					'is_admin' => array( 'type' => 'boolean' ),
				) ),
				'meta'                => array( 'annotations' => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ), 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_get_user( $input ) {
		$id = absint( $input['id'] ?? 0 );
		if ( ! $id ) {
			return new \WP_Error( 'missing_params', __( 'A user "id" is required.', 'elphmcp' ) );
		}
		$u = get_userdata( $id );
		if ( ! $u ) {
			return new \WP_Error( 'user_not_found', __( 'User not found.', 'elphmcp' ) );
		}
		return array(
			'id'           => (int) $u->ID,
			'username'     => (string) ( $u->user_login ?? '' ),
			'email'        => (string) ( $u->user_email ?? '' ),
			'display_name' => (string) ( $u->display_name ?? '' ),
			'first_name'   => (string) ( $u->first_name ?? '' ),
			'last_name'    => (string) ( $u->last_name ?? '' ),
			'nickname'     => (string) ( $u->nickname ?? '' ),
			'url'          => (string) ( $u->user_url ?? '' ),
			'description'  => (string) ( $u->description ?? '' ),
			'roles'        => array_values( (array) ( $u->roles ?? array() ) ),
			'registered'   => (string) ( $u->user_registered ?? '' ),
			'post_count'   => function_exists( 'count_user_posts' ) ? (int) count_user_posts( $id ) : 0,
			'is_admin'     => $this->user_has_admin_caps( $id ),
		);
	}

	// -------------------------------------------------------------------
	// create-user
	// -------------------------------------------------------------------

	private function register_create_user(): void {
		$this->ability_names[] = 'elphmcp/create-user';
		elphmcp_register_ability(
			'elphmcp/create-user',
			array(
				'label'               => __( 'Create User', 'elphmcp' ),
				'description'         => __( 'Creates a new non-admin WordPress user. A strong password is generated automatically and the user is emailed a set-password link, the password is never returned. The role defaults to subscriber and cannot be an administrator or any admin-grade role.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_create_user' ),
				'permission_callback' => array( $this, 'can_create' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'username'     => array( 'type' => 'string', 'description' => __( 'The login username.', 'elphmcp' ) ),
						'email'        => array( 'type' => 'string', 'description' => __( 'Email address (must be unique).', 'elphmcp' ) ),
						'role'         => array( 'type' => 'string', 'description' => __( 'Role slug (non-admin). Default: subscriber.', 'elphmcp' ) ),
						'first_name'   => array( 'type' => 'string' ),
						'last_name'    => array( 'type' => 'string' ),
						'display_name' => array( 'type' => 'string' ),
						'url'          => array( 'type' => 'string' ),
						'description'  => array( 'type' => 'string' ),
					),
					'required'   => array( 'username', 'email' ),
				),
				'output_schema'       => array( 'type' => 'object', 'properties' => array(
					'id' => array( 'type' => 'integer' ), 'username' => array( 'type' => 'string' ),
					'email' => array( 'type' => 'string' ), 'role' => array( 'type' => 'string' ),
					'edit_link' => array( 'type' => 'string' ),
				) ),
				'meta'                => array( 'annotations' => array( 'readonly' => false, 'destructive' => false, 'idempotent' => false ), 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_create_user( $input ) {
		$username = sanitize_user( (string) ( $input['username'] ?? '' ), true );
		$email    = sanitize_email( (string) ( $input['email'] ?? '' ) );
		if ( '' === $username || '' === $email ) {
			return new \WP_Error( 'missing_params', __( 'Both "username" and "email" are required.', 'elphmcp' ) );
		}
		if ( ! is_email( $email ) ) {
			return new \WP_Error( 'invalid_email', __( 'That email address is not valid.', 'elphmcp' ) );
		}

		$role = sanitize_key( $input['role'] ?? '' );
		if ( '' === $role ) {
			$role = 'subscriber';
		}
		if ( ! get_role( $role ) ) {
			return new \WP_Error( 'forbidden_role', sprintf( /* translators: %s: role */ __( 'Unknown role "%s".', 'elphmcp' ), $role ) );
		}
		if ( $this->role_has_admin_caps( $role ) ) {
			return new \WP_Error( 'forbidden_role', __( 'Refusing to create a user with an admin-level role via MCP.', 'elphmcp' ) );
		}

		$userdata = array(
			'user_login' => $username,
			'user_email' => $email,
			'user_pass'  => wp_generate_password( 24, true, true ),
			'role'       => $role,
		);
		foreach ( array( 'first_name' => 'first_name', 'last_name' => 'last_name', 'display_name' => 'display_name', 'description' => 'description' ) as $in => $key ) {
			if ( array_key_exists( $in, $input ) ) {
				$userdata[ $key ] = sanitize_text_field( (string) $input[ $in ] );
			}
		}
		if ( array_key_exists( 'url', $input ) ) {
			$userdata['user_url'] = esc_url_raw( (string) $input['url'] );
		}

		$user_id = wp_insert_user( $userdata );
		if ( is_wp_error( $user_id ) ) {
			// Normalize account-exists errors to a generic message so the tool
			// cannot be used to enumerate existing usernames/emails.
			$code = $user_id->get_error_code();
			if ( in_array( $code, array( 'existing_user_login', 'existing_user_email' ), true ) ) {
				return new \WP_Error( 'user_unavailable', __( 'That username or email is not available.', 'elphmcp' ) );
			}
			return $user_id;
		}
		$user_id = (int) $user_id;

		// Email the new user a set-password link. The password is NEVER returned.
		if ( function_exists( 'wp_send_new_user_notifications' ) ) {
			wp_send_new_user_notifications( $user_id, 'user' );
		}

		return array(
			'id'        => $user_id,
			'username'  => $username,
			'email'     => $email,
			'role'      => $role,
			'edit_link' => admin_url( 'user-edit.php?user_id=' . $user_id ),
		);
	}

	// -------------------------------------------------------------------
	// update-user
	// -------------------------------------------------------------------

	private function register_update_user(): void {
		$this->ability_names[] = 'elphmcp/update-user';
		elphmcp_register_ability(
			'elphmcp/update-user',
			array(
				'label'               => __( 'Update User', 'elphmcp' ),
				'description'         => __( 'Updates a non-admin user\'s profile: email, first/last name, display name, nickname, URL, description. Cannot change roles or passwords, and refuses to edit any user with admin-level capabilities (administrators are off-limits via MCP).', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_update_user' ),
				'permission_callback' => array( $this, 'can_edit' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'id'           => array( 'type' => 'integer', 'description' => __( 'User ID.', 'elphmcp' ) ),
						'email'        => array( 'type' => 'string' ),
						'first_name'   => array( 'type' => 'string' ),
						'last_name'    => array( 'type' => 'string' ),
						'display_name' => array( 'type' => 'string' ),
						'nickname'     => array( 'type' => 'string' ),
						'url'          => array( 'type' => 'string' ),
						'description'  => array( 'type' => 'string' ),
					),
					'required'   => array( 'id' ),
				),
				'output_schema'       => array( 'type' => 'object', 'properties' => array(
					'id' => array( 'type' => 'integer' ), 'updated' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
					'email' => array( 'type' => 'string' ), 'display_name' => array( 'type' => 'string' ),
				) ),
				'meta'                => array( 'annotations' => array( 'readonly' => false, 'destructive' => false, 'idempotent' => false ), 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_update_user( $input ) {
		$id = absint( $input['id'] ?? 0 );
		if ( ! $id ) {
			return new \WP_Error( 'missing_params', __( 'A user "id" is required.', 'elphmcp' ) );
		}
		$u = get_userdata( $id );
		if ( ! $u ) {
			return new \WP_Error( 'user_not_found', __( 'User not found.', 'elphmcp' ) );
		}
		if ( $this->user_has_admin_caps( $id ) ) {
			return new \WP_Error( 'protected_user', __( 'This user has administrator-level capabilities and cannot be edited via MCP.', 'elphmcp' ) );
		}

		// Build the update from ONLY the allowed profile fields. role/password are
		// deliberately never read, so they can never be changed here.
		$userdata = array( 'ID' => $id );
		$updated  = array();
		foreach ( array( 'first_name' => 'first_name', 'last_name' => 'last_name', 'display_name' => 'display_name', 'nickname' => 'nickname' ) as $in => $key ) {
			if ( array_key_exists( $in, $input ) ) {
				$userdata[ $key ] = sanitize_text_field( (string) $input[ $in ] );
				$updated[]        = $in;
			}
		}
		if ( array_key_exists( 'description', $input ) ) {
			$userdata['description'] = function_exists( 'sanitize_textarea_field' ) ? sanitize_textarea_field( (string) $input['description'] ) : sanitize_text_field( (string) $input['description'] );
			$updated[]               = 'description';
		}
		if ( array_key_exists( 'url', $input ) ) {
			$userdata['user_url'] = esc_url_raw( (string) $input['url'] );
			$updated[]            = 'url';
		}
		if ( array_key_exists( 'email', $input ) ) {
			$email = sanitize_email( (string) $input['email'] );
			if ( ! is_email( $email ) ) {
				return new \WP_Error( 'invalid_email', __( 'That email address is not valid.', 'elphmcp' ) );
			}
			$userdata['user_email'] = $email;
			$updated[]              = 'email';
		}

		$res = wp_update_user( $userdata );
		if ( is_wp_error( $res ) ) {
			return $res;
		}

		$fresh = get_userdata( $id );
		return array(
			'id'           => $id,
			'updated'      => $updated,
			'email'        => (string) ( $fresh->user_email ?? '' ),
			'display_name' => (string) ( $fresh->display_name ?? '' ),
		);
	}
}
