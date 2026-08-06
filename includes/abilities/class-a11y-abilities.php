<?php
/**
 * Accessibility toolkit — 2 MCP abilities over the Elementor content layer.
 * `audit-page-a11y` is read-only; `fix-color-contrast` proposes by default
 * and writes only with `apply:true`.
 *
 * Color-contrast resolution is deliberately best-effort: it only looks at
 * a widget's own text_color + background_color settings (not the full CSS
 * cascade — inherited/theme/global backgrounds aren't visible to this
 * layer), so pairs it can't resolve are reported `inconclusive` rather than
 * guessed at.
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
class ELPHMCP_A11y_Abilities {

	/** @var string[] */
	private $ability_names = array();

	/** @var ELPHMCP_Data */
	private $data;

	/** Link text that carries no meaning out of context. */
	const GENERIC_LINK_TEXT = array( 'click here', 'here', 'read more', 'more', 'link', 'this page', 'learn more' );

	public function __construct( ELPHMCP_Data $data ) {
		$this->data = $data;
	}

	public function get_ability_names(): array {
		return $this->ability_names;
	}

	public function register(): void {
		$this->register_audit_page_a11y();
		$this->register_fix_color_contrast();
	}

	public function can_read(): bool {
		return current_user_can( 'edit_posts' );
	}

	public function can_write( int $post_id ): bool {
		return current_user_can( 'edit_post', $post_id );
	}

	// ---------------------------------------------------------------
	// audit-page-a11y
	// ---------------------------------------------------------------

	private function register_audit_page_a11y(): void {
		$this->ability_names[] = 'elphmcp/audit-page-a11y';
		elphmcp_register_ability(
			'elphmcp/audit-page-a11y',
			array(
				'label'               => __( 'Audit Page Accessibility', 'elphmcp' ),
				'description'         => __( 'WCAG-oriented accessibility report for one Elementor page: color contrast (best-effort — a widget\'s own text/background settings only; pairs whose background can\'t be resolved are reported inconclusive), missing image alts, heading order, generic/empty link text, and Elementor form field label coverage. Read-only.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_audit_page_a11y' ),
				'permission_callback' => array( $this, 'can_read' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer' ),
					),
					'required'   => array( 'post_id' ),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'score'    => array( 'type' => 'integer' ),
						'grade'    => array( 'type' => 'string' ),
						'findings' => array( 'type' => 'array' ),
					),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_audit_page_a11y( $input ) {
		$post_id = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
		if ( $post_id <= 0 || ! get_post( $post_id ) ) {
			return new WP_Error( 'elphmcp_invalid_post', __( 'post_id does not resolve to a post.', 'elphmcp' ) );
		}
		return $this->run_audit_a11y( $post_id );
	}

	/**
	 * Core report builder — also called directly by ELPHMCP_Page_Snapshot_Pro.
	 *
	 * @param int $post_id Post ID.
	 * @return array{score:int,grade:string,findings:array}
	 */
	public function run_audit_a11y( int $post_id ): array {
		$content  = ELPHMCP_Content_Extractor::extract( $post_id );
		$findings = array();
		$critical = 0;
		$warning  = 0;

		// Missing alts.
		$missing = array_values( array_filter( $content['images'], static function ( $img ) {
			return empty( $img['alt'] );
		} ) );
		if ( $missing ) {
			$findings[] = self::finding( 'images_missing_alt', 'critical', sprintf( __( '%1$d of %2$d image(s) are missing alt text.', 'elphmcp' ), count( $missing ), count( $content['images'] ) ) );
			++$critical;
		} elseif ( $content['images'] ) {
			$findings[] = self::finding( 'images_alt', 'pass', __( 'All images have alt text.', 'elphmcp' ) );
		}

		// Heading order.
		$prev    = 1;
		$skipped = false;
		foreach ( $content['headings'] as $h ) {
			$level = (int) preg_replace( '/\D/', '', (string) ( $h['tag'] ?? 'h2' ) );
			if ( $level - $prev > 1 ) {
				$skipped = true;
			}
			$prev = $level;
		}
		if ( $skipped ) {
			$findings[] = self::finding( 'heading_order', 'warning', __( 'Heading levels skip a level — screen-reader users navigate by heading level.', 'elphmcp' ) );
			++$warning;
		} else {
			$findings[] = self::finding( 'heading_order', 'pass', __( 'Heading levels are sequential.', 'elphmcp' ) );
		}

		// Generic / empty link text.
		$bad_links = 0;
		foreach ( $content['links'] as $link ) {
			$text = strtolower( trim( (string) ( $link['text'] ?? '' ) ) );
			if ( '' === $text || in_array( $text, self::GENERIC_LINK_TEXT, true ) ) {
				++$bad_links;
			}
		}
		if ( $bad_links > 0 ) {
			$findings[] = self::finding( 'generic_link_text', 'warning', sprintf( __( '%d link(s) use empty or generic text (e.g. "click here") that means nothing out of context.', 'elphmcp' ), $bad_links ) );
			++$warning;
		}

		// Color contrast, best-effort.
		$contrast = $this->scan_contrast( $post_id );
		foreach ( $contrast['failing'] as $f ) {
			$findings[] = self::finding( 'low_contrast', 'critical', sprintf( __( 'Element %1$s: %2$s on %3$s is %4$s:1 (needs 4.5:1).', 'elphmcp' ), $f['element_id'], $f['fg'], $f['bg'], $f['ratio'] ) );
			++$critical;
		}
		if ( $contrast['inconclusive'] > 0 ) {
			$findings[] = self::finding( 'contrast_inconclusive', 'info', sprintf( __( '%d text/background pair(s) could not be resolved to compute contrast (inherited or theme background).', 'elphmcp' ), $contrast['inconclusive'] ) );
		}
		if ( ! $contrast['failing'] && $contrast['checked'] > 0 ) {
			$findings[] = self::finding( 'contrast', 'pass', __( 'No resolvable contrast failures found.', 'elphmcp' ) );
		}

		// Elementor form field labels.
		$unlabeled = $this->scan_form_labels( $post_id );
		if ( $unlabeled > 0 ) {
			$findings[] = self::finding( 'form_fields_unlabeled', 'warning', sprintf( __( '%d form field(s) have no visible label.', 'elphmcp' ), $unlabeled ) );
			++$warning;
		}

		$score = max( 0, min( 100, 100 - ( $critical * 20 ) - ( $warning * 8 ) ) );

		return array(
			'score'    => $score,
			'grade'    => self::grade_for( $score ),
			'findings' => $findings,
		);
	}

	/**
	 * Best-effort text/background contrast scan: only pairs found together
	 * on the same widget's own settings (no CSS cascade resolution).
	 *
	 * @param int $post_id Post ID.
	 * @return array{failing:array,inconclusive:int,checked:int}
	 */
	private function scan_contrast( int $post_id ): array {
		$elements = get_post_meta( $post_id, '_elementor_data', true ) ? $this->data->get_page_data( $post_id ) : array();
		$acc      = array(
			'failing'      => array(),
			'inconclusive' => 0,
			'checked'      => 0,
		);
		if ( is_array( $elements ) ) {
			$this->walk_contrast( $elements, $acc );
		}
		return $acc;
	}

	/**
	 * @param array $elements Elementor elements.
	 * @param array $acc      Accumulator (by reference).
	 */
	private function walk_contrast( array $elements, array &$acc ): void {
		foreach ( $elements as $el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			$s  = ( isset( $el['settings'] ) && is_array( $el['settings'] ) ) ? $el['settings'] : array();
			$id = isset( $el['id'] ) ? (string) $el['id'] : '';

			$fg = null;
			foreach ( array( 'title_color', 'text_color', 'color' ) as $k ) {
				if ( ! empty( $s[ $k ] ) && is_string( $s[ $k ] ) && '#' === $s[ $k ][0] ) {
					$fg = $s[ $k ];
					break;
				}
			}
			$bg = null;
			foreach ( array( 'background_color', 'background_background_color', '_background_color' ) as $k ) {
				if ( ! empty( $s[ $k ] ) && is_string( $s[ $k ] ) && '#' === $s[ $k ][0] ) {
					$bg = $s[ $k ];
					break;
				}
			}

			if ( null !== $fg && null !== $bg ) {
				++$acc['checked'];
				$ratio = ELPHMCP_Color_Contrast::contrast_ratio( $fg, $bg );
				if ( null !== $ratio && ! ELPHMCP_Color_Contrast::passes_aa( $ratio ) ) {
					$acc['failing'][] = array(
						'element_id' => $id,
						'fg'         => strtolower( $fg ),
						'bg'         => strtolower( $bg ),
						'ratio'      => round( $ratio, 2 ),
					);
				}
			} elseif ( null !== $fg ) {
				// Has a text color but no resolvable background on this widget.
				++$acc['inconclusive'];
			}

			if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
				$this->walk_contrast( $el['elements'], $acc );
			}
		}
	}

	/**
	 * Counts Elementor Pro form widget fields with no `field_label`.
	 *
	 * @param int $post_id Post ID.
	 * @return int
	 */
	private function scan_form_labels( int $post_id ): int {
		$elements = get_post_meta( $post_id, '_elementor_data', true ) ? $this->data->get_page_data( $post_id ) : array();
		$count    = 0;
		if ( is_array( $elements ) ) {
			$this->walk_form_labels( $elements, $count );
		}
		return $count;
	}

	/**
	 * @param array $elements Elementor elements.
	 * @param int   $count    Accumulator (by reference).
	 */
	private function walk_form_labels( array $elements, int &$count ): void {
		foreach ( $elements as $el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			if ( 'form' === ( $el['widgetType'] ?? '' ) ) {
				$fields = $el['settings']['form_fields'] ?? array();
				if ( is_array( $fields ) ) {
					foreach ( $fields as $field ) {
						if ( empty( $field['field_label'] ) ) {
							++$count;
						}
					}
				}
			}
			if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
				$this->walk_form_labels( $el['elements'], $count );
			}
		}
	}

	// ---------------------------------------------------------------
	// fix-color-contrast
	// ---------------------------------------------------------------

	private function register_fix_color_contrast(): void {
		$this->ability_names[] = 'elphmcp/fix-color-contrast';
		elphmcp_register_ability(
			'elphmcp/fix-color-contrast',
			array(
				'label'               => __( 'Fix Color Contrast', 'elphmcp' ),
				'description'         => __( 'Finds resolvable text/background contrast failures (see audit-page-a11y) and proposes an adjusted text color that clears WCAG AA for each. Dry-run by default — pass apply:true to write the resolved colors back to the page (undoable via the change ledger/History tab).', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_fix_color_contrast' ),
				'permission_callback' => array( $this, 'can_read' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer' ),
						'apply'   => array( 'type' => 'boolean', 'description' => __( 'When true, writes the fixes. Default false (dry-run).', 'elphmcp' ) ),
					),
					'required'   => array( 'post_id' ),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => false, 'destructive' => false, 'idempotent' => false ),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_fix_color_contrast( $input ) {
		$post_id = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
		if ( $post_id <= 0 || ! get_post( $post_id ) ) {
			return new WP_Error( 'elphmcp_invalid_post', __( 'post_id does not resolve to a post.', 'elphmcp' ) );
		}
		$apply = ! empty( $input['apply'] );
		if ( $apply && ! $this->can_write( $post_id ) ) {
			return new WP_Error( 'elphmcp_forbidden', __( 'You do not have permission to edit this post.', 'elphmcp' ), array( 'status' => 403 ) );
		}

		$contrast = $this->scan_contrast( $post_id );
		$fixes    = array();
		foreach ( $contrast['failing'] as $f ) {
			$fix = ELPHMCP_Color_Contrast::suggest_fix( $f['fg'], $f['bg'] );
			if ( null !== $fix ) {
				$fixes[] = array(
					'element_id'   => $f['element_id'],
					'original'     => $f['fg'],
					'background'   => $f['bg'],
					'original_ratio' => $f['ratio'],
					'proposed'     => $fix['color'],
					'proposed_ratio' => $fix['ratio'],
					'passes'       => $fix['passes'],
				);
			}
		}

		if ( ! $apply || ! $fixes ) {
			return array(
				'applied' => false,
				'fixes'   => $fixes,
			);
		}

		$page_data = $this->data->get_page_data( $post_id );
		if ( ! is_array( $page_data ) ) {
			return new WP_Error( 'elphmcp_no_elementor_data', __( 'Post has no Elementor data.', 'elphmcp' ) );
		}

		$applied = array();
		foreach ( $fixes as $fix ) {
			$el = $this->data->find_element_by_id( $page_data, $fix['element_id'] );
			if ( ! $el || ! is_array( $el['settings'] ?? null ) ) {
				continue;
			}
			$key = null;
			foreach ( array( 'title_color', 'text_color', 'color' ) as $k ) {
				if ( isset( $el['settings'][ $k ] ) && strtolower( (string) $el['settings'][ $k ] ) === $fix['original'] ) {
					$key = $k;
					break;
				}
			}
			if ( null === $key ) {
				continue;
			}
			if ( $this->data->update_element_settings( $page_data, $fix['element_id'], array( $key => $fix['proposed'] ) ) ) {
				$applied[] = $fix;
			}
		}

		if ( $applied ) {
			$result = $this->data->save_page_data( $post_id, $page_data );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}

		return array(
			'applied' => (bool) $applied,
			'fixes'   => $fixes,
			'written' => $applied,
		);
	}

	// ---------------------------------------------------------------
	// shared helpers
	// ---------------------------------------------------------------

	/**
	 * @param string $id      Finding id.
	 * @param string $status  pass|warning|critical|info.
	 * @param string $message Human message.
	 * @return array{id:string,status:string,message:string}
	 */
	private static function finding( string $id, string $status, string $message ): array {
		return array(
			'id'      => $id,
			'status'  => $status,
			'message' => $message,
		);
	}

	/**
	 * @param int $score 0-100.
	 * @return string A-F.
	 */
	private static function grade_for( int $score ): string {
		if ( $score >= 90 ) {
			return 'A';
		}
		if ( $score >= 80 ) {
			return 'B';
		}
		if ( $score >= 70 ) {
			return 'C';
		}
		if ( $score >= 60 ) {
			return 'D';
		}
		return 'F';
	}
}
