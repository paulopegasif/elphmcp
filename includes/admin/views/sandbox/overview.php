<?php
/**
 * Sandbox overview — the parent Sandbox page.
 *
 * Three flat navigation cards (Blocks / Widgets / PHP Snippets). Each card is a
 * single click target into that pillar's full management screen
 * (?page=elphmcp-widgets&view=blocks|widgets|snippets), with a compact count
 * line and a hover affordance. No gradients.
 *
 * @package ELPHMCP
 * @since   3.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$elphmcp_sb_base_url    = menu_page_url( 'elphmcp-widgets', false );
$elphmcp_sb_upgrade_url = function_exists( 'elphmcp_upgrade_url' ) ? elphmcp_upgrade_url() : '#';

/**
 * Splits a store's list into an [active, draft] count pair.
 *
 * @param array $list Rows each carrying a 'status' key.
 * @return array{0:int,1:int}
 */
$elphmcp_sb_counts = static function ( array $list ): array {
	$active = 0;
	$draft  = 0;
	foreach ( $list as $row ) {
		if ( 'active' === ( $row['status'] ?? '' ) ) {
			++$active;
		} else {
			++$draft;
		}
	}
	return array( $active, $draft );
};

// ----- Blocks (Pro) -----
$elphmcp_sb_blocks_ok = class_exists( 'ELPHMCP_Block_Store' ) && ELPHMCP_Block_Store::user_has_access();
list( $elphmcp_sb_bl_active, $elphmcp_sb_bl_draft ) = $elphmcp_sb_counts(
	$elphmcp_sb_blocks_ok ? ELPHMCP_Block_Store::instance()->list_blocks( 'any' ) : array()
);

// ----- Widgets (Pro) -----
$elphmcp_sb_widgets_ok = class_exists( 'ELPHMCP_Widget_Store' ) && ELPHMCP_Widget_Store::user_has_access();
list( $elphmcp_sb_wd_active, $elphmcp_sb_wd_draft ) = $elphmcp_sb_counts(
	$elphmcp_sb_widgets_ok ? ELPHMCP_Widget_Store::list_widgets( 'any' ) : array()
);

// ----- PHP Snippets (Free, capability-gated) -----
$elphmcp_sb_snip_ok = class_exists( 'ELPHMCP_PHP_Snippet_Store' ) && ELPHMCP_PHP_Snippet_Store::can_edit();
list( $elphmcp_sb_sn_active, $elphmcp_sb_sn_draft ) = $elphmcp_sb_counts(
	class_exists( 'ELPHMCP_PHP_Snippet_Store' ) ? ELPHMCP_PHP_Snippet_Store::list_snippets( 'any' ) : array()
);

$elphmcp_sb_cards = array(
	array(
		'view'        => 'blocks',
		'label'       => __( 'Blocks', 'elphmcp' ),
		'badge'       => 'pro',
		'badge_label' => __( 'PRO', 'elphmcp' ),
		'icon'        => 'dashicons-block-default',
		'ico_mod'     => 'usage',
		'desc'        => __( 'AI-generated custom Gutenberg blocks, compiled from a spec and reviewed here before they go live.', 'elphmcp' ),
		'available'   => $elphmcp_sb_blocks_ok,
		'active'      => $elphmcp_sb_bl_active,
		'draft'       => $elphmcp_sb_bl_draft,
		'note'        => __( 'Requires Pro', 'elphmcp' ),
	),
	array(
		'view'        => 'widgets',
		'label'       => __( 'Widgets', 'elphmcp' ),
		'badge'       => 'pro',
		'badge_label' => __( 'PRO', 'elphmcp' ),
		'icon'        => 'dashicons-screenoptions',
		'ico_mod'     => 'tools',
		'desc'        => __( 'AI-generated custom Elementor widgets, sandboxed and shown in the panel under "Custom (ELPHMCP)".', 'elphmcp' ),
		'available'   => $elphmcp_sb_widgets_ok,
		'active'      => $elphmcp_sb_wd_active,
		'draft'       => $elphmcp_sb_wd_draft,
		'note'        => __( 'Requires Pro', 'elphmcp' ),
	),
	array(
		'view'        => 'snippets',
		'label'       => __( 'PHP Snippets', 'elphmcp' ),
		'badge'       => 'free',
		'badge_label' => __( 'FREE', 'elphmcp' ),
		'icon'        => 'dashicons-editor-code',
		'ico_mod'     => 'sandbox',
		'desc'        => __( 'Small PHP snippets an AI agent can draft, run as a shortcode or on a hook, that stay inactive until you review and activate them.', 'elphmcp' ),
		'available'   => $elphmcp_sb_snip_ok,
		'active'      => $elphmcp_sb_sn_active,
		'draft'       => $elphmcp_sb_sn_draft,
		'note'        => __( 'Needs permission', 'elphmcp' ),
	),
);
?>

<div class="elphmcp-sandbox-overview">
	<h2><?php esc_html_e( 'Sandbox', 'elphmcp' ); ?></h2>
	<p class="description">
		<?php esc_html_e( 'Code your AI agent generated through the MCP tools lives here, isolated under wp-content/elphmcp-sandbox, never in your theme, core, or other plugins.', 'elphmcp' ); ?>
	</p>

	<div class="elphmcp-sandbox-cards">
		<?php foreach ( $elphmcp_sb_cards as $elphmcp_c ) : ?>
			<a class="elphmcp-sb-card" href="<?php echo esc_url( $elphmcp_sb_base_url . '&view=' . $elphmcp_c['view'] ); ?>">
				<span class="elphmcp-sb-card-top">
					<span class="elphmcp-sb-card-ico elphmcp-dash-ucard-ico--<?php echo esc_attr( $elphmcp_c['ico_mod'] ); ?>">
						<span class="dashicons <?php echo esc_attr( $elphmcp_c['icon'] ); ?>" aria-hidden="true"></span>
					</span>
					<span class="elphmcp-sb-card-titles">
						<span class="elphmcp-sb-card-title"><?php echo esc_html( $elphmcp_c['label'] ); ?></span>
						<span class="elementor-mcp-badge elementor-mcp-badge--<?php echo esc_attr( $elphmcp_c['badge'] ); ?>"><?php echo esc_html( $elphmcp_c['badge_label'] ); ?></span>
					</span>
					<span class="elphmcp-sb-card-arrow" aria-hidden="true">&rarr;</span>
				</span>

				<span class="elphmcp-sb-card-desc"><?php echo esc_html( $elphmcp_c['desc'] ); ?></span>

				<span class="elphmcp-sb-card-meta">
					<?php if ( $elphmcp_c['available'] ) : ?>
						<span class="elphmcp-sb-card-meta-active"><?php echo esc_html( number_format_i18n( $elphmcp_c['active'] ) ); ?></span>
						<?php esc_html_e( 'active', 'elphmcp' ); ?>
						<span class="elphmcp-sb-card-dot">&middot;</span>
						<span class="elphmcp-sb-card-meta-draft"><?php echo esc_html( number_format_i18n( $elphmcp_c['draft'] ) ); ?></span>
						<?php esc_html_e( 'drafts', 'elphmcp' ); ?>
					<?php else : ?>
						<span class="elphmcp-sb-card-locked">
							<span class="dashicons dashicons-lock" aria-hidden="true"></span>
							<?php echo esc_html( $elphmcp_c['note'] ); ?>
						</span>
					<?php endif; ?>
				</span>
			</a>
		<?php endforeach; ?>
	</div>
</div>
