<?php
/**
 * Marketplace tab: browse published Aria Cloud listings and install them into
 * this site (as draft artifacts). Requires an active Aria Cloud connection.
 *
 * @package Aria
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$aria_connected = class_exists( 'Aria_Cloud' ) && Aria_Cloud::is_connected();
$aria_kind_label = array(
	'block'       => __( 'Gutenberg block', 'aria' ),
	'widget'      => __( 'Elementor widget', 'aria' ),
	'snippet'     => __( 'PHP snippet', 'aria' ),
	'php_snippet' => __( 'PHP snippet', 'aria' ),
	'template'    => __( 'Template', 'aria' ),
);
$aria_mk       = isset( $_GET['mk'] ) ? sanitize_key( wp_unslash( $_GET['mk'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$aria_mk_id    = isset( $_GET['mk_id'] ) ? absint( wp_unslash( $_GET['mk_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$aria_category = isset( $_GET['mk_cat'] ) ? sanitize_text_field( wp_unslash( $_GET['mk_cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$aria_q        = isset( $_GET['mk_q'] ) ? sanitize_text_field( wp_unslash( $_GET['mk_q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$aria_f_kind   = isset( $_GET['mk_kind'] ) ? sanitize_key( wp_unslash( $_GET['mk_kind'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$aria_f_access = isset( $_GET['mk_access'] ) ? sanitize_key( wp_unslash( $_GET['mk_access'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$aria_sort     = isset( $_GET['mk_sort'] ) ? sanitize_key( wp_unslash( $_GET['mk_sort'] ) ) : 'newest'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<div class="elementor-mcp-section">
	<h2><?php esc_html_e( 'Marketplace', 'aria' ); ?></h2>
	<p class="elementor-mcp-activate-note">
		<?php esc_html_e( 'Browse community and Pro blocks, widgets, snippets, and templates from Aria Cloud and install them into this site. Installs land as a draft for you to review before publishing.', 'aria' ); ?>
	</p>

	<?php if ( 'installed' === $aria_mk ) : ?>
		<div class="notice notice-success inline"><p>
			<?php esc_html_e( 'Installed as a draft.', 'aria' ); ?>
			<?php if ( $aria_mk_id ) : ?>
				<a href="<?php echo esc_url( get_edit_post_link( $aria_mk_id ) ); ?>"><?php esc_html_e( 'Edit it →', 'aria' ); ?></a>
			<?php endif; ?>
		</p></div>
	<?php elseif ( 'pro' === $aria_mk ) : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'That item requires a paid Aria Cloud plan. Upgrade your Cloud plan to install Pro items.', 'aria' ); ?></p></div>
	<?php elseif ( 'err' === $aria_mk ) : ?>
		<div class="notice notice-error inline"><p><?php esc_html_e( 'Could not install that item. Please try again.', 'aria' ); ?></p></div>
	<?php endif; ?>

	<?php
	if ( ! $aria_connected ) :
		$aria_connect_url = class_exists( 'Aria_Cloud_Connect' ) ? Aria_Cloud_Connect::connect_url() : admin_url( 'admin.php?page=aria-connection' );
		?>
		<div class="notice notice-info inline" style="margin-top:12px;"><p>
			<?php esc_html_e( 'Connect this site to Aria Cloud to browse and install marketplace items.', 'aria' ); ?>
			<a href="<?php echo esc_url( $aria_connect_url ); ?>" class="button button-primary" style="margin-left:8px;"><?php esc_html_e( 'Connect to Aria Cloud', 'aria' ); ?></a>
		</p></div>
		<?php
		return;
	endif;

	// Fetch the full published set once; filter/sort client-side (small catalog).
	$aria_res = Aria_Cloud_Sync::marketplace_list( '' );
	$aria_all = ( ! is_wp_error( $aria_res ) && isset( $aria_res['listings'] ) && is_array( $aria_res['listings'] ) ) ? $aria_res['listings'] : array();

	// Facet options from the full set (so choosing one filter never hides the rest).
	$aria_cats  = array();
	$aria_kinds = array();
	foreach ( $aria_all as $aria_row ) {
		if ( ! empty( $aria_row['category'] ) ) {
			$aria_cats[ (string) $aria_row['category'] ] = true;
		}
		if ( ! empty( $aria_row['kind'] ) ) {
			$aria_kinds[ (string) $aria_row['kind'] ] = true;
		}
	}
	$aria_cats = array_keys( $aria_cats );
	sort( $aria_cats );
	$aria_kinds = array_keys( $aria_kinds );
	sort( $aria_kinds );

	// Apply filters.
	$aria_q_lc     = strtolower( $aria_q );
	$aria_listings = array_values(
		array_filter(
			$aria_all,
			static function ( $row ) use ( $aria_f_kind, $aria_category, $aria_f_access, $aria_q_lc ) {
				if ( '' !== $aria_f_kind && (string) ( $row['kind'] ?? '' ) !== $aria_f_kind ) {
					return false;
				}
				if ( '' !== $aria_category && (string) ( $row['category'] ?? '' ) !== $aria_category ) {
					return false;
				}
				if ( '' !== $aria_f_access && (string) ( $row['access'] ?? 'community' ) !== $aria_f_access ) {
					return false;
				}
				if ( '' !== $aria_q_lc ) {
					$hay = strtolower( (string) ( $row['title'] ?? '' ) . ' ' . (string) ( $row['summary'] ?? '' ) . ' ' . (string) ( $row['category'] ?? '' ) );
					if ( false === strpos( $hay, $aria_q_lc ) ) {
						return false;
					}
				}
				return true;
			}
		)
	);

	if ( 'popular' === $aria_sort ) {
		usort(
			$aria_listings,
			static function ( $a, $b ) {
				return (int) ( $b['install_count'] ?? 0 ) <=> (int) ( $a['install_count'] ?? 0 );
			}
		);
	}

	$aria_active_filters = ( '' !== $aria_q ) + ( '' !== $aria_f_kind ) + ( '' !== $aria_category ) + ( '' !== $aria_f_access );
	?>

	<?php if ( is_wp_error( $aria_res ) ) : ?>
		<div class="notice notice-error inline"><p><?php echo esc_html( $aria_res->get_error_message() ); ?></p></div>
	<?php elseif ( empty( $aria_all ) ) : ?>
		<div class="notice notice-info inline"><p><?php esc_html_e( 'No published items yet. Check back soon.', 'aria' ); ?></p></div>
	<?php else : ?>

		<form method="get" class="aria-mk-filters">
			<input type="hidden" name="page" value="aria-marketplace" />
			<input type="search" name="mk_q" value="<?php echo esc_attr( $aria_q ); ?>" placeholder="<?php esc_attr_e( 'Search marketplace…', 'aria' ); ?>" class="aria-mk-filters__search" />
			<select name="mk_kind">
				<option value=""><?php esc_html_e( 'All types', 'aria' ); ?></option>
				<?php foreach ( $aria_kinds as $aria_k ) : ?>
					<option value="<?php echo esc_attr( $aria_k ); ?>" <?php selected( $aria_f_kind, $aria_k ); ?>><?php echo esc_html( $aria_kind_label[ $aria_k ] ?? $aria_k ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php if ( ! empty( $aria_cats ) ) : ?>
				<select name="mk_cat">
					<option value=""><?php esc_html_e( 'All categories', 'aria' ); ?></option>
					<?php foreach ( $aria_cats as $aria_c ) : ?>
						<option value="<?php echo esc_attr( $aria_c ); ?>" <?php selected( $aria_category, $aria_c ); ?>><?php echo esc_html( $aria_c ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
			<select name="mk_access">
				<option value=""><?php esc_html_e( 'All access', 'aria' ); ?></option>
				<option value="community" <?php selected( $aria_f_access, 'community' ); ?>><?php esc_html_e( 'Community', 'aria' ); ?></option>
				<option value="pro" <?php selected( $aria_f_access, 'pro' ); ?>><?php esc_html_e( 'Pro', 'aria' ); ?></option>
			</select>
			<select name="mk_sort">
				<option value="newest" <?php selected( $aria_sort, 'newest' ); ?>><?php esc_html_e( 'Newest', 'aria' ); ?></option>
				<option value="popular" <?php selected( $aria_sort, 'popular' ); ?>><?php esc_html_e( 'Most installed', 'aria' ); ?></option>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Apply', 'aria' ); ?></button>
			<?php if ( $aria_active_filters > 0 ) : ?>
				<a class="button-link aria-mk-filters__clear" href="<?php echo esc_url( admin_url( 'admin.php?page=aria-marketplace' ) ); ?>"><?php esc_html_e( 'Clear', 'aria' ); ?></a>
			<?php endif; ?>
		</form>

		<p class="aria-mk-count">
			<?php echo esc_html( sprintf( _n( '%d result', '%d results', count( $aria_listings ), 'aria' ), count( $aria_listings ) ) ); ?>
		</p>

		<?php if ( empty( $aria_listings ) ) : ?>
			<div class="notice notice-info inline"><p>
				<?php esc_html_e( 'Nothing matches those filters.', 'aria' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=aria-marketplace' ) ); ?>"><?php esc_html_e( 'Clear filters', 'aria' ); ?></a>
			</p></div>
		<?php else : ?>

		<div class="aria-mk-grid">
			<?php foreach ( $aria_listings as $aria_l ) :
				$aria_slug   = (string) ( $aria_l['slug'] ?? '' );
				$aria_title  = (string) ( $aria_l['title'] ?? $aria_slug );
				$aria_kind   = (string) ( $aria_l['kind'] ?? '' );
				$aria_klabel = $aria_kind_label[ $aria_kind ] ?? $aria_kind;
				$aria_is_pro = ( 'pro' === ( $aria_l['access'] ?? 'community' ) );
				$aria_shot   = ( isset( $aria_l['screenshots'] ) && is_array( $aria_l['screenshots'] ) && ! empty( $aria_l['screenshots'][0] ) ) ? (string) $aria_l['screenshots'][0] : '';
				$aria_prev   = (string) ( $aria_l['preview_url'] ?? '' );
				$aria_ins    = (int) ( $aria_l['install_count'] ?? 0 );
				$aria_author = ( isset( $aria_l['author'] ) && is_array( $aria_l['author'] ) ) ? $aria_l['author'] : array();
				$aria_a_name = (string) ( $aria_author['name'] ?? '' );
				$aria_a_av   = (string) ( $aria_author['avatar'] ?? '' );
				$aria_a_ver  = ! empty( $aria_author['verified'] );
				$aria_a_url  = (string) ( $aria_author['profile_url'] ?? '' );
				?>
				<div class="aria-mk-card">
					<?php if ( $aria_shot ) : ?>
						<img class="aria-mk-card__shot" src="<?php echo esc_url( $aria_shot ); ?>" alt="<?php echo esc_attr( $aria_title ); ?>" loading="lazy" />
					<?php else : ?>
						<div class="aria-mk-card__shot aria-mk-card__shot--empty" aria-hidden="true"><?php echo esc_html( strtoupper( substr( $aria_klabel, 0, 1 ) ) ); ?></div>
					<?php endif; ?>
					<div class="aria-mk-card__body">
						<div class="aria-mk-card__k">
							<span><?php echo esc_html( $aria_klabel ); ?><?php echo ! empty( $aria_l['category'] ) ? ' · ' . esc_html( $aria_l['category'] ) : ''; ?></span>
							<?php if ( $aria_is_pro ) : ?><span class="aria-mk-card__pro">Pro</span><?php endif; ?>
						</div>
						<h3 class="aria-mk-card__title"><?php echo esc_html( $aria_title ); ?></h3>
						<?php if ( ! empty( $aria_l['summary'] ) ) : ?>
							<p class="aria-mk-card__sum"><?php echo esc_html( $aria_l['summary'] ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== $aria_a_name ) : ?>
							<div class="aria-mk-card__author">
								<?php if ( '' !== $aria_a_av ) : ?>
									<img class="aria-mk-card__av" src="<?php echo esc_url( $aria_a_av ); ?>" alt="" loading="lazy" />
								<?php else : ?>
									<span class="aria-mk-card__av aria-mk-card__av--fb" aria-hidden="true"><?php echo esc_html( strtoupper( substr( $aria_a_name, 0, 1 ) ) ); ?></span>
								<?php endif; ?>
								<?php if ( '' !== $aria_a_url ) : ?>
									<a class="aria-mk-card__aname aria-mk-card__aname--link" href="<?php echo esc_url( $aria_a_url ); ?>" target="_blank" rel="noopener nofollow"><?php echo esc_html( $aria_a_name ); ?></a>
								<?php else : ?>
									<span class="aria-mk-card__aname"><?php echo esc_html( $aria_a_name ); ?></span>
								<?php endif; ?>
								<?php if ( $aria_a_ver ) : ?>
									<img class="aria-mk-card__ver" src="<?php echo esc_url( ARIA_URL . 'assets/img/logo.svg' ); ?>" alt="<?php esc_attr_e( 'Verified', 'aria' ); ?>" title="<?php esc_attr_e( 'Verified Aria Pro member', 'aria' ); ?>" width="15" height="15" />
								<?php endif; ?>
							</div>
						<?php endif; ?>
						<div class="aria-mk-card__foot">
							<span><?php echo esc_html( sprintf( _n( '%d install', '%d installs', $aria_ins, 'aria' ), $aria_ins ) ); ?></span>
							<?php if ( $aria_prev ) : ?><a href="<?php echo esc_url( $aria_prev ); ?>" target="_blank" rel="noopener nofollow"><?php esc_html_e( 'Preview ↗', 'aria' ); ?></a><?php endif; ?>
						</div>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aria-mk-card__cta">
							<input type="hidden" name="action" value="aria_marketplace_install" />
							<input type="hidden" name="slug" value="<?php echo esc_attr( $aria_slug ); ?>" />
							<?php wp_nonce_field( 'aria_marketplace_install' ); ?>
							<button type="submit" class="button button-primary" style="width:100%;justify-content:center;"><?php esc_html_e( 'Install', 'aria' ); ?></button>
						</form>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
	<?php endif; ?>
</div>

<style>
	.aria-mk-filters { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: 16px 0 4px; }
	.aria-mk-filters__search { min-width: 220px; flex: 1 1 220px; max-width: 340px; }
	.aria-mk-filters__clear { margin-left: 2px; color: #b32d2e; text-decoration: none; }
	.aria-mk-count { font-size: 12px; color: #787c82; margin: 8px 0 0; }
	.aria-mk-grid { display: grid; grid-template-columns: repeat( auto-fill, minmax( 240px, 1fr ) ); gap: 16px; margin-top: 12px; }
	.aria-mk-card { display: flex; flex-direction: column; background: #fff; border: 1px solid #dcdcde; border-radius: 10px; overflow: hidden; }
	/* Artifact screenshots are 1200x630 (1.91:1, OG ratio) — show the full image, uncropped. */
	.aria-mk-card__shot { width: 100%; aspect-ratio: 1200 / 630; object-fit: contain; display: block; border-bottom: 1px solid #f0f0f1; background: #f6f7f7; }
	.aria-mk-card__shot--empty { display: grid; place-items: center; font-size: 34px; font-weight: 700; color: #c3c4c7; }
	.aria-mk-card__body { padding: 14px 16px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
	.aria-mk-card__k { display: flex; align-items: center; gap: 8px; font-size: 11px; text-transform: uppercase; letter-spacing: .03em; color: #787c82; }
	.aria-mk-card__pro { font-weight: 700; color: #4338ca; background: #eef0ff; padding: 1px 7px; border-radius: 999px; }
	.aria-mk-card__title { font-size: 15px; margin: 2px 0 0; }
	.aria-mk-card__sum { font-size: 13px; color: #50575e; margin: 0; flex: 1; }
	.aria-mk-card__author { display: flex; align-items: center; gap: 7px; margin-top: 8px; }
	.aria-mk-card__av { width: 22px; height: 22px; border-radius: 50%; object-fit: cover; flex: none; border: 1px solid #e0e0e6; }
	.aria-mk-card__av--fb { display: grid; place-items: center; font-size: 11px; font-weight: 700; color: #fff; background: #4338ca; }
	.aria-mk-card__aname { font-size: 12.5px; font-weight: 600; color: #3c434a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
	a.aria-mk-card__aname--link { text-decoration: none; }
	a.aria-mk-card__aname--link:hover { color: #2271b1; text-decoration: underline; }
	.aria-mk-card__ver { flex: none; width: 15px; height: 15px; display: block; }
	.aria-mk-card__foot { display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: 12px; color: #787c82; margin-top: 4px; }
	.aria-mk-card__cta { margin-top: 8px; }
</style>
