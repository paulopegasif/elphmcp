<?php
/**
 * Tools tab view for the MCP Tools for Elementor admin settings page.
 *
 * Displays all MCP tools grouped by category with toggle switches.
 *
 * @package ELPHMCP
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var ELPHMCP_Admin $this */
$elphmcp_all_tools     = $this->get_all_tools();
$elphmcp_disabled      = get_option( ELPHMCP_Admin::OPTION_DISABLED_TOOLS, array() );
$elphmcp_disabled      = is_array( $elphmcp_disabled ) ? $elphmcp_disabled : array();
$elphmcp_enabled_count = $this->get_enabled_tool_count();
$elphmcp_total_count   = $this->get_total_tool_count();
$elphmcp_compact_mode  = '1' === (string) get_option( ELPHMCP_Plugin::OPTION_DISPATCHER_MODE, '0' );

$elphmcp_tabs               = ELPHMCP_Admin::platform_tabs();
$elphmcp_buckets            = ELPHMCP_Admin::partition_by_platform( $elphmcp_all_tools );
$elphmcp_elementor_active   = ELPHMCP_Bootstrap::elementor_active();
// Whether this build can run Pro code. Pro tool sections stay visible on free
// (as an upsell) but locked; get_all_tools() already flags their tools.
$elphmcp_is_pro             = true;
$elphmcp_upgrade_url        = function_exists( 'elphmcp_upgrade_url' ) ? elphmcp_upgrade_url() : 'https://github.com/paulopegasif/elphmcp';

/**
 * Per-tab enabled/total counts, computed from the stored disabled set.
 */
$elphmcp_tab_counts = array();
foreach ( $elphmcp_buckets as $elphmcp_tab_id => $elphmcp_tab_cats ) {
	$elphmcp_t_total   = 0;
	$elphmcp_t_enabled = 0;
	foreach ( $elphmcp_tab_cats as $elphmcp_cat ) {
		foreach ( $elphmcp_cat['tools'] as $elphmcp_s => $elphmcp_unused ) {
			$elphmcp_t_total++;
			if ( ! in_array( $elphmcp_s, $elphmcp_disabled, true ) ) {
				$elphmcp_t_enabled++;
			}
		}
	}
	$elphmcp_tab_counts[ $elphmcp_tab_id ] = array( 'enabled' => $elphmcp_t_enabled, 'total' => $elphmcp_t_total );
}

// Human-readable labels for badge slugs. "pro" means the ELPHMCP Pro
// license; "elementor-pro" means the tool needs Elementor Pro (a different
// product) — kept visually distinct so the two aren't confused.
$elphmcp_badge_labels = array(
	'pro'           => __( 'Pro', 'elphmcp' ),
	'elementor-pro' => __( 'Elementor Pro', 'elphmcp' ),
	'read-only'     => __( 'read-only', 'elphmcp' ),
	'free'          => __( 'Free', 'elphmcp' ),
	'destructive'   => __( 'destructive', 'elphmcp' ),
);
?>

<form method="post" action="options.php" id="elementor-mcp-tools-form">
	<?php settings_fields( ELPHMCP_Admin::SETTINGS_GROUP ); ?>

	<div class="elementor-mcp-mode-cards">
	<div class="elementor-mcp-low-mode-card">
		<label class="elementor-mcp-low-mode-toggle">
			<input type="hidden" name="<?php echo esc_attr( ELPHMCP_Plugin::OPTION_DISPATCHER_MODE ); ?>" value="0" />
			<input
				type="checkbox"
				name="<?php echo esc_attr( ELPHMCP_Plugin::OPTION_DISPATCHER_MODE ); ?>"
				value="1"
				<?php checked( $elphmcp_compact_mode ); ?>
			/>
			<span class="elementor-mcp-toggle" aria-hidden="true">
				<span class="elementor-mcp-toggle-track"></span>
			</span>
			<span class="elementor-mcp-low-mode-info">
				<span class="elementor-mcp-low-mode-title">
					<?php esc_html_e( 'Compact tool mode', 'elphmcp' ); ?>
				</span>
				<span class="elementor-mcp-low-mode-desc">
					<?php esc_html_e( 'Exposes 3 dispatcher tools (list-tools, get-tool-schema, call-tool) instead of every individual tool, so MCP clients that cap the tool count can still reach the whole surface. Your per-tool toggles below stay in effect, call-tool refuses any tool you disable. Reconnect your client after changing this.', 'elphmcp' ); ?>
				</span>
			</span>
		</label>
	</div>

	<?php if ( class_exists( 'ELPHMCP_Themer_Module' ) && ELPHMCP_Themer_Module::is_enabled() ) : ?>
		<?php $elphmcp_themer_php_on = '1' === (string) get_option( ELPHMCP_Themer_PHP::OPTION_ENABLED, '0' ); ?>
		<div class="elementor-mcp-low-mode-card">
			<label class="elementor-mcp-low-mode-toggle">
				<input type="hidden" name="<?php echo esc_attr( ELPHMCP_Themer_PHP::OPTION_ENABLED ); ?>" value="0" />
				<input
					type="checkbox"
					name="<?php echo esc_attr( ELPHMCP_Themer_PHP::OPTION_ENABLED ); ?>"
					value="1"
					<?php checked( $elphmcp_themer_php_on ); ?>
				/>
				<span class="elementor-mcp-toggle" aria-hidden="true">
					<span class="elementor-mcp-toggle-track"></span>
				</span>
				<span class="elementor-mcp-low-mode-info">
					<span class="elementor-mcp-low-mode-title">
						<?php esc_html_e( 'Themer PHP Templates (advanced)', 'elphmcp' ); ?>
					</span>
					<span class="elementor-mcp-low-mode-desc">
						<?php esc_html_e( 'Lets AI agents author raw PHP region templates (header/footer/single/archive) into a validated sandbox, which you then select on a template to take over its render. Off by default, enabling it also reveals the “PHP Templates” screen under the ELPHMCP Themer menu and the per-template selector. The 5 MCP tools below still ship disabled until you enable them.', 'elphmcp' ); ?>
					</span>
				</span>
			</label>
		</div>
	<?php endif; ?>

	<?php
	// Visual verification. The Node/Playwright sidecar is optional, so this card
	// exists mainly to answer "why don't the screenshot tools work?" without
	// making the admin read a tool's error message to find out.
	$elphmcp_visual_reason  = ELPHMCP_Visual_Runner::unavailable_reason();
	$elphmcp_visual_ready   = '' === $elphmcp_visual_reason;
	$elphmcp_visual_node    = (string) get_option( ELPHMCP_Visual_Runner::NODE_PATH_OPTION, '' );
	$elphmcp_visual_found   = ELPHMCP_Visual_Runner::node_binary();
	$elphmcp_visual_auto_on = '1' === (string) get_option( ELPHMCP_Visual_Ledger::OPTION_ENABLED, '0' );
	?>
	<div class="elementor-mcp-low-mode-card elementor-mcp-visual-card">
		<label class="elementor-mcp-low-mode-toggle">
			<input type="hidden" name="<?php echo esc_attr( ELPHMCP_Visual_Ledger::OPTION_ENABLED ); ?>" value="0" />
			<input
				type="checkbox"
				name="<?php echo esc_attr( ELPHMCP_Visual_Ledger::OPTION_ENABLED ); ?>"
				value="1"
				<?php checked( $elphmcp_visual_auto_on ); ?>
			/><?php // Deliberately NOT disabled when the sidecar is missing: the hidden 0 still posts, so a disabled box would silently clear this setting every time the Tools form is saved. Nothing runs without the sidecar anyway. ?>
			<span class="elementor-mcp-toggle" aria-hidden="true">
				<span class="elementor-mcp-toggle-track"></span>
			</span>
			<span class="elementor-mcp-low-mode-info">
				<span class="elementor-mcp-low-mode-title">
					<?php esc_html_e( 'Automatic visual verification', 'elphmcp' ); ?>
				</span>
				<span class="elementor-mcp-low-mode-desc">
					<?php esc_html_e( 'Renders the page in a headless browser before and after each AI edit and attaches the difference to that entry in the History tab. Off by default: a render costs seconds, so every page write gets slower. The screenshot and diff tools work on demand either way.', 'elphmcp' ); ?>
				</span>
			</span>
		</label>

		<div class="elementor-mcp-visual-status is-<?php echo esc_attr( $elphmcp_visual_ready ? 'ready' : 'blocked' ); ?>">
			<span class="dashicons <?php echo esc_attr( $elphmcp_visual_ready ? 'dashicons-yes-alt' : 'dashicons-warning' ); ?>" aria-hidden="true"></span>
			<span>
				<?php if ( $elphmcp_visual_ready ) : ?>
					<?php
					printf(
						/* translators: %s: absolute path to the node binary. */
						esc_html__( 'Render sidecar ready, using Node at %s', 'elphmcp' ),
						'<code>' . esc_html( $elphmcp_visual_found ) . '</code>'
					);
					?>
				<?php else : ?>
					<?php echo esc_html( $elphmcp_visual_reason ); ?>
				<?php endif; ?>
			</span>
		</div>

		<p class="elementor-mcp-visual-field">
			<label for="elphmcp-visual-node-path"><?php esc_html_e( 'Node.js binary path', 'elphmcp' ); ?></label>
			<input
				type="text"
				class="regular-text code"
				id="elphmcp-visual-node-path"
				name="<?php echo esc_attr( ELPHMCP_Visual_Runner::NODE_PATH_OPTION ); ?>"
				value="<?php echo esc_attr( $elphmcp_visual_node ); ?>"
				placeholder="/usr/local/bin/node"
				spellcheck="false"
			/>
			<span class="description">
				<?php esc_html_e( 'Leave empty to auto-detect. Set an absolute path when Node is installed somewhere the web server does not look. Anything else is ignored.', 'elphmcp' ); ?>
			</span>
		</p>
	</div>
	</div><!-- .elementor-mcp-mode-cards -->

	<?php if ( $elphmcp_compact_mode ) : ?>
		<div class="elementor-mcp-compact-banner">
			<p>
				<?php esc_html_e( 'Compact tool mode is active, your client sees only the 3 dispatcher tools (list-tools, get-tool-schema, call-tool). The per-tool toggles below still control what call-tool is allowed to run.', 'elphmcp' ); ?>
			</p>
		</div>
	<?php endif; ?>

	<div class="elementor-mcp-bulk-actions">
		<p class="elementor-mcp-tools-summary">
			<?php
			printf(
				/* translators: %1$s: opening strong tag, %2$d: enabled count, %3$d: total count, %4$s: closing strong tag */
				esc_html__( '%1$s%2$d of %3$d%4$s tools enabled.', 'elphmcp' ),
				'<strong>',
				(int) $elphmcp_enabled_count,
				(int) $elphmcp_total_count,
				'</strong>'
			);
			?>
		</p>
		<button type="button" class="button elementor-mcp-enable-all"><?php esc_html_e( 'Enable All', 'elphmcp' ); ?></button>
		<button type="button" class="button elementor-mcp-disable-all"><?php esc_html_e( 'Disable All', 'elphmcp' ); ?></button>
		<button type="submit" class="button button-primary elementor-mcp-bulk-save"><?php esc_html_e( 'Save Changes', 'elphmcp' ); ?></button>
	</div>

	<div class="elementor-mcp-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Tool platforms', 'elphmcp' ); ?>">
		<?php $elphmcp_first = true; ?>
		<?php foreach ( $elphmcp_tabs as $elphmcp_tab_id => $elphmcp_tab_label ) : ?>
			<button
				type="button"
				class="elementor-mcp-subtab <?php echo esc_attr( $elphmcp_first ? 'is-active' : '' ); ?>"
				role="tab"
				data-tab="<?php echo esc_attr( $elphmcp_tab_id ); ?>"
				aria-selected="<?php echo esc_attr( $elphmcp_first ? 'true' : 'false' ); ?>"
				aria-controls="elphmcp-tabpanel-<?php echo esc_attr( $elphmcp_tab_id ); ?>"
			>
				<span class="elementor-mcp-subtab-label"><?php echo esc_html( $elphmcp_tab_label ); ?></span>
				<span class="elementor-mcp-subtab-count">
					<?php
					printf(
						/* translators: %1$d: enabled, %2$d: total */
						esc_html__( '%1$d / %2$d', 'elphmcp' ),
						(int) $elphmcp_tab_counts[ $elphmcp_tab_id ]['enabled'],
						(int) $elphmcp_tab_counts[ $elphmcp_tab_id ]['total']
					);
					?>
				</span>
			</button>
			<?php $elphmcp_first = false; ?>
		<?php endforeach; ?>
	</div>

	<?php $elphmcp_first_panel = true; ?>
	<?php foreach ( $elphmcp_buckets as $elphmcp_tab_id => $elphmcp_tab_cats ) : ?>
		<div
			class="elementor-mcp-tabpanel <?php echo esc_attr( $elphmcp_first_panel ? 'is-active' : '' ); ?>"
			id="elphmcp-tabpanel-<?php echo esc_attr( $elphmcp_tab_id ); ?>"
			role="tabpanel"
			data-tab="<?php echo esc_attr( $elphmcp_tab_id ); ?>"
		>
			<?php if ( 'elementor' === $elphmcp_tab_id && ! $elphmcp_elementor_active ) : ?>
			<div class="notice notice-warning inline elementor-mcp-elementor-inactive">
				<p>
					<?php esc_html_e( 'Elementor is not active. Install and activate Elementor to use these tools.', 'elphmcp' ); ?>
					<a href="<?php echo esc_url( self_admin_url( 'plugin-install.php?s=Elementor&tab=search&type=term' ) ); ?>">
						<?php esc_html_e( 'Install Elementor', 'elphmcp' ); ?>
					</a>
				</p>
			</div>
			<?php endif; ?>
			<?php
			// Plugin-integration explainer: rendered once at the very top of the
			// tab, above every category section. The note text lives on the
			// category data (first category that carries one wins).
			$elphmcp_tab_note = '';
			foreach ( $elphmcp_tab_cats as $elphmcp_note_cat ) {
				if ( ! empty( $elphmcp_note_cat['note'] ) ) {
					$elphmcp_tab_note = (string) $elphmcp_note_cat['note'];
					break;
				}
			}
			?>
			<?php if ( '' !== $elphmcp_tab_note ) : ?>
				<p class="elementor-mcp-cat-note elementor-mcp-tab-note">
					<span class="elementor-mcp-cat-note-icon" aria-hidden="true">
						<svg viewBox="0 0 20 20" width="15" height="15"><path fill="currentColor" d="M10 2a8 8 0 100 16 8 8 0 000-16zm1 12H9v-4h2v4zm0-6H9V6h2v2z"/></svg>
					</span>
					<span><?php echo esc_html( $elphmcp_tab_note ); ?></span>
				</p>
			<?php endif; ?>
			<?php
			// Render one category (the "plugin card"): header + toggle grid.
			// Defined once and reused for both ungrouped categories (inline) and
			// grouped ones (nested under a group heading on the Plugins tab).
			$elphmcp_render_category = function ( $elphmcp_category_id, $elphmcp_category ) use ( $elphmcp_disabled, $elphmcp_elementor_active, $elphmcp_badge_labels, $elphmcp_is_pro, $elphmcp_upgrade_url ) {
				?>
				<div class="elementor-mcp-category <?php echo esc_attr( ! empty( $elphmcp_category['danger'] ) ? 'is-danger' : '' ); ?>" data-category="<?php echo esc_attr( $elphmcp_category_id ); ?>">
					<?php
					$elphmcp_cat_total   = count( $elphmcp_category['tools'] );
					$elphmcp_cat_enabled = 0;
					foreach ( $elphmcp_category['tools'] as $elphmcp_slug => $elphmcp_tool ) {
						if ( ! in_array( $elphmcp_slug, $elphmcp_disabled, true ) ) {
							$elphmcp_cat_enabled++;
						}
					}
					$elphmcp_grid_id       = 'elphmcp-cat-' . $elphmcp_category_id;
					$elphmcp_cat_unavailable = ( ! $elphmcp_elementor_active && ELPHMCP_Admin::is_elementor_category( $elphmcp_category ) );
					?>
					<div class="elementor-mcp-category-header">
						<button
							type="button"
							class="elementor-mcp-category-toggle"
							aria-expanded="true"
							aria-controls="<?php echo esc_attr( $elphmcp_grid_id ); ?>"
						>
							<span class="elementor-mcp-category-chevron" aria-hidden="true">
								<svg viewBox="0 0 20 20" width="14" height="14"><path d="M6 8l4 4 4-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
							</span>
							<span class="elementor-mcp-category-title"><?php echo esc_html( $elphmcp_category['label'] ); ?></span>
							<?php if ( ! empty( $elphmcp_category['pro'] ) ) : ?>
								<span class="elementor-mcp-badge elementor-mcp-badge--pro"><?php esc_html_e( 'Pro', 'elphmcp' ); ?></span>
							<?php endif; ?>
							<span class="elementor-mcp-category-count">
								<?php
								printf(
									/* translators: %1$d: enabled, %2$d: total */
									esc_html__( '%1$d / %2$d', 'elphmcp' ),
									(int) $elphmcp_cat_enabled,
									(int) $elphmcp_cat_total
								);
								?>
							</span>
						</button>
						<?php if ( ! empty( $elphmcp_category['pro'] ) && ! $elphmcp_is_pro ) : ?>
							<a class="elementor-mcp-cat-upgrade" href="<?php echo esc_url( $elphmcp_upgrade_url ); ?>" target="_blank" rel="noopener noreferrer">
								<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
								<?php esc_html_e( 'Requires ELPHMCP Pro, Upgrade', 'elphmcp' ); ?>
							</a>
						<?php endif; ?>
						<?php if ( empty( $elphmcp_category['pro'] ) || $elphmcp_is_pro ) : ?>
							<span class="elementor-mcp-cat-toggle-group" role="group" aria-label="<?php esc_attr_e( 'Toggle all tools in this section', 'elphmcp' ); ?>">
								<button type="button" class="elementor-mcp-cat-btn elementor-mcp-cat-enable-all"><?php esc_html_e( 'All', 'elphmcp' ); ?></button>
								<button type="button" class="elementor-mcp-cat-btn elementor-mcp-cat-disable-all"><?php esc_html_e( 'None', 'elphmcp' ); ?></button>
							</span>
						<?php endif; ?>
					</div>

					<?php
					// Dispatcher-style categories (plugin integrations) lay their
					// cards out two-up with operation pills; the explanatory note
					// is rendered once at the top of the tab (see above).
					$elphmcp_first_tool = reset( $elphmcp_category['tools'] );
					$elphmcp_has_ops    = ! empty( $elphmcp_first_tool['operations'] );
					?>
					<?php
					// Section-level notice (e.g. the Astra + Spectra heads-up about
					// Spectra's File Generation setting). Only rendered when the category
					// carries one, so it appears only when actionable.
					if ( ! empty( $elphmcp_category['notice'] ) && ! empty( $elphmcp_category['notice']['message'] ) ) :
						$elphmcp_notice_type = $elphmcp_category['notice']['type'] ?? 'info';
						?>
					<div class="elementor-mcp-cat-notice is-<?php echo esc_attr( $elphmcp_notice_type ); ?>">
						<span class="elementor-mcp-cat-notice-icon" aria-hidden="true">
							<svg viewBox="0 0 20 20" width="16" height="16"><path fill="currentColor" d="M10 1.6a8.4 8.4 0 100 16.8 8.4 8.4 0 000-16.8zM11 14H9v-2h2v2zm0-4H9V5h2v5z"/></svg>
						</span>
						<span><?php echo esc_html( $elphmcp_category['notice']['message'] ); ?></span>
					</div>
					<?php endif; ?>
					<div class="elementor-mcp-tools-grid <?php echo esc_attr( $elphmcp_has_ops ? 'is-two-up' : '' ); ?>" id="<?php echo esc_attr( $elphmcp_grid_id ); ?>">
						<?php foreach ( $elphmcp_category['tools'] as $elphmcp_slug => $elphmcp_tool ) : ?>
							<?php
							$elphmcp_is_enabled = ! in_array( $elphmcp_slug, $elphmcp_disabled, true );
							// A tool is unavailable when its whole platform is off (Elementor
							// inactive) OR the tool carries an explicit availability flag that
							// is false (e.g. the Astra tools when Astra is not the active
							// theme, the Spectra tools when the Spectra plugin is inactive).
							$elphmcp_tool_unavailable = $elphmcp_cat_unavailable
								|| ( array_key_exists( 'available', $elphmcp_tool ) && ! $elphmcp_tool['available'] );
							?>
							<label class="elementor-mcp-tool-card <?php echo esc_attr( ( $elphmcp_is_enabled ? 'is-enabled' : 'is-disabled' ) . ( $elphmcp_tool_unavailable ? ' is-unavailable' : '' ) ); ?>">
								<input
									type="checkbox"
									name="<?php echo esc_attr( ELPHMCP_Admin::OPTION_DISABLED_TOOLS ); ?>[]"
									value="<?php echo esc_attr( $elphmcp_slug ); ?>"
									data-stored-enabled="<?php echo esc_attr( in_array( $elphmcp_slug, $elphmcp_disabled, true ) ? '0' : '1' ); ?>"
									<?php checked( $elphmcp_is_enabled ); ?>
									<?php disabled( $elphmcp_tool_unavailable ); ?>
								/>
								<span class="elementor-mcp-toggle" aria-hidden="true">
									<span class="elementor-mcp-toggle-track"></span>
								</span>
								<span class="elementor-mcp-tool-info">
									<span class="elementor-mcp-tool-name">
										<?php echo esc_html( $elphmcp_tool['label'] ); ?>
										<?php foreach ( $elphmcp_tool['badges'] as $elphmcp_badge ) : ?>
											<span class="elementor-mcp-badge elementor-mcp-badge--<?php echo esc_attr( $elphmcp_badge ); ?>">
												<?php echo esc_html( $elphmcp_badge_labels[ $elphmcp_badge ] ?? $elphmcp_badge ); ?>
											</span>
										<?php endforeach; ?>
									</span>
									<span class="elementor-mcp-tool-desc"><?php echo esc_html( $elphmcp_tool['description'] ); ?></span>
									<?php if ( $elphmcp_tool_unavailable && ! empty( $elphmcp_tool['unavailable_note'] ) ) : ?>
										<span class="elementor-mcp-tool-unavailable-note"><?php echo esc_html( $elphmcp_tool['unavailable_note'] ); ?></span>
									<?php endif; ?>
									<?php if ( ! empty( $elphmcp_tool['operations'] ) ) : ?>
										<span class="elementor-mcp-tool-ops">
											<span class="elementor-mcp-tool-ops-label">
												<?php
												printf(
													/* translators: %d: number of operations */
													esc_html( _n( '%d operation', '%d operations', count( $elphmcp_tool['operations'] ), 'elphmcp' ) ),
													count( $elphmcp_tool['operations'] )
												);
												?>
											</span>
											<span class="elementor-mcp-op-pills">
												<?php foreach ( $elphmcp_tool['operations'] as $elphmcp_op ) : ?>
													<span class="elementor-mcp-op-pill"><?php echo esc_html( $elphmcp_op ); ?></span>
												<?php endforeach; ?>
											</span>
										</span>
									<?php endif; ?>
									<code class="elementor-mcp-tool-slug"><?php echo esc_html( $elphmcp_slug ); ?></code>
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
			$elphmcp_group_defs = ELPHMCP_Admin::plugin_groups();
			$elphmcp_grouped    = array();
			$elphmcp_ungrouped  = array();
			foreach ( $elphmcp_tab_cats as $elphmcp_cid => $elphmcp_cat ) {
				if ( ! empty( $elphmcp_cat['group'] ) && isset( $elphmcp_group_defs[ $elphmcp_cat['group'] ] ) ) {
					$elphmcp_grouped[ $elphmcp_cat['group'] ][ $elphmcp_cid ] = $elphmcp_cat;
				} else {
					$elphmcp_ungrouped[ $elphmcp_cid ] = $elphmcp_cat;
				}
			}

			// Ungrouped categories first (unchanged layout for non-Plugins tabs).
			foreach ( $elphmcp_ungrouped as $elphmcp_category_id => $elphmcp_category ) {
				$elphmcp_render_category( $elphmcp_category_id, $elphmcp_category );
			}

			// Then each non-empty group, in registry order.
			foreach ( $elphmcp_group_defs as $elphmcp_gid => $elphmcp_gdef ) :
				if ( empty( $elphmcp_grouped[ $elphmcp_gid ] ) ) {
					continue;
				}
				$elphmcp_g_total   = 0;
				$elphmcp_g_enabled = 0;
				foreach ( $elphmcp_grouped[ $elphmcp_gid ] as $elphmcp_gcat ) {
					foreach ( $elphmcp_gcat['tools'] as $elphmcp_gslug => $elphmcp_gunused ) {
						$elphmcp_g_total++;
						if ( ! in_array( $elphmcp_gslug, $elphmcp_disabled, true ) ) {
							$elphmcp_g_enabled++;
						}
					}
				}
				?>
				<div class="elementor-mcp-plugin-group" data-group="<?php echo esc_attr( $elphmcp_gid ); ?>">
					<div class="elementor-mcp-plugin-group-head">
						<span class="elementor-mcp-plugin-group-title"><?php echo esc_html( $elphmcp_gdef['label'] ); ?></span>
						<?php if ( ! empty( $elphmcp_gdef['desc'] ) ) : ?>
							<span class="elementor-mcp-plugin-group-desc"><?php echo esc_html( $elphmcp_gdef['desc'] ); ?></span>
						<?php endif; ?>
						<span class="elementor-mcp-plugin-group-count">
							<?php
							printf(
								/* translators: %1$d: enabled, %2$d: total */
								esc_html__( '%1$d / %2$d', 'elphmcp' ),
								(int) $elphmcp_g_enabled,
								(int) $elphmcp_g_total
							);
							?>
						</span>
					</div>
					<div class="elementor-mcp-plugin-group-body">
						<?php
						foreach ( $elphmcp_grouped[ $elphmcp_gid ] as $elphmcp_category_id => $elphmcp_category ) {
							$elphmcp_render_category( $elphmcp_category_id, $elphmcp_category );
						}
						?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php $elphmcp_first_panel = false; ?>
	<?php endforeach; ?>

	<?php submit_button( __( 'Save Changes', 'elphmcp' ) ); ?>
</form>
