<?php
/**
 * OAuth persistence — registered clients and issued tokens live in two custom
 * tables; short-lived authorization codes live in transients. Tokens and codes
 * are stored SHA-256-hashed (never in the clear).
 *
 * @package ELPHMCP
 * @since   3.4.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * DB access layer for the OAuth server.
 *
 * @since 3.4.1
 */
class ELPHMCP_OAuth_Store {

	const DB_VERSION        = 2; // 2: tokens are bound to an MCP resource.
	const DB_VERSION_OPTION = 'elphmcp_oauth_db_version';
	// Authorization-code lifetime. Kept short per the OAuth spec (RFC 6749
	// §4.1.2 recommends a maximum of ~10 min), but generous enough for CLI MCP
	// clients that print the URL and require a manual copy-paste of the code
	// (e.g. OpenClaw), where 60s was easy to miss. The code stays single-use and
	// PKCE-bound; only the window widened.
	const CODE_TTL          = 300;              // seconds (5 minutes)
	const CODE_PREFIX       = 'elphmcp_oauth_code_';

	/**
	 * Registered-clients table name.
	 *
	 * @return string
	 */
	public static function clients_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'elphmcp_oauth_clients';
	}

	/**
	 * Issued-tokens table name.
	 *
	 * @return string
	 */
	public static function tokens_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'elphmcp_oauth_tokens';
	}

	/**
	 * Create/upgrade the OAuth tables when the stored version is behind.
	 */
	public static function maybe_install(): void {
		$installed = (int) get_option( self::DB_VERSION_OPTION, 0 );
		if ( $installed >= self::DB_VERSION ) {
			return;
		}
		self::install_tables();
		update_option( self::DB_VERSION_OPTION, self::DB_VERSION, false );
	}

	/**
	 * Create or upgrade the tables (dbDelta is idempotent). Also used to repair
	 * them when a token cannot be saved.
	 *
	 * @since 0.1.13
	 */
	private static function install_tables(): void {
		if ( ! function_exists( 'dbDelta' ) ) {
			$upgrade = ABSPATH . 'wp-admin/includes/upgrade.php';
			if ( is_readable( $upgrade ) ) {
				require_once $upgrade;
			}
		}
		if ( function_exists( 'dbDelta' ) ) {
			global $wpdb;
			$charset = method_exists( $wpdb, 'get_charset_collate' ) ? $wpdb->get_charset_collate() : '';
			$clients = self::clients_table();
			$tokens  = self::tokens_table();

			dbDelta(
				"CREATE TABLE {$clients} (
					client_id VARCHAR(64) NOT NULL,
					client_name VARCHAR(191) NOT NULL,
					redirect_uris TEXT NOT NULL,
					created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
					created_at INT NOT NULL,
					PRIMARY KEY (client_id)
				) {$charset};"
			);
			dbDelta(
				"CREATE TABLE {$tokens} (
					id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
					token_hash CHAR(64) NOT NULL,
					token_type VARCHAR(10) NOT NULL,
					client_id VARCHAR(64) NOT NULL,
					user_id BIGINT UNSIGNED NOT NULL,
					scopes VARCHAR(191) NOT NULL DEFAULT '',
					resource VARCHAR(512) NOT NULL DEFAULT '',
					expires_at INT NOT NULL,
					refresh_of BIGINT UNSIGNED NULL DEFAULT NULL,
					created_at INT NOT NULL,
					PRIMARY KEY (id),
					UNIQUE KEY token_hash (token_hash),
					KEY client_id (client_id),
					KEY user_id (user_id),
					KEY expires_at (expires_at)
				) {$charset};"
			);
		}
	}

	// ---------------------------------------------------------------------
	// Clients
	// ---------------------------------------------------------------------

	/**
	 * Register a new public client (Dynamic Client Registration).
	 *
	 * @param string   $name          Human-readable client name.
	 * @param string[] $redirect_uris Registered redirect URIs.
	 * @param int      $user_id       Authorizing user id (audit).
	 * @return array{client_id:string,client_name:string,redirect_uris:string[]}
	 */
	public static function create_client( string $name, array $redirect_uris, int $user_id = 0 ): array {
		global $wpdb;
		$client_id = ELPHMCP_OAuth_Util::generate_client_id();
		$uris      = array_values( array_unique( array_filter( array_map( 'strval', $redirect_uris ) ) ) );

		$wpdb->insert(
			self::clients_table(),
			array(
				'client_id'     => $client_id,
				'client_name'   => mb_substr( $name, 0, 191 ),
				'redirect_uris' => wp_json_encode( $uris ),
				'created_by'    => $user_id,
				'created_at'    => time(),
			),
			array( '%s', '%s', '%s', '%d', '%d' )
		);

		return array(
			'client_id'     => $client_id,
			'client_name'   => $name,
			'redirect_uris' => $uris,
		);
	}

	/**
	 * Fetch a client by id.
	 *
	 * @param string $client_id Client id.
	 * @return array{client_id:string,client_name:string,redirect_uris:string[]}|null
	 */
	public static function get_client( string $client_id ): ?array {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::clients_table() . ' WHERE client_id = %s', $client_id ),
			ARRAY_A
		);
		if ( ! $row ) {
			return null;
		}
		$uris = json_decode( (string) $row['redirect_uris'], true );
		return array(
			'client_id'     => (string) $row['client_id'],
			'client_name'   => (string) $row['client_name'],
			'redirect_uris' => is_array( $uris ) ? $uris : array(),
		);
	}

	// ---------------------------------------------------------------------
	// Authorization codes (transient-backed, single-use, short TTL)
	// ---------------------------------------------------------------------

	/**
	 * Store a single-use authorization code and return the raw code.
	 *
	 * @param array $payload { client_id, user_id, redirect_uri, code_challenge, scopes, resource }.
	 * @return string The raw authorization code to hand to the client.
	 */
	public static function issue_code( array $payload ): string {
		$code = ELPHMCP_OAuth_Util::generate_token();
		set_transient( self::CODE_PREFIX . ELPHMCP_OAuth_Util::hash_token( $code ), $payload, self::CODE_TTL );
		return $code;
	}

	/**
	 * Consume (fetch + delete) an authorization code. Returns null if unknown or
	 * already used/expired.
	 *
	 * @param string $code Raw authorization code.
	 * @return array|null
	 */
	public static function consume_code( string $code ) {
		$key     = self::CODE_PREFIX . ELPHMCP_OAuth_Util::hash_token( $code );
		$payload = get_transient( $key );
		if ( false === $payload || ! is_array( $payload ) ) {
			return null;
		}
		// Only the request that actually deletes the code may use it, so two
		// simultaneous exchanges cannot both succeed.
		return delete_transient( $key ) ? $payload : null;
	}

	// ---------------------------------------------------------------------
	// Tokens
	// ---------------------------------------------------------------------

	/**
	 * Issue and persist a token (stored hashed). Returns the raw token.
	 *
	 * @param string   $type       'access' | 'refresh'.
	 * @param string   $client_id  Client id.
	 * @param int      $user_id    User the token acts as.
	 * @param string   $scopes     Space-separated scopes.
	 * @param int      $ttl        Lifetime in seconds.
	 * @param int|null $refresh_of Token id this access token is bound to (rotation).
	 * @return array{token:string,id:int} Raw token + row id; '' and 0 when it could not be saved.
	 */
	public static function issue_token( string $type, string $client_id, int $user_id, string $scopes, int $ttl, ?int $refresh_of = null ): array {
		global $wpdb;
		$token   = ELPHMCP_OAuth_Util::generate_token();
		$data    = array(
			'token_hash' => ELPHMCP_OAuth_Util::hash_token( $token ),
			'token_type' => $type,
			'client_id'  => $client_id,
			'user_id'    => $user_id,
			'scopes'     => $scopes,
			'resource'   => ELPHMCP_OAuth_Metadata::resource(),
			'expires_at' => time() + $ttl,
			'refresh_of' => $refresh_of,
			'created_at' => time(),
		);
		$formats = array( '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%d', '%d' );

		$saved = $wpdb->insert( self::tokens_table(), $data, $formats );
		if ( ! $saved ) {
			// Most likely a table left behind by an update. Repair it, retry once.
			self::install_tables();
			$saved = $wpdb->insert( self::tokens_table(), $data, $formats );
		}
		if ( ! $saved ) {
			return array( 'token' => '', 'id' => 0 );
		}
		return array( 'token' => $token, 'id' => (int) $wpdb->insert_id );
	}

	/**
	 * Look up an unexpired token row by raw token + type.
	 *
	 * @param string $token Raw token.
	 * @param string $type  'access' | 'refresh'.
	 * @return array|null Row (assoc) or null.
	 */
	public static function find_token( string $token, string $type ): ?array {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::tokens_table() . ' WHERE token_hash = %s AND token_type = %s AND expires_at > %d',
				ELPHMCP_OAuth_Util::hash_token( $token ),
				$type,
				time()
			),
			ARRAY_A
		);
		return $row ? $row : null;
	}

	/**
	 * Delete a token row, any access token bound to it, and a refresh token it
	 * replaced that is still in its grace period. Used for explicit
	 * revocation (RFC 7009 /revoke) and client teardown — there we DO want the
	 * bound access token gone immediately.
	 *
	 * @param int $id Token row id.
	 */
	public static function revoke_token( int $id ): void {
		global $wpdb;
		$wpdb->delete( self::tokens_table(), array( 'id' => $id ), array( '%d' ) );
		$wpdb->delete( self::tokens_table(), array( 'refresh_of' => $id ), array( '%d' ) );
	}

	/**
	 * Rotate a refresh token out WITHOUT touching its bound access token.
	 *
	 * On refresh the old refresh token must become unusable (rotation), but the
	 * old ACCESS token is a short-lived bearer credential that in-flight MCP
	 * requests may still be carrying. Cascade-deleting it (as revoke_token does)
	 * 401s those requests the instant the client refreshes — which surfaced as
	 * connections dropping mid-chat. Letting the access token live out its own
	 * TTL is the standard OAuth behaviour (RFC 6749 §1.5: refreshing does not
	 * invalidate previously issued access tokens).
	 *
	 * The old refresh token itself stays usable for a short grace period: if the
	 * response was lost, or two sessions of the same app refresh at once, the
	 * second request must get a new pair instead of losing the connection. Its
	 * `refresh_of` names its successor, so revoking that one removes it too.
	 *
	 * @param int $id           Refresh token row id.
	 * @param int $successor_id Refresh token issued in its place.
	 * @param int $grace        Seconds it stays usable; 0 deletes it now.
	 */
	public static function rotate_out_refresh( int $id, int $successor_id, int $grace ): void {
		global $wpdb;
		if ( $grace <= 0 ) {
			$wpdb->delete( self::tokens_table(), array( 'id' => $id ), array( '%d' ) );
			return;
		}
		// LEAST: presenting it again must not extend the grace period.
		$wpdb->query(
			$wpdb->prepare(
				'UPDATE ' . self::tokens_table() . ' SET refresh_of = %d, expires_at = LEAST( expires_at, %d ) WHERE id = %d',
				$successor_id,
				time() + $grace,
				$id
			)
		);
	}

	/**
	 * Run a callback while holding the client's token lock, so issuing, rotating
	 * and revoking the tokens of one client never overlap.
	 *
	 * Uses the database's named locks, which are freed when the connection ends.
	 * A database without them answers NULL: the callback then runs unlocked, as
	 * it always did, rather than leaving OAuth unusable on that host.
	 *
	 * @since 0.1.13
	 * @param string   $client_id Client id.
	 * @param callable $callback  Work to do.
	 * @param int      $timeout   Seconds to wait for the lock.
	 * @return mixed The callback's result, or null when the lock stayed busy.
	 */
	public static function with_client_lock( string $client_id, callable $callback, int $timeout = 5 ) {
		global $wpdb;
		$name   = 'elphmcp_oauth_' . md5( $wpdb->prefix . '|' . $client_id );
		$quiet  = $wpdb->suppress_errors( true );
		$answer = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, %d )', $name, $timeout ) );
		$wpdb->suppress_errors( $quiet );

		if ( '0' === (string) $answer ) {
			return null;
		}
		try {
			return $callback();
		} finally {
			if ( '1' === (string) $answer ) {
				$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $name ) );
			}
		}
	}

	/**
	 * Revoke every token issued to a client.
	 *
	 * @param string $client_id Client id.
	 * @return bool False when the tokens could not be removed.
	 */
	public static function revoke_client( string $client_id ): bool {
		return true === self::with_client_lock(
			$client_id,
			static function () use ( $client_id ): bool {
				global $wpdb;
				return false !== $wpdb->delete( self::tokens_table(), array( 'client_id' => $client_id ), array( '%s' ) );
			}
		);
	}

	/**
	 * List registered clients that have at least one live token, with usage
	 * detail for the admin "Authorized clients" table.
	 *
	 * @return array<int,array{client_id:string,client_name:string,user_id:int,created_at:int,active_tokens:int}>
	 */
	public static function list_authorized_clients(): array {
		global $wpdb;
		$clients = self::clients_table();
		$tokens  = self::tokens_table();

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT c.client_id, c.client_name, c.created_at,
					COUNT( t.id ) AS active_tokens,
					MAX( t.user_id ) AS user_id
				FROM {$clients} c
				INNER JOIN {$tokens} t
					ON t.client_id = c.client_id AND t.expires_at > %d
				GROUP BY c.client_id, c.client_name, c.created_at
				ORDER BY c.created_at DESC",
				time()
			),
			ARRAY_A
		);
		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_map(
			static function ( $r ) {
				return array(
					'client_id'     => (string) $r['client_id'],
					'client_name'   => (string) $r['client_name'],
					'user_id'       => (int) $r['user_id'],
					'created_at'    => (int) $r['created_at'],
					'active_tokens' => (int) $r['active_tokens'],
				);
			},
			$rows
		);
	}

	/**
	 * Delete expired tokens (housekeeping).
	 */
	public static function gc(): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::tokens_table() . ' WHERE expires_at < %d', time() ) );
	}
}
