<?php
/**
 * Memory tab: manage agent memory entries, trust gate approvals, and memory options.
 *
 * @package ELPHMCP
 * @since   3.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$store = ELPHMCP_Memory_Store::instance();

// Fetch entries.
$all_guidance = $store->get_guidance(
	array(
		'post_status' => array( 'publish', 'pending', 'draft' ),
		'meta_query'  => array(
			array(
				'key'     => '_elphmcp_memory_type',
				'value'   => 'session',
				'compare' => '!=',
			),
		),
	)
);

$sessions = $store->get_guidance(
	array(
		'post_status' => 'publish',
		'meta_key'    => '_elphmcp_memory_type',
		'meta_value'  => 'session',
	)
);

// Settings.
$auto_summarize  = get_option( 'elphmcp_memory_auto_summarize', '1' ) === '1';
$require_approval = get_option( 'elphmcp_memory_require_approval', '1' ) === '1';
$session_cap     = (int) get_option( 'elphmcp_memory_sessions', ELPHMCP_Memory_Summarizer::DEFAULT_CAP );
$nonce           = wp_create_nonce( 'elphmcp_memory' );
?>

<div class="elementor-mcp-memory-wrap elementor-mcp-section">
	<h2><?php esc_html_e( 'Agent Project Memory', 'elphmcp' ); ?></h2>
	<p class="description">
		<?php esc_html_e( 'Project Memory allows connected AI agents to retain site context across sessions. Rules, guardrails, facts, and conventions proposed by agents or created by admins are managed here.', 'elphmcp' ); ?>
	</p>

	<div class="elementor-mcp-memory-tabs-container" style="margin-top: 20px;">
		<!-- Guidance Memory List -->
		<div class="elementor-mcp-memory-section" style="margin-bottom: 30px;">
			<h3><?php esc_html_e( 'Memory Guidelines & Rules', 'elphmcp' ); ?></h3>
			<table class="widefat striped" style="margin-bottom: 20px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Type', 'elphmcp' ); ?></th>
						<th><?php esc_html_e( 'Guideline / Fact / Rule', 'elphmcp' ); ?></th>
						<th><?php esc_html_e( 'Source', 'elphmcp' ); ?></th>
						<th><?php esc_html_e( 'Status', 'elphmcp' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'elphmcp' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $all_guidance ) ) : ?>
						<tr>
							<td colspan="5"><?php esc_html_e( 'No guidelines found.', 'elphmcp' ); ?></td>
						</tr>
					<?php else : ?>
						<?php foreach ( $all_guidance as $g ) : ?>
							<?php
							$type   = get_post_meta( $g->ID, '_elphmcp_memory_type', true ) ?: 'guidance';
							$source = get_post_meta( $g->ID, '_elphmcp_memory_source', true ) ?: 'admin';
							?>
							<tr id="memory-row-<?php echo esc_attr( (string) $g->ID ); ?>">
								<td><span class="badge"><?php echo esc_html( strtoupper( (string) $type ) ); ?></span></td>
								<td><?php echo esc_html( $g->post_content ); ?></td>
								<td><?php echo esc_html( ucfirst( (string) $source ) ); ?></td>
								<td>
									<span class="status-badge status-<?php echo esc_attr( $g->post_status ); ?>">
										<?php echo esc_html( ucfirst( $g->post_status ) ); ?>
									</span>
								</td>
								<td>
									<?php if ( 'pending' === $g->post_status ) : ?>
										<button class="button button-primary memory-status-btn" data-id="<?php echo esc_attr( (string) $g->ID ); ?>" data-status="publish"><?php esc_html_e( 'Approve', 'elphmcp' ); ?></button>
										<button class="button memory-status-btn" data-id="<?php echo esc_attr( (string) $g->ID ); ?>" data-status="draft"><?php esc_html_e( 'Reject', 'elphmcp' ); ?></button>
									<?php elseif ( 'publish' === $g->post_status ) : ?>
										<button class="button memory-status-btn" data-id="<?php echo esc_attr( (string) $g->ID ); ?>" data-status="pending"><?php esc_html_e( 'Revoke', 'elphmcp' ); ?></button>
									<?php else : ?>
										<button class="button memory-status-btn" data-id="<?php echo esc_attr( (string) $g->ID ); ?>" data-status="publish"><?php esc_html_e( 'Re-approve', 'elphmcp' ); ?></button>
									<?php endif; ?>
									<button class="button button-link-delete memory-status-btn" data-id="<?php echo esc_attr( (string) $g->ID ); ?>" data-status="trash"><?php esc_html_e( 'Delete', 'elphmcp' ); ?></button>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>

		<!-- Add Guidance Form -->
		<div class="elementor-mcp-memory-section" style="margin-bottom: 30px; background: #fafafa; padding: 15px; border: 1px solid #ccd0d4;">
			<h3><?php esc_html_e( 'Add Memory Entry', 'elphmcp' ); ?></h3>
			<form id="elphmcp-add-guidance-form">
				<table class="form-table">
					<tr>
						<th><label for="guidance-type"><?php esc_html_e( 'Type', 'elphmcp' ); ?></label></th>
						<td>
							<select id="guidance-type" name="type">
								<?php foreach ( ELPHMCP_Memory_Store::TYPES as $t ) : ?>
									<?php if ( 'session' !== $t ) : ?>
										<option value="<?php echo esc_attr( $t ); ?>"><?php echo esc_html( ucfirst( $t ) ); ?></option>
									<?php endif; ?>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th><label for="guidance-body"><?php esc_html_e( 'Memory Content', 'elphmcp' ); ?></label></th>
						<td>
							<textarea id="guidance-body" name="body" rows="4" class="large-text" required></textarea>
						</td>
					</tr>
				</table>
				<p class="submit">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Add Entry', 'elphmcp' ); ?></button>
				</p>
			</form>
		</div>

		<!-- Settings Form -->
		<div class="elementor-mcp-memory-section">
			<h3><?php esc_html_e( 'Memory Settings', 'elphmcp' ); ?></h3>
			<form id="elphmcp-memory-settings-form">
				<table class="form-table">
					<tr>
						<th><?php esc_html_e( 'Options', 'elphmcp' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="require_approval" value="1" <?php checked( $require_approval ); ?> />
								<strong><?php esc_html_e( 'Require approval for agent-proposed memory entries', 'elphmcp' ); ?></strong>
							</label>
							<br/><br/>
							<label>
								<input type="checkbox" name="auto_summarize" value="1" <?php checked( $auto_summarize ); ?> />
								<strong><?php esc_html_e( 'Auto-summarize sessions at rollup interval', 'elphmcp' ); ?></strong>
							</label>
						</td>
					</tr>
					<tr>
						<th><label for="session_cap"><?php esc_html_e( 'Max Session Summaries', 'elphmcp' ); ?></label></th>
						<td>
							<input type="number" id="session_cap" name="session_cap" value="<?php echo esc_attr( (string) $session_cap ); ?>" min="5" max="200" />
							<p class="description"><?php esc_html_e( 'Maximum number of session summaries to keep before evicting the oldest logs.', 'elphmcp' ); ?></p>
						</td>
					</tr>
				</table>
				<p class="submit">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Settings', 'elphmcp' ); ?></button>
				</p>
			</form>
		</div>
	</div>
</div>

<script>
jQuery(document).ready(function($) {
	const nonce = '<?php echo esc_js( $nonce ); ?>';

	// Handle status changes (Approve / Reject / Revoke / Delete)
	$('.memory-status-btn').on('click', function(e) {
		e.preventDefault();
		const btn = $(this);
		const id = btn.data('id');
		const status = btn.data('status');

		if ('trash' === status && !confirm('<?php echo esc_js( __( 'Are you sure you want to delete this memory entry?', 'elphmcp' ) ); ?>')) {
			return;
		}

		$.ajax({
			url: ajaxurl,
			method: 'POST',
			data: {
				action: 'elphmcp_memory_set_status',
				nonce: nonce,
				id: id,
				status: status
			},
			success: function(response) {
				if (response.success) {
					if ('trash' === status) {
						$(`#memory-row-${id}`).fadeOut(300, function() { $(this).remove(); });
					} else {
						window.location.reload();
					}
				} else {
					alert(response.data.message || 'Error updating entry.');
				}
			},
			error: function() {
				alert('AJAX request failed.');
			}
		});
	});

	// Handle add guidance submission
	$('#elphmcp-add-guidance-form').on('submit', function(e) {
		e.preventDefault();
		const type = $('#guidance-type').val();
		const body = $('#guidance-body').val();

		$.ajax({
			url: ajaxurl,
			method: 'POST',
			data: {
				action: 'elphmcp_memory_save_guidance',
				nonce: nonce,
				type: type,
				body: body
			},
			success: function(response) {
				if (response.success) {
					window.location.reload();
				} else {
					alert(response.data.message || 'Error saving guidance.');
				}
			},
			error: function() {
				alert('AJAX request failed.');
			}
		});
	});

	// Handle settings submission
	$('#elphmcp-memory-settings-form').on('submit', function(e) {
		e.preventDefault();
		const requireApproval = $('input[name="require_approval"]').is(':checked') ? '1' : '0';
		const autoSummarize = $('input[name="auto_summarize"]').is(':checked') ? '1' : '0';
		const sessionCap = $('#session_cap').val();

		$.ajax({
			url: ajaxurl,
			method: 'POST',
			data: {
				action: 'elphmcp_memory_save_settings',
				nonce: nonce,
				require_approval: requireApproval,
				auto_summarize: autoSummarize,
				session_cap: sessionCap
			},
			success: function(response) {
				if (response.success) {
					alert('<?php echo esc_js( __( 'Settings saved successfully.', 'elphmcp' ) ); ?>');
					window.location.reload();
				} else {
					alert(response.data.message || 'Error saving settings.');
				}
			},
			error: function() {
				alert('AJAX request failed.');
			}
		});
	});
});
</script>
