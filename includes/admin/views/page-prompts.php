<?php
/**
 * Prompts tab view for the MCP Tools for Elementor admin settings page.
 *
 * Renders the bundled sample prompts from prompts/*.md.
 *
 * @package ELPHMCP
 * @since   1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sample prompt metadata: filename (without .md) => title, industry tag, description.
 */
$elphmcp_prompt_meta = array(
	'LOCAL_BUSINESS'          => array(
		'title'       => __( 'Local Business', 'elphmcp' ),
		'industry'    => __( 'General', 'elphmcp' ),
		'description' => __( 'Multi-purpose small business landing page with hero, services, testimonials, and contact section.', 'elphmcp' ),
	),
	'DENTAL_CLINIC'           => array(
		'title'       => __( 'Dental Clinic', 'elphmcp' ),
		'industry'    => __( 'Health & Wellness', 'elphmcp' ),
		'description' => __( 'Professional dental practice with services grid, team profiles, insurance info, and appointment booking.', 'elphmcp' ),
	),
	'WEB_DEVELOPER_PORTFOLIO' => array(
		'title'       => __( 'Web Developer Portfolio', 'elphmcp' ),
		'industry'    => __( 'Professional Services', 'elphmcp' ),
		'description' => __( 'Developer portfolio with project showcase, tech stack, GitHub stats, and contact form.', 'elphmcp' ),
	),
	'HAIR_SALON'              => array(
		'title'       => __( 'Hair Salon', 'elphmcp' ),
		'industry'    => __( 'Lifestyle', 'elphmcp' ),
		'description' => __( 'Stylish salon page with services menu, stylist profiles, gallery, and online booking.', 'elphmcp' ),
	),
	'CAR_WASH'                => array(
		'title'       => __( 'Car Wash', 'elphmcp' ),
		'industry'    => __( 'Lifestyle', 'elphmcp' ),
		'description' => __( 'Car wash site with wash packages, add-on services, membership plans, and booking form.', 'elphmcp' ),
	),
);

$elphmcp_prompts_dir = ELPHMCP_DIR . 'prompts/';
?>

<div class="elementor-mcp-prompts">

	<?php // -------------------------------------------------------------------
	// One-time notice for users arriving from an older version: the prompt
	// library was rewritten, so the cards below look different than before.
	// ------------------------------------------------------------------- ?>

	<?php if ( ! ELPHMCP_Admin::prompts_notice_dismissed() ) : ?>
		<div class="elementor-mcp-prompts-whatsnew">
			<div class="elementor-mcp-prompts-whatsnew-body">
				<h3><?php esc_html_e( 'The prompts have been rewritten', 'elphmcp' ); ?></h3>
				<p>
					<?php esc_html_e( 'Prompts no longer dictate a fixed, section-by-section layout. Each one now gives the AI a style guide, a design direction, the exact content, and hard standards, accessibility, real photography, consistent SVG icons, and a working contact form, then lets it design the page. Expect noticeably better, more distinctive results.', 'elphmcp' ); ?>
				</p>
				<p>
					<?php esc_html_e( 'They also work with any page builder: change the first line of a prompt from Elementor to Gutenberg, Bricks, or plain HTML/CSS, and the rest still applies.', 'elphmcp' ); ?>
				</p>
			</div>
			<a
				href="<?php echo esc_url( ELPHMCP_Admin::prompts_notice_dismiss_url() ); ?>"
				class="elementor-mcp-prompts-whatsnew-dismiss"
				aria-label="<?php esc_attr_e( 'Dismiss this notice', 'elphmcp' ); ?>"
			>
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</a>
		</div>
	<?php endif; ?>

	<div class="elementor-mcp-prompts-intro">
		<h2><?php esc_html_e( 'Sample Prompts', 'elphmcp' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Ready-to-use landing page blueprints for AI agents. Copy any prompt below and paste it into your AI client (Claude, Cursor, etc.), it will automatically build a complete Elementor page using MCP tools.', 'elphmcp' ); ?>
		</p>
	</div>

	<div class="elementor-mcp-prompts-grid">
		<?php foreach ( $elphmcp_prompt_meta as $elphmcp_slug => $elphmcp_meta ) :
			$elphmcp_file_path = $elphmcp_prompts_dir . $elphmcp_slug . '.md';
			if ( ! file_exists( $elphmcp_file_path ) ) {
				continue;
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading local plugin file.
			$elphmcp_content = file_get_contents( $elphmcp_file_path );
			$elphmcp_copy_id = 'elementor-mcp-prompt-' . sanitize_title( $elphmcp_slug );
		?>
			<div class="elementor-mcp-prompt-card">
				<div class="elementor-mcp-prompt-header">
					<h3 class="elementor-mcp-prompt-title"><?php echo esc_html( $elphmcp_meta['title'] ); ?></h3>
					<span class="elementor-mcp-prompt-tag"><?php echo esc_html( $elphmcp_meta['industry'] ); ?></span>
				</div>
				<p class="elementor-mcp-prompt-desc"><?php echo esc_html( $elphmcp_meta['description'] ); ?></p>
				<div class="elementor-mcp-prompt-actions">
					<button type="button" class="button elementor-mcp-copy-btn" data-target="<?php echo esc_attr( $elphmcp_copy_id ); ?>">
						<svg viewBox="0 0 20 20" width="14" height="14" xmlns="http://www.w3.org/2000/svg"><path d="M8 3a1 1 0 011-1h2a1 1 0 110 2H9a1 1 0 01-1-1z"/><path d="M6 3a2 2 0 00-2 2v11a2 2 0 002 2h8a2 2 0 002-2V5a2 2 0 00-2-2 3 3 0 01-3 3H9a3 3 0 01-3-3z"/></svg>
					<?php esc_html_e( 'Copy Prompt', 'elphmcp' ); ?>
					</button>
				</div>
				<textarea id="<?php echo esc_attr( $elphmcp_copy_id ); ?>" class="elementor-mcp-copy-source"><?php echo esc_textarea( $elphmcp_content ); ?></textarea>
			</div>
		<?php endforeach; ?>
	</div>

</div>
