<?php
/**
 * Brand Kits tab view.
 *
 * Renders the curated set of bundled brand kits (coordinated colors +
 * typography) that can be applied, with backup-before-apply + restore.
 *
 * Previews use pre-rendered, font-outlined SVGs (thumbnail_url) bundled in
 * the plugin. When absent we fall back to a CSS swatch strip; no Google Fonts
 * are ever loaded in wp-admin.
 *
 * @package ELPHMCP
 * @since   1.8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$elphmcp_render     = class_exists( 'ELPHMCP_Free_Brand_Kits' )
	? ELPHMCP_Free_Brand_Kits::get_bundle()
	: array( 'categories' => array() );
$elphmcp_bk_backups = class_exists( 'ELPHMCP_Kit_Backup_Store' )
	? ELPHMCP_Kit_Backup_Store::list_backups()
	: array();

$elphmcp_bk_total = 0;
foreach ( $elphmcp_render['categories'] as $elphmcp_bk_cat ) {
	$elphmcp_bk_total += is_array( $elphmcp_bk_cat['kits'] ?? null ) ? count( $elphmcp_bk_cat['kits'] ) : 0;
}
?>

<div class="elementor-mcp-brand-kits">

	<?php if ( ! ELPHMCP_Bootstrap::elementor_active() ) : ?>
	<div class="notice notice-warning inline">
		<p>
			<?php esc_html_e( 'Brand Kits apply colors and typography to your Elementor kit. Install and activate Elementor to use this feature.', 'elphmcp' ); ?>
			<a href="<?php echo esc_url( self_admin_url( 'plugin-install.php?s=Elementor&tab=search&type=term' ) ); ?>">
				<?php esc_html_e( 'Install Elementor', 'elphmcp' ); ?>
			</a>
		</p>
	</div>
	<?php endif; ?>

	<?php if ( $elphmcp_bk_total > 0 ) : ?>

		<div class="elementor-mcp-pro-prompts">
			<div class="elementor-mcp-pro-prompts-header">
				<div class="elementor-mcp-pro-prompts-heading">
					<h2>
						<?php esc_html_e( 'Brand Kits Library', 'elphmcp' ); ?>
					</h2>
					<p class="description">
						<?php
						printf(
							/* translators: %d: number of free brand kits */
							esc_html__( '%d coordinated color + typography kits, free to apply. One click replaces your site\'s global palette and fonts, back up first and restore any time.', 'elphmcp' ),
							(int) $elphmcp_bk_total
						);
						?>
					</p>
				</div>
			</div>

			<?php if ( count( $elphmcp_render['categories'] ) > 1 ) : ?>
				<div class="elementor-mcp-pro-filters" role="tablist" aria-label="<?php esc_attr_e( 'Filter by category', 'elphmcp' ); ?>">
					<button type="button" class="elementor-mcp-pro-filter is-active" data-category="all">
						<?php esc_html_e( 'All', 'elphmcp' ); ?>
						<span class="elementor-mcp-pro-filter-count"><?php echo (int) $elphmcp_bk_total; ?></span>
					</button>
					<?php foreach ( $elphmcp_render['categories'] as $elphmcp_bk_cat ) :
						$elphmcp_cat_slug  = isset( $elphmcp_bk_cat['slug'] ) ? sanitize_key( $elphmcp_bk_cat['slug'] ) : '';
						$elphmcp_cat_label = isset( $elphmcp_bk_cat['label'] ) ? (string) $elphmcp_bk_cat['label'] : '';
						$elphmcp_cat_count = is_array( $elphmcp_bk_cat['kits'] ?? null ) ? count( $elphmcp_bk_cat['kits'] ) : 0;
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
			<?php endif; ?>

			<div
				class="elementor-mcp-brand-kit-grid"
				data-apply-nonce="<?php echo esc_attr( wp_create_nonce( 'elphmcp_apply_pro_brand_kit' ) ); ?>"
			>
				<?php foreach ( $elphmcp_render['categories'] as $elphmcp_bk_cat ) :
					$elphmcp_cat_slug  = isset( $elphmcp_bk_cat['slug'] ) ? sanitize_key( $elphmcp_bk_cat['slug'] ) : '';
					$elphmcp_cat_label = isset( $elphmcp_bk_cat['label'] ) ? (string) $elphmcp_bk_cat['label'] : '';
					if ( '' === $elphmcp_cat_slug || empty( $elphmcp_bk_cat['kits'] ) ) {
						continue;
					}
					foreach ( $elphmcp_bk_cat['kits'] as $elphmcp_kit ) :
						$elphmcp_k_slug  = isset( $elphmcp_kit['slug'] ) ? sanitize_key( $elphmcp_kit['slug'] ) : '';
						$elphmcp_k_title = isset( $elphmcp_kit['title'] ) ? (string) $elphmcp_kit['title'] : '';
						$elphmcp_k_desc  = isset( $elphmcp_kit['description'] ) ? (string) $elphmcp_kit['description'] : '';
						$elphmcp_k_thumb = isset( $elphmcp_kit['thumbnail_url'] ) ? (string) $elphmcp_kit['thumbnail_url'] : '';
						if ( '' === $elphmcp_k_slug ) {
							continue;
						}

						// Swatch fallback when no pre-rendered preview ships.
						$elphmcp_swatches = array();
						if ( isset( $elphmcp_kit['preview']['swatches'] ) && is_array( $elphmcp_kit['preview']['swatches'] ) ) {
							$elphmcp_swatches = $elphmcp_kit['preview']['swatches'];
						} elseif ( isset( $elphmcp_kit['colors'] ) && is_array( $elphmcp_kit['colors'] ) ) {
							foreach ( array( 'primary', 'secondary', 'text', 'accent' ) as $elphmcp_slot ) {
								if ( isset( $elphmcp_kit['colors'][ $elphmcp_slot ]['color'] ) ) {
									$elphmcp_swatches[] = $elphmcp_kit['colors'][ $elphmcp_slot ]['color'];
								}
							}
						}
				?>
						<div class="elementor-mcp-brand-kit-card" data-category="<?php echo esc_attr( $elphmcp_cat_slug ); ?>">
							<?php if ( '' !== $elphmcp_k_thumb ) : ?>
								<div class="elementor-mcp-brand-kit-preview">
									<img src="<?php echo esc_url( $elphmcp_k_thumb ); ?>" alt="<?php echo esc_attr( $elphmcp_k_title ); ?>" loading="lazy" />
								</div>
							<?php elseif ( ! empty( $elphmcp_swatches ) ) : ?>
								<div class="elementor-mcp-brand-kit-swatches" aria-hidden="true">
									<?php
									$elphmcp_widths = array( '50%', '25%', '15%', '10%' );
									foreach ( array_slice( $elphmcp_swatches, 0, 4 ) as $elphmcp_i => $elphmcp_hex ) :
										$elphmcp_hex_safe = sanitize_hex_color( (string) $elphmcp_hex );
										if ( empty( $elphmcp_hex_safe ) ) {
											continue;
										}
									?>
										<span
											class="elementor-mcp-brand-kit-swatch"
											style="width:<?php echo esc_attr( $elphmcp_widths[ $elphmcp_i ] ?? '25%' ); ?>;background-color:<?php echo esc_attr( $elphmcp_hex_safe ); ?>;"
										></span>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
							<div class="elementor-mcp-brand-kit-body">
								<div class="elementor-mcp-brand-kit-header">
									<h3 class="elementor-mcp-brand-kit-title"><?php echo esc_html( $elphmcp_k_title ); ?></h3>
									<span class="elementor-mcp-prompt-tag"><?php echo esc_html( $elphmcp_cat_label ); ?></span>
								</div>
								<?php if ( '' !== $elphmcp_k_desc ) : ?>
									<p class="elementor-mcp-brand-kit-desc"><?php echo esc_html( $elphmcp_k_desc ); ?></p>
								<?php endif; ?>
								<div class="elementor-mcp-brand-kit-actions">
									<button
										type="button"
										class="button button-primary elementor-mcp-brand-kit-apply"
										data-category-slug="<?php echo esc_attr( $elphmcp_cat_slug ); ?>"
										data-kit-slug="<?php echo esc_attr( $elphmcp_k_slug ); ?>"
										data-kit-title="<?php echo esc_attr( $elphmcp_k_title ); ?>"
									>
										<?php esc_html_e( 'Apply Kit', 'elphmcp' ); ?>
									</button>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</div>

			<!-- Restore from backup -->
			<div class="elementor-mcp-brand-kit-restore" data-restore-nonce="<?php echo esc_attr( wp_create_nonce( 'elphmcp_restore_pro_brand_kit' ) ); ?>">
				<h3><?php esc_html_e( 'Restore from backup', 'elphmcp' ); ?></h3>
				<?php if ( ! empty( $elphmcp_bk_backups ) ) : ?>
					<p class="description"><?php esc_html_e( 'Roll your global colors and typography back to a saved point. By default only kit-applied tokens are restored; tick the box to clobber your custom colors/typography exactly as they were.', 'elphmcp' ); ?></p>
					<div class="elementor-mcp-brand-kit-restore-row">
						<select class="elementor-mcp-brand-kit-backup-select">
							<?php foreach ( $elphmcp_bk_backups as $elphmcp_backup ) : ?>
								<option value="<?php echo esc_attr( (int) $elphmcp_backup['id'] ); ?>">
									<?php echo esc_html( $elphmcp_backup['title'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<button type="button" class="button elementor-mcp-brand-kit-restore-btn">
							<?php esc_html_e( 'Restore', 'elphmcp' ); ?>
						</button>
					</div>
					<label class="elementor-mcp-brand-kit-clobber">
						<input type="checkbox" class="elementor-mcp-brand-kit-clobber-input" value="1" />
						<?php esc_html_e( 'Also restore my custom colors and typography exactly as they were', 'elphmcp' ); ?>
					</label>
				<?php else : ?>
					<p class="description"><?php esc_html_e( 'No backups yet. The first time you apply a kit (with the backup option checked), a restore point will appear here.', 'elphmcp' ); ?></p>
				<?php endif; ?>
			</div>
		</div>

		<!-- Apply confirmation modal -->
		<div class="elementor-mcp-brand-kit-modal" hidden>
			<div class="elementor-mcp-brand-kit-modal__backdrop" data-modal-dismiss></div>
			<div class="elementor-mcp-brand-kit-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="elementor-mcp-bk-modal-title">
				<h3 id="elementor-mcp-bk-modal-title" class="elementor-mcp-brand-kit-modal__title"></h3>
				<p class="elementor-mcp-brand-kit-modal__body">
					<?php esc_html_e( 'This will replace your site\'s global colors and typography. Every widget using global color/type tokens will switch to the new palette.', 'elphmcp' ); ?>
				</p>
				<label class="elementor-mcp-brand-kit-modal__backup">
					<input type="checkbox" class="elementor-mcp-brand-kit-modal__backup-input" value="1" checked />
					<?php esc_html_e( 'Back up current global settings (recommended)', 'elphmcp' ); ?>
				</label>
				<div class="elementor-mcp-brand-kit-modal__actions">
					<button type="button" class="button" data-modal-dismiss><?php esc_html_e( 'Cancel', 'elphmcp' ); ?></button>
					<button type="button" class="button button-primary elementor-mcp-brand-kit-modal__confirm"><?php esc_html_e( 'Apply Brand Kit', 'elphmcp' ); ?></button>
				</div>
			</div>
		</div>

	<?php else : ?>

		<div class="notice notice-info inline">
			<p><?php esc_html_e( 'No brand kits are available right now.', 'elphmcp' ); ?></p>
		</div>

	<?php endif; ?>

</div>
