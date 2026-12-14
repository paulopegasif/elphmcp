<?php
/**
 * Saving the Tools form must not lose the disabled state of tools that are
 * missing from the catalog because their module or plugin is off.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

require_once ELPHMCP_DIR . 'includes/admin/class-admin.php';

class SanitizeDisabledToolsTest extends TestCase {

	private const THEMER = 'elphmcp/create-theme-php-template';

	protected function setUp(): void {
		$_POST = array();
		update_option( ELPHMCP_Admin::OPTION_DISABLED_TOOLS, array() );
	}

	protected function tearDown(): void {
		$_POST = array();
		update_option( ELPHMCP_Admin::OPTION_DISABLED_TOOLS, array() );
	}

	/** @param string[] $catalog */
	private function sanitize( array $catalog, $input ): array {
		$admin = $this->getMockBuilder( ELPHMCP_Admin::class )
			->disableOriginalConstructor()
			->onlyMethods( array( 'get_all_tool_slugs' ) )
			->getMock();
		$admin->method( 'get_all_tool_slugs' )->willReturn( $catalog );
		return $admin->sanitize_disabled_tools( $input );
	}

	/** @param string[] $enabled */
	private function submit( array $enabled ): void {
		$_POST = array(
			'option_page'                        => ELPHMCP_Admin::SETTINGS_GROUP,
			ELPHMCP_Admin::OPTION_DISABLED_TOOLS => $enabled,
		);
	}

	public function test_form_save_keeps_disabled_tools_missing_from_the_catalog(): void {
		update_option( ELPHMCP_Admin::OPTION_DISABLED_TOOLS, array( 'elphmcp/a', self::THEMER, 'elphmcp/add-heading', 'elphmcp/get-acf-fields' ) );
		$this->submit( array( 'elphmcp/a' ) );
		// a is turned on, b off; the retired slugs are not carried over.
		$this->assertSame( array( 'elphmcp/b', self::THEMER ), $this->sanitize( array( 'elphmcp/a', 'elphmcp/b' ), null ) );
	}

	public function test_form_save_still_enables_a_listed_tool(): void {
		update_option( ELPHMCP_Admin::OPTION_DISABLED_TOOLS, array( self::THEMER ) );
		$this->submit( array( self::THEMER ) );
		$this->assertSame( array(), $this->sanitize( array( self::THEMER ), null ) );
	}

	public function test_programmatic_update_keeps_unlisted_but_not_retired_or_malformed_slugs(): void {
		$input  = array( self::THEMER, 'elphmcp/a', 'elphmcp/add-heading', 'elphmcp/get-acf-fields', 'other/tool', 'junk' );
		$result = $this->sanitize( array( 'elphmcp/a', 'elphmcp/b' ), $input );
		$this->assertSame( array( 'elphmcp/a', self::THEMER ), $result );
		$this->assertSame( $result, $this->sanitize( array( 'elphmcp/a', 'elphmcp/b' ), $result ) );
	}

	public function test_programmatic_update_can_remove_an_unlisted_slug(): void {
		update_option( ELPHMCP_Admin::OPTION_DISABLED_TOOLS, array( self::THEMER ) );
		$this->assertSame( array(), $this->sanitize( array( 'elphmcp/a' ), array() ) );
	}
}
