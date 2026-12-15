<?php
/**
 * Tests for the OAuth checks a client cannot get around: PKCE, redirect URIs,
 * registration, authorization parameters, the code exchange and Bearer parsing.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

if ( ! function_exists( 'rest_url' ) ) {
	function rest_url( $path = '' ) {
		return 'https://example.test/wp-json/' . $path;
	}
}

if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( $url, $component );
	}
}

foreach ( array( 'util', 'metadata', 'server', 'clients', 'token', 'authorize', 'bearer' ) as $elphmcp_unit ) {
	require_once ELPHMCP_DIR . 'includes/oauth/class-oauth-' . $elphmcp_unit . '.php';
}

class OAuthValidationTest extends TestCase {

	// RFC 7636 appendix B.
	const VERIFIER  = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';
	const CHALLENGE = 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM';

	protected function setUp(): void {
		elphmcp_test_reset();
	}

	// --- PKCE -------------------------------------------------------------

	public function test_pkce_matches_the_rfc_example(): void {
		$this->assertSame( self::CHALLENGE, ELPHMCP_OAuth_Util::code_challenge_s256( self::VERIFIER ) );
		$this->assertTrue( ELPHMCP_OAuth_Util::verify_pkce( self::VERIFIER, self::CHALLENGE ) );
	}

	public function test_pkce_refuses_plain_short_long_and_wrong_verifiers(): void {
		$this->assertFalse( ELPHMCP_OAuth_Util::verify_pkce( self::VERIFIER, self::VERIFIER, 'plain' ) );
		$this->assertFalse( ELPHMCP_OAuth_Util::verify_pkce( self::VERIFIER, self::CHALLENGE, 'plain' ) );
		$short = substr( self::VERIFIER, 0, 42 );
		$this->assertFalse( ELPHMCP_OAuth_Util::verify_pkce( $short, ELPHMCP_OAuth_Util::code_challenge_s256( $short ) ) );
		$long = str_repeat( 'a', 129 );
		$this->assertFalse( ELPHMCP_OAuth_Util::verify_pkce( $long, ELPHMCP_OAuth_Util::code_challenge_s256( $long ) ) );
		$this->assertFalse( ELPHMCP_OAuth_Util::verify_pkce( self::VERIFIER . 'x', self::CHALLENGE ) );
		$this->assertFalse( ELPHMCP_OAuth_Util::verify_pkce( self::VERIFIER, '' ) );
	}

	public function test_tokens_are_random_url_safe_and_stored_hashed(): void {
		$a = ELPHMCP_OAuth_Util::generate_token();
		$this->assertMatchesRegularExpression( '/^[A-Za-z0-9_-]{43}$/', $a );
		$this->assertNotSame( $a, ELPHMCP_OAuth_Util::generate_token() );
		$this->assertMatchesRegularExpression( '/^[a-f0-9]{64}$/', ELPHMCP_OAuth_Util::hash_token( $a ) );
		$this->assertNotSame( $a, ELPHMCP_OAuth_Util::hash_token( $a ) );
		$this->assertMatchesRegularExpression( '/^elphmcp_[a-f0-9]{24}$/', ELPHMCP_OAuth_Util::generate_client_id() );
		$this->assertSame( "\x00\xff binary", ELPHMCP_OAuth_Util::base64url_decode( ELPHMCP_OAuth_Util::base64url_encode( "\x00\xff binary" ) ) );
	}

	// --- Redirect URIs ----------------------------------------------------

	#[DataProvider( 'redirect_uris' )]
	public function test_registration_accepts_only_safe_redirect_uris( string $uri, bool $ok ): void {
		$this->assertSame( $ok, ELPHMCP_OAuth_Clients::is_allowed_redirect_uri( $uri ), $uri );
	}

	public static function redirect_uris(): array {
		return array(
			'https'                     => array( 'https://claude.ai/api/mcp/auth_callback', true ),
			'http loopback v4'          => array( 'http://127.0.0.1:33418/callback', true ),
			'http loopback v6'          => array( 'http://[::1]:33418/callback', true ),
			'http localhost'            => array( 'http://localhost:6274/oauth/callback', true ),
			'app scheme'                => array( 'vscode://vscode.github-authentication/did-authenticate', true ),
			'cursor scheme'             => array( 'cursor://anysphere.cursor-retrieval/oauth/callback', true ),
			'http on a real host'       => array( 'http://evil.example/callback', false ),
			'HTTP upper case'           => array( 'HTTP://evil.example/callback', false ),
			'http with loopback-ish'    => array( 'http://127.0.0.1.evil.example/callback', false ),
			'fragment'                  => array( 'https://claude.ai/cb#x', false ),
			'relative'                  => array( '/callback', false ),
			'javascript'                => array( 'javascript:alert(document.cookie)', false ),
			'JavaScript mixed case'     => array( 'JavaScript:alert(1)', false ),
			'data'                      => array( 'data:text/html,<script>alert(1)</script>', false ),
			'vbscript'                  => array( 'vbscript:msgbox(1)', false ),
			'file'                      => array( 'file:///etc/passwd', false ),
			'blob'                      => array( 'blob:https://example.test/uuid', false ),
			'invalid scheme characters' => array( 'ht_tp://x/', false ),
		);
	}

	public function test_registration_is_validated_and_normalized(): void {
		$this->assertInstanceOf( WP_Error::class, ELPHMCP_OAuth_Clients::validate_registration( array() ) );
		$this->assertInstanceOf( WP_Error::class, ELPHMCP_OAuth_Clients::validate_registration( array( 'redirect_uris' => 'https://x.test/cb' ) ) );
		$this->assertInstanceOf( WP_Error::class, ELPHMCP_OAuth_Clients::validate_registration( array( 'redirect_uris' => array( 'https://x.test/cb', 'javascript:alert(1)' ) ) ) );
		$this->assertInstanceOf( WP_Error::class, ELPHMCP_OAuth_Clients::validate_registration( array( 'redirect_uris' => array( 42 ) ) ) );

		$ok = ELPHMCP_OAuth_Clients::validate_registration( array(
			'redirect_uris' => array( 'https://x.test/cb', 'https://x.test/cb' ),
			'client_name'   => '   ',
		) );
		$this->assertSame( array( 'https://x.test/cb' ), $ok['redirect_uris'] );
		$this->assertSame( 'MCP Client', $ok['client_name'] );
	}

	public function test_redirect_match_is_exact_except_the_loopback_port(): void {
		$m = array( ELPHMCP_OAuth_Util::class, 'redirect_uri_matches' );
		$this->assertTrue( $m( 'https://claude.ai/cb', 'https://claude.ai/cb' ) );
		$this->assertFalse( $m( 'https://claude.ai/cb', 'https://claude.ai/cb/' ) );
		$this->assertFalse( $m( 'https://claude.ai/cb', 'https://claude.ai:8443/cb' ) );
		$this->assertFalse( $m( 'https://claude.ai/cb', 'https://claude.ai.evil.example/cb' ) );
		// RFC 8252 §7.3: native apps bind an ephemeral port.
		$this->assertTrue( $m( 'http://127.0.0.1/cb', 'http://127.0.0.1:51234/cb' ) );
		$this->assertTrue( $m( 'http://[::1]:1/cb', 'http://[::1]:2/cb' ) );
		$this->assertFalse( $m( 'http://127.0.0.1/cb', 'http://127.0.0.1:51234/other' ) );
		$this->assertFalse( $m( 'http://127.0.0.1/cb', 'http://localhost:51234/cb' ) );
		$this->assertFalse( $m( 'http://127.0.0.1/cb', 'https://127.0.0.1:51234/cb' ) );
	}

	public function test_redirect_must_be_registered_for_that_client(): void {
		$client = array( 'redirect_uris' => array( 'https://claude.ai/cb', 7 ) );
		$this->assertTrue( ELPHMCP_OAuth_Authorize::redirect_registered( $client, 'https://claude.ai/cb' ) );
		$this->assertFalse( ELPHMCP_OAuth_Authorize::redirect_registered( $client, 'https://evil.example/cb' ) );
		$this->assertFalse( ELPHMCP_OAuth_Authorize::redirect_registered( array(), 'https://claude.ai/cb' ) );
	}

	public function test_build_redirect_encodes_and_keeps_an_existing_query(): void {
		$this->assertSame(
			'https://x.test/cb?a=1&code=c%26d&state=s%20t',
			ELPHMCP_OAuth_Authorize::build_redirect( 'https://x.test/cb?a=1', array( 'code' => 'c&d', 'state' => 's t' ) )
		);
		$this->assertSame( 'https://x.test/cb', ELPHMCP_OAuth_Authorize::build_redirect( 'https://x.test/cb', array( 'state' => '' ) ) );
	}

	// --- Authorization request ----------------------------------------------

	private function params( array $over = array() ): array {
		return array_merge( array(
			'response_type'         => 'code',
			'client_id'             => 'elphmcp_abc',
			'redirect_uri'          => 'https://claude.ai/cb',
			'code_challenge'        => self::CHALLENGE,
			'code_challenge_method' => 'S256',
			'state'                 => 'xyz',
		), $over );
	}

	public function test_authorization_requires_code_flow_a_known_client_and_s256(): void {
		$client = array( 'client_id' => 'elphmcp_abc' );
		$code   = static fn( $r ) => is_wp_error( $r ) ? $r->get_error_code() : 'ok';

		$this->assertSame( 'ok', $code( ELPHMCP_OAuth_Authorize::validate_params( $this->params(), $client ) ) );
		$this->assertSame( 'unsupported_response_type', $code( ELPHMCP_OAuth_Authorize::validate_params( $this->params( array( 'response_type' => 'token' ) ), $client ) ) );
		$this->assertSame( 'invalid_request', $code( ELPHMCP_OAuth_Authorize::validate_params( $this->params(), null ) ) );
		$this->assertSame( 'invalid_request', $code( ELPHMCP_OAuth_Authorize::validate_params( $this->params( array( 'code_challenge_method' => 'plain' ) ), $client ) ) );
		$this->assertSame( 'invalid_request', $code( ELPHMCP_OAuth_Authorize::validate_params( $this->params( array( 'code_challenge' => '' ) ), $client ) ) );
		$this->assertSame( 'invalid_target', $code( ELPHMCP_OAuth_Authorize::validate_params( $this->params( array( 'resource' => 'https://other.test/wp-json/mcp/elphmcp-server' ) ), $client ) ) );
	}

	// --- Code exchange ----------------------------------------------------------

	private function payload(): array {
		return array(
			'client_id'      => 'elphmcp_abc',
			'redirect_uri'   => 'https://claude.ai/cb',
			'code_challenge' => self::CHALLENGE,
			'resource'       => '',
		);
	}

	public function test_code_exchange_checks_every_binding(): void {
		$x    = array( ELPHMCP_OAuth_Token::class, 'validate_code_exchange' );
		$code = static fn( $r ) => is_wp_error( $r ) ? $r->get_error_code() : 'ok';
		$p    = $this->payload();

		$this->assertSame( 'ok', $code( $x( $p, 'elphmcp_abc', 'https://claude.ai/cb', self::VERIFIER ) ) );
		$this->assertSame( 'invalid_grant', $code( $x( null, 'elphmcp_abc', 'https://claude.ai/cb', self::VERIFIER ) ), 'unknown or used code' );
		$this->assertSame( 'invalid_grant', $code( $x( $p, 'elphmcp_other', 'https://claude.ai/cb', self::VERIFIER ) ), 'another client' );
		$this->assertSame( 'invalid_grant', $code( $x( $p, 'elphmcp_abc', 'https://claude.ai/cb2', self::VERIFIER ) ), 'another redirect' );
		$this->assertSame( 'invalid_grant', $code( $x( $p, 'elphmcp_abc', 'https://claude.ai/cb', strrev( self::VERIFIER ) ) ), 'wrong verifier' );
		$this->assertSame( 'invalid_grant', $code( $x( $p, 'elphmcp_abc', 'https://claude.ai/cb', '' ) ), 'no verifier' );
	}

	public function test_token_response_shape(): void {
		$this->assertSame(
			array( 'access_token' => 'a', 'token_type' => 'Bearer', 'expires_in' => 60, 'refresh_token' => 'r', 'scope' => 's' ),
			ELPHMCP_OAuth_Token::token_response( 'a', 'r', 60, 's' )
		);
	}

	// --- Bearer --------------------------------------------------------------------

	public function test_bearer_parsing(): void {
		$this->assertSame( 'abc-_.~+/=', ELPHMCP_OAuth_Bearer::parse_bearer( 'Bearer abc-_.~+/=' ) );
		$this->assertSame( 'abc', ELPHMCP_OAuth_Bearer::parse_bearer( '  bearer   abc  ' ) );
		$this->assertSame( '', ELPHMCP_OAuth_Bearer::parse_bearer( 'Basic YWRtaW46cGFzcw==' ) );
		$this->assertSame( '', ELPHMCP_OAuth_Bearer::parse_bearer( 'Bearer' ) );
		$this->assertSame( '', ELPHMCP_OAuth_Bearer::parse_bearer( 'Bearer a b' ) );
		$this->assertSame( '', ELPHMCP_OAuth_Bearer::parse_bearer( "Bearer abc\r\nX-Injected: 1" ) );
	}
}
