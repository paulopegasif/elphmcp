<?php
/**
 * "Not implemented yet" fallback.
 *
 * Shown when a tab is opened whose feature has not landed yet. Upstream used
 * this seam for a Pro upsell; ELPHMCP has no paid tier, so it states plainly that
 * the feature is still being written. Self-contained: core WordPress button
 * classes plus a small scoped style block, so it renders with no extra CSS.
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

<style>
	.elphmcp-unavailable { max-width: 640px; margin: 24px 0; padding: 40px 32px; text-align: center;
		background: #ffffff; border: 1px solid #e5e7eb; border-radius: 10px; }
	.elphmcp-unavailable__badge { display: inline-block; margin-bottom: 16px; padding: 4px 12px;
		font-size: 12px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase;
		color: #4f46e5; background: #eef0fe; border-radius: 999px; }
	.elphmcp-unavailable h2 { margin: 0 0 10px; font-size: 22px; color: #1f2330; }
	.elphmcp-unavailable p { margin: 0 auto 24px; max-width: 480px; color: #6b7280; font-size: 14px; line-height: 1.6; }
	.elphmcp-unavailable .button-hero { background: #4f46e5; border-color: #4f46e5; }
</style>

<div class="elphmcp-unavailable">
	<span class="elphmcp-unavailable__badge"><?php esc_html_e( 'In development', 'elphmcp' ); ?></span>
	<h2>
		<?php
		/* translators: %s: feature name, e.g. "AI Chat". */
		printf( esc_html__( '%s is not available yet', 'elphmcp' ), esc_html( $elphmcp_unavailable_feature ) );
		?>
	</h2>
	<p><?php esc_html_e( 'ELPHMCP is open source and this part is still being written. Nothing here is paywalled — the feature simply does not exist yet. Follow along, or help build it.', 'elphmcp' ); ?></p>
	<a class="button button-primary button-hero" href="https://github.com/paulopegasif/elphmcp" target="_blank" rel="noopener noreferrer">
		<?php esc_html_e( 'View on GitHub', 'elphmcp' ); ?>
	</a>
</div>
