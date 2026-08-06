<?php
/**
 * ELPHMCP_Themer_Pro — unit tests.
 */

use PHPUnit\Framework\TestCase;

final class ThemerProTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
	}

	public function test_register_selectors(): void {
		$selectors = ELPHMCP_Themer_Pro::register_selectors( array() );
		$this->assertContains( 'post', $selectors );
		$this->assertContains( 'tax', $selectors );
		$this->assertContains( 'term', $selectors );
		$this->assertContains( 'author', $selectors );
		$this->assertContains( 'author-archive', $selectors );
		$this->assertContains( 'date', $selectors );
	}

	public function test_register_ranker(): void {
		$ranker = ELPHMCP_Themer_Pro::register_ranker();
		$this->assertIsCallable( $ranker );
		$this->assertSame( 42, call_user_func( $ranker, array( 'priority' => 42 ) ) );
	}

	public function test_unlimit_quota(): void {
		$this->assertSame( PHP_INT_MAX, ELPHMCP_Themer_Pro::unlimit_quota() );
	}
}
