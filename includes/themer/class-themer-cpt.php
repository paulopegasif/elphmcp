<?php
/**
 * Themer template CPT + quota gate.
 *
 * Registers `elphmcp_theme_template` (editable by any builder), enables Elementor on
 * it, and enforces the free 1-per-type quota. The cap is a seam: the Pro overlay
 * raises `elphmcp_themer_quota` to PHP_INT_MAX. register() runs on `init`.
 *
 * @package ELPHMCP
 * @since   3.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @since 3.1.0
 */
class ELPHMCP_Themer_CPT {

	const POST_TYPE = 'elphmcp_theme_template';

	/** Valid template types. */
	const TYPES = array( 'header', 'footer', 'single', 'archive', 'search', '404' );

	/**
	 * Register the CPT + Elementor support + its own dashboard menu. Hooked to
	 * `init` by the module, which only boots when the module is active — so the
	 * whole menu is gated behind module status.
	 */
	public function register(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'public'              => false,
				// Queryable (but not `public`) so Elementor's editor preview iframe
				// can render the template's own singular view — the render
				// controller serves a the_content canvas for it. Kept out of menus,
				// search, and archives via the flags below.
				'publicly_queryable'  => true,
				'show_ui'             => true,
				// Its own top-level dashboard menu (not buried in the ELPHMCP page).
				'show_in_menu'        => true,
				'menu_icon'           => 'dashicons-layout',
				'menu_position'       => 21, // just below Pages, in the content cluster.
				'show_in_admin_bar'   => true,
				'show_in_rest'        => true,
				'exclude_from_search' => true,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
				'supports'            => array( 'title', 'editor', 'author', 'custom-fields' ),
				'labels'              => array(
					'name'               => __( 'ELPHMCP Themer', 'elphmcp' ),
					'singular_name'      => __( 'Theme Template', 'elphmcp' ),
					'menu_name'          => __( 'ELPHMCP Themer', 'elphmcp' ),
					'all_items'          => __( 'All Templates', 'elphmcp' ),
					'add_new'            => __( 'Add New', 'elphmcp' ),
					'add_new_item'       => __( 'Add Theme Template', 'elphmcp' ),
					'new_item'           => __( 'New Theme Template', 'elphmcp' ),
					'edit_item'          => __( 'Edit Theme Template', 'elphmcp' ),
					'view_item'          => __( 'View Theme Template', 'elphmcp' ),
					'search_items'       => __( 'Search Theme Templates', 'elphmcp' ),
					'not_found'          => __( 'No theme templates yet.', 'elphmcp' ),
					'not_found_in_trash' => __( 'No theme templates in Trash.', 'elphmcp' ),
				),
			)
		);

		// Make the CPT editable with Elementor. Elementor gates its editor on
		// post_type_supports( $type, 'elementor' ) — without this it redirects out
		// of the editor ("Edit with Elementor" does nothing). Themer templates are
		// builder-agnostic, so both Gutenberg and Elementor must be able to edit them.
		add_post_type_support( self::POST_TYPE, 'elementor' );

		// Native CPT-screen niceties: a Type column + the theme-adapter status notice.
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'admin_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'render_admin_column' ), 10, 2 );
		add_action( 'admin_notices', array( $this, 'render_free_limits_notice' ) );
		add_action( 'admin_notices', array( $this, 'render_adapter_notice' ) );
		add_action( 'admin_notices', array( $this, 'render_type_mismatch_notice' ) );

		// Let Elementor offer "Edit with Elementor" on our CPT.
		add_filter(
			'elementor/cpt_support/get_public_post_types',
			static function ( $types ) {
				$types[] = self::POST_TYPE;
				return array_unique( (array) $types );
			}
		);
		add_filter(
			'elementor/utils/get_public_post_types',
			static function ( $types ) {
				if ( is_array( $types ) && ! isset( $types[ self::POST_TYPE ] ) ) {
					$types[ self::POST_TYPE ] = __( 'Theme Template', 'elphmcp' );
				}
				return $types;
			}
		);
	}

	/**
	 * Add a "Type" column to the CPT list table (after the title).
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function admin_columns( array $columns ): array {
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['elphmcp_themer_type'] = __( 'Type', 'elphmcp' );
			}
		}
		return $out;
	}

	/**
	 * Render the Type column value.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post id.
	 */
	public function render_admin_column( $column, $post_id ): void {
		if ( 'elphmcp_themer_type' !== $column ) {
			return;
		}
		$type = (string) get_post_meta( (int) $post_id, ELPHMCP_Themer_Index::META_TYPE, true );
		echo $type ? '<strong>' . esc_html( ucfirst( $type ) ) . '</strong>' : '&mdash;';
	}

	/**
	 * Whether this install can use Pro code (Themer unlimited templates + granular
	 * conditions). Free installs get the quota gate and the upsell banner.
	 *
	 * @return bool
	 */
	private static function is_premium(): bool {
		return true;
	}

	/**
	 * Show the Free-tier limits and a Pro upsell banner on the CPT list screen.
	 * Renders only for free installs; premium hides it entirely. Lists per-type
	 * usage (used / cap) so the 1-per-type quota is visible before the user hits
	 * the "Add New" wall, and states exactly what Pro unlocks.
	 */
	public function render_free_limits_notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-' . self::POST_TYPE !== $screen->id ) {
			return;
		}
		if ( self::is_premium() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		// Human labels for each slot type, in display order.
		$labels = array(
			'header'  => __( 'Header', 'elphmcp' ),
			'footer'  => __( 'Footer', 'elphmcp' ),
			'single'  => __( 'Single', 'elphmcp' ),
			'archive' => __( 'Archive', 'elphmcp' ),
			'search'  => __( 'Search', 'elphmcp' ),
			'404'     => __( '404', 'elphmcp' ),
		);

		$purple = '#8b5cf6';
		$chips  = '';
		foreach ( self::TYPES as $type ) {
			$cap   = self::quota( $type );
			$used  = self::count_of_type( $type );
			$full  = $used >= $cap;
			$label = isset( $labels[ $type ] ) ? $labels[ $type ] : ucfirst( $type );
			// A chip per type: grey when room remains, purple-outlined when at cap.
			$chips .= sprintf(
				'<span style="display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:600;border:1px solid %1$s;background:%2$s;color:%3$s;">%4$s <span style="opacity:.8;font-weight:500;">%5$d/%6$d</span></span>',
				$full ? $purple : '#dcdcde',
				$full ? '#f5f3ff' : '#fff',
				$full ? '#6d28d9' : '#3c434a',
				esc_html( $label ),
				(int) $used,
				(int) $cap
			);
		}

		printf(
			'<div class="notice" style="border-left:4px solid %1$s;padding:14px 16px;background:#fff;">'
				. '<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;">'
					. '<div style="flex:1 1 420px;min-width:280px;">'
						. '<p style="margin:0 0 6px;font-size:14px;font-weight:700;color:#1d2327;">%2$s</p>'
						. '<p style="margin:0 0 10px;color:#50575e;">%3$s</p>'
						. '<div style="display:flex;flex-wrap:wrap;gap:6px;">%4$s</div>'
					. '</div>'
					. '<div style="flex:0 0 auto;text-align:right;">'
						. '<a href="%5$s" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;gap:6px;padding:8px 18px;background:%1$s;color:#fff;border-radius:6px;font-size:13px;font-weight:600;text-decoration:none;"><span class="dashicons dashicons-star-filled" style="font-size:15px;width:15px;height:15px;"></span>%6$s</a>'
						. '<p style="margin:8px 0 0;font-size:12px;color:#787c82;">%7$s</p>'
					. '</div>'
				. '</div>'
			. '</div>',
			$purple,
			esc_html__( 'You\'re on ELPHMCP Themer Free', 'elphmcp' ),
			esc_html__( 'Free includes 1 template per type with site-wide / post-type / archive conditions. Upgrade to Pro for unlimited templates per type, granular display conditions (specific pages, terms, authors, dates), Exclude rules, and priority ordering.', 'elphmcp' ),
			$chips, // Already escaped above.
			esc_url( function_exists( 'elphmcp_upgrade_url' ) ? elphmcp_upgrade_url() : 'https://github.com/paulopegasif/elphmcp' ),
			esc_html__( 'Upgrade to Pro', 'elphmcp' ),
			esc_html__( 'Unlimited templates + conditions', 'elphmcp' )
		);
	}

	/**
	 * Show the detected theme-adapter status as a notice on the CPT list screen.
	 */
	public function render_adapter_notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-' . self::POST_TYPE !== $screen->id ) {
			return;
		}
		$supported = class_exists( 'ELPHMCP_Themer_Theme_Adapters' ) && null !== ELPHMCP_Themer_Theme_Adapters::current();
		if ( $supported ) {
			$theme = function_exists( 'wp_get_theme' ) ? wp_get_theme()->get( 'Name' ) : '';
			echo '<div class="notice notice-success"><p>' . sprintf(
				/* translators: %s: theme name */
				esc_html__( 'ELPHMCP Themer: your theme (%s) is directly supported, standalone headers & footers inject cleanly. Body templates (single/archive/search/404) work on every theme.', 'elphmcp' ),
				esc_html( (string) $theme )
			) . '</p></div>';
		} else {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'ELPHMCP Themer: body templates (single/archive/search/404) work on every theme. For standalone header/footer replacement your theme is not directly supported, add elphmcp_themer_location( \'header\' ) / elphmcp_themer_location( \'footer\' ) to your theme, or enable the full-page-takeover fallback (set the elphmcp_module_themer_force_render option to 1).', 'elphmcp' ) . '</p></div>';
		}
	}

	/**
	 * Flag templates whose assigned type looks wrong, on the list screen. The
	 * common trap: a Header/Footer template that actually holds post/archive
	 * content (so it renders in the header instead of the body), or a template
	 * whose NAME names a different type than the one it's set to. Also flags
	 * templates with no type (which never render).
	 */
	public function render_type_mismatch_notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-' . self::POST_TYPE !== $screen->id || ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 200,
				'no_found_rows'  => true,
				'fields'         => 'ids',
			)
		);

		$flagged = array();
		foreach ( $query->posts as $id ) {
			$id     = (int) $id;
			$type   = (string) get_post_meta( $id, ELPHMCP_Themer_Index::META_TYPE, true );
			$reason = self::type_mismatch_reason( $id, $type );
			if ( null !== $reason ) {
				$title             = get_the_title( $id );
				$flagged[ $id ]    = array(
					'title'  => '' !== $title ? $title : ( '#' . $id ),
					'reason' => $reason,
				);
			}
		}
		if ( empty( $flagged ) ) {
			return;
		}

		echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'ELPHMCP Themer: some templates may have the wrong type', 'elphmcp' ) . '</strong></p><ul style="list-style:disc;margin-left:22px;">';
		foreach ( $flagged as $id => $f ) {
			printf(
				'<li><a href="%1$s"><strong>%2$s</strong></a>, %3$s</li>',
				esc_url( (string) get_edit_post_link( $id ) ),
				esc_html( $f['title'] ),
				esc_html( $f['reason'] )
			);
		}
		echo '</ul><p class="description">' . esc_html__( 'A template\'s "Template type" controls where it renders: a Single/Archive template fills the content area (keeping your theme header/footer), while a Header/Footer template replaces the theme\'s header/footer. Open the template to fix its type.', 'elphmcp' ) . '</p></div>';
	}

	/**
	 * Why a template's type looks wrong, or null when it looks fine.
	 *
	 * @param int    $id   Template id.
	 * @param string $type Assigned type ('' when unset).
	 * @return string|null
	 */
	private static function type_mismatch_reason( int $id, string $type ): ?string {
		if ( '' === $type ) {
			return __( 'no template type is set, so it will not render, open it and choose a type', 'elphmcp' );
		}
		// Content signal: a header/footer holding body-only dynamic elements.
		if ( in_array( $type, array( 'header', 'footer' ), true ) && self::has_body_elements( $id ) ) {
			/* translators: %s: template type label (Header / Footer) */
			return sprintf( __( 'this %s template contains post/archive content elements (title, content, or a posts loop), those belong in a Single or Archive template', 'elphmcp' ), ucfirst( $type ) );
		}
		// Title signal: the name names a different type than the one assigned.
		$expected = self::type_hint_from_title( (string) get_the_title( $id ) );
		if ( null !== $expected && $expected !== $type ) {
			/* translators: 1: type suggested by the name, 2: assigned type */
			return sprintf( __( 'its name suggests a "%1$s" template, but the type is set to "%2$s"', 'elphmcp' ), $expected, $type );
		}
		return null;
	}

	/**
	 * Whether a template's built content (Gutenberg markup or Elementor data)
	 * contains a body-only dynamic element.
	 *
	 * @param int $id Template id.
	 * @return bool
	 */
	private static function has_body_elements( int $id ): bool {
		$post = get_post( $id );
		$hay  = ( $post ? (string) $post->post_content : '' ) . ' ' . (string) get_post_meta( $id, '_elementor_data', true );
		foreach ( array( 'post-title', 'post-content', 'archive-title', 'archive-loop', 'post-meta', 'description' ) as $el ) {
			if ( false !== strpos( $hay, 'elphmcp/' . $el ) || false !== strpos( $hay, 'elphmcp-' . $el ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The template type a title's wording implies, or null when unclear. Kept
	 * conservative (only unambiguous keywords) to avoid false positives.
	 *
	 * @param string $title Template title.
	 * @return string|null
	 */
	private static function type_hint_from_title( string $title ): ?string {
		$t = strtolower( $title );
		if ( false !== strpos( $t, 'header' ) ) {
			return 'header';
		}
		if ( false !== strpos( $t, 'footer' ) ) {
			return 'footer';
		}
		if ( false !== strpos( $t, '404' ) || false !== strpos( $t, 'not found' ) ) {
			return '404';
		}
		if ( false !== strpos( $t, 'search' ) ) {
			return 'search';
		}
		if ( preg_match( '/\b(archive|blog|category|categories|tag|tags|author)\b/', $t ) ) {
			return 'archive';
		}
		if ( preg_match( '/\bsingle\b/', $t ) ) {
			return 'single';
		}
		return null;
	}

	/**
	 * The per-type cap (free 1; Pro raises via the filter).
	 *
	 * @param string $type Template type.
	 * @return int
	 */
	public static function quota( string $type ): int {
		/**
		 * Filters the max number of templates allowed per type.
		 *
		 * @param int    $cap  Default 1 (free).
		 * @param string $type Template type.
		 */
		return (int) apply_filters( 'elphmcp_themer_quota', 1, $type );
	}

	/**
	 * Whether another template of $type may be created given the current count.
	 *
	 * @param string $type           Template type.
	 * @param int    $existing_count Existing count of that type.
	 * @return bool
	 */
	public static function can_create( string $type, int $existing_count ): bool {
		return $existing_count < self::quota( $type );
	}

	/**
	 * Count existing templates of a type (live).
	 *
	 * @param string $type Template type.
	 * @return int
	 */
	public static function count_of_type( string $type ): int {
		$q = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => ELPHMCP_Themer_Index::META_TYPE,
				'meta_value'     => $type,
			)
		);
		return (int) $q->found_posts;
	}
}
