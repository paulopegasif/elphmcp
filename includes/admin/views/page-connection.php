<?php
/**
 * Connection info tab view for the MCP Tools for Elementor admin settings page.
 *
 * Organised into two sub-tabs: "Connections" (server gate + strict schemas +
 * status + client wizard) and "3rd Party Services" (stock-image provider keys).
 *
 * @package ELPHMCP
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var ELPHMCP_Admin $this */
$elphmcp_endpoint      = rest_url( 'mcp/elphmcp-server' );
$elphmcp_enabled_count = $this->get_enabled_tool_count();
$elphmcp_total_count   = $this->get_total_tool_count();
$elphmcp_has_adapter   = class_exists( '\WP\MCP\Core\McpAdapter' );

// Adapter provenance: bundled with ELPHMCP, an external plugin, or unavailable.
$elphmcp_adapter_source = class_exists( 'ELPHMCP_Adapter_Bootstrap' )
	? ELPHMCP_Adapter_Bootstrap::source()
	: ( $elphmcp_has_adapter ? 'external' : 'none' );
$elphmcp_adapter_label = 'bundled' === $elphmcp_adapter_source
	? __( 'Active (bundled)', 'elphmcp' )
	: ( 'external' === $elphmcp_adapter_source ? __( 'Active (plugin)', 'elphmcp' ) : __( 'Not Active', 'elphmcp' ) );

// Abilities API is core in WordPress 6.9+/7.0.
$elphmcp_has_abilities = function_exists( 'wp_register_ability' );

// The "Activate Abilities API for ELPHMCP" gate (on by default).
$elphmcp_server_enabled = class_exists( 'ELPHMCP_Plugin' )
	? ELPHMCP_Plugin::is_server_enabled()
	: ( '1' === (string) get_option( 'elphmcp_server_enabled', '1' ) );
?>

<div class="elementor-mcp-connection">

	<div class="elphmcp-conn-subhead">
		<div class="elementor-mcp-subtabs elementor-mcp-subtabs--flush" data-subtab-key="connection" role="tablist" aria-label="<?php esc_attr_e( 'Connection sections', 'elphmcp' ); ?>">
			<button type="button" class="elementor-mcp-subtab is-active" role="tab" data-tab="conn-main" aria-selected="true" aria-controls="elphmcp-conn-main">
				<span class="elementor-mcp-subtab-label"><?php esc_html_e( 'MCP', 'elphmcp' ); ?></span>
			</button>
			<?php if ( class_exists( 'ELPHMCP_Cloud_Module' ) && ELPHMCP_Cloud_Module::is_enabled() ) : ?>
			<button type="button" class="elementor-mcp-subtab" role="tab" data-tab="conn-cloud" aria-selected="false" aria-controls="elphmcp-conn-cloud">
				<span class="elementor-mcp-subtab-label"><?php esc_html_e( 'Cloud', 'elphmcp' ); ?></span>
			</button>
			<?php endif; ?>
			<button type="button" class="elementor-mcp-subtab" role="tab" data-tab="conn-services" aria-selected="false" aria-controls="elphmcp-conn-services">
				<span class="elementor-mcp-subtab-label"><?php esc_html_e( '3rd Party Services', 'elphmcp' ); ?></span>
			</button>
		</div>
		<div class="elphmcp-subtab-actions">
			<button type="submit" form="elphmcp-conn-form" class="button button-primary elphmcp-subtab-save" data-save-for="conn-main"><?php esc_html_e( 'Save Settings', 'elphmcp' ); ?></button>
			<button type="submit" form="elphmcp-conn-services-form" class="button button-primary elphmcp-subtab-save" data-save-for="conn-services" hidden><?php esc_html_e( 'Save Settings', 'elphmcp' ); ?></button>
		</div>
	</div>

	<?php // ===== Sub-tab: Connections ===== ?>
	<div class="elementor-mcp-tabpanel is-active" id="elphmcp-conn-main" role="tabpanel" data-tab="conn-main">

		<!-- Server Status -->
		<div class="elementor-mcp-section">
			<h2><?php esc_html_e( 'Server Status', 'elphmcp' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Current status of your MCP server and connected components.', 'elphmcp' ); ?></p>

			<div class="elementor-mcp-status-grid">
				<div class="elementor-mcp-status-card">
					<span class="elementor-mcp-status-card-icon elementor-mcp-status-card-icon--ok">
						<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/></svg>
					</span>
					<span class="elementor-mcp-status-card-info">
						<span class="elementor-mcp-status-card-label"><?php esc_html_e( 'MCP Tools for Elementor', 'elphmcp' ); ?></span>
						<span class="elementor-mcp-status-card-value"><?php esc_html_e( 'Active', 'elphmcp' ); ?></span>
					</span>
				</div>

				<div class="elementor-mcp-status-card">
					<span class="elementor-mcp-status-card-icon <?php echo esc_attr( $elphmcp_has_adapter ? 'elementor-mcp-status-card-icon--ok' : 'elementor-mcp-status-card-icon--warn' ); ?>">
						<?php if ( $elphmcp_has_adapter ) : ?>
							<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/></svg>
						<?php else : ?>
							<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"/></svg>
						<?php endif; ?>
					</span>
					<span class="elementor-mcp-status-card-info">
						<span class="elementor-mcp-status-card-label"><?php esc_html_e( 'MCP Adapter', 'elphmcp' ); ?></span>
						<span class="elementor-mcp-status-card-value"><?php echo esc_html( $elphmcp_adapter_label ); ?></span>
					</span>
				</div>

				<div class="elementor-mcp-status-card">
					<span class="elementor-mcp-status-card-icon <?php echo esc_attr( $elphmcp_server_enabled ? 'elementor-mcp-status-card-icon--ok' : 'elementor-mcp-status-card-icon--warn' ); ?>">
						<?php if ( $elphmcp_server_enabled ) : ?>
							<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/></svg>
						<?php else : ?>
							<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"/></svg>
						<?php endif; ?>
					</span>
					<span class="elementor-mcp-status-card-info">
						<span class="elementor-mcp-status-card-label"><?php esc_html_e( 'MCP Server', 'elphmcp' ); ?></span>
						<span class="elementor-mcp-status-card-value"><?php echo esc_html( $elphmcp_server_enabled ? __( 'Enabled', 'elphmcp' ) : __( 'Disabled', 'elphmcp' ) ); ?></span>
					</span>
				</div>

				<div class="elementor-mcp-status-card">
					<span class="elementor-mcp-status-card-icon elementor-mcp-status-card-icon--ok">
						<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M5 3a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2H5zM5 11a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2v-2a2 2 0 00-2-2H5zM11 5a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V5zM11 13a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
					</span>
					<span class="elementor-mcp-status-card-info">
						<span class="elementor-mcp-status-card-label"><?php esc_html_e( 'Tools Enabled', 'elphmcp' ); ?></span>
						<span class="elementor-mcp-status-card-value">
							<?php
							printf(
								/* translators: %1$d: enabled count, %2$d: total count */
								esc_html__( '%1$d / %2$d', 'elphmcp' ),
								(int) $elphmcp_enabled_count,
								(int) $elphmcp_total_count
							);
							?>
						</span>
					</span>
				</div>
			</div>

			<div class="elementor-mcp-endpoint">
				<code><?php echo esc_html( $elphmcp_endpoint ); ?></code>
				<button type="button" class="button elementor-mcp-copy-btn" data-target="elementor-mcp-endpoint-copy"><?php esc_html_e( 'Copy', 'elphmcp' ); ?></button>
				<textarea id="elementor-mcp-endpoint-copy" class="elementor-mcp-copy-source"><?php echo esc_html( $elphmcp_endpoint ); ?></textarea>
			</div>
		</div>

		<form method="post" action="options.php" id="elphmcp-conn-form" class="elementor-mcp-activate-form">
			<?php settings_fields( ELPHMCP_Admin::SETTINGS_GROUP_SERVER ); ?>

			<div class="elphmcp-conn-cards">

				<?php // Card A: server gate. ?>
				<div class="elphmcp-conn-card">
					<h2 class="elphmcp-conn-card-title"><?php esc_html_e( 'Activate Abilities API for ELPHMCP', 'elphmcp' ); ?></h2>

					<label class="elphmcp-switch elphmcp-conn-toggle">
						<input
							type="checkbox"
							name="<?php echo esc_attr( ELPHMCP_Plugin::OPTION_SERVER_ENABLED ); ?>"
							value="1"
							<?php checked( $elphmcp_server_enabled ); ?>
						/>
						<span class="elementor-mcp-toggle" aria-hidden="true"><span class="elementor-mcp-toggle-track"></span></span>
						<span class="elphmcp-switch-label"><?php esc_html_e( 'Expose ELPHMCP tools to AI agents on this site', 'elphmcp' ); ?></span>
					</label>

					<p class="elementor-mcp-activate-note elementor-mcp-activate-note--security">
						<strong><?php esc_html_e( 'Security note:', 'elphmcp' ); ?></strong>
						<?php esc_html_e( 'When enabled, connected AI agents can create, edit, and delete Elementor pages and content on this site through the MCP server. Use a capable AI model and set your client to ask for confirmation before every action, read what the agent is about to do before approving.', 'elphmcp' ); ?>
					</p>
					<p class="elementor-mcp-activate-note">
						<?php
						if ( $elphmcp_has_abilities ) {
							printf(
								/* translators: %s: how the MCP Adapter is provided. */
								esc_html__( 'WordPress Abilities API: core (no separate plugin needed). MCP Adapter: %s.', 'elphmcp' ),
								'bundled' === $elphmcp_adapter_source
									? esc_html__( 'bundled with ELPHMCP', 'elphmcp' )
									: ( 'external' === $elphmcp_adapter_source ? esc_html__( 'provided by an active MCP Adapter plugin', 'elphmcp' ) : esc_html__( 'unavailable', 'elphmcp' ) )
							);
						} else {
							esc_html_e( 'WordPress Abilities API is unavailable, WordPress 6.9 or newer is required.', 'elphmcp' );
						}
						?>
					</p>
				</div>

				<?php // Card B: strict schemas. ?>
				<div class="elphmcp-conn-card">
					<h2 class="elphmcp-conn-card-title"><?php esc_html_e( 'OpenAI-strict tool schemas', 'elphmcp' ); ?></h2>

					<label class="elphmcp-switch elphmcp-conn-toggle">
						<input
							type="checkbox"
							name="elphmcp_strict_schemas"
							value="1"
							<?php checked( '1' === (string) get_option( 'elphmcp_strict_schemas', '0' ) ); ?>
						/>
						<span class="elementor-mcp-toggle" aria-hidden="true"><span class="elementor-mcp-toggle-track"></span></span>
						<span class="elphmcp-switch-label"><?php esc_html_e( 'Enable strict function-calling schemas', 'elphmcp' ); ?></span>
					</label>

					<p class="elementor-mcp-activate-note">
						<?php esc_html_e( 'Enable only for OpenAI-compatible strict function-calling clients (e.g. CrewAI) that reject the default tool schemas. It lists every property as required (optional ones become nullable) and sets additionalProperties:false. Leave this OFF for Claude, Gemini, and Antigravity, they work with the default schemas, and strict mode can break Gemini/Antigravity.', 'elphmcp' ); ?>
					</p>
					<p class="elementor-mcp-activate-note">
						<?php
						printf(
							/* translators: %s: link to the Tools tab. */
							esc_html__( 'Looking for Compact tool mode? It now lives on the %s tab, next to the per-tool toggles it works with.', 'elphmcp' ),
							'<a href="' . esc_url( admin_url( 'admin.php?page=elphmcp-tools' ) ) . '">' . esc_html__( 'Tools', 'elphmcp' ) . '</a>'
						);
						?>
					</p>
				</div>

				<?php // Card C: OAuth sign-in. ?>
				<?php $elphmcp_oauth_available = class_exists( 'ELPHMCP_OAuth_Server' ) && ELPHMCP_OAuth_Server::is_available(); ?>
				<div class="elphmcp-conn-card">
					<h2 class="elphmcp-conn-card-title"><?php esc_html_e( 'OAuth sign-in for AI clients', 'elphmcp' ); ?></h2>

					<label class="elphmcp-switch elphmcp-conn-toggle">
						<input
							type="checkbox"
							name="<?php echo esc_attr( ELPHMCP_OAuth_Server::OPTION_ENABLED ); ?>"
							value="1"
							<?php checked( class_exists( 'ELPHMCP_OAuth_Server' ) && ELPHMCP_OAuth_Server::option_enabled() ); ?>
							<?php disabled( ! $elphmcp_oauth_available ); ?>
						/>
						<span class="elementor-mcp-toggle" aria-hidden="true"><span class="elementor-mcp-toggle-track"></span></span>
						<span class="elphmcp-switch-label"><?php esc_html_e( 'Let clients connect by signing in (OAuth), no password to copy', 'elphmcp' ); ?></span>
					</label>

					<?php if ( ! $elphmcp_oauth_available ) : ?>
						<p class="elementor-mcp-activate-note elementor-mcp-activate-note--security">
							<?php esc_html_e( 'OAuth requires HTTPS. This site is not served over HTTPS, so OAuth sign-in is unavailable, use an Application Password below.', 'elphmcp' ); ?>
						</p>
					<?php endif; ?>
					<p class="elementor-mcp-activate-note">
						<?php esc_html_e( 'Claude and other MCP clients connect through a standard authorization flow: they open a page where you approve access from your WordPress login. Administrators only; Application Passwords keep working alongside it.', 'elphmcp' ); ?>
					</p>
				</div>

			</div>
		</form>

		<?php // ===== Choose authentication method ===== ?>
		<?php $elphmcp_oauth_ok = class_exists( 'ELPHMCP_OAuth_Server' ) && ELPHMCP_OAuth_Server::is_enabled(); ?>
		<div class="elementor-mcp-section">
			<h2><?php esc_html_e( 'Choose your authentication method', 'elphmcp' ); ?></h2>

			<div class="elphmcp-auth-methods" role="radiogroup" aria-label="<?php esc_attr_e( 'Authentication method', 'elphmcp' ); ?>">
				<label class="elphmcp-auth-card<?php echo $elphmcp_oauth_ok ? '' : ' is-disabled'; ?>">
					<input type="radio" name="elphmcp_auth_method" value="oauth" <?php checked( $elphmcp_oauth_ok ); disabled( ! $elphmcp_oauth_ok ); ?> />
					<span class="elphmcp-auth-card__title">
						<?php esc_html_e( 'OAuth', 'elphmcp' ); ?>
						<?php if ( $elphmcp_oauth_ok ) : ?><span class="elphmcp-auth-badge"><?php esc_html_e( 'Recommended for your setup', 'elphmcp' ); ?></span><?php endif; ?>
					</span>
					<span class="elphmcp-auth-card__desc"><?php esc_html_e( 'Sign in through the browser, no password to copy.', 'elphmcp' ); ?></span>
					<?php if ( ! $elphmcp_oauth_ok ) : ?>
						<span class="elphmcp-auth-card__note"><?php esc_html_e( 'Unavailable: OAuth needs HTTPS and the OAuth toggle enabled above. Use an Application Password.', 'elphmcp' ); ?></span>
					<?php endif; ?>
				</label>

				<label class="elphmcp-auth-card">
					<input type="radio" name="elphmcp_auth_method" value="app-password" <?php checked( ! $elphmcp_oauth_ok ); ?> />
					<span class="elphmcp-auth-card__title"><?php esc_html_e( 'Application password', 'elphmcp' ); ?></span>
					<span class="elphmcp-auth-card__desc"><?php esc_html_e( 'Generate a password and paste it into the client config.', 'elphmcp' ); ?></span>
				</label>
			</div>

			<?php if ( $elphmcp_oauth_ok ) : ?>
				<p style="margin:14px 0 0;"><a href="#elphmcp-conn-manage-apps" class="elphmcp-manage-apps-link"><?php esc_html_e( 'Manage connected apps', 'elphmcp' ); ?></a></p>
			<?php endif; ?>
		</div>

		<?php // ===== Connected apps (authorized OAuth clients) ===== ?>
		<?php
		$elphmcp_oauth_clients = ( $elphmcp_oauth_ok && class_exists( 'ELPHMCP_OAuth_Store' ) ) ? ELPHMCP_OAuth_Store::list_authorized_clients() : array();
		if ( ! empty( $elphmcp_oauth_clients ) ) :
			?>
			<div class="elementor-mcp-section" id="elphmcp-conn-manage-apps" data-authfor="oauth">
				<h2><?php esc_html_e( 'Connected apps', 'elphmcp' ); ?></h2>
				<table class="widefat striped" style="max-width:760px;">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Client', 'elphmcp' ); ?></th>
							<th><?php esc_html_e( 'Connected as', 'elphmcp' ); ?></th>
							<th><?php esc_html_e( 'Active tokens', 'elphmcp' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
					<?php
					foreach ( $elphmcp_oauth_clients as $elphmcp_oc ) :
						$elphmcp_oc_user = get_userdata( $elphmcp_oc['user_id'] );
						$elphmcp_revoke  = wp_nonce_url(
							admin_url( 'admin-post.php?action=' . ELPHMCP_Admin::ACTION_REVOKE_OAUTH . '&client=' . rawurlencode( $elphmcp_oc['client_id'] ) ),
							ELPHMCP_Admin::ACTION_REVOKE_OAUTH . '_' . $elphmcp_oc['client_id']
						);
						?>
						<tr>
							<td><?php echo esc_html( $elphmcp_oc['client_name'] ); ?></td>
							<td><?php echo esc_html( $elphmcp_oc_user ? $elphmcp_oc_user->user_login : '#' . (int) $elphmcp_oc['user_id'] ); ?></td>
							<td><?php echo (int) $elphmcp_oc['active_tokens']; ?></td>
							<td><a href="<?php echo esc_url( $elphmcp_revoke ); ?>" class="button button-small"><?php esc_html_e( 'Revoke', 'elphmcp' ); ?></a></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>

		<!-- Connect AI Client -->
		<div class="elementor-mcp-section">
			<h2><?php esc_html_e( 'Connect Your AI Client', 'elphmcp' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Pick your client below for tailored setup steps. Your choice of authentication method above changes what you paste.', 'elphmcp' ); ?>
			</p>

			<div data-authfor="app-password">
			<h3><?php esc_html_e( 'Step 1: Generate Your Credentials', 'elphmcp' ); ?></h3>
			<p class="description">
				<?php esc_html_e( 'Pick an administrator and click Generate, a new Application Password is created automatically and every client config below is filled in. No need to visit your profile.', 'elphmcp' ); ?>
			</p>

			<?php
			$elphmcp_current_user = wp_get_current_user();
			$elphmcp_admins       = get_users(
				array(
					'role'    => 'administrator',
					'orderby' => 'display_name',
					'order'   => 'ASC',
				)
			);
			// Only offer users the current user is allowed to manage.
			$elphmcp_admins = array_values(
				array_filter(
					$elphmcp_admins,
					static function ( $elphmcp_u ) {
						return current_user_can( 'edit_user', $elphmcp_u->ID );
					}
				)
			);
			// Sort the current user to the top, then alphabetically.
			usort(
				$elphmcp_admins,
				static function ( $a, $b ) use ( $elphmcp_current_user ) {
					if ( (int) $a->ID === (int) $elphmcp_current_user->ID ) {
						return -1;
					}
					if ( (int) $b->ID === (int) $elphmcp_current_user->ID ) {
						return 1;
					}
					return strcasecmp( (string) $a->display_name, (string) $b->display_name );
				}
			);
			?>

			<div class="elementor-mcp-cred-form">
				<div class="elementor-mcp-cred-field">
					<label for="elementor-mcp-b64-username"><?php esc_html_e( 'Administrator account', 'elphmcp' ); ?></label>
					<select id="elementor-mcp-b64-username">
						<?php foreach ( $elphmcp_admins as $elphmcp_u ) : ?>
							<option
								value="<?php echo esc_attr( (string) $elphmcp_u->ID ); ?>"
								data-login="<?php echo esc_attr( $elphmcp_u->user_login ); ?>"
								<?php selected( (int) $elphmcp_u->ID, (int) $elphmcp_current_user->ID ); ?>
							>
								<?php
								echo esc_html(
									(int) $elphmcp_u->ID === (int) $elphmcp_current_user->ID
										/* translators: %s: username */
										? sprintf( __( '%s (you)', 'elphmcp' ), $elphmcp_u->user_login )
										: $elphmcp_u->user_login
								);
								?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<button type="button" class="button button-primary elementor-mcp-generate-btn" id="elementor-mcp-generate-b64"><?php esc_html_e( 'Generate Password &amp; Configs', 'elphmcp' ); ?></button>

				<p id="elementor-mcp-cred-status" class="description" style="display: none;"></p>

				<div id="elementor-mcp-generated-pw-row" style="display: none;">
					<div class="elementor-mcp-cred-field">
						<label for="elementor-mcp-generated-pw-copy"><?php esc_html_e( 'New Application Password (save it, shown only once)', 'elphmcp' ); ?></label>
						<div class="elementor-mcp-auth-result">
							<code id="elementor-mcp-generated-pw"></code>
							<button type="button" class="button elementor-mcp-copy-btn" data-target="elementor-mcp-generated-pw-copy"><?php esc_html_e( 'Copy', 'elphmcp' ); ?></button>
							<textarea id="elementor-mcp-generated-pw-copy" class="elementor-mcp-copy-source"></textarea>
						</div>
						<p class="description">
							<?php
							printf(
								/* translators: %s: link to profile */
								esc_html__( 'Manage or revoke application passwords under %s.', 'elphmcp' ),
								'<a href="' . esc_url( admin_url( 'profile.php#application-passwords-section' ) ) . '">' . esc_html__( 'Users > Profile', 'elphmcp' ) . '</a>'
							);
							?>
						</p>
					</div>
				</div>

				<details class="elementor-mcp-cred-advanced">
					<summary><?php esc_html_e( 'Use an existing Application Password instead', 'elphmcp' ); ?></summary>
					<div class="elementor-mcp-cred-field" style="margin-top: 8px;">
						<label for="elementor-mcp-b64-app-password"><?php esc_html_e( 'Application Password', 'elphmcp' ); ?></label>
						<input type="text" id="elementor-mcp-b64-app-password" placeholder="xxxx xxxx xxxx xxxx xxxx xxxx" autocomplete="off" />
						<p class="description"><?php esc_html_e( 'If filled in, this is used as-is and no new password is created.', 'elphmcp' ); ?></p>
					</div>
				</details>

				<div id="elementor-mcp-b64-result-row" style="display: none;">
					<div class="elementor-mcp-cred-field">
						<label for="elementor-mcp-b64-result-copy"><?php esc_html_e( 'Authorization header (for direct HTTP clients)', 'elphmcp' ); ?></label>
						<div class="elementor-mcp-auth-result">
							<code id="elementor-mcp-b64-result"></code>
							<button type="button" class="button elementor-mcp-copy-btn" data-target="elementor-mcp-b64-result-copy"><?php esc_html_e( 'Copy', 'elphmcp' ); ?></button>
							<textarea id="elementor-mcp-b64-result-copy" class="elementor-mcp-copy-source"></textarea>
						</div>
					</div>
				</div>

				<div id="elementor-mcp-authtest-row" style="display: none;">
					<button type="button" class="button" id="elementor-mcp-authtest-btn"><?php esc_html_e( 'Test authentication', 'elphmcp' ); ?></button>
					<p id="elementor-mcp-authtest-status" class="description" style="display: none;"></p>

					<div id="elementor-mcp-authtest-fix" class="elementor-mcp-authtest-fix" style="display: none;">
						<p><strong><?php esc_html_e( 'Got 401 Unauthorized? Your server is most likely stripping the Authorization header.', 'elphmcp' ); ?></strong></p>
						<p class="description"><?php esc_html_e( 'Common on Apache, Plesk, LiteSpeed and some Azure/IIS stacks: the Authorization header never reaches PHP, so WordPress never sees the Application Password and every MCP "initialize" fails with Unauthorized. Pass the header through to PHP, then re-test:', 'elphmcp' ); ?></p>

						<p class="description" style="margin-bottom: 4px;"><strong><?php esc_html_e( 'Apache / Plesk / LiteSpeed', 'elphmcp' ); ?></strong>: <?php esc_html_e( 'add to .htaccess, above the # BEGIN WordPress block:', 'elphmcp' ); ?></p>
						<pre class="elementor-mcp-authtest-snippet">&lt;IfModule mod_rewrite.c&gt;
RewriteEngine On
RewriteCond %{HTTP:Authorization} ^(.*)
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
&lt;/IfModule&gt;
SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1</pre>

						<p class="description" style="margin-bottom: 4px;"><strong><?php esc_html_e( 'Nginx', 'elphmcp' ); ?></strong>: <?php esc_html_e( 'add inside the PHP location block, then reload nginx:', 'elphmcp' ); ?></p>
						<pre class="elementor-mcp-authtest-snippet">fastcgi_param HTTP_AUTHORIZATION $http_authorization;</pre>

						<p class="description">
							<?php
							printf(
								/* translators: %s: command-line example */
								esc_html__( 'You can also confirm from a terminal: %s, a 200 response means auth works; 401 means the header is being stripped.', 'elphmcp' ),
								'<code>curl -u "USER:APP PASSWORD" ' . esc_html( esc_url_raw( rest_url( 'wp/v2/users/me' ) ) ) . '</code>'
							);
							?>
						</p>
					</div>
				</div>
			</div>
			</div><?php // /[data-authfor="app-password"] (Step 1 generate) ?>

			<div id="elementor-mcp-client-picker">
				<h3><?php esc_html_e( 'Connect Your AI Client', 'elphmcp' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Pick the app you will connect from, the setup steps below are tailored to it.', 'elphmcp' ); ?></p>

				<div class="elementor-mcp-client-grid" role="tablist" aria-label="<?php esc_attr_e( 'AI client', 'elphmcp' ); ?>">
					<?php foreach ( ELPHMCP_Admin::connection_clients() as $elphmcp_client ) : ?>
						<button
							type="button"
							class="elementor-mcp-client-card"
							role="tab"
							aria-selected="false"
							data-client="<?php echo esc_attr( $elphmcp_client['id'] ); ?>"
						>
							<?php if ( ! empty( $elphmcp_client['image'] ) ) : ?>
								<img
									class="elementor-mcp-client-card-logo"
									src="<?php echo esc_url( ELPHMCP_URL . 'assets/img/' . $elphmcp_client['image'] ); ?>"
									alt=""
									aria-hidden="true"
								/>
							<?php else : ?>
								<span class="dashicons dashicons-<?php echo esc_attr( $elphmcp_client['icon'] ); ?>" aria-hidden="true"></span>
							<?php endif; ?>
							<span class="elementor-mcp-client-card-label"><?php echo esc_html( $elphmcp_client['label'] ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>

				<h3 id="elementor-mcp-connect-heading" style="display: none;">
					<?php esc_html_e( 'Step 3: Connect', 'elphmcp' ); ?> <span id="elementor-mcp-connect-client-name"></span>
				</h3>

				<?php // JS renders the selected client's option blocks here. ?>
				<div id="elementor-mcp-client-options"></div>

				<?php // Hidden form used to POST the .mcpb download (Claude Desktop). ?>
				<form
					id="elementor-mcp-mcpb-form"
					method="post"
					action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
					style="display: none;"
				>
					<input type="hidden" name="action" value="elphmcp_download_mcpb" />
					<input type="hidden" name="_elphmcp_nonce" value="<?php echo esc_attr( wp_create_nonce( ELPHMCP_Admin::NONCE_DOWNLOAD_MCPB ) ); ?>" />
					<input type="hidden" name="user_id" id="elementor-mcp-mcpb-user-id" value="" />
					<input type="hidden" name="app_password" id="elementor-mcp-mcpb-app-password" value="" />
				</form>
			</div>
		</div>

	</div><?php // /#elphmcp-conn-main ?>

	<?php // ===== Sub-tab: Cloud ===== ?>
	<?php if ( class_exists( 'ELPHMCP_Cloud_Module' ) && ELPHMCP_Cloud_Module::is_enabled() ) : ?>
	<div class="elementor-mcp-tabpanel" id="elphmcp-conn-cloud" role="tabpanel" data-tab="conn-cloud">
		<?php // ===== ELPHMCP Cloud connect/disconnect ===== ?>
		<?php if ( class_exists( 'ELPHMCP_Cloud_Module' ) && ELPHMCP_Cloud_Module::is_enabled() ) :
			$elphmcp_cloud_status = ELPHMCP_Cloud::status(); ?>
			<div class="elementor-mcp-section">
				<h2><?php esc_html_e( 'ELPHMCP Cloud', 'elphmcp' ); ?></h2>
				<div class="elphmcp-conn-cards">
					<div class="elphmcp-conn-card">
						<h2 class="elphmcp-conn-card-title"><?php esc_html_e( 'Cloud account', 'elphmcp' ); ?></h2>
						<?php if ( $elphmcp_cloud_status['connected'] ) : ?>
							<p class="elementor-mcp-activate-note">
								<?php esc_html_e( 'This site is connected to your ELPHMCP Cloud account.', 'elphmcp' ); ?>
								<?php if ( ! $elphmcp_cloud_status['healthy'] ) : ?>
									<strong><?php esc_html_e( 'Reconnect needed.', 'elphmcp' ); ?></strong>
								<?php endif; ?>
							</p>
							<p>
								<a href="<?php echo esc_url( ELPHMCP_Cloud_Connect::disconnect_url() ); ?>" class="button"><?php esc_html_e( 'Disconnect', 'elphmcp' ); ?></a>
								<?php if ( ! $elphmcp_cloud_status['healthy'] ) : ?>
									<a href="<?php echo esc_url( ELPHMCP_Cloud_Connect::connect_url() ); ?>" class="button button-primary"><?php esc_html_e( 'Reconnect', 'elphmcp' ); ?></a>
								<?php endif; ?>
							</p>
						<?php else : ?>
							<p class="elementor-mcp-activate-note"><?php esc_html_e( 'Connect this site to your ELPHMCP Cloud account to back up and sync your work.', 'elphmcp' ); ?></p>
							<p><a href="<?php echo esc_url( ELPHMCP_Cloud_Connect::connect_url() ); ?>" class="button button-primary"><?php esc_html_e( 'Connect to ELPHMCP Cloud', 'elphmcp' ); ?></a></p>
						<?php endif; ?>
					</div>

					<?php // ===== Settings sync (paid Cloud feature) ===== ?>
					<?php if ( $elphmcp_cloud_status['connected'] ) : ?>
						<?php
						$elphmcp_sync_entitled = class_exists( 'ELPHMCP_Settings_Sync' ) && ELPHMCP_Settings_Sync::entitled();
						$elphmcp_synced        = isset( $_GET['synced'] ) ? sanitize_key( wp_unslash( $_GET['synced'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						?>
						<div class="elphmcp-conn-card">
							<h2 class="elphmcp-conn-card-title"><?php esc_html_e( 'Settings sync', 'elphmcp' ); ?></h2>
							<?php if ( 'push' === $elphmcp_synced ) : ?>
								<div class="notice notice-success inline"><p><?php esc_html_e( 'Settings pushed to the cloud.', 'elphmcp' ); ?></p></div>
							<?php elseif ( 'pull' === $elphmcp_synced ) : ?>
								<div class="notice notice-success inline"><p><?php esc_html_e( 'Settings pulled from the cloud and applied.', 'elphmcp' ); ?></p></div>
							<?php elseif ( 'err' === $elphmcp_synced ) : ?>
								<div class="notice notice-error inline"><p><?php esc_html_e( 'Settings sync failed. Make sure your Cloud plan includes settings sync.', 'elphmcp' ); ?></p></div>
							<?php endif; ?>

							<?php if ( $elphmcp_sync_entitled ) : ?>
								<p class="elementor-mcp-activate-note"><?php esc_html_e( 'Copy your ELPHMCP settings between connected sites: tool toggles, active modules, compact-tool mode, and behavior preferences. Secrets, API keys, and this site\'s connection are never synced.', 'elphmcp' ); ?></p>
								<p>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
										<input type="hidden" name="action" value="elphmcp_settings_push" />
										<?php wp_nonce_field( 'elphmcp_settings_sync' ); ?>
										<button type="submit" class="button button-primary"><?php esc_html_e( 'Push settings to cloud', 'elphmcp' ); ?></button>
									</form>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline" onsubmit="return confirm('<?php echo esc_js( __( 'Pull settings from the cloud and overwrite this site\'s ELPHMCP settings?', 'elphmcp' ) ); ?>');">
										<input type="hidden" name="action" value="elphmcp_settings_pull" />
										<?php wp_nonce_field( 'elphmcp_settings_sync' ); ?>
										<button type="submit" class="button"><?php esc_html_e( 'Pull settings from cloud', 'elphmcp' ); ?></button>
									</form>
								</p>
							<?php else : ?>
								<p class="elementor-mcp-activate-note"><?php esc_html_e( 'Sync your ELPHMCP settings across all your sites. This is a paid ELPHMCP Cloud feature.', 'elphmcp' ); ?></p>
								<p><a href="<?php echo esc_url( trailingslashit( ELPHMCP_Cloud::base_url() ) . 'account/billing' ); ?>" class="button" target="_blank" rel="noopener"><?php esc_html_e( 'Upgrade your Cloud plan', 'elphmcp' ); ?></a></p>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
	</div><?php // /#elphmcp-conn-cloud ?>
	<?php endif; ?>

	<?php // ===== Sub-tab: 3rd Party Services ===== ?>
	<div class="elementor-mcp-tabpanel" id="elphmcp-conn-services" role="tabpanel" data-tab="conn-services">
		<div class="elementor-mcp-section">
			<h2><?php esc_html_e( '3rd Party Services', 'elphmcp' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Connect external services ELPHMCP tools can use. Stock-image providers power the search-images / add-stock-image tools, add at least one free key; the tools use the first connected provider unless a specific one is requested.', 'elphmcp' ); ?></p>

			<form method="post" action="options.php" id="elphmcp-conn-services-form" class="elphmcp-services-form">
				<?php settings_fields( ELPHMCP_Admin::SETTINGS_GROUP_SERVICES ); ?>

				<div class="elphmcp-services-grid">
					<?php
					$elphmcp_stock_providers = array(
						array( 'label' => 'Unsplash', 'option' => ELPHMCP_Unsplash_Client::OPTION, 'const' => 'ELPHMCP_UNSPLASH_ACCESS_KEY', 'url' => 'https://unsplash.com/developers' ),
						array( 'label' => 'Pexels', 'option' => ELPHMCP_Pexels_Client::OPTION, 'const' => 'ELPHMCP_PEXELS_API_KEY', 'url' => 'https://www.pexels.com/api/' ),
						array( 'label' => 'Pixabay', 'option' => ELPHMCP_Pixabay_Client::OPTION, 'const' => 'ELPHMCP_PIXABAY_API_KEY', 'url' => 'https://pixabay.com/api/docs/' ),
					);
					foreach ( $elphmcp_stock_providers as $elphmcp_sp ) :
						$elphmcp_sp_const = defined( $elphmcp_sp['const'] );
						// A key is on file when the option is non-empty and not
						// constant-overridden. The value itself is NEVER rendered.
						$elphmcp_sp_saved = ! $elphmcp_sp_const && '' !== (string) get_option( $elphmcp_sp['option'], '' );
						if ( $elphmcp_sp_const ) {
							/* translators: %s: PHP constant name. */
							$elphmcp_sp_placeholder = sprintf( __( 'Set via the %s constant', 'elphmcp' ), $elphmcp_sp['const'] );
						} elseif ( $elphmcp_sp_saved ) {
							$elphmcp_sp_placeholder = __( '•••••••••••••• saved, leave blank to keep', 'elphmcp' );
						} else {
							$elphmcp_sp_placeholder = __( 'Paste your API key', 'elphmcp' );
						}
						?>
						<div class="elphmcp-service-field">
							<div class="elphmcp-service-field-head">
								<label for="elphmcp-<?php echo esc_attr( $elphmcp_sp['option'] ); ?>">
									<?php
									/* translators: %s: provider name (Unsplash / Pexels / Pixabay). */
									echo esc_html( sprintf( __( '%s API key', 'elphmcp' ), $elphmcp_sp['label'] ) );
									?>
									<?php if ( $elphmcp_sp_saved ) : ?>
										<span class="elphmcp-service-badge"><?php esc_html_e( 'saved', 'elphmcp' ); ?></span>
									<?php endif; ?>
								</label>
								<a href="<?php echo esc_url( $elphmcp_sp['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get a free key', 'elphmcp' ); ?> &rarr;</a>
							</div>
							<input
								type="password"
								id="elphmcp-<?php echo esc_attr( $elphmcp_sp['option'] ); ?>"
								name="<?php echo esc_attr( $elphmcp_sp['option'] ); ?>"
								value=""
								placeholder="<?php echo esc_attr( $elphmcp_sp_placeholder ); ?>"
								autocomplete="off"
								autocapitalize="off"
								spellcheck="false"
								<?php disabled( $elphmcp_sp_const ); ?>
							/>
							<?php if ( $elphmcp_sp_saved ) : ?>
								<label class="elphmcp-service-clear">
									<input type="checkbox" name="<?php echo esc_attr( $elphmcp_sp['option'] . '__clear' ); ?>" value="1" />
									<?php esc_html_e( 'Remove saved key', 'elphmcp' ); ?>
								</label>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>

				<?php $elphmcp_wpcli_const = defined( 'ELPHMCP_WPCLI_COMMAND' ); ?>
				<div class="elphmcp-service-field" style="margin-top:22px;padding-top:20px;border-top:1px solid var(--mcp-line,#e5e7eb);">
					<div class="elphmcp-service-field-head">
						<label for="elphmcp-wpcli-command">
							<?php esc_html_e( 'WP-CLI base command', 'elphmcp' ); ?>
							<?php if ( $elphmcp_wpcli_const ) : ?><span class="elphmcp-service-badge"><?php esc_html_e( 'constant', 'elphmcp' ); ?></span><?php endif; ?>
						</label>
					</div>
					<input
						type="text"
						id="elphmcp-wpcli-command"
						name="elphmcp_wpcli_command"
						value="<?php echo esc_attr( $elphmcp_wpcli_const ? '' : (string) get_option( 'elphmcp_wpcli_command', '' ) ); ?>"
						placeholder="<?php echo esc_attr( $elphmcp_wpcli_const ? sprintf( __( 'Set via the %s constant', 'elphmcp' ), 'ELPHMCP_WPCLI_COMMAND' ) : 'wp, or   php /path/to/wp-cli.phar' ); ?>"
						autocomplete="off" spellcheck="false"
						<?php disabled( $elphmcp_wpcli_const ); ?>
					/>
					<p class="description"><?php esc_html_e( 'The wp launcher used by the WP-CLI tools over HTTP and for background jobs (e.g. "wp", or "php /path/to/wp-cli.phar"). Leave blank if you connect only over the WP-CLI stdio transport, commands then run in-process, no binary needed.', 'elphmcp' ); ?></p>
				</div>
			</form>
		</div>
	</div><?php // /#elphmcp-conn-services ?>

</div>
