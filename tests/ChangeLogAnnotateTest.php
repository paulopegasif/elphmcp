<?php
/**
 * Tests for the change-ledger seams the visual loop hangs off.
 *
 * annotate() is the only way anything writes back into a stored entry, so its
 * refusal to touch `rollback` is a safety property, not a style preference: an
 * annotation that could clobber a before-image would turn "we recorded how to
 * undo this" into a lie.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

require_once ELPHMCP_DIR . 'includes/class-change-log.php';

class ChangeLogAnnotateTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
		ELPHMCP_Change_Log::$suppress = false;
		update_option( ELPHMCP_Change_Log::OPTION, array() );
	}

	protected function tearDown(): void {
		ELPHMCP_Change_Log::$suppress = false;
	}

	/**
	 * Records one entry and returns its id.
	 *
	 * @param array $overrides Entry overrides.
	 * @return string
	 */
	private function record( array $overrides = array() ): string {
		return ELPHMCP_Change_Log::record(
			array_merge(
				array(
					'domain'   => 'elementor',
					'action'   => 'page-edit',
					'summary'  => 'Edited Elementor page #7',
					'rollback' => array( 'type' => 'elementor-data', 'post_id' => 7, 'before' => array( 'x' ) ),
				),
				$overrides
			)
		);
	}

	public function test_record_fires_the_change_recorded_action(): void {
		$seen = array();
		add_action(
			'elphmcp_change_recorded',
			static function ( $id, $entry ) use ( &$seen ) {
				$seen[] = array( $id, $entry );
			},
			10,
			2
		);

		$id = $this->record();

		$this->assertCount( 1, $seen );
		$this->assertSame( $id, $seen[0][0] );
		$this->assertSame( 'elementor', $seen[0][1]['domain'] );
		$this->assertSame( 7, $seen[0][1]['rollback']['post_id'] );
	}

	public function test_a_suppressed_record_fires_nothing(): void {
		$fired = 0;
		add_action(
			'elphmcp_change_recorded',
			static function () use ( &$fired ) {
				++$fired;
			},
			10,
			2
		);

		ELPHMCP_Change_Log::$suppress = true;
		$id                           = $this->record();

		$this->assertSame( '', $id );
		$this->assertSame( 0, $fired, 'A rollback must not look like a new change to listeners.' );
	}

	public function test_annotate_attaches_data_to_the_right_entry(): void {
		$first  = $this->record( array( 'summary' => 'first' ) );
		$second = $this->record( array( 'summary' => 'second' ) );

		$this->assertTrue( ELPHMCP_Change_Log::annotate( $second, 'visual', array( 'status' => 'verified' ) ) );

		$this->assertArrayNotHasKey( 'visual', ELPHMCP_Change_Log::get( $first ) );
		$this->assertSame( 'verified', ELPHMCP_Change_Log::get( $second )['visual']['status'] );
	}

	public function test_annotate_cannot_overwrite_the_rollback_payload(): void {
		$id = $this->record();

		$this->assertFalse( ELPHMCP_Change_Log::annotate( $id, 'rollback', array( 'type' => 'nonsense' ) ) );
		$this->assertSame( 'elementor-data', ELPHMCP_Change_Log::get( $id )['rollback']['type'] );
	}

	public function test_annotate_refuses_every_reserved_field(): void {
		$id = $this->record();

		foreach ( array( 'id', 'ts', 'domain', 'action', 'target', 'summary', 'rolled_back', 'user_id', 'user_login' ) as $key ) {
			$this->assertFalse(
				ELPHMCP_Change_Log::annotate( $id, $key, 'tampered' ),
				"annotate() must refuse the reserved key {$key}"
			);
		}
		$this->assertSame( 'page-edit', ELPHMCP_Change_Log::get( $id )['action'] );
	}

	public function test_annotate_reports_failure_for_an_unknown_entry(): void {
		$this->record();

		$this->assertFalse( ELPHMCP_Change_Log::annotate( 'does-not-exist', 'visual', array( 'x' => 1 ) ) );
		$this->assertFalse( ELPHMCP_Change_Log::annotate( '', 'visual', array( 'x' => 1 ) ) );
	}

	public function test_annotate_replaces_a_previous_annotation_rather_than_stacking(): void {
		$id = $this->record();

		ELPHMCP_Change_Log::annotate( $id, 'visual', array( 'status' => 'unavailable' ) );
		ELPHMCP_Change_Log::annotate( $id, 'visual', array( 'status' => 'verified' ) );

		$this->assertSame( 'verified', ELPHMCP_Change_Log::get( $id )['visual']['status'] );
	}
}
