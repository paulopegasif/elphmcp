<?php
/**
 * OAuth discovery metadata — the two documents MCP clients fetch to bootstrap
 * the flow: Protected Resource Metadata (RFC 9728) and Authorization Server
 * Metadata (RFC 8414). Both are served at the site root under `/.well-known/`.
 *
 * @package ELPHMCP
 * @since   3.4.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds + serves the OAuth discovery documents.
 *
 * @since 3.4.1
 */
class ELPHMCP_OAuth_Metadata {

	const PATH_PROTECTED_RESOURCE = '/.well-known/oauth-protected-resource';
	const PATH_AUTH_SERVER        = '/.well-known/oauth-authorization-server';

	/**
	 * Wire the root-level well-known request interception.
	 */
	public static function init(): void {
		add_action( 'parse_request', array( __CLASS__, 'maybe_serve' ), 0 );
	}

	/**
	 * The issuer identifier (the site's home URL, no trailing slash).
	 *
	 * @return string
	 */
	public static function issuer(): string {
		return rtrim( (string) home_url(), '/' );
	}

	/**
	 * The protected resource identifier — the MCP server endpoint clients call.
	 *
	 * @return string
	 */
	public static function resource(): string {
		return rest_url( 'mcp/elphmcp-server' );
	}

	/**
	 * Normalize an absolute resource URI for comparison: lowercase scheme and
	 * host, no default port, no trailing slash.
	 *
	 * @since 0.1.13
	 * @param string $uri Candidate.
	 * @return string '' when it is not a plain absolute http(s) URI.
	 */
	public static function normalize_resource( string $uri ): string {
		$p = wp_parse_url( trim( $uri ) );
		if ( ! is_array( $p ) || empty( $p['scheme'] ) || empty( $p['host'] ) || isset( $p['fragment'] ) || isset( $p['user'] ) || isset( $p['pass'] ) ) {
			return '';
		}
		$scheme = strtolower( (string) $p['scheme'] );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return '';
		}
		$out  = $scheme . '://' . strtolower( (string) $p['host'] );
		$port = (int) ( $p['port'] ?? 0 );
		if ( $port && ( 'https' === $scheme ? 443 : 80 ) !== $port ) {
			$out .= ':' . $port;
		}
		$out .= rtrim( (string) ( $p['path'] ?? '' ), '/' );
		if ( '' !== (string) ( $p['query'] ?? '' ) ) {
			$out .= '?' . $p['query']; // Plain permalinks: /?rest_route=/mcp/...
		}
		return $out;
	}

	/**
	 * Whether a resource (RFC 8707) names this MCP server. An empty one does:
	 * older clients do not send it, and tokens issued before 0.1.13 do not
	 * carry it (those expire within 30 days).
	 *
	 * @since 0.1.13
	 * @param string $resource Presented or stored resource.
	 * @return bool
	 */
	public static function is_own_resource( string $resource ): bool {
		if ( '' === $resource ) {
			return true;
		}
		$given = self::normalize_resource( $resource );
		return '' !== $given && hash_equals( self::normalize_resource( self::resource() ), $given );
	}

	/**
	 * Protected Resource Metadata document (RFC 9728).
	 *
	 * @return array
	 */
	public static function protected_resource_document(): array {
		return array(
			'resource'                 => self::resource(),
			'authorization_servers'    => array( self::issuer() ),
			'bearer_methods_supported' => array( 'header' ),
			'scopes_supported'         => array( ELPHMCP_OAuth_Server::SCOPE ),
			'resource_documentation'   => 'https://github.com/paulopegasif/elphmcp#readme',
		);
	}

	/**
	 * Authorization Server Metadata document (RFC 8414).
	 *
	 * @return array
	 */
	public static function authorization_server_document(): array {
		$base = ELPHMCP_OAuth_Server::base_url();
		return array(
			'issuer'                                => self::issuer(),
			'authorization_endpoint'                => ELPHMCP_OAuth_Authorize::endpoint_url(),
			'token_endpoint'                        => $base . '/token',
			'registration_endpoint'                 => $base . '/register',
			'revocation_endpoint'                   => $base . '/revoke',
			'scopes_supported'                      => array( ELPHMCP_OAuth_Server::SCOPE ),
			'response_types_supported'              => array( 'code' ),
			'grant_types_supported'                 => array( 'authorization_code', 'refresh_token' ),
			'code_challenge_methods_supported'      => array( 'S256' ),
			'token_endpoint_auth_methods_supported' => array( 'none' ),
		);
	}

	/**
	 * Serve a well-known document when the request path matches, then exit.
	 * No-op for any other request.
	 *
	 * @param WP $wp Current WordPress environment (unused).
	 */
	public static function maybe_serve( $wp = null ): void {
		if ( ! ELPHMCP_OAuth_Server::is_enabled() ) {
			return;
		}
		$path = self::request_path();

		// Match both the root well-known path and the resource-scoped variant
		// clients build by appending the resource path, e.g.
		// /.well-known/oauth-protected-resource/wp-json/mcp/elphmcp-server
		// (RFC 9728 §3.1). Exact-match-only 404s the request real MCP clients
		// actually make, which silently breaks OAuth discovery.
		if ( self::path_matches( $path, self::PATH_PROTECTED_RESOURCE ) ) {
			self::emit( self::protected_resource_document() );
		}
		if ( self::path_matches( $path, self::PATH_AUTH_SERVER ) ) {
			self::emit( self::authorization_server_document() );
		}
	}

	/**
	 * Whether a request path is the given well-known path or a resource-scoped
	 * variant of it (the well-known path followed by a "/…" resource path).
	 *
	 * @param string $path     Request path.
	 * @param string $wellknown Base well-known path.
	 * @return bool
	 */
	public static function path_matches( string $path, string $wellknown ): bool {
		return $path === $wellknown || 0 === strpos( $path, $wellknown . '/' );
	}

	/**
	 * The current request path (no query string, no trailing slash except root).
	 *
	 * @return string
	 */
	private static function request_path(): string {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		if ( '/' !== $path ) {
			$path = untrailingslashit( $path );
		}
		return $path;
	}

	/**
	 * Emit a JSON document with permissive CORS (public discovery) and exit.
	 *
	 * @param array $doc Document.
	 */
	private static function emit( array $doc ): void {
		if ( ! headers_sent() ) {
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Access-Control-Allow-Origin: *' );
			header( 'Cache-Control: public, max-age=3600' );
		}
		echo wp_json_encode( $doc );
		exit;
	}
}
