<?php
/**
 * Element Navigator labels (the name shown in Elementor's Navigator).
 *
 * Elementor stores the label in two places depending on the element kind:
 * - classic elements (container, section, column, widgets): `settings._title`;
 * - v4 atomic elements (e-flexbox, e-div-block, e-* widgets): the root key
 *   `editor_settings.title`, a sibling of `settings`.
 *
 * Writing the wrong one is silent: the label simply never shows. This class
 * picks the right location so every label tool behaves the same.
 *
 * @package ELPHMCP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and builds Navigator labels for classic and atomic elements.
 */
class ELPHMCP_Element_Label {

	/**
	 * Whether an element is a v4 atomic element.
	 *
	 * Atomic containers have an `e-` elType. Atomic widgets have an `e-`
	 * widgetType; that prefix alone is not trusted for unknown types, which
	 * must also carry atomic markers (a root `styles` / `editor_settings` key
	 * or `$$type`-wrapped settings).
	 *
	 * @param array $el Element array.
	 * @return bool
	 */
	public static function is_atomic( array $el ): bool {
		$el_type = isset( $el['elType'] ) ? (string) $el['elType'] : '';
		if ( 0 === strpos( $el_type, 'e-' ) ) {
			return true;
		}

		$widget_type = isset( $el['widgetType'] ) ? (string) $el['widgetType'] : '';
		if ( 0 !== strpos( $widget_type, 'e-' ) ) {
			return false;
		}

		if ( class_exists( 'ELPHMCP_Atomic_Widget_Map' ) && ELPHMCP_Atomic_Widget_Map::is_atomic( $widget_type ) ) {
			return true;
		}

		if ( isset( $el['styles'] ) || isset( $el['editor_settings'] ) ) {
			return true;
		}

		$settings = ( isset( $el['settings'] ) && is_array( $el['settings'] ) ) ? $el['settings'] : array();
		foreach ( $settings as $value ) {
			if ( is_array( $value ) && isset( $value['$$type'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The element's current Navigator label, or '' when it has none.
	 *
	 * @param array $el Element array.
	 * @return string
	 */
	public static function read( array $el ): string {
		if ( isset( $el['editor_settings']['title'] ) && is_string( $el['editor_settings']['title'] ) && '' !== $el['editor_settings']['title'] ) {
			return $el['editor_settings']['title'];
		}
		if ( isset( $el['settings']['_title'] ) && is_string( $el['settings']['_title'] ) ) {
			return $el['settings']['_title'];
		}
		return '';
	}

	/**
	 * Where the label is stored for this element: 'editor_settings.title' or 'settings._title'.
	 *
	 * @param array $el Element array.
	 * @return string
	 */
	public static function storage_key( array $el ): string {
		return self::is_atomic( $el ) ? 'editor_settings.title' : 'settings._title';
	}

	/**
	 * The settings payload that sets the label, in the shape
	 * ELPHMCP_Data::update_element_settings() expects (it hoists
	 * `editor_settings` to the element root).
	 *
	 * @param array  $el    Element array.
	 * @param string $title New label; '' resets to Elementor's default name.
	 * @return array
	 */
	public static function payload( array $el, string $title ): array {
		if ( self::is_atomic( $el ) ) {
			return array( 'editor_settings' => array( 'title' => $title ) );
		}
		return array( '_title' => $title );
	}
}
