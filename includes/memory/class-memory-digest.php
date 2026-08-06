<?php
/**
 * Agent Project Memory Digest.
 *
 * Compiles a factual rollup digest of recent changes from the change ledger
 * (ELPHMCP_Change_Log) to seed session summaries.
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
class ELPHMCP_Memory_Digest {

	/**
	 * Generates a structured markdown list of changes since a given timestamp.
	 *
	 * @param int $since Timestamp.
	 * @return string Markdown list of change summaries.
	 */
	public static function generate_change_rollup( int $since ): string {
		if ( ! class_exists( 'ELPHMCP_Change_Log' ) ) {
			return __( 'Change ledger is not available.', 'elphmcp' );
		}

		$entries = ELPHMCP_Change_Log::all();
		$rollup  = array();

		foreach ( $entries as $e ) {
			$ts = (int) ( $e['ts'] ?? 0 );
			if ( $ts >= $since ) {
				$domain  = (string) ( $e['domain'] ?? '' );
				$action  = (string) ( $e['action'] ?? '' );
				$target  = (string) ( $e['target'] ?? '' );
				$summary = (string) ( $e['summary'] ?? '' );

				$key = sprintf( '%s:%s:%s', $domain, $action, $target );
				if ( ! isset( $rollup[ $key ] ) ) {
					$rollup[ $key ] = array(
						'domain'  => $domain,
						'action'  => $action,
						'target'  => $target,
						'summary' => $summary,
						'count'   => 0,
					);
				}
				$rollup[ $key ]['count']++;
			}
		}

		if ( empty( $rollup ) ) {
			return __( 'No changes recorded in this window.', 'elphmcp' );
		}

		$lines = array();
		foreach ( $rollup as $item ) {
			$count_str = $item['count'] > 1 ? sprintf( ' (%d times)', $item['count'] ) : '';
			$lines[]   = sprintf(
				'- [%s] %s: %s%s',
				strtoupper( $item['domain'] ),
				$item['summary'] ?: $item['action'],
				$item['target'],
				$count_str
			);
		}

		return implode( "\n", $lines );
	}
}
