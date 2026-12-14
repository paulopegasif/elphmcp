<?php
/**
 * Tools tab view for the ELPHMCP admin settings page.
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

// Badges say what a tool does to the site. "elementor-pro" means the tool needs
// Elementor Pro (a third-party plugin). The internal "pro" badge (an upstream
// paid-tier marker) and the "free" badge are not rendered: there is no paid
// tier, so neither says anything.
$elphmcp_hidden_badges = array( 'pro', 'free' );
$elphmcp_badge_labels  = array(
	'elementor-pro' => __( 'requires Elementor Pro', 'elphmcp' ),
	'read-only'     => __( 'read-only', 'elphmcp' ),
	'destructive'   => __( 'destructive', 'elphmcp' ),
	'visual'        => __( 'visual check', 'elphmcp' ),
	'default-off'   => __( 'off by default', 'elphmcp' ),
);
$elphmcp_badge_classes = array(
	'elementor-pro' => 'elph-badge--requires',
	'read-only'     => 'elph-badge--read-only',
	'destructive'   => 'elph-badge--destructive',
	'visual'        => 'elph-badge--visual',
	'default-off'   => 'elph-badge--default-off',
);
$elphmcp_default_off   = array_flip( ELPHMCP_Admin::default_disabled_tool_slugs( $elphmcp_all_tools ) );
?>

<form method="post" action="options.php" id="elementor-mcp-tools-form">
	<?php settings_fields( ELPHMCP_Admin::SETTINGS_GROUP ); ?>

	<div class="elph-page-head">
		<div>
			<h2><?php esc_html_e( 'Tools', 'elphmcp' ); ?></h2>
			<p><?php esc_html_e( 'Choose what an agent can call on this site. Sensitive tools ship turned off and carry the “off by default” badge.', 'elphmcp' ); ?></p>
		</div>
		<div class="elph-actions elph-tools-js">
			<button type="button" class="elph-btn elph-btn--secondary elph-btn--sm elementor-mcp-enable-all"><?php esc_html_e( 'Enable all', 'elphmcp' ); ?></button>
			<button type="button" class="elph-btn elph-btn--secondary elph-btn--sm elementor-mcp-disable-all"><?php esc_html_e( 'Disable all', 'elphmcp' ); ?></button>
		</div>
	</div>

	<div class="elph-mode-cards">
	<div class="elph-card elph-mode-card">
		<label class="elementor-mcp-low-mode-toggle elph-mode-toggle">
			<span>
				<span class="elph-card-title" id="elphmcp-mode-compact"><?php esc_html_e( 'Compact mode', 'elphmcp' ); ?></span>
				<span class="elph-muted" id="elphmcp-mode-compact-desc">
					<?php
					printf(
						/* translators: 1: list-tools, 2: get-tool-schema, 3: call-tool (tool names in code tags). */
						esc_html__( 'Exposes only %1$s, %2$s and %3$s, for clients that cap the number of tools. Uses less of the agent\'s context. The toggles below still apply: call-tool refuses any tool you turn off. Reconnect your client after changing this.', 'elphmcp' ),
						'<code>list-tools</code>',
						'<code>get-tool-schema</code>',
						'<code>call-tool</code>'
					);
					?>
				</span>
			</span>
			<input type="hidden" name="<?php echo esc_attr( ELPHMCP_Plugin::OPTION_DISPATCHER_MODE ); ?>" value="0" />
			<input
				type="checkbox"
				role="switch"
				name="<?php echo esc_attr( ELPHMCP_Plugin::OPTION_DISPATCHER_MODE ); ?>"
				value="1"
				aria-labelledby="elphmcp-mode-compact"
				aria-describedby="elphmcp-mode-compact-desc"
				<?php checked( $elphmcp_compact_mode ); ?>
			/>
			<span class="elementor-mcp-toggle" aria-hidden="true"><span class="elementor-mcp-toggle-track"></span></span>
		</label>
	</div>

	<?php if ( class_exists( 'ELPHMCP_Themer_Module' ) && ELPHMCP_Themer_Module::is_enabled() ) : ?>
		<?php $elphmcp_themer_php_on = '1' === (string) get_option( ELPHMCP_Themer_PHP::OPTION_ENABLED, '0' ); ?>
		<div class="elph-card elph-mode-card">
			<label class="elementor-mcp-low-mode-toggle elph-mode-toggle">
				<span>
					<span class="elph-card-title" id="elphmcp-mode-themer"><?php esc_html_e( 'Themer PHP templates (advanced)', 'elphmcp' ); ?></span>
					<span class="elph-muted" id="elphmcp-mode-themer-desc"><?php esc_html_e( 'Lets agents write raw PHP header, footer, single and archive templates into a validated sandbox. You choose which template uses them. Also shows the “PHP Templates” screen under the ELPHMCP Themer menu. Its 5 tools stay off until you turn them on below.', 'elphmcp' ); ?></span>
				</span>
				<input type="hidden" name="<?php echo esc_attr( ELPHMCP_Themer_PHP::OPTION_ENABLED ); ?>" value="0" />
				<input
					type="checkbox"
					role="switch"
					name="<?php echo esc_attr( ELPHMCP_Themer_PHP::OPTION_ENABLED ); ?>"
					value="1"
					aria-labelledby="elphmcp-mode-themer"
					aria-describedby="elphmcp-mode-themer-desc"
					<?php checked( $elphmcp_themer_php_on ); ?>
				/>
				<span class="elementor-mcp-toggle" aria-hidden="true"><span class="elementor-mcp-toggle-track"></span></span>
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
	<div class="elph-card elph-mode-card">
		<label class="elementor-mcp-low-mode-toggle elph-mode-toggle">
			<span>
				<span class="elph-card-title" id="elphmcp-mode-visual"><?php esc_html_e( 'Automatic visual verification', 'elphmcp' ); ?></span>
				<span class="elph-muted" id="elphmcp-mode-visual-desc"><?php esc_html_e( 'Renders the page in a headless browser before and after each agent edit and attaches the difference to that entry in History. Each render takes seconds, so page writes get slower. The screenshot and diff tools work on demand either way.', 'elphmcp' ); ?></span>
			</span>
			<input type="hidden" name="<?php echo esc_attr( ELPHMCP_Visual_Ledger::OPTION_ENABLED ); ?>" value="0" />
			<input
				type="checkbox"
				role="switch"
				name="<?php echo esc_attr( ELPHMCP_Visual_Ledger::OPTION_ENABLED ); ?>"
				value="1"
				aria-labelledby="elphmcp-mode-visual"
				aria-describedby="elphmcp-mode-visual-desc"
				<?php checked( $elphmcp_visual_auto_on ); ?>
			/><?php // Deliberately NOT disabled when the sidecar is missing: the hidden 0 still posts, so a disabled box would silently clear this setting every time the Tools form is saved. Nothing runs without the sidecar anyway. ?>
			<span class="elementor-mcp-toggle" aria-hidden="true"><span class="elementor-mcp-toggle-track"></span></span>
		</label>

		<div class="elph-visual-setup">
			<div class="elph-visual-status">
				<?php if ( $elphmcp_visual_ready ) : ?>
					<span class="elph-pill elph-pill--ok"><?php esc_html_e( 'Sidecar ready', 'elphmcp' ); ?></span>
					<span>
						<?php
						printf(
							/* translators: %s: absolute path to the node binary. */
							esc_html__( 'Using Node at %s', 'elphmcp' ),
							'<code>' . esc_html( $elphmcp_visual_found ) . '</code>'
						);
						?>
					</span>
				<?php else : ?>
					<span class="elph-pill elph-pill--warn"><?php esc_html_e( 'Sidecar unavailable', 'elphmcp' ); ?></span>
					<span><?php echo esc_html( $elphmcp_visual_reason ); ?></span>
				<?php endif; ?>
			</div>
			<div class="elph-visual-field">
				<label for="elphmcp-visual-node-path"><?php esc_html_e( 'Node.js binary path', 'elphmcp' ); ?></label>
				<input
					type="text"
					class="elph-input elph-mono"
					id="elphmcp-visual-node-path"
					name="<?php echo esc_attr( ELPHMCP_Visual_Runner::NODE_PATH_OPTION ); ?>"
					value="<?php echo esc_attr( $elphmcp_visual_node ); ?>"
					placeholder="/usr/local/bin/node"
					spellcheck="false"
					aria-describedby="elphmcp-visual-node-path-desc"
				/>
				<span class="elph-muted" id="elphmcp-visual-node-path-desc"><?php esc_html_e( 'Leave empty to detect it automatically. Only an absolute path is accepted.', 'elphmcp' ); ?></span>
			</div>
		</div>
	</div>
	</div><!-- .elph-mode-cards -->

	<?php if ( $elphmcp_compact_mode ) : ?>
		<div class="elph-note elph-tools-note">
			<?php esc_html_e( 'Compact mode is on. Your client sees only list-tools, get-tool-schema and call-tool. The toggles below control what call-tool may run.', 'elphmcp' ); ?>
		</div>
	<?php endif; ?>

	<div class="elph-tools-bar">
		<div class="elementor-mcp-subtabs elph-seg" role="tablist" aria-label="<?php esc_attr_e( 'Tool platforms', 'elphmcp' ); ?>">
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
					<?php echo esc_html( $elphmcp_tab_label ); ?>
					<span class="elph-count"><span class="elph-on"><?php echo (int) $elphmcp_tab_counts[ $elphmcp_tab_id ]['enabled']; ?></span>/<?php echo (int) $elphmcp_tab_counts[ $elphmcp_tab_id ]['total']; ?></span>
				</button>
				<?php $elphmcp_first = false; ?>
			<?php endforeach; ?>
		</div>
		<?php // No name attribute: the filter is never part of what the form submits. ?>
		<input
			type="search"
			class="elph-input elph-tools-search elph-tools-js"
			id="elphmcp-tools-search"
			placeholder="<?php esc_attr_e( 'Search tools…', 'elphmcp' ); ?>"
			aria-label="<?php esc_attr_e( 'Search tools in all platforms', 'elphmcp' ); ?>"
			autocomplete="off"
			spellcheck="false"
		/>
	</div>
	<p
		class="elph-muted elph-search-status"
		role="status"
		data-one="<?php esc_attr_e( '1 tool found. The all, none, enable and disable buttons apply to it only.', 'elphmcp' ); ?>"
		<?php /* translators: %d: number of matching tools. */ ?>
		data-many="<?php esc_attr_e( '%d tools found. The all, none, enable and disable buttons apply to these only.', 'elphmcp' ); ?>"
	></p>
	<div class="elph-empty elph-search-empty" hidden>
		<h3><?php esc_html_e( 'No tool found', 'elphmcp' ); ?></h3>
		<p><?php esc_html_e( 'No tool name or description contains this text, in any platform.', 'elphmcp' ); ?></p>
		<button type="button" class="elph-btn elph-btn--secondary elph-search-clear"><?php esc_html_e( 'Clear search', 'elphmcp' ); ?></button>
	</div>

	<?php $elphmcp_first_panel = true; ?>
	<?php foreach ( $elphmcp_buckets as $elphmcp_tab_id => $elphmcp_tab_cats ) : ?>
		<div
			class="elementor-mcp-tabpanel <?php echo esc_attr( $elphmcp_first_panel ? 'is-active' : '' ); ?>"
			id="elphmcp-tabpanel-<?php echo esc_attr( $elphmcp_tab_id ); ?>"
			role="tabpanel"
			aria-label="<?php echo esc_attr( $elphmcp_tabs[ $elphmcp_tab_id ] ?? $elphmcp_tab_id ); ?>"
			data-tab="<?php echo esc_attr( $elphmcp_tab_id ); ?>"
		>
			<h3 class="elph-panel-title"><?php echo esc_html( $elphmcp_tabs[ $elphmcp_tab_id ] ?? $elphmcp_tab_id ); ?></h3>
			<?php if ( 'elementor' === $elphmcp_tab_id && ! $elphmcp_elementor_active ) : ?>
			<div class="elph-note elph-note--warn elph-tools-note">
				<?php esc_html_e( 'Elementor is not active. Install and activate Elementor to use these tools.', 'elphmcp' ); ?>
				<a href="<?php echo esc_url( self_admin_url( 'plugin-install.php?s=Elementor&tab=search&type=term' ) ); ?>"><?php esc_html_e( 'Install Elementor', 'elphmcp' ); ?></a>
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
				<div class="elph-note elph-tools-note elph-tab-note"><?php echo esc_html( $elphmcp_tab_note ); ?></div>
			<?php endif; ?>
			<?php
			// Render one category: a bordered list with a header and one row per tool.
			// Defined once and reused for both ungrouped categories (inline) and
			// grouped ones (nested under a group heading on the Plugins tab).
			$elphmcp_render_category = function ( $elphmcp_category_id, $elphmcp_category ) use ( $elphmcp_disabled, $elphmcp_elementor_active, $elphmcp_badge_labels, $elphmcp_badge_classes, $elphmcp_hidden_badges, $elphmcp_default_off ) {
				$elphmcp_cat_total       = count( $elphmcp_category['tools'] );
				$elphmcp_cat_enabled     = count( array_diff( array_keys( $elphmcp_category['tools'] ), $elphmcp_disabled ) );
				$elphmcp_grid_id         = 'elphmcp-cat-' . $elphmcp_category_id;
				$elphmcp_cat_unavailable = ( ! $elphmcp_elementor_active && ELPHMCP_Admin::is_elementor_category( $elphmcp_category ) );
				?>
				<div class="elementor-mcp-category elph-list elph-tool-list <?php echo esc_attr( ! empty( $elphmcp_category['danger'] ) ? 'is-danger' : '' ); ?>" data-category="<?php echo esc_attr( $elphmcp_category_id ); ?>">
					<div class="elph-list-head">
						<button
							type="button"
							class="elementor-mcp-category-toggle"
							aria-expanded="true"
							aria-controls="<?php echo esc_attr( $elphmcp_grid_id ); ?>"
						>
							<span class="elementor-mcp-category-chevron" aria-hidden="true">
								<svg viewBox="0 0 20 20" width="14" height="14"><path d="M6 8l4 4 4-4" fill="none" stroke="currentColor" stroke-width="2"/></svg>
							</span>
							<span class="elph-tool-list-title"><?php echo esc_html( $elphmcp_category['label'] ); ?></span>
						</button>
						<span class="elph-tool-list-meta">
							<span class="elementor-mcp-category-count">
								<?php
								printf(
									/* translators: 1: number of enabled tools, 2: total number of tools in the section. */
									esc_html__( '%1$s of %2$s enabled', 'elphmcp' ),
									'<span class="elph-on">' . (int) $elphmcp_cat_enabled . '</span>',
									(int) $elphmcp_cat_total
								);
								?>
							</span>
							<span class="elph-tool-list-bulk elph-tools-js" role="group" aria-label="<?php echo esc_attr( $elphmcp_category['label'] ); ?>">
								<button type="button" class="elementor-mcp-cat-enable-all" aria-label="<?php /* translators: %s: section name. */ echo esc_attr( sprintf( __( 'Enable all: %s', 'elphmcp' ), $elphmcp_category['label'] ) ); ?>"><?php esc_html_e( 'all', 'elphmcp' ); ?></button>
								<button type="button" class="elementor-mcp-cat-disable-all" aria-label="<?php /* translators: %s: section name. */ echo esc_attr( sprintf( __( 'Disable all: %s', 'elphmcp' ), $elphmcp_category['label'] ) ); ?>"><?php esc_html_e( 'none', 'elphmcp' ); ?></button>
							</span>
						</span>
					</div>

					<?php
					// Section-level notice (e.g. the Astra + Spectra heads-up about
					// Spectra's File Generation setting). Only rendered when the category
					// carries one, so it appears only when actionable.
					if ( ! empty( $elphmcp_category['notice'] ) && ! empty( $elphmcp_category['notice']['message'] ) ) :
						$elphmcp_notice_type = $elphmcp_category['notice']['type'] ?? 'info';
						?>
						<div class="elph-note <?php echo esc_attr( 'warning' === $elphmcp_notice_type ? 'elph-note--warn' : '' ); ?> elph-tool-list-note"><?php echo esc_html( $elphmcp_category['notice']['message'] ); ?></div>
					<?php endif; ?>
					<div class="elph-tool-rows" id="<?php echo esc_attr( $elphmcp_grid_id ); ?>">
						<?php foreach ( $elphmcp_category['tools'] as $elphmcp_slug => $elphmcp_tool ) : ?>
							<?php
							$elphmcp_is_enabled = ! in_array( $elphmcp_slug, $elphmcp_disabled, true );
							// A tool is unavailable when its whole platform is off (Elementor
							// inactive) OR the tool carries an explicit availability flag that
							// is false (e.g. the Astra tools when Astra is not the active
							// theme, the Spectra tools when the Spectra plugin is inactive).
							$elphmcp_tool_unavailable = $elphmcp_cat_unavailable
								|| ( array_key_exists( 'available', $elphmcp_tool ) && ! $elphmcp_tool['available'] );
							// Identifier without the shared ability namespace.
							$elphmcp_name    = preg_replace( '#^elphmcp/#', '', $elphmcp_slug );
							$elphmcp_dom_id  = 'elphmcp-tool-' . sanitize_html_class( $elphmcp_name );
							$elphmcp_badges  = array_diff( $elphmcp_tool['badges'], $elphmcp_hidden_badges );
							if ( 'visual' === $elphmcp_category_id ) {
								$elphmcp_badges[] = 'visual';
							}
							if ( isset( $elphmcp_default_off[ $elphmcp_slug ] ) ) {
								$elphmcp_badges[] = 'default-off';
							}
							?>
							<label
								class="elementor-mcp-tool-card elph-row <?php echo esc_attr( ( $elphmcp_is_enabled ? 'is-enabled' : 'is-disabled' ) . ( $elphmcp_tool_unavailable ? ' is-unavailable' : '' ) ); ?>"
								data-search="<?php echo esc_attr( $elphmcp_slug . ' ' . $elphmcp_tool['label'] . ' ' . $elphmcp_tool['description'] ); ?>"
							>
								<span>
									<span class="elph-row-name">
										<span id="<?php echo esc_attr( $elphmcp_dom_id ); ?>"><?php echo esc_html( $elphmcp_name ); ?></span>
										<?php foreach ( $elphmcp_badges as $elphmcp_badge ) : ?>
											<span class="elph-badge <?php echo esc_attr( $elphmcp_badge_classes[ $elphmcp_badge ] ?? '' ); ?>"><?php echo esc_html( $elphmcp_badge_labels[ $elphmcp_badge ] ?? $elphmcp_badge ); ?></span>
										<?php endforeach; ?>
									</span>
									<span class="elph-row-desc" id="<?php echo esc_attr( $elphmcp_dom_id ); ?>-desc"><b><?php echo esc_html( $elphmcp_tool['label'] ); ?></b> · <?php echo esc_html( $elphmcp_tool['description'] ); ?></span>
									<?php if ( $elphmcp_tool_unavailable && ! empty( $elphmcp_tool['unavailable_note'] ) ) : ?>
										<span class="elph-tool-unavailable"><?php echo esc_html( $elphmcp_tool['unavailable_note'] ); ?></span>
									<?php endif; ?>
									<?php if ( ! empty( $elphmcp_tool['operations'] ) ) : ?>
										<span class="elph-tool-ops">
											<span class="elph-count">
												<?php
												printf(
													/* translators: %d: number of operations */
													esc_html( _n( '%d operation', '%d operations', count( $elphmcp_tool['operations'] ), 'elphmcp' ) ),
													count( $elphmcp_tool['operations'] )
												);
												?>
											</span>
											<?php foreach ( $elphmcp_tool['operations'] as $elphmcp_op ) : ?>
												<span class="elph-tool-op"><?php echo esc_html( $elphmcp_op ); ?></span>
											<?php endforeach; ?>
										</span>
									<?php endif; ?>
								</span>
								<?php if ( $elphmcp_tool_unavailable && $elphmcp_is_enabled ) : ?>
									<?php // A disabled checkbox is never posted, and the sanitizer stores every slug that is not posted as disabled. Post it here so saving keeps the stored state. ?>
									<input type="hidden" name="<?php echo esc_attr( ELPHMCP_Admin::OPTION_DISABLED_TOOLS ); ?>[]" value="<?php echo esc_attr( $elphmcp_slug ); ?>" />
								<?php endif; ?>
								<input
									type="checkbox"
									role="switch"
									name="<?php echo esc_attr( ELPHMCP_Admin::OPTION_DISABLED_TOOLS ); ?>[]"
									value="<?php echo esc_attr( $elphmcp_slug ); ?>"
									data-stored-enabled="<?php echo esc_attr( $elphmcp_is_enabled ? '1' : '0' ); ?>"
									aria-labelledby="<?php echo esc_attr( $elphmcp_dom_id ); ?>"
									aria-describedby="<?php echo esc_attr( $elphmcp_dom_id ); ?>-desc"
									<?php checked( $elphmcp_is_enabled ); ?>
									<?php disabled( $elphmcp_tool_unavailable ); ?>
								/>
								<span class="elementor-mcp-toggle" aria-hidden="true"><span class="elementor-mcp-toggle-track"></span></span>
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
					<div class="elph-group-head">
						<h3><?php echo esc_html( $elphmcp_gdef['label'] ); ?></h3>
						<?php if ( ! empty( $elphmcp_gdef['desc'] ) ) : ?>
							<span class="elph-muted"><?php echo esc_html( $elphmcp_gdef['desc'] ); ?></span>
						<?php endif; ?>
						<span class="elph-count elementor-mcp-plugin-group-count"><span class="elph-on"><?php echo (int) $elphmcp_g_enabled; ?></span>/<?php echo (int) $elphmcp_g_total; ?></span>
					</div>
					<div>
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

	<?php // Without JavaScript the status and Discard stay hidden and Save works on its own. ?>
	<div class="elph-savebar">
		<span class="elph-savebar-status">
			<strong
				class="elph-unsaved elph-tools-js"
				role="status"
				data-none="<?php esc_attr_e( 'No unsaved changes', 'elphmcp' ); ?>"
				data-one="<?php esc_attr_e( '1 unsaved change', 'elphmcp' ); ?>"
				<?php /* translators: %d: number of unsaved changes. */ ?>
				data-many="<?php esc_attr_e( '%d unsaved changes', 'elphmcp' ); ?>"
			><?php esc_html_e( 'No unsaved changes', 'elphmcp' ); ?></strong>
			<span class="elementor-mcp-tools-summary">
				<?php
				printf(
					/* translators: 1: number of enabled tools, 2: total number of tools. */
					esc_html__( '%1$s of %2$s tools enabled', 'elphmcp' ),
					'<span class="elph-on" data-saved="' . (int) $elphmcp_enabled_count . '">' . (int) $elphmcp_enabled_count . '</span>',
					(int) $elphmcp_total_count
				);
				?>
			</span>
		</span>
		<span class="elph-actions">
			<button type="button" class="elph-btn elph-btn--ghost elph-btn--sm elph-discard elph-tools-js" disabled><?php esc_html_e( 'Discard', 'elphmcp' ); ?></button>
			<button type="submit" class="elph-btn elph-btn--primary"><?php esc_html_e( 'Save changes', 'elphmcp' ); ?></button>
		</span>
	</div>
</form>
