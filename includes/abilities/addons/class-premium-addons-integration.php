<?php
/**
 * Premium Addons for Elementor integration (`premium-` prefix).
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
class ELPHMCP_PremiumAddons_Integration extends ELPHMCP_Addon_Pack_Integration {

	public function id(): string {
		return 'premium-addons';
	}

	public function label(): string {
		return 'Premium Addons for Elementor';
	}

	public function prefix(): string {
		return 'premium-';
	}

	public function is_active(): bool {
		return defined( 'PREMIUM_ADDONS_VERSION' ) || class_exists( 'PremiumAddons' ) || defined( 'PREMIUM_PRO_ADDONS_VERSION' );
	}
}
