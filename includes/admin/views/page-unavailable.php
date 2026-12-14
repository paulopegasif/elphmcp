<?php
/**
 * "Not implemented yet" fallback.
 *
 * Shown when a tab is opened whose feature has not landed yet. Upstream used
 * this seam for a Pro upsell; ELPHMCP has no paid tier, so it states plainly that
 * the feature is still being written. Uses the shared elph-* components.
 *
 * Expects: $elphmcp_unavailable_feature (string) — the feature name to headline.
 *
 * @package ELPHMCP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$elphmcp_unavailable_feature = isset( $elphmcp_unavailable_feature )
	? (string) $elphmcp_unavailable_feature
	: __( 'This feature', 'elphmcp' );
?>

<div class="elph-empty elphmcp-unavailable">
	<span class="elph-pill elph-pill--info"><?php esc_html_e( 'In development', 'elphmcp' ); ?></span>
	<h3>
		<?php
		/* translators: %s: feature name, e.g. "AI Chat". */
		printf( esc_html__( '%s is not available yet', 'elphmcp' ), esc_html( $elphmcp_unavailable_feature ) );
		?>
	</h3>
	<p><?php esc_html_e( 'This part of ELPHMCP is still being written. Progress is public in the repository.', 'elphmcp' ); ?></p>
	<a class="elph-btn elph-btn--secondary" href="https://github.com/paulopegasif/elphmcp" target="_blank" rel="noopener noreferrer">
		<?php esc_html_e( 'View on GitHub', 'elphmcp' ); ?>
	</a>
</div>
