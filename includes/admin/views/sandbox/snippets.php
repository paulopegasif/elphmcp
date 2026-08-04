<?php
/**
 * Sandbox > PHP Snippets view.
 *
 * Free but capability-gated: AI agents can draft PHP snippets through the
 * MCP tools, but they stay inactive until a human reviews and activates them
 * here.
 *
 * Moved out of page-widgets.php (now a view=-routed thin router) so the
 * Sandbox parent page can show a 3-card overview instead. Markup/logic below
 * is unchanged from the original combined page.
 *
 * @package Aria
 * @since   3.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<p class="aria-sandbox-back">
	<a href="<?php echo esc_url( menu_page_url( 'aria-widgets', false ) ); ?>" class="elementor-mcp-header-btn elementor-mcp-header-btn--secondary">
		<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
		<?php esc_html_e( 'Back to Sandbox', 'aria' ); ?>
	</a>
</p>

<?php
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice render after a redirect, no state change.
$aria_sn_imported = isset( $_GET['imported'] ) ? sanitize_text_field( wp_unslash( $_GET['imported'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice render after a redirect, no state change.
$aria_sn_import_error = isset( $_GET['import_error'] ) ? sanitize_text_field( wp_unslash( $_GET['import_error'] ) ) : '';
?>
<?php if ( '1' === $aria_sn_imported ) : ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Bundle imported as a new draft snippet.', 'aria' ); ?></p></div>
<?php elseif ( '' !== $aria_sn_import_error ) : ?>
	<div class="notice notice-error is-dismissible"><p><?php echo esc_html( $aria_sn_import_error ); ?></p></div>
<?php endif; ?>

<?php
// ===== PHP Snippets (free, capability-gated) =====
$aria_sn_can   = class_exists( 'Aria_PHP_Snippet_Store' ) && Aria_PHP_Snippet_Store::can_edit();
$aria_sn_list  = class_exists( 'Aria_PHP_Snippet_Store' ) ? Aria_PHP_Snippet_Store::list_snippets( 'any' ) : array();
$aria_sn_nonce = wp_create_nonce( 'aria_php_snippets' );
?>
<div class="elementor-mcp-pro-prompts elementor-mcp-php-snippets" data-nonce="<?php echo esc_attr( $aria_sn_nonce ); ?>" style="margin-top: 28px;">
	<div class="elementor-mcp-pro-prompts-header">
		<div class="elementor-mcp-pro-prompts-heading">
			<h2>
				<?php esc_html_e( 'PHP Snippets', 'aria' ); ?>
				<span class="elementor-mcp-badge elementor-mcp-badge--free"><?php esc_html_e( 'FREE', 'aria' ); ?></span>
			</h2>
			<p class="description">
				<?php esc_html_e( 'Run small pieces of PHP on your site, as a [aria_snippet] shortcode or on a WordPress hook. An AI agent can draft snippets through the MCP tools, but they stay INACTIVE until you review and activate them here.', 'aria' ); ?>
			</p>
		</div>
	</div>

	<div class="notice notice-error inline" style="margin: 12px 0;">
		<p>
			<strong><?php esc_html_e( 'This runs real PHP on your site.', 'aria' ); ?></strong>
			<?php esc_html_e( 'The validator blocks obviously dangerous code (shell/eval/file writes/network/obfuscation), but static analysis is a guardrail, not a guarantee, only activate code you have read and trust. Activation is the approval step; AI can only create inactive drafts.', 'aria' ); ?>
		</p>
	</div>

	<?php if ( ! $aria_sn_can ) : ?>

		<div class="notice notice-warning inline">
			<p><?php esc_html_e( 'Managing PHP snippets requires the manage_options and unfiltered_html capabilities.', 'aria' ); ?></p>
		</div>

	<?php else : ?>

		<details style="margin: 14px 0;">
			<summary style="cursor:pointer;font-weight:600;"><?php esc_html_e( '+ Import a bundle', 'aria' ); ?></summary>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 12px;">
				<?php wp_nonce_field( Aria_Admin::NONCE_SANDBOX_BUNDLE ); ?>
				<input type="hidden" name="action" value="<?php echo esc_attr( Aria_Admin::ACTION_IMPORT_ARTIFACT ); ?>" />
				<p>
					<input type="file" name="bundle" accept="application/json,.json" required />
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Import bundle', 'aria' ); ?></button>
				</p>
				<p class="description"><?php esc_html_e( 'Import a .json bundle exported from another site (or from Export below). Imports always land as a new inactive draft.', 'aria' ); ?></p>
			</form>
		</details>

		<details class="elementor-mcp-sn-add" style="margin: 14px 0;">
			<summary style="cursor:pointer;font-weight:600;"><?php esc_html_e( '+ Add a snippet', 'aria' ); ?></summary>
			<form class="elementor-mcp-sn-form" style="margin-top: 12px; max-width: 760px;">
				<input type="hidden" name="snippet_id" value="0" />
				<p>
					<label><strong><?php esc_html_e( 'Title', 'aria' ); ?></strong><br />
						<input type="text" name="title" class="regular-text" placeholder="<?php esc_attr_e( 'My snippet', 'aria' ); ?>" />
					</label>
				</p>
				<p>
					<label><strong><?php esc_html_e( 'PHP code', 'aria' ); ?></strong> <span class="description"><?php esc_html_e( '(no <?php tag needed; use return or echo for shortcode output)', 'aria' ); ?></span><br />
						<textarea name="code" rows="8" spellcheck="false" style="width:100%;font-family:Menlo,Consolas,monospace;font-size:13px;" placeholder="return 'Hello, ' . get_bloginfo('name');"></textarea>
					</label>
				</p>
				<p style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-end;">
					<label><strong><?php esc_html_e( 'Runs as', 'aria' ); ?></strong><br />
						<select name="context">
							<option value="shortcode"><?php esc_html_e( 'Shortcode', 'aria' ); ?></option>
							<option value="hook"><?php esc_html_e( 'Hook', 'aria' ); ?></option>
							<option value="both"><?php esc_html_e( 'Both', 'aria' ); ?></option>
						</select>
					</label>
					<label class="elementor-mcp-sn-hookfield" style="display:none;"><strong><?php esc_html_e( 'Hook', 'aria' ); ?></strong><br />
						<input type="text" name="hook" class="regular-text" placeholder="wp_footer" />
					</label>
					<label class="elementor-mcp-sn-hookfield" style="display:none;"><strong><?php esc_html_e( 'Priority', 'aria' ); ?></strong><br />
						<input type="number" name="priority" value="10" style="width:80px;" />
					</label>
				</p>
				<p>
					<button type="submit" class="button button-primary elementor-mcp-sn-save"><?php esc_html_e( 'Save draft', 'aria' ); ?></button>
					<span class="elementor-mcp-sn-formmsg" style="margin-left:10px;"></span>
				</p>
				<div class="elementor-mcp-sn-findings"></div>
			</form>
		</details>

		<?php if ( empty( $aria_sn_list ) ) : ?>
			<p class="description"><?php esc_html_e( 'No snippets yet. Add one above, or ask your AI agent to draft one with the create-php-snippet tool.', 'aria' ); ?></p>
		<?php else : ?>
			<table class="widefat striped elementor-mcp-snippets-table" style="margin-top: 8px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Snippet', 'aria' ); ?></th>
						<th><?php esc_html_e( 'Runs', 'aria' ); ?></th>
						<th><?php esc_html_e( 'Status', 'aria' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'aria' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $aria_sn_list as $aria_s ) :
						$aria_sid    = (int) $aria_s['snippet_id'];
						$aria_sact   = ( 'active' === $aria_s['status'] );
						$aria_srec   = Aria_PHP_Snippet_Store::get( $aria_sid );
						$aria_scode  = is_array( $aria_srec ) ? (string) $aria_srec['code'] : '';
						$aria_sval   = is_array( $aria_srec ) && isset( $aria_srec['validation'] ) ? $aria_srec['validation'] : array( 'findings' => array() );
						$aria_swarn  = 0;
						foreach ( ( $aria_sval['findings'] ?? array() ) as $aria_f ) {
							if ( 'warning' === ( $aria_f['severity'] ?? '' ) ) {
								$aria_swarn++;
							}
						}
						?>
						<tr
							data-snippet-id="<?php echo esc_attr( (string) $aria_sid ); ?>"
							data-title="<?php echo esc_attr( $aria_s['title'] ); ?>"
							data-context="<?php echo esc_attr( $aria_s['context'] ); ?>"
							data-hook="<?php echo esc_attr( $aria_s['hook'] ); ?>"
							data-priority="<?php echo esc_attr( (string) $aria_s['priority'] ); ?>"
						>
							<td>
								<strong><?php echo esc_html( $aria_s['title'] ); ?></strong>
								<br /><code
									class="aria-copy-text"
									data-aria-copy-text="<?php echo esc_attr( $aria_s['shortcode'] ); ?>"
									data-aria-copied="<?php esc_attr_e( 'Copied!', 'aria' ); ?>"
									title="<?php esc_attr_e( 'Click to copy', 'aria' ); ?>"
									role="button"
									tabindex="0"
									style="font-size:11px;"
								><?php echo esc_html( $aria_s['shortcode'] ); ?></code>
								<?php if ( $aria_swarn > 0 ) : ?>
									<br /><span style="color:#996800;font-size:12px;">
										<?php
										printf(
											/* translators: %d: number of warnings */
											esc_html( _n( '%d validator warning, review the code', '%d validator warnings, review the code', $aria_swarn, 'aria' ) ),
											(int) $aria_swarn
										);
										?>
									</span>
								<?php endif; ?>
								<?php if ( ! empty( $aria_s['last_error'] ) ) : ?>
									<br /><span style="color:#b32d2e;font-size:12px;">
										<?php
										printf(
											/* translators: %s: error message */
											esc_html__( 'Auto-deactivated after an error: %s', 'aria' ),
											esc_html( $aria_s['last_error'] )
										);
										?>
									</span>
								<?php endif; ?>
							</td>
							<td>
								<?php echo esc_html( $aria_s['context'] ); ?>
								<?php if ( 'shortcode' !== $aria_s['context'] && '' !== $aria_s['hook'] ) : ?>
									<br /><code style="font-size:11px;"><?php echo esc_html( $aria_s['hook'] ); ?></code>
								<?php endif; ?>
							</td>
							<td>
								<span class="elementor-mcp-badge <?php echo esc_attr( $aria_sact ? 'elementor-mcp-badge--free' : '' ); ?>">
									<?php echo $aria_sact ? esc_html__( 'Active', 'aria' ) : esc_html__( 'Inactive', 'aria' ); ?>
								</span>
							</td>
							<td class="aria-sb-actions">
								<button type="button" class="button elementor-mcp-sn-toggle" data-status="<?php echo esc_attr( $aria_sact ? 'draft' : 'active' ); ?>">
									<span class="dashicons dashicons-<?php echo $aria_sact ? 'controls-pause' : 'controls-play'; ?>" aria-hidden="true"></span>
									<?php echo $aria_sact ? esc_html__( 'Deactivate', 'aria' ) : esc_html__( 'Activate', 'aria' ); ?>
								</button>
								<button type="button" class="button elementor-mcp-sn-edit"><span class="dashicons dashicons-edit" aria-hidden="true"></span><?php esc_html_e( 'Edit', 'aria' ); ?></button>
								<button type="button" class="button aria-sb-danger elementor-mcp-sn-delete"><span class="dashicons dashicons-trash" aria-hidden="true"></span><?php esc_html_e( 'Delete', 'aria' ); ?></button>
								<a class="button" href="<?php echo esc_url( Aria_Admin::sandbox_export_url( 'snippet', $aria_sid ) ); ?>">
									<span class="dashicons dashicons-download" aria-hidden="true"></span><?php esc_html_e( 'Export', 'aria' ); ?>
								</a>
								<?php
								// Cloud/marketplace button state machine. Pre-escaped markup.
								// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								echo Aria_Admin::render_sandbox_cloud_actions( 'snippet', $aria_sid );
								?>
								<button
									type="button"
									class="button"
									data-aria-code-view
									data-aria-code-title="<?php echo esc_attr( $aria_s['title'] ); ?>"
									data-aria-code-filename="snippet-<?php echo (int) $aria_sid; ?>.php"
								><span class="dashicons dashicons-editor-code" aria-hidden="true"></span><?php esc_html_e( 'View code', 'aria' ); ?></button>
								<pre class="aria-code-src elementor-mcp-sn-code" hidden><?php echo esc_html( $aria_scode ); ?></pre>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<script>
		( function () {
			var root = document.querySelector( '.elementor-mcp-php-snippets' );
			if ( ! root ) { return; }
			var nonce = root.getAttribute( 'data-nonce' ) || '';
			var ajaxUrl = window.ajaxurl || '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';

			function post( action, body ) {
				body.append( 'action', action );
				body.append( 'nonce', nonce );
				return fetch( ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) { return r.json(); } );
			}

			function renderFindings( box, validation ) {
				box.innerHTML = '';
				if ( ! validation || ! validation.findings || ! validation.findings.length ) { return; }
				var ul = document.createElement( 'ul' );
				ul.style.margin = '8px 0 0';
				validation.findings.forEach( function ( f ) {
					var li = document.createElement( 'li' );
					li.style.color = ( f.severity === 'critical' ) ? '#b32d2e' : '#996800';
					li.textContent = '[' + f.severity + '] ' + ( f.line ? 'line ' + f.line + ': ' : '' ) + f.message;
					ul.appendChild( li );
				} );
				box.appendChild( ul );
			}

			// Show/hide the hook fields based on context.
			var form = root.querySelector( '.elementor-mcp-sn-form' );
			function syncHookFields() {
				if ( ! form ) { return; }
				var ctx = form.querySelector( '[name="context"]' ).value;
				var show = ( ctx === 'hook' || ctx === 'both' );
				root.querySelectorAll( '.elementor-mcp-sn-hookfield' ).forEach( function ( el ) {
					el.style.display = show ? '' : 'none';
				} );
			}
			if ( form ) {
				form.querySelector( '[name="context"]' ).addEventListener( 'change', syncHookFields );
				syncHookFields();

				form.addEventListener( 'submit', function ( e ) {
					e.preventDefault();
					var btn = form.querySelector( '.elementor-mcp-sn-save' );
					var msg = form.querySelector( '.elementor-mcp-sn-formmsg' );
					var findings = form.querySelector( '.elementor-mcp-sn-findings' );
					findings.innerHTML = '';
					msg.textContent = '';
					btn.disabled = true;
					var b = new FormData( form );
					post( 'aria_save_php_snippet', b ).then( function ( res ) {
						btn.disabled = false;
						if ( res && res.success ) { window.location.reload(); return; }
						msg.style.color = '#b32d2e';
						msg.textContent = ( res && res.data && res.data.message ) || 'Failed.';
						if ( res && res.data && res.data.validation ) { renderFindings( findings, res.data.validation ); }
					} ).catch( function () { btn.disabled = false; msg.textContent = 'Request failed.'; } );
				} );
			}

			var table = root.querySelector( '.elementor-mcp-snippets-table' );
			if ( table ) {
				table.addEventListener( 'click', function ( e ) {
					var row = e.target.closest( 'tr[data-snippet-id]' );
					if ( ! row ) { return; }
					var id = row.getAttribute( 'data-snippet-id' );

					if ( e.target.classList.contains( 'elementor-mcp-sn-toggle' ) ) {
						var status = e.target.getAttribute( 'data-status' );
						if ( status === 'active' && ! confirm( '<?php echo esc_js( __( 'Activate this snippet? It will run real PHP on your site. Make sure you have read and trust the code.', 'aria' ) ); ?>' ) ) { return; }
						e.target.disabled = true;
						var tb = new FormData();
						tb.append( 'snippet_id', id );
						tb.append( 'status', status );
						post( 'aria_toggle_php_snippet', tb ).then( function ( res ) {
							if ( res && res.success ) { window.location.reload(); }
							else { e.target.disabled = false; alert( ( res && res.data && res.data.message ) || 'Failed.' ); }
						} ).catch( function () { e.target.disabled = false; } );
					}

					if ( e.target.classList.contains( 'elementor-mcp-sn-delete' ) ) {
						if ( ! confirm( '<?php echo esc_js( __( 'Delete this snippet permanently?', 'aria' ) ); ?>' ) ) { return; }
						e.target.disabled = true;
						var db = new FormData();
						db.append( 'snippet_id', id );
						post( 'aria_delete_php_snippet', db ).then( function ( res ) {
							if ( res && res.success ) { row.parentNode.removeChild( row ); }
							else { e.target.disabled = false; alert( ( res && res.data && res.data.message ) || 'Failed.' ); }
						} ).catch( function () { e.target.disabled = false; } );
					}

					if ( e.target.classList.contains( 'elementor-mcp-sn-edit' ) && form ) {
						var add = root.querySelector( '.elementor-mcp-sn-add' );
						if ( add ) { add.open = true; }
						form.querySelector( '[name="snippet_id"]' ).value = id;
						form.querySelector( '[name="title"]' ).value = row.getAttribute( 'data-title' ) || '';
						form.querySelector( '[name="context"]' ).value = row.getAttribute( 'data-context' ) || 'shortcode';
						form.querySelector( '[name="hook"]' ).value = row.getAttribute( 'data-hook' ) || '';
						form.querySelector( '[name="priority"]' ).value = row.getAttribute( 'data-priority' ) || '10';
						var pre = row.querySelector( '.elementor-mcp-sn-code' );
						form.querySelector( '[name="code"]' ).value = pre ? pre.textContent : '';
						syncHookFields();
						form.scrollIntoView( { behavior: 'smooth', block: 'center' } );
					}
				} );
			}
		} )();
		</script>

	<?php endif; ?>

</div>
