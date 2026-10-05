<?php
/**
 * ELPHMCP Skills — unit tests.
 */

use PHPUnit\Framework\TestCase;

final class SkillsTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
		ELPHMCP_Skill_Catalog::reset_cache();
	}

	public function test_skill_directories_detected(): void {
		$dirs = ELPHMCP_Skill_Catalog::get_skill_directories();
		$this->assertNotEmpty( $dirs );
		foreach ( $dirs as $d ) {
			$this->assertTrue( is_dir( $d ) );
		}
	}

	public function test_catalog_finds_all_bundled_skills(): void {
		$all = ELPHMCP_Skill_Catalog::all();
		$this->assertNotEmpty( $all );

		$expected_skills = array(
			'elementor-motion-system',
			'elementor-responsive-grids',
			'wordpress-elementor',
			'wp-elementor-skill',
			'wp-plugin-dev',
			'wp-plugin-review',
		);

		foreach ( $expected_skills as $slug ) {
			$this->assertArrayHasKey( $slug, $all, "Expected skill '$slug' to be discovered." );
			$this->assertNotEmpty( $all[ $slug ]['name'] );
			$this->assertNotEmpty( $all[ $slug ]['description'] );
			$this->assertFileExists( $all[ $slug ]['path'] );
		}
	}

	public function test_catalog_list_and_search(): void {
		$all = ELPHMCP_Skill_Catalog::list();
		$this->assertGreaterThanOrEqual( 6, count( $all ) );

		$motion = ELPHMCP_Skill_Catalog::list( 'motion' );
		$this->assertNotEmpty( $motion );
		$slugs = array_column( $motion, 'slug' );
		$this->assertContains( 'elementor-motion-system', $slugs );

		$none = ELPHMCP_Skill_Catalog::list( 'nonexistent-xyz-search-query' );
		$this->assertEmpty( $none );
	}

	public function test_catalog_get_skill_content(): void {
		$res = ELPHMCP_Skill_Catalog::get( 'elementor-motion-system' );
		$this->assertIsArray( $res );
		$this->assertSame( 'elementor-motion-system', $res['slug'] );
		$this->assertStringContainsString( 'GSAP', $res['content'] );
		$this->assertSame( 'SKILL.md', $res['file'] );
	}

	public function test_catalog_get_reference_file(): void {
		$res = ELPHMCP_Skill_Catalog::get( 'wp-elementor-skill', 'widget-button.md' );
		$this->assertIsArray( $res );
		$this->assertSame( 'wp-elementor-skill', $res['slug'] );
		$this->assertSame( 'widget-button.md', $res['file'] );
		$this->assertNotEmpty( $res['content'] );
	}

	public function test_catalog_security_traversal_blocked(): void {
		$bad_slug = ELPHMCP_Skill_Catalog::get( '../evil' );
		$this->assertTrue( is_wp_error( $bad_slug ) );

		$bad_file = ELPHMCP_Skill_Catalog::get( 'wp-elementor-skill', '../wp-config.php' );
		$this->assertTrue( is_wp_error( $bad_file ) );
	}

	public function test_discovery_catalog(): void {
		$summary = ELPHMCP_Skill_Catalog::discovery_catalog();
		$this->assertStringContainsString( '## Agent Skills', $summary );
		$this->assertStringContainsString( 'elementor-motion-system', $summary );
		$this->assertStringContainsString( 'wp-elementor-skill', $summary );
	}

	public function test_skill_abilities_registration_and_tools(): void {
		$abilities = new ELPHMCP_Skill_Abilities();
		$names     = $abilities->get_ability_names();

		$this->assertCount( 2, $names );
		$this->assertContains( 'elphmcp/list-skills', $names );
		$this->assertContains( 'elphmcp/get-skill', $names );

		$abilities->register();
		$this->assertTrue( isset( $GLOBALS['elphmcp_test']['abilities']['elphmcp/list-skills'] ) );
		$this->assertTrue( isset( $GLOBALS['elphmcp_test']['abilities']['elphmcp/get-skill'] ) );

		// Test list tool callback
		$list_res = $abilities->tool_list_skills();
		$this->assertArrayHasKey( 'skills', $list_res );
		$this->assertGreaterThanOrEqual( 6, $list_res['count'] );

		// Test get tool callback
		$get_res = $abilities->tool_get_skill( array( 'slug' => 'wp-plugin-dev' ) );
		$this->assertTrue( $get_res['success'] );
		$this->assertSame( 'wp-plugin-dev', $get_res['slug'] );
		$this->assertNotEmpty( $get_res['content'] );
	}

	public function test_agent_skills_module_toggle(): void {
		$module = new ELPHMCP_Agent_Skills_Module();
		$this->assertSame( 'agent-skills', $module->id() );
		$this->assertSame( 'free', $module->tier() );
		$this->assertTrue( $module->default_active() );

		// Active by default
		$this->assertTrue( ELPHMCP_Agent_Skills_Module::is_enabled() );
	}
}
