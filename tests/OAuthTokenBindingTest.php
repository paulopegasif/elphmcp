<?php
/**
 * Tests for OAuth resource binding, refresh rotation and the per-client lock.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

if ( ! defined( 'ARRAY_A' ) ) {
	define( 'ARRAY_A', 'ARRAY_A' );
}
if ( ! function_exists( 'rest_url' ) ) {
	function rest_url( $path = '' ) {
		return 'https://example.test/wp-json/' . $path;
	}
}
if ( ! class_exists( 'WP_REST_Response' ) ) {
	class WP_REST_Response {
		public $data;
		public $status;
		public function __construct( $data = null, $status = 200 ) {
			$this->data   = $data;
			$this->status = $status;
		}
	}
}

foreach ( array( 'util', 'metadata', 'server', 'store', 'token', 'authorize', 'bearer' ) as $elphmcp_unit ) {
	require_once ELPHMCP_DIR . 'includes/oauth/class-oauth-' . $elphmcp_unit . '.php';
}

/** Array-backed tokens table plus named locks. */
class ELPHMCP_Test_OAuth_Wpdb {
	public $prefix      = 'wp_';
	public $insert_id   = 0;
	public $rows        = array();
	public $lock_answer = '1';
	public $fail_insert = false;
	public $log         = array();

	public function suppress_errors( $on = true ) {
		return false;
	}
	public function prepare( $sql, ...$args ) {
		return array( $sql, $args );
	}
	public function get_var( $q ) {
		$this->log[] = false !== strpos( $q[0], 'RELEASE_LOCK' ) ? 'release' : 'lock';
		return $this->lock_answer;
	}
	public function insert( $table, $data, $formats = null ) {
		if ( $this->fail_insert ) {
			return false;
		}
		$this->log[]                    = 'insert';
		$data['id']                     = ++$this->insert_id;
		$this->rows[ $this->insert_id ] = $data;
		return 1;
	}
	public function get_row( $q, $output = null ) {
		foreach ( $this->rows as $row ) {
			if ( $row['token_hash'] === $q[1][0] && $row['token_type'] === $q[1][1] && $row['expires_at'] > $q[1][2] ) {
				return $row;
			}
		}
		return null;
	}
	public function query( $q ) { // Only rotate_out_refresh() issues one here.
		list( $successor, $until, $id )  = $q[1];
		$this->rows[ $id ]['refresh_of'] = $successor;
		$this->rows[ $id ]['expires_at'] = min( $this->rows[ $id ]['expires_at'], $until );
		return 1;
	}
	public function delete( $table, $where, $formats = null ) {
		$this->log[] = 'delete';
		$before      = count( $this->rows );
		$this->rows  = array_filter( $this->rows, static fn( $r ) => $r[ key( $where ) ] !== current( $where ) );
		return $before - count( $this->rows );
	}
}

class OAuthTokenBindingTest extends TestCase {

	private const OWN   = 'https://example.test/wp-json/mcp/elphmcp-server';
	private const OTHER = 'https://other.test/wp-json/mcp/elphmcp-server';

	private $db;
	private $real_db;

	protected function setUp(): void {
		elphmcp_test_reset();
		$this->real_db   = $GLOBALS['wpdb'];
		$this->db        = new ELPHMCP_Test_OAuth_Wpdb();
		$GLOBALS['wpdb'] = $this->db;
	}

	protected function tearDown(): void {
		$GLOBALS['wpdb'] = $this->real_db;
	}

	private function post( array $body ) {
		$request = new class( $body ) {
			private $body;
			public function __construct( $body ) {
				$this->body = $body;
			}
			public function get_body_params() {
				return $this->body;
			}
		};
		return isset( $body['token'] ) ? ELPHMCP_OAuth_Token::handle_revoke( $request ) : ELPHMCP_OAuth_Token::handle_token( $request );
	}

	private function refresh( string $token, array $extra = array() ) {
		return $this->post( array( 'grant_type' => 'refresh_token', 'client_id' => 'app', 'refresh_token' => $token ) + $extra );
	}

	private function code_exchange( array $payload = array(), array $extra = array() ) {
		$verifier = str_repeat( 'v', 50 );
		$code     = ELPHMCP_OAuth_Store::issue_code(
			$payload + array(
				'client_id'      => 'app',
				'user_id'        => 1,
				'redirect_uri'   => 'https://app.test/cb',
				'code_challenge' => ELPHMCP_OAuth_Util::base64url_encode( hash( 'sha256', $verifier, true ) ),
				'scopes'         => 'mcp',
			)
		);
		return $this->post( array( 'grant_type' => 'authorization_code', 'client_id' => 'app', 'code' => $code, 'redirect_uri' => 'https://app.test/cb', 'code_verifier' => $verifier ) + $extra );
	}

	public function test_resource_comparison(): void {
		foreach ( array( '', self::OWN, self::OWN . '/', 'HTTPS://Example.test:443/wp-json/mcp/elphmcp-server' ) as $own ) {
			$this->assertTrue( ELPHMCP_OAuth_Metadata::is_own_resource( $own ), $own );
		}
		foreach ( array( self::OTHER, 'https://example.test/', self::OWN . '-x', self::OWN . '#f', 'https://u@example.test/wp-json/mcp/elphmcp-server', 'https://example.test:8443/wp-json/mcp/elphmcp-server', 'nonsense' ) as $other ) {
			$this->assertFalse( ELPHMCP_OAuth_Metadata::is_own_resource( $other ), $other );
		}
	}

	public function test_authorize_refuses_another_resource(): void {
		$params = array( 'response_type' => 'code', 'code_challenge_method' => 'S256', 'code_challenge' => 'x' );
		$this->assertIsArray( ELPHMCP_OAuth_Authorize::validate_params( $params, array() ) );
		$this->assertSame( self::OWN, ELPHMCP_OAuth_Authorize::validate_params( $params + array( 'resource' => self::OWN ), array() )['resource'] );
		$this->assertSame( 'invalid_target', ELPHMCP_OAuth_Authorize::validate_params( $params + array( 'resource' => self::OTHER ), array() )->get_error_code() );
	}

	public function test_code_exchange_checks_the_resource(): void {
		$this->assertSame( 200, $this->code_exchange()->status );
		$this->assertSame( array( self::OWN ), array_values( array_unique( array_column( $this->db->rows, 'resource' ) ) ) );
		$this->assertSame( 200, $this->code_exchange( array( 'resource' => self::OWN ), array( 'resource' => self::OWN ) )->status );
		$this->assertSame( 'invalid_target', $this->code_exchange( array(), array( 'resource' => self::OTHER ) )->data['error'] );
		$this->assertSame( 'invalid_target', $this->code_exchange( array( 'resource' => self::OTHER ) )->data['error'] );
	}

	public function test_refresh_checks_the_resource_and_accepts_older_tokens(): void {
		$token = $this->code_exchange()->data['refresh_token'];
		$this->assertSame( 'invalid_target', $this->refresh( $token, array( 'resource' => self::OTHER ) )->data['error'] );

		$this->db->rows[1]['resource'] = self::OTHER;
		$this->assertSame( 'invalid_target', $this->refresh( $token )->data['error'] );

		unset( $this->db->rows[1]['resource'] ); // Issued before 0.1.13.
		$this->assertSame( 200, $this->refresh( $token )->status );
	}

	public function test_bearer_refuses_a_token_for_another_resource(): void {
		$token = $this->code_exchange()->data['access_token'];
		foreach ( $this->db->rows as $id => $row ) {
			$this->db->rows[ $id ]['resource'] = self::OTHER;
		}
		$request = new class( $token ) {
			private $token;
			public function __construct( $token ) {
				$this->token = $token;
			}
			public function get_header( $name ) {
				return 'Bearer ' . $this->token;
			}
		};
		$this->assertFalse( ELPHMCP_OAuth_Bearer::permission_callback( $request ) );
	}

	public function test_replaced_refresh_token_works_only_for_the_grace_period(): void {
		$old = $this->code_exchange()->data['refresh_token'];
		$this->assertSame( 200, $this->refresh( $old )->status );
		$until = $this->db->rows[1]['expires_at'];
		$this->assertLessThanOrEqual( time() + ELPHMCP_OAuth_Token::REFRESH_GRACE, $until );
		$this->assertSame( 200, $this->refresh( $old )->status, 'a retry gets a new pair' );
		$this->assertSame( $until, $this->db->rows[1]['expires_at'], 'a retry does not extend the grace period' );

		$this->db->rows[1]['expires_at'] = time() - 1;
		$this->assertSame( 'invalid_grant', $this->refresh( $old )->data['error'] );
	}

	public function test_revoking_the_new_refresh_token_also_kills_the_replaced_one(): void {
		$old = $this->code_exchange()->data['refresh_token'];
		$new = $this->refresh( $old )->data['refresh_token'];
		$this->assertSame( 200, $this->post( array( 'token' => $new ) )->status );
		$this->assertSame( 'invalid_grant', $this->refresh( $old )->data['error'] );
	}

	public function test_busy_lock_changes_nothing(): void {
		$token                 = $this->code_exchange()->data['refresh_token'];
		$rows                  = $this->db->rows;
		$this->db->lock_answer = '0';
		$this->assertSame( 503, $this->refresh( $token )->status );
		$this->assertSame( 503, $this->post( array( 'token' => $token ) )->status );
		$this->assertFalse( ELPHMCP_OAuth_Store::revoke_client( 'app' ) );
		$this->assertSame( $rows, $this->db->rows );
	}

	public function test_lock_is_released_after_the_write_and_optional(): void {
		$token = $this->code_exchange()->data['refresh_token'];
		$this->assertSame( array( 'lock', 'insert', 'insert', 'release' ), $this->db->log );

		$this->db->lock_answer = null; // No named locks on this database.
		$this->assertSame( 200, $this->refresh( $token )->status );
		$this->assertTrue( ELPHMCP_OAuth_Store::revoke_client( 'app' ) );
		$this->assertSame( array(), $this->db->rows );
	}

	public function test_unsaved_token_is_an_error_and_keeps_the_old_one(): void {
		$token                 = $this->code_exchange()->data['refresh_token'];
		$this->db->fail_insert = true;
		$this->assertSame( 500, $this->refresh( $token )->status );
		$this->db->fail_insert = false;
		$this->assertSame( 200, $this->refresh( $token )->status );
	}
}
