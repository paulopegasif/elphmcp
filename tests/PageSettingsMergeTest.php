<?php
/**
 * Tests for ELPHMCP_Data::save_page_settings().
 *
 * Elementor's document save() replaces the whole page-settings set. The tool
 * is documented as a partial update, so the stored settings must be merged in
 * before saving: sending only `z_index` to a popup once wiped its width,
 * position, background and animations on a production site.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

require_once ELPHMCP_DIR . 'includes/class-change-log.php';

class PageSettingsMergeTest extends TestCase {

	/**
	 * What the fake document's save() received.
	 *
	 * @var array
	 */
	private $saved = array();

	protected function setUp(): void {
		elphmcp_test_reset();
		ELPHMCP_Change_Log::$suppress = false;
		update_option( ELPHMCP_Change_Log::OPTION, array() );
		$this->saved = array();
	}

	/**
	 * An ELPHMCP_Data whose document records what save() receives.
	 *
	 * @param bool $save_result What the fake document's save() returns.
	 * @return ELPHMCP_Data
	 */
	private function data( bool $save_result = true ): ELPHMCP_Data {
		$test = $this;
		$doc  = new class( $test, $save_result ) {
			private $test;
			private $result;
			public function __construct( $test, $result ) {
				$this->test   = $test;
				$this->result = $result;
			}
			public function save( $data ) {
				$this->test->record_save( $data );
				return $this->result;
			}
		};

		return new class( $doc ) extends ELPHMCP_Data {
			private $doc;
			public function __construct( $doc ) {
				$this->doc = $doc;
			}
			public function get_document( int $post_id ) {
				return $this->doc;
			}
		};
	}

	/**
	 * Called by the fake document.
	 *
	 * @param array $data The save() payload.
	 */
	public function record_save( array $data ): void {
		$this->saved = $data;
	}

	private function popup_settings(): array {
		return array(
			'width'               => array( 'unit' => 'px', 'size' => 290, 'sizes' => array() ),
			'horizontal_position' => 'left',
			'entrance_animation'  => 'slideInLeft',
			'__globals__'         => array(
				'background_color'   => 'globals/colors?id=primary',
				'close_button_color' => 'globals/colors?id=a5fe02a',
			),
		);
	}

	public function test_partial_update_keeps_existing_settings(): void {
		update_post_meta( 1807, '_elementor_page_settings', $this->popup_settings() );

		$this->assertTrue( $this->data()->save_page_settings( 1807, array( 'z_index' => 100001 ) ) );

		$expected            = $this->popup_settings();
		$expected['z_index'] = 100001;
		$this->assertSame( $expected, $this->saved['settings'] );
	}

	public function test_nested_globals_are_merged_key_by_key(): void {
		update_post_meta( 1807, '_elementor_page_settings', $this->popup_settings() );

		$this->data()->save_page_settings( 1807, array( '__globals__' => array( 'background_color' => 'globals/colors?id=secondary' ) ) );

		$this->assertSame(
			array(
				'background_color'   => 'globals/colors?id=secondary',
				'close_button_color' => 'globals/colors?id=a5fe02a',
			),
			$this->saved['settings']['__globals__']
		);
	}

	public function test_null_removes_a_key(): void {
		update_post_meta( 1807, '_elementor_page_settings', $this->popup_settings() );

		$this->data()->save_page_settings( 1807, array( 'entrance_animation' => null ) );

		$this->assertArrayNotHasKey( 'entrance_animation', $this->saved['settings'] );
		$this->assertSame( 'left', $this->saved['settings']['horizontal_position'] );
	}

	public function test_fallback_meta_write_is_merged_too(): void {
		update_post_meta( 1807, '_elementor_page_settings', $this->popup_settings() );
		update_post_meta( 1807, '_elementor_css', array( 'status' => 'file' ) );

		$this->data( false )->save_page_settings( 1807, array( 'z_index' => 5 ) );

		$stored = get_post_meta( 1807, '_elementor_page_settings', true );
		$this->assertSame( 290, $stored['width']['size'] );
		$this->assertSame( 5, $stored['z_index'] );
		$this->assertSame( '', get_post_meta( 1807, '_elementor_css', true ) );
	}

	public function test_change_is_recorded_and_rolls_back(): void {
		update_post_meta( 1807, '_elementor_page_settings', $this->popup_settings() );

		$this->data( false )->save_page_settings( 1807, array( 'z_index' => 100001 ) );

		$entries = ELPHMCP_Change_Log::all();
		$this->assertCount( 1, $entries );
		$this->assertSame( 'page-settings', $entries[0]['action'] );

		$result = ELPHMCP_Change_Log::rollback( $entries[0]['id'] );
		$this->assertIsArray( $result );
		$this->assertSame( $this->popup_settings(), get_post_meta( 1807, '_elementor_page_settings', true ) );
	}
}
