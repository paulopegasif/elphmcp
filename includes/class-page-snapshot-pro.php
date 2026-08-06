<?php
/**
 * Hooks the free `elphmcp_page_snapshot_sections` seam (see
 * `includes/class-page-snapshot.php::heavy_sections()`) to supply the
 * `a11y` and `seo` heavy sections of `get-page-snapshot`, backed by the
 * same audit logic the standalone `audit-page-a11y` / `audit-page-seo`
 * tools use.
 *
 * @package ELPHMCP
 * @since   3.9.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @since 3.9.0
 */
class ELPHMCP_Page_Snapshot_Pro {

	/**
	 * Wired from ELPHMCP_Pro_Loader::wire_runtime_hooks().
	 */
	public static function init(): void {
		add_filter( 'elphmcp_page_snapshot_sections', array( __CLASS__, 'sections' ), 10, 4 );
	}

	/**
	 * @param array $sections Sections already resolved (empty going in — free
	 *                        core never populates a11y/seo itself).
	 * @param int   $post_id  Post ID.
	 * @param array $include  Requested heavy sections.
	 * @param array $args     Snapshot build args (may carry `keyword`).
	 * @return array
	 */
	public static function sections( array $sections, int $post_id, array $include, array $args ): array {
		if ( ! current_user_can( 'edit_posts' ) ) {
			foreach ( array( 'a11y', 'seo' ) as $key ) {
				if ( in_array( $key, $include, true ) ) {
					$sections[ $key ] = array(
						'available' => false,
						'reason'    => 'permission',
					);
				}
			}
			return $sections;
		}

		if ( in_array( 'a11y', $include, true )
			&& class_exists( 'ELPHMCP_A11y_Abilities' )
			&& class_exists( 'ELPHMCP_Data' ) ) {
			$a11y              = new ELPHMCP_A11y_Abilities( new ELPHMCP_Data() );
			$sections['a11y']  = array( 'available' => true ) + $a11y->run_audit_a11y( $post_id );
		}

		if ( in_array( 'seo', $include, true )
			&& class_exists( 'ELPHMCP_Seo_Abilities' )
			&& class_exists( 'ELPHMCP_Data' ) ) {
			$seo              = new ELPHMCP_Seo_Abilities( new ELPHMCP_Data() );
			$keyword          = isset( $args['keyword'] ) ? (string) $args['keyword'] : '';
			$sections['seo']  = array( 'available' => true ) + $seo->run_audit_seo( $post_id, $keyword );
		}

		return $sections;
	}
}
