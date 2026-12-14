<?php
/**
 * Uninstall cleanup.
 *
 * Upstream routed this through Freemius's `after_uninstall` action because
 * Freemius rejects builds containing an uninstall.php. With Freemius gone we
 * use the standard WordPress uninstall hook instead.
 *
 * @package ELPHMCP
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Summary of the last visual check (ELPHMCP_Visual_Last_Check::OPTION).
delete_option( 'elphmcp_visual_last_check' );
// Daily MCP call counts (ELPHMCP_MCP_Request_Log::COUNTS_OPTION).
delete_option( 'elphmcp_mcp_call_counts' );

require_once __DIR__ . '/includes/class-uninstaller.php';

if ( class_exists( 'ELPHMCP_Uninstaller' ) ) {
	ELPHMCP_Uninstaller::run();
}
