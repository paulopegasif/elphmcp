<?php
/**
 * MCP request log — a small, capped, option-backed ring buffer of recent MCP
 * requests (tool, status, duration) so a site owner can match connector
 * failures to server-side outcomes.
 *
 * Bug report Issue 5: the client only ever sees two generic error strings with
 * no status code or step name. This records each MCP request's result and, when
 * WP_DEBUG is on, the underlying error, surfaced on the "MCP Log" admin tab.
 *
 * @package ELPHMCP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELPHMCP_MCP_Request_Log {

	const OPTION    = 'elphmcp_mcp_request_log';
	const MAX_COUNT = 100;

	/** Option with tool calls per UTC day: { since: int, days: { 'Y-m-d': int } }. */
	const COUNTS_OPTION = 'elphmcp_mcp_call_counts';

	/** Days of counts kept. */
	const COUNT_DAYS = 8;

	/** Test seam: when non-null, overrides the WP_DEBUG check. */
	public static $debug_override = null;

	/** Whether to keep the underlying error message (only under WP_DEBUG). */
	public static function debug_enabled(): bool {
		if ( null !== self::$debug_override ) {
			return (bool) self::$debug_override;
		}
		return defined( 'WP_DEBUG' ) && WP_DEBUG;
	}

	/**
	 * Append a request record (newest last). Keys: tool, status, ms, req_id, error.
	 * The error is dropped unless WP_DEBUG is on.
	 *
	 * @param array $entry Partial record.
	 */
	public static function record( array $entry ): void {
		$row = array(
			'ts'     => time(),
			'tool'   => (string) ( $entry['tool'] ?? '' ),
			'status' => (string) ( $entry['status'] ?? '' ),
			'ms'     => (int) ( $entry['ms'] ?? 0 ),
			'req_id' => (string) ( $entry['req_id'] ?? '' ),
		);
		if ( self::debug_enabled() && ! empty( $entry['error'] ) ) {
			$row['error'] = (string) $entry['error'];
		}

		$log   = self::all();
		$log[] = $row;
		if ( count( $log ) > self::MAX_COUNT ) {
			$log = array_slice( $log, -self::MAX_COUNT );
		}
		update_option( self::OPTION, $log, false );

		if ( self::is_tool_call( $row ) ) {
			self::count_call( $row['ts'] );
		}
	}

	/**
	 * Whether a logged request is a tool call by a connected client, rather than
	 * a protocol message (initialize, ping, tools/list…) or a request refused
	 * for lack of valid credentials, which anyone on the internet can send.
	 *
	 * @param array $row Log record.
	 */
	private static function is_tool_call( array $row ): bool {
		if ( in_array( (string) ( $row['status'] ?? '' ), array( '401', '403' ), true ) ) {
			return false;
		}
		$tool = (string) ( $row['tool'] ?? '' );
		return '' !== $tool && ! str_contains( $tool, '/' ) && ! in_array( $tool, array( 'initialize', 'ping' ), true );
	}

	/**
	 * Add one call to its day. Statistics only: a failure here must never reach
	 * the MCP request being served.
	 *
	 * @param int $now Unix timestamp of the call.
	 */
	public static function count_call( int $now ): void {
		try {
			$counts = self::counts();
			$today  = gmdate( 'Y-m-d', $now );
			if ( $counts['since'] <= 0 ) {
				$counts['since'] = $now;
			}
			$counts['days'][ $today ] = ( $counts['days'][ $today ] ?? 0 ) + 1;
			ksort( $counts['days'] );
			$counts['days'] = array_slice( $counts['days'], -self::COUNT_DAYS, null, true );
			update_option( self::COUNTS_OPTION, $counts, false );
		} catch ( \Throwable $e ) {
			unset( $e );
		}
	}

	/**
	 * Tool calls over the last 7 days: today and the 6 days before it, in UTC.
	 *
	 * The daily counter is exact once it has been running for the whole period.
	 * Before that, the request log fills in. It holds a fixed number of requests,
	 * so when it cannot cover the period either, the count is only a minimum.
	 *
	 * @param int|null $now Unix timestamp; defaults to the current time.
	 * @return array{count:int,at_least:bool}
	 */
	public static function calls_last_week( ?int $now = null ): array {
		$now    = $now ?? time();
		$first  = gmdate( 'Y-m-d', $now - 6 * DAY_IN_SECONDS );
		$counts = self::counts();

		$counted = 0;
		foreach ( $counts['days'] as $day => $number ) {
			if ( $day >= $first ) {
				$counted += $number;
			}
		}
		if ( $counts['since'] > 0 && gmdate( 'Y-m-d', $counts['since'] ) < $first ) {
			return array( 'count' => $counted, 'at_least' => false );
		}

		$log    = self::all();
		$since  = $now - WEEK_IN_SECONDS;
		$logged = 0;
		foreach ( $log as $row ) {
			if ( (int) ( $row['ts'] ?? 0 ) >= $since && self::is_tool_call( $row ) ) {
				++$logged;
			}
		}
		$oldest = reset( $log );
		$capped = count( $log ) >= self::MAX_COUNT && (int) ( $oldest['ts'] ?? 0 ) >= $since;

		return array(
			'count'    => max( $counted, $logged ),
			// More counted than logged means the log was cleared or overflowed.
			'at_least' => $capped || $counted > $logged,
		);
	}

	/** The stored counts, with both keys present and typed. */
	private static function counts(): array {
		$raw  = get_option( self::COUNTS_OPTION, array() );
		$raw  = is_array( $raw ) ? $raw : array();
		$days = is_array( $raw['days'] ?? null ) ? $raw['days'] : array();
		return array(
			'since' => (int) ( $raw['since'] ?? 0 ),
			'days'  => array_map( 'intval', array_filter( $days, 'is_numeric' ) ),
		);
	}

	/** All records, oldest first. */
	public static function all(): array {
		$log = get_option( self::OPTION, array() );
		return is_array( $log ) ? $log : array();
	}

	/** Clear the log. The daily counts are kept: they are totals, not entries. */
	public static function clear(): void {
		update_option( self::OPTION, array(), false );
	}
}
