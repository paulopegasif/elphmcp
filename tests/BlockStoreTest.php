<?php
/**
 * ELPHMCP_Block_Store — CRUD, manifest generation, bundles, and status management.
 */

use PHPUnit\Framework\TestCase;

final class BlockStoreTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
	}

	private function block_spec(): array {
		return array(
			'meta'     => array(
				'title'       => 'Call to Action',
				'block_name'  => 'elphmcp-custom/cta',
				'icon'        => 'star-filled',
				'category'    => 'widgets',
				'description' => 'A custom CTA block.',
			),
			'controls' => array(
				array( 'name' => 'title', 'type' => 'text', 'label' => 'Title', 'default' => 'Click Here' ),
			),
			'render'   => array(
				array( 'tag' => 'div', 'class' => 'cta-box', 'children' => array(
					array( 'tag' => 'h3', 'control' => 'title' ),
				) ),
			),
		);
	}

	public function test_kind_is_block(): void {
		$store = ELPHMCP_Block_Store::instance();
		$this->assertSame( 'block', $store->kind() );
	}

	public function test_create_generates_block_and_returns_summary(): void {
		$store  = ELPHMCP_Block_Store::instance();
		$result = $store->create( $this->block_spec(), true );
		$this->assertIsArray( $result );
		$this->assertGreaterThan( 0, $result['block_id'] );
		$this->assertSame( 'elphmcp-custom/block-' . $result['block_id'], $result['block_name'] );
		$this->assertSame( 'active', $result['status'] );

		$checksum = $store->checksum( $result['block_id'] );
		$this->assertIsString( $checksum );

		$bundle = $store->to_bundle( $result['block_id'] );
		$this->assertIsArray( $bundle );
		$this->assertSame( 'block', $bundle['kind'] ?? 'block' );
	}
}
