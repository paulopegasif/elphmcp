<?php
/**
 * Dashboard tab: what agents did on this site and whether the result was checked.
 *
 * Headline figures, the last visual check, recent activity, the update controls
 * and links to every section. Included from ELPHMCP_Admin::render_page(), so
 * `$this` is the admin instance.
 *
 * @package ELPHMCP
 * @since   3.1.0
 *
 * @var ELPHMCP_Admin $this
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$elphmcp_page        = ELPHMCP_Admin::PAGE_SLUG;
$elphmcp_url_history = admin_url( 'admin.php?page=' . $elphmcp_page . '-history' );
$elphmcp_url_connect = admin_url( 'admin.php?page=' . $elphmcp_page . '-connection' );

$elphmcp_stats    = $this->get_dashboard_stats();
$elphmcp_check    = ELPHMCP_Visual_Last_Check::get();
$elphmcp_activity = ELPHMCP_Admin::recent_activity( ELPHMCP_Change_Log::all(), $elphmcp_check );

// Why no new check can run here, or '' when the sidecar works.
$elphmcp_no_sidecar = ELPHMCP_Visual_Runner::unavailable_reason();

$elphmcp_ver = ELPHMCP_GitHub_Updater::current_update_status();

$elphmcp_states = array(
	'applied'  => array( 'elph-pill--ok', __( 'applied', 'elphmcp' ) ),
	'reverted' => array( '', __( 'reverted', 'elphmcp' ) ),
	'read'     => array( 'elph-pill--info', __( 'read', 'elphmcp' ) ),
);

/**
 * Every section, for the link grid. `show` mirrors the tab visibility rules.
 */
$elphmcp_features = array(
	array(
		'icon'  => 'dashicons-admin-tools',
		'title' => __( 'Tools', 'elphmcp' ),
		'desc'  => sprintf(
			/* translators: %s: number of available MCP tools */
			__( 'Choose which of the %s tools an agent can call.', 'elphmcp' ),
			number_format_i18n( $elphmcp_stats['total'] )
		),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-tools' ),
		'show'  => true,
	),
	array(
		'icon'  => 'dashicons-admin-links',
		'title' => __( 'Connection', 'elphmcp' ),
		'desc'  => __( 'Server address, application password and client configuration.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-connection' ),
		'show'  => true,
	),
	array(
		'icon'  => 'dashicons-screenoptions',
		'title' => __( 'Modules', 'elphmcp' ),
		'desc'  => __( 'Turn whole features on or off, such as Themer, Memory or Brand Kits.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-modules' ),
		'show'  => true,
	),
	array(
		'icon'  => 'dashicons-undo',
		'title' => __( 'History', 'elphmcp' ),
		'desc'  => __( 'Changes made by agents. Reversible ones can be rolled back.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-history' ),
		'show'  => true,
	),
	array(
		'icon'  => 'dashicons-format-chat',
		'title' => __( 'AI Chat', 'elphmcp' ),
		'desc'  => __( 'Edit pages by chat inside the Elementor and Gutenberg editors.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-ai-chat' ),
		'show'  => $this->ai_chat_tab_visible(),
	),
	array(
		'icon'  => 'dashicons-layout',
		'title' => __( 'ELPHMCP Themer', 'elphmcp' ),
		'desc'  => __( 'Headers, footers and layouts assigned by display conditions.', 'elphmcp' ),
		'href'  => admin_url( 'edit.php?post_type=elphmcp_theme_tpl' ),
		'show'  => class_exists( 'ELPHMCP_Themer_Module' ) && ELPHMCP_Themer_Module::is_enabled(),
	),
	array(
		'icon'  => 'dashicons-lightbulb',
		'title' => __( 'Prompts', 'elphmcp' ),
		'desc'  => __( 'Ready-made prompts for building pages and sections.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-prompts' ),
		'show'  => $this->module_tab_visible( 'prompts' ),
	),
	array(
		'icon'  => 'dashicons-art',
		'title' => __( 'Brand Kits', 'elphmcp' ),
		'desc'  => __( 'Apply a color palette and typography to the global styles.', 'elphmcp' ),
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
		'desc'  => __( 'Guides an agent can load before working on this site.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-skills' ),
		'show'  => true,
	),
	array(
		'icon'  => 'dashicons-editor-code',
		'title' => __( 'Sandbox', 'elphmcp' ),
		'desc'  => __( 'Review and activate the blocks, widgets and PHP snippets agents write.', 'elphmcp' ),
		'href'  => admin_url( 'admin.php?page=' . $elphmcp_page . '-widgets' ),
		'show'  => true,
	),
);

?>
<div class="elph-dash">

	<div class="elph-page-head">
		<div>
			<h2><?php esc_html_e( 'Dashboard', 'elphmcp' ); ?></h2>
			<p><?php esc_html_e( 'What agents did on this site and whether the result was checked.', 'elphmcp' ); ?></p>
		</div>
		<div class="elph-actions">
			<a class="elph-btn elph-btn--primary" href="<?php echo esc_url( $elphmcp_url_connect ); ?>"><?php esc_html_e( 'Connect a client', 'elphmcp' ); ?></a>
		</div>
	</div>

	<section class="elph-grid elph-grid--4" aria-label="<?php esc_attr_e( 'At a glance', 'elphmcp' ); ?>">
		<div class="elph-stat">
			<div class="elph-stat-value"><?php echo esc_html( number_format_i18n( $elphmcp_stats['enabled'] ) ); ?><small> / <?php echo esc_html( number_format_i18n( $elphmcp_stats['total'] ) ); ?></small></div>
			<div class="elph-stat-label"><?php esc_html_e( 'tools enabled', 'elphmcp' ); ?></div>
		</div>
		<div class="elph-stat">
			<div class="elph-stat-value"><?php echo esc_html( number_format_i18n( $elphmcp_stats['calls'] ) . ( $elphmcp_stats['calls_at_least'] ? '+' : '' ) ); ?></div>
			<div class="elph-stat-label"><?php esc_html_e( 'MCP calls in the last 7 days', 'elphmcp' ); ?></div>
		</div>
		<div class="elph-stat">
			<div class="elph-stat-value"><?php echo esc_html( number_format_i18n( $elphmcp_stats['changes'] ) ); ?></div>
			<div class="elph-stat-label">
				<?php
				printf(
					/* translators: %s: number of reverted changes */
					esc_html__( 'changes in History · %s reverted', 'elphmcp' ),
					esc_html( number_format_i18n( $elphmcp_stats['reverted'] ) )
				);
				?>
			</div>
		</div>
		<div class="elph-stat">
			<div class="elph-stat-value"><?php echo esc_html( number_format_i18n( $elphmcp_check['total'] ?? 0 ) ); ?></div>
			<div class="elph-stat-label">
				<?php
				if ( $elphmcp_check ) {
					printf(
						/* translators: %s: date the counting started */
						esc_html__( 'visual checks since %s', 'elphmcp' ),
						esc_html( wp_date( get_option( 'date_format' ), $elphmcp_check['since'] ) )
					);
				} else {
					esc_html_e( 'visual checks', 'elphmcp' );
				}
				?>
			</div>
		</div>
	</section>

	<div class="elph-grid elph-dash-main">

		<section class="elph-card" aria-labelledby="elph-dash-check">
			<?php if ( ! $elphmcp_check ) : ?>
				<h3 id="elph-dash-check" class="elph-card-title"><?php esc_html_e( 'Last visual check', 'elphmcp' ); ?></h3>
				<div class="elph-empty elph-dash-empty">
					<svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path fill="currentColor" d="M5 5h22v4H9v5h10v4H9v5h12v4H5z"/><path class="elph-dash-dot" d="M23 23h4v4h-4z"/></svg>
					<h3><?php esc_html_e( 'No visual check yet', 'elphmcp' ); ?></h3>
					<?php if ( '' === $elphmcp_no_sidecar ) : ?>
						<p>
							<?php
							printf(
								/* translators: %s: tool name */
								esc_html__( 'Ask a connected agent to run %s on a page. The result at each width appears here.', 'elphmcp' ),
								'<code>check-responsive</code>'
							);
							?>
						</p>
					<?php else : ?>
						<p>
							<?php
							printf(
								/* translators: %s: tool name */
								esc_html__( 'Once the requirement below is met, ask a connected agent to run %s on a page.', 'elphmcp' ),
								'<code>check-responsive</code>'
							);
							?>
						</p>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<?php
				$elphmcp_post   = get_post( $elphmcp_check['post_id'] );
				$elphmcp_widths = $elphmcp_check['widths'];
				$elphmcp_passed = count( array_filter( $elphmcp_widths, array( 'ELPHMCP_Visual_Last_Check', 'passed' ) ) );
				$elphmcp_all_ok = count( $elphmcp_widths ) === $elphmcp_passed;
				$elphmcp_widest = max( array_keys( $elphmcp_widths ) );
				?>
				<div class="elph-card-head">
					<h3 id="elph-dash-check" class="elph-card-title"><?php esc_html_e( 'Last visual check', 'elphmcp' ); ?></h3>
					<span class="elph-pill <?php echo $elphmcp_all_ok ? 'elph-pill--ok' : 'elph-pill--error'; ?>">
						<?php
						printf(
							/* translators: 1: widths without problems, 2: widths checked */
							esc_html( _n( '%1$s of %2$s width passed', '%1$s of %2$s widths passed', count( $elphmcp_widths ), 'elphmcp' ) ),
							esc_html( number_format_i18n( $elphmcp_passed ) ),
							esc_html( number_format_i18n( count( $elphmcp_widths ) ) )
						);
						?>
					</span>
				</div>
				<p class="elph-muted elph-dash-meta">
					<?php
					if ( $elphmcp_post ) {
						$elphmcp_title = get_the_title( $elphmcp_post );
						/* translators: %s: page title */
						$elphmcp_what = sprintf( __( '“%s”', 'elphmcp' ), '' !== $elphmcp_title ? wp_strip_all_tags( $elphmcp_title ) : __( '(no title)', 'elphmcp' ) );
					} else {
						/* translators: %d: post ID */
						$elphmcp_what = sprintf( __( 'Page #%d, since deleted', 'elphmcp' ), $elphmcp_check['post_id'] );
					}
					echo esc_html( html_entity_decode( $elphmcp_what, ENT_QUOTES, 'UTF-8' ) );
					echo ' · ';
					/* translators: %s: human-readable time difference */
					echo esc_html( sprintf( __( '%s ago', 'elphmcp' ), human_time_diff( $elphmcp_check['time'] ) ) );
					echo ' · ';
					?>
					<span class="elph-mono"><?php echo esc_html( $elphmcp_check['tool'] ); ?></span>
				</p>

				<ul class="elph-dash-widths">
					<?php foreach ( $elphmcp_widths as $elphmcp_width => $elphmcp_entry ) : ?>
						<?php
						$elphmcp_ok    = ELPHMCP_Visual_Last_Check::passed( $elphmcp_entry );
						$elphmcp_facts = array();
						if ( $elphmcp_entry['load_error'] ) {
							$elphmcp_facts[] = __( 'page did not load', 'elphmcp' );
						} else {
							$elphmcp_facts[] = $elphmcp_entry['overflow'] ? __( 'horizontal overflow', 'elphmcp' ) : __( 'no overflow', 'elphmcp' );
							$elphmcp_other   = $elphmcp_entry['high'] - ( $elphmcp_entry['overflow'] ? 1 : 0 );
							if ( $elphmcp_other > 0 ) {
								/* translators: %s: number of problems */
								$elphmcp_facts[] = sprintf( $elphmcp_entry['overflow'] ? _n( '%s other problem', '%s other problems', $elphmcp_other, 'elphmcp' ) : _n( '%s problem', '%s problems', $elphmcp_other, 'elphmcp' ), number_format_i18n( $elphmcp_other ) );
							}
						}
						if ( null !== $elphmcp_entry['diff'] ) {
							/* translators: %s: difference percentage against the baseline */
							$elphmcp_facts[] = sprintf( __( 'diff %s%%', 'elphmcp' ), number_format_i18n( $elphmcp_entry['diff'], 1 ) );
						}
						?>
						<li class="<?php echo $elphmcp_ok ? 'is-ok' : 'is-bad'; ?>">
							<span class="elph-dash-bar" style="width:<?php echo esc_attr( (string) round( 100 * $elphmcp_width / $elphmcp_widest ) ); ?>%" aria-hidden="true"></span>
							<b><?php echo esc_html( (string) $elphmcp_width ); ?></b>
							<span><?php echo esc_html( implode( ' · ', $elphmcp_facts ) ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>

				<?php if ( $elphmcp_post ) : ?>
					<?php if ( '' !== $elphmcp_check['revision'] && $elphmcp_post->post_modified_gmt !== $elphmcp_check['revision'] ) : ?>
						<p class="elph-muted elph-dash-stale"><?php esc_html_e( 'The page was edited after this check.', 'elphmcp' ); ?></p>
					<?php endif; ?>
					<?php
					$elphmcp_is_public = 'publish' === $elphmcp_post->post_status;
					$elphmcp_view      = 'trash' === $elphmcp_post->post_status ? '' : ( $elphmcp_is_public ? get_permalink( $elphmcp_post ) : get_preview_post_link( $elphmcp_post ) );
					$elphmcp_edit      = 'trash' === $elphmcp_post->post_status ? '' : get_edit_post_link( $elphmcp_post, 'raw' );
					?>
					<?php if ( $elphmcp_view || $elphmcp_edit ) : ?>
						<div class="elph-actions">
							<?php if ( $elphmcp_view ) : ?>
								<a class="elph-btn elph-btn--secondary elph-btn--sm" href="<?php echo esc_url( $elphmcp_view ); ?>"><?php echo $elphmcp_is_public ? esc_html__( 'View page', 'elphmcp' ) : esc_html__( 'Preview page', 'elphmcp' ); ?></a>
							<?php endif; ?>
							<?php if ( $elphmcp_edit ) : ?>
								<a class="elph-btn elph-btn--ghost elph-btn--sm" href="<?php echo esc_url( $elphmcp_edit ); ?>"><?php esc_html_e( 'Edit page', 'elphmcp' ); ?></a>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( '' !== $elphmcp_no_sidecar ) : ?>
				<div class="elph-note elph-note--warn elph-dash-note">
					<strong><?php esc_html_e( 'New visual checks cannot run on this server.', 'elphmcp' ); ?></strong>
					<?php echo esc_html( $elphmcp_no_sidecar ); ?>
				</div>
			<?php endif; ?>
		</section>

		<section class="elph-card" aria-labelledby="elph-dash-activity">
			<div class="elph-card-head">
				<h3 id="elph-dash-activity" class="elph-card-title"><?php esc_html_e( 'Recent activity', 'elphmcp' ); ?></h3>
				<a class="elph-dash-link" href="<?php echo esc_url( $elphmcp_url_history ); ?>"><?php esc_html_e( 'History', 'elphmcp' ); ?></a>
			</div>
			<?php if ( ! $elphmcp_activity ) : ?>
				<div class="elph-empty elph-dash-empty">
					<svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path fill="currentColor" d="M5 5h22v4H9v5h10v4H9v5h12v4H5z"/><path class="elph-dash-dot" d="M23 23h4v4h-4z"/></svg>
					<h3><?php esc_html_e( 'No changes recorded', 'elphmcp' ); ?></h3>
					<p><?php esc_html_e( 'When an agent edits a page, a file or the database, the change appears here. Reversible changes can be rolled back.', 'elphmcp' ); ?></p>
				</div>
			<?php else : ?>
				<ul class="elph-dash-activity">
					<?php foreach ( $elphmcp_activity as $elphmcp_row ) : ?>
						<?php list( $elphmcp_pill, $elphmcp_state ) = $elphmcp_states[ $elphmcp_row['state'] ]; ?>
						<li>
							<span class="elph-dash-what">
								<span class="elph-mono"><?php echo esc_html( $elphmcp_row['name'] ); ?></span>
								<?php if ( '' !== $elphmcp_row['target'] ) : ?>
									<small title="<?php echo esc_attr( $elphmcp_row['target'] ); ?>"><?php echo esc_html( html_entity_decode( $elphmcp_row['target'], ENT_QUOTES, 'UTF-8' ) ); ?></small>
								<?php endif; ?>
							</span>
							<span class="elph-pill <?php echo esc_attr( $elphmcp_pill ); ?>"><?php echo esc_html( $elphmcp_state ); ?></span>
							<time datetime="<?php echo esc_attr( gmdate( 'c', $elphmcp_row['time'] ) ); ?>"><?php echo esc_html( human_time_diff( $elphmcp_row['time'] ) ); ?></time>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
	</div>

	<div class="elph-grid elph-grid--2">
		<section class="elph-card elph-dash-split">
			<div>
				<h3 class="elph-card-title"><?php echo $elphmcp_ver['update_available'] ? esc_html__( 'Update available', 'elphmcp' ) : esc_html__( 'You are on the latest version', 'elphmcp' ); ?></h3>
				<p class="elph-muted">
					<?php
					if ( $elphmcp_ver['update_available'] ) {
						printf(
							/* translators: 1: installed version, 2: available version */
							esc_html__( 'ELPHMCP %1$s installed, %2$s ready to install', 'elphmcp' ),
							esc_html( $elphmcp_ver['current'] ),
							esc_html( $elphmcp_ver['latest'] )
						);
					} else {
						echo esc_html( 'ELPHMCP ' . $elphmcp_ver['current'] );
					}
					echo ' · ';
					if ( ELPHMCP_Self_Updater::is_locked_off() ) {
						esc_html_e( 'automatic updates disabled by ELPHMCP_DISABLE_SELF_UPDATE in wp-config.php', 'elphmcp' );
					} elseif ( ELPHMCP_Self_Updater::is_enabled() ) {
						esc_html_e( 'automatic updates on · checks twice a day', 'elphmcp' );
					} else {
						esc_html_e( 'automatic updates off', 'elphmcp' );
					}
					?>
				</p>
				<?php
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only result flag set by the redirect.
				$elphmcp_check = isset( $_GET['elphmcp_update_check'] ) ? sanitize_key( wp_unslash( $_GET['elphmcp_update_check'] ) ) : '';
				if ( 'ok' === $elphmcp_check ) :
					?>
					<p class="elph-muted" role="status"><?php esc_html_e( 'Checked just now.', 'elphmcp' ); ?></p>
				<?php elseif ( 'failed' === $elphmcp_check ) : ?>
					<p class="elph-muted" role="status"><?php esc_html_e( 'GitHub did not answer, so the version could not be checked. Try again in a few minutes.', 'elphmcp' ); ?></p>
				<?php endif; ?>
				<?php
				$elphmcp_su_last = current_user_can( 'update_plugins' ) ? ELPHMCP_Self_Updater::last_run() : null;
				if ( $elphmcp_su_last ) :
					?>
					<p class="elph-muted">
						<?php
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
						?>
					</p>
				<?php endif; ?>
			</div>
			<?php if ( current_user_can( 'update_plugins' ) ) : ?>
				<div class="elph-actions">
					<?php if ( $elphmcp_ver['update_available'] ) : ?>
						<a class="elph-btn elph-btn--primary elph-btn--sm" href="<?php echo esc_url( $elphmcp_ver['update_url'] ); ?>"><?php esc_html_e( 'Update now', 'elphmcp' ); ?></a>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="<?php echo esc_attr( ELPHMCP_GitHub_Updater::ACTION_CHECK ); ?>" />
						<?php wp_nonce_field( ELPHMCP_GitHub_Updater::ACTION_CHECK ); ?>
						<button type="submit" class="elph-btn elph-btn--secondary elph-btn--sm"><?php esc_html_e( 'Check now', 'elphmcp' ); ?></button>
					</form>
					<?php if ( ! ELPHMCP_Self_Updater::is_locked_off() ) : ?>
						<?php $elphmcp_su_on = ELPHMCP_Self_Updater::is_enabled(); ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="<?php echo esc_attr( ELPHMCP_Self_Updater::ACTION_TOGGLE ); ?>" />
							<input type="hidden" name="enable" value="<?php echo $elphmcp_su_on ? '0' : '1'; ?>" />
							<?php wp_nonce_field( ELPHMCP_Self_Updater::ACTION_TOGGLE ); ?>
							<button type="submit" class="elph-btn elph-btn--secondary elph-btn--sm"><?php echo $elphmcp_su_on ? esc_html__( 'Turn off automatic updates', 'elphmcp' ) : esc_html__( 'Turn on automatic updates', 'elphmcp' ); ?></button>
						</form>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</section>

		<section class="elph-card elph-dash-split">
			<div>
				<h3 class="elph-card-title"><?php esc_html_e( 'Runs on your server', 'elphmcp' ); ?></h3>
				<p class="elph-muted"><?php esc_html_e( 'Open source (GPL), no account or license. The site contacts outside services only for update checks on GitHub and for features you use that need them, such as stock image search. Cloud sync is off by default.', 'elphmcp' ); ?></p>
			</div>
			<a class="elph-btn elph-btn--ghost elph-btn--sm" href="https://github.com/paulopegasif/elphmcp" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Repository', 'elphmcp' ); ?></a>
		</section>
	</div>

	<section class="elph-dash-sections" aria-labelledby="elph-dash-sections">
		<h3 id="elph-dash-sections"><?php esc_html_e( 'Sections', 'elphmcp' ); ?></h3>
		<div class="elph-dash-links">
			<?php foreach ( $elphmcp_features as $elphmcp_feature ) : ?>
				<?php
				if ( empty( $elphmcp_feature['show'] ) ) {
					continue;
				}
				?>
				<a href="<?php echo esc_url( $elphmcp_feature['href'] ); ?>">
					<span class="dashicons <?php echo esc_attr( $elphmcp_feature['icon'] ); ?>" aria-hidden="true"></span>
					<span>
						<strong><?php echo esc_html( $elphmcp_feature['title'] ); ?></strong>
						<small><?php echo esc_html( $elphmcp_feature['desc'] ); ?></small>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>

</div>
