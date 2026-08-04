<?php
/**
 * Sandbox > Blocks view.
 *
 * Pro users: a table of AI-generated custom Gutenberg blocks with status,
 * last-error, view spec (block.json + render.php), activate/deactivate, and
 * delete. The blocks are created by AI agents through the MCP tools and live
 * in an isolated uploads sandbox — this screen is the human management /
 * kill-switch surface. Free users: upgrade CTA.
 *
 * Modeled on sandbox/widgets.php (same markup/JS pattern, widget → block).
 *
 * @package ELPHMCP
 * @since   3.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$elphmcp_bb_pro = class_exists( 'ELPHMCP_Block_Store' ) && ELPHMCP_Block_Store::user_has_access();
$elphmcp_bb_url = function_exists( 'elphmcp_upgrade_url' ) ? elphmcp_upgrade_url() : '#';

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice render after a redirect, no state change.
$elphmcp_bb_imported = isset( $_GET['imported'] ) ? sanitize_text_field( wp_unslash( $_GET['imported'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice render after a redirect, no state change.
$elphmcp_bb_import_error = isset( $_GET['import_error'] ) ? sanitize_text_field( wp_unslash( $_GET['import_error'] ) ) : '';
?>

<p class="elphmcp-sandbox-back">
	<a href="<?php echo esc_url( menu_page_url( 'elphmcp-widgets', false ) ); ?>" class="elementor-mcp-header-btn elementor-mcp-header-btn--secondary">
		<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
		<?php esc_html_e( 'Back to Sandbox', 'elphmcp' ); ?>
	</a>
</p>

<?php if ( '1' === $elphmcp_bb_imported ) : ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Bundle imported as a new draft block.', 'elphmcp' ); ?></p></div>
<?php elseif ( '' !== $elphmcp_bb_import_error ) : ?>
	<div class="notice notice-error is-dismissible"><p><?php echo esc_html( $elphmcp_bb_import_error ); ?></p></div>
<?php endif; ?>

<div class="elementor-mcp-widget-builder">

	<div class="elementor-mcp-pro-prompts">
		<div class="elementor-mcp-pro-prompts-header">
			<div class="elementor-mcp-pro-prompts-heading">
				<h2>
					<?php esc_html_e( 'Blocks', 'elphmcp' ); ?>
					<span class="elementor-mcp-badge elementor-mcp-badge--pro">PRO</span>
				</h2>
				<p class="description">
					<?php esc_html_e( 'Custom Gutenberg blocks your AI agent generated through the MCP tools, starting from a structured spec. Everything lives in an isolated sandbox under wp-content/elphmcp-sandbox, never in your theme, core, or other plugins. Active blocks appear in the block editor inserter under "ELPHMCP Custom".', 'elphmcp' ); ?>
				</p>
			</div>
		</div>

		<?php if ( ! $elphmcp_bb_pro ) : ?>

			<div class="elementor-mcp-pro-cta">
				<p>
					<?php esc_html_e( 'Custom Blocks is a Pro feature. Upgrade to let AI agents design and ship custom Gutenberg blocks in an isolated sandbox.', 'elphmcp' ); ?>
				</p>
				<a class="button button-primary" href="<?php echo esc_url( $elphmcp_bb_url ); ?>" target="_blank" rel="noopener">
					<?php esc_html_e( 'Upgrade to Pro', 'elphmcp' ); ?>
				</a>
			</div>

		<?php else : ?>

			<?php $elphmcp_bb_list = ELPHMCP_Block_Store::instance()->list_blocks( 'any' ); ?>

			<div class="notice notice-warning inline" style="margin: 12px 0;">
				<p>
					<strong><?php esc_html_e( 'Heads up:', 'elphmcp' ); ?></strong>
					<?php esc_html_e( 'These blocks are compiled by this plugin from an AI-supplied spec (the AI never writes raw PHP or JS). Output is escaped by control type. You can deactivate or delete any block here at any time.', 'elphmcp' ); ?>
				</p>
			</div>

			<details style="margin: 14px 0;">
				<summary style="cursor:pointer;font-weight:600;"><?php esc_html_e( '+ Import a bundle', 'elphmcp' ); ?></summary>
				<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 12px;">
					<?php wp_nonce_field( ELPHMCP_Admin::NONCE_SANDBOX_BUNDLE ); ?>
					<input type="hidden" name="action" value="<?php echo esc_attr( ELPHMCP_Admin::ACTION_IMPORT_ARTIFACT ); ?>" />
					<p>
						<input type="file" name="bundle" accept="application/json,.json" required />
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Import bundle', 'elphmcp' ); ?></button>
					</p>
					<p class="description"><?php esc_html_e( 'Import a .json bundle exported from another site (or from Export below). Imports always land as a new inactive draft.', 'elphmcp' ); ?></p>
				</form>
			</details>

			<?php if ( empty( $elphmcp_bb_list ) ) : ?>

				<p class="description" style="margin-top: 16px;">
					<?php esc_html_e( 'No custom blocks yet. Ask your AI agent to create one with the create-custom-block tool.', 'elphmcp' ); ?>
				</p>

			<?php else : ?>

				<table class="widefat striped elementor-mcp-blocks-table" data-nonce="<?php echo esc_attr( wp_create_nonce( 'elphmcp_blocks' ) ); ?>" style="margin-top: 16px;">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Block', 'elphmcp' ); ?></th>
							<th><?php esc_html_e( 'Machine name', 'elphmcp' ); ?></th>
							<th><?php esc_html_e( 'Status', 'elphmcp' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'elphmcp' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $elphmcp_bb_list as $elphmcp_b ) :
							$elphmcp_bid    = (int) $elphmcp_b['block_id'];
							$elphmcp_active = ( 'active' === $elphmcp_b['status'] );
							$elphmcp_bcode  = "// block.json\n" . ELPHMCP_Block_Store::instance()->get_asset( $elphmcp_bid, 'block.json' )
								. "\n\n// render.php\n" . ELPHMCP_Block_Store::instance()->get_asset( $elphmcp_bid, 'render.php' );
							?>
							<tr data-block-id="<?php echo esc_attr( (string) $elphmcp_bid ); ?>">
								<td>
									<strong><?php echo esc_html( $elphmcp_b['title'] ); ?></strong>
									<?php if ( ! empty( $elphmcp_b['last_error'] ) ) : ?>
										<br /><span style="color:#b32d2e;font-size:12px;">
											<?php
											printf(
												/* translators: %s: error message */
												esc_html__( 'Auto-deactivated after an error: %s', 'elphmcp' ),
												esc_html( $elphmcp_b['last_error'] )
											);
											?>
										</span>
									<?php endif; ?>
								</td>
								<td><code><?php echo esc_html( $elphmcp_b['block_name'] ); ?></code></td>
								<td>
									<span class="elementor-mcp-badge <?php echo esc_attr( $elphmcp_active ? 'elementor-mcp-badge--pro' : '' ); ?>">
										<?php echo $elphmcp_active ? esc_html__( 'Active', 'elphmcp' ) : esc_html__( 'Inactive', 'elphmcp' ); ?>
									</span>
								</td>
								<td class="elphmcp-sb-actions">
									<button type="button" class="button elementor-mcp-wb-toggle" data-status="<?php echo esc_attr( $elphmcp_active ? 'draft' : 'active' ); ?>">
										<span class="dashicons dashicons-<?php echo $elphmcp_active ? 'controls-pause' : 'controls-play'; ?>" aria-hidden="true"></span>
										<?php echo $elphmcp_active ? esc_html__( 'Deactivate', 'elphmcp' ) : esc_html__( 'Activate', 'elphmcp' ); ?>
									</button>
									<button type="button" class="button elphmcp-sb-danger elementor-mcp-wb-delete">
										<span class="dashicons dashicons-trash" aria-hidden="true"></span><?php esc_html_e( 'Delete', 'elphmcp' ); ?>
									</button>
									<a class="button" href="<?php echo esc_url( ELPHMCP_Admin::sandbox_export_url( 'block', $elphmcp_bid ) ); ?>">
										<span class="dashicons dashicons-download" aria-hidden="true"></span><?php esc_html_e( 'Export', 'elphmcp' ); ?>
									</a>
									<?php
									// Cloud/marketplace button state machine. Pre-escaped markup.
									// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
									echo ELPHMCP_Admin::render_sandbox_cloud_actions( 'block', $elphmcp_bid );
									?>
									<button
										type="button"
										class="button"
										data-elphmcp-code-view
										data-elphmcp-code-title="<?php echo esc_attr( $elphmcp_b['title'] ); ?>"
										data-elphmcp-code-filename="<?php echo esc_attr( $elphmcp_b['block_name'] ); ?>.php"
									><span class="dashicons dashicons-editor-code" aria-hidden="true"></span><?php esc_html_e( 'View code', 'elphmcp' ); ?></button>
									<pre class="elphmcp-code-src" hidden><?php echo esc_html( $elphmcp_bcode ); ?></pre>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<script>
				( function () {
					var table = document.querySelector( '.elementor-mcp-blocks-table' );
					if ( ! table ) { return; }
					var nonce = table.getAttribute( 'data-nonce' ) || '';
					var ajaxUrl = window.ajaxurl || '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';

					function post( action, body ) {
						body.append( 'action', action );
						body.append( 'nonce', nonce );
						return fetch( ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) { return r.json(); } );
					}

					table.addEventListener( 'click', function ( e ) {
						var row = e.target.closest( 'tr[data-block-id]' );
						if ( ! row ) { return; }
						var id = row.getAttribute( 'data-block-id' );

						if ( e.target.classList.contains( 'elementor-mcp-wb-toggle' ) ) {
							e.target.disabled = true;
							var b = new FormData();
							b.append( 'block_id', id );
							b.append( 'status', e.target.getAttribute( 'data-status' ) );
							post( 'elphmcp_toggle_block', b ).then( function ( res ) {
								if ( res && res.success ) { window.location.reload(); }
								else { e.target.disabled = false; alert( ( res && res.data && res.data.message ) || 'Failed.' ); }
							} ).catch( function () { e.target.disabled = false; } );
						}

						if ( e.target.classList.contains( 'elementor-mcp-wb-delete' ) ) {
							/* global confirm */
							if ( ! confirm( '<?php echo esc_js( __( 'Delete this block permanently? Pages using it will lose it.', 'elphmcp' ) ); ?>' ) ) { return; }
							e.target.disabled = true;
							var d = new FormData();
							d.append( 'block_id', id );
							post( 'elphmcp_delete_block', d ).then( function ( res ) {
								if ( res && res.success ) { row.parentNode.removeChild( row ); }
								else { e.target.disabled = false; alert( ( res && res.data && res.data.message ) || 'Failed.' ); }
							} ).catch( function () { e.target.disabled = false; } );
						}
						// Cloud/marketplace actions handled by shared sandbox-cloud.js.
					} );
				} )();
				</script>

			<?php endif; ?>

		<?php endif; ?>

	</div>

</div>
