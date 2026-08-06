<?php
/**
 * Essential Addons for Elementor integration (`eael-` prefix).
 *
 * @package ELPHMCP
 * @since   3.6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @since 3.6.0
 */
class ELPHMCP_EssentialAddons_Integration extends ELPHMCP_Addon_Pack_Integration {

	public function id(): string {
		return 'essential-addons';
	}

	public function label(): string {
		return 'Essential Addons for Elementor';
	}

	public function prefix(): string {
		return 'eael-';
	}

	public function is_active(): bool {
		return defined( 'EAEL_PLUGIN_VERSION' ) || class_exists( 'Essential_Addons_Elementor' ) || defined( 'EAEL_PRO_PLUGIN_VERSION' );
	}
}
