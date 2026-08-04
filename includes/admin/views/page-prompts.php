<?php
/**
 * Prompts tab view for the MCP Tools for Elementor admin settings page.
 *
 * Free section: 5 bundled sample prompts.
 * Premium section: 50+ categorized prompts fetched from the Aria Pro
 * server when a valid license is active.
 *
 * @package Aria
 * @since   1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sample prompt metadata: filename (without .md) => title, industry tag, description.
 */
$aria_prompt_meta = array(
	'LOCAL_BUSINESS'          => array(
		'title'       => __( 'Local Business', 'aria' ),
		'industry'    => __( 'General', 'aria' ),
		'description' => __( 'Multi-purpose small business landing page with hero, services, testimonials, and contact section.', 'aria' ),
	),
	'DENTAL_CLINIC'           => array(
		'title'       => __( 'Dental Clinic', 'aria' ),
		'industry'    => __( 'Health & Wellness', 'aria' ),
		'description' => __( 'Professional dental practice with services grid, team profiles, insurance info, and appointment booking.', 'aria' ),
	),
	'WEB_DEVELOPER_PORTFOLIO' => array(
		'title'       => __( 'Web Developer Portfolio', 'aria' ),
		'industry'    => __( 'Professional Services', 'aria' ),
		'description' => __( 'Developer portfolio with project showcase, tech stack, GitHub stats, and contact form.', 'aria' ),
	),
	'HAIR_SALON'              => array(
		'title'       => __( 'Hair Salon', 'aria' ),
		'industry'    => __( 'Lifestyle', 'aria' ),
		'description' => __( 'Stylish salon page with services menu, stylist profiles, gallery, and online booking.', 'aria' ),
	),
	'CAR_WASH'                => array(
		'title'       => __( 'Car Wash', 'aria' ),
		'industry'    => __( 'Lifestyle', 'aria' ),
		'description' => __( 'Car wash site with wash packages, add-on services, membership plans, and booking form.', 'aria' ),
	),
);

$aria_prompts_dir = ARIA_DIR . 'prompts/';

$aria_has_pro    = class_exists( 'Aria_Pro_Prompts' ) && Aria_Pro_Prompts::user_has_access();
$aria_pro_bundle = null;
$aria_pro_error  = null;
if ( $aria_has_pro ) {
	$aria_pro_result = Aria_Pro_Prompts::get_bundle();
	if ( is_wp_error( $aria_pro_result ) ) {
		$aria_pro_error = $aria_pro_result->get_error_message();
	} else {
		$aria_pro_bundle = $aria_pro_result;
	}
}

$aria_upgrade_url = aria_upgrade_url();

// Legacy (v1) prompt archive: bundled with premium builds only, and streamed
// through a capability + nonce + license gated admin-post handler.
$aria_v1_available = class_exists( 'Aria_Pro_Prompts' )
	&& method_exists( 'Aria_Pro_Prompts', 'v1_zip_available' )
	&& Aria_Pro_Prompts::v1_zip_available();
$aria_v1_url       = $aria_v1_available ? Aria_Pro_Prompts::v1_download_url() : '';
?>

<div class="elementor-mcp-prompts">

	<?php // -------------------------------------------------------------------
	// One-time notice for users arriving from an older version: the prompt
	// library was rewritten, so the cards below look different than before.
	// ------------------------------------------------------------------- ?>

	<?php if ( ! Aria_Admin::prompts_notice_dismissed() ) : ?>
		<div class="elementor-mcp-prompts-whatsnew">
			<div class="elementor-mcp-prompts-whatsnew-body">
				<h3><?php esc_html_e( 'The prompts have been rewritten', 'aria' ); ?></h3>
				<p>
					<?php esc_html_e( 'Prompts no longer dictate a fixed, section-by-section layout. Each one now gives the AI a style guide, a design direction, the exact content, and hard standards, accessibility, real photography, consistent SVG icons, and a working contact form, then lets it design the page. Expect noticeably better, more distinctive results.', 'aria' ); ?>
				</p>
				<p>
					<?php esc_html_e( 'They also work with any page builder: change the first line of a prompt from Elementor to Gutenberg, Bricks, or plain HTML/CSS, and the rest still applies.', 'aria' ); ?>
					<?php if ( $aria_v1_available ) : ?>
						<?php esc_html_e( 'Prefer the originals? Download the v1 prompts using the button below.', 'aria' ); ?>
					<?php endif; ?>
				</p>
			</div>
			<a
				href="<?php echo esc_url( Aria_Admin::prompts_notice_dismiss_url() ); ?>"
				class="elementor-mcp-prompts-whatsnew-dismiss"
				aria-label="<?php esc_attr_e( 'Dismiss this notice', 'aria' ); ?>"
			>
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</a>
		</div>
	<?php endif; ?>

	<?php
	// Hide the bundled sample-prompts section when the user has Pro AND the
	// premium bundle loaded successfully — the 5 samples are a subset of the
	// 50+ premium prompts, so showing both is duplication. Free users (and
	// Pro users hitting a fetch error) still get the samples.
	$aria_show_samples = ! ( $aria_has_pro && is_array( $aria_pro_bundle ) );
	?>

	<?php if ( $aria_show_samples ) : ?>
		<div class="elementor-mcp-prompts-intro">
			<h2><?php esc_html_e( 'Sample Prompts', 'aria' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Ready-to-use landing page blueprints for AI agents. Copy any prompt below and paste it into your AI client (Claude, Cursor, etc.), it will automatically build a complete Elementor page using MCP tools.', 'aria' ); ?>
			</p>
		</div>

		<div class="elementor-mcp-prompts-grid">
			<?php foreach ( $aria_prompt_meta as $aria_slug => $aria_meta ) :
				$aria_file_path = $aria_prompts_dir . $aria_slug . '.md';
				if ( ! file_exists( $aria_file_path ) ) {
					continue;
				}
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading local plugin file.
				$aria_content = file_get_contents( $aria_file_path );
				$aria_copy_id = 'elementor-mcp-prompt-' . sanitize_title( $aria_slug );
			?>
				<div class="elementor-mcp-prompt-card">
					<div class="elementor-mcp-prompt-header">
						<h3 class="elementor-mcp-prompt-title"><?php echo esc_html( $aria_meta['title'] ); ?></h3>
						<span class="elementor-mcp-prompt-tag"><?php echo esc_html( $aria_meta['industry'] ); ?></span>
					</div>
					<p class="elementor-mcp-prompt-desc"><?php echo esc_html( $aria_meta['description'] ); ?></p>
					<div class="elementor-mcp-prompt-actions">
						<button type="button" class="button elementor-mcp-copy-btn" data-target="<?php echo esc_attr( $aria_copy_id ); ?>">
							<svg viewBox="0 0 20 20" width="14" height="14" xmlns="http://www.w3.org/2000/svg"><path d="M8 3a1 1 0 011-1h2a1 1 0 110 2H9a1 1 0 01-1-1z"/><path d="M6 3a2 2 0 00-2 2v11a2 2 0 002 2h8a2 2 0 002-2V5a2 2 0 00-2-2 3 3 0 01-3 3H9a3 3 0 01-3-3z"/></svg>
						<?php esc_html_e( 'Copy Prompt', 'aria' ); ?>
						</button>
					</div>
					<textarea id="<?php echo esc_attr( $aria_copy_id ); ?>" class="elementor-mcp-copy-source"><?php echo esc_textarea( $aria_content ); ?></textarea>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php // -------------------------------------------------------------------
	// Premium prompts library.
	// ------------------------------------------------------------------- ?>

	<?php if ( $aria_has_pro && is_array( $aria_pro_bundle ) ) : ?>

		<div class="elementor-mcp-pro-prompts">
			<div class="elementor-mcp-pro-prompts-header">
				<div class="elementor-mcp-pro-prompts-heading">
					<h2>
						<?php esc_html_e( 'Premium Prompts Library', 'aria' ); ?>
						<span class="elementor-mcp-badge elementor-mcp-badge--pro">PRO</span>
					</h2>
					<p class="description">
						<?php
						$aria_total = 0;
						foreach ( $aria_pro_bundle['categories'] as $aria_cat ) {
							$aria_total += is_array( $aria_cat['prompts'] ?? null ) ? count( $aria_cat['prompts'] ) : 0;
						}
						printf(
							/* translators: %1$d: prompts, %2$d: categories */
							esc_html__( '%1$d prompts across %2$d categories. Updated automatically.', 'aria' ),
							(int) $aria_total,
							(int) count( $aria_pro_bundle['categories'] )
						);
						?>
						<?php if ( ! empty( $aria_pro_bundle['fetched_at'] ) ) : ?>
							<span class="elementor-mcp-pro-prompts-meta">
								<?php
								printf(
									/* translators: %s: human-readable time since last sync */
									esc_html__( 'Last synced %s ago.', 'aria' ),
									esc_html( human_time_diff( (int) $aria_pro_bundle['fetched_at'], time() ) )
								);
								?>
							</span>
						<?php endif; ?>
					</p>
				</div>
				<div class="elementor-mcp-pro-prompts-actions">
					<?php if ( $aria_v1_available ) : ?>
						<a
							href="<?php echo esc_url( $aria_v1_url ); ?>"
							class="button elementor-mcp-legacy-btn"
							title="<?php esc_attr_e( 'The original prompts, which prescribe an explicit section-by-section Elementor layout.', 'aria' ); ?>"
						>
							<span class="dashicons dashicons-download" aria-hidden="true"></span>
							<?php esc_html_e( 'Download v1 Prompts', 'aria' ); ?>
						</a>
					<?php endif; ?>
					<button
						type="button"
						class="button elementor-mcp-pro-sync-btn"
						data-nonce="<?php echo esc_attr( wp_create_nonce( 'aria_sync_pro_prompts' ) ); ?>"
					>
						<span class="dashicons dashicons-update" aria-hidden="true"></span>
						<?php esc_html_e( 'Sync Library', 'aria' ); ?>
					</button>
				</div>
			</div>

			<div class="elementor-mcp-pro-filters" role="tablist" aria-label="<?php esc_attr_e( 'Filter by category', 'aria' ); ?>">
				<button type="button" class="elementor-mcp-pro-filter is-active" data-category="all">
					<?php esc_html_e( 'All', 'aria' ); ?>
					<span class="elementor-mcp-pro-filter-count"><?php echo (int) $aria_total; ?></span>
				</button>
				<?php foreach ( $aria_pro_bundle['categories'] as $aria_cat ) :
					$aria_cat_slug  = isset( $aria_cat['slug'] ) ? sanitize_key( $aria_cat['slug'] ) : '';
					$aria_cat_label = isset( $aria_cat['label'] ) ? (string) $aria_cat['label'] : '';
					$aria_cat_count = is_array( $aria_cat['prompts'] ?? null ) ? count( $aria_cat['prompts'] ) : 0;
					if ( '' === $aria_cat_slug || '' === $aria_cat_label ) {
						continue;
					}
				?>
					<button type="button" class="elementor-mcp-pro-filter" data-category="<?php echo esc_attr( $aria_cat_slug ); ?>">
						<?php echo esc_html( $aria_cat_label ); ?>
						<span class="elementor-mcp-pro-filter-count"><?php echo (int) $aria_cat_count; ?></span>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="elementor-mcp-prompts-grid elementor-mcp-pro-prompts-grid">
				<?php foreach ( $aria_pro_bundle['categories'] as $aria_cat ) :
					$aria_cat_slug  = isset( $aria_cat['slug'] ) ? sanitize_key( $aria_cat['slug'] ) : '';
					$aria_cat_label = isset( $aria_cat['label'] ) ? (string) $aria_cat['label'] : '';
					if ( '' === $aria_cat_slug || empty( $aria_cat['prompts'] ) ) {
						continue;
					}
					foreach ( $aria_cat['prompts'] as $aria_prompt ) :
						$aria_p_slug    = isset( $aria_prompt['slug'] ) ? sanitize_key( $aria_prompt['slug'] ) : '';
						$aria_p_title   = isset( $aria_prompt['title'] ) ? (string) $aria_prompt['title'] : '';
						$aria_p_desc    = isset( $aria_prompt['description'] ) ? (string) $aria_prompt['description'] : '';
						$aria_p_content = isset( $aria_prompt['content'] ) ? (string) $aria_prompt['content'] : '';
						if ( '' === $aria_p_slug || '' === $aria_p_content ) {
							continue;
						}
						$aria_copy_id = 'elementor-mcp-pro-prompt-' . $aria_cat_slug . '-' . $aria_p_slug;
					?>
						<div class="elementor-mcp-prompt-card elementor-mcp-pro-prompt-card" data-category="<?php echo esc_attr( $aria_cat_slug ); ?>" data-prompt-slug="<?php echo esc_attr( $aria_p_slug ); ?>">
							<div class="elementor-mcp-prompt-header">
								<h3 class="elementor-mcp-prompt-title"><?php echo esc_html( $aria_p_title ); ?></h3>
								<span class="elementor-mcp-prompt-tag"><?php echo esc_html( $aria_cat_label ); ?></span>
							</div>
							<p class="elementor-mcp-prompt-desc"><?php echo esc_html( $aria_p_desc ); ?></p>
							<div class="elementor-mcp-prompt-actions">
								<button type="button" class="button elementor-mcp-copy-btn" data-target="<?php echo esc_attr( $aria_copy_id ); ?>">
									<svg viewBox="0 0 20 20" width="14" height="14" xmlns="http://www.w3.org/2000/svg"><path d="M8 3a1 1 0 011-1h2a1 1 0 110 2H9a1 1 0 01-1-1z"/><path d="M6 3a2 2 0 00-2 2v11a2 2 0 002 2h8a2 2 0 002-2V5a2 2 0 00-2-2 3 3 0 01-3 3H9a3 3 0 01-3-3z"/></svg>
									<?php esc_html_e( 'Copy Prompt', 'aria' ); ?>
								</button>
							</div>
							<textarea id="<?php echo esc_attr( $aria_copy_id ); ?>" class="elementor-mcp-copy-source"><?php echo esc_textarea( $aria_p_content ); ?></textarea>
						</div>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</div>
		</div>

	<?php elseif ( $aria_has_pro && $aria_pro_error ) : ?>

		<div class="elementor-mcp-pro-prompts">
			<div class="notice notice-warning inline">
				<p>
					<?php echo esc_html( $aria_pro_error ); ?>
				</p>
				<p class="elementor-mcp-pro-prompts-actions">
					<button
						type="button"
						class="button elementor-mcp-pro-sync-btn"
						data-nonce="<?php echo esc_attr( wp_create_nonce( 'aria_sync_pro_prompts' ) ); ?>"
					>
						<?php esc_html_e( 'Retry Sync', 'aria' ); ?>
					</button>
					<?php if ( $aria_v1_available ) : ?>
						<a href="<?php echo esc_url( $aria_v1_url ); ?>" class="button elementor-mcp-legacy-btn">
							<span class="dashicons dashicons-download" aria-hidden="true"></span>
							<?php esc_html_e( 'Download v1 Prompts', 'aria' ); ?>
						</a>
					<?php endif; ?>
				</p>
			</div>
		</div>

	<?php else : ?>

		<div class="elementor-mcp-prompts-cta">
			<div class="elementor-mcp-prompts-cta-content">
				<h3><?php esc_html_e( 'Unlock 50+ Premium Prompts', 'aria' ); ?></h3>
				<p><?php esc_html_e( 'Industry-specific landing page blueprints across 10 categories, restaurants, dental clinics, law firms, photographers, wedding venues, and more. Auto-synced to your site when you upgrade.', 'aria' ); ?></p>
				<a href="<?php echo esc_url( $aria_upgrade_url ); ?>" class="button button-primary elementor-mcp-prompts-cta-btn" target="_blank" rel="noopener noreferrer">
					<svg viewBox="0 0 20 20" width="16" height="16" xmlns="http://www.w3.org/2000/svg"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
					<?php esc_html_e( 'Upgrade to Pro', 'aria' ); ?>
				</a>
			</div>
		</div>

	<?php endif; ?>

</div>
