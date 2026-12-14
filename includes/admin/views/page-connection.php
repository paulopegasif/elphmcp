<?php
/**
 * Connection info tab view for the ELPHMCP admin settings page.
 *
 * Sub-tabs: "MCP" (status, three connection steps, server settings), "Cloud"
 * (only while that module is on) and "3rd-party services" (provider keys).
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
$elphmcp_adapter_version = ( $elphmcp_has_adapter && defined( '\WP\MCP\Core\McpAdapter::VERSION' ) )
	? (string) constant( '\WP\MCP\Core\McpAdapter::VERSION' )
	: '';

// Abilities API is core in WordPress 6.9+/7.0.
$elphmcp_has_abilities = function_exists( 'wp_register_ability' );

// The "Expose tools" gate (on by default).
$elphmcp_server_enabled = class_exists( 'ELPHMCP_Plugin' )
	? ELPHMCP_Plugin::is_server_enabled()
	: ( '1' === (string) get_option( 'elphmcp_server_enabled', '1' ) );

$elphmcp_oauth_available = class_exists( 'ELPHMCP_OAuth_Server' ) && ELPHMCP_OAuth_Server::is_available();
$elphmcp_oauth_ok        = class_exists( 'ELPHMCP_OAuth_Server' ) && ELPHMCP_OAuth_Server::is_enabled();
$elphmcp_oauth_clients   = ( $elphmcp_oauth_ok && class_exists( 'ELPHMCP_OAuth_Store' ) ) ? ELPHMCP_OAuth_Store::list_authorized_clients() : array();
$elphmcp_cloud_on        = class_exists( 'ELPHMCP_Cloud_Module' ) && ELPHMCP_Cloud_Module::is_enabled();

// Status cards: pill modifier, pill text, label.
if ( ! $elphmcp_server_enabled ) {
	$elphmcp_server_state = array( 'error', __( 'Off', 'elphmcp' ) );
} elseif ( ! $elphmcp_has_adapter || ! $elphmcp_has_abilities ) {
	$elphmcp_server_state = array( 'error', __( 'Not running', 'elphmcp' ) );
} else {
	$elphmcp_server_state = array( 'ok', __( 'On', 'elphmcp' ) );
}

$elphmcp_adapter_label = trim( __( 'MCP Adapter', 'elphmcp' ) . ' ' . $elphmcp_adapter_version );
if ( 'bundled' === $elphmcp_adapter_source ) {
	$elphmcp_adapter_label .= ' · ' . __( 'bundled', 'elphmcp' );
} elseif ( 'external' === $elphmcp_adapter_source ) {
	$elphmcp_adapter_label .= ' · ' . __( 'from another plugin', 'elphmcp' );
}

$elphmcp_status_cards = array(
	array(
		$elphmcp_has_abilities ? 'ok' : 'error',
		$elphmcp_has_abilities ? __( 'Active', 'elphmcp' ) : __( 'Needs WordPress 6.9', 'elphmcp' ),
		'ELPHMCP ' . ELPHMCP_VERSION,
	),
	array(
		$elphmcp_has_adapter ? 'ok' : 'error',
		$elphmcp_has_adapter ? __( 'Loaded', 'elphmcp' ) : __( 'Not loaded', 'elphmcp' ),
		$elphmcp_adapter_label,
	),
	array( $elphmcp_server_state[0], $elphmcp_server_state[1], __( 'MCP server', 'elphmcp' ) ),
	array(
		$elphmcp_enabled_count > 0 ? 'neutral' : 'warn',
		sprintf(
			/* translators: %1$d: enabled count, %2$d: total count */
			__( '%1$d of %2$d', 'elphmcp' ),
			(int) $elphmcp_enabled_count,
			(int) $elphmcp_total_count
		),
		__( 'Tools enabled', 'elphmcp' ),
	),
);

// Administrators that can be connected.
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

// Strings used by the client instructions that admin.js renders.
$elphmcp_conn_strings = array(
	'copy'           => __( 'Copy', 'elphmcp' ),
	'copyLabel'      => /* translators: %s: file name or kind of snippet */ __( 'Copy %s', 'elphmcp' ),
	'placeholder'    => __( 'The values below are placeholders. Generate a password in step 2 and they are filled in.', 'elphmcp' ),
	'other'          => __( 'Other ways to connect', 'elphmcp' ),
	'terminal'       => __( 'Terminal', 'elphmcp' ),
	'prompt'         => __( 'Prompt', 'elphmcp' ),
	'name'           => __( 'Name', 'elphmcp' ),
	'serverUrl'      => __( 'Server URL', 'elphmcp' ),
	'json'           => __( 'JSON configuration', 'elphmcp' ),
	'titleCli'       => __( 'Terminal command', 'elphmcp' ),
	'titlePrompt'    => __( 'Ask your agent to set it up (paste into the chat)', 'elphmcp' ),
	'titleNpx'       => __( 'Node proxy (npx)', 'elphmcp' ),
	'titleHttp'      => __( 'Direct HTTP', 'elphmcp' ),
	'titleRemote'    => __( 'npx mcp-remote', 'elphmcp' ),
	'titleWpcli'     => __( 'WP-CLI on this machine', 'elphmcp' ),
	'guide'          => __( 'Setup guide', 'elphmcp' ),
	'bundleTitle'    => __( 'Bundle file (.mcpb)', 'elphmcp' ),
	'bundleDesc'     => __( 'Download it and double-click to install in Claude Desktop. There is no config file to edit.', 'elphmcp' ),
	'bundleWarnLead' => __( 'Treat this file as a secret.', 'elphmcp' ),
	'bundleWarn'     => __( 'It contains the application password in plain text, so anyone who has the file can access this site. Do not email it, commit it to git or leave it in a synced folder, and delete it after importing it.', 'elphmcp' ),
	'bundleButton'   => __( 'Download .mcpb bundle', 'elphmcp' ),
	'bundleNeedsPw'  => __( 'Available after you generate a password in step 2.', 'elphmcp' ),
	'wpcliNote'      => __( 'For a client that runs on the same machine as WordPress. No password is needed. Replace /path/to/wordpress with the folder that contains wp-config.php.', 'elphmcp' ),
	'yourClient'     => __( 'your client', 'elphmcp' ),
	'runTerminal'    => __( 'a. Run this in your terminal', 'elphmcp' ),
	'addHttpServer'  => __( 'a. Add this site as an HTTP MCP server', 'elphmcp' ),
	'signIn'         => __( 'b. Sign in', 'elphmcp' ),
	/* translators: %s: client name */
	'addConnector'   => __( 'Add the connector to %s', 'elphmcp' ),
	'openConnectors' => __( 'a. Open Connectors', 'elphmcp' ),
	/* translators: %s: client name */
	'openConnDesc'   => __( 'In %s, open Settings and go to Connectors.', 'elphmcp' ),
	'customConn'     => __( 'b. Add a custom connector with this name', 'elphmcp' ),
	'enterUrl'       => __( 'c. Enter the server URL', 'elphmcp' ),
	'enterUrlDesc'   => __( 'Paste the URL below and save. Leave the OAuth Client ID and Secret (under Advanced settings) empty, then sign in when the browser opens.', 'elphmcp' ),
	'oneClick'       => __( 'One-click install', 'elphmcp' ),
	'openConfig'     => __( 'a. Open your config file', 'elphmcp' ),
	'addServer'      => __( 'b. Add this server', 'elphmcp' ),
	'mergeDesc'      => __( 'If the file already has content, merge this into it instead of replacing it.', 'elphmcp' ),
	'restart'        => __( 'c. Restart the client and sign in', 'elphmcp' ),
	'noAccount'      => __( 'Select an administrator account.', 'elphmcp' ),
	'noAjax'         => __( 'A password cannot be created automatically here. Use an existing one below.', 'elphmcp' ),
	'createFailed'   => __( 'The application password could not be created.', 'elphmcp' ),
	'networkError'   => __( 'Network error while creating the application password.', 'elphmcp' ),
);
?>

<div class="elementor-mcp-connection">

	<div class="elph-page-head">
		<div>
			<h2><?php esc_html_e( 'Connection', 'elphmcp' ); ?></h2>
			<p><?php esc_html_e( 'Connect an AI client to this site in three steps.', 'elphmcp' ); ?></p>
		</div>
		<div class="elementor-mcp-subtabs elementor-mcp-subtabs--flush elph-seg" data-subtab-key="connection" role="tablist" aria-label="<?php esc_attr_e( 'Connection sections', 'elphmcp' ); ?>">
			<button type="button" class="elementor-mcp-subtab is-active" role="tab" data-tab="conn-main" aria-selected="true" aria-controls="elphmcp-conn-main"><?php esc_html_e( 'MCP', 'elphmcp' ); ?></button>
			<?php if ( $elphmcp_cloud_on ) : ?>
				<button type="button" class="elementor-mcp-subtab" role="tab" data-tab="conn-cloud" aria-selected="false" aria-controls="elphmcp-conn-cloud"><?php esc_html_e( 'Cloud', 'elphmcp' ); ?></button>
			<?php endif; ?>
			<button type="button" class="elementor-mcp-subtab" role="tab" data-tab="conn-services" aria-selected="false" aria-controls="elphmcp-conn-services"><?php esc_html_e( '3rd-party services', 'elphmcp' ); ?></button>
		</div>
	</div>

	<?php // ===== Sub-tab: MCP ===== ?>
	<div class="elementor-mcp-tabpanel is-active" id="elphmcp-conn-main" role="tabpanel" data-tab="conn-main">

		<div class="elph-grid elph-grid--4 elphmcp-conn-status">
			<?php foreach ( $elphmcp_status_cards as $elphmcp_card ) : ?>
				<div class="elph-stat">
					<span class="elph-pill elph-pill--<?php echo esc_attr( $elphmcp_card[0] ); ?>"><?php echo esc_html( $elphmcp_card[1] ); ?></span>
					<div class="elph-stat-label"><?php echo esc_html( $elphmcp_card[2] ); ?></div>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( ! $elphmcp_has_abilities ) : ?>
			<div class="elph-note elph-note--error elphmcp-conn-gap">
				<strong><?php esc_html_e( 'The WordPress Abilities API is missing.', 'elphmcp' ); ?></strong>
				<?php esc_html_e( 'Update to WordPress 6.9 or newer. Until then no tool is registered and clients cannot connect.', 'elphmcp' ); ?>
			</div>
		<?php elseif ( ! $elphmcp_has_adapter ) : ?>
			<div class="elph-note elph-note--error elphmcp-conn-gap">
				<strong><?php esc_html_e( 'The MCP Adapter did not load.', 'elphmcp' ); ?></strong>
				<?php esc_html_e( 'It ships with ELPHMCP, so the plugin files are probably incomplete. Reinstall the plugin from its release zip.', 'elphmcp' ); ?>
			</div>
		<?php endif; ?>
		<?php if ( ! $elphmcp_server_enabled ) : ?>
			<div class="elph-note elph-note--error elphmcp-conn-gap">
				<strong><?php esc_html_e( 'The MCP server is off.', 'elphmcp' ); ?></strong>
				<?php esc_html_e( 'The address below does not answer and no client can connect.', 'elphmcp' ); ?>
				<a href="#elphmcp-conn-server"><?php esc_html_e( 'Turn it on in the server settings', 'elphmcp' ); ?></a>
			</div>
		<?php endif; ?>

		<div class="elph-card elphmcp-conn-gap">
			<ol class="elphmcp-conn-steps">

				<li class="elphmcp-conn-step">
					<h3 class="elph-card-title"><?php esc_html_e( 'Server address', 'elphmcp' ); ?></h3>
					<div class="elphmcp-conn-copy">
						<input type="text" class="elph-input elph-mono" id="elementor-mcp-endpoint-copy" readonly value="<?php echo esc_attr( $elphmcp_endpoint ); ?>" aria-label="<?php esc_attr_e( 'MCP server address', 'elphmcp' ); ?>" />
						<button type="button" class="elph-btn elph-btn--secondary elph-copy-btn" data-target="elementor-mcp-endpoint-copy" aria-label="<?php esc_attr_e( 'Copy the server address', 'elphmcp' ); ?>"><?php esc_html_e( 'Copy', 'elphmcp' ); ?></button>
					</div>
				</li>

				<li class="elphmcp-conn-step">
					<?php if ( $elphmcp_oauth_ok ) : ?>
						<h3 class="elph-card-title"><?php esc_html_e( 'Authentication', 'elphmcp' ); ?></h3>
						<div class="elph-seg elphmcp-conn-auth" role="radiogroup" aria-label="<?php esc_attr_e( 'Authentication method', 'elphmcp' ); ?>">
							<label><input type="radio" name="elphmcp_auth_method" value="oauth" checked /><?php esc_html_e( 'OAuth sign-in', 'elphmcp' ); ?></label>
							<label><input type="radio" name="elphmcp_auth_method" value="app-password" /><?php esc_html_e( 'Application password', 'elphmcp' ); ?></label>
						</div>
						<div data-authfor="oauth">
							<p class="elph-muted"><?php esc_html_e( 'There is no password to copy. The client opens this site in the browser and you approve the access with your WordPress login.', 'elphmcp' ); ?></p>
							<?php if ( ! empty( $elphmcp_oauth_clients ) ) : ?>
								<p class="elph-muted"><a href="#elphmcp-conn-manage-apps"><?php esc_html_e( 'Manage connected apps', 'elphmcp' ); ?></a></p>
							<?php endif; ?>
						</div>
					<?php else : ?>
						<h3 class="elph-card-title"><?php esc_html_e( 'Application password', 'elphmcp' ); ?></h3>
					<?php endif; ?>

					<div class="elphmcp-conn-cred" data-authfor="app-password">
						<div class="elphmcp-conn-fields">
							<select id="elementor-mcp-b64-username" class="elph-input" aria-label="<?php esc_attr_e( 'Administrator account', 'elphmcp' ); ?>">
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
							<button type="button" class="elph-btn elph-btn--primary" id="elementor-mcp-generate-b64"><?php esc_html_e( 'Generate password and configs', 'elphmcp' ); ?></button>
							<button type="button" class="elph-btn elph-btn--secondary" id="elementor-mcp-authtest-btn" disabled><?php esc_html_e( 'Test authentication', 'elphmcp' ); ?></button>
						</div>
						<p class="elph-muted"><?php esc_html_e( 'The password is shown only once. It gives the agent the same access as this account.', 'elphmcp' ); ?></p>

						<div class="elphmcp-conn-messages" aria-live="polite">
							<p id="elementor-mcp-cred-status" class="elph-note" hidden></p>
							<p id="elementor-mcp-authtest-status" class="elph-note" hidden></p>
						</div>

						<div id="elementor-mcp-generated-pw-row" hidden>
							<p class="elphmcp-conn-label"><?php esc_html_e( 'New application password. Save it now.', 'elphmcp' ); ?></p>
							<div class="elphmcp-conn-copy">
								<code id="elementor-mcp-generated-pw" class="elphmcp-conn-value"></code>
								<button type="button" class="elph-btn elph-btn--secondary elph-copy-btn" data-target="elementor-mcp-generated-pw-copy" aria-label="<?php esc_attr_e( 'Copy the application password', 'elphmcp' ); ?>"><?php esc_html_e( 'Copy', 'elphmcp' ); ?></button>
								<textarea id="elementor-mcp-generated-pw-copy" hidden></textarea>
							</div>
							<p class="elph-muted">
								<?php
								printf(
									/* translators: %s: link to profile */
									esc_html__( 'Manage or revoke application passwords under %s.', 'elphmcp' ),
									'<a href="' . esc_url( admin_url( 'profile.php#application-passwords-section' ) ) . '">' . esc_html__( 'Users > Profile', 'elphmcp' ) . '</a>'
								);
								?>
							</p>
						</div>

						<div id="elementor-mcp-authtest-fix" class="elph-note elph-note--warn elphmcp-conn-fix" hidden>
							<strong><?php esc_html_e( 'If the password is correct, the server is probably removing the Authorization header.', 'elphmcp' ); ?></strong>
							<p><?php esc_html_e( 'This is common on Apache, Plesk, LiteSpeed and some Azure/IIS setups: the header never reaches PHP, so WordPress does not see the application password. Pass the header through, then test again.', 'elphmcp' ); ?></p>

							<p><strong><?php esc_html_e( 'Apache, Plesk, LiteSpeed:', 'elphmcp' ); ?></strong> <?php esc_html_e( 'add this above the # BEGIN WordPress block.', 'elphmcp' ); ?></p>
							<div class="elph-code">
								<div class="elph-code-head"><span>.htaccess</span><button type="button" class="elphmcp-code-copy elph-copy-btn" data-target="elphmcp-fix-apache"><?php esc_html_e( 'Copy', 'elphmcp' ); ?></button></div>
								<pre tabindex="0" id="elphmcp-fix-apache">&lt;IfModule mod_rewrite.c&gt;
RewriteEngine On
RewriteCond %{HTTP:Authorization} ^(.*)
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
&lt;/IfModule&gt;
SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1</pre>
							</div>

							<p><strong><?php esc_html_e( 'Nginx:', 'elphmcp' ); ?></strong> <?php esc_html_e( 'add this inside the PHP location block, then reload nginx.', 'elphmcp' ); ?></p>
							<div class="elph-code">
								<div class="elph-code-head"><span>nginx.conf</span><button type="button" class="elphmcp-code-copy elph-copy-btn" data-target="elphmcp-fix-nginx"><?php esc_html_e( 'Copy', 'elphmcp' ); ?></button></div>
								<pre tabindex="0" id="elphmcp-fix-nginx">fastcgi_param HTTP_AUTHORIZATION $http_authorization;</pre>
							</div>

							<p>
								<?php
								printf(
									/* translators: %s: command-line example */
									esc_html__( 'You can also check from a terminal: %s. A 200 response means authentication works; 401 means the header is being removed.', 'elphmcp' ),
									'<code>curl -u "USER:APP PASSWORD" "' . esc_html( esc_url_raw( rest_url( 'wp/v2/users/me' ) ) ) . '"</code>'
								);
								?>
							</p>
						</div>

						<details class="elphmcp-conn-details">
							<summary><?php esc_html_e( 'Use an existing application password', 'elphmcp' ); ?></summary>
							<label class="elphmcp-conn-label" for="elementor-mcp-b64-app-password"><?php esc_html_e( 'Application password', 'elphmcp' ); ?></label>
							<input type="text" id="elementor-mcp-b64-app-password" class="elph-input elph-mono" placeholder="xxxx xxxx xxxx xxxx xxxx xxxx" autocomplete="off" spellcheck="false" />
							<p class="elph-muted"><?php esc_html_e( 'When this is filled in, Generate uses it as it is and creates no new password.', 'elphmcp' ); ?></p>
						</details>

						<details class="elphmcp-conn-details" id="elementor-mcp-b64-result-row" hidden>
							<summary><?php esc_html_e( 'Authorization header for direct HTTP clients', 'elphmcp' ); ?></summary>
							<div class="elphmcp-conn-copy">
								<code id="elementor-mcp-b64-result" class="elphmcp-conn-value"></code>
								<button type="button" class="elph-btn elph-btn--secondary elph-copy-btn" data-target="elementor-mcp-b64-result-copy" aria-label="<?php esc_attr_e( 'Copy the Authorization header', 'elphmcp' ); ?>"><?php esc_html_e( 'Copy', 'elphmcp' ); ?></button>
								<textarea id="elementor-mcp-b64-result-copy" hidden></textarea>
							</div>
						</details>
					</div>

					<?php if ( ! $elphmcp_oauth_ok ) : ?>
						<p class="elph-muted">
							<?php
							echo esc_html(
								$elphmcp_oauth_available
									? __( 'OAuth sign-in, which needs no password, is turned off in the server settings below.', 'elphmcp' )
									: __( 'OAuth sign-in, which needs no password, is only available when the site uses HTTPS.', 'elphmcp' )
							);
							?>
						</p>
					<?php endif; ?>
				</li>

				<li class="elphmcp-conn-step" id="elementor-mcp-client-picker">
					<h3 class="elph-card-title"><?php esc_html_e( 'Paste into your client', 'elphmcp' ); ?></h3>
					<div class="elph-seg elphmcp-conn-clients" role="tablist" aria-label="<?php esc_attr_e( 'AI client', 'elphmcp' ); ?>">
						<?php foreach ( ELPHMCP_Admin::connection_clients() as $elphmcp_client ) : ?>
							<button
								type="button"
								class="elementor-mcp-client-card"
								role="tab"
								id="elphmcp-client-tab-<?php echo esc_attr( $elphmcp_client['id'] ); ?>"
								aria-selected="false"
								aria-controls="elementor-mcp-client-options"
								data-client="<?php echo esc_attr( $elphmcp_client['id'] ); ?>"
							><?php echo esc_html( $elphmcp_client['label'] ); ?></button>
						<?php endforeach; ?>
					</div>

					<?php // admin.js renders the selected client's instructions here. ?>
					<div id="elementor-mcp-client-options" role="tabpanel" data-strings="<?php echo esc_attr( (string) wp_json_encode( $elphmcp_conn_strings ) ); ?>"></div>

					<?php // Hidden form used to POST the .mcpb download (Claude Desktop). ?>
					<form id="elementor-mcp-mcpb-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" hidden>
						<input type="hidden" name="action" value="elphmcp_download_mcpb" />
						<input type="hidden" name="_elphmcp_nonce" value="<?php echo esc_attr( wp_create_nonce( ELPHMCP_Admin::NONCE_DOWNLOAD_MCPB ) ); ?>" />
						<input type="hidden" name="user_id" id="elementor-mcp-mcpb-user-id" value="" />
						<input type="hidden" name="app_password" id="elementor-mcp-mcpb-app-password" value="" />
					</form>
				</li>
			</ol>
		</div>

		<?php // ===== Connected apps (authorized OAuth clients) ===== ?>
		<?php if ( ! empty( $elphmcp_oauth_clients ) ) : ?>
			<div class="elph-list elphmcp-conn-gap" id="elphmcp-conn-manage-apps">
				<div class="elph-list-head"><?php esc_html_e( 'Connected apps', 'elphmcp' ); ?></div>
				<?php
				foreach ( $elphmcp_oauth_clients as $elphmcp_oc ) :
					$elphmcp_oc_user = get_userdata( $elphmcp_oc['user_id'] );
					$elphmcp_revoke  = wp_nonce_url(
						admin_url( 'admin-post.php?action=' . ELPHMCP_Admin::ACTION_REVOKE_OAUTH . '&client=' . rawurlencode( $elphmcp_oc['client_id'] ) ),
						ELPHMCP_Admin::ACTION_REVOKE_OAUTH . '_' . $elphmcp_oc['client_id']
					);
					?>
					<div class="elph-row">
						<div>
							<div class="elphmcp-conn-setting-name"><?php echo esc_html( $elphmcp_oc['client_name'] ); ?></div>
							<div class="elph-row-desc">
								<?php
								printf(
									/* translators: 1: user login, 2: number of active tokens */
									esc_html( _n( 'Connected as %1$s · %2$d active token', 'Connected as %1$s · %2$d active tokens', (int) $elphmcp_oc['active_tokens'], 'elphmcp' ) ),
									esc_html( $elphmcp_oc_user ? $elphmcp_oc_user->user_login : '#' . (int) $elphmcp_oc['user_id'] ),
									(int) $elphmcp_oc['active_tokens']
								);
								?>
							</div>
						</div>
						<a href="<?php echo esc_url( $elphmcp_revoke ); ?>" class="elph-btn elph-btn--danger elph-btn--sm"><?php esc_html_e( 'Revoke', 'elphmcp' ); ?></a>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php // ===== Server settings ===== ?>
		<form method="post" action="options.php" id="elphmcp-conn-form">
			<?php settings_fields( ELPHMCP_Admin::SETTINGS_GROUP_SERVER ); ?>

			<div class="elph-list" id="elphmcp-conn-server">
				<div class="elph-list-head"><?php esc_html_e( 'Server settings', 'elphmcp' ); ?></div>

				<div class="elph-row">
					<div>
						<label class="elphmcp-conn-setting-name" for="elphmcp-conn-enabled"><?php esc_html_e( 'Expose ELPHMCP tools to AI agents', 'elphmcp' ); ?></label>
						<div class="elph-row-desc" id="elphmcp-conn-enabled-desc">
							<?php esc_html_e( 'Activates the MCP server. Connected agents can create, edit and delete pages and content on this site, within the tools you enable. Set your client to ask for confirmation and read each action before you approve it.', 'elphmcp' ); ?>
						</div>
						<div class="elph-row-desc">
							<?php
							if ( ! $elphmcp_has_abilities ) {
								esc_html_e( 'The WordPress Abilities API is unavailable. WordPress 6.9 or newer is required.', 'elphmcp' );
							} elseif ( 'bundled' === $elphmcp_adapter_source ) {
								esc_html_e( 'Uses the Abilities API from WordPress core and the MCP Adapter bundled with ELPHMCP.', 'elphmcp' );
							} elseif ( 'external' === $elphmcp_adapter_source ) {
								esc_html_e( 'Uses the Abilities API from WordPress core and the MCP Adapter provided by another active plugin.', 'elphmcp' );
							} else {
								esc_html_e( 'Uses the Abilities API from WordPress core. The MCP Adapter is unavailable.', 'elphmcp' );
							}
							?>
						</div>
					</div>
					<label class="elphmcp-switch">
						<input type="checkbox" role="switch" id="elphmcp-conn-enabled" name="<?php echo esc_attr( ELPHMCP_Plugin::OPTION_SERVER_ENABLED ); ?>" value="1" aria-describedby="elphmcp-conn-enabled-desc" <?php checked( $elphmcp_server_enabled ); ?> />
						<span class="elementor-mcp-toggle" aria-hidden="true"><span class="elementor-mcp-toggle-track"></span></span>
					</label>
				</div>

				<div class="elph-row">
					<div>
						<label class="elphmcp-conn-setting-name" for="elphmcp-conn-oauth"><?php esc_html_e( 'OAuth sign-in for AI clients', 'elphmcp' ); ?></label>
						<?php if ( ! $elphmcp_oauth_available ) : ?>
							<span class="elph-badge elph-badge--requires"><?php esc_html_e( 'requires HTTPS', 'elphmcp' ); ?></span>
						<?php endif; ?>
						<div class="elph-row-desc" id="elphmcp-conn-oauth-desc">
							<?php esc_html_e( 'The client opens a page where an administrator approves the access with the WordPress login. Application passwords keep working alongside it.', 'elphmcp' ); ?>
						</div>
					</div>
					<label class="elphmcp-switch">
						<input type="checkbox" role="switch" id="elphmcp-conn-oauth" name="<?php echo esc_attr( ELPHMCP_OAuth_Server::OPTION_ENABLED ); ?>" value="1" aria-describedby="elphmcp-conn-oauth-desc" <?php checked( class_exists( 'ELPHMCP_OAuth_Server' ) && ELPHMCP_OAuth_Server::option_enabled() ); ?> <?php disabled( ! $elphmcp_oauth_available ); ?> />
						<span class="elementor-mcp-toggle" aria-hidden="true"><span class="elementor-mcp-toggle-track"></span></span>
					</label>
				</div>

				<div class="elph-row">
					<div>
						<label class="elphmcp-conn-setting-name" for="elphmcp-conn-strict"><?php esc_html_e( 'OpenAI-strict tool schemas', 'elphmcp' ); ?></label>
						<div class="elph-row-desc" id="elphmcp-conn-strict-desc">
							<?php esc_html_e( 'Only for strict function-calling clients (CrewAI, for example) that reject the default schemas. Every property becomes required, optional ones become nullable, and additionalProperties is set to false. Leave it off for Claude, Gemini and Antigravity: strict mode can break the last two.', 'elphmcp' ); ?>
						</div>
					</div>
					<label class="elphmcp-switch">
						<input type="checkbox" role="switch" id="elphmcp-conn-strict" name="elphmcp_strict_schemas" value="1" aria-describedby="elphmcp-conn-strict-desc" <?php checked( '1' === (string) get_option( 'elphmcp_strict_schemas', '0' ) ); ?> />
						<span class="elementor-mcp-toggle" aria-hidden="true"><span class="elementor-mcp-toggle-track"></span></span>
					</label>
				</div>

				<div class="elphmcp-conn-foot">
					<p class="elph-muted">
						<?php
						printf(
							/* translators: %s: link to the Tools tab. */
							esc_html__( 'Compact mode and the individual tool switches are on the %s tab.', 'elphmcp' ),
							'<a href="' . esc_url( admin_url( 'admin.php?page=elphmcp-tools' ) ) . '">' . esc_html__( 'Tools', 'elphmcp' ) . '</a>'
						);
						?>
					</p>
					<button type="submit" class="elph-btn elph-btn--primary"><?php esc_html_e( 'Save settings', 'elphmcp' ); ?></button>
				</div>
			</div>
		</form>

	</div><?php // /#elphmcp-conn-main ?>

	<?php // ===== Sub-tab: Cloud (only while the cloud module is on) ===== ?>
	<?php
	if ( $elphmcp_cloud_on ) :
		$elphmcp_cloud_status = ELPHMCP_Cloud::status();
		?>
	<div class="elementor-mcp-tabpanel" id="elphmcp-conn-cloud" role="tabpanel" data-tab="conn-cloud">
		<div class="elph-grid elph-grid--2">
			<div class="elph-card">
				<div class="elph-card-head">
					<h3 class="elph-card-title"><?php esc_html_e( 'Cloud account', 'elphmcp' ); ?></h3>
					<?php if ( ! $elphmcp_cloud_status['connected'] ) : ?>
						<span class="elph-pill"><?php esc_html_e( 'Not connected', 'elphmcp' ); ?></span>
					<?php elseif ( ! $elphmcp_cloud_status['healthy'] ) : ?>
						<span class="elph-pill elph-pill--warn"><?php esc_html_e( 'Reconnect needed', 'elphmcp' ); ?></span>
					<?php else : ?>
						<span class="elph-pill elph-pill--ok"><?php esc_html_e( 'Connected', 'elphmcp' ); ?></span>
					<?php endif; ?>
				</div>
				<?php if ( $elphmcp_cloud_status['connected'] ) : ?>
					<p class="elph-muted"><?php esc_html_e( 'This site is connected to your ELPHMCP Cloud account.', 'elphmcp' ); ?></p>
					<div class="elph-actions elphmcp-conn-actions">
						<?php if ( ! $elphmcp_cloud_status['healthy'] ) : ?>
							<a href="<?php echo esc_url( ELPHMCP_Cloud_Connect::connect_url() ); ?>" class="elph-btn elph-btn--primary"><?php esc_html_e( 'Reconnect', 'elphmcp' ); ?></a>
						<?php endif; ?>
						<a href="<?php echo esc_url( ELPHMCP_Cloud_Connect::disconnect_url() ); ?>" class="elph-btn elph-btn--secondary"><?php esc_html_e( 'Disconnect', 'elphmcp' ); ?></a>
					</div>
				<?php else : ?>
					<p class="elph-muted"><?php esc_html_e( 'Connect this site to your ELPHMCP Cloud account to back up and sync your work.', 'elphmcp' ); ?></p>
					<div class="elph-actions elphmcp-conn-actions">
						<a href="<?php echo esc_url( ELPHMCP_Cloud_Connect::connect_url() ); ?>" class="elph-btn elph-btn--primary"><?php esc_html_e( 'Connect to ELPHMCP Cloud', 'elphmcp' ); ?></a>
					</div>
				<?php endif; ?>
			</div>

			<?php // ===== Settings sync (Cloud feature) ===== ?>
			<?php
			if ( $elphmcp_cloud_status['connected'] ) :
				$elphmcp_sync_entitled = class_exists( 'ELPHMCP_Settings_Sync' ) && ELPHMCP_Settings_Sync::entitled();
				$elphmcp_synced        = isset( $_GET['synced'] ) ? sanitize_key( wp_unslash( $_GET['synced'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				?>
				<div class="elph-card">
					<h3 class="elph-card-title"><?php esc_html_e( 'Settings sync', 'elphmcp' ); ?></h3>
					<?php if ( 'push' === $elphmcp_synced ) : ?>
						<p class="elph-note elph-note--ok"><?php esc_html_e( 'Settings pushed to the cloud.', 'elphmcp' ); ?></p>
					<?php elseif ( 'pull' === $elphmcp_synced ) : ?>
						<p class="elph-note elph-note--ok"><?php esc_html_e( 'Settings pulled from the cloud and applied.', 'elphmcp' ); ?></p>
					<?php elseif ( 'err' === $elphmcp_synced ) : ?>
						<p class="elph-note elph-note--error"><?php esc_html_e( 'Settings sync failed. Make sure settings sync is enabled for this Cloud account.', 'elphmcp' ); ?></p>
					<?php endif; ?>

					<?php if ( $elphmcp_sync_entitled ) : ?>
						<p class="elph-muted"><?php esc_html_e( 'Copy your ELPHMCP settings between connected sites: tool toggles, active modules, compact mode and behavior preferences. Secrets, API keys and this site\'s connection are never synced.', 'elphmcp' ); ?></p>
						<div class="elph-actions elphmcp-conn-actions">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="elphmcp_settings_push" />
								<?php wp_nonce_field( 'elphmcp_settings_sync' ); ?>
								<button type="submit" class="elph-btn elph-btn--primary"><?php esc_html_e( 'Push settings to cloud', 'elphmcp' ); ?></button>
							</form>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Pull settings from the cloud and overwrite this site\'s ELPHMCP settings?', 'elphmcp' ) ); ?>');">
								<input type="hidden" name="action" value="elphmcp_settings_pull" />
								<?php wp_nonce_field( 'elphmcp_settings_sync' ); ?>
								<button type="submit" class="elph-btn elph-btn--secondary"><?php esc_html_e( 'Pull settings from cloud', 'elphmcp' ); ?></button>
							</form>
						</div>
					<?php else : ?>
						<p class="elph-muted"><?php esc_html_e( 'Settings sync is not enabled for this Cloud account.', 'elphmcp' ); ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</div><?php // /#elphmcp-conn-cloud ?>
	<?php endif; ?>

	<?php // ===== Sub-tab: 3rd Party Services ===== ?>
	<div class="elementor-mcp-tabpanel" id="elphmcp-conn-services" role="tabpanel" data-tab="conn-services">
		<form method="post" action="options.php" id="elphmcp-conn-services-form" class="elphmcp-services-form">
			<?php settings_fields( ELPHMCP_Admin::SETTINGS_GROUP_SERVICES ); ?>

			<div class="elph-card elphmcp-conn-gap">
			<h3 class="elph-card-title"><?php esc_html_e( 'Stock image providers', 'elphmcp' ); ?></h3>
			<p class="elph-muted"><?php esc_html_e( 'Used by the search-images and add-stock-image tools. Add at least one key; all three are free. The tools use the first provider with a key unless the agent asks for a specific one.', 'elphmcp' ); ?></p>

			<div class="elphmcp-conn-services">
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
									<span class="elph-badge"><?php esc_html_e( 'saved', 'elphmcp' ); ?></span>
								<?php endif; ?>
							</label>
							<a href="<?php echo esc_url( $elphmcp_sp['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get a free key', 'elphmcp' ); ?> &rarr;</a>
						</div>
						<input
							type="password"
							class="elph-input elph-mono"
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
			</div>

			<?php $elphmcp_wpcli_const = defined( 'ELPHMCP_WPCLI_COMMAND' ); ?>
			<div class="elph-card elphmcp-conn-gap elphmcp-service-field">
				<div class="elphmcp-service-field-head">
					<label for="elphmcp-wpcli-command">
						<?php esc_html_e( 'WP-CLI base command', 'elphmcp' ); ?>
						<?php if ( $elphmcp_wpcli_const ) : ?><span class="elph-badge"><?php esc_html_e( 'constant', 'elphmcp' ); ?></span><?php endif; ?>
					</label>
				</div>
				<input
					type="text"
					class="elph-input elph-mono"
					id="elphmcp-wpcli-command"
					aria-describedby="elphmcp-wpcli-desc"
					name="elphmcp_wpcli_command"
					value="<?php echo esc_attr( $elphmcp_wpcli_const ? '' : (string) get_option( 'elphmcp_wpcli_command', '' ) ); ?>"
					placeholder="<?php echo esc_attr( $elphmcp_wpcli_const ? sprintf( __( 'Set via the %s constant', 'elphmcp' ), 'ELPHMCP_WPCLI_COMMAND' ) : 'wp, or   php /path/to/wp-cli.phar' ); ?>"
					autocomplete="off" spellcheck="false"
					<?php disabled( $elphmcp_wpcli_const ); ?>
				/>
				<p class="elph-muted" id="elphmcp-wpcli-desc"><?php esc_html_e( 'The launcher the WP-CLI tools use over HTTP and for background jobs, for example "wp" or "php /path/to/wp-cli.phar". Leave it blank if you only connect through WP-CLI on this machine: commands then run in-process.', 'elphmcp' ); ?></p>
			</div>
			<div class="elphmcp-conn-foot elph-card">
				<p class="elph-muted"><?php esc_html_e( 'Keys are stored encrypted and are never shown again.', 'elphmcp' ); ?></p>
				<button type="submit" class="elph-btn elph-btn--primary"><?php esc_html_e( 'Save services', 'elphmcp' ); ?></button>
			</div>
		</form>
	</div><?php // /#elphmcp-conn-services ?>

</div>
