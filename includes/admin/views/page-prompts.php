<?php
/**
 * Prompts tab view for the MCP Tools for Elementor admin settings page.
 *
 * Free section: 5 bundled sample prompts.
 * Premium section: 50+ categorized prompts fetched from the ELPHMCP Pro
 * server when a valid license is active.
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

$elphmcp_has_pro    = class_exists( 'ELPHMCP_Pro_Prompts' ) && ELPHMCP_Pro_Prompts::user_has_access();
$elphmcp_pro_bundle = null;
$elphmcp_pro_error  = null;
if ( $elphmcp_has_pro ) {
	$elphmcp_pro_result = ELPHMCP_Pro_Prompts::get_bundle();
	if ( is_wp_error( $elphmcp_pro_result ) ) {
		$elphmcp_pro_error = $elphmcp_pro_result->get_error_message();
	} else {
		$elphmcp_pro_bundle = $elphmcp_pro_result;
	}
}

$elphmcp_upgrade_url = elphmcp_upgrade_url();

// Legacy (v1) prompt archive: bundled with premium builds only, and streamed
// through a capability + nonce + license gated admin-post handler.
$elphmcp_v1_available = class_exists( 'ELPHMCP_Pro_Prompts' )
	&& method_exists( 'ELPHMCP_Pro_Prompts', 'v1_zip_available' )
	&& ELPHMCP_Pro_Prompts::v1_zip_available();
$elphmcp_v1_url       = $elphmcp_v1_available ? ELPHMCP_Pro_Prompts::v1_download_url() : '';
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
					<?php if ( $elphmcp_v1_available ) : ?>
						<?php esc_html_e( 'Prefer the originals? Download the v1 prompts using the button below.', 'elphmcp' ); ?>
					<?php endif; ?>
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

	<?php
	// Hide the bundled sample-prompts section when the user has Pro AND the
	// premium bundle loaded successfully — the 5 samples are a subset of the
	// 50+ premium prompts, so showing both is duplication. Free users (and
	// Pro users hitting a fetch error) still get the samples.
	$elphmcp_show_samples = ! ( $elphmcp_has_pro && is_array( $elphmcp_pro_bundle ) );
	?>

	<?php if ( $elphmcp_show_samples ) : ?>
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
	<?php endif; ?>

	<?php // -------------------------------------------------------------------
	// Premium prompts library.
	// ------------------------------------------------------------------- ?>

	<?php if ( $elphmcp_has_pro && is_array( $elphmcp_pro_bundle ) ) : ?>

		<div class="elementor-mcp-pro-prompts">
			<div class="elementor-mcp-pro-prompts-header">
				<div class="elementor-mcp-pro-prompts-heading">
					<h2>
						<?php esc_html_e( 'Premium Prompts Library', 'elphmcp' ); ?>
						<span class="elementor-mcp-badge elementor-mcp-badge--pro">PRO</span>
					</h2>
					<p class="description">
						<?php
						$elphmcp_total = 0;
						foreach ( $elphmcp_pro_bundle['categories'] as $elphmcp_cat ) {
							$elphmcp_total += is_array( $elphmcp_cat['prompts'] ?? null ) ? count( $elphmcp_cat['prompts'] ) : 0;
						}
						printf(
							/* translators: %1$d: prompts, %2$d: categories */
							esc_html__( '%1$d prompts across %2$d categories. Updated automatically.', 'elphmcp' ),
							(int) $elphmcp_total,
							(int) count( $elphmcp_pro_bundle['categories'] )
						);
						?>
						<?php if ( ! empty( $elphmcp_pro_bundle['fetched_at'] ) ) : ?>
							<span class="elementor-mcp-pro-prompts-meta">
								<?php
								printf(
									/* translators: %s: human-readable time since last sync */
									esc_html__( 'Last synced %s ago.', 'elphmcp' ),
									esc_html( human_time_diff( (int) $elphmcp_pro_bundle['fetched_at'], time() ) )
								);
								?>
							</span>
						<?php endif; ?>
					</p>
				</div>
				<div class="elementor-mcp-pro-prompts-actions">
					<?php if ( $elphmcp_v1_available ) : ?>
						<a
							href="<?php echo esc_url( $elphmcp_v1_url ); ?>"
							class="button elementor-mcp-legacy-btn"
							title="<?php esc_attr_e( 'The original prompts, which prescribe an explicit section-by-section Elementor layout.', 'elphmcp' ); ?>"
						>
							<span class="dashicons dashicons-download" aria-hidden="true"></span>
							<?php esc_html_e( 'Download v1 Prompts', 'elphmcp' ); ?>
						</a>
					<?php endif; ?>
					<button
						type="button"
						class="button elementor-mcp-pro-sync-btn"
						data-nonce="<?php echo esc_attr( wp_create_nonce( 'elphmcp_sync_pro_prompts' ) ); ?>"
					>
						<span class="dashicons dashicons-update" aria-hidden="true"></span>
						<?php esc_html_e( 'Sync Library', 'elphmcp' ); ?>
					</button>
				</div>
			</div>

			<div class="elementor-mcp-pro-filters" role="tablist" aria-label="<?php esc_attr_e( 'Filter by category', 'elphmcp' ); ?>">
				<button type="button" class="elementor-mcp-pro-filter is-active" data-category="all">
					<?php esc_html_e( 'All', 'elphmcp' ); ?>
					<span class="elementor-mcp-pro-filter-count"><?php echo (int) $elphmcp_total; ?></span>
				</button>
				<?php foreach ( $elphmcp_pro_bundle['categories'] as $elphmcp_cat ) :
					$elphmcp_cat_slug  = isset( $elphmcp_cat['slug'] ) ? sanitize_key( $elphmcp_cat['slug'] ) : '';
					$elphmcp_cat_label = isset( $elphmcp_cat['label'] ) ? (string) $elphmcp_cat['label'] : '';
					$elphmcp_cat_count = is_array( $elphmcp_cat['prompts'] ?? null ) ? count( $elphmcp_cat['prompts'] ) : 0;
					if ( '' === $elphmcp_cat_slug || '' === $elphmcp_cat_label ) {
						continue;
					}
				?>
					<button type="button" class="elementor-mcp-pro-filter" data-category="<?php echo esc_attr( $elphmcp_cat_slug ); ?>">
						<?php echo esc_html( $elphmcp_cat_label ); ?>
						<span class="elementor-mcp-pro-filter-count"><?php echo (int) $elphmcp_cat_count; ?></span>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="elementor-mcp-prompts-grid elementor-mcp-pro-prompts-grid">
				<?php foreach ( $elphmcp_pro_bundle['categories'] as $elphmcp_cat ) :
					$elphmcp_cat_slug  = isset( $elphmcp_cat['slug'] ) ? sanitize_key( $elphmcp_cat['slug'] ) : '';
					$elphmcp_cat_label = isset( $elphmcp_cat['label'] ) ? (string) $elphmcp_cat['label'] : '';
					if ( '' === $elphmcp_cat_slug || empty( $elphmcp_cat['prompts'] ) ) {
						continue;
					}
					foreach ( $elphmcp_cat['prompts'] as $elphmcp_prompt ) :
						$elphmcp_p_slug    = isset( $elphmcp_prompt['slug'] ) ? sanitize_key( $elphmcp_prompt['slug'] ) : '';
						$elphmcp_p_title   = isset( $elphmcp_prompt['title'] ) ? (string) $elphmcp_prompt['title'] : '';
						$elphmcp_p_desc    = isset( $elphmcp_prompt['description'] ) ? (string) $elphmcp_prompt['description'] : '';
						$elphmcp_p_content = isset( $elphmcp_prompt['content'] ) ? (string) $elphmcp_prompt['content'] : '';
						if ( '' === $elphmcp_p_slug || '' === $elphmcp_p_content ) {
							continue;
						}
						$elphmcp_copy_id = 'elementor-mcp-pro-prompt-' . $elphmcp_cat_slug . '-' . $elphmcp_p_slug;
					?>
						<div class="elementor-mcp-prompt-card elementor-mcp-pro-prompt-card" data-category="<?php echo esc_attr( $elphmcp_cat_slug ); ?>" data-prompt-slug="<?php echo esc_attr( $elphmcp_p_slug ); ?>">
							<div class="elementor-mcp-prompt-header">
								<h3 class="elementor-mcp-prompt-title"><?php echo esc_html( $elphmcp_p_title ); ?></h3>
								<span class="elementor-mcp-prompt-tag"><?php echo esc_html( $elphmcp_cat_label ); ?></span>
							</div>
							<p class="elementor-mcp-prompt-desc"><?php echo esc_html( $elphmcp_p_desc ); ?></p>
							<div class="elementor-mcp-prompt-actions">
								<button type="button" class="button elementor-mcp-copy-btn" data-target="<?php echo esc_attr( $elphmcp_copy_id ); ?>">
									<svg viewBox="0 0 20 20" width="14" height="14" xmlns="http://www.w3.org/2000/svg"><path d="M8 3a1 1 0 011-1h2a1 1 0 110 2H9a1 1 0 01-1-1z"/><path d="M6 3a2 2 0 00-2 2v11a2 2 0 002 2h8a2 2 0 002-2V5a2 2 0 00-2-2 3 3 0 01-3 3H9a3 3 0 01-3-3z"/></svg>
									<?php esc_html_e( 'Copy Prompt', 'elphmcp' ); ?>
								</button>
							</div>
							<textarea id="<?php echo esc_attr( $elphmcp_copy_id ); ?>" class="elementor-mcp-copy-source"><?php echo esc_textarea( $elphmcp_p_content ); ?></textarea>
						</div>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</div>
		</div>

	<?php elseif ( $elphmcp_has_pro && $elphmcp_pro_error ) : ?>

		<div class="elementor-mcp-pro-prompts">
			<div class="notice notice-warning inline">
				<p>
					<?php echo esc_html( $elphmcp_pro_error ); ?>
				</p>
				<p class="elementor-mcp-pro-prompts-actions">
					<button
						type="button"
						class="button elementor-mcp-pro-sync-btn"
						data-nonce="<?php echo esc_attr( wp_create_nonce( 'elphmcp_sync_pro_prompts' ) ); ?>"
					>
						<?php esc_html_e( 'Retry Sync', 'elphmcp' ); ?>
					</button>
					<?php if ( $elphmcp_v1_available ) : ?>
						<a href="<?php echo esc_url( $elphmcp_v1_url ); ?>" class="button elementor-mcp-legacy-btn">
							<span class="dashicons dashicons-download" aria-hidden="true"></span>
							<?php esc_html_e( 'Download v1 Prompts', 'elphmcp' ); ?>
						</a>
					<?php endif; ?>
				</p>
			</div>
		</div>

	<?php else : ?>

		<div class="elementor-mcp-prompts-cta">
			<div class="elementor-mcp-prompts-cta-content">
				<h3><?php esc_html_e( 'Unlock 50+ Premium Prompts', 'elphmcp' ); ?></h3>
				<p><?php esc_html_e( 'Industry-specific landing page blueprints across 10 categories, restaurants, dental clinics, law firms, photographers, wedding venues, and more. Auto-synced to your site when you upgrade.', 'elphmcp' ); ?></p>
				<a href="<?php echo esc_url( $elphmcp_upgrade_url ); ?>" class="button button-primary elementor-mcp-prompts-cta-btn" target="_blank" rel="noopener noreferrer">
					<svg viewBox="0 0 20 20" width="16" height="16" xmlns="http://www.w3.org/2000/svg"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
					<?php esc_html_e( 'Upgrade to Pro', 'elphmcp' ); ?>
				</a>
			</div>
		</div>

	<?php endif; ?>

</div>
