<?php
/**
 * Uninstall cleanup.
 *
 * Upstream routed this through Freemius's `after_uninstall` action because
 * Freemius rejects builds containing an uninstall.php. With Freemius gone we
 * use the standard WordPress uninstall hook instead.
 *
 * @package Aria
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-uninstaller.php';

if ( class_exists( 'Aria_Uninstaller' ) ) {
	Aria_Uninstaller::run();
}
