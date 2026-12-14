<?php
/**
 * Visual verification MCP abilities — the render/screenshot/diff loop.
 *
 * These close the loop the rest of the toolset leaves open: every other tool
 * writes page structure blind. With these, an agent can render what it just
 * built, LOOK at it (screenshot-page returns real image content, not a
 * description), and compare it against a baseline before calling the job done.
 *
 * All four are read-only with respect to site content. They render pages and
 * write PNGs into the plugin's own sandbox; they never modify a post.
 *
 * @package ELPHMCP
 * @since   0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELPHMCP_Visual_Abilities {

	/** Named breakpoints the tools accept. */
	const BREAKPOINTS = array(
		'mobile'  => array( 'width' => 390, 'height' => 844 ),
		'tablet'  => array( 'width' => 834, 'height' => 1112 ),
		'desktop' => array( 'width' => 1440, 'height' => 900 ),
		'wide'    => array( 'width' => 1920, 'height' => 1080 ),
	);

	/**
	 * Ability names this class registers.
	 *
	 * @return string[]
	 */
	public function get_ability_names(): array {
		return array(
			'elphmcp/screenshot-page',
			'elphmcp/check-responsive',
			'elphmcp/visual-diff',
			'elphmcp/save-visual-baseline',
		);
	}

	/**
	 * Permission callback. Rendering exposes draft content, so it requires the
	 * ability to edit that content — matching what the preview token grants.
	 *
	 * @return bool
	 */
	public function check_permission(): bool {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Registers all four abilities.
	 */
	public function register(): void {
		$post_id_schema = array(
			'type'        => 'integer',
			'description' => __( 'Target post/page ID.', 'elphmcp' ),
		);
		$bp_enum = array_keys( self::BREAKPOINTS );

		elphmcp_register_ability(
			'elphmcp/screenshot-page',
			array(
				'label'               => __( 'Screenshot Page', 'elphmcp' ),
				'description'         => __( 'Renders a page in a real headless browser at one breakpoint and returns the screenshot AS AN IMAGE, so you can actually see what you built. Works on drafts. Use this after building or editing a page to verify the result instead of guessing from the structure tree.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_screenshot' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'    => $post_id_schema,
						'breakpoint' => array(
							'type'        => 'string',
							'enum'        => $bp_enum,
							'description' => __( 'Viewport to render at. Default desktop.', 'elphmcp' ),
						),
						'full_page'  => array(
							'type'        => 'boolean',
							'description' => __( 'Capture the entire scrollable page rather than just the viewport. Default true.', 'elphmcp' ),
						),
						'hide'       => array(
							'type'        => 'array',
							'items'       => array( 'type' => 'string' ),
							'description' => __( 'CSS selectors to hide before capture, e.g. cookie banners.', 'elphmcp' ),
						),
					),
					'required'   => array( 'post_id' ),
				),
			)
		);

		elphmcp_register_ability(
			'elphmcp/check-responsive',
			array(
				'label'               => __( 'Check Responsive', 'elphmcp' ),
				'description'         => __( 'Renders a page across several breakpoints and returns a machine-readable report of layout problems: horizontal overflow (with the offending selectors), broken images, text under 10px, blank renders, HTTP errors, and JS console errors. Returns findings, not images — call screenshot-page to look at a specific breakpoint.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_check_responsive' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'     => $post_id_schema,
						'breakpoints' => array(
							'type'        => 'array',
							'items'       => array( 'type' => 'string', 'enum' => $bp_enum ),
							'description' => __( 'Which viewports to test. Default mobile, tablet, desktop.', 'elphmcp' ),
						),
					),
					'required'   => array( 'post_id' ),
				),
			)
		);

		elphmcp_register_ability(
			'elphmcp/save-visual-baseline',
			array(
				'label'               => __( 'Save Visual Baseline', 'elphmcp' ),
				'description'         => __( 'Captures the current appearance of a page and stores it as the baseline to compare future changes against. Call this when a page looks right, before making further edits.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_save_baseline' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'     => $post_id_schema,
						'breakpoints' => array(
							'type'        => 'array',
							'items'       => array( 'type' => 'string', 'enum' => $bp_enum ),
							'description' => __( 'Viewports to baseline. Default mobile, tablet, desktop.', 'elphmcp' ),
						),
					),
					'required'   => array( 'post_id' ),
				),
			)
		);

		elphmcp_register_ability(
			'elphmcp/visual-diff',
			array(
				'label'               => __( 'Visual Diff', 'elphmcp' ),
				'description'         => __( 'Re-renders a page and compares it against the stored baseline, returning a difference percentage and WHICH regions changed (top left, middle center, …) per breakpoint. Use it after an edit to confirm you changed only what you meant to change. Pass overlay:true to get the comparison back AS AN IMAGE instead — the current page washed out with every changed area tinted red — when the numbers alone do not tell you enough. Requires save-visual-baseline to have run first.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_diff' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'     => $post_id_schema,
						'breakpoints' => array(
							'type'        => 'array',
							'items'       => array( 'type' => 'string', 'enum' => $bp_enum ),
							'description' => __( 'Viewports to compare. Default: whatever was baselined.', 'elphmcp' ),
						),
						'overlay'     => array(
							'type'        => 'boolean',
							'description' => __( 'Return the diff as an image (changed areas tinted red over the faded current render) instead of the JSON report. The most-changed breakpoint is used unless you request exactly one. Default false.', 'elphmcp' ),
						),
					),
					'required'   => array( 'post_id' ),
				),
			)
		);
	}

	// ---------------------------------------------------------------------
	// Executors
	// ---------------------------------------------------------------------

	/**
	 * screenshot-page — returns real image content.
	 *
	 * @param array $input Tool input.
	 * @return array|WP_Error
	 */
	public function execute_screenshot( array $input ) {
		$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
		$bp_name = isset( $input['breakpoint'] ) ? (string) $input['breakpoint'] : 'desktop';
		if ( ! isset( self::BREAKPOINTS[ $bp_name ] ) ) {
			$bp_name = 'desktop';
		}

		$job = $this->build_job( $post_id, array( $bp_name ), 'shot' );
		if ( is_wp_error( $job ) ) {
			return $job;
		}
		$job['job']['fullPage']      = ! isset( $input['full_page'] ) || (bool) $input['full_page'];
		$job['job']['hideSelectors'] = isset( $input['hide'] ) && is_array( $input['hide'] )
			? array_slice( array_map( 'strval', $input['hide'] ), 0, 50 )
			: array();

		$result = ELPHMCP_Visual_Runner::run( $job['job'] );
		ELPHMCP_Visual_Preview::revoke( $job['token'] );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( empty( $result['shots'][0]['path'] ) || ! is_readable( $result['shots'][0]['path'] ) ) {
			return new WP_Error( 'no_screenshot', __( 'The render produced no screenshot.', 'elphmcp' ) );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$binary = file_get_contents( $result['shots'][0]['path'] );
		if ( false === $binary ) {
			return new WP_Error( 'unreadable_screenshot', __( 'The screenshot could not be read back.', 'elphmcp' ) );
		}

		ELPHMCP_Visual_Last_Check::record( $post_id, 'screenshot-page', $result );

		// The adapter turns this shape into MCP ImageContent, so the model sees
		// the actual pixels rather than a description of them.
		return array(
			'type'     => 'image',
			'results'  => $binary,
			'mimeType' => 'image/png',
		);
	}

	/**
	 * check-responsive — layout findings across viewports.
	 *
	 * @param array $input Tool input.
	 * @return array|WP_Error
	 */
	public function execute_check_responsive( array $input ) {
		$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
		$names   = $this->requested_breakpoints( $input );

		$job = $this->build_job( $post_id, $names, 'check' );
		if ( is_wp_error( $job ) ) {
			return $job;
		}

		$result = ELPHMCP_Visual_Runner::run( $job['job'] );
		ELPHMCP_Visual_Preview::revoke( $job['token'] );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		ELPHMCP_Visual_Last_Check::record( $post_id, 'check-responsive', $result );

		$issues = isset( $result['issues'] ) && is_array( $result['issues'] ) ? $result['issues'] : array();
		$high   = 0;
		foreach ( $issues as $i ) {
			if ( isset( $i['severity'] ) && 'high' === $i['severity'] ) {
				++$high;
			}
		}

		return array(
			'post_id'           => $post_id,
			'breakpoints'       => $names,
			'passed'            => 0 === $high,
			'high_severity'     => $high,
			'issues'            => $issues,
			'console_errors'    => isset( $result['console'] ) ? $result['console'] : array(),
			'screenshots_saved' => wp_list_pluck( isset( $result['shots'] ) ? $result['shots'] : array(), 'breakpoint' ),
		);
	}

	/**
	 * save-visual-baseline — capture the current look as the reference.
	 *
	 * @param array $input Tool input.
	 * @return array|WP_Error
	 */
	public function execute_save_baseline( array $input ) {
		$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
		$names   = $this->requested_breakpoints( $input );

		$job = $this->build_job( $post_id, $names, 'baseline' );
		if ( is_wp_error( $job ) ) {
			return $job;
		}

		$result = ELPHMCP_Visual_Runner::run( $job['job'] );
		ELPHMCP_Visual_Preview::revoke( $job['token'] );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		update_post_meta(
			$post_id,
			'_elphmcp_visual_baseline',
			array(
				'breakpoints' => $names,
				'saved_at'    => time(),
			)
		);

		ELPHMCP_Visual_Last_Check::record( $post_id, 'save-visual-baseline', $result );

		return array(
			'post_id'     => $post_id,
			'baselined'   => $names,
			'saved_at'    => gmdate( 'c' ),
			'message'     => __( 'Baseline saved. Call visual-diff after your next edit to see what changed.', 'elphmcp' ),
		);
	}

	/**
	 * visual-diff — compare current render against the baseline.
	 *
	 * @param array $input Tool input.
	 * @return array|WP_Error
	 */
	public function execute_diff( array $input ) {
		$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;

		$meta = get_post_meta( $post_id, '_elphmcp_visual_baseline', true );
		if ( ! is_array( $meta ) || empty( $meta['breakpoints'] ) ) {
			return new WP_Error(
				'no_baseline',
				__( 'No baseline stored for this page. Call save-visual-baseline first.', 'elphmcp' )
			);
		}

		$names = isset( $input['breakpoints'] ) && is_array( $input['breakpoints'] ) && $input['breakpoints']
			? $this->requested_breakpoints( $input )
			: array_values( array_map( 'strval', $meta['breakpoints'] ) );

		$job = $this->build_job( $post_id, $names, 'current' );
		if ( is_wp_error( $job ) ) {
			return $job;
		}

		$result = ELPHMCP_Visual_Runner::run( $job['job'] );
		ELPHMCP_Visual_Preview::revoke( $job['token'] );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$dir         = ELPHMCP_Visual_Runner::artifact_dir( $post_id );
		$comparisons = array();
		$diffs       = array();
		$max         = 0.0;
		$worst       = '';

		foreach ( $names as $name ) {
			$baseline = $dir . '/baseline-' . $name . '.png';
			$current  = $dir . '/current-' . $name . '.png';
			if ( ! is_readable( $baseline ) ) {
				$comparisons[] = array(
					'breakpoint' => $name,
					'error'      => __( 'This breakpoint was never baselined.', 'elphmcp' ),
				);
				continue;
			}
			$cmp = ELPHMCP_Visual_Diff::compare( $baseline, $current );
			if ( is_wp_error( $cmp ) ) {
				$comparisons[] = array( 'breakpoint' => $name, 'error' => $cmp->get_error_message() );
				continue;
			}
			if ( '' === $worst || (float) $cmp['difference_percent'] > $max ) {
				$worst = $name;
			}
			$diffs[ $name ] = (float) $cmp['difference_percent'];
			$max            = max( $max, $diffs[ $name ] );
			$comparisons[]  = array_merge( array( 'breakpoint' => $name ), $cmp );
		}

		ELPHMCP_Visual_Last_Check::record( $post_id, 'visual-diff', $result, $diffs );

		if ( ! empty( $input['overlay'] ) ) {
			return $this->overlay_image( $post_id, $dir, $worst );
		}

		return array(
			'post_id'                => $post_id,
			'baseline_saved_at'      => isset( $meta['saved_at'] ) ? gmdate( 'c', (int) $meta['saved_at'] ) : null,
			'max_difference_percent' => round( $max, 2 ),
			'unchanged'              => $max < 0.1,
			'comparisons'            => $comparisons,
			'issues'                 => isset( $result['issues'] ) ? $result['issues'] : array(),
			'overlay_hint'           => $max >= 0.1
				? __( 'Call visual-diff again with overlay:true to see the changed areas marked on the page.', 'elphmcp' )
				: null,
		);
	}

	/**
	 * Builds the diff overlay for one breakpoint and returns it as image content.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $dir     Artifact directory.
	 * @param string $name    Breakpoint to render the overlay for.
	 * @return array|WP_Error
	 */
	private function overlay_image( int $post_id, string $dir, string $name ) {
		if ( '' === $name ) {
			return new WP_Error( 'no_comparison', __( 'No breakpoint could be compared, so there is nothing to overlay.', 'elphmcp' ) );
		}

		$made = ELPHMCP_Visual_Diff::overlay(
			$dir . '/baseline-' . $name . '.png',
			$dir . '/current-' . $name . '.png',
			$dir . '/overlay-' . $name . '.png'
		);
		if ( is_wp_error( $made ) ) {
			return $made;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$binary = file_get_contents( $made['path'] );
		if ( false === $binary ) {
			return new WP_Error( 'unreadable_overlay', __( 'The diff overlay could not be read back.', 'elphmcp' ) );
		}

		return array(
			'type'     => 'image',
			'results'  => $binary,
			'mimeType' => 'image/png',
		);
	}

	// ---------------------------------------------------------------------
	// Helpers
	// ---------------------------------------------------------------------

	/**
	 * Validates the target and assembles a sidecar job with a fresh token.
	 *
	 * @param int      $post_id Post to render.
	 * @param string[] $names   Breakpoint names.
	 * @param string   $prefix  Filename prefix.
	 * @return array|WP_Error { job: array, token: string }
	 */
	private function build_job( int $post_id, array $names, string $prefix ) {
		if ( $post_id <= 0 || ! get_post( $post_id ) ) {
			return new WP_Error( 'invalid_post', __( 'A valid post_id is required.', 'elphmcp' ) );
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error( 'forbidden', __( 'You cannot render this post.', 'elphmcp' ) );
		}

		$reason = ELPHMCP_Visual_Runner::unavailable_reason();
		if ( '' !== $reason ) {
			return new WP_Error( 'sidecar_unavailable', $reason );
		}

		$ensured = ELPHMCP_Visual_Runner::ensure_artifact_dir( $post_id );
		if ( is_wp_error( $ensured ) ) {
			return $ensured;
		}

		$token = ELPHMCP_Visual_Preview::mint( $post_id );
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$breakpoints = array();
		foreach ( $names as $name ) {
			if ( isset( self::BREAKPOINTS[ $name ] ) ) {
				$breakpoints[] = array_merge( array( 'name' => $name ), self::BREAKPOINTS[ $name ] );
			}
		}
		if ( ! $breakpoints ) {
			$breakpoints[] = array_merge( array( 'name' => 'desktop' ), self::BREAKPOINTS['desktop'] );
		}

		return array(
			'token' => $token,
			'job'   => array(
				'url'         => ELPHMCP_Visual_Preview::url( $post_id, $token ),
				'outDir'      => ELPHMCP_Visual_Runner::artifact_dir( $post_id ),
				'prefix'      => $prefix,
				'breakpoints' => $breakpoints,
				'fullPage'    => true,
				'timeoutMs'   => 30000,
			),
		);
	}

	/**
	 * Sanitizes the requested breakpoint list.
	 *
	 * @param array $input Tool input.
	 * @return string[]
	 */
	private function requested_breakpoints( array $input ): array {
		$names = array();
		if ( isset( $input['breakpoints'] ) && is_array( $input['breakpoints'] ) ) {
			foreach ( $input['breakpoints'] as $n ) {
				$n = (string) $n;
				if ( isset( self::BREAKPOINTS[ $n ] ) && ! in_array( $n, $names, true ) ) {
					$names[] = $n;
				}
			}
		}
		return $names ? $names : array( 'mobile', 'tablet', 'desktop' );
	}
}
