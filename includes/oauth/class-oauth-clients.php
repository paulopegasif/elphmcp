<?php
/**
 * Dynamic Client Registration (RFC 7591) — MCP clients self-register and get a
 * public `client_id` (no secret; they use PKCE). Open registration, as the spec
 * expects, but the redirect URIs are validated (https, or http loopback only).
 *
 * @package ELPHMCP
 * @since   3.4.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The `/register` endpoint + registration validation.
 *
 * @since 3.4.1
 */
class ELPHMCP_OAuth_Clients {

	/**
	 * Register the REST route.
	 */
	public static function register_routes(): void {
		register_rest_route(
			ELPHMCP_OAuth_Server::REST_NAMESPACE,
			'/register',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_register' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Handle a Dynamic Client Registration request.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function handle_register( $request ) {
		if ( self::register_rate_limited() ) {
			return new WP_REST_Response(
				array( 'error' => 'temporarily_unavailable', 'error_description' => 'Too many registration requests. Try again later.' ),
				429
			);
		}
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			$body = $request->get_params();
		}

		$result = self::validate_registration( is_array( $body ) ? $body : array() );
		if ( is_wp_error( $result ) ) {
			return new WP_REST_Response(
				array(
					'error'             => 'invalid_client_metadata',
					'error_description' => $result->get_error_message(),
				),
				400
			);
		}

		$client = ELPHMCP_OAuth_Store::create_client(
			$result['client_name'],
			$result['redirect_uris'],
			get_current_user_id()
		);

		return new WP_REST_Response(
			array(
				'client_id'                  => $client['client_id'],
				'client_name'                => $client['client_name'],
				'redirect_uris'              => $client['redirect_uris'],
				'token_endpoint_auth_method' => 'none',
				'grant_types'                => array( 'authorization_code', 'refresh_token' ),
				'response_types'             => array( 'code' ),
				'client_id_issued_at'        => time(),
			),
			201
		);
	}

	/** Bounds on a public (unauthenticated) registration. */
	const MAX_CLIENT_NAME      = 191; // The stored column width.
	const MAX_REDIRECT_URIS    = 10;
	const MAX_REDIRECT_URI_LEN = 512;
	const REGISTER_MAX         = 20;  // Per address, inside REGISTER_WINDOW.
	const REGISTER_WINDOW      = 900;

	/**
	 * Count a registration against the caller's address. Anyone can register an
	 * app, so without a limit a script could fill the clients table.
	 *
	 * @since 0.1.12
	 * @return bool True when the caller is over the limit.
	 */
	private static function register_rate_limited(): bool {
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key   = 'elphmcp_oauth_reg_' . md5( $ip );
		$state = get_transient( $key );
		if ( ! is_array( $state ) || (int) ( $state['until'] ?? 0 ) <= time() ) {
			$state = array( 'count' => 0, 'until' => time() + self::REGISTER_WINDOW );
		}
		if ( $state['count'] >= self::REGISTER_MAX ) {
			return true;
		}
		++$state['count'];
		set_transient( $key, $state, max( 1, $state['until'] - time() ) );
		return false;
	}

	/**
	 * Validate + normalize a registration body.
	 *
	 * @param array $body Request body.
	 * @return array{client_name:string,redirect_uris:string[]}|WP_Error
	 */
	public static function validate_registration( array $body ) {
		$uris = $body['redirect_uris'] ?? null;
		if ( ! is_array( $uris ) || array() === $uris ) {
			return new WP_Error( 'invalid_redirect_uri', 'redirect_uris is required and must be a non-empty array.' );
		}

		if ( count( $uris ) > self::MAX_REDIRECT_URIS ) {
			return new WP_Error( 'invalid_redirect_uri', 'Too many redirect_uris.' );
		}

		$clean = array();
		foreach ( $uris as $uri ) {
			if ( ! is_string( $uri ) || strlen( $uri ) > self::MAX_REDIRECT_URI_LEN || ! self::is_allowed_redirect_uri( $uri ) ) {
				return new WP_Error( 'invalid_redirect_uri', 'Each redirect_uri must be an absolute https URL (or an http loopback address).' );
			}
			$clean[] = $uri;
		}

		$name = ( isset( $body['client_name'] ) && is_string( $body['client_name'] ) && '' !== trim( $body['client_name'] ) )
			? trim( $body['client_name'] )
			: 'MCP Client';

		return array(
			'client_name'   => function_exists( 'mb_substr' ) ? mb_substr( $name, 0, self::MAX_CLIENT_NAME ) : substr( $name, 0, self::MAX_CLIENT_NAME ),
			'redirect_uris' => array_values( array_unique( $clean ) ),
		);
	}

	/**
	 * Whether a redirect URI is allowed: absolute https, or http on a loopback
	 * host. No fragment component (RFC 6749 §3.1.2).
	 *
	 * @param string $uri Candidate URI.
	 * @return bool
	 */
	public static function is_allowed_redirect_uri( string $uri ): bool {
		$p = parse_url( $uri );
		if ( ! is_array( $p ) || empty( $p['scheme'] ) || isset( $p['fragment'] ) ) {
			return false;
		}
		$scheme = strtolower( (string) $p['scheme'] );
		// Must be a syntactically valid URI scheme (RFC 3986).
		if ( ! preg_match( '/^[a-z][a-z0-9+.\-]*$/', $scheme ) ) {
			return false;
		}
		// Schemes that run code or read local data are never an app's callback.
		if ( in_array( $scheme, array( 'javascript', 'data', 'vbscript', 'file', 'blob', 'about' ), true ) ) {
			return false;
		}
		// Plaintext http is allowed only for loopback (RFC 8252 §7.3).
		if ( 'http' === $scheme ) {
			$host = isset( $p['host'] ) ? strtolower( trim( $p['host'], '[]' ) ) : '';
			return in_array( $host, array( '127.0.0.1', '::1', 'localhost' ), true );
		}
		// https and private-use / custom app schemes (RFC 8252 §7.1) are allowed —
		// native MCP clients (Claude Desktop, VS Code, Cursor, …) register these.
		return true;
	}
}
