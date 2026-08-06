<?php
/**
 * ELPHMCP_Memory_Store — unit tests.
 */

use PHPUnit\Framework\TestCase;

final class MemoryStoreTest extends TestCase {

	/** @var ELPHMCP_Memory_Store */
	private $store;

	protected function setUp(): void {
		elphmcp_test_reset();
		$this->store = ELPHMCP_Memory_Store::instance();
	}

	public function test_singleton(): void {
		$this->assertInstanceOf( ELPHMCP_Memory_Store::class, $this->store );
	}

	public function test_add_guidance_success(): void {
		$post_id = $this->store->add_guidance(
			array(
				'body'   => 'Test guidance body',
				'type'   => 'guidance',
				'source' => 'admin',
				'status' => 'publish',
			)
		);

		$this->assertIsInt( $post_id );
		$this->assertGreaterThan( 0, $post_id );

		$post = get_post( $post_id );
		$this->assertNotNull( $post );
		$this->assertSame( 'Test guidance body', $post->post_content );
		$this->assertSame( 'publish', $post->post_status );
	}

	public function test_add_guidance_empty_body_error(): void {
		$res = $this->store->add_guidance(
			array(
				'body' => '',
			)
		);
		$this->assertInstanceOf( WP_Error::class, $res );
		$this->assertSame( 'empty_body', $res->get_error_code() );
	}

	public function test_update_guidance(): void {
		$post_id = $this->store->add_guidance(
			array(
				'body' => 'Original',
			)
		);

		$ok = $this->store->update_guidance( $post_id, array( 'body' => 'Updated' ) );
		$this->assertTrue( $ok );

		$post = get_post( $post_id );
		$this->assertSame( 'Updated', $post->post_content );
	}

	public function test_set_guidance_status(): void {
		$post_id = $this->store->add_guidance(
			array(
				'body'   => 'Body',
				'status' => 'pending',
			)
		);

		$ok = $this->store->set_guidance_status( $post_id, 'publish' );
		$this->assertTrue( $ok );

		$post = get_post( $post_id );
		$this->assertSame( 'publish', $post->post_status );
	}
}
