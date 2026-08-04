<?php
/**
 * Dashboard tab — the landing screen for Aria.
 *
 * Shows the headline stat cards (large format), a sneak-peek grid of every
 * feature area that doubles as fast navigation, a row of featured video guides,
 * and a help & resources panel. Included from Aria_Admin::render_page(),
 * so `$this` is the admin instance.
 *
 * @package Aria
 * @since   3.1.0
 *
 * @var Aria_Admin $this
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$aria_page    = Aria_Admin::PAGE_SLUG;
$aria_is_free = false;

/**
 * Inline SVGs for the headline stat cards, keyed by the stat `key` returned by
 * Aria_Admin::get_dashboard_stats(). Kept here (not in the class) so the
 * data method stays markup-free.
 */
$aria_stat_svgs = array(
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
$aria_features = array(
	array(
		'icon'  => 'dashicons-admin-tools',
		'title' => __( 'MCP Tools', 'aria' ),
		'desc'  => __( 'Toggle the ~140 abilities your AI client can call, Elementor, WordPress core, and Gutenberg.', 'aria' ),
		'href'  => admin_url( 'admin.php?page=' . $aria_page . '-tools' ),
		'show'  => true,
	),
	array(
		'icon'  => 'dashicons-admin-links',
		'title' => __( 'Connection', 'aria' ),
		'desc'  => __( 'Connect Claude, Cursor, the ChatGPT App and more, copy-paste configs, app passwords, and a one-click bundle.', 'aria' ),
		'href'  => admin_url( 'admin.php?page=' . $aria_page . '-connection' ),
		'show'  => true,
	),
	array(
		'icon'  => 'dashicons-screenoptions',
		'title' => __( 'Modules', 'aria' ),
		'desc'  => __( 'Turn big features on and off: AI Chat, Themer, Image Optimization, Prompts, Brand Kits and more.', 'aria' ),
		'href'  => admin_url( 'admin.php?page=' . $aria_page . '-modules' ),
		'show'  => true,
	),
	array(
		'icon'  => 'dashicons-undo',
		'title' => __( 'History', 'aria' ),
		'desc'  => __( 'Review every change your AI made and roll any of them back, a unified change ledger with one-click undo.', 'aria' ),
		'href'  => admin_url( 'admin.php?page=' . $aria_page . '-history' ),
		'show'  => true,
	),
	array(
		'icon'  => 'dashicons-format-chat',
		'title' => __( 'AI Chat', 'aria' ),
		'desc'  => __( 'Edit pages by chatting with AI right inside the Elementor and Gutenberg editors.', 'aria' ),
		'href'  => admin_url( 'admin.php?page=' . $aria_page . '-ai-chat' ),
		'pro'   => true,
		'show'  => $this->ai_chat_tab_visible(),
	),
	array(
		'icon'  => 'dashicons-layout',
		'title' => __( 'Aria Themer', 'aria' ),
		'desc'  => __( 'Build headers, footers, and dynamic layouts with any page builder, assigned by display conditions.', 'aria' ),
		'href'  => admin_url( 'edit.php?post_type=aria_theme_template' ),
		'show'  => class_exists( 'Aria_Themer_Module' ) && Aria_Themer_Module::is_enabled(),
	),
	array(
		'icon'  => 'dashicons-lightbulb',
		'title' => __( 'Prompts', 'aria' ),
		'desc'  => __( 'A library of ready-to-use prompts for building pages, sections, and full sites with your AI client.', 'aria' ),
		'href'  => admin_url( 'admin.php?page=' . $aria_page . '-prompts' ),
		'show'  => $this->module_tab_visible( 'prompts' ),
	),
	array(
		'icon'  => 'dashicons-art',
		'title' => __( 'Brand Kits', 'aria' ),
		'desc'  => __( 'Apply curated color palettes and typography to your site\'s global styles in one click.', 'aria' ),
		'href'  => admin_url( 'admin.php?page=' . $aria_page . '-brand-kits' ),
		'show'  => $this->module_tab_visible( 'brand-kits' ),
	),
	array(
		'icon'  => 'dashicons-layout',
		'title' => __( 'Templates', 'aria' ),
		'desc'  => __( 'Import professionally designed Elementor templates straight into your pages.', 'aria' ),
		'href'  => admin_url( 'admin.php?page=' . $aria_page . '-templates' ),
		'pro'   => true,
		'show'  => $this->module_tab_visible( 'templates' ),
	),
	array(
		'icon'  => 'dashicons-superhero',
		'title' => __( 'Skills', 'aria' ),
		'desc'  => __( 'Install Claude Code skills that teach your AI how to build with this plugin like an expert.', 'aria' ),
		'href'  => admin_url( 'admin.php?page=' . $aria_page . '-skills' ),
		'pro'   => true,
		'show'  => true,
	),
	array(
		'icon'  => 'dashicons-editor-code',
		'title' => __( 'PHP Sandbox', 'aria' ),
		'desc'  => __( 'Review and activate AI-authored PHP snippets behind a human approval gate, nothing runs unattended.', 'aria' ),
		'href'  => admin_url( 'admin.php?page=' . $aria_page . '-widgets' ),
		'show'  => true,
	),
);

/**
 * Featured video guides. Real YouTube tutorials — `id` is the video ID (used
 * for the thumbnail + watch link), `channel` is the creator. To feature a
 * different video, swap `id`/`title`/`channel` and the `watch?v=` URL.
 */
$aria_videos = array(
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

<div class="aria-dash">

	<!-- Headline stats -->
	<section class="aria-dash-stats" aria-label="<?php esc_attr_e( 'At a glance', 'aria' ); ?>">
		<?php foreach ( $this->get_dashboard_stats() as $aria_stat ) : ?>
			<div class="aria-dash-stat">
				<span class="aria-dash-stat-icon aria-dash-stat-icon--<?php echo esc_attr( $aria_stat['key'] ); ?>">
					<?php echo isset( $aria_stat_svgs[ $aria_stat['key'] ] ) ? $aria_stat_svgs[ $aria_stat['key'] ] : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static, trusted inline SVG markup. ?>
				</span>
				<span class="aria-dash-stat-body">
					<span class="aria-dash-stat-value"><?php echo esc_html( number_format_i18n( $aria_stat['value'] ) ); ?></span>
					<span class="aria-dash-stat-label"><?php echo esc_html( $aria_stat['label'] ); ?></span>
				</span>
			</div>
		<?php endforeach; ?>
	</section>

	<?php
	// Activity pulse: usage KPIs (Pro), change-ledger overview, most-used actions,
	// and the Sandbox item count. History + Most-used + Sandbox are free features,
	// so the whole section renders on both tiers.
	$aria_has_usage   = class_exists( 'Aria_Pro_Usage' );
	$aria_usage_local = $aria_has_usage
		? Aria_Pro_Usage::local_summary()
		: array( 'templates' => 0, 'prompts' => 0 );

	// Change-ledger overview + most-used actions.
	$aria_log       = class_exists( 'Aria_Change_Log' ) ? Aria_Change_Log::all() : array();
	$aria_changes   = count( $aria_log );
	$aria_rolled    = 0;
	$aria_last_ts   = 0;
	$aria_action_ct = array();
	foreach ( $aria_log as $aria_e ) {
		if ( ! empty( $aria_e['rolled_back'] ) ) {
			++$aria_rolled;
		}
		if ( isset( $aria_e['ts'] ) && (int) $aria_e['ts'] > $aria_last_ts ) {
			$aria_last_ts = (int) $aria_e['ts'];
		}
		$aria_dom = isset( $aria_e['domain'] ) ? (string) $aria_e['domain'] : '';
		$aria_act = isset( $aria_e['action'] ) ? (string) $aria_e['action'] : '';
		if ( '' === $aria_dom && '' === $aria_act ) {
			continue;
		}
		$aria_key = $aria_dom . '|' . $aria_act;
		if ( ! isset( $aria_action_ct[ $aria_key ] ) ) {
			$aria_action_ct[ $aria_key ] = 0;
		}
		++$aria_action_ct[ $aria_key ];
	}
	arsort( $aria_action_ct );
	$aria_top_actions = array_slice( $aria_action_ct, 0, 4, true );

	// Sandbox items across all three pillars (blocks + widgets + snippets):
	// active = publish, drafts = draft. Blocks/widgets are Pro CPTs; on a free
	// site they simply do not exist and wp_count_posts() returns zeros.
	$aria_snip_active = 0;
	$aria_snip_draft  = 0;
	if ( function_exists( 'wp_count_posts' ) ) {
		foreach ( array( 'aria_block', 'aria_widget', 'aria_php_snippet' ) as $aria_sb_cpt ) {
			$aria_ct = wp_count_posts( $aria_sb_cpt );
			$aria_snip_active += ( $aria_ct && isset( $aria_ct->publish ) ) ? (int) $aria_ct->publish : 0;
			$aria_snip_draft  += ( $aria_ct && isset( $aria_ct->draft ) ) ? (int) $aria_ct->draft : 0;
		}
	}
	$aria_snip_total = $aria_snip_active + $aria_snip_draft;

	$aria_url_prompts = admin_url( 'admin.php?page=' . $aria_page . '-prompts' );
	$aria_url_history = admin_url( 'admin.php?page=' . $aria_page . '-history' );
	$aria_url_sandbox = admin_url( 'admin.php?page=' . $aria_page . '-widgets' );
	?>
	<section class="aria-dash-section" aria-labelledby="aria-dash-usage-h">
		<div class="aria-dash-section-head">
			<h2 id="aria-dash-usage-h" class="aria-dash-section-title"><?php esc_html_e( 'Your usage', 'aria' ); ?></h2>
			<p class="aria-dash-section-sub"><?php esc_html_e( 'A quick pulse on what your AI has done on this site.', 'aria' ); ?></p>
		</div>
		<div class="aria-dash-usage-grid">

			<!-- Usage KPIs -->
			<a class="aria-dash-ucard" href="<?php echo esc_url( $aria_url_prompts ); ?>">
				<span class="aria-dash-ucard-head">
					<span class="aria-dash-ucard-ico aria-dash-ucard-ico--usage"><span class="dashicons dashicons-chart-bar" aria-hidden="true"></span></span>
					<span class="aria-dash-ucard-title">
						<?php esc_html_e( 'Usage', 'aria' ); ?>
						<?php if ( ! $aria_has_usage ) : ?>
							<span class="aria-dash-badge aria-dash-badge--pro"><?php esc_html_e( 'Pro', 'aria' ); ?></span>
						<?php endif; ?>
					</span>
				</span>
				<span class="aria-dash-ucard-kpis">
					<span class="aria-dash-ucard-kpi">
						<span class="aria-dash-ucard-num"><?php echo esc_html( number_format_i18n( $aria_usage_local['templates'] ) ); ?></span>
						<span class="aria-dash-ucard-sub"><?php esc_html_e( 'templates applied', 'aria' ); ?></span>
					</span>
					<span class="aria-dash-ucard-kpi">
						<span class="aria-dash-ucard-num"><?php echo esc_html( number_format_i18n( $aria_usage_local['prompts'] ) ); ?></span>
						<span class="aria-dash-ucard-sub"><?php esc_html_e( 'prompts copied', 'aria' ); ?></span>
					</span>
				</span>
			</a>

			<!-- History overview -->
			<a class="aria-dash-ucard" href="<?php echo esc_url( $aria_url_history ); ?>">
				<span class="aria-dash-ucard-head">
					<span class="aria-dash-ucard-ico aria-dash-ucard-ico--history"><span class="dashicons dashicons-undo" aria-hidden="true"></span></span>
					<span class="aria-dash-ucard-title"><?php esc_html_e( 'History', 'aria' ); ?></span>
				</span>
				<span class="aria-dash-ucard-num"><?php echo esc_html( number_format_i18n( $aria_changes ) ); ?></span>
				<span class="aria-dash-ucard-sub"><?php esc_html_e( 'changes recorded', 'aria' ); ?></span>
				<span class="aria-dash-ucard-foot">
					<?php
					if ( $aria_last_ts > 0 ) {
						printf(
							/* translators: 1: rolled-back count, 2: human-readable time since last change */
							esc_html__( '%1$s rolled back · last %2$s ago', 'aria' ),
							esc_html( number_format_i18n( $aria_rolled ) ),
							esc_html( human_time_diff( $aria_last_ts, time() ) )
						);
					} else {
						esc_html_e( 'No changes recorded yet', 'aria' );
					}
					?>
				</span>
			</a>

			<!-- Most used actions -->
			<a class="aria-dash-ucard" href="<?php echo esc_url( $aria_url_history ); ?>">
				<span class="aria-dash-ucard-head">
					<span class="aria-dash-ucard-ico aria-dash-ucard-ico--tools"><span class="dashicons dashicons-admin-tools" aria-hidden="true"></span></span>
					<span class="aria-dash-ucard-title"><?php esc_html_e( 'Most used', 'aria' ); ?></span>
				</span>
				<?php if ( ! empty( $aria_top_actions ) ) : ?>
					<ul class="aria-dash-ucard-list">
						<?php
						foreach ( $aria_top_actions as $aria_key => $aria_cnt ) :
							$aria_parts = explode( '|', $aria_key, 2 );
							$aria_dom   = $aria_parts[0];
							$aria_act   = isset( $aria_parts[1] ) ? $aria_parts[1] : '';
							?>
							<li>
								<span class="aria-dash-ucard-act"><?php if ( '' !== $aria_dom ) : ?><span class="aria-dash-ucard-dom"><?php echo esc_html( $aria_dom ); ?> </span><?php endif; ?><?php echo esc_html( $aria_act ); ?></span>
								<span class="aria-dash-ucard-cnt"><?php echo esc_html( number_format_i18n( $aria_cnt ) ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<span class="aria-dash-ucard-empty"><?php esc_html_e( 'No activity yet', 'aria' ); ?></span>
				<?php endif; ?>
			</a>

			<!-- Sandbox items -->
			<a class="aria-dash-ucard" href="<?php echo esc_url( $aria_url_sandbox ); ?>">
				<span class="aria-dash-ucard-head">
					<span class="aria-dash-ucard-ico aria-dash-ucard-ico--sandbox"><span class="dashicons dashicons-editor-code" aria-hidden="true"></span></span>
					<span class="aria-dash-ucard-title"><?php esc_html_e( 'Sandbox', 'aria' ); ?></span>
				</span>
				<span class="aria-dash-ucard-num"><?php echo esc_html( number_format_i18n( $aria_snip_total ) ); ?></span>
				<span class="aria-dash-ucard-sub"><?php esc_html_e( 'Blocks, widgets & snippets', 'aria' ); ?></span>
				<span class="aria-dash-ucard-foot">
					<?php
					printf(
						/* translators: 1: active sandbox-item count, 2: draft sandbox-item count */
						esc_html__( '%1$s active · %2$s drafts', 'aria' ),
						esc_html( number_format_i18n( $aria_snip_active ) ),
						esc_html( number_format_i18n( $aria_snip_draft ) )
					);
					?>
				</span>
			</a>

		</div>
	</section>

	<!-- Feature sneak peek -->
	<!-- Explore your toolkit + Aria Cloud banner, side by side (75/25) -->
	<div class="aria-dash-row aria-dash-row--toolkit">
	<section class="aria-dash-section aria-dash-section--toolkit" aria-labelledby="aria-dash-features-h">
		<div class="aria-dash-section-head">
			<h2 id="aria-dash-features-h" class="aria-dash-section-title"><?php esc_html_e( 'Explore your toolkit', 'aria' ); ?></h2>
			<p class="aria-dash-section-sub"><?php esc_html_e( 'Everything this plugin can do, jump straight in.', 'aria' ); ?></p>
		</div>
		<div class="aria-dash-grid">
			<?php
			foreach ( $aria_features as $aria_feature ) :
				if ( empty( $aria_feature['show'] ) ) {
					continue;
				}
				$aria_is_pro_feature = ! empty( $aria_feature['pro'] );
				?>
				<a class="aria-dash-card" href="<?php echo esc_url( $aria_feature['href'] ); ?>">
					<span class="aria-dash-card-icon"><span class="dashicons <?php echo esc_attr( $aria_feature['icon'] ); ?>" aria-hidden="true"></span></span>
					<span class="aria-dash-card-body">
						<span class="aria-dash-card-title">
							<?php echo esc_html( $aria_feature['title'] ); ?>
							<?php if ( $aria_is_pro_feature && $aria_is_free ) : ?>
								<span class="aria-dash-badge aria-dash-badge--pro"><?php esc_html_e( 'Pro', 'aria' ); ?></span>
							<?php endif; ?>
						</span>
						<span class="aria-dash-card-desc"><?php echo esc_html( $aria_feature['desc'] ); ?></span>
					</span>
					<span class="aria-dash-card-arrow dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>

		<aside class="aria-dash-side">
			<!-- Aria Cloud -->
			<div class="aria-dash-promo aria-dash-promo--cloud">
				<span class="aria-dash-promo-badge"><?php esc_html_e( 'Aria Cloud', 'aria' ); ?></span>
				<span class="aria-dash-promo-icon dashicons dashicons-cloud" aria-hidden="true"></span>
				<h3 class="aria-dash-promo-title"><?php esc_html_e( 'Your artifacts, everywhere', 'aria' ); ?></h3>
				<p class="aria-dash-promo-desc"><?php esc_html_e( 'Back up your blocks, widgets and snippets, sync them across sites, and publish to the marketplace.', 'aria' ); ?></p>
				<ul class="aria-dash-promo-list">
					<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'Back up & restore anywhere', 'aria' ); ?></li>
					<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'Sync across all your sites', 'aria' ); ?></li>
					<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'Publish & sell on the marketplace', 'aria' ); ?></li>
				</ul>
				<a class="aria-dash-promo-cta" href="<?php echo esc_url( admin_url( 'admin.php?page=aria-connection' ) ); ?>">
					<?php esc_html_e( 'Explore Aria Cloud', 'aria' ); ?><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
				</a>
			</div>
			<!-- Aria Pro -->
			<div class="aria-dash-promo aria-dash-promo--pro">
				<span class="aria-dash-promo-badge"><?php esc_html_e( 'Aria Pro', 'aria' ); ?></span>
				<?php if ( $aria_is_free ) : ?>
					<span class="aria-dash-promo-icon dashicons dashicons-star-filled" aria-hidden="true"></span>
					<h3 class="aria-dash-promo-title"><?php esc_html_e( 'Unlock the full toolkit', 'aria' ); ?></h3>
					<p class="aria-dash-promo-desc"><?php esc_html_e( 'Widget & block builder, AI Chat, SEO & accessibility, Themer, Templates, and more.', 'aria' ); ?></p>
					<a class="aria-dash-promo-cta" href="<?php echo esc_url( function_exists( 'aria_upgrade_url' ) ? aria_upgrade_url() : 'https://aria-mcp.dev/pricing' ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Upgrade to Pro', 'aria' ); ?><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
					</a>
				<?php else : ?>
					<span class="aria-dash-promo-icon dashicons dashicons-yes-alt" aria-hidden="true"></span>
					<h3 class="aria-dash-promo-title"><?php esc_html_e( 'You\'re on the Pro plan', 'aria' ); ?></h3>
					<p class="aria-dash-promo-desc"><?php esc_html_e( 'Thanks for going Pro — every premium feature is unlocked on this site.', 'aria' ); ?></p>
					<span class="aria-dash-promo-note"><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'Pro plan active', 'aria' ); ?></span>
				<?php endif; ?>
			</div>
		</aside>
	</div><!-- .aria-dash-row--toolkit -->

	<!-- Video guides + help, side by side (70/30) -->
	<div class="aria-dash-row">

	<!-- Featured video guides -->
	<section class="aria-dash-section aria-dash-section--videos" aria-labelledby="aria-dash-videos-h">
		<div class="aria-dash-section-head">
			<h2 id="aria-dash-videos-h" class="aria-dash-section-title"><?php esc_html_e( 'Featured video guides', 'aria' ); ?></h2>
			<p class="aria-dash-section-sub"><?php esc_html_e( 'Watch and learn, from first connection to full-page builds.', 'aria' ); ?></p>
		</div>
		<div class="aria-dash-videos">
			<?php
			foreach ( $aria_videos as $aria_video ) :
				$aria_video_url = 'https://www.youtube.com/watch?v=' . rawurlencode( $aria_video['id'] );
				$aria_video_img = 'https://i.ytimg.com/vi/' . rawurlencode( $aria_video['id'] ) . '/hqdefault.jpg';
				?>
				<a class="aria-dash-video" href="<?php echo esc_url( $aria_video_url ); ?>" target="_blank" rel="noopener noreferrer">
					<span class="aria-dash-video-thumb">
						<img class="aria-dash-video-img" src="<?php echo esc_url( $aria_video_img ); ?>" alt="" loading="lazy" />
						<span class="aria-dash-video-play" aria-hidden="true"><span class="dashicons dashicons-controls-play"></span></span>
					</span>
					<span class="aria-dash-video-meta">
						<span class="aria-dash-video-title"><?php echo esc_html( $aria_video['title'] ); ?></span>
						<span class="aria-dash-video-channel"><span class="dashicons dashicons-video-alt3" aria-hidden="true"></span><?php echo esc_html( $aria_video['channel'] ); ?></span>
					</span>
				</a>
			<?php endforeach; ?>
			<a class="aria-dash-video aria-dash-video--more" href="https://aria-mcp.dev/tutorials" target="_blank" rel="noopener noreferrer">
				<span class="aria-dash-more-inner">
					<span class="aria-dash-more-icon"><span class="dashicons dashicons-playlist-video" aria-hidden="true"></span></span>
					<span class="aria-dash-more-title"><?php esc_html_e( 'Watch More', 'aria' ); ?></span>
					<span class="aria-dash-more-sub"><?php esc_html_e( 'See all tutorials', 'aria' ); ?><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></span>
				</span>
			</a>
		</div>
	</section>

	<!-- Help & resources -->
	<section class="aria-dash-section aria-dash-section--help" aria-labelledby="aria-dash-help-h">
		<div class="aria-dash-section-head">
			<h2 id="aria-dash-help-h" class="aria-dash-section-title"><?php esc_html_e( 'Help &amp; resources', 'aria' ); ?></h2>
			<p class="aria-dash-section-sub"><?php esc_html_e( 'Quick links to the free and premium support channels.', 'aria' ); ?></p>
		</div>
		<?php
		$aria_ver = class_exists( 'Aria_GitHub_Updater' )
			? Aria_GitHub_Updater::current_update_status()
			: array( 'current' => ARIA_VERSION, 'latest' => ARIA_VERSION, 'update_available' => false, 'update_url' => admin_url( 'plugins.php' ) );
		?>
		<?php if ( ! empty( $aria_ver['update_available'] ) ) : ?>
			<a class="aria-dash-version aria-dash-version--update" href="<?php echo esc_url( $aria_ver['update_url'] ); ?>">
				<span class="aria-dash-version-dot" aria-hidden="true"></span>
				<span class="aria-dash-version-text">
					<span class="aria-dash-version-title"><?php esc_html_e( 'Update available', 'aria' ); ?></span>
					<span class="aria-dash-version-sub">
						<?php
						printf(
							/* translators: 1: installed version, 2: available version */
							esc_html__( 'You have v%1$s, v%2$s is ready to install.', 'aria' ),
							esc_html( $aria_ver['current'] ),
							esc_html( $aria_ver['latest'] )
						);
						?>
					</span>
				</span>
				<span class="aria-dash-version-cta"><?php esc_html_e( 'Update now', 'aria' ); ?><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></span>
			</a>
		<?php else : ?>
			<div class="aria-dash-version aria-dash-version--ok">
				<span class="aria-dash-version-dot" aria-hidden="true"></span>
				<span class="aria-dash-version-text">
					<span class="aria-dash-version-title"><?php esc_html_e( 'You\'re on the latest version', 'aria' ); ?></span>
					<span class="aria-dash-version-sub">
						<?php
						printf(
							/* translators: %s: installed version number */
							esc_html__( 'Aria v%s', 'aria' ),
							esc_html( $aria_ver['current'] )
						);
						?>
					</span>
				</span>
			</div>
		<?php endif; ?>
		<div class="aria-dash-help">
			<a class="aria-dash-help-link" href="https://aria-mcp.dev/docs" target="_blank" rel="noopener noreferrer">
				<span class="dashicons dashicons-book" aria-hidden="true"></span>
				<span>
					<span class="aria-dash-help-title"><?php esc_html_e( 'Documentation', 'aria' ); ?></span>
					<span class="aria-dash-help-desc"><?php esc_html_e( 'Guides and reference for every feature.', 'aria' ); ?></span>
				</span>
			</a>
			<a class="aria-dash-help-link" href="https://support.msrbuilds.com/" target="_blank" rel="noopener noreferrer">
				<span class="dashicons dashicons-sos" aria-hidden="true"></span>
				<span>
					<span class="aria-dash-help-title"><?php esc_html_e( 'Ticket Support', 'aria' ); ?></span>
					<span class="aria-dash-help-desc"><?php esc_html_e( 'Stuck? Open a ticket with our team.', 'aria' ); ?></span>
				</span>
			</a>
			<a class="aria-dash-help-link" href="https://www.facebook.com/groups/aria" target="_blank" rel="noopener noreferrer">
				<span class="dashicons dashicons-groups" aria-hidden="true"></span>
				<span>
					<span class="aria-dash-help-title"><?php esc_html_e( 'Community', 'aria' ); ?></span>
					<span class="aria-dash-help-desc"><?php esc_html_e( 'Share builds and get tips from other users.', 'aria' ); ?></span>
				</span>
			</a>
			<a class="aria-dash-help-link" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $aria_page . '-changelog' ) ); ?>">
				<span class="dashicons dashicons-backup" aria-hidden="true"></span>
				<span>
					<span class="aria-dash-help-title"><?php esc_html_e( 'Changelog', 'aria' ); ?></span>
					<span class="aria-dash-help-desc"><?php esc_html_e( 'See what\'s new in the latest releases.', 'aria' ); ?></span>
				</span>
			</a>
		</div>
	</section>

	</div><!-- .aria-dash-row -->

</div>
