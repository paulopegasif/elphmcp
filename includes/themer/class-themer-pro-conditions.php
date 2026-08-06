<?php
/**
 * Pro-tier display conditions schema enhancements.
 *
 * Adds Exclude relation, object searches to singular and taxonomy nodes,
 * and new Author/Date nodes.
 *
 * @package ELPHMCP
 * @since   3.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @since 3.7.0
 */
class ELPHMCP_Themer_Pro_Conditions {

	/**
	 * Bootstraps condition schema filter.
	 */
	public static function init(): void {
		add_filter( 'elphmcp_themer_condition_schema', array( self::class, 'filter_schema' ), 10, 2 );
	}

	/**
	 * Filters the Base builder schema to add Pro capabilities.
	 *
	 * @param array  $schema Base schema.
	 * @param string $type   Template type.
	 * @return array Filtered schema.
	 */
	public static function filter_schema( array $schema, string $type ): array {
		// 1. Add Exclude relation.
		$schema['relations'][] = array( 'value' => 'exclude', 'label' => __( 'Exclude', 'elphmcp' ) );

		// 2. Augment groups with object descriptors and granular nodes.
		if ( isset( $schema['groups'] ) && is_array( $schema['groups'] ) ) {
			foreach ( $schema['groups'] as &$group ) {
				$val = $group['value'] ?? '';

				if ( 'archive' === $val ) {
					// Attach object descriptor to taxonomy archives.
					if ( isset( $group['subs'] ) && is_array( $group['subs'] ) ) {
						foreach ( $group['subs'] as &$sub ) {
							$sub_val = $sub['value'] ?? '';
							if ( 0 === strpos( $sub_val, 'tax-archive:' ) ) {
								$sub['object'] = 'term';
							}
						}
					}
					// Add Date and Author archive nodes.
					$group['subs'][] = array(
						'value'    => 'date',
						'label'    => __( 'Date archive', 'elphmcp' ),
						'selector' => 'date',
					);
					$group['subs'][] = array(
						'value'    => 'author-archive',
						'label'    => __( 'Author archive', 'elphmcp' ),
						'selector' => 'author-archive',
						'object'   => 'author',
					);
				} elseif ( 'singular' === $val ) {
					// Attach object descriptor to post types.
					if ( isset( $group['subs'] ) && is_array( $group['subs'] ) ) {
						foreach ( $group['subs'] as &$sub ) {
							$sub_val = $sub['value'] ?? '';
							if ( 0 === strpos( $sub_val, 'post-type:' ) ) {
								$sub['object'] = 'post';
							}
						}
					}
					// Add Author node.
					$group['subs'][] = array(
						'value'    => 'author',
						'label'    => __( 'Author singular', 'elphmcp' ),
						'selector' => 'author',
					);
				}
			}
		}

		return $schema;
	}
}
