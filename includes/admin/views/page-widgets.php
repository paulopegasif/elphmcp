<?php
/**
 * Sandbox tab — thin view=-routed dispatcher.
 *
 * The Sandbox parent page (?page=elphmcp-widgets) shows a 3-card overview
 * (Blocks | Widgets | PHP Snippets); each pillar's full management UI lives
 * in its own view file under includes/admin/views/sandbox/ and is reached
 * via ?page=elphmcp-widgets&view=blocks|widgets|snippets. Those views are
 * intentionally hidden from the wp-admin menu (no submenu entries), routed
 * only through this file.
 *
 * @package ELPHMCP
 * @since   3.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$elphmcp_view = ELPHMCP_Admin::sandbox_view();
$elphmcp_map  = array(
	'overview' => 'sandbox/overview.php',
	'blocks'   => 'sandbox/blocks.php',
	'widgets'  => 'sandbox/widgets.php',
	'snippets' => 'sandbox/snippets.php',
);
$elphmcp_file = ELPHMCP_DIR . 'includes/admin/views/' . ( $elphmcp_map[ $elphmcp_view ] ?? $elphmcp_map['overview'] );

if ( file_exists( $elphmcp_file ) ) {
	include $elphmcp_file;
} else {
	// Graceful fallback (e.g. blocks.php not yet shipped) — show the overview.
	include ELPHMCP_DIR . 'includes/admin/views/' . $elphmcp_map['overview'];
}
