<?php
/**
 * History tab — the AI-safe change ledger with one-click rollback.
 *
 * Surfaces ELPHMCP_Change_Log entries (Elementor edits, filesystem writes,
 * database writes) to a human administrator, with a rollback action per
 * reversible entry. Included from ELPHMCP_Admin::render_page().
 *
 * @package ELPHMCP
 * @since   3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$elphmcp_entries = class_exists( 'ELPHMCP_Change_Log' ) ? array_reverse( ELPHMCP_Change_Log::all() ) : array();

// Domain filter.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view filter.
$elphmcp_domain = isset( $_GET['domain'] ) ? sanitize_key( wp_unslash( $_GET['domain'] ) ) : '';
if ( '' !== $elphmcp_domain ) {
	$elphmcp_entries = array_values( array_filter( $elphmcp_entries, static function ( $e ) use ( $elphmcp_domain ) {
		return ( $e['domain'] ?? '' ) === $elphmcp_domain;
	} ) );
}

$elphmcp_domain_labels = array(
	'elementor'  => __( 'Elementor', 'elphmcp' ),
	'filesystem' => __( 'Filesystem', 'elphmcp' ),
	'database'   => __( 'Database', 'elphmcp' ),
);

// Result notice after a rollback.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only notice.
$elphmcp_rb = isset( $_GET['rollback'] ) ? sanitize_key( wp_unslash( $_GET['rollback'] ) ) : '';
// Result notices after a delete / clear-all.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only notice.
$elphmcp_del = isset( $_GET['deleted'] ) ? sanitize_key( wp_unslash( $_GET['deleted'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only notice.
$elphmcp_cleared = isset( $_GET['cleared'] ) ? absint( wp_unslash( $_GET['cleared'] ) ) : -1;
?>

<div class="elphmcp-history">
	<?php if ( 'ok' === $elphmcp_rb ) : ?>
		<div class="notice notice-success is-dismissible"><p><strong><?php esc_html_e( 'Change rolled back.', 'elphmcp' ); ?></strong></p></div>
	<?php elseif ( 'error' === $elphmcp_rb ) : ?>
		<div class="notice notice-error is-dismissible"><p><strong><?php esc_html_e( 'Rollback failed.', 'elphmcp' ); ?></strong>
		<?php
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only message text.
		echo isset( $_GET['msg'] ) ? ' ' . esc_html( sanitize_text_field( wp_unslash( $_GET['msg'] ) ) ) : '';
		?>
		</p></div>
	<?php endif; ?>

	<?php if ( '1' === $elphmcp_del ) : ?>
		<div class="notice notice-success is-dismissible"><p><strong><?php esc_html_e( 'History entry deleted.', 'elphmcp' ); ?></strong></p></div>
	<?php elseif ( '0' === $elphmcp_del ) : ?>
		<div class="notice notice-error is-dismissible"><p><strong><?php esc_html_e( 'That history entry no longer exists.', 'elphmcp' ); ?></strong></p></div>
	<?php endif; ?>

	<?php if ( $elphmcp_cleared > -1 ) : ?>
		<div class="notice notice-success is-dismissible"><p><strong>
			<?php
			printf(
				/* translators: %s: number of history entries removed */
				esc_html( _n( 'Cleared %s history entry.', 'Cleared %s history entries.', $elphmcp_cleared, 'elphmcp' ) ),
				esc_html( number_format_i18n( $elphmcp_cleared ) )
			);
			?>
		</strong></p></div>
	<?php endif; ?>

	<div class="elphmcp-history__head">
		<div>
			<h2 class="elphmcp-history__title"><?php esc_html_e( 'Change history', 'elphmcp' ); ?></h2>
			<p class="elphmcp-history__intro">
				<?php esc_html_e( 'Every AI-made change to Elementor pages, files, and the database is recorded here. Reversible changes can be rolled back with one click.', 'elphmcp' ); ?>
			</p>
			<?php if ( ! empty( $elphmcp_entries ) ) : ?>
				<p class="elphmcp-history__clear-wrap">
					<a class="button button-link-delete elphmcp-history__clear"
						href="<?php echo esc_url( ELPHMCP_Admin::clear_changes_url() ); ?>"
						onclick="return confirm('<?php echo esc_js( __( 'Clear the entire change history? This cannot be undone, and any entries that could still be rolled back will lose that ability.', 'elphmcp' ) ); ?>');">
						<span class="dashicons dashicons-trash" aria-hidden="true"></span>
						<?php esc_html_e( 'Clear all', 'elphmcp' ); ?>
					</a>
				</p>
			<?php endif; ?>
		</div>
		<ul class="elphmcp-history__filters">
			<li<?php echo '' === $elphmcp_domain ? ' class="is-active"' : ''; ?>><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . ELPHMCP_Admin::PAGE_SLUG . '-history' ) ); ?>"><?php esc_html_e( 'All', 'elphmcp' ); ?></a></li>
			<?php foreach ( $elphmcp_domain_labels as $elphmcp_dk => $elphmcp_dl ) : ?>
				<li<?php echo $elphmcp_domain === $elphmcp_dk ? ' class="is-active"' : ''; ?>><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . ELPHMCP_Admin::PAGE_SLUG . '-history&domain=' . $elphmcp_dk ) ); ?>"><?php echo esc_html( $elphmcp_dl ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div>

	<?php if ( empty( $elphmcp_entries ) ) : ?>
		<div class="elphmcp-history__empty">
			<span class="dashicons dashicons-undo" aria-hidden="true"></span>
			<p><?php esc_html_e( 'No changes recorded yet. As soon as a connected AI edits a page, writes a file, or changes the database, it will appear here, ready to roll back.', 'elphmcp' ); ?></p>
		</div>
	<?php else : ?>
		<table class="widefat striped elphmcp-history__table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'When', 'elphmcp' ); ?></th>
					<th><?php esc_html_e( 'Who', 'elphmcp' ); ?></th>
					<th><?php esc_html_e( 'Type', 'elphmcp' ); ?></th>
					<th><?php esc_html_e( 'Change', 'elphmcp' ); ?></th>
					<th><?php esc_html_e( 'Target', 'elphmcp' ); ?></th>
					<th class="elphmcp-history__actions-col"><?php esc_html_e( 'Action', 'elphmcp' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $elphmcp_entries as $elphmcp_e ) : ?>
					<?php
					$elphmcp_id         = (string) ( $elphmcp_e['id'] ?? '' );
					$elphmcp_ts         = (int) ( $elphmcp_e['ts'] ?? 0 );
					$elphmcp_reversible = ! empty( $elphmcp_e['rollback'] ) && empty( $elphmcp_e['rolled_back'] );
					$elphmcp_dk         = (string) ( $elphmcp_e['domain'] ?? '' );
					?>
					<tr>
						<td>
							<?php echo esc_html( $elphmcp_ts ? date_i18n( 'Y-m-d H:i', $elphmcp_ts ) : ', ' ); ?>
							<?php if ( $elphmcp_ts ) : ?>
								<span class="elphmcp-history__ago"><?php echo esc_html( sprintf( /* translators: %s: human time diff */ __( '%s ago', 'elphmcp' ), human_time_diff( $elphmcp_ts ) ) ); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( (string) ( $elphmcp_e['user_login'] ?? '' ) ); ?></td>
						<td><span class="elphmcp-history__badge elphmcp-history__badge--<?php echo esc_attr( $elphmcp_dk ); ?>"><?php echo esc_html( $elphmcp_domain_labels[ $elphmcp_dk ] ?? $elphmcp_dk ); ?></span></td>
						<td>
							<strong><?php echo esc_html( (string) ( $elphmcp_e['action'] ?? '' ) ); ?></strong><br />
							<span class="elphmcp-history__summary"><?php echo esc_html( (string) ( $elphmcp_e['summary'] ?? '' ) ); ?></span>
							<?php
							// Verdict from automatic visual verification, when it ran.
							$elphmcp_v = ( isset( $elphmcp_e['visual'] ) && is_array( $elphmcp_e['visual'] ) ) ? $elphmcp_e['visual'] : null;
							if ( $elphmcp_v && 'verified' === ( $elphmcp_v['status'] ?? '' ) ) :
								$elphmcp_v_pct   = (float) ( $elphmcp_v['max_difference_percent'] ?? 0 );
								$elphmcp_v_high  = (array) ( $elphmcp_v['high_severity_issues'] ?? array() );
								$elphmcp_v_where = '';
								if ( ! empty( $elphmcp_v['changed_regions'][0]['approx_position'] ) ) {
									$elphmcp_v_where = (string) $elphmcp_v['changed_regions'][0]['approx_position'];
								}
								$elphmcp_v_state = $elphmcp_v_high ? 'bad' : ( $elphmcp_v_pct < 0.1 ? 'none' : 'ok' );
								?>
								<span class="elphmcp-history__visual is-<?php echo esc_attr( $elphmcp_v_state ); ?>">
									<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
									<?php if ( $elphmcp_v_high ) : ?>
										<?php
										printf(
											/* translators: %d: number of high-severity layout problems found. */
											esc_html( _n( '%d layout problem after this edit', '%d layout problems after this edit', count( $elphmcp_v_high ), 'elphmcp' ) ),
											count( $elphmcp_v_high )
										);
										?>
									<?php elseif ( 'none' === $elphmcp_v_state ) : ?>
										<?php esc_html_e( 'Verified: the page looks unchanged', 'elphmcp' ); ?>
									<?php else : ?>
										<?php
										printf(
											/* translators: 1: percentage of the page that changed, 2: rough position such as " (top center)". */
											esc_html__( 'Verified: %1$s%% of the page changed%2$s', 'elphmcp' ),
											esc_html( number_format_i18n( $elphmcp_v_pct, 1 ) ),
											'' !== $elphmcp_v_where ? esc_html( ' (' . $elphmcp_v_where . ')' ) : ''
										);
										?>
									<?php endif; ?>
								</span>
							<?php elseif ( $elphmcp_v && 'unavailable' === ( $elphmcp_v['status'] ?? '' ) ) : ?>
								<span class="elphmcp-history__visual is-blocked">
									<span class="dashicons dashicons-hidden" aria-hidden="true"></span>
									<?php echo esc_html( (string) ( $elphmcp_v['reason'] ?? '' ) ); ?>
								</span>
							<?php endif; ?>
						</td>
						<td class="elphmcp-history__target"><?php echo esc_html( (string) ( $elphmcp_e['target'] ?? '' ) ); ?></td>
						<td class="elphmcp-history__actions-col">
							<?php if ( ! empty( $elphmcp_e['rolled_back'] ) ) : ?>
								<span class="elphmcp-history__state elphmcp-history__state--done"><?php esc_html_e( 'Rolled back', 'elphmcp' ); ?></span>
							<?php elseif ( $elphmcp_reversible ) : ?>
								<a class="button button-secondary elphmcp-history__rollback"
									href="<?php echo esc_url( ELPHMCP_Admin::rollback_change_url( $elphmcp_id ) ); ?>"
									onclick="return confirm('<?php echo esc_js( __( 'Roll this change back? This restores the previous state.', 'elphmcp' ) ); ?>');">
									<span class="dashicons dashicons-undo" aria-hidden="true"></span>
									<?php esc_html_e( 'Roll back', 'elphmcp' ); ?>
								</a>
							<?php else : ?>
								<span class="elphmcp-history__state">, </span>
							<?php endif; ?>
							<a class="elphmcp-history__delete"
								href="<?php echo esc_url( ELPHMCP_Admin::delete_change_url( $elphmcp_id ) ); ?>"
								aria-label="<?php esc_attr_e( 'Delete this history entry', 'elphmcp' ); ?>"
								onclick="return confirm('<?php echo esc_js(
									$elphmcp_reversible
										? __( 'Delete this entry? It can still be rolled back, deleting it discards that ability permanently.', 'elphmcp' )
										: __( 'Delete this history entry? This cannot be undone.', 'elphmcp' )
								); ?>');">
								<span class="dashicons dashicons-trash" aria-hidden="true"></span>
								<span class="screen-reader-text"><?php esc_html_e( 'Delete', 'elphmcp' ); ?></span>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="elphmcp-history__note"><?php esc_html_e( 'The ledger keeps the most recent changes (older entries age out). Rolling a change back records its own entry.', 'elphmcp' ); ?></p>
	<?php endif; ?>
</div>
