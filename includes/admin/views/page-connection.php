<?php
/**
 * Connection info tab view for the MCP Tools for Elementor admin settings page.
 *
 * Organised into two sub-tabs: "Connections" (server gate + strict schemas +
 * status + client wizard) and "3rd Party Services" (stock-image provider keys).
 *
 * @package Aria
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var Aria_Admin $this */
$aria_endpoint      = rest_url( 'mcp/aria-server' );
$aria_enabled_count = $this->get_enabled_tool_count();
$aria_total_count   = $this->get_total_tool_count();
$aria_has_adapter   = class_exists( '\WP\MCP\Core\McpAdapter' );

// Adapter provenance: bundled with Aria, an external plugin, or unavailable.
$aria_adapter_source = class_exists( 'Aria_Adapter_Bootstrap' )
	? Aria_Adapter_Bootstrap::source()
	: ( $aria_has_adapter ? 'external' : 'none' );
$aria_adapter_label = 'bundled' === $aria_adapter_source
	? __( 'Active (bundled)', 'aria' )
	: ( 'external' === $aria_adapter_source ? __( 'Active (plugin)', 'aria' ) : __( 'Not Active', 'aria' ) );

// Abilities API is core in WordPress 6.9+/7.0.
$aria_has_abilities = function_exists( 'wp_register_ability' );

// The "Activate Abilities API for Aria" gate (on by default).
$aria_server_enabled = class_exists( 'Aria_Plugin' )
	? Aria_Plugin::is_server_enabled()
	: ( '1' === (string) get_option( 'aria_server_enabled', '1' ) );
?>

<div class="elementor-mcp-connection">

	<div class="aria-conn-subhead">
		<div class="elementor-mcp-subtabs elementor-mcp-subtabs--flush" data-subtab-key="connection" role="tablist" aria-label="<?php esc_attr_e( 'Connection sections', 'aria' ); ?>">
			<button type="button" class="elementor-mcp-subtab is-active" role="tab" data-tab="conn-main" aria-selected="true" aria-controls="aria-conn-main">
				<span class="elementor-mcp-subtab-label"><?php esc_html_e( 'MCP', 'aria' ); ?></span>
			</button>
			<?php if ( class_exists( 'Aria_Cloud_Module' ) && Aria_Cloud_Module::is_enabled() ) : ?>
			<button type="button" class="elementor-mcp-subtab" role="tab" data-tab="conn-cloud" aria-selected="false" aria-controls="aria-conn-cloud">
				<span class="elementor-mcp-subtab-label"><?php esc_html_e( 'Cloud', 'aria' ); ?></span>
			</button>
			<?php endif; ?>
			<button type="button" class="elementor-mcp-subtab" role="tab" data-tab="conn-services" aria-selected="false" aria-controls="aria-conn-services">
				<span class="elementor-mcp-subtab-label"><?php esc_html_e( '3rd Party Services', 'aria' ); ?></span>
			</button>
		</div>
		<div class="aria-subtab-actions">
			<button type="submit" form="aria-conn-form" class="button button-primary aria-subtab-save" data-save-for="conn-main"><?php esc_html_e( 'Save Settings', 'aria' ); ?></button>
			<button type="submit" form="aria-conn-services-form" class="button button-primary aria-subtab-save" data-save-for="conn-services" hidden><?php esc_html_e( 'Save Settings', 'aria' ); ?></button>
		</div>
	</div>

	<?php // ===== Sub-tab: Connections ===== ?>
	<div class="elementor-mcp-tabpanel is-active" id="aria-conn-main" role="tabpanel" data-tab="conn-main">

		<!-- Server Status -->
		<div class="elementor-mcp-section">
			<h2><?php esc_html_e( 'Server Status', 'aria' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Current status of your MCP server and connected components.', 'aria' ); ?></p>

			<div class="elementor-mcp-status-grid">
				<div class="elementor-mcp-status-card">
					<span class="elementor-mcp-status-card-icon elementor-mcp-status-card-icon--ok">
						<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/></svg>
					</span>
					<span class="elementor-mcp-status-card-info">
						<span class="elementor-mcp-status-card-label"><?php esc_html_e( 'MCP Tools for Elementor', 'aria' ); ?></span>
						<span class="elementor-mcp-status-card-value"><?php esc_html_e( 'Active', 'aria' ); ?></span>
					</span>
				</div>

				<div class="elementor-mcp-status-card">
					<span class="elementor-mcp-status-card-icon <?php echo esc_attr( $aria_has_adapter ? 'elementor-mcp-status-card-icon--ok' : 'elementor-mcp-status-card-icon--warn' ); ?>">
						<?php if ( $aria_has_adapter ) : ?>
							<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/></svg>
						<?php else : ?>
							<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"/></svg>
						<?php endif; ?>
					</span>
					<span class="elementor-mcp-status-card-info">
						<span class="elementor-mcp-status-card-label"><?php esc_html_e( 'MCP Adapter', 'aria' ); ?></span>
						<span class="elementor-mcp-status-card-value"><?php echo esc_html( $aria_adapter_label ); ?></span>
					</span>
				</div>

				<div class="elementor-mcp-status-card">
					<span class="elementor-mcp-status-card-icon <?php echo esc_attr( $aria_server_enabled ? 'elementor-mcp-status-card-icon--ok' : 'elementor-mcp-status-card-icon--warn' ); ?>">
						<?php if ( $aria_server_enabled ) : ?>
							<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/></svg>
						<?php else : ?>
							<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"/></svg>
						<?php endif; ?>
					</span>
					<span class="elementor-mcp-status-card-info">
						<span class="elementor-mcp-status-card-label"><?php esc_html_e( 'MCP Server', 'aria' ); ?></span>
						<span class="elementor-mcp-status-card-value"><?php echo esc_html( $aria_server_enabled ? __( 'Enabled', 'aria' ) : __( 'Disabled', 'aria' ) ); ?></span>
					</span>
				</div>

				<div class="elementor-mcp-status-card">
					<span class="elementor-mcp-status-card-icon elementor-mcp-status-card-icon--ok">
						<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M5 3a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2H5zM5 11a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2v-2a2 2 0 00-2-2H5zM11 5a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V5zM11 13a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
					</span>
					<span class="elementor-mcp-status-card-info">
						<span class="elementor-mcp-status-card-label"><?php esc_html_e( 'Tools Enabled', 'aria' ); ?></span>
						<span class="elementor-mcp-status-card-value">
							<?php
							printf(
								/* translators: %1$d: enabled count, %2$d: total count */
								esc_html__( '%1$d / %2$d', 'aria' ),
								(int) $aria_enabled_count,
								(int) $aria_total_count
							);
							?>
						</span>
					</span>
				</div>
			</div>

			<div class="elementor-mcp-endpoint">
				<code><?php echo esc_html( $aria_endpoint ); ?></code>
				<button type="button" class="button elementor-mcp-copy-btn" data-target="elementor-mcp-endpoint-copy"><?php esc_html_e( 'Copy', 'aria' ); ?></button>
				<textarea id="elementor-mcp-endpoint-copy" class="elementor-mcp-copy-source"><?php echo esc_html( $aria_endpoint ); ?></textarea>
			</div>
		</div>

		<form method="post" action="options.php" id="aria-conn-form" class="elementor-mcp-activate-form">
			<?php settings_fields( Aria_Admin::SETTINGS_GROUP_SERVER ); ?>

			<div class="aria-conn-cards">

				<?php // Card A: server gate. ?>
				<div class="aria-conn-card">
					<h2 class="aria-conn-card-title"><?php esc_html_e( 'Activate Abilities API for Aria', 'aria' ); ?></h2>

					<label class="aria-switch aria-conn-toggle">
						<input
							type="checkbox"
							name="<?php echo esc_attr( Aria_Plugin::OPTION_SERVER_ENABLED ); ?>"
							value="1"
							<?php checked( $aria_server_enabled ); ?>
						/>
						<span class="elementor-mcp-toggle" aria-hidden="true"><span class="elementor-mcp-toggle-track"></span></span>
						<span class="aria-switch-label"><?php esc_html_e( 'Expose Aria tools to AI agents on this site', 'aria' ); ?></span>
					</label>

					<p class="elementor-mcp-activate-note elementor-mcp-activate-note--security">
						<strong><?php esc_html_e( 'Security note:', 'aria' ); ?></strong>
						<?php esc_html_e( 'When enabled, connected AI agents can create, edit, and delete Elementor pages and content on this site through the MCP server. Use a capable AI model and set your client to ask for confirmation before every action, read what the agent is about to do before approving.', 'aria' ); ?>
					</p>
					<p class="elementor-mcp-activate-note">
						<?php
						if ( $aria_has_abilities ) {
							printf(
								/* translators: %s: how the MCP Adapter is provided. */
								esc_html__( 'WordPress Abilities API: core (no separate plugin needed). MCP Adapter: %s.', 'aria' ),
								'bundled' === $aria_adapter_source
									? esc_html__( 'bundled with Aria', 'aria' )
									: ( 'external' === $aria_adapter_source ? esc_html__( 'provided by an active MCP Adapter plugin', 'aria' ) : esc_html__( 'unavailable', 'aria' ) )
							);
						} else {
							esc_html_e( 'WordPress Abilities API is unavailable, WordPress 6.9 or newer is required.', 'aria' );
						}
						?>
					</p>
				</div>

				<?php // Card B: strict schemas. ?>
				<div class="aria-conn-card">
					<h2 class="aria-conn-card-title"><?php esc_html_e( 'OpenAI-strict tool schemas', 'aria' ); ?></h2>

					<label class="aria-switch aria-conn-toggle">
						<input
							type="checkbox"
							name="aria_strict_schemas"
							value="1"
							<?php checked( '1' === (string) get_option( 'aria_strict_schemas', '0' ) ); ?>
						/>
						<span class="elementor-mcp-toggle" aria-hidden="true"><span class="elementor-mcp-toggle-track"></span></span>
						<span class="aria-switch-label"><?php esc_html_e( 'Enable strict function-calling schemas', 'aria' ); ?></span>
					</label>

					<p class="elementor-mcp-activate-note">
						<?php esc_html_e( 'Enable only for OpenAI-compatible strict function-calling clients (e.g. CrewAI) that reject the default tool schemas. It lists every property as required (optional ones become nullable) and sets additionalProperties:false. Leave this OFF for Claude, Gemini, and Antigravity, they work with the default schemas, and strict mode can break Gemini/Antigravity.', 'aria' ); ?>
					</p>
					<p class="elementor-mcp-activate-note">
						<?php
						printf(
							/* translators: %s: link to the Tools tab. */
							esc_html__( 'Looking for Compact tool mode? It now lives on the %s tab, next to the per-tool toggles it works with.', 'aria' ),
							'<a href="' . esc_url( admin_url( 'admin.php?page=aria-tools' ) ) . '">' . esc_html__( 'Tools', 'aria' ) . '</a>'
						);
						?>
					</p>
				</div>

				<?php // Card C: OAuth sign-in. ?>
				<?php $aria_oauth_available = class_exists( 'Aria_OAuth_Server' ) && Aria_OAuth_Server::is_available(); ?>
				<div class="aria-conn-card">
					<h2 class="aria-conn-card-title"><?php esc_html_e( 'OAuth sign-in for AI clients', 'aria' ); ?></h2>

					<label class="aria-switch aria-conn-toggle">
						<input
							type="checkbox"
							name="<?php echo esc_attr( Aria_OAuth_Server::OPTION_ENABLED ); ?>"
							value="1"
							<?php checked( class_exists( 'Aria_OAuth_Server' ) && Aria_OAuth_Server::option_enabled() ); ?>
							<?php disabled( ! $aria_oauth_available ); ?>
						/>
						<span class="elementor-mcp-toggle" aria-hidden="true"><span class="elementor-mcp-toggle-track"></span></span>
						<span class="aria-switch-label"><?php esc_html_e( 'Let clients connect by signing in (OAuth), no password to copy', 'aria' ); ?></span>
					</label>

					<?php if ( ! $aria_oauth_available ) : ?>
						<p class="elementor-mcp-activate-note elementor-mcp-activate-note--security">
							<?php esc_html_e( 'OAuth requires HTTPS. This site is not served over HTTPS, so OAuth sign-in is unavailable, use an Application Password below.', 'aria' ); ?>
						</p>
					<?php endif; ?>
					<p class="elementor-mcp-activate-note">
						<?php esc_html_e( 'Claude and other MCP clients connect through a standard authorization flow: they open a page where you approve access from your WordPress login. Administrators only; Application Passwords keep working alongside it.', 'aria' ); ?>
					</p>
				</div>

			</div>
		</form>

		<?php // ===== Choose authentication method ===== ?>
		<?php $aria_oauth_ok = class_exists( 'Aria_OAuth_Server' ) && Aria_OAuth_Server::is_enabled(); ?>
		<div class="elementor-mcp-section">
			<h2><?php esc_html_e( 'Choose your authentication method', 'aria' ); ?></h2>

			<div class="aria-auth-methods" role="radiogroup" aria-label="<?php esc_attr_e( 'Authentication method', 'aria' ); ?>">
				<label class="aria-auth-card<?php echo $aria_oauth_ok ? '' : ' is-disabled'; ?>">
					<input type="radio" name="aria_auth_method" value="oauth" <?php checked( $aria_oauth_ok ); disabled( ! $aria_oauth_ok ); ?> />
					<span class="aria-auth-card__title">
						<?php esc_html_e( 'OAuth', 'aria' ); ?>
						<?php if ( $aria_oauth_ok ) : ?><span class="aria-auth-badge"><?php esc_html_e( 'Recommended for your setup', 'aria' ); ?></span><?php endif; ?>
					</span>
					<span class="aria-auth-card__desc"><?php esc_html_e( 'Sign in through the browser, no password to copy.', 'aria' ); ?></span>
					<?php if ( ! $aria_oauth_ok ) : ?>
						<span class="aria-auth-card__note"><?php esc_html_e( 'Unavailable: OAuth needs HTTPS and the OAuth toggle enabled above. Use an Application Password.', 'aria' ); ?></span>
					<?php endif; ?>
				</label>

				<label class="aria-auth-card">
					<input type="radio" name="aria_auth_method" value="app-password" <?php checked( ! $aria_oauth_ok ); ?> />
					<span class="aria-auth-card__title"><?php esc_html_e( 'Application password', 'aria' ); ?></span>
					<span class="aria-auth-card__desc"><?php esc_html_e( 'Generate a password and paste it into the client config.', 'aria' ); ?></span>
				</label>
			</div>

			<?php if ( $aria_oauth_ok ) : ?>
				<p style="margin:14px 0 0;"><a href="#aria-conn-manage-apps" class="aria-manage-apps-link"><?php esc_html_e( 'Manage connected apps', 'aria' ); ?></a></p>
			<?php endif; ?>
		</div>

		<?php // ===== Connected apps (authorized OAuth clients) ===== ?>
		<?php
		$aria_oauth_clients = ( $aria_oauth_ok && class_exists( 'Aria_OAuth_Store' ) ) ? Aria_OAuth_Store::list_authorized_clients() : array();
		if ( ! empty( $aria_oauth_clients ) ) :
			?>
			<div class="elementor-mcp-section" id="aria-conn-manage-apps" data-authfor="oauth">
				<h2><?php esc_html_e( 'Connected apps', 'aria' ); ?></h2>
				<table class="widefat striped" style="max-width:760px;">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Client', 'aria' ); ?></th>
							<th><?php esc_html_e( 'Connected as', 'aria' ); ?></th>
							<th><?php esc_html_e( 'Active tokens', 'aria' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
					<?php
					foreach ( $aria_oauth_clients as $aria_oc ) :
						$aria_oc_user = get_userdata( $aria_oc['user_id'] );
						$aria_revoke  = wp_nonce_url(
							admin_url( 'admin-post.php?action=' . Aria_Admin::ACTION_REVOKE_OAUTH . '&client=' . rawurlencode( $aria_oc['client_id'] ) ),
							Aria_Admin::ACTION_REVOKE_OAUTH . '_' . $aria_oc['client_id']
						);
						?>
						<tr>
							<td><?php echo esc_html( $aria_oc['client_name'] ); ?></td>
							<td><?php echo esc_html( $aria_oc_user ? $aria_oc_user->user_login : '#' . (int) $aria_oc['user_id'] ); ?></td>
							<td><?php echo (int) $aria_oc['active_tokens']; ?></td>
							<td><a href="<?php echo esc_url( $aria_revoke ); ?>" class="button button-small"><?php esc_html_e( 'Revoke', 'aria' ); ?></a></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>

		<!-- Connect AI Client -->
		<div class="elementor-mcp-section">
			<h2><?php esc_html_e( 'Connect Your AI Client', 'aria' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Pick your client below for tailored setup steps. Your choice of authentication method above changes what you paste.', 'aria' ); ?>
			</p>

			<div data-authfor="app-password">
			<h3><?php esc_html_e( 'Step 1: Generate Your Credentials', 'aria' ); ?></h3>
			<p class="description">
				<?php esc_html_e( 'Pick an administrator and click Generate, a new Application Password is created automatically and every client config below is filled in. No need to visit your profile.', 'aria' ); ?>
			</p>

			<?php
			$aria_current_user = wp_get_current_user();
			$aria_admins       = get_users(
				array(
					'role'    => 'administrator',
					'orderby' => 'display_name',
					'order'   => 'ASC',
				)
			);
			// Only offer users the current user is allowed to manage.
			$aria_admins = array_values(
				array_filter(
					$aria_admins,
					static function ( $aria_u ) {
						return current_user_can( 'edit_user', $aria_u->ID );
					}
				)
			);
			// Sort the current user to the top, then alphabetically.
			usort(
				$aria_admins,
				static function ( $a, $b ) use ( $aria_current_user ) {
					if ( (int) $a->ID === (int) $aria_current_user->ID ) {
						return -1;
					}
					if ( (int) $b->ID === (int) $aria_current_user->ID ) {
						return 1;
					}
					return strcasecmp( (string) $a->display_name, (string) $b->display_name );
				}
			);
			?>

			<div class="elementor-mcp-cred-form">
				<div class="elementor-mcp-cred-field">
					<label for="elementor-mcp-b64-username"><?php esc_html_e( 'Administrator account', 'aria' ); ?></label>
					<select id="elementor-mcp-b64-username">
						<?php foreach ( $aria_admins as $aria_u ) : ?>
							<option
								value="<?php echo esc_attr( (string) $aria_u->ID ); ?>"
								data-login="<?php echo esc_attr( $aria_u->user_login ); ?>"
								<?php selected( (int) $aria_u->ID, (int) $aria_current_user->ID ); ?>
							>
								<?php
								echo esc_html(
									(int) $aria_u->ID === (int) $aria_current_user->ID
										/* translators: %s: username */
										? sprintf( __( '%s (you)', 'aria' ), $aria_u->user_login )
										: $aria_u->user_login
								);
								?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<button type="button" class="button button-primary elementor-mcp-generate-btn" id="elementor-mcp-generate-b64"><?php esc_html_e( 'Generate Password &amp; Configs', 'aria' ); ?></button>

				<p id="elementor-mcp-cred-status" class="description" style="display: none;"></p>

				<div id="elementor-mcp-generated-pw-row" style="display: none;">
					<div class="elementor-mcp-cred-field">
						<label for="elementor-mcp-generated-pw-copy"><?php esc_html_e( 'New Application Password (save it, shown only once)', 'aria' ); ?></label>
						<div class="elementor-mcp-auth-result">
							<code id="elementor-mcp-generated-pw"></code>
							<button type="button" class="button elementor-mcp-copy-btn" data-target="elementor-mcp-generated-pw-copy"><?php esc_html_e( 'Copy', 'aria' ); ?></button>
							<textarea id="elementor-mcp-generated-pw-copy" class="elementor-mcp-copy-source"></textarea>
						</div>
						<p class="description">
							<?php
							printf(
								/* translators: %s: link to profile */
								esc_html__( 'Manage or revoke application passwords under %s.', 'aria' ),
								'<a href="' . esc_url( admin_url( 'profile.php#application-passwords-section' ) ) . '">' . esc_html__( 'Users > Profile', 'aria' ) . '</a>'
							);
							?>
						</p>
					</div>
				</div>

				<details class="elementor-mcp-cred-advanced">
					<summary><?php esc_html_e( 'Use an existing Application Password instead', 'aria' ); ?></summary>
					<div class="elementor-mcp-cred-field" style="margin-top: 8px;">
						<label for="elementor-mcp-b64-app-password"><?php esc_html_e( 'Application Password', 'aria' ); ?></label>
						<input type="text" id="elementor-mcp-b64-app-password" placeholder="xxxx xxxx xxxx xxxx xxxx xxxx" autocomplete="off" />
						<p class="description"><?php esc_html_e( 'If filled in, this is used as-is and no new password is created.', 'aria' ); ?></p>
					</div>
				</details>

				<div id="elementor-mcp-b64-result-row" style="display: none;">
					<div class="elementor-mcp-cred-field">
						<label for="elementor-mcp-b64-result-copy"><?php esc_html_e( 'Authorization header (for direct HTTP clients)', 'aria' ); ?></label>
						<div class="elementor-mcp-auth-result">
							<code id="elementor-mcp-b64-result"></code>
							<button type="button" class="button elementor-mcp-copy-btn" data-target="elementor-mcp-b64-result-copy"><?php esc_html_e( 'Copy', 'aria' ); ?></button>
							<textarea id="elementor-mcp-b64-result-copy" class="elementor-mcp-copy-source"></textarea>
						</div>
					</div>
				</div>

				<div id="elementor-mcp-authtest-row" style="display: none;">
					<button type="button" class="button" id="elementor-mcp-authtest-btn"><?php esc_html_e( 'Test authentication', 'aria' ); ?></button>
					<p id="elementor-mcp-authtest-status" class="description" style="display: none;"></p>

					<div id="elementor-mcp-authtest-fix" class="elementor-mcp-authtest-fix" style="display: none;">
						<p><strong><?php esc_html_e( 'Got 401 Unauthorized? Your server is most likely stripping the Authorization header.', 'aria' ); ?></strong></p>
						<p class="description"><?php esc_html_e( 'Common on Apache, Plesk, LiteSpeed and some Azure/IIS stacks: the Authorization header never reaches PHP, so WordPress never sees the Application Password and every MCP "initialize" fails with Unauthorized. Pass the header through to PHP, then re-test:', 'aria' ); ?></p>

						<p class="description" style="margin-bottom: 4px;"><strong><?php esc_html_e( 'Apache / Plesk / LiteSpeed', 'aria' ); ?></strong>: <?php esc_html_e( 'add to .htaccess, above the # BEGIN WordPress block:', 'aria' ); ?></p>
						<pre class="elementor-mcp-authtest-snippet">&lt;IfModule mod_rewrite.c&gt;
RewriteEngine On
RewriteCond %{HTTP:Authorization} ^(.*)
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
&lt;/IfModule&gt;
SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1</pre>

						<p class="description" style="margin-bottom: 4px;"><strong><?php esc_html_e( 'Nginx', 'aria' ); ?></strong>: <?php esc_html_e( 'add inside the PHP location block, then reload nginx:', 'aria' ); ?></p>
						<pre class="elementor-mcp-authtest-snippet">fastcgi_param HTTP_AUTHORIZATION $http_authorization;</pre>

						<p class="description">
							<?php
							printf(
								/* translators: %s: command-line example */
								esc_html__( 'You can also confirm from a terminal: %s, a 200 response means auth works; 401 means the header is being stripped.', 'aria' ),
								'<code>curl -u "USER:APP PASSWORD" ' . esc_html( esc_url_raw( rest_url( 'wp/v2/users/me' ) ) ) . '</code>'
							);
							?>
						</p>
					</div>
				</div>
			</div>
			</div><?php // /[data-authfor="app-password"] (Step 1 generate) ?>

			<div id="elementor-mcp-client-picker">
				<h3><?php esc_html_e( 'Connect Your AI Client', 'aria' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Pick the app you will connect from, the setup steps below are tailored to it.', 'aria' ); ?></p>

				<div class="elementor-mcp-client-grid" role="tablist" aria-label="<?php esc_attr_e( 'AI client', 'aria' ); ?>">
					<?php foreach ( Aria_Admin::connection_clients() as $aria_client ) : ?>
						<button
							type="button"
							class="elementor-mcp-client-card"
							role="tab"
							aria-selected="false"
							data-client="<?php echo esc_attr( $aria_client['id'] ); ?>"
						>
							<?php if ( ! empty( $aria_client['image'] ) ) : ?>
								<img
									class="elementor-mcp-client-card-logo"
									src="<?php echo esc_url( ARIA_URL . 'assets/img/' . $aria_client['image'] ); ?>"
									alt=""
									aria-hidden="true"
								/>
							<?php else : ?>
								<span class="dashicons dashicons-<?php echo esc_attr( $aria_client['icon'] ); ?>" aria-hidden="true"></span>
							<?php endif; ?>
							<span class="elementor-mcp-client-card-label"><?php echo esc_html( $aria_client['label'] ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>

				<h3 id="elementor-mcp-connect-heading" style="display: none;">
					<?php esc_html_e( 'Step 3: Connect', 'aria' ); ?> <span id="elementor-mcp-connect-client-name"></span>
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
					<input type="hidden" name="action" value="aria_download_mcpb" />
					<input type="hidden" name="_aria_nonce" value="<?php echo esc_attr( wp_create_nonce( Aria_Admin::NONCE_DOWNLOAD_MCPB ) ); ?>" />
					<input type="hidden" name="user_id" id="elementor-mcp-mcpb-user-id" value="" />
					<input type="hidden" name="app_password" id="elementor-mcp-mcpb-app-password" value="" />
				</form>
			</div>
		</div>

	</div><?php // /#aria-conn-main ?>

	<?php // ===== Sub-tab: Cloud ===== ?>
	<?php if ( class_exists( 'Aria_Cloud_Module' ) && Aria_Cloud_Module::is_enabled() ) : ?>
	<div class="elementor-mcp-tabpanel" id="aria-conn-cloud" role="tabpanel" data-tab="conn-cloud">
		<?php // ===== Aria Cloud connect/disconnect ===== ?>
		<?php if ( class_exists( 'Aria_Cloud_Module' ) && Aria_Cloud_Module::is_enabled() ) :
			$aria_cloud_status = Aria_Cloud::status(); ?>
			<div class="elementor-mcp-section">
				<h2><?php esc_html_e( 'Aria Cloud', 'aria' ); ?></h2>
				<div class="aria-conn-cards">
					<div class="aria-conn-card">
						<h2 class="aria-conn-card-title"><?php esc_html_e( 'Cloud account', 'aria' ); ?></h2>
						<?php if ( $aria_cloud_status['connected'] ) : ?>
							<p class="elementor-mcp-activate-note">
								<?php esc_html_e( 'This site is connected to your Aria Cloud account.', 'aria' ); ?>
								<?php if ( ! $aria_cloud_status['healthy'] ) : ?>
									<strong><?php esc_html_e( 'Reconnect needed.', 'aria' ); ?></strong>
								<?php endif; ?>
							</p>
							<p>
								<a href="<?php echo esc_url( Aria_Cloud_Connect::disconnect_url() ); ?>" class="button"><?php esc_html_e( 'Disconnect', 'aria' ); ?></a>
								<?php if ( ! $aria_cloud_status['healthy'] ) : ?>
									<a href="<?php echo esc_url( Aria_Cloud_Connect::connect_url() ); ?>" class="button button-primary"><?php esc_html_e( 'Reconnect', 'aria' ); ?></a>
								<?php endif; ?>
							</p>
						<?php else : ?>
							<p class="elementor-mcp-activate-note"><?php esc_html_e( 'Connect this site to your Aria Cloud account to back up and sync your work.', 'aria' ); ?></p>
							<p><a href="<?php echo esc_url( Aria_Cloud_Connect::connect_url() ); ?>" class="button button-primary"><?php esc_html_e( 'Connect to Aria Cloud', 'aria' ); ?></a></p>
						<?php endif; ?>
					</div>

					<?php // ===== Settings sync (paid Cloud feature) ===== ?>
					<?php if ( $aria_cloud_status['connected'] ) : ?>
						<?php
						$aria_sync_entitled = class_exists( 'Aria_Settings_Sync' ) && Aria_Settings_Sync::entitled();
						$aria_synced        = isset( $_GET['synced'] ) ? sanitize_key( wp_unslash( $_GET['synced'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						?>
						<div class="aria-conn-card">
							<h2 class="aria-conn-card-title"><?php esc_html_e( 'Settings sync', 'aria' ); ?></h2>
							<?php if ( 'push' === $aria_synced ) : ?>
								<div class="notice notice-success inline"><p><?php esc_html_e( 'Settings pushed to the cloud.', 'aria' ); ?></p></div>
							<?php elseif ( 'pull' === $aria_synced ) : ?>
								<div class="notice notice-success inline"><p><?php esc_html_e( 'Settings pulled from the cloud and applied.', 'aria' ); ?></p></div>
							<?php elseif ( 'err' === $aria_synced ) : ?>
								<div class="notice notice-error inline"><p><?php esc_html_e( 'Settings sync failed. Make sure your Cloud plan includes settings sync.', 'aria' ); ?></p></div>
							<?php endif; ?>

							<?php if ( $aria_sync_entitled ) : ?>
								<p class="elementor-mcp-activate-note"><?php esc_html_e( 'Copy your Aria settings between connected sites: tool toggles, active modules, compact-tool mode, and behavior preferences. Secrets, API keys, and this site\'s connection are never synced.', 'aria' ); ?></p>
								<p>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
										<input type="hidden" name="action" value="aria_settings_push" />
										<?php wp_nonce_field( 'aria_settings_sync' ); ?>
										<button type="submit" class="button button-primary"><?php esc_html_e( 'Push settings to cloud', 'aria' ); ?></button>
									</form>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline" onsubmit="return confirm('<?php echo esc_js( __( 'Pull settings from the cloud and overwrite this site\'s Aria settings?', 'aria' ) ); ?>');">
										<input type="hidden" name="action" value="aria_settings_pull" />
										<?php wp_nonce_field( 'aria_settings_sync' ); ?>
										<button type="submit" class="button"><?php esc_html_e( 'Pull settings from cloud', 'aria' ); ?></button>
									</form>
								</p>
							<?php else : ?>
								<p class="elementor-mcp-activate-note"><?php esc_html_e( 'Sync your Aria settings across all your sites. This is a paid Aria Cloud feature.', 'aria' ); ?></p>
								<p><a href="<?php echo esc_url( trailingslashit( Aria_Cloud::base_url() ) . 'account/billing' ); ?>" class="button" target="_blank" rel="noopener"><?php esc_html_e( 'Upgrade your Cloud plan', 'aria' ); ?></a></p>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
	</div><?php // /#aria-conn-cloud ?>
	<?php endif; ?>

	<?php // ===== Sub-tab: 3rd Party Services ===== ?>
	<div class="elementor-mcp-tabpanel" id="aria-conn-services" role="tabpanel" data-tab="conn-services">
		<div class="elementor-mcp-section">
			<h2><?php esc_html_e( '3rd Party Services', 'aria' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Connect external services Aria tools can use. Stock-image providers power the search-images / add-stock-image tools, add at least one free key; the tools use the first connected provider unless a specific one is requested.', 'aria' ); ?></p>

			<form method="post" action="options.php" id="aria-conn-services-form" class="aria-services-form">
				<?php settings_fields( Aria_Admin::SETTINGS_GROUP_SERVICES ); ?>

				<div class="aria-services-grid">
					<?php
					$aria_stock_providers = array(
						array( 'label' => 'Unsplash', 'option' => Aria_Unsplash_Client::OPTION, 'const' => 'ARIA_UNSPLASH_ACCESS_KEY', 'url' => 'https://unsplash.com/developers' ),
						array( 'label' => 'Pexels', 'option' => Aria_Pexels_Client::OPTION, 'const' => 'ARIA_PEXELS_API_KEY', 'url' => 'https://www.pexels.com/api/' ),
						array( 'label' => 'Pixabay', 'option' => Aria_Pixabay_Client::OPTION, 'const' => 'ARIA_PIXABAY_API_KEY', 'url' => 'https://pixabay.com/api/docs/' ),
					);
					foreach ( $aria_stock_providers as $aria_sp ) :
						$aria_sp_const = defined( $aria_sp['const'] );
						// A key is on file when the option is non-empty and not
						// constant-overridden. The value itself is NEVER rendered.
						$aria_sp_saved = ! $aria_sp_const && '' !== (string) get_option( $aria_sp['option'], '' );
						if ( $aria_sp_const ) {
							/* translators: %s: PHP constant name. */
							$aria_sp_placeholder = sprintf( __( 'Set via the %s constant', 'aria' ), $aria_sp['const'] );
						} elseif ( $aria_sp_saved ) {
							$aria_sp_placeholder = __( '•••••••••••••• saved, leave blank to keep', 'aria' );
						} else {
							$aria_sp_placeholder = __( 'Paste your API key', 'aria' );
						}
						?>
						<div class="aria-service-field">
							<div class="aria-service-field-head">
								<label for="aria-<?php echo esc_attr( $aria_sp['option'] ); ?>">
									<?php
									/* translators: %s: provider name (Unsplash / Pexels / Pixabay). */
									echo esc_html( sprintf( __( '%s API key', 'aria' ), $aria_sp['label'] ) );
									?>
									<?php if ( $aria_sp_saved ) : ?>
										<span class="aria-service-badge"><?php esc_html_e( 'saved', 'aria' ); ?></span>
									<?php endif; ?>
								</label>
								<a href="<?php echo esc_url( $aria_sp['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get a free key', 'aria' ); ?> &rarr;</a>
							</div>
							<input
								type="password"
								id="aria-<?php echo esc_attr( $aria_sp['option'] ); ?>"
								name="<?php echo esc_attr( $aria_sp['option'] ); ?>"
								value=""
								placeholder="<?php echo esc_attr( $aria_sp_placeholder ); ?>"
								autocomplete="off"
								autocapitalize="off"
								spellcheck="false"
								<?php disabled( $aria_sp_const ); ?>
							/>
							<?php if ( $aria_sp_saved ) : ?>
								<label class="aria-service-clear">
									<input type="checkbox" name="<?php echo esc_attr( $aria_sp['option'] . '__clear' ); ?>" value="1" />
									<?php esc_html_e( 'Remove saved key', 'aria' ); ?>
								</label>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>

				<?php $aria_wpcli_const = defined( 'ARIA_WPCLI_COMMAND' ); ?>
				<div class="aria-service-field" style="margin-top:22px;padding-top:20px;border-top:1px solid var(--mcp-line,#e5e7eb);">
					<div class="aria-service-field-head">
						<label for="aria-wpcli-command">
							<?php esc_html_e( 'WP-CLI base command', 'aria' ); ?>
							<?php if ( $aria_wpcli_const ) : ?><span class="aria-service-badge"><?php esc_html_e( 'constant', 'aria' ); ?></span><?php endif; ?>
						</label>
					</div>
					<input
						type="text"
						id="aria-wpcli-command"
						name="aria_wpcli_command"
						value="<?php echo esc_attr( $aria_wpcli_const ? '' : (string) get_option( 'aria_wpcli_command', '' ) ); ?>"
						placeholder="<?php echo esc_attr( $aria_wpcli_const ? sprintf( __( 'Set via the %s constant', 'aria' ), 'ARIA_WPCLI_COMMAND' ) : 'wp, or   php /path/to/wp-cli.phar' ); ?>"
						autocomplete="off" spellcheck="false"
						<?php disabled( $aria_wpcli_const ); ?>
					/>
					<p class="description"><?php esc_html_e( 'The wp launcher used by the WP-CLI tools over HTTP and for background jobs (e.g. "wp", or "php /path/to/wp-cli.phar"). Leave blank if you connect only over the WP-CLI stdio transport, commands then run in-process, no binary needed.', 'aria' ); ?></p>
				</div>
			</form>
		</div>
	</div><?php // /#aria-conn-services ?>

</div>
