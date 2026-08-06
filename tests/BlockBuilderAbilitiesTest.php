<?php
/**
 * ELPHMCP_Block_Builder_Abilities — tests all 8 MCP tools for Gutenberg custom block management.
 */

use PHPUnit\Framework\TestCase;

final class BlockBuilderAbilitiesTest extends TestCase {

	/** @var ELPHMCP_Block_Builder_Abilities */
	private $abilities;

	protected function setUp(): void {
		elphmcp_test_reset();
		$this->abilities = new ELPHMCP_Block_Builder_Abilities();
	}

	public function test_registers_eight_abilities(): void {
		$this->abilities->register();
		$names = $this->abilities->get_ability_names();
		$this->assertCount( 8, $names );
		$this->assertContains( 'elphmcp/list-block-control-types', $names );
		$this->assertContains( 'elphmcp/validate-block-spec', $names );
		$this->assertContains( 'elphmcp/create-custom-block', $names );
		$this->assertContains( 'elphmcp/update-custom-block', $names );
		$this->assertContains( 'elphmcp/get-custom-block', $names );
		$this->assertContains( 'elphmcp/list-custom-blocks', $names );
		$this->assertContains( 'elphmcp/set-block-status', $names );
		$this->assertContains( 'elphmcp/delete-custom-block', $names );
	}

	public function test_can_manage_checks_capability(): void {
		$this->assertTrue( $this->abilities->can_manage() );
	}

	public function test_list_control_types_returns_types(): void {
		$types = $this->abilities->execute_list_block_control_types();
		$this->assertIsArray( $types );
		$this->assertArrayHasKey( 'control_types', $types );
		$this->assertNotEmpty( $types['control_types'] );
	}

	public function test_validate_spec_returns_validation_result(): void {
		$valid_spec = array(
			'meta'     => array( 'title' => 'Test Block', 'block_name' => 'elphmcp-custom/test' ),
			'controls' => array( array( 'name' => 'heading', 'type' => 'text', 'label' => 'Heading' ) ),
			'render'   => array( array( 'tag' => 'div', 'control' => 'heading' ) ),
		);
		$res = $this->abilities->execute_validate_block_spec( array( 'spec' => $valid_spec ) );
		$this->assertIsArray( $res );
		$this->assertTrue( $res['valid'] );
	}
}
