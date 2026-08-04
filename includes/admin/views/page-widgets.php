<?php
/**
 * Sandbox tab — thin view=-routed dispatcher.
 *
 * The Sandbox parent page (?page=aria-widgets) shows a 3-card overview
 * (Blocks | Widgets | PHP Snippets); each pillar's full management UI lives
 * in its own view file under includes/admin/views/sandbox/ and is reached
 * via ?page=aria-widgets&view=blocks|widgets|snippets. Those views are
 * intentionally hidden from the wp-admin menu (no submenu entries), routed
 * only through this file.
 *
 * @package Aria
 * @since   3.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$aria_view = Aria_Admin::sandbox_view();
$aria_map  = array(
	'overview' => 'sandbox/overview.php',
	'blocks'   => 'sandbox/blocks.php',
	'widgets'  => 'sandbox/widgets.php',
	'snippets' => 'sandbox/snippets.php',
);
$aria_file = ARIA_DIR . 'includes/admin/views/' . ( $aria_map[ $aria_view ] ?? $aria_map['overview'] );

if ( file_exists( $aria_file ) ) {
	include $aria_file;
} else {
	// Graceful fallback (e.g. blocks.php not yet shipped) — show the overview.
	include ARIA_DIR . 'includes/admin/views/' . $aria_map['overview'];
}
