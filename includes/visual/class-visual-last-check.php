<?php
/**
 * Remembers the outcome of the most recent visual check, for the Dashboard.
 *
 * The visual tools answer the agent and forget. This keeps a compact summary of
 * the last page checked: one entry per viewport width with its layout result
 * and, when a comparison ran, the difference percentage. Plus a running total.
 *
 * It stores numbers only: no file paths, no image data, no page content.
 *
 * @package ELPHMCP
 * @since   0.1.8
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELPHMCP_Visual_Last_Check {

	/** Option holding the summary. Never autoloaded. */
	const OPTION = 'elphmcp_visual_last_check';

	/**
	 * How long results for the same page keep merging, in seconds.
	 *
	 * check-responsive followed by visual-diff is one review of the page; the
	 * same two calls a day apart are not.
	 */
	const MERGE_WINDOW = 3600;

	/** Issue types meaning the page itself did not load properly. */
	const LOAD_ERRORS = array( 'navigation_failed', 'http_error' );

	/**
	 * Record a finished check. Never throws: a bookkeeping failure must not turn
	 * a successful render into a failed tool call.
	 *
	 * @param int                 $post_id Post that was rendered.
	 * @param string              $tool    Tool name without namespace.
	 * @param array               $result  Sidecar result (shots + issues).
	 * @param array<string,float> $diffs   Breakpoint name => difference percentage.
	 * @return bool True when the check was stored.
	 */
	public static function record( int $post_id, string $tool, array $result, array $diffs = array() ): bool {
		try {
			$widths = self::summarize( $result, $diffs );
			if ( $post_id <= 0 || ! $widths ) {
				return false;
			}

			$now      = time();
			$previous = self::read();
			$post     = get_post( $post_id );
			$revision = is_object( $post ) && isset( $post->post_modified_gmt ) ? (string) $post->post_modified_gmt : '';

			// Only results describing the same version of the same page belong
			// together. After an edit, what an earlier check said is history.
			if (
				$post_id === $previous['post_id']
				&& $revision === $previous['revision']
				&& $now - $previous['time'] <= self::MERGE_WINDOW
			) {
				foreach ( $previous['widths'] as $width => $entry ) {
					if ( ! isset( $widths[ $width ] ) ) {
						$widths[ $width ] = $entry;
					} elseif ( null === $widths[ $width ]['diff'] && 'save-visual-baseline' !== $tool ) {
						// A new baseline makes the old percentage meaningless;
						// any other tool simply did not measure one.
						$widths[ $width ]['diff'] = $entry['diff'];
					}
				}
			}
			krsort( $widths, SORT_NUMERIC );

			return (bool) update_option(
				self::OPTION,
				array(
					'post_id'  => $post_id,
					'time'     => $now,
					'tool'     => $tool,
					'revision' => $revision,
					'widths'   => $widths,
					'total'    => $previous['total'] + 1,
					'since'    => $previous['since'] > 0 ? $previous['since'] : $now,
				),
				false
			);
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * The last check, or null when none was recorded.
	 *
	 * @return array{post_id:int,time:int,tool:string,revision:string,widths:array<int,array{overflow:bool,load_error:bool,high:int,diff:?float}>,total:int,since:int}|null
	 */
	public static function get(): ?array {
		$data = self::read();
		return $data['post_id'] > 0 && $data['widths'] ? $data : null;
	}

	/**
	 * Whether a width came out without high-severity findings. Same rule as the
	 * `passed` flag of check-responsive.
	 *
	 * @param array $entry One entry of `widths`.
	 * @return bool
	 */
	public static function passed( array $entry ): bool {
		return 0 === (int) ( $entry['high'] ?? 0 );
	}

	/**
	 * Reduce a sidecar result to one entry per viewport width.
	 *
	 * @param array               $result Sidecar result.
	 * @param array<string,float> $diffs  Breakpoint name => difference percentage.
	 * @return array<int,array>
	 */
	private static function summarize( array $result, array $diffs ): array {
		$by_name = array();
		foreach ( (array) ( $result['shots'] ?? array() ) as $shot ) {
			$name  = (string) ( $shot['breakpoint'] ?? '' );
			$width = (int) ( $shot['width'] ?? self::width_of( $name ) );
			if ( '' !== $name && $width > 0 ) {
				$by_name[ $name ] = self::blank( $width );
			}
		}

		foreach ( (array) ( $result['issues'] ?? array() ) as $issue ) {
			$name = (string) ( $issue['breakpoint'] ?? '' );
			if ( ! isset( $by_name[ $name ] ) ) {
				// A page that failed to load has an issue but no screenshot.
				$width = self::width_of( $name );
				if ( $width <= 0 ) {
					continue;
				}
				$by_name[ $name ] = self::blank( $width );
			}
			$type = (string) ( $issue['type'] ?? '' );
			if ( 'high' === ( $issue['severity'] ?? '' ) ) {
				++$by_name[ $name ]['high'];
			}
			if ( 'horizontal_overflow' === $type ) {
				$by_name[ $name ]['overflow'] = true;
			}
			if ( in_array( $type, self::LOAD_ERRORS, true ) ) {
				$by_name[ $name ]['load_error'] = true;
			}
		}

		$widths = array();
		foreach ( $by_name as $name => $entry ) {
			if ( isset( $diffs[ $name ] ) && is_numeric( $diffs[ $name ] ) ) {
				$entry['diff'] = round( (float) $diffs[ $name ], 2 );
			}
			$width = $entry['width'];
			unset( $entry['width'] );
			$widths[ $width ] = $entry;
		}
		return $widths;
	}

	/**
	 * A clean entry for a width.
	 *
	 * @param int $width Viewport width in px.
	 * @return array
	 */
	private static function blank( int $width ): array {
		return array(
			'width'      => $width,
			'overflow'   => false,
			'load_error' => false,
			'high'       => 0,
			'diff'       => null,
		);
	}

	/**
	 * Viewport width of a named breakpoint.
	 *
	 * @param string $name Breakpoint name.
	 * @return int 0 when unknown.
	 */
	private static function width_of( string $name ): int {
		return (int) ( ELPHMCP_Visual_Abilities::BREAKPOINTS[ $name ]['width'] ?? 0 );
	}

	/**
	 * The stored option, with every key present and typed.
	 *
	 * @return array
	 */
	private static function read(): array {
		$raw = get_option( self::OPTION, array() );
		$raw = is_array( $raw ) ? $raw : array();

		$widths = array();
		foreach ( is_array( $raw['widths'] ?? null ) ? $raw['widths'] : array() as $width => $entry ) {
			if ( (int) $width <= 0 || ! is_array( $entry ) ) {
				continue;
			}
			$widths[ (int) $width ] = array(
				'overflow'   => ! empty( $entry['overflow'] ),
				'load_error' => ! empty( $entry['load_error'] ),
				'high'       => (int) ( $entry['high'] ?? 0 ),
				'diff'       => isset( $entry['diff'] ) && is_numeric( $entry['diff'] ) ? (float) $entry['diff'] : null,
			);
		}

		return array(
			'post_id'  => (int) ( $raw['post_id'] ?? 0 ),
			'time'     => (int) ( $raw['time'] ?? 0 ),
			'tool'     => (string) ( $raw['tool'] ?? '' ),
			'revision' => (string) ( $raw['revision'] ?? '' ),
			'widths'   => $widths,
			'total'    => (int) ( $raw['total'] ?? 0 ),
			'since'    => (int) ( $raw['since'] ?? 0 ),
		);
	}
}
