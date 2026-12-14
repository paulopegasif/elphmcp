<?php
/**
 * Automatic visual verification around recorded page writes.
 *
 * The manual loop (save-visual-baseline → edit → visual-diff) works, but it
 * relies on the agent remembering to bracket its own edit. This closes that gap
 * from the other side: when auto-verify is on, the plugin captures a baseline
 * the moment before a page is overwritten and renders the diff afterwards,
 * attaching the result to the change-ledger entry for that edit.
 *
 * Three design decisions worth knowing before changing anything here:
 *
 *   1. OFF BY DEFAULT. A render costs seconds, not milliseconds. Making every
 *      widget insert pay that silently would be a bad trade for most sites, so
 *      the admin opts in on the Tools tab.
 *
 *   2. ONE baseline and ONE diff per request, not per write. Building a page
 *      means dozens of writes; the interesting comparison is "what did this
 *      whole operation do", so the baseline is taken before the FIRST write and
 *      the diff runs once at shutdown.
 *
 *   3. The diff lands in the LEDGER, not in the tool response. It is computed
 *      at shutdown, after the MCP response has been assembled, so the agent
 *      reads it back with get-change / list-changes rather than seeing it
 *      inline. Rendering inline would mean every single write blocking on a
 *      browser start.
 *
 * @package ELPHMCP
 * @since   0.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELPHMCP_Visual_Ledger {

	/** Master switch. '1' enables automatic verification. */
	const OPTION_ENABLED = 'elphmcp_visual_auto_verify';

	/** Filename prefixes, kept distinct from the manual baseline/current pair. */
	const BASELINE_PREFIX = 'auto-baseline';
	const CURRENT_PREFIX  = 'auto-current';

	/**
	 * Viewports checked automatically. Two, not four: this runs on every edit,
	 * and the mobile/desktop pair catches nearly everything a responsive break
	 * would show while halving the cost of the wide/tablet renders.
	 *
	 * @var string[]
	 */
	const BREAKPOINTS = array( 'mobile', 'desktop' );

	/**
	 * Posts we have taken (or tried to take) a baseline for this request.
	 * Value is true only when a usable baseline actually landed on disk.
	 *
	 * @var array<int,bool>
	 */
	private static $baselined = array();

	/**
	 * post_id => most recent change-ledger entry id, pending a diff.
	 *
	 * @var array<int,string>
	 */
	private static $pending = array();

	/** Whether the shutdown pass is already scheduled. */
	private static $hooked = false;

	/**
	 * Whether automatic verification should run.
	 *
	 * @return bool
	 */
	public static function enabled(): bool {
		if ( '1' !== (string) get_option( self::OPTION_ENABLED, '0' ) ) {
			return false;
		}
		/**
		 * Last-word filter on automatic verification.
		 *
		 * Lets a site turn it off for specific contexts (a bulk import, a
		 * migration) without touching the stored setting.
		 *
		 * @since 0.2.0
		 * @param bool $enabled Whether to run automatic verification.
		 */
		return (bool) apply_filters( 'elphmcp_visual_auto_verify', true );
	}

	/**
	 * Registers the hooks. Cheap: everything past this self-gates on enabled().
	 */
	public static function init(): void {
		add_action( 'elphmcp_before_page_write', array( __CLASS__, 'before_page_write' ), 10, 1 );
		add_action( 'elphmcp_change_recorded', array( __CLASS__, 'on_change_recorded' ), 10, 2 );
	}

	/**
	 * Captures the "before" render, once per post per request.
	 *
	 * @param int $post_id Post about to be written.
	 */
	public static function before_page_write( int $post_id ): void {
		if ( $post_id <= 0 || isset( self::$baselined[ $post_id ] ) || ! self::enabled() ) {
			return;
		}
		// Claim the slot BEFORE rendering. A failed render must not make the
		// next write in the same request retry it — that would turn one slow
		// request into a very slow one.
		self::$baselined[ $post_id ] = false;

		if ( ! class_exists( 'ELPHMCP_Visual_Runner' ) || ! ELPHMCP_Visual_Runner::is_available() ) {
			return;
		}

		$result = self::render( $post_id, self::BASELINE_PREFIX );
		if ( ! is_wp_error( $result ) ) {
			self::$baselined[ $post_id ] = true;
		}
	}

	/**
	 * Notes a page edit as needing an "after" render.
	 *
	 * @param string $id    Ledger entry id.
	 * @param array  $entry The stored entry.
	 */
	public static function on_change_recorded( string $id, array $entry ): void {
		if ( '' === $id || 'elementor' !== ( $entry['domain'] ?? '' ) || ! self::enabled() ) {
			return;
		}
		$post_id = (int) ( $entry['rollback']['post_id'] ?? 0 );
		// No baseline means nothing to compare against — a diff would be a
		// number with no meaning, which is worse than no number.
		if ( $post_id <= 0 || empty( self::$baselined[ $post_id ] ) ) {
			return;
		}

		self::$pending[ $post_id ] = $id;
		if ( ! self::$hooked ) {
			self::$hooked = true;
			add_action( 'shutdown', array( __CLASS__, 'verify_pending' ), 5 );
		}
	}

	/**
	 * Renders each pending page again and annotates its ledger entry.
	 */
	public static function verify_pending(): void {
		$pending         = self::$pending;
		self::$pending   = array();
		self::$baselined = array();

		foreach ( $pending as $post_id => $change_id ) {
			$verdict = self::verify( (int) $post_id );
			if ( null !== $verdict ) {
				ELPHMCP_Change_Log::annotate( (string) $change_id, 'visual', $verdict );
			}
		}
	}

	/**
	 * Renders a post and diffs it against this request's automatic baseline.
	 *
	 * @param int $post_id Post ID.
	 * @return array|null The annotation, or null when nothing could be measured.
	 */
	private static function verify( int $post_id ): ?array {
		$result = self::render( $post_id, self::CURRENT_PREFIX );
		if ( is_wp_error( $result ) ) {
			return array(
				'status' => 'unavailable',
				'reason' => $result->get_error_message(),
			);
		}

		$dir         = ELPHMCP_Visual_Runner::artifact_dir( $post_id );
		$max         = 0.0;
		$regions     = array();
		$compared    = array();
		$breakpoints = self::BREAKPOINTS;

		foreach ( $breakpoints as $name ) {
			$baseline = $dir . '/' . self::BASELINE_PREFIX . '-' . $name . '.png';
			$current  = $dir . '/' . self::CURRENT_PREFIX . '-' . $name . '.png';
			if ( ! is_readable( $baseline ) || ! is_readable( $current ) ) {
				continue;
			}
			$cmp = ELPHMCP_Visual_Diff::compare( $baseline, $current );
			if ( is_wp_error( $cmp ) ) {
				continue;
			}
			$compared[ $name ] = (float) $cmp['difference_percent'];
			if ( (float) $cmp['difference_percent'] > $max ) {
				$max     = (float) $cmp['difference_percent'];
				$regions = array_slice( (array) $cmp['changed_regions'], 0, 3 );
			}
		}

		if ( ! $compared ) {
			return null;
		}

		ELPHMCP_Visual_Last_Check::record( $post_id, 'auto-verify', $result, $compared );

		// Only the problems worth waking someone up for. A ledger entry is a
		// summary, not a report; check-responsive is where the detail lives.
		$high = array();
		foreach ( (array) ( $result['issues'] ?? array() ) as $issue ) {
			if ( 'high' === ( $issue['severity'] ?? '' ) ) {
				$high[] = array(
					'type'       => (string) ( $issue['type'] ?? '' ),
					'breakpoint' => (string) ( $issue['breakpoint'] ?? '' ),
					'detail'     => (string) ( $issue['detail'] ?? '' ),
				);
			}
		}

		return array(
			'status'                 => 'verified',
			'max_difference_percent' => round( $max, 2 ),
			'unchanged'              => $max < 0.1,
			'by_breakpoint'          => $compared,
			'changed_regions'        => $regions,
			'high_severity_issues'   => array_slice( $high, 0, 5 ),
		);
	}

	/**
	 * Runs one render pass over the automatic breakpoints.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $prefix  Filename prefix.
	 * @return array|WP_Error Sidecar result.
	 */
	private static function render( int $post_id, string $prefix ) {
		$ensured = ELPHMCP_Visual_Runner::ensure_artifact_dir( $post_id );
		if ( is_wp_error( $ensured ) ) {
			return $ensured;
		}

		$token = ELPHMCP_Visual_Preview::mint( $post_id );
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$breakpoints = array();
		foreach ( self::BREAKPOINTS as $name ) {
			if ( isset( ELPHMCP_Visual_Abilities::BREAKPOINTS[ $name ] ) ) {
				$breakpoints[] = array_merge(
					array( 'name' => $name ),
					ELPHMCP_Visual_Abilities::BREAKPOINTS[ $name ]
				);
			}
		}

		$result = ELPHMCP_Visual_Runner::run(
			array(
				'url'         => ELPHMCP_Visual_Preview::url( $post_id, $token ),
				'outDir'      => ELPHMCP_Visual_Runner::artifact_dir( $post_id ),
				'prefix'      => $prefix,
				'breakpoints' => $breakpoints,
				'fullPage'    => true,
				'timeoutMs'   => 30000,
			)
		);
		ELPHMCP_Visual_Preview::revoke( $token );

		return $result;
	}
}
