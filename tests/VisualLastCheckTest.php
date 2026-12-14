<?php
/**
 * Tests for the last-visual-check recorder behind the Dashboard card.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

require_once ELPHMCP_DIR . 'includes/abilities/class-visual-abilities.php';
require_once ELPHMCP_DIR . 'includes/visual/class-visual-last-check.php';

class VisualLastCheckTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
		$this->set_post( 7, '2026-01-01 10:00:00' );
	}

	private function set_post( int $id, string $modified ): void {
		$GLOBALS['elphmcp_test']['posts'][ $id ] = (object) array( 'ID' => $id, 'post_modified_gmt' => $modified );
	}

	/** A sidecar result covering the three default breakpoints. */
	private function render_result( array $issues = array() ): array {
		$shots = array();
		foreach ( array( 'mobile' => 390, 'tablet' => 834, 'desktop' => 1440 ) as $name => $width ) {
			$shots[] = array( 'breakpoint' => $name, 'width' => $width, 'path' => '/srv/secret/' . $name . '.png', 'bytes' => 10 );
		}
		return array( 'ok' => true, 'shots' => $shots, 'issues' => $issues );
	}

	public function test_nothing_recorded_reads_as_null(): void {
		$this->assertNull( ELPHMCP_Visual_Last_Check::get() );
	}

	public function test_a_corrupt_option_reads_as_null(): void {
		update_option( ELPHMCP_Visual_Last_Check::OPTION, 'garbage' );
		$this->assertNull( ELPHMCP_Visual_Last_Check::get() );
		update_option( ELPHMCP_Visual_Last_Check::OPTION, array( 'post_id' => 7, 'widths' => 'x' ) );
		$this->assertNull( ELPHMCP_Visual_Last_Check::get() );
	}

	public function test_it_stores_one_entry_per_width_widest_first(): void {
		$this->assertTrue( ELPHMCP_Visual_Last_Check::record( 7, 'check-responsive', $this->render_result() ) );
		$last = ELPHMCP_Visual_Last_Check::get();

		$this->assertSame( 7, $last['post_id'] );
		$this->assertSame( 'check-responsive', $last['tool'] );
		$this->assertSame( array( 1440, 834, 390 ), array_keys( $last['widths'] ) );
		$this->assertSame( 1, $last['total'] );
		foreach ( $last['widths'] as $entry ) {
			$this->assertTrue( ELPHMCP_Visual_Last_Check::passed( $entry ) );
			$this->assertNull( $entry['diff'] );
		}
	}

	public function test_no_paths_are_stored(): void {
		ELPHMCP_Visual_Last_Check::record( 7, 'check-responsive', $this->render_result() );
		$this->assertStringNotContainsString( 'secret', serialize( get_option( ELPHMCP_Visual_Last_Check::OPTION ) ) );
	}

	public function test_issues_land_on_their_width_and_only_high_ones_fail(): void {
		ELPHMCP_Visual_Last_Check::record(
			7,
			'check-responsive',
			$this->render_result(
				array(
					array( 'type' => 'horizontal_overflow', 'severity' => 'high', 'breakpoint' => 'mobile' ),
					array( 'type' => 'text_too_small', 'severity' => 'medium', 'breakpoint' => 'tablet' ),
				)
			)
		);
		$widths = ELPHMCP_Visual_Last_Check::get()['widths'];

		$this->assertTrue( $widths[390]['overflow'] );
		$this->assertFalse( ELPHMCP_Visual_Last_Check::passed( $widths[390] ) );
		$this->assertTrue( ELPHMCP_Visual_Last_Check::passed( $widths[834] ) );
	}

	public function test_a_width_that_never_loaded_is_kept_as_a_load_error(): void {
		ELPHMCP_Visual_Last_Check::record(
			7,
			'check-responsive',
			array( 'shots' => array(), 'issues' => array( array( 'type' => 'navigation_failed', 'severity' => 'high', 'breakpoint' => 'mobile' ) ) )
		);
		$this->assertTrue( ELPHMCP_Visual_Last_Check::get()['widths'][390]['load_error'] );
	}

	public function test_responsive_then_diff_on_the_same_page_merge(): void {
		ELPHMCP_Visual_Last_Check::record( 7, 'check-responsive', $this->render_result() );
		$desktop = array( 'shots' => array( array( 'breakpoint' => 'desktop', 'width' => 1440 ) ), 'issues' => array() );
		ELPHMCP_Visual_Last_Check::record( 7, 'visual-diff', $desktop, array( 'desktop' => 0.416 ) );

		$last = ELPHMCP_Visual_Last_Check::get();
		$this->assertSame( array( 1440, 834, 390 ), array_keys( $last['widths'] ) );
		$this->assertSame( 0.42, $last['widths'][1440]['diff'] );
		$this->assertNull( $last['widths'][390]['diff'] );
		$this->assertSame( 2, $last['total'] );

		// A later check that measures no diff keeps the one already known.
		ELPHMCP_Visual_Last_Check::record( 7, 'check-responsive', $this->render_result() );
		$this->assertSame( 0.42, ELPHMCP_Visual_Last_Check::get()['widths'][1440]['diff'] );

		// Saving a new baseline does not.
		ELPHMCP_Visual_Last_Check::record( 7, 'save-visual-baseline', $this->render_result() );
		$this->assertNull( ELPHMCP_Visual_Last_Check::get()['widths'][1440]['diff'] );
	}

	public function test_another_page_an_edit_or_an_old_check_start_over(): void {
		$desktop = array( 'shots' => array( array( 'breakpoint' => 'desktop', 'width' => 1440 ) ) );

		ELPHMCP_Visual_Last_Check::record( 7, 'check-responsive', $this->render_result() );
		ELPHMCP_Visual_Last_Check::record( 8, 'screenshot-page', $desktop );
		$this->assertCount( 1, ELPHMCP_Visual_Last_Check::get()['widths'] );

		ELPHMCP_Visual_Last_Check::record( 7, 'check-responsive', $this->render_result() );
		$this->set_post( 7, '2026-01-01 11:00:00' );
		ELPHMCP_Visual_Last_Check::record( 7, 'screenshot-page', $desktop );
		$this->assertCount( 1, ELPHMCP_Visual_Last_Check::get()['widths'] );

		ELPHMCP_Visual_Last_Check::record( 7, 'check-responsive', $this->render_result() );
		$stored         = get_option( ELPHMCP_Visual_Last_Check::OPTION );
		$stored['time'] = time() - ELPHMCP_Visual_Last_Check::MERGE_WINDOW - 10;
		update_option( ELPHMCP_Visual_Last_Check::OPTION, $stored );
		ELPHMCP_Visual_Last_Check::record( 7, 'screenshot-page', $desktop );
		$this->assertCount( 1, ELPHMCP_Visual_Last_Check::get()['widths'] );

		$this->assertSame( 6, ELPHMCP_Visual_Last_Check::get()['total'], 'The total survives a page change.' );
	}

	public function test_unusable_input_is_ignored_without_throwing(): void {
		$this->assertFalse( ELPHMCP_Visual_Last_Check::record( 7, 'screenshot-page', array() ) );
		$this->assertFalse( ELPHMCP_Visual_Last_Check::record( 0, 'screenshot-page', $this->render_result() ) );
		$this->assertFalse( ELPHMCP_Visual_Last_Check::record( 7, 'screenshot-page', array( 'shots' => array( new stdClass() ) ) ) );
		$this->assertNull( ELPHMCP_Visual_Last_Check::get() );
	}
}
