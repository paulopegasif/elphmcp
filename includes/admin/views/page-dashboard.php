<?php
/**
 * Dashboard tab — the landing screen for ELPHMCP.
 *
 * Shows the headline stat cards (large format), a sneak-peek grid of every
 * feature area that doubles as fast navigation, and a help & resources panel. Included from ELPHMCP_Admin::render_page(),
 * so `$this` is the admin instance.
 *
 * @package ELPHMCP
 * @since   3.1.0
 *
 * @var ELPHMCP_Admin $this
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$elphmcp_page = ELPHMCP_Admin::PAGE_SLUG;

/**
 * Inline SVGs for the headline stat cards, keyed by the stat `key` returned by
 * ELPHMCP_Admin::get_dashboard_stats(). Kept here (not in the class) so the
 * data method stays markup-free.
 */
$elphmcp_stat_svgs = array(
	'tools'      => '<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M5 3a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2H5zM5 11a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2v-2a2 2 0 00-2-2H5zM11 5a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V5zM11 13a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>',
	'active'     => '<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/></svg>',
	'disabled'   => '<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM6 9a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/></svg>',
	'prompts'    => '<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd"/></svg>',
	'brand-kits' => '<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M2 5a2 2 0 012-2h3a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V5zm6.5 9.5L12 6l3.8 1.5a1 1 0 01.56 1.3l-3 7.5a2 2 0 01-2.6 1.1l-2.26-.9zM11 4a2 2 0 114 0 2 2 0 01-4 0z"/></svg>',
	'templates'  => '<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M3 4a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1V4zm0 5a1 1 0 011-1h6a1 1 0 011 1v7a1 1 0 01-1 1H4a1 1 0 01-1-1V9zm10 0a1 1 0 011-1h2a1 1 0 011 1v7a1 1 0 01-1 1h-2a1 1 0 01-1-1V9z"/></svg>',
);

/**
 * Feature sneak-peek cards. `href` is the destination; `show` gates visibility
 * (module-backed cards drop when their module is off, matching the tab nav).
 */
$elphmcp_features = array(
	array(
		'icon'  => 'dashicons-admin-tools',
		'title' => __( 'MCP Tools', 'elphmcp' ),
		'desc'  => sprintf(
			/* translators: %s: number of available MCP tools */
			__( 'Toggle the %s tools your AI client can call: Elementor, WordPress core, Gutenberg and more.', 'elphmcp' ),
			number_format_i18n( $this->get_total_tool_count() )
		),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-tools' ),
		'show'  => true,
	),
	array(
		'icon'  => 'dashicons-admin-links',
		'title' => __( 'Connection', 'elphmcp' ),
		'desc'  => __( 'Connect Claude, Cursor, the ChatGPT App and more, copy-paste configs, app passwords, and a one-click bundle.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-connection' ),
		'show'  => true,
	),
	array(
		'icon'  => 'dashicons-screenoptions',
		'title' => __( 'Modules', 'elphmcp' ),
		'desc'  => __( 'Turn big features on and off: Themer, Image Optimization, Prompts, Brand Kits, Memory and more.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-modules' ),
		'show'  => true,
	),
	array(
		'icon'  => 'dashicons-undo',
		'title' => __( 'History', 'elphmcp' ),
		'desc'  => __( 'Review every change your AI made and roll any of them back, a unified change ledger with one-click undo.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-history' ),
		'show'  => true,
	),
	array(
		'icon'  => 'dashicons-format-chat',
		'title' => __( 'AI Chat', 'elphmcp' ),
		'desc'  => __( 'Edit pages by chatting with AI right inside the Elementor and Gutenberg editors.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-ai-chat' ),
		'show'  => $this->ai_chat_tab_visible(),
	),
	array(
		'icon'  => 'dashicons-layout',
		'title' => __( 'ELPHMCP Themer', 'elphmcp' ),
		'desc'  => __( 'Build headers, footers, and dynamic layouts with any page builder, assigned by display conditions.', 'elphmcp' ),
		'href'  => admin_url( 'edit.php?post_type=elphmcp_theme_template' ),
		'show'  => class_exists( 'ELPHMCP_Themer_Module' ) && ELPHMCP_Themer_Module::is_enabled(),
	),
	array(
		'icon'  => 'dashicons-lightbulb',
		'title' => __( 'Prompts', 'elphmcp' ),
		'desc'  => __( 'A library of ready-to-use prompts for building pages, sections, and full sites with your AI client.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-prompts' ),
		'show'  => $this->module_tab_visible( 'prompts' ),
	),
	array(
		'icon'  => 'dashicons-art',
		'title' => __( 'Brand Kits', 'elphmcp' ),
		'desc'  => __( 'Apply curated color palettes and typography to your site\'s global styles in one click.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-brand-kits' ),
		'show'  => $this->module_tab_visible( 'brand-kits' ),
	),
	array(
		'icon'  => 'dashicons-admin-page',
		'title' => __( 'Templates', 'elphmcp' ),
		'desc'  => __( 'Import bundled Elementor templates into a page.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-templates' ),
		'show'  => $this->module_tab_visible( 'templates' ) && ELPHMCP_Admin::templates_library_available(),
	),
	array(
		'icon'  => 'dashicons-superhero',
		'title' => __( 'Skills', 'elphmcp' ),
		'desc'  => __( 'Install Claude Code skills that teach your AI how to build with this plugin like an expert.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-skills' ),
		'show'  => true,
	),
	array(
		'icon'  => 'dashicons-editor-code',
		'title' => __( 'PHP Sandbox', 'elphmcp' ),
		'desc'  => __( 'Review and activate AI-authored PHP snippets behind a human approval gate, nothing runs unattended.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-widgets' ),
		'show'  => true,
	),
);

?>

<div class="elphmcp-dash">

	<!-- Headline stats -->
	<section class="elphmcp-dash-stats" aria-label="<?php esc_attr_e( 'At a glance', 'elphmcp' ); ?>">
		<?php foreach ( $this->get_dashboard_stats() as $elphmcp_stat ) : ?>
			<div class="elphmcp-dash-stat">
				<span class="elphmcp-dash-stat-icon elphmcp-dash-stat-icon--<?php echo esc_attr( $elphmcp_stat['key'] ); ?>">
					<?php echo isset( $elphmcp_stat_svgs[ $elphmcp_stat['key'] ] ) ? $elphmcp_stat_svgs[ $elphmcp_stat['key'] ] : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, trusted inline SVG markup. ?>
				</span>
				<span class="elphmcp-dash-stat-body">
					<span class="elphmcp-dash-stat-value"><?php echo esc_html( number_format_i18n( $elphmcp_stat['value'] ) ); ?></span>
					<span class="elphmcp-dash-stat-label"><?php echo esc_html( $elphmcp_stat['label'] ); ?></span>
				</span>
			</div>
		<?php endforeach; ?>
	</section>

	<?php
	// Activity pulse: usage KPIs, change-ledger overview, most-used actions,
	// and the Sandbox item count.
	$elphmcp_has_usage   = class_exists( 'ELPHMCP_Pro_Usage' );
	$elphmcp_usage_local = $elphmcp_has_usage
		? ELPHMCP_Pro_Usage::local_summary()
		: array( 'templates' => 0, 'prompts' => 0 );

	// Change-ledger overview + most-used actions.
	$elphmcp_log       = class_exists( 'ELPHMCP_Change_Log' ) ? ELPHMCP_Change_Log::all() : array();
	$elphmcp_changes   = count( $elphmcp_log );
	$elphmcp_rolled    = 0;
	$elphmcp_last_ts   = 0;
	$elphmcp_action_ct = array();
	foreach ( $elphmcp_log as $elphmcp_e ) {
		if ( ! empty( $elphmcp_e['rolled_back'] ) ) {
			++$elphmcp_rolled;
		}
		if ( isset( $elphmcp_e['ts'] ) && (int) $elphmcp_e['ts'] > $elphmcp_last_ts ) {
			$elphmcp_last_ts = (int) $elphmcp_e['ts'];
		}
		$elphmcp_dom = isset( $elphmcp_e['domain'] ) ? (string) $elphmcp_e['domain'] : '';
		$elphmcp_act = isset( $elphmcp_e['action'] ) ? (string) $elphmcp_e['action'] : '';
		if ( '' === $elphmcp_dom && '' === $elphmcp_act ) {
			continue;
		}
		$elphmcp_key = $elphmcp_dom . '|' . $elphmcp_act;
		if ( ! isset( $elphmcp_action_ct[ $elphmcp_key ] ) ) {
			$elphmcp_action_ct[ $elphmcp_key ] = 0;
		}
		++$elphmcp_action_ct[ $elphmcp_key ];
	}
	arsort( $elphmcp_action_ct );
	$elphmcp_top_actions = array_slice( $elphmcp_action_ct, 0, 4, true );

	// Sandbox items across all three pillars (blocks + widgets + snippets):
	// active = publish, drafts = draft. When a CPT is not registered on this
	// site they simply do not exist and wp_count_posts() returns zeros.
	$elphmcp_snip_active = 0;
	$elphmcp_snip_draft  = 0;
	if ( function_exists( 'wp_count_posts' ) ) {
		foreach ( array( 'elphmcp_block', 'elphmcp_widget', 'elphmcp_php_snippet' ) as $elphmcp_sb_cpt ) {
			$elphmcp_ct = wp_count_posts( $elphmcp_sb_cpt );
			$elphmcp_snip_active += ( $elphmcp_ct && isset( $elphmcp_ct->publish ) ) ? (int) $elphmcp_ct->publish : 0;
			$elphmcp_snip_draft  += ( $elphmcp_ct && isset( $elphmcp_ct->draft ) ) ? (int) $elphmcp_ct->draft : 0;
		}
	}
	$elphmcp_snip_total = $elphmcp_snip_active + $elphmcp_snip_draft;

	$elphmcp_url_prompts = admin_url( 'admin.php?page=' . $elphmcp_page . '-prompts' );
	$elphmcp_url_history = admin_url( 'admin.php?page=' . $elphmcp_page . '-history' );
	$elphmcp_url_sandbox = admin_url( 'admin.php?page=' . $elphmcp_page . '-widgets' );
	?>
	<section class="elphmcp-dash-section" aria-labelledby="elphmcp-dash-usage-h">
		<div class="elphmcp-dash-section-head">
			<h2 id="elphmcp-dash-usage-h" class="elphmcp-dash-section-title"><?php esc_html_e( 'Your usage', 'elphmcp' ); ?></h2>
			<p class="elphmcp-dash-section-sub"><?php esc_html_e( 'A quick pulse on what your AI has done on this site.', 'elphmcp' ); ?></p>
		</div>
		<div class="elphmcp-dash-usage-grid">

			<!-- Usage KPIs -->
			<a class="elphmcp-dash-ucard" href="<?php echo esc_url( $elphmcp_url_prompts ); ?>">
				<span class="elphmcp-dash-ucard-head">
					<span class="elphmcp-dash-ucard-ico elphmcp-dash-ucard-ico--usage"><span class="dashicons dashicons-chart-bar" aria-hidden="true"></span></span>
					<span class="elphmcp-dash-ucard-title"><?php esc_html_e( 'Usage', 'elphmcp' ); ?></span>
				</span>
				<span class="elphmcp-dash-ucard-kpis">
					<span class="elphmcp-dash-ucard-kpi">
						<span class="elphmcp-dash-ucard-num"><?php echo esc_html( number_format_i18n( $elphmcp_usage_local['templates'] ) ); ?></span>
						<span class="elphmcp-dash-ucard-sub"><?php esc_html_e( 'templates applied', 'elphmcp' ); ?></span>
					</span>
					<span class="elphmcp-dash-ucard-kpi">
						<span class="elphmcp-dash-ucard-num"><?php echo esc_html( number_format_i18n( $elphmcp_usage_local['prompts'] ) ); ?></span>
						<span class="elphmcp-dash-ucard-sub"><?php esc_html_e( 'prompts copied', 'elphmcp' ); ?></span>
					</span>
				</span>
			</a>

			<!-- History overview -->
			<a class="elphmcp-dash-ucard" href="<?php echo esc_url( $elphmcp_url_history ); ?>">
				<span class="elphmcp-dash-ucard-head">
					<span class="elphmcp-dash-ucard-ico elphmcp-dash-ucard-ico--history"><span class="dashicons dashicons-undo" aria-hidden="true"></span></span>
					<span class="elphmcp-dash-ucard-title"><?php esc_html_e( 'History', 'elphmcp' ); ?></span>
				</span>
				<span class="elphmcp-dash-ucard-num"><?php echo esc_html( number_format_i18n( $elphmcp_changes ) ); ?></span>
				<span class="elphmcp-dash-ucard-sub"><?php esc_html_e( 'changes recorded', 'elphmcp' ); ?></span>
				<span class="elphmcp-dash-ucard-foot">
					<?php
					if ( $elphmcp_last_ts > 0 ) {
						printf(
							/* translators: 1: rolled-back count, 2: human-readable time since last change */
							esc_html__( '%1$s rolled back · last %2$s ago', 'elphmcp' ),
							esc_html( number_format_i18n( $elphmcp_rolled ) ),
							esc_html( human_time_diff( $elphmcp_last_ts, time() ) )
						);
					} else {
						esc_html_e( 'No changes recorded yet', 'elphmcp' );
					}
					?>
				</span>
			</a>

			<!-- Most used actions -->
			<a class="elphmcp-dash-ucard" href="<?php echo esc_url( $elphmcp_url_history ); ?>">
				<span class="elphmcp-dash-ucard-head">
					<span class="elphmcp-dash-ucard-ico elphmcp-dash-ucard-ico--tools"><span class="dashicons dashicons-admin-tools" aria-hidden="true"></span></span>
					<span class="elphmcp-dash-ucard-title"><?php esc_html_e( 'Most used', 'elphmcp' ); ?></span>
				</span>
				<?php if ( ! empty( $elphmcp_top_actions ) ) : ?>
					<ul class="elphmcp-dash-ucard-list">
						<?php
						foreach ( $elphmcp_top_actions as $elphmcp_key => $elphmcp_cnt ) :
							$elphmcp_parts = explode( '|', $elphmcp_key, 2 );
							$elphmcp_dom   = $elphmcp_parts[0];
							$elphmcp_act   = isset( $elphmcp_parts[1] ) ? $elphmcp_parts[1] : '';
							?>
							<li>
								<span class="elphmcp-dash-ucard-act"><?php if ( '' !== $elphmcp_dom ) : ?><span class="elphmcp-dash-ucard-dom"><?php echo esc_html( $elphmcp_dom ); ?> </span><?php endif; ?><?php echo esc_html( $elphmcp_act ); ?></span>
								<span class="elphmcp-dash-ucard-cnt"><?php echo esc_html( number_format_i18n( $elphmcp_cnt ) ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<span class="elphmcp-dash-ucard-empty"><?php esc_html_e( 'No activity yet', 'elphmcp' ); ?></span>
				<?php endif; ?>
			</a>

			<!-- Sandbox items -->
			<a class="elphmcp-dash-ucard" href="<?php echo esc_url( $elphmcp_url_sandbox ); ?>">
				<span class="elphmcp-dash-ucard-head">
					<span class="elphmcp-dash-ucard-ico elphmcp-dash-ucard-ico--sandbox"><span class="dashicons dashicons-editor-code" aria-hidden="true"></span></span>
					<span class="elphmcp-dash-ucard-title"><?php esc_html_e( 'Sandbox', 'elphmcp' ); ?></span>
				</span>
				<span class="elphmcp-dash-ucard-num"><?php echo esc_html( number_format_i18n( $elphmcp_snip_total ) ); ?></span>
				<span class="elphmcp-dash-ucard-sub"><?php esc_html_e( 'Blocks, widgets & snippets', 'elphmcp' ); ?></span>
				<span class="elphmcp-dash-ucard-foot">
					<?php
					printf(
						/* translators: 1: active sandbox-item count, 2: draft sandbox-item count */
						esc_html__( '%1$s active · %2$s drafts', 'elphmcp' ),
						esc_html( number_format_i18n( $elphmcp_snip_active ) ),
						esc_html( number_format_i18n( $elphmcp_snip_draft ) )
					);
					?>
				</span>
			</a>

		</div>
	</section>

	<!-- Feature sneak peek -->
	<!-- Sections + "runs on your server" card, side by side (75/25) -->
	<div class="elphmcp-dash-row elphmcp-dash-row--toolkit">
	<section class="elphmcp-dash-section elphmcp-dash-section--toolkit" aria-labelledby="elphmcp-dash-features-h">
		<div class="elphmcp-dash-section-head">
			<h2 id="elphmcp-dash-features-h" class="elphmcp-dash-section-title"><?php esc_html_e( 'Sections', 'elphmcp' ); ?></h2>
			<p class="elphmcp-dash-section-sub"><?php esc_html_e( 'Where each part of ELPHMCP lives.', 'elphmcp' ); ?></p>
		</div>
		<div class="elphmcp-dash-grid">
			<?php
			foreach ( $elphmcp_features as $elphmcp_feature ) :
				if ( empty( $elphmcp_feature['show'] ) ) {
					continue;
				}
				?>
				<a class="elphmcp-dash-card" href="<?php echo esc_url( $elphmcp_feature['href'] ); ?>">
					<span class="elphmcp-dash-card-icon"><span class="dashicons <?php echo esc_attr( $elphmcp_feature['icon'] ); ?>" aria-hidden="true"></span></span>
					<span class="elphmcp-dash-card-body">
						<span class="elphmcp-dash-card-title"><?php echo esc_html( $elphmcp_feature['title'] ); ?></span>
						<span class="elphmcp-dash-card-desc"><?php echo esc_html( $elphmcp_feature['desc'] ); ?></span>
					</span>
					<span class="elphmcp-dash-card-arrow dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>

		<aside class="elphmcp-dash-side">
			<!-- Runs on your server -->
			<div class="elphmcp-dash-promo elphmcp-dash-promo--cloud">
				<span class="elphmcp-dash-promo-badge"><?php esc_html_e( 'Self-hosted', 'elphmcp' ); ?></span>
				<span class="elphmcp-dash-promo-icon dashicons dashicons-shield" aria-hidden="true"></span>
				<h3 class="elphmcp-dash-promo-title"><?php esc_html_e( 'Runs on your server', 'elphmcp' ); ?></h3>
				<p class="elphmcp-dash-promo-desc"><?php esc_html_e( 'ELPHMCP runs inside your WordPress. Tool calls go from your AI client to this site; nothing passes through a third-party service. The site contacts outside services only for update checks on GitHub and for features you use that need them, such as stock image search.', 'elphmcp' ); ?></p>
				<ul class="elphmcp-dash-promo-list">
					<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'Change ledger stored in this site', 'elphmcp' ); ?></li>
					<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'Project memory stored in this site', 'elphmcp' ); ?></li>
					<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'Cloud sync is off by default', 'elphmcp' ); ?></li>
				</ul>
			</div>
		</aside>
	</div><!-- .elphmcp-dash-row--toolkit -->

	<!-- Help & resources (full width) -->
	<div class="elphmcp-dash-row elphmcp-dash-row--help">

	<!-- Help & resources -->
	<section class="elphmcp-dash-section elphmcp-dash-section--help" aria-labelledby="elphmcp-dash-help-h">
		<div class="elphmcp-dash-section-head">
			<h2 id="elphmcp-dash-help-h" class="elphmcp-dash-section-title"><?php esc_html_e( 'Help &amp; resources', 'elphmcp' ); ?></h2>
			<p class="elphmcp-dash-section-sub"><?php esc_html_e( 'Documentation, issue tracker, source code and release notes.', 'elphmcp' ); ?></p>
		</div>
		<?php
		$elphmcp_ver = class_exists( 'ELPHMCP_GitHub_Updater' )
			? ELPHMCP_GitHub_Updater::current_update_status()
			: array( 'current' => ELPHMCP_VERSION, 'latest' => ELPHMCP_VERSION, 'update_available' => false, 'update_url' => admin_url( 'plugins.php' ) );
		?>
		<?php if ( ! empty( $elphmcp_ver['update_available'] ) ) : ?>
			<a class="elphmcp-dash-version elphmcp-dash-version--update" href="<?php echo esc_url( $elphmcp_ver['update_url'] ); ?>">
				<span class="elphmcp-dash-version-dot" aria-hidden="true"></span>
				<span class="elphmcp-dash-version-text">
					<span class="elphmcp-dash-version-title"><?php esc_html_e( 'Update available', 'elphmcp' ); ?></span>
					<span class="elphmcp-dash-version-sub">
						<?php
						printf(
							/* translators: 1: installed version, 2: available version */
							esc_html__( 'You have v%1$s, v%2$s is ready to install.', 'elphmcp' ),
							esc_html( $elphmcp_ver['current'] ),
							esc_html( $elphmcp_ver['latest'] )
						);
						?>
					</span>
				</span>
				<span class="elphmcp-dash-version-cta"><?php esc_html_e( 'Update now', 'elphmcp' ); ?><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></span>
			</a>
		<?php else : ?>
			<div class="elphmcp-dash-version elphmcp-dash-version--ok">
				<span class="elphmcp-dash-version-dot" aria-hidden="true"></span>
				<span class="elphmcp-dash-version-text">
					<span class="elphmcp-dash-version-title"><?php esc_html_e( 'You\'re on the latest version', 'elphmcp' ); ?></span>
					<span class="elphmcp-dash-version-sub">
						<?php
						printf(
							/* translators: %s: installed version number */
							esc_html__( 'ELPHMCP v%s', 'elphmcp' ),
							esc_html( $elphmcp_ver['current'] )
						);
						?>
					</span>
				</span>
			</div>
		<?php endif; ?>
		<?php if ( class_exists( 'ELPHMCP_Self_Updater' ) && current_user_can( 'update_plugins' ) ) : ?>
			<?php
			$elphmcp_su_on   = ELPHMCP_Self_Updater::is_enabled();
			$elphmcp_su_last = ELPHMCP_Self_Updater::last_run();
			?>
			<form class="elphmcp-dash-selfupdate" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( ELPHMCP_Self_Updater::ACTION_TOGGLE ); ?>" />
				<input type="hidden" name="enable" value="<?php echo $elphmcp_su_on ? '0' : '1'; ?>" />
				<?php wp_nonce_field( ELPHMCP_Self_Updater::ACTION_TOGGLE ); ?>
				<p>
					<strong><?php esc_html_e( 'Automatic updates:', 'elphmcp' ); ?></strong>
					<?php echo $elphmcp_su_on ? esc_html__( 'on', 'elphmcp' ) : esc_html__( 'off', 'elphmcp' ); ?>
					<?php if ( ELPHMCP_Self_Updater::is_locked_off() ) : ?>
						<span class="description"><?php esc_html_e( '(disabled by ELPHMCP_DISABLE_SELF_UPDATE in wp-config.php)', 'elphmcp' ); ?></span>
					<?php else : ?>
						<button type="submit" class="button button-small"><?php echo $elphmcp_su_on ? esc_html__( 'Turn off', 'elphmcp' ) : esc_html__( 'Turn on', 'elphmcp' ); ?></button>
					<?php endif; ?>
				</p>
				<p class="description">
					<?php esc_html_e( 'Checks twice a day and installs new stable releases of ELPHMCP on its own, even where the host disables WordPress auto-updates.', 'elphmcp' ); ?>
					<?php
					if ( $elphmcp_su_last ) {
						echo ' ';
						if ( ! empty( $elphmcp_su_last['ok'] ) ) {
							printf(
								/* translators: 1: version, 2: human time difference */
								esc_html__( 'Last update: v%1$s, %2$s ago.', 'elphmcp' ),
								esc_html( $elphmcp_su_last['to'] ),
								esc_html( human_time_diff( (int) $elphmcp_su_last['time'] ) )
							);
						} else {
							printf(
								/* translators: 1: version, 2: error message */
								esc_html__( 'Last attempt to install v%1$s failed: %2$s', 'elphmcp' ),
								esc_html( $elphmcp_su_last['to'] ),
								esc_html( $elphmcp_su_last['message'] )
							);
						}
					}
					?>
				</p>
			</form>
		<?php endif; ?>
		<div class="elphmcp-dash-help">
			<a class="elphmcp-dash-help-link" href="https://github.com/paulopegasif/elphmcp#readme" target="_blank" rel="noopener noreferrer">
				<span class="dashicons dashicons-book" aria-hidden="true"></span>
				<span>
					<span class="elphmcp-dash-help-title"><?php esc_html_e( 'Documentation', 'elphmcp' ); ?></span>
					<span class="elphmcp-dash-help-desc"><?php esc_html_e( 'The README: setup, connection and feature reference.', 'elphmcp' ); ?></span>
				</span>
			</a>
			<a class="elphmcp-dash-help-link" href="https://github.com/paulopegasif/elphmcp/issues" target="_blank" rel="noopener noreferrer">
				<span class="dashicons dashicons-sos" aria-hidden="true"></span>
				<span>
					<span class="elphmcp-dash-help-title"><?php esc_html_e( 'GitHub Issues', 'elphmcp' ); ?></span>
					<span class="elphmcp-dash-help-desc"><?php esc_html_e( 'Stuck? Open an issue on GitHub.', 'elphmcp' ); ?></span>
				</span>
			</a>
			<a class="elphmcp-dash-help-link" href="https://github.com/paulopegasif/elphmcp" target="_blank" rel="noopener noreferrer">
				<span class="dashicons dashicons-groups" aria-hidden="true"></span>
				<span>
					<span class="elphmcp-dash-help-title"><?php esc_html_e( 'Repository', 'elphmcp' ); ?></span>
					<span class="elphmcp-dash-help-desc"><?php esc_html_e( 'Browse the source, contribute or star the project.', 'elphmcp' ); ?></span>
				</span>
			</a>
			<a class="elphmcp-dash-help-link" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $elphmcp_page . '-changelog' ) ); ?>">
				<span class="dashicons dashicons-backup" aria-hidden="true"></span>
				<span>
					<span class="elphmcp-dash-help-title"><?php esc_html_e( 'Changelog', 'elphmcp' ); ?></span>
					<span class="elphmcp-dash-help-desc"><?php esc_html_e( 'See what\'s new in the latest releases.', 'elphmcp' ); ?></span>
				</span>
			</a>
		</div>
	</section>

	</div><!-- .elphmcp-dash-row -->

</div>
