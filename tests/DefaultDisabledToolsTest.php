<?php
/**
 * The disabled-by-default seeder and the "off by default" badge read the same
 * list: ELPHMCP_Admin::default_disabled_tool_steps().
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

require_once ELPHMCP_DIR . 'includes/abilities/class-wpcli-abilities.php';
require_once ELPHMCP_DIR . 'includes/admin/class-admin.php';

class DefaultDisabledToolsTest extends TestCase {

	private const CATALOG = array(
		'sample' => array(
			'label' => 'Sample',
			'tools' => array(
				'elphmcp/list-pages'     => array( 'badges' => array( 'read-only' ) ),
				'elphmcp/add-pro-widget' => array( 'badges' => array( 'elementor-pro' ) ),
				'elphmcp/woo-read'       => array( 'badges' => array( 'pro', 'read-only' ) ),
			),
		),
	);

	/** Run the real seeder on a fixed catalog and return the stored list. */
	private function seed( int $applied, array $disabled ): array {
		update_option( ELPHMCP_Admin::OPTION_DEFAULTS_APPLIED, (string) $applied );
		update_option( ELPHMCP_Admin::OPTION_DISABLED_TOOLS, $disabled );
		$admin = $this->getMockBuilder( ELPHMCP_Admin::class )
			->disableOriginalConstructor()
			->onlyMethods( array( 'get_all_tools' ) )
			->getMock();
		$admin->method( 'get_all_tools' )->willReturn( self::CATALOG );
		$admin->maybe_apply_default_disabled_tools();
		return get_option( ELPHMCP_Admin::OPTION_DISABLED_TOOLS );
	}

	public function test_steps_are_ascending_and_end_at_the_current_version(): void {
		$versions = array_keys( ELPHMCP_Admin::default_disabled_tool_steps( self::CATALOG ) );
		$sorted   = $versions;
		sort( $sorted );
		$this->assertSame( $sorted, $versions );
		$this->assertSame( ELPHMCP_Admin::DEFAULTS_VERSION, end( $versions ) );
	}

	public function test_fresh_install_disables_exactly_the_listed_tools(): void {
		$slugs = ELPHMCP_Admin::default_disabled_tool_slugs( self::CATALOG );
		$this->assertSame( $slugs, $this->seed( 0, array() ) );
		foreach ( array( 'add-pro-widget', 'woo-read', 'write-file', 'delete-rows', 'acf-write', 'run-wp-cli', 'forminator-write' ) as $name ) {
			$this->assertContains( 'elphmcp/' . $name, $slugs );
		}
		$this->assertNotContains( 'elphmcp/list-pages', $slugs );
	}

	public function test_upgrade_adds_only_new_steps_and_keeps_user_choices(): void {
		$this->assertSame(
			array( 'elphmcp/list-pages', 'elphmcp/forminator-write', 'elphmcp/get-system-kit', 'elphmcp/inspect-system-kit', 'elphmcp/apply-system-kit-preset' ),
			$this->seed( 25, array( 'elphmcp/list-pages' ) )
		);
		$this->assertSame( array( 'elphmcp/list-pages' ), $this->seed( ELPHMCP_Admin::DEFAULTS_VERSION, array( 'elphmcp/list-pages' ) ) );
	}

	public function test_upgrade_strips_slugs_that_no_longer_exist(): void {
		$result = $this->seed( 4, array( 'elphmcp/add-heading', 'elphmcp/get-acf-fields', 'elphmcp/list-pages' ) );
		$this->assertNotContains( 'elphmcp/add-heading', $result );
		$this->assertNotContains( 'elphmcp/get-acf-fields', $result );
		$this->assertContains( 'elphmcp/list-pages', $result );
		$this->assertNotContains( 'elphmcp/add-pro-widget', $result );
	}
}
