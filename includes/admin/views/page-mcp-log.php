<?php
/**
 * MCP Log tab — recent MCP requests (tool, status, duration) so failures can be
 * matched to server-side outcomes. Bug report Issue 5.
 *
 * @package ELPHMCP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ELPHMCP_DIR . 'includes/class-mcp-request-log.php';

// Handle "Clear log" (self-POST, nonce + capability gated).
if ( isset( $_POST['elphmcp_mcp_log_clear'] ) && current_user_can( 'manage_options' )
	&& isset( $_POST['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'elphmcp_mcp_log_clear' ) ) {
	ELPHMCP_MCP_Request_Log::clear();
	echo '<div class="notice notice-success inline"><p>' . esc_html__( 'MCP log cleared.', 'elphmcp' ) . '</p></div>';
}

$elphmcp_log   = array_reverse( ELPHMCP_MCP_Request_Log::all() ); // newest first.
$elphmcp_debug = ELPHMCP_MCP_Request_Log::debug_enabled();
?>
<div class="elementor-mcp-section">
	<h2><?php esc_html_e( 'Call log', 'elphmcp' ); ?></h2>
	<p class="elementor-mcp-activate-note">
		<?php esc_html_e( 'The last 100 MCP requests to this site, with tool, result status and duration — use this to match a connector failure to a server-side outcome.', 'elphmcp' ); ?>
		<?php if ( ! $elphmcp_debug ) : ?>
			<br><?php esc_html_e( 'Enable WP_DEBUG to also record the underlying error message for failed requests.', 'elphmcp' ); ?>
		<?php endif; ?>
	</p>

	<?php if ( empty( $elphmcp_log ) ) : ?>
		<div class="notice notice-info inline"><p><?php esc_html_e( 'No MCP requests recorded yet.', 'elphmcp' ); ?></p></div>
	<?php else : ?>
		<form method="post" style="margin:10px 0;">
			<?php wp_nonce_field( 'elphmcp_mcp_log_clear' ); ?>
			<button type="submit" name="elphmcp_mcp_log_clear" value="1" class="button"><?php esc_html_e( 'Clear log', 'elphmcp' ); ?></button>
		</form>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'When (UTC)', 'elphmcp' ); ?></th>
					<th><?php esc_html_e( 'Tool', 'elphmcp' ); ?></th>
					<th><?php esc_html_e( 'Status', 'elphmcp' ); ?></th>
					<th><?php esc_html_e( 'Duration', 'elphmcp' ); ?></th>
					<th><?php esc_html_e( 'Request ID', 'elphmcp' ); ?></th>
					<?php if ( $elphmcp_debug ) : ?><th><?php esc_html_e( 'Error', 'elphmcp' ); ?></th><?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $elphmcp_log as $elphmcp_row ) : ?>
					<?php $elphmcp_status = (string) ( $elphmcp_row['status'] ?? '' ); ?>
					<tr>
						<td><?php echo esc_html( gmdate( 'Y-m-d H:i:s', (int) ( $elphmcp_row['ts'] ?? 0 ) ) ); ?></td>
						<td><code><?php echo esc_html( (string) ( $elphmcp_row['tool'] ?? '' ) ); ?></code></td>
						<td>
							<span style="<?php echo ( 'error' === $elphmcp_status || ( is_numeric( $elphmcp_status ) && (int) $elphmcp_status >= 400 ) ) ? 'color:#b32d2e;font-weight:600' : 'color:#1a7f4b'; ?>">
								<?php echo esc_html( $elphmcp_status ); ?>
							</span>
						</td>
						<td><?php echo esc_html( (int) ( $elphmcp_row['ms'] ?? 0 ) ); ?> ms</td>
						<td><code style="font-size:11px;"><?php echo esc_html( (string) ( $elphmcp_row['req_id'] ?? '' ) ); ?></code></td>
						<?php if ( $elphmcp_debug ) : ?>
							<td style="max-width:340px;word-break:break-word;font-size:12px;color:#b32d2e;"><?php echo esc_html( (string) ( $elphmcp_row['error'] ?? '' ) ); ?></td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
