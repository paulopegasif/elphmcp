<?php
/**
 * Tests for automatic visual verification around recorded page writes.
 *
 * These cover the wiring and the gates, not the rendering: a real before/after
 * needs Chromium, which no unit suite should depend on. What is pinned here is
 * everything that decides WHETHER a render happens, because those are the parts
 * that can silently make every page write in WordPress several seconds slower.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

require_once ELPHMCP_DIR . 'includes/class-change-log.php';
require_once ELPHMCP_DIR . 'includes/visual/class-visual-runner.php';
require_once ELPHMCP_DIR . 'includes/visual/class-visual-ledger.php';

class VisualLedgerTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
		$this->set_static( 'baselined', array() );
		$this->set_static( 'pending', array() );
		$this->set_static( 'hooked', false );
	}

	/**
	 * Writes one of the class's private per-request statics.
	 *
	 * @param string $name  Property name.
	 * @param mixed  $value New value.
	 */
	private function set_static( string $name, $value ): void {
		$prop = new ReflectionProperty( 'ELPHMCP_Visual_Ledger', $name );
		$prop->setAccessible( true );
		$prop->setValue( null, $value );
	}

	/**
	 * Reads one of the class's private per-request statics.
	 *
	 * @param string $name Property name.
	 * @return mixed
	 */
	private function get_static( string $name ) {
		$prop = new ReflectionProperty( 'ELPHMCP_Visual_Ledger', $name );
		$prop->setAccessible( true );
		return $prop->getValue();
	}

	/**
	 * A ledger entry shaped like the one an Elementor page write records.
	 *
	 * @param int $post_id Post the edit targeted.
	 * @return array
	 */
	private function entry( int $post_id = 42 ): array {
		return array(
			'domain'   => 'elementor',
			'action'   => 'page-edit',
			'rollback' => array( 'type' => 'elementor-data', 'post_id' => $post_id, 'before' => array() ),
		);
	}

	// -----------------------------------------------------------------------
	// The gate
	// -----------------------------------------------------------------------

	public function test_it_is_off_unless_the_admin_turns_it_on(): void {
		$this->assertFalse( ELPHMCP_Visual_Ledger::enabled(), 'Rendering on every write must never be the default.' );

		update_option( ELPHMCP_Visual_Ledger::OPTION_ENABLED, '1' );
		$this->assertTrue( ELPHMCP_Visual_Ledger::enabled() );
	}

	public function test_any_non_one_option_value_leaves_it_off(): void {
		foreach ( array( '0', '', 'yes', 'true', 'on', false, null, 2 ) as $value ) {
			update_option( ELPHMCP_Visual_Ledger::OPTION_ENABLED, $value );
			$this->assertFalse(
				ELPHMCP_Visual_Ledger::enabled(),
				'Only the literal "1" may enable automatic rendering.'
			);
		}
	}

	public function test_the_filter_can_veto_an_enabled_setting(): void {
		update_option( ELPHMCP_Visual_Ledger::OPTION_ENABLED, '1' );
		add_filter( 'elphmcp_visual_auto_verify', '__return_false' );

		$this->assertFalse(
			ELPHMCP_Visual_Ledger::enabled(),
			'A bulk import must be able to opt out without rewriting the setting.'
		);
	}

	public function test_the_filter_cannot_enable_what_the_admin_disabled(): void {
		update_option( ELPHMCP_Visual_Ledger::OPTION_ENABLED, '0' );
		add_filter( 'elphmcp_visual_auto_verify', '__return_true' );

		$this->assertFalse( ELPHMCP_Visual_Ledger::enabled() );
	}

	// -----------------------------------------------------------------------
	// Wiring
	// -----------------------------------------------------------------------

	public function test_init_listens_on_both_ends_of_a_page_write(): void {
		ELPHMCP_Visual_Ledger::init();

		$this->assertSame( 10, has_action( 'elphmcp_before_page_write', array( 'ELPHMCP_Visual_Ledger', 'before_page_write' ) ) );
		$this->assertSame( 10, has_action( 'elphmcp_change_recorded', array( 'ELPHMCP_Visual_Ledger', 'on_change_recorded' ) ) );
	}

	// -----------------------------------------------------------------------
	// Queueing the "after" render
	// -----------------------------------------------------------------------

	public function test_nothing_is_queued_while_the_feature_is_off(): void {
		$this->set_static( 'baselined', array( 42 => true ) );

		ELPHMCP_Visual_Ledger::on_change_recorded( 'abc123', $this->entry() );

		$this->assertSame( array(), $this->get_static( 'pending' ) );
	}

	public function test_an_edit_with_a_baseline_queues_a_diff_and_hooks_shutdown(): void {
		update_option( ELPHMCP_Visual_Ledger::OPTION_ENABLED, '1' );
		$this->set_static( 'baselined', array( 42 => true ) );

		ELPHMCP_Visual_Ledger::on_change_recorded( 'abc123', $this->entry() );

		$this->assertSame( array( 42 => 'abc123' ), $this->get_static( 'pending' ) );
		$this->assertSame( 5, has_action( 'shutdown', array( 'ELPHMCP_Visual_Ledger', 'verify_pending' ) ) );
	}

	public function test_an_edit_without_a_baseline_is_not_queued(): void {
		// A percentage measured against a baseline that was never captured is a
		// number with no meaning — worse than reporting nothing.
		update_option( ELPHMCP_Visual_Ledger::OPTION_ENABLED, '1' );
		$this->set_static( 'baselined', array( 42 => false ) );

		ELPHMCP_Visual_Ledger::on_change_recorded( 'abc123', $this->entry() );

		$this->assertSame( array(), $this->get_static( 'pending' ) );
		$this->assertFalse( has_action( 'shutdown', array( 'ELPHMCP_Visual_Ledger', 'verify_pending' ) ) );
	}

	public function test_only_the_latest_edit_to_a_page_carries_the_verdict(): void {
		// Building a page is dozens of writes; one diff describes the whole
		// operation, and it belongs on the last entry, not the first.
		update_option( ELPHMCP_Visual_Ledger::OPTION_ENABLED, '1' );
		$this->set_static( 'baselined', array( 42 => true ) );

		ELPHMCP_Visual_Ledger::on_change_recorded( 'first', $this->entry() );
		ELPHMCP_Visual_Ledger::on_change_recorded( 'second', $this->entry() );
		ELPHMCP_Visual_Ledger::on_change_recorded( 'third', $this->entry() );

		$this->assertSame( array( 42 => 'third' ), $this->get_static( 'pending' ) );
	}

	public function test_edits_to_different_pages_are_tracked_separately(): void {
		update_option( ELPHMCP_Visual_Ledger::OPTION_ENABLED, '1' );
		$this->set_static( 'baselined', array( 42 => true, 43 => true ) );

		ELPHMCP_Visual_Ledger::on_change_recorded( 'a', $this->entry( 42 ) );
		ELPHMCP_Visual_Ledger::on_change_recorded( 'b', $this->entry( 43 ) );

		$this->assertSame( array( 42 => 'a', 43 => 'b' ), $this->get_static( 'pending' ) );
	}

	public function test_non_elementor_changes_are_ignored(): void {
		update_option( ELPHMCP_Visual_Ledger::OPTION_ENABLED, '1' );
		$this->set_static( 'baselined', array( 42 => true ) );

		foreach ( array( 'filesystem', 'database', '' ) as $domain ) {
			$entry           = $this->entry();
			$entry['domain'] = $domain;
			ELPHMCP_Visual_Ledger::on_change_recorded( 'abc', $entry );
		}

		$this->assertSame( array(), $this->get_static( 'pending' ) );
	}

	public function test_an_entry_with_no_post_id_is_ignored(): void {
		update_option( ELPHMCP_Visual_Ledger::OPTION_ENABLED, '1' );
		$this->set_static( 'baselined', array( 42 => true ) );

		ELPHMCP_Visual_Ledger::on_change_recorded(
			'abc',
			array( 'domain' => 'elementor', 'action' => 'page-edit' )
		);

		$this->assertSame( array(), $this->get_static( 'pending' ) );
	}

	public function test_an_empty_change_id_is_ignored(): void {
		// record() returns '' while suppressed (during a rollback). Queueing
		// that would mean diffing an undo against the state it undid.
		update_option( ELPHMCP_Visual_Ledger::OPTION_ENABLED, '1' );
		$this->set_static( 'baselined', array( 42 => true ) );

		ELPHMCP_Visual_Ledger::on_change_recorded( '', $this->entry() );

		$this->assertSame( array(), $this->get_static( 'pending' ) );
	}

	// -----------------------------------------------------------------------
	// Per-request state
	// -----------------------------------------------------------------------

	public function test_verify_pending_clears_the_request_state(): void {
		// Nothing pending, so no renderer is touched; what matters is that the
		// statics do not leak into the next request of a long-lived process.
		$this->set_static( 'baselined', array( 42 => true, 43 => true ) );
		$this->set_static( 'pending', array() );

		ELPHMCP_Visual_Ledger::verify_pending();

		$this->assertSame( array(), $this->get_static( 'baselined' ) );
		$this->assertSame( array(), $this->get_static( 'pending' ) );
	}

	// -----------------------------------------------------------------------
	// Capturing the "before" render
	// -----------------------------------------------------------------------

	public function test_before_page_write_does_nothing_while_the_feature_is_off(): void {
		ELPHMCP_Visual_Ledger::before_page_write( 42 );

		$this->assertSame( array(), $this->get_static( 'baselined' ) );
	}

	public function test_an_invalid_post_id_is_refused(): void {
		update_option( ELPHMCP_Visual_Ledger::OPTION_ENABLED, '1' );

		ELPHMCP_Visual_Ledger::before_page_write( 0 );
		ELPHMCP_Visual_Ledger::before_page_write( -1 );

		$this->assertSame( array(), $this->get_static( 'baselined' ) );
	}

	public function test_a_failed_baseline_is_claimed_so_it_is_not_retried_all_request(): void {
		if ( ELPHMCP_Visual_Runner::is_available() ) {
			$this->markTestSkipped( 'The render sidecar is installed here, so this path would launch a real browser.' );
		}
		update_option( ELPHMCP_Visual_Ledger::OPTION_ENABLED, '1' );

		ELPHMCP_Visual_Ledger::before_page_write( 42 );

		// Recorded as attempted-and-failed: false, not absent. Absent would make
		// the next of fifty widget writes try to start a browser all over again.
		$this->assertSame( array( 42 => false ), $this->get_static( 'baselined' ) );
	}
}
