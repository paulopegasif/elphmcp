<?php
/**
 * Sandbox overview — the parent Sandbox page.
 *
 * Three flat navigation cards (Blocks / Widgets / PHP Snippets). Each card is a
 * single click target into that pillar's full management screen
 * (?page=aria-widgets&view=blocks|widgets|snippets), with a compact count
 * line and a hover affordance. No gradients.
 *
 * @package Aria
 * @since   3.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$aria_sb_base_url    = menu_page_url( 'aria-widgets', false );
$aria_sb_upgrade_url = function_exists( 'aria_upgrade_url' ) ? aria_upgrade_url() : '#';

/**
 * Splits a store's list into an [active, draft] count pair.
 *
 * @param array $list Rows each carrying a 'status' key.
 * @return array{0:int,1:int}
 */
$aria_sb_counts = static function ( array $list ): array {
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
$aria_sb_blocks_ok = class_exists( 'Aria_Block_Store' ) && Aria_Block_Store::user_has_access();
list( $aria_sb_bl_active, $aria_sb_bl_draft ) = $aria_sb_counts(
	$aria_sb_blocks_ok ? Aria_Block_Store::instance()->list_blocks( 'any' ) : array()
);

// ----- Widgets (Pro) -----
$aria_sb_widgets_ok = class_exists( 'Aria_Widget_Store' ) && Aria_Widget_Store::user_has_access();
list( $aria_sb_wd_active, $aria_sb_wd_draft ) = $aria_sb_counts(
	$aria_sb_widgets_ok ? Aria_Widget_Store::list_widgets( 'any' ) : array()
);

// ----- PHP Snippets (Free, capability-gated) -----
$aria_sb_snip_ok = class_exists( 'Aria_PHP_Snippet_Store' ) && Aria_PHP_Snippet_Store::can_edit();
list( $aria_sb_sn_active, $aria_sb_sn_draft ) = $aria_sb_counts(
	class_exists( 'Aria_PHP_Snippet_Store' ) ? Aria_PHP_Snippet_Store::list_snippets( 'any' ) : array()
);

$aria_sb_cards = array(
	array(
		'view'        => 'blocks',
		'label'       => __( 'Blocks', 'aria' ),
		'badge'       => 'pro',
		'badge_label' => __( 'PRO', 'aria' ),
		'icon'        => 'dashicons-block-default',
		'ico_mod'     => 'usage',
		'desc'        => __( 'AI-generated custom Gutenberg blocks, compiled from a spec and reviewed here before they go live.', 'aria' ),
		'available'   => $aria_sb_blocks_ok,
		'active'      => $aria_sb_bl_active,
		'draft'       => $aria_sb_bl_draft,
		'note'        => __( 'Requires Pro', 'aria' ),
	),
	array(
		'view'        => 'widgets',
		'label'       => __( 'Widgets', 'aria' ),
		'badge'       => 'pro',
		'badge_label' => __( 'PRO', 'aria' ),
		'icon'        => 'dashicons-screenoptions',
		'ico_mod'     => 'tools',
		'desc'        => __( 'AI-generated custom Elementor widgets, sandboxed and shown in the panel under "Custom (Aria)".', 'aria' ),
		'available'   => $aria_sb_widgets_ok,
		'active'      => $aria_sb_wd_active,
		'draft'       => $aria_sb_wd_draft,
		'note'        => __( 'Requires Pro', 'aria' ),
	),
	array(
		'view'        => 'snippets',
		'label'       => __( 'PHP Snippets', 'aria' ),
		'badge'       => 'free',
		'badge_label' => __( 'FREE', 'aria' ),
		'icon'        => 'dashicons-editor-code',
		'ico_mod'     => 'sandbox',
		'desc'        => __( 'Small PHP snippets an AI agent can draft, run as a shortcode or on a hook, that stay inactive until you review and activate them.', 'aria' ),
		'available'   => $aria_sb_snip_ok,
		'active'      => $aria_sb_sn_active,
		'draft'       => $aria_sb_sn_draft,
		'note'        => __( 'Needs permission', 'aria' ),
	),
);
?>

<div class="aria-sandbox-overview">
	<h2><?php esc_html_e( 'Sandbox', 'aria' ); ?></h2>
	<p class="description">
		<?php esc_html_e( 'Code your AI agent generated through the MCP tools lives here, isolated under wp-content/aria-sandbox, never in your theme, core, or other plugins.', 'aria' ); ?>
	</p>

	<div class="aria-sandbox-cards">
		<?php foreach ( $aria_sb_cards as $aria_c ) : ?>
			<a class="aria-sb-card" href="<?php echo esc_url( $aria_sb_base_url . '&view=' . $aria_c['view'] ); ?>">
				<span class="aria-sb-card-top">
					<span class="aria-sb-card-ico aria-dash-ucard-ico--<?php echo esc_attr( $aria_c['ico_mod'] ); ?>">
						<span class="dashicons <?php echo esc_attr( $aria_c['icon'] ); ?>" aria-hidden="true"></span>
					</span>
					<span class="aria-sb-card-titles">
						<span class="aria-sb-card-title"><?php echo esc_html( $aria_c['label'] ); ?></span>
						<span class="elementor-mcp-badge elementor-mcp-badge--<?php echo esc_attr( $aria_c['badge'] ); ?>"><?php echo esc_html( $aria_c['badge_label'] ); ?></span>
					</span>
					<span class="aria-sb-card-arrow" aria-hidden="true">&rarr;</span>
				</span>

				<span class="aria-sb-card-desc"><?php echo esc_html( $aria_c['desc'] ); ?></span>

				<span class="aria-sb-card-meta">
					<?php if ( $aria_c['available'] ) : ?>
						<span class="aria-sb-card-meta-active"><?php echo esc_html( number_format_i18n( $aria_c['active'] ) ); ?></span>
						<?php esc_html_e( 'active', 'aria' ); ?>
						<span class="aria-sb-card-dot">&middot;</span>
						<span class="aria-sb-card-meta-draft"><?php echo esc_html( number_format_i18n( $aria_c['draft'] ) ); ?></span>
						<?php esc_html_e( 'drafts', 'aria' ); ?>
					<?php else : ?>
						<span class="aria-sb-card-locked">
							<span class="dashicons dashicons-lock" aria-hidden="true"></span>
							<?php echo esc_html( $aria_c['note'] ); ?>
						</span>
					<?php endif; ?>
				</span>
			</a>
		<?php endforeach; ?>
	</div>
</div>
