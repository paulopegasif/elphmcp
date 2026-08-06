<?php
/**
 * Agent Project Memory Injector.
 *
 * Hooks into the `elphmcp_discovery_memory` filter seam to inject approved
 * project memory rules and instructions into the AI agent's discovery context.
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
class ELPHMCP_Memory_Injector {

	/**
	 * Bootstraps the injector hooks.
	 */
	public static function init(): void {
		add_filter( 'elphmcp_discovery_memory', array( self::class, 'inject_memory' ) );
	}

	/**
	 * Formats and injects the approved memory entries.
	 *
	 * @param string $context Existing context block.
	 * @return string Updated context block.
	 */
	public static function inject_memory( string $context ): string {
		if ( ! class_exists( 'ELPHMCP_Memory_Module' ) || ! ELPHMCP_Memory_Module::is_enabled() ) {
			return $context;
		}

		$store = ELPHMCP_Memory_Store::instance();
		$items = $store->get_approved_guidance();

		if ( empty( $items ) ) {
			return $context;
		}

		$lines   = array();
		$lines[] = '## Project memory';
		$lines[] = 'These are approved rules, guardrails, facts, and conventions specific to this website. You MUST follow them strictly:';

		foreach ( $items as $item ) {
			$type = get_post_meta( $item->ID, '_elphmcp_memory_type', true );
			$type_prefix = $type ? sprintf( '[%s] ', strtoupper( (string) $type ) ) : '';
			$lines[] = sprintf( '- %s%s', $type_prefix, trim( $item->post_content ) );
		}

		$memory_block = implode( "\n", $lines );

		if ( '' !== $context ) {
			return $context . "\n\n" . $memory_block;
		}

		return $memory_block;
	}
}
