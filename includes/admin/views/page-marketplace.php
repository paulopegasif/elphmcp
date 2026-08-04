<?php
/**
 * Marketplace tab: browse published ELPHMCP Cloud listings and install them into
 * this site (as draft artifacts). Requires an active ELPHMCP Cloud connection.
 *
 * @package ELPHMCP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$elphmcp_connected = class_exists( 'ELPHMCP_Cloud' ) && ELPHMCP_Cloud::is_connected();
$elphmcp_kind_label = array(
	'block'       => __( 'Gutenberg block', 'elphmcp' ),
	'widget'      => __( 'Elementor widget', 'elphmcp' ),
	'snippet'     => __( 'PHP snippet', 'elphmcp' ),
	'php_snippet' => __( 'PHP snippet', 'elphmcp' ),
	'template'    => __( 'Template', 'elphmcp' ),
);
$elphmcp_mk       = isset( $_GET['mk'] ) ? sanitize_key( wp_unslash( $_GET['mk'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$elphmcp_mk_id    = isset( $_GET['mk_id'] ) ? absint( wp_unslash( $_GET['mk_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$elphmcp_category = isset( $_GET['mk_cat'] ) ? sanitize_text_field( wp_unslash( $_GET['mk_cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$elphmcp_q        = isset( $_GET['mk_q'] ) ? sanitize_text_field( wp_unslash( $_GET['mk_q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$elphmcp_f_kind   = isset( $_GET['mk_kind'] ) ? sanitize_key( wp_unslash( $_GET['mk_kind'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$elphmcp_f_access = isset( $_GET['mk_access'] ) ? sanitize_key( wp_unslash( $_GET['mk_access'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$elphmcp_sort     = isset( $_GET['mk_sort'] ) ? sanitize_key( wp_unslash( $_GET['mk_sort'] ) ) : 'newest'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<div class="elementor-mcp-section">
	<h2><?php esc_html_e( 'Marketplace', 'elphmcp' ); ?></h2>
	<p class="elementor-mcp-activate-note">
		<?php esc_html_e( 'Browse community and Pro blocks, widgets, snippets, and templates from ELPHMCP Cloud and install them into this site. Installs land as a draft for you to review before publishing.', 'elphmcp' ); ?>
	</p>

	<?php if ( 'installed' === $elphmcp_mk ) : ?>
		<div class="notice notice-success inline"><p>
			<?php esc_html_e( 'Installed as a draft.', 'elphmcp' ); ?>
			<?php if ( $elphmcp_mk_id ) : ?>
				<a href="<?php echo esc_url( get_edit_post_link( $elphmcp_mk_id ) ); ?>"><?php esc_html_e( 'Edit it →', 'elphmcp' ); ?></a>
			<?php endif; ?>
		</p></div>
	<?php elseif ( 'pro' === $elphmcp_mk ) : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'That item requires a paid ELPHMCP Cloud plan. Upgrade your Cloud plan to install Pro items.', 'elphmcp' ); ?></p></div>
	<?php elseif ( 'err' === $elphmcp_mk ) : ?>
		<div class="notice notice-error inline"><p><?php esc_html_e( 'Could not install that item. Please try again.', 'elphmcp' ); ?></p></div>
	<?php endif; ?>

	<?php
	if ( ! $elphmcp_connected ) :
		$elphmcp_connect_url = class_exists( 'ELPHMCP_Cloud_Connect' ) ? ELPHMCP_Cloud_Connect::connect_url() : admin_url( 'admin.php?page=elphmcp-connection' );
		?>
		<div class="notice notice-info inline" style="margin-top:12px;"><p>
			<?php esc_html_e( 'Connect this site to ELPHMCP Cloud to browse and install marketplace items.', 'elphmcp' ); ?>
			<a href="<?php echo esc_url( $elphmcp_connect_url ); ?>" class="button button-primary" style="margin-left:8px;"><?php esc_html_e( 'Connect to ELPHMCP Cloud', 'elphmcp' ); ?></a>
		</p></div>
		<?php
		return;
	endif;

	// Fetch the full published set once; filter/sort client-side (small catalog).
	$elphmcp_res = ELPHMCP_Cloud_Sync::marketplace_list( '' );
	$elphmcp_all = ( ! is_wp_error( $elphmcp_res ) && isset( $elphmcp_res['listings'] ) && is_array( $elphmcp_res['listings'] ) ) ? $elphmcp_res['listings'] : array();

	// Facet options from the full set (so choosing one filter never hides the rest).
	$elphmcp_cats  = array();
	$elphmcp_kinds = array();
	foreach ( $elphmcp_all as $elphmcp_row ) {
		if ( ! empty( $elphmcp_row['category'] ) ) {
			$elphmcp_cats[ (string) $elphmcp_row['category'] ] = true;
		}
		if ( ! empty( $elphmcp_row['kind'] ) ) {
			$elphmcp_kinds[ (string) $elphmcp_row['kind'] ] = true;
		}
	}
	$elphmcp_cats = array_keys( $elphmcp_cats );
	sort( $elphmcp_cats );
	$elphmcp_kinds = array_keys( $elphmcp_kinds );
	sort( $elphmcp_kinds );

	// Apply filters.
	$elphmcp_q_lc     = strtolower( $elphmcp_q );
	$elphmcp_listings = array_values(
		array_filter(
			$elphmcp_all,
			static function ( $row ) use ( $elphmcp_f_kind, $elphmcp_category, $elphmcp_f_access, $elphmcp_q_lc ) {
				if ( '' !== $elphmcp_f_kind && (string) ( $row['kind'] ?? '' ) !== $elphmcp_f_kind ) {
					return false;
				}
				if ( '' !== $elphmcp_category && (string) ( $row['category'] ?? '' ) !== $elphmcp_category ) {
					return false;
				}
				if ( '' !== $elphmcp_f_access && (string) ( $row['access'] ?? 'community' ) !== $elphmcp_f_access ) {
					return false;
				}
				if ( '' !== $elphmcp_q_lc ) {
					$hay = strtolower( (string) ( $row['title'] ?? '' ) . ' ' . (string) ( $row['summary'] ?? '' ) . ' ' . (string) ( $row['category'] ?? '' ) );
					if ( false === strpos( $hay, $elphmcp_q_lc ) ) {
						return false;
					}
				}
				return true;
			}
		)
	);

	if ( 'popular' === $elphmcp_sort ) {
		usort(
			$elphmcp_listings,
			static function ( $a, $b ) {
				return (int) ( $b['install_count'] ?? 0 ) <=> (int) ( $a['install_count'] ?? 0 );
			}
		);
	}

	$elphmcp_active_filters = ( '' !== $elphmcp_q ) + ( '' !== $elphmcp_f_kind ) + ( '' !== $elphmcp_category ) + ( '' !== $elphmcp_f_access );
	?>

	<?php if ( is_wp_error( $elphmcp_res ) ) : ?>
		<div class="notice notice-error inline"><p><?php echo esc_html( $elphmcp_res->get_error_message() ); ?></p></div>
	<?php elseif ( empty( $elphmcp_all ) ) : ?>
		<div class="notice notice-info inline"><p><?php esc_html_e( 'No published items yet. Check back soon.', 'elphmcp' ); ?></p></div>
	<?php else : ?>

		<form method="get" class="elphmcp-mk-filters">
			<input type="hidden" name="page" value="elphmcp-marketplace" />
			<input type="search" name="mk_q" value="<?php echo esc_attr( $elphmcp_q ); ?>" placeholder="<?php esc_attr_e( 'Search marketplace…', 'elphmcp' ); ?>" class="elphmcp-mk-filters__search" />
			<select name="mk_kind">
				<option value=""><?php esc_html_e( 'All types', 'elphmcp' ); ?></option>
				<?php foreach ( $elphmcp_kinds as $elphmcp_k ) : ?>
					<option value="<?php echo esc_attr( $elphmcp_k ); ?>" <?php selected( $elphmcp_f_kind, $elphmcp_k ); ?>><?php echo esc_html( $elphmcp_kind_label[ $elphmcp_k ] ?? $elphmcp_k ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php if ( ! empty( $elphmcp_cats ) ) : ?>
				<select name="mk_cat">
					<option value=""><?php esc_html_e( 'All categories', 'elphmcp' ); ?></option>
					<?php foreach ( $elphmcp_cats as $elphmcp_c ) : ?>
						<option value="<?php echo esc_attr( $elphmcp_c ); ?>" <?php selected( $elphmcp_category, $elphmcp_c ); ?>><?php echo esc_html( $elphmcp_c ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
			<select name="mk_access">
				<option value=""><?php esc_html_e( 'All access', 'elphmcp' ); ?></option>
				<option value="community" <?php selected( $elphmcp_f_access, 'community' ); ?>><?php esc_html_e( 'Community', 'elphmcp' ); ?></option>
				<option value="pro" <?php selected( $elphmcp_f_access, 'pro' ); ?>><?php esc_html_e( 'Pro', 'elphmcp' ); ?></option>
			</select>
			<select name="mk_sort">
				<option value="newest" <?php selected( $elphmcp_sort, 'newest' ); ?>><?php esc_html_e( 'Newest', 'elphmcp' ); ?></option>
				<option value="popular" <?php selected( $elphmcp_sort, 'popular' ); ?>><?php esc_html_e( 'Most installed', 'elphmcp' ); ?></option>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Apply', 'elphmcp' ); ?></button>
			<?php if ( $elphmcp_active_filters > 0 ) : ?>
				<a class="button-link elphmcp-mk-filters__clear" href="<?php echo esc_url( admin_url( 'admin.php?page=elphmcp-marketplace' ) ); ?>"><?php esc_html_e( 'Clear', 'elphmcp' ); ?></a>
			<?php endif; ?>
		</form>

		<p class="elphmcp-mk-count">
			<?php echo esc_html( sprintf( _n( '%d result', '%d results', count( $elphmcp_listings ), 'elphmcp' ), count( $elphmcp_listings ) ) ); ?>
		</p>

		<?php if ( empty( $elphmcp_listings ) ) : ?>
			<div class="notice notice-info inline"><p>
				<?php esc_html_e( 'Nothing matches those filters.', 'elphmcp' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=elphmcp-marketplace' ) ); ?>"><?php esc_html_e( 'Clear filters', 'elphmcp' ); ?></a>
			</p></div>
		<?php else : ?>

		<div class="elphmcp-mk-grid">
			<?php foreach ( $elphmcp_listings as $elphmcp_l ) :
				$elphmcp_slug   = (string) ( $elphmcp_l['slug'] ?? '' );
				$elphmcp_title  = (string) ( $elphmcp_l['title'] ?? $elphmcp_slug );
				$elphmcp_kind   = (string) ( $elphmcp_l['kind'] ?? '' );
				$elphmcp_klabel = $elphmcp_kind_label[ $elphmcp_kind ] ?? $elphmcp_kind;
				$elphmcp_is_pro = ( 'pro' === ( $elphmcp_l['access'] ?? 'community' ) );
				$elphmcp_shot   = ( isset( $elphmcp_l['screenshots'] ) && is_array( $elphmcp_l['screenshots'] ) && ! empty( $elphmcp_l['screenshots'][0] ) ) ? (string) $elphmcp_l['screenshots'][0] : '';
				$elphmcp_prev   = (string) ( $elphmcp_l['preview_url'] ?? '' );
				$elphmcp_ins    = (int) ( $elphmcp_l['install_count'] ?? 0 );
				$elphmcp_author = ( isset( $elphmcp_l['author'] ) && is_array( $elphmcp_l['author'] ) ) ? $elphmcp_l['author'] : array();
				$elphmcp_a_name = (string) ( $elphmcp_author['name'] ?? '' );
				$elphmcp_a_av   = (string) ( $elphmcp_author['avatar'] ?? '' );
				$elphmcp_a_ver  = ! empty( $elphmcp_author['verified'] );
				$elphmcp_a_url  = (string) ( $elphmcp_author['profile_url'] ?? '' );
				?>
				<div class="elphmcp-mk-card">
					<?php if ( $elphmcp_shot ) : ?>
						<img class="elphmcp-mk-card__shot" src="<?php echo esc_url( $elphmcp_shot ); ?>" alt="<?php echo esc_attr( $elphmcp_title ); ?>" loading="lazy" />
					<?php else : ?>
						<div class="elphmcp-mk-card__shot elphmcp-mk-card__shot--empty" aria-hidden="true"><?php echo esc_html( strtoupper( substr( $elphmcp_klabel, 0, 1 ) ) ); ?></div>
					<?php endif; ?>
					<div class="elphmcp-mk-card__body">
						<div class="elphmcp-mk-card__k">
							<span><?php echo esc_html( $elphmcp_klabel ); ?><?php echo ! empty( $elphmcp_l['category'] ) ? ' · ' . esc_html( $elphmcp_l['category'] ) : ''; ?></span>
							<?php if ( $elphmcp_is_pro ) : ?><span class="elphmcp-mk-card__pro">Pro</span><?php endif; ?>
						</div>
						<h3 class="elphmcp-mk-card__title"><?php echo esc_html( $elphmcp_title ); ?></h3>
						<?php if ( ! empty( $elphmcp_l['summary'] ) ) : ?>
							<p class="elphmcp-mk-card__sum"><?php echo esc_html( $elphmcp_l['summary'] ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== $elphmcp_a_name ) : ?>
							<div class="elphmcp-mk-card__author">
								<?php if ( '' !== $elphmcp_a_av ) : ?>
									<img class="elphmcp-mk-card__av" src="<?php echo esc_url( $elphmcp_a_av ); ?>" alt="" loading="lazy" />
								<?php else : ?>
									<span class="elphmcp-mk-card__av elphmcp-mk-card__av--fb" aria-hidden="true"><?php echo esc_html( strtoupper( substr( $elphmcp_a_name, 0, 1 ) ) ); ?></span>
								<?php endif; ?>
								<?php if ( '' !== $elphmcp_a_url ) : ?>
									<a class="elphmcp-mk-card__aname elphmcp-mk-card__aname--link" href="<?php echo esc_url( $elphmcp_a_url ); ?>" target="_blank" rel="noopener nofollow"><?php echo esc_html( $elphmcp_a_name ); ?></a>
								<?php else : ?>
									<span class="elphmcp-mk-card__aname"><?php echo esc_html( $elphmcp_a_name ); ?></span>
								<?php endif; ?>
								<?php if ( $elphmcp_a_ver ) : ?>
									<img class="elphmcp-mk-card__ver" src="<?php echo esc_url( ELPHMCP_URL . 'assets/img/logo.svg' ); ?>" alt="<?php esc_attr_e( 'Verified', 'elphmcp' ); ?>" title="<?php esc_attr_e( 'Verified ELPHMCP Pro member', 'elphmcp' ); ?>" width="15" height="15" />
								<?php endif; ?>
							</div>
						<?php endif; ?>
						<div class="elphmcp-mk-card__foot">
							<span><?php echo esc_html( sprintf( _n( '%d install', '%d installs', $elphmcp_ins, 'elphmcp' ), $elphmcp_ins ) ); ?></span>
							<?php if ( $elphmcp_prev ) : ?><a href="<?php echo esc_url( $elphmcp_prev ); ?>" target="_blank" rel="noopener nofollow"><?php esc_html_e( 'Preview ↗', 'elphmcp' ); ?></a><?php endif; ?>
						</div>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="elphmcp-mk-card__cta">
							<input type="hidden" name="action" value="elphmcp_marketplace_install" />
							<input type="hidden" name="slug" value="<?php echo esc_attr( $elphmcp_slug ); ?>" />
							<?php wp_nonce_field( 'elphmcp_marketplace_install' ); ?>
							<button type="submit" class="button button-primary" style="width:100%;justify-content:center;"><?php esc_html_e( 'Install', 'elphmcp' ); ?></button>
						</form>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
	<?php endif; ?>
</div>

<style>
	.elphmcp-mk-filters { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: 16px 0 4px; }
	.elphmcp-mk-filters__search { min-width: 220px; flex: 1 1 220px; max-width: 340px; }
	.elphmcp-mk-filters__clear { margin-left: 2px; color: #b32d2e; text-decoration: none; }
	.elphmcp-mk-count { font-size: 12px; color: #787c82; margin: 8px 0 0; }
	.elphmcp-mk-grid { display: grid; grid-template-columns: repeat( auto-fill, minmax( 240px, 1fr ) ); gap: 16px; margin-top: 12px; }
	.elphmcp-mk-card { display: flex; flex-direction: column; background: #fff; border: 1px solid #dcdcde; border-radius: 10px; overflow: hidden; }
	/* Artifact screenshots are 1200x630 (1.91:1, OG ratio) — show the full image, uncropped. */
	.elphmcp-mk-card__shot { width: 100%; aspect-ratio: 1200 / 630; object-fit: contain; display: block; border-bottom: 1px solid #f0f0f1; background: #f6f7f7; }
	.elphmcp-mk-card__shot--empty { display: grid; place-items: center; font-size: 34px; font-weight: 700; color: #c3c4c7; }
	.elphmcp-mk-card__body { padding: 14px 16px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
	.elphmcp-mk-card__k { display: flex; align-items: center; gap: 8px; font-size: 11px; text-transform: uppercase; letter-spacing: .03em; color: #787c82; }
	.elphmcp-mk-card__pro { font-weight: 700; color: #4338ca; background: #eef0ff; padding: 1px 7px; border-radius: 999px; }
	.elphmcp-mk-card__title { font-size: 15px; margin: 2px 0 0; }
	.elphmcp-mk-card__sum { font-size: 13px; color: #50575e; margin: 0; flex: 1; }
	.elphmcp-mk-card__author { display: flex; align-items: center; gap: 7px; margin-top: 8px; }
	.elphmcp-mk-card__av { width: 22px; height: 22px; border-radius: 50%; object-fit: cover; flex: none; border: 1px solid #e0e0e6; }
	.elphmcp-mk-card__av--fb { display: grid; place-items: center; font-size: 11px; font-weight: 700; color: #fff; background: #4338ca; }
	.elphmcp-mk-card__aname { font-size: 12.5px; font-weight: 600; color: #3c434a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
	a.elphmcp-mk-card__aname--link { text-decoration: none; }
	a.elphmcp-mk-card__aname--link:hover { color: #2271b1; text-decoration: underline; }
	.elphmcp-mk-card__ver { flex: none; width: 15px; height: 15px; display: block; }
	.elphmcp-mk-card__foot { display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: 12px; color: #787c82; margin-top: 4px; }
	.elphmcp-mk-card__cta { margin-top: 8px; }
</style>
