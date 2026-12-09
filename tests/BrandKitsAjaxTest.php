<?php
/**
 * ELPHMCP_Brand_Kits_Ajax — Apply / Restore request handling on the Brand Kits tab.
 *
 * The stub harness has no Elementor, so a valid request stops at the
 * "needs Elementor" refusal; everything before that (capability, nonce, kit
 * lookup, backup lookup) is exercised here.
 */

use PHPUnit\Framework\TestCase;

final class BrandKitsAjaxTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
	}

	private function apply_request( array $extra = array() ): array {
		return array_merge(
			array(
				'nonce'         => 'nonce:' . ELPHMCP_Brand_Kits_Ajax::ACTION_APPLY,
				'kit_slug'      => 'enterprise-blue',
				'category_slug' => 'corporate',
				'backup'        => '1',
			),
			$extra
		);
	}

	private function restore_request( array $extra = array() ): array {
		return array_merge(
			array(
				'nonce'        => 'nonce:' . ELPHMCP_Brand_Kits_Ajax::ACTION_RESTORE,
				'backup_id'    => '0',
				'full_clobber' => '0',
			),
			$extra
		);
	}

	private function seed_backup( int $id, array $snapshot ): void {
		$GLOBALS['elphmcp_test']['posts'][ $id ] = new WP_Post(
			array(
				'ID'         => $id,
				'post_type'  => ELPHMCP_Kit_Backup_Store::POST_TYPE,
				'post_title' => 'Before "Enterprise Blue"',
			)
		);
		update_post_meta( $id, ELPHMCP_Kit_Backup_Store::META_SNAPSHOT, wp_json_encode( $snapshot ) );
	}

	public function test_registers_both_ajax_actions(): void {
		ELPHMCP_Brand_Kits_Ajax::register();
		$hooks = $GLOBALS['elphmcp_test']['hooks'];
		$this->assertArrayHasKey( 'wp_ajax_elphmcp_apply_brand_kit', $hooks );
		$this->assertArrayHasKey( 'wp_ajax_elphmcp_restore_brand_kit', $hooks );
	}

	public function test_view_and_js_use_the_registered_action_names(): void {
		$js   = (string) file_get_contents( ELPHMCP_DIR . 'assets/js/admin.js' );
		$view = (string) file_get_contents( ELPHMCP_DIR . 'includes/admin/views/page-brand-kits.php' );
		foreach ( array( ELPHMCP_Brand_Kits_Ajax::ACTION_APPLY, ELPHMCP_Brand_Kits_Ajax::ACTION_RESTORE ) as $action ) {
			$this->assertStringContainsString( "'" . $action . "'", $js );
			$this->assertStringContainsString( "'" . $action . "'", $view );
		}
	}

	public function test_apply_refuses_without_capability(): void {
		$GLOBALS['elphmcp_test']['caps'] = array( 'edit_posts' );
		$res = ELPHMCP_Brand_Kits_Ajax::handle_apply( $this->apply_request() );
		$this->assertFalse( $res['success'] );
		$this->assertSame( 403, $res['status'] );
	}

	public function test_apply_refuses_bad_nonce(): void {
		$res = ELPHMCP_Brand_Kits_Ajax::handle_apply( $this->apply_request( array( 'nonce' => 'nonce:' . ELPHMCP_Brand_Kits_Ajax::ACTION_RESTORE ) ) );
		$this->assertFalse( $res['success'] );
		$this->assertSame( 403, $res['status'] );
	}

	public function test_apply_rejects_missing_and_unknown_slug(): void {
		$res = ELPHMCP_Brand_Kits_Ajax::handle_apply( $this->apply_request( array( 'kit_slug' => '' ) ) );
		$this->assertSame( 400, $res['status'] );

		$res = ELPHMCP_Brand_Kits_Ajax::handle_apply( $this->apply_request( array( 'kit_slug' => 'no-such-kit' ) ) );
		$this->assertFalse( $res['success'] );
		$this->assertSame( 404, $res['status'] );
		$this->assertArrayHasKey( 'message', $res['data'] );
	}

	public function test_bundled_kit_lookup_by_slug(): void {
		$kit = ELPHMCP_Free_Brand_Kits::find_kit( 'enterprise-blue', 'corporate' );
		$this->assertIsArray( $kit );
		$this->assertSame( 'enterprise-blue', $kit['slug'] );
		foreach ( ELPHMCP_System_Kit_Writer::SYSTEM_SLOTS as $slot ) {
			$this->assertArrayHasKey( $slot, $kit['colors'] );
			$this->assertArrayHasKey( $slot, $kit['typography'] );
		}
		$this->assertNull( ELPHMCP_Free_Brand_Kits::find_kit( 'enterprise-blue', 'not-a-category' ) );
	}

	public function test_apply_with_known_kit_refuses_cleanly_without_elementor(): void {
		$res = ELPHMCP_Brand_Kits_Ajax::handle_apply( $this->apply_request() );
		$this->assertFalse( $res['success'] );
		$this->assertSame( 400, $res['status'] );
		$this->assertStringContainsString( 'Elementor', $res['data']['message'] );
		// Nothing was backed up, since nothing was applied.
		$this->assertSame( array(), $GLOBALS['elphmcp_test']['posts'] );
	}

	public function test_restore_refuses_without_capability_or_nonce(): void {
		$GLOBALS['elphmcp_test']['caps'] = array();
		$this->assertSame( 403, ELPHMCP_Brand_Kits_Ajax::handle_restore( $this->restore_request( array( 'backup_id' => '5' ) ) )['status'] );

		elphmcp_test_reset();
		$this->assertSame( 403, ELPHMCP_Brand_Kits_Ajax::handle_restore( $this->restore_request( array( 'backup_id' => '5', 'nonce' => '' ) ) )['status'] );
	}

	public function test_restore_rejects_missing_or_unknown_backup(): void {
		$this->assertSame( 400, ELPHMCP_Brand_Kits_Ajax::handle_restore( $this->restore_request() )['status'] );
		$this->assertSame( 404, ELPHMCP_Brand_Kits_Ajax::handle_restore( $this->restore_request( array( 'backup_id' => '99' ) ) )['status'] );
	}

	public function test_backup_snapshot_round_trip(): void {
		$snapshot = array(
			'system_colors'     => array( array( '_id' => 'primary', 'title' => 'Primary', 'color' => '#112233' ) ),
			'custom_colors'     => array(),
			'system_typography' => array(),
			'custom_typography' => array(),
			'theme_style'       => array( 'body_color' => null ),
		);
		$this->seed_backup( 42, $snapshot );

		$this->assertSame( $snapshot, ELPHMCP_Kit_Backup_Store::get_snapshot( 42 ) );

		$list = ELPHMCP_Kit_Backup_Store::list_backups();
		$this->assertSame( 42, $list[0]['id'] );

		// A real backup passes every check up to the Elementor write.
		$res = ELPHMCP_Brand_Kits_Ajax::handle_restore( $this->restore_request( array( 'backup_id' => '42' ) ) );
		$this->assertSame( 400, $res['status'] );
		$this->assertStringContainsString( 'Elementor', $res['data']['message'] );
	}

	public function test_restore_rejects_corrupted_backup(): void {
		$this->seed_backup( 7, array() );
		update_post_meta( 7, ELPHMCP_Kit_Backup_Store::META_SNAPSHOT, '{not json' );
		$res = ELPHMCP_Brand_Kits_Ajax::handle_restore( $this->restore_request( array( 'backup_id' => '7' ) ) );
		$this->assertFalse( $res['success'] );
		$this->assertSame( 422, $res['status'] );
	}
}
