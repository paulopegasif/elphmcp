<?php
/**
 * Dashboard tab — the landing screen for ELPHMCP.
 *
 * Shows the headline stat cards (large format), a sneak-peek grid of every
 * feature area that doubles as fast navigation, a row of featured video guides,
 * and a help & resources panel. Included from ELPHMCP_Admin::render_page(),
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

$elphmcp_page    = ELPHMCP_Admin::PAGE_SLUG;
$elphmcp_is_free = false;

/**
 * Inline SVGs for the headline stat cards, keyed by the stat `key` returned by
 * ELPHMCP_Admin::get_dashboard_stats(). Kept here (not in the class) so the
 * data method stays markup-free.
 */
$elphmcp_stat_svgs = array(
	'tools'      => '<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M5 3a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2H5zM5 11a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2v-2a2 2 0 00-2-2H5zM11 5a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V5zM11 13a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>',
	'active'     => '<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/></svg>',
	'pro'        => '<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>',
	'prompts'    => '<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd"/></svg>',
	'brand-kits' => '<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M2 5a2 2 0 012-2h3a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V5zm6.5 9.5L12 6l3.8 1.5a1 1 0 01.56 1.3l-3 7.5a2 2 0 01-2.6 1.1l-2.26-.9zM11 4a2 2 0 114 0 2 2 0 01-4 0z"/></svg>',
	'templates'  => '<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M3 4a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1V4zm0 5a1 1 0 011-1h6a1 1 0 011 1v7a1 1 0 01-1 1H4a1 1 0 01-1-1V9zm10 0a1 1 0 011-1h2a1 1 0 011 1v7a1 1 0 01-1 1h-2a1 1 0 01-1-1V9z"/></svg>',
);

/**
 * Feature sneak-peek cards. `href` is the destination; `pro` badges a
 * premium-tier area; `show` gates visibility (module-backed cards drop when
 * their module is off, matching the tab nav).
 */
$elphmcp_features = array(
	array(
		'icon'  => 'dashicons-admin-tools',
		'title' => __( 'MCP Tools', 'elphmcp' ),
		'desc'  => __( 'Toggle the ~140 abilities your AI client can call, Elementor, WordPress core, and Gutenberg.', 'elphmcp' ),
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
		'desc'  => __( 'Turn big features on and off: AI Chat, Themer, Image Optimization, Prompts, Brand Kits and more.', 'elphmcp' ),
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
		'pro'   => true,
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
		'icon'  => 'dashicons-layout',
		'title' => __( 'Templates', 'elphmcp' ),
		'desc'  => __( 'Import professionally designed Elementor templates straight into your pages.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-templates' ),
		'pro'   => true,
		'show'  => $this->module_tab_visible( 'templates' ),
	),
	array(
		'icon'  => 'dashicons-superhero',
		'title' => __( 'Skills', 'elphmcp' ),
		'desc'  => __( 'Install Claude Code skills that teach your AI how to build with this plugin like an expert.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-skills' ),
		'pro'   => true,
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

/**
 * Featured video guides. Real YouTube tutorials — `id` is the video ID (used
 * for the thumbnail + watch link), `channel` is the creator. To feature a
 * different video, swap `id`/`title`/`channel` and the `watch?v=` URL.
 */
$elphmcp_videos = array(
	array(
		'title'   => 'Build a Full WordPress Site Without Touching Elementor',
		'channel' => 'WP Academy',
		'id'      => 'KkOioXKT_Eo',
	),
	array(
		'title'   => 'Create Elementor Landing Pages FAST with Claude and MCP Server',
		'channel' => 'WP Academy',
		'id'      => 'tXCpGa-hqxk',
	),
	array(
		'title'   => 'How to Use Elementor MCP with Open Models (DeepSeek, Kimi, MiniMax)',
		'channel' => 'WP Academy',
		'id'      => 'wAEJORy5eek',
	),
	array(
		'title'   => 'How I Use Elementor MCP + Claude Code to Create Custom Websites',
		'channel' => 'WPDev',
		'id'      => 'tCRt5m4jsY8',
	),
	array(
		'title'   => 'Create Elementor Websites with AI Agents | Urdu & Hindi Tutorial',
		'channel' => 'WP Academy',
		'id'      => 'B0K-9I4v5zc',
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
	// Activity pulse: usage KPIs (Pro), change-ledger overview, most-used actions,
	// and the Sandbox item count. History + Most-used + Sandbox are free features,
	// so the whole section renders on both tiers.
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
	// active = publish, drafts = draft. Blocks/widgets are Pro CPTs; on a free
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
					<span class="elphmcp-dash-ucard-title">
						<?php esc_html_e( 'Usage', 'elphmcp' ); ?>
						<?php if ( ! $elphmcp_has_usage ) : ?>
							<span class="elphmcp-dash-badge elphmcp-dash-badge--pro"><?php esc_html_e( 'Pro', 'elphmcp' ); ?></span>
						<?php endif; ?>
					</span>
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
	<!-- Explore your toolkit + ELPHMCP Cloud banner, side by side (75/25) -->
	<div class="elphmcp-dash-row elphmcp-dash-row--toolkit">
	<section class="elphmcp-dash-section elphmcp-dash-section--toolkit" aria-labelledby="elphmcp-dash-features-h">
		<div class="elphmcp-dash-section-head">
			<h2 id="elphmcp-dash-features-h" class="elphmcp-dash-section-title"><?php esc_html_e( 'Explore your toolkit', 'elphmcp' ); ?></h2>
			<p class="elphmcp-dash-section-sub"><?php esc_html_e( 'Everything this plugin can do, jump straight in.', 'elphmcp' ); ?></p>
		</div>
		<div class="elphmcp-dash-grid">
			<?php
			foreach ( $elphmcp_features as $elphmcp_feature ) :
				if ( empty( $elphmcp_feature['show'] ) ) {
					continue;
				}
				$elphmcp_is_pro_feature = ! empty( $elphmcp_feature['pro'] );
				?>
				<a class="elphmcp-dash-card" href="<?php echo esc_url( $elphmcp_feature['href'] ); ?>">
					<span class="elphmcp-dash-card-icon"><span class="dashicons <?php echo esc_attr( $elphmcp_feature['icon'] ); ?>" aria-hidden="true"></span></span>
					<span class="elphmcp-dash-card-body">
						<span class="elphmcp-dash-card-title">
							<?php echo esc_html( $elphmcp_feature['title'] ); ?>
							<?php if ( $elphmcp_is_pro_feature && $elphmcp_is_free ) : ?>
								<span class="elphmcp-dash-badge elphmcp-dash-badge--pro"><?php esc_html_e( 'Pro', 'elphmcp' ); ?></span>
							<?php endif; ?>
						</span>
						<span class="elphmcp-dash-card-desc"><?php echo esc_html( $elphmcp_feature['desc'] ); ?></span>
					</span>
					<span class="elphmcp-dash-card-arrow dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>

		<aside class="elphmcp-dash-side">
			<!-- ELPHMCP Cloud -->
			<div class="elphmcp-dash-promo elphmcp-dash-promo--cloud">
				<span class="elphmcp-dash-promo-badge"><?php esc_html_e( 'ELPHMCP Cloud', 'elphmcp' ); ?></span>
				<span class="elphmcp-dash-promo-icon dashicons dashicons-cloud" aria-hidden="true"></span>
				<h3 class="elphmcp-dash-promo-title"><?php esc_html_e( 'Your artifacts, everywhere', 'elphmcp' ); ?></h3>
				<p class="elphmcp-dash-promo-desc"><?php esc_html_e( 'Back up your blocks, widgets and snippets, sync them across sites, and publish to the marketplace.', 'elphmcp' ); ?></p>
				<ul class="elphmcp-dash-promo-list">
					<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'Back up & restore anywhere', 'elphmcp' ); ?></li>
					<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'Sync across all your sites', 'elphmcp' ); ?></li>
					<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'Publish & sell on the marketplace', 'elphmcp' ); ?></li>
				</ul>
				<a class="elphmcp-dash-promo-cta" href="<?php echo esc_url( admin_url( 'admin.php?page=elphmcp-connection' ) ); ?>">
					<?php esc_html_e( 'Explore ELPHMCP Cloud', 'elphmcp' ); ?><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
				</a>
			</div>
			<!-- ELPHMCP Pro -->
			<div class="elphmcp-dash-promo elphmcp-dash-promo--pro">
				<span class="elphmcp-dash-promo-badge"><?php esc_html_e( 'ELPHMCP Pro', 'elphmcp' ); ?></span>
				<?php if ( $elphmcp_is_free ) : ?>
					<span class="elphmcp-dash-promo-icon dashicons dashicons-star-filled" aria-hidden="true"></span>
					<h3 class="elphmcp-dash-promo-title"><?php esc_html_e( 'Unlock the full toolkit', 'elphmcp' ); ?></h3>
					<p class="elphmcp-dash-promo-desc"><?php esc_html_e( 'Widget & block builder, AI Chat, SEO & accessibility, Themer, Templates, and more.', 'elphmcp' ); ?></p>
					<a class="elphmcp-dash-promo-cta" href="<?php echo esc_url( function_exists( 'elphmcp_upgrade_url' ) ? elphmcp_upgrade_url() : 'https://github.com/paulopegasif/elphmcp' ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Upgrade to Pro', 'elphmcp' ); ?><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
					</a>
				<?php else : ?>
					<span class="elphmcp-dash-promo-icon dashicons dashicons-yes-alt" aria-hidden="true"></span>
					<h3 class="elphmcp-dash-promo-title"><?php esc_html_e( 'You\'re on the Pro plan', 'elphmcp' ); ?></h3>
					<p class="elphmcp-dash-promo-desc"><?php esc_html_e( 'Thanks for going Pro — every premium feature is unlocked on this site.', 'elphmcp' ); ?></p>
					<span class="elphmcp-dash-promo-note"><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'Pro plan active', 'elphmcp' ); ?></span>
				<?php endif; ?>
			</div>
		</aside>
	</div><!-- .elphmcp-dash-row--toolkit -->

	<!-- Video guides + help, side by side (70/30) -->
	<div class="elphmcp-dash-row">

	<!-- Featured video guides -->
	<section class="elphmcp-dash-section elphmcp-dash-section--videos" aria-labelledby="elphmcp-dash-videos-h">
		<div class="elphmcp-dash-section-head">
			<h2 id="elphmcp-dash-videos-h" class="elphmcp-dash-section-title"><?php esc_html_e( 'Featured video guides', 'elphmcp' ); ?></h2>
			<p class="elphmcp-dash-section-sub"><?php esc_html_e( 'Watch and learn, from first connection to full-page builds.', 'elphmcp' ); ?></p>
		</div>
		<div class="elphmcp-dash-videos">
			<?php
			foreach ( $elphmcp_videos as $elphmcp_video ) :
				$elphmcp_video_url = 'https://www.youtube.com/watch?v=' . rawurlencode( $elphmcp_video['id'] );
				$elphmcp_video_img = 'https://i.ytimg.com/vi/' . rawurlencode( $elphmcp_video['id'] ) . '/hqdefault.jpg';
				?>
				<a class="elphmcp-dash-video" href="<?php echo esc_url( $elphmcp_video_url ); ?>" target="_blank" rel="noopener noreferrer">
					<span class="elphmcp-dash-video-thumb">
						<img class="elphmcp-dash-video-img" src="<?php echo esc_url( $elphmcp_video_img ); ?>" alt="" loading="lazy" />
						<span class="elphmcp-dash-video-play" aria-hidden="true"><span class="dashicons dashicons-controls-play"></span></span>
					</span>
					<span class="elphmcp-dash-video-meta">
						<span class="elphmcp-dash-video-title"><?php echo esc_html( $elphmcp_video['title'] ); ?></span>
						<span class="elphmcp-dash-video-channel"><span class="dashicons dashicons-video-alt3" aria-hidden="true"></span><?php echo esc_html( $elphmcp_video['channel'] ); ?></span>
					</span>
				</a>
			<?php endforeach; ?>
			<a class="elphmcp-dash-video elphmcp-dash-video--more" href="https://github.com/paulopegasif/elphmcp#readme" target="_blank" rel="noopener noreferrer">
				<span class="elphmcp-dash-more-inner">
					<span class="elphmcp-dash-more-icon"><span class="dashicons dashicons-playlist-video" aria-hidden="true"></span></span>
					<span class="elphmcp-dash-more-title"><?php esc_html_e( 'Watch More', 'elphmcp' ); ?></span>
					<span class="elphmcp-dash-more-sub"><?php esc_html_e( 'See all tutorials', 'elphmcp' ); ?><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></span>
				</span>
			</a>
		</div>
	</section>

	<!-- Help & resources -->
	<section class="elphmcp-dash-section elphmcp-dash-section--help" aria-labelledby="elphmcp-dash-help-h">
		<div class="elphmcp-dash-section-head">
			<h2 id="elphmcp-dash-help-h" class="elphmcp-dash-section-title"><?php esc_html_e( 'Help &amp; resources', 'elphmcp' ); ?></h2>
			<p class="elphmcp-dash-section-sub"><?php esc_html_e( 'Quick links to the free and premium support channels.', 'elphmcp' ); ?></p>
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
		<div class="elphmcp-dash-help">
			<a class="elphmcp-dash-help-link" href="https://github.com/paulopegasif/elphmcp#readme" target="_blank" rel="noopener noreferrer">
				<span class="dashicons dashicons-book" aria-hidden="true"></span>
				<span>
					<span class="elphmcp-dash-help-title"><?php esc_html_e( 'Documentation', 'elphmcp' ); ?></span>
					<span class="elphmcp-dash-help-desc"><?php esc_html_e( 'Guides and reference for every feature.', 'elphmcp' ); ?></span>
				</span>
			</a>
			<a class="elphmcp-dash-help-link" href="https://support.msrbuilds.com/" target="_blank" rel="noopener noreferrer">
				<span class="dashicons dashicons-sos" aria-hidden="true"></span>
				<span>
					<span class="elphmcp-dash-help-title"><?php esc_html_e( 'Ticket Support', 'elphmcp' ); ?></span>
					<span class="elphmcp-dash-help-desc"><?php esc_html_e( 'Stuck? Open a ticket with our team.', 'elphmcp' ); ?></span>
				</span>
			</a>
			<a class="elphmcp-dash-help-link" href="https://www.facebook.com/groups/elphmcp" target="_blank" rel="noopener noreferrer">
				<span class="dashicons dashicons-groups" aria-hidden="true"></span>
				<span>
					<span class="elphmcp-dash-help-title"><?php esc_html_e( 'Community', 'elphmcp' ); ?></span>
					<span class="elphmcp-dash-help-desc"><?php esc_html_e( 'Share builds and get tips from other users.', 'elphmcp' ); ?></span>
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
