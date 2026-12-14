<?php
/**
 * Tests for Navigator labels: ELPHMCP_Element_Label and set-element-label.
 *
 * Classic elements keep the Navigator name in settings._title; v4 atomic
 * elements keep it in the root editor_settings.title. The tool used to write
 * only editor_settings.title, so renaming a classic container or widget was
 * silently lost.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

require_once ELPHMCP_DIR . 'includes/class-element-factory.php';
require_once ELPHMCP_DIR . 'includes/class-atomic-props.php';
require_once ELPHMCP_DIR . 'includes/class-atomic-widget-map.php';
require_once ELPHMCP_DIR . 'includes/abilities/class-layout-abilities.php';

class ElementLabelTest extends TestCase {

	/**
	 * Page tree the fake data layer serves.
	 *
	 * @var array
	 */
	public $tree = array();

	/**
	 * What save_page_data() received, or null when it was not called.
	 *
	 * @var array|null
	 */
	public $saved = null;

	protected function setUp(): void {
		elphmcp_test_reset();
		$this->saved = null;
		$this->tree  = array(
			array(
				'id'       => 'c1',
				'elType'   => 'container',
				'settings' => array( 'content_width' => 'full' ),
				'elements' => array(
					array(
						'id'         => 'w1',
						'elType'     => 'widget',
						'widgetType' => 'heading',
						'settings'   => array( 'title' => 'Hello' ),
						'elements'   => array(),
					),
				),
			),
			array(
				'id'       => 'a1',
				'elType'   => 'e-flexbox',
				'settings' => array(),
				'elements' => array(
					array(
						'id'         => 'a2',
						'elType'     => 'widget',
						'widgetType' => 'e-heading',
						'settings'   => array( 'title' => array( '$$type' => 'string', 'value' => 'Hi' ) ),
						'elements'   => array(),
					),
				),
			),
		);
	}

	private function ability(): ELPHMCP_Layout_Abilities {
		$test = $this;
		$data = new class( $test ) extends ELPHMCP_Data {
			private $test;
			public function __construct( $test ) {
				$this->test = $test;
			}
			public function get_page_data( int $post_id ) {
				return $this->test->tree;
			}
			public function save_page_data( int $post_id, array $data ) {
				$this->test->saved = $data;
				return true;
			}
		};

		return new ELPHMCP_Layout_Abilities( $data, new ELPHMCP_Element_Factory() );
	}

	private function find( array $tree, string $id ): ?array {
		foreach ( $tree as $el ) {
			if ( $el['id'] === $id ) {
				return $el;
			}
			$hit = $this->find( $el['elements'] ?? array(), $id );
			if ( $hit ) {
				return $hit;
			}
		}
		return null;
	}

	public function test_detects_atomic_and_classic_elements(): void {
		$this->assertFalse( ELPHMCP_Element_Label::is_atomic( $this->tree[0] ) );
		$this->assertFalse( ELPHMCP_Element_Label::is_atomic( $this->tree[0]['elements'][0] ) );
		$this->assertTrue( ELPHMCP_Element_Label::is_atomic( $this->tree[1] ) );
		$this->assertTrue( ELPHMCP_Element_Label::is_atomic( $this->tree[1]['elements'][0] ) );
		$this->assertTrue( ELPHMCP_Element_Label::is_atomic( array( 'elType' => 'e-div-block' ) ) );
	}

	public function test_unknown_e_prefixed_widget_needs_atomic_markers(): void {
		$plain = array( 'elType' => 'widget', 'widgetType' => 'e-something', 'settings' => array( 'text' => 'x' ) );
		$typed = array( 'elType' => 'widget', 'widgetType' => 'e-something', 'settings' => array( 'text' => array( '$$type' => 'string', 'value' => 'x' ) ) );

		$this->assertFalse( ELPHMCP_Element_Label::is_atomic( $plain ) );
		$this->assertTrue( ELPHMCP_Element_Label::is_atomic( $typed ) );
	}

	public function test_read_prefers_editor_settings_then_title(): void {
		$this->assertSame( '', ELPHMCP_Element_Label::read( $this->tree[0] ) );
		$this->assertSame( 'Banner', ELPHMCP_Element_Label::read( array( 'settings' => array( '_title' => 'Banner' ) ) ) );
		$this->assertSame( 'Hero', ELPHMCP_Element_Label::read( array( 'editor_settings' => array( 'title' => 'Hero' ) ) ) );
	}

	public function test_renames_a_classic_container_in_settings_title(): void {
		$result = $this->ability()->execute_set_element_label(
			array( 'post_id' => 5, 'element_id' => 'c1', 'title' => 'Hero' )
		);

		$this->assertTrue( $result['success'] );
		$this->assertSame( 'settings._title', $result['stored_in'] );
		$el = $this->find( $this->saved, 'c1' );
		$this->assertSame( 'Hero', $el['settings']['_title'] );
		$this->assertSame( 'full', $el['settings']['content_width'] );
		$this->assertArrayNotHasKey( 'editor_settings', $el );
	}

	public function test_renames_an_atomic_element_in_editor_settings(): void {
		$result = $this->ability()->execute_set_element_label(
			array( 'post_id' => 5, 'element_id' => 'a2', 'title' => 'Title' )
		);

		$this->assertSame( 'editor_settings.title', $result['stored_in'] );
		$el = $this->find( $this->saved, 'a2' );
		$this->assertSame( 'Title', $el['editor_settings']['title'] );
		$this->assertArrayNotHasKey( '_title', $el['settings'] );
	}

	public function test_batch_renames_in_one_save(): void {
		$result = $this->ability()->execute_set_element_label(
			array(
				'post_id' => 5,
				'labels'  => array(
					array( 'element_id' => 'c1', 'title' => 'Section' ),
					array( 'element_id' => 'w1', 'title' => 'Section title' ),
					array( 'element_id' => 'a1', 'title' => 'Atomic box' ),
				),
			)
		);

		$this->assertTrue( $result['success'] );
		$this->assertCount( 3, $result['updated'] );
		$this->assertSame( 'Section', $this->find( $this->saved, 'c1' )['settings']['_title'] );
		$this->assertSame( 'Section title', $this->find( $this->saved, 'w1' )['settings']['_title'] );
		$this->assertSame( 'Atomic box', $this->find( $this->saved, 'a1' )['editor_settings']['title'] );
	}

	public function test_batch_with_unknown_id_saves_nothing(): void {
		$result = $this->ability()->execute_set_element_label(
			array(
				'post_id' => 5,
				'labels'  => array(
					array( 'element_id' => 'c1', 'title' => 'Section' ),
					array( 'element_id' => 'nope', 'title' => 'X' ),
				),
			)
		);

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'element_not_found', $result->get_error_code() );
		$this->assertStringContainsString( 'nope', $result->get_error_message() );
		$this->assertNull( $this->saved );
	}

	public function test_empty_title_resets_the_label(): void {
		$this->tree[0]['settings']['_title'] = 'Old';

		$this->ability()->execute_set_element_label(
			array( 'post_id' => 5, 'element_id' => 'c1', 'title' => '' )
		);

		$this->assertSame( '', $this->find( $this->saved, 'c1' )['settings']['_title'] );
	}

	public function test_missing_title_is_an_error(): void {
		$result = $this->ability()->execute_set_element_label(
			array( 'post_id' => 5, 'element_id' => 'c1' )
		);

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertNull( $this->saved );
	}
}
