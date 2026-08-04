<?php
/**
 * Tools tab view for the MCP Tools for Elementor admin settings page.
 *
 * Displays all MCP tools grouped by category with toggle switches.
 *
 * @package Aria
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var Aria_Admin $this */
$aria_all_tools     = $this->get_all_tools();
$aria_disabled      = get_option( Aria_Admin::OPTION_DISABLED_TOOLS, array() );
$aria_disabled      = is_array( $aria_disabled ) ? $aria_disabled : array();
$aria_enabled_count = $this->get_enabled_tool_count();
$aria_total_count   = $this->get_total_tool_count();
$aria_compact_mode  = '1' === (string) get_option( Aria_Plugin::OPTION_DISPATCHER_MODE, '0' );

$aria_tabs               = Aria_Admin::platform_tabs();
$aria_buckets            = Aria_Admin::partition_by_platform( $aria_all_tools );
$aria_elementor_active   = Aria_Bootstrap::elementor_active();
// Whether this build can run Pro code. Pro tool sections stay visible on free
// (as an upsell) but locked; get_all_tools() already flags their tools.
$aria_is_pro             = true;
$aria_upgrade_url        = function_exists( 'aria_upgrade_url' ) ? aria_upgrade_url() : 'https://aria-mcp.dev/pricing/';

/**
 * Per-tab enabled/total counts, computed from the stored disabled set.
 */
$aria_tab_counts = array();
foreach ( $aria_buckets as $aria_tab_id => $aria_tab_cats ) {
	$aria_t_total   = 0;
	$aria_t_enabled = 0;
	foreach ( $aria_tab_cats as $aria_cat ) {
		foreach ( $aria_cat['tools'] as $aria_s => $aria_unused ) {
			$aria_t_total++;
			if ( ! in_array( $aria_s, $aria_disabled, true ) ) {
				$aria_t_enabled++;
			}
		}
	}
	$aria_tab_counts[ $aria_tab_id ] = array( 'enabled' => $aria_t_enabled, 'total' => $aria_t_total );
}

// Human-readable labels for badge slugs. "pro" means the Aria Pro
// license; "elementor-pro" means the tool needs Elementor Pro (a different
// product) — kept visually distinct so the two aren't confused.
$aria_badge_labels = array(
	'pro'           => __( 'Pro', 'aria' ),
	'elementor-pro' => __( 'Elementor Pro', 'aria' ),
	'read-only'     => __( 'read-only', 'aria' ),
	'free'          => __( 'Free', 'aria' ),
	'destructive'   => __( 'destructive', 'aria' ),
);
?>

<form method="post" action="options.php" id="elementor-mcp-tools-form">
	<?php settings_fields( Aria_Admin::SETTINGS_GROUP ); ?>

	<div class="elementor-mcp-mode-cards">
	<div class="elementor-mcp-low-mode-card">
		<label class="elementor-mcp-low-mode-toggle">
			<input type="hidden" name="<?php echo esc_attr( Aria_Plugin::OPTION_DISPATCHER_MODE ); ?>" value="0" />
			<input
				type="checkbox"
				name="<?php echo esc_attr( Aria_Plugin::OPTION_DISPATCHER_MODE ); ?>"
				value="1"
				<?php checked( $aria_compact_mode ); ?>
			/>
			<span class="elementor-mcp-toggle" aria-hidden="true">
				<span class="elementor-mcp-toggle-track"></span>
			</span>
			<span class="elementor-mcp-low-mode-info">
				<span class="elementor-mcp-low-mode-title">
					<?php esc_html_e( 'Compact tool mode', 'aria' ); ?>
				</span>
				<span class="elementor-mcp-low-mode-desc">
					<?php esc_html_e( 'Exposes 3 dispatcher tools (list-tools, get-tool-schema, call-tool) instead of every individual tool, so MCP clients that cap the tool count can still reach the whole surface. Your per-tool toggles below stay in effect, call-tool refuses any tool you disable. Reconnect your client after changing this.', 'aria' ); ?>
				</span>
			</span>
		</label>
	</div>

	<?php if ( class_exists( 'Aria_Themer_Module' ) && Aria_Themer_Module::is_enabled() ) : ?>
		<?php $aria_themer_php_on = '1' === (string) get_option( Aria_Themer_PHP::OPTION_ENABLED, '0' ); ?>
		<div class="elementor-mcp-low-mode-card">
			<label class="elementor-mcp-low-mode-toggle">
				<input type="hidden" name="<?php echo esc_attr( Aria_Themer_PHP::OPTION_ENABLED ); ?>" value="0" />
				<input
					type="checkbox"
					name="<?php echo esc_attr( Aria_Themer_PHP::OPTION_ENABLED ); ?>"
					value="1"
					<?php checked( $aria_themer_php_on ); ?>
				/>
				<span class="elementor-mcp-toggle" aria-hidden="true">
					<span class="elementor-mcp-toggle-track"></span>
				</span>
				<span class="elementor-mcp-low-mode-info">
					<span class="elementor-mcp-low-mode-title">
						<?php esc_html_e( 'Themer PHP Templates (advanced)', 'aria' ); ?>
					</span>
					<span class="elementor-mcp-low-mode-desc">
						<?php esc_html_e( 'Lets AI agents author raw PHP region templates (header/footer/single/archive) into a validated sandbox, which you then select on a template to take over its render. Off by default, enabling it also reveals the “PHP Templates” screen under the Aria Themer menu and the per-template selector. The 5 MCP tools below still ship disabled until you enable them.', 'aria' ); ?>
					</span>
				</span>
			</label>
		</div>
	<?php endif; ?>
	</div><!-- .elementor-mcp-mode-cards -->

	<?php if ( $aria_compact_mode ) : ?>
		<div class="elementor-mcp-compact-banner">
			<p>
				<?php esc_html_e( 'Compact tool mode is active, your client sees only the 3 dispatcher tools (list-tools, get-tool-schema, call-tool). The per-tool toggles below still control what call-tool is allowed to run.', 'aria' ); ?>
			</p>
		</div>
	<?php endif; ?>

	<div class="elementor-mcp-bulk-actions">
		<p class="elementor-mcp-tools-summary">
			<?php
			printf(
				/* translators: %1$s: opening strong tag, %2$d: enabled count, %3$d: total count, %4$s: closing strong tag */
				esc_html__( '%1$s%2$d of %3$d%4$s tools enabled.', 'aria' ),
				'<strong>',
				(int) $aria_enabled_count,
				(int) $aria_total_count,
				'</strong>'
			);
			?>
		</p>
		<button type="button" class="button elementor-mcp-enable-all"><?php esc_html_e( 'Enable All', 'aria' ); ?></button>
		<button type="button" class="button elementor-mcp-disable-all"><?php esc_html_e( 'Disable All', 'aria' ); ?></button>
		<button type="submit" class="button button-primary elementor-mcp-bulk-save"><?php esc_html_e( 'Save Changes', 'aria' ); ?></button>
	</div>

	<div class="elementor-mcp-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Tool platforms', 'aria' ); ?>">
		<?php $aria_first = true; ?>
		<?php foreach ( $aria_tabs as $aria_tab_id => $aria_tab_label ) : ?>
			<button
				type="button"
				class="elementor-mcp-subtab <?php echo esc_attr( $aria_first ? 'is-active' : '' ); ?>"
				role="tab"
				data-tab="<?php echo esc_attr( $aria_tab_id ); ?>"
				aria-selected="<?php echo esc_attr( $aria_first ? 'true' : 'false' ); ?>"
				aria-controls="aria-tabpanel-<?php echo esc_attr( $aria_tab_id ); ?>"
			>
				<span class="elementor-mcp-subtab-label"><?php echo esc_html( $aria_tab_label ); ?></span>
				<span class="elementor-mcp-subtab-count">
					<?php
					printf(
						/* translators: %1$d: enabled, %2$d: total */
						esc_html__( '%1$d / %2$d', 'aria' ),
						(int) $aria_tab_counts[ $aria_tab_id ]['enabled'],
						(int) $aria_tab_counts[ $aria_tab_id ]['total']
					);
					?>
				</span>
			</button>
			<?php $aria_first = false; ?>
		<?php endforeach; ?>
	</div>

	<?php $aria_first_panel = true; ?>
	<?php foreach ( $aria_buckets as $aria_tab_id => $aria_tab_cats ) : ?>
		<div
			class="elementor-mcp-tabpanel <?php echo esc_attr( $aria_first_panel ? 'is-active' : '' ); ?>"
			id="aria-tabpanel-<?php echo esc_attr( $aria_tab_id ); ?>"
			role="tabpanel"
			data-tab="<?php echo esc_attr( $aria_tab_id ); ?>"
		>
			<?php if ( 'elementor' === $aria_tab_id && ! $aria_elementor_active ) : ?>
			<div class="notice notice-warning inline elementor-mcp-elementor-inactive">
				<p>
					<?php esc_html_e( 'Elementor is not active. Install and activate Elementor to use these tools.', 'aria' ); ?>
					<a href="<?php echo esc_url( self_admin_url( 'plugin-install.php?s=Elementor&tab=search&type=term' ) ); ?>">
						<?php esc_html_e( 'Install Elementor', 'aria' ); ?>
					</a>
				</p>
			</div>
			<?php endif; ?>
			<?php
			// Plugin-integration explainer: rendered once at the very top of the
			// tab, above every category section. The note text lives on the
			// category data (first category that carries one wins).
			$aria_tab_note = '';
			foreach ( $aria_tab_cats as $aria_note_cat ) {
				if ( ! empty( $aria_note_cat['note'] ) ) {
					$aria_tab_note = (string) $aria_note_cat['note'];
					break;
				}
			}
			?>
			<?php if ( '' !== $aria_tab_note ) : ?>
				<p class="elementor-mcp-cat-note elementor-mcp-tab-note">
					<span class="elementor-mcp-cat-note-icon" aria-hidden="true">
						<svg viewBox="0 0 20 20" width="15" height="15"><path fill="currentColor" d="M10 2a8 8 0 100 16 8 8 0 000-16zm1 12H9v-4h2v4zm0-6H9V6h2v2z"/></svg>
					</span>
					<span><?php echo esc_html( $aria_tab_note ); ?></span>
				</p>
			<?php endif; ?>
			<?php
			// Render one category (the "plugin card"): header + toggle grid.
			// Defined once and reused for both ungrouped categories (inline) and
			// grouped ones (nested under a group heading on the Plugins tab).
			$aria_render_category = function ( $aria_category_id, $aria_category ) use ( $aria_disabled, $aria_elementor_active, $aria_badge_labels, $aria_is_pro, $aria_upgrade_url ) {
				?>
				<div class="elementor-mcp-category <?php echo esc_attr( ! empty( $aria_category['danger'] ) ? 'is-danger' : '' ); ?>" data-category="<?php echo esc_attr( $aria_category_id ); ?>">
					<?php
					$aria_cat_total   = count( $aria_category['tools'] );
					$aria_cat_enabled = 0;
					foreach ( $aria_category['tools'] as $aria_slug => $aria_tool ) {
						if ( ! in_array( $aria_slug, $aria_disabled, true ) ) {
							$aria_cat_enabled++;
						}
					}
					$aria_grid_id       = 'aria-cat-' . $aria_category_id;
					$aria_cat_unavailable = ( ! $aria_elementor_active && Aria_Admin::is_elementor_category( $aria_category ) );
					?>
					<div class="elementor-mcp-category-header">
						<button
							type="button"
							class="elementor-mcp-category-toggle"
							aria-expanded="true"
							aria-controls="<?php echo esc_attr( $aria_grid_id ); ?>"
						>
							<span class="elementor-mcp-category-chevron" aria-hidden="true">
								<svg viewBox="0 0 20 20" width="14" height="14"><path d="M6 8l4 4 4-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
							</span>
							<span class="elementor-mcp-category-title"><?php echo esc_html( $aria_category['label'] ); ?></span>
							<?php if ( ! empty( $aria_category['pro'] ) ) : ?>
								<span class="elementor-mcp-badge elementor-mcp-badge--pro"><?php esc_html_e( 'Pro', 'aria' ); ?></span>
							<?php endif; ?>
							<span class="elementor-mcp-category-count">
								<?php
								printf(
									/* translators: %1$d: enabled, %2$d: total */
									esc_html__( '%1$d / %2$d', 'aria' ),
									(int) $aria_cat_enabled,
									(int) $aria_cat_total
								);
								?>
							</span>
						</button>
						<?php if ( ! empty( $aria_category['pro'] ) && ! $aria_is_pro ) : ?>
							<a class="elementor-mcp-cat-upgrade" href="<?php echo esc_url( $aria_upgrade_url ); ?>" target="_blank" rel="noopener noreferrer">
								<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
								<?php esc_html_e( 'Requires Aria Pro, Upgrade', 'aria' ); ?>
							</a>
						<?php endif; ?>
						<?php if ( empty( $aria_category['pro'] ) || $aria_is_pro ) : ?>
							<span class="elementor-mcp-cat-toggle-group" role="group" aria-label="<?php esc_attr_e( 'Toggle all tools in this section', 'aria' ); ?>">
								<button type="button" class="elementor-mcp-cat-btn elementor-mcp-cat-enable-all"><?php esc_html_e( 'All', 'aria' ); ?></button>
								<button type="button" class="elementor-mcp-cat-btn elementor-mcp-cat-disable-all"><?php esc_html_e( 'None', 'aria' ); ?></button>
							</span>
						<?php endif; ?>
					</div>

					<?php
					// Dispatcher-style categories (plugin integrations) lay their
					// cards out two-up with operation pills; the explanatory note
					// is rendered once at the top of the tab (see above).
					$aria_first_tool = reset( $aria_category['tools'] );
					$aria_has_ops    = ! empty( $aria_first_tool['operations'] );
					?>
					<?php
					// Section-level notice (e.g. the Astra + Spectra heads-up about
					// Spectra's File Generation setting). Only rendered when the category
					// carries one, so it appears only when actionable.
					if ( ! empty( $aria_category['notice'] ) && ! empty( $aria_category['notice']['message'] ) ) :
						$aria_notice_type = $aria_category['notice']['type'] ?? 'info';
						?>
					<div class="elementor-mcp-cat-notice is-<?php echo esc_attr( $aria_notice_type ); ?>">
						<span class="elementor-mcp-cat-notice-icon" aria-hidden="true">
							<svg viewBox="0 0 20 20" width="16" height="16"><path fill="currentColor" d="M10 1.6a8.4 8.4 0 100 16.8 8.4 8.4 0 000-16.8zM11 14H9v-2h2v2zm0-4H9V5h2v5z"/></svg>
						</span>
						<span><?php echo esc_html( $aria_category['notice']['message'] ); ?></span>
					</div>
					<?php endif; ?>
					<div class="elementor-mcp-tools-grid <?php echo esc_attr( $aria_has_ops ? 'is-two-up' : '' ); ?>" id="<?php echo esc_attr( $aria_grid_id ); ?>">
						<?php foreach ( $aria_category['tools'] as $aria_slug => $aria_tool ) : ?>
							<?php
							$aria_is_enabled = ! in_array( $aria_slug, $aria_disabled, true );
							// A tool is unavailable when its whole platform is off (Elementor
							// inactive) OR the tool carries an explicit availability flag that
							// is false (e.g. the Astra tools when Astra is not the active
							// theme, the Spectra tools when the Spectra plugin is inactive).
							$aria_tool_unavailable = $aria_cat_unavailable
								|| ( array_key_exists( 'available', $aria_tool ) && ! $aria_tool['available'] );
							?>
							<label class="elementor-mcp-tool-card <?php echo esc_attr( ( $aria_is_enabled ? 'is-enabled' : 'is-disabled' ) . ( $aria_tool_unavailable ? ' is-unavailable' : '' ) ); ?>">
								<input
									type="checkbox"
									name="<?php echo esc_attr( Aria_Admin::OPTION_DISABLED_TOOLS ); ?>[]"
									value="<?php echo esc_attr( $aria_slug ); ?>"
									data-stored-enabled="<?php echo esc_attr( in_array( $aria_slug, $aria_disabled, true ) ? '0' : '1' ); ?>"
									<?php checked( $aria_is_enabled ); ?>
									<?php disabled( $aria_tool_unavailable ); ?>
								/>
								<span class="elementor-mcp-toggle" aria-hidden="true">
									<span class="elementor-mcp-toggle-track"></span>
								</span>
								<span class="elementor-mcp-tool-info">
									<span class="elementor-mcp-tool-name">
										<?php echo esc_html( $aria_tool['label'] ); ?>
										<?php foreach ( $aria_tool['badges'] as $aria_badge ) : ?>
											<span class="elementor-mcp-badge elementor-mcp-badge--<?php echo esc_attr( $aria_badge ); ?>">
												<?php echo esc_html( $aria_badge_labels[ $aria_badge ] ?? $aria_badge ); ?>
											</span>
										<?php endforeach; ?>
									</span>
									<span class="elementor-mcp-tool-desc"><?php echo esc_html( $aria_tool['description'] ); ?></span>
									<?php if ( $aria_tool_unavailable && ! empty( $aria_tool['unavailable_note'] ) ) : ?>
										<span class="elementor-mcp-tool-unavailable-note"><?php echo esc_html( $aria_tool['unavailable_note'] ); ?></span>
									<?php endif; ?>
									<?php if ( ! empty( $aria_tool['operations'] ) ) : ?>
										<span class="elementor-mcp-tool-ops">
											<span class="elementor-mcp-tool-ops-label">
												<?php
												printf(
													/* translators: %d: number of operations */
													esc_html( _n( '%d operation', '%d operations', count( $aria_tool['operations'] ), 'aria' ) ),
													count( $aria_tool['operations'] )
												);
												?>
											</span>
											<span class="elementor-mcp-op-pills">
												<?php foreach ( $aria_tool['operations'] as $aria_op ) : ?>
													<span class="elementor-mcp-op-pill"><?php echo esc_html( $aria_op ); ?></span>
												<?php endforeach; ?>
											</span>
										</span>
									<?php endif; ?>
									<code class="elementor-mcp-tool-slug"><?php echo esc_html( $aria_slug ); ?></code>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>
				<?php
			};

			// Partition this tab's categories into plugin groups. Categories that
			// carry a 'group' key (the Plugins-tab integrations) cluster under a
			// group heading; everything else renders inline, ungrouped.
			$aria_group_defs = Aria_Admin::plugin_groups();
			$aria_grouped    = array();
			$aria_ungrouped  = array();
			foreach ( $aria_tab_cats as $aria_cid => $aria_cat ) {
				if ( ! empty( $aria_cat['group'] ) && isset( $aria_group_defs[ $aria_cat['group'] ] ) ) {
					$aria_grouped[ $aria_cat['group'] ][ $aria_cid ] = $aria_cat;
				} else {
					$aria_ungrouped[ $aria_cid ] = $aria_cat;
				}
			}

			// Ungrouped categories first (unchanged layout for non-Plugins tabs).
			foreach ( $aria_ungrouped as $aria_category_id => $aria_category ) {
				$aria_render_category( $aria_category_id, $aria_category );
			}

			// Then each non-empty group, in registry order.
			foreach ( $aria_group_defs as $aria_gid => $aria_gdef ) :
				if ( empty( $aria_grouped[ $aria_gid ] ) ) {
					continue;
				}
				$aria_g_total   = 0;
				$aria_g_enabled = 0;
				foreach ( $aria_grouped[ $aria_gid ] as $aria_gcat ) {
					foreach ( $aria_gcat['tools'] as $aria_gslug => $aria_gunused ) {
						$aria_g_total++;
						if ( ! in_array( $aria_gslug, $aria_disabled, true ) ) {
							$aria_g_enabled++;
						}
					}
				}
				?>
				<div class="elementor-mcp-plugin-group" data-group="<?php echo esc_attr( $aria_gid ); ?>">
					<div class="elementor-mcp-plugin-group-head">
						<span class="elementor-mcp-plugin-group-title"><?php echo esc_html( $aria_gdef['label'] ); ?></span>
						<?php if ( ! empty( $aria_gdef['desc'] ) ) : ?>
							<span class="elementor-mcp-plugin-group-desc"><?php echo esc_html( $aria_gdef['desc'] ); ?></span>
						<?php endif; ?>
						<span class="elementor-mcp-plugin-group-count">
							<?php
							printf(
								/* translators: %1$d: enabled, %2$d: total */
								esc_html__( '%1$d / %2$d', 'aria' ),
								(int) $aria_g_enabled,
								(int) $aria_g_total
							);
							?>
						</span>
					</div>
					<div class="elementor-mcp-plugin-group-body">
						<?php
						foreach ( $aria_grouped[ $aria_gid ] as $aria_category_id => $aria_category ) {
							$aria_render_category( $aria_category_id, $aria_category );
						}
						?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php $aria_first_panel = false; ?>
	<?php endforeach; ?>

	<?php submit_button( __( 'Save Changes', 'aria' ) ); ?>
</form>
