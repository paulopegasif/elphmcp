<?php
/**
 * ELPHMCP_Themer_Pro_Matchers — unit tests.
 */

use PHPUnit\Framework\TestCase;

final class ThemerProMatchersTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
	}

	public function test_register_matchers(): void {
		$matchers = ELPHMCP_Themer_Pro_Matchers::register( array() );
		$this->assertArrayHasKey( 'post', $matchers );
		$this->assertArrayHasKey( 'tax', $matchers );
		$this->assertArrayHasKey( 'term', $matchers );
		$this->assertArrayHasKey( 'author', $matchers );
		$this->assertArrayHasKey( 'author-archive', $matchers );
		$this->assertArrayHasKey( 'date', $matchers );
	}

	public function test_post_matcher(): void {
		$matchers = ELPHMCP_Themer_Pro_Matchers::register( array() );
		$post_matcher = $matchers['post']['callback'];

		$ctx_match = array( 'is_singular' => true, 'post_id' => 5 );
		$ctx_fail  = array( 'is_singular' => true, 'post_id' => 12 );

		$this->assertTrue( call_user_func( $post_matcher, array( 'object' => 'post:5' ), $ctx_match ) );
		$this->assertFalse( call_user_func( $post_matcher, array( 'object' => 'post:5' ), $ctx_fail ) );
	}

	public function test_date_matcher(): void {
		$matchers = ELPHMCP_Themer_Pro_Matchers::register( array() );
		$date_matcher = $matchers['date']['callback'];

		$this->assertTrue( call_user_func( $date_matcher, array( 'object' => 'date' ), array( 'is_date' => true ) ) );
		$this->assertFalse( call_user_func( $date_matcher, array( 'object' => 'date' ), array( 'is_date' => false ) ) );
	}
}
