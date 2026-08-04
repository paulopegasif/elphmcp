<?php
/**
 * History tab — the AI-safe change ledger with one-click rollback.
 *
 * Surfaces Aria_Change_Log entries (Elementor edits, filesystem writes,
 * database writes) to a human administrator, with a rollback action per
 * reversible entry. Included from Aria_Admin::render_page().
 *
 * @package Aria
 * @since   3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$aria_entries = class_exists( 'Aria_Change_Log' ) ? array_reverse( Aria_Change_Log::all() ) : array();

// Domain filter.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view filter.
$aria_domain = isset( $_GET['domain'] ) ? sanitize_key( wp_unslash( $_GET['domain'] ) ) : '';
if ( '' !== $aria_domain ) {
	$aria_entries = array_values( array_filter( $aria_entries, static function ( $e ) use ( $aria_domain ) {
		return ( $e['domain'] ?? '' ) === $aria_domain;
	} ) );
}

$aria_domain_labels = array(
	'elementor'  => __( 'Elementor', 'aria' ),
	'filesystem' => __( 'Filesystem', 'aria' ),
	'database'   => __( 'Database', 'aria' ),
);

// Result notice after a rollback.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only notice.
$aria_rb = isset( $_GET['rollback'] ) ? sanitize_key( wp_unslash( $_GET['rollback'] ) ) : '';
// Result notices after a delete / clear-all.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only notice.
$aria_del = isset( $_GET['deleted'] ) ? sanitize_key( wp_unslash( $_GET['deleted'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only notice.
$aria_cleared = isset( $_GET['cleared'] ) ? absint( wp_unslash( $_GET['cleared'] ) ) : -1;
?>

<div class="aria-history">
	<?php if ( 'ok' === $aria_rb ) : ?>
		<div class="notice notice-success is-dismissible"><p><strong><?php esc_html_e( 'Change rolled back.', 'aria' ); ?></strong></p></div>
	<?php elseif ( 'error' === $aria_rb ) : ?>
		<div class="notice notice-error is-dismissible"><p><strong><?php esc_html_e( 'Rollback failed.', 'aria' ); ?></strong>
		<?php
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only message text.
		echo isset( $_GET['msg'] ) ? ' ' . esc_html( sanitize_text_field( wp_unslash( $_GET['msg'] ) ) ) : '';
		?>
		</p></div>
	<?php endif; ?>

	<?php if ( '1' === $aria_del ) : ?>
		<div class="notice notice-success is-dismissible"><p><strong><?php esc_html_e( 'History entry deleted.', 'aria' ); ?></strong></p></div>
	<?php elseif ( '0' === $aria_del ) : ?>
		<div class="notice notice-error is-dismissible"><p><strong><?php esc_html_e( 'That history entry no longer exists.', 'aria' ); ?></strong></p></div>
	<?php endif; ?>

	<?php if ( $aria_cleared > -1 ) : ?>
		<div class="notice notice-success is-dismissible"><p><strong>
			<?php
			printf(
				/* translators: %s: number of history entries removed */
				esc_html( _n( 'Cleared %s history entry.', 'Cleared %s history entries.', $aria_cleared, 'aria' ) ),
				esc_html( number_format_i18n( $aria_cleared ) )
			);
			?>
		</strong></p></div>
	<?php endif; ?>

	<div class="aria-history__head">
		<div>
			<h2 class="aria-history__title"><?php esc_html_e( 'Change history', 'aria' ); ?></h2>
			<p class="aria-history__intro">
				<?php esc_html_e( 'Every AI-made change to Elementor pages, files, and the database is recorded here. Reversible changes can be rolled back with one click.', 'aria' ); ?>
			</p>
			<?php if ( ! empty( $aria_entries ) ) : ?>
				<p class="aria-history__clear-wrap">
					<a class="button button-link-delete aria-history__clear"
						href="<?php echo esc_url( Aria_Admin::clear_changes_url() ); ?>"
						onclick="return confirm('<?php echo esc_js( __( 'Clear the entire change history? This cannot be undone, and any entries that could still be rolled back will lose that ability.', 'aria' ) ); ?>');">
						<span class="dashicons dashicons-trash" aria-hidden="true"></span>
						<?php esc_html_e( 'Clear all', 'aria' ); ?>
					</a>
				</p>
			<?php endif; ?>
		</div>
		<ul class="aria-history__filters">
			<li<?php echo '' === $aria_domain ? ' class="is-active"' : ''; ?>><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Aria_Admin::PAGE_SLUG . '-history' ) ); ?>"><?php esc_html_e( 'All', 'aria' ); ?></a></li>
			<?php foreach ( $aria_domain_labels as $aria_dk => $aria_dl ) : ?>
				<li<?php echo $aria_domain === $aria_dk ? ' class="is-active"' : ''; ?>><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Aria_Admin::PAGE_SLUG . '-history&domain=' . $aria_dk ) ); ?>"><?php echo esc_html( $aria_dl ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div>

	<?php if ( empty( $aria_entries ) ) : ?>
		<div class="aria-history__empty">
			<span class="dashicons dashicons-undo" aria-hidden="true"></span>
			<p><?php esc_html_e( 'No changes recorded yet. As soon as a connected AI edits a page, writes a file, or changes the database, it will appear here, ready to roll back.', 'aria' ); ?></p>
		</div>
	<?php else : ?>
		<table class="widefat striped aria-history__table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'When', 'aria' ); ?></th>
					<th><?php esc_html_e( 'Who', 'aria' ); ?></th>
					<th><?php esc_html_e( 'Type', 'aria' ); ?></th>
					<th><?php esc_html_e( 'Change', 'aria' ); ?></th>
					<th><?php esc_html_e( 'Target', 'aria' ); ?></th>
					<th class="aria-history__actions-col"><?php esc_html_e( 'Action', 'aria' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $aria_entries as $aria_e ) : ?>
					<?php
					$aria_id         = (string) ( $aria_e['id'] ?? '' );
					$aria_ts         = (int) ( $aria_e['ts'] ?? 0 );
					$aria_reversible = ! empty( $aria_e['rollback'] ) && empty( $aria_e['rolled_back'] );
					$aria_dk         = (string) ( $aria_e['domain'] ?? '' );
					?>
					<tr>
						<td>
							<?php echo esc_html( $aria_ts ? date_i18n( 'Y-m-d H:i', $aria_ts ) : ', ' ); ?>
							<?php if ( $aria_ts ) : ?>
								<span class="aria-history__ago"><?php echo esc_html( sprintf( /* translators: %s: human time diff */ __( '%s ago', 'aria' ), human_time_diff( $aria_ts ) ) ); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( (string) ( $aria_e['user_login'] ?? '' ) ); ?></td>
						<td><span class="aria-history__badge aria-history__badge--<?php echo esc_attr( $aria_dk ); ?>"><?php echo esc_html( $aria_domain_labels[ $aria_dk ] ?? $aria_dk ); ?></span></td>
						<td>
							<strong><?php echo esc_html( (string) ( $aria_e['action'] ?? '' ) ); ?></strong><br />
							<span class="aria-history__summary"><?php echo esc_html( (string) ( $aria_e['summary'] ?? '' ) ); ?></span>
						</td>
						<td class="aria-history__target"><?php echo esc_html( (string) ( $aria_e['target'] ?? '' ) ); ?></td>
						<td class="aria-history__actions-col">
							<?php if ( ! empty( $aria_e['rolled_back'] ) ) : ?>
								<span class="aria-history__state aria-history__state--done"><?php esc_html_e( 'Rolled back', 'aria' ); ?></span>
							<?php elseif ( $aria_reversible ) : ?>
								<a class="button button-secondary aria-history__rollback"
									href="<?php echo esc_url( Aria_Admin::rollback_change_url( $aria_id ) ); ?>"
									onclick="return confirm('<?php echo esc_js( __( 'Roll this change back? This restores the previous state.', 'aria' ) ); ?>');">
									<span class="dashicons dashicons-undo" aria-hidden="true"></span>
									<?php esc_html_e( 'Roll back', 'aria' ); ?>
								</a>
							<?php else : ?>
								<span class="aria-history__state">, </span>
							<?php endif; ?>
							<a class="aria-history__delete"
								href="<?php echo esc_url( Aria_Admin::delete_change_url( $aria_id ) ); ?>"
								aria-label="<?php esc_attr_e( 'Delete this history entry', 'aria' ); ?>"
								onclick="return confirm('<?php echo esc_js(
									$aria_reversible
										? __( 'Delete this entry? It can still be rolled back, deleting it discards that ability permanently.', 'aria' )
										: __( 'Delete this history entry? This cannot be undone.', 'aria' )
								); ?>');">
								<span class="dashicons dashicons-trash" aria-hidden="true"></span>
								<span class="screen-reader-text"><?php esc_html_e( 'Delete', 'aria' ); ?></span>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="aria-history__note"><?php esc_html_e( 'The ledger keeps the most recent changes (older entries age out). Rolling a change back records its own entry.', 'aria' ); ?></p>
	<?php endif; ?>
</div>
