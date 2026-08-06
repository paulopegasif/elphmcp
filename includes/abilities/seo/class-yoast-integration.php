<?php
/**
 * Yoast SEO integration (free) — two dispatcher tools (yoast-read /
 * yoast-write) over Yoast's `_yoast_wpseo_*` post meta and the
 * `WPSEO_Taxonomy_Meta` term-meta API.
 *
 * Post SEO is plain post meta (stable, documented keys). Term SEO in Yoast
 * is NOT plain term meta — it is stored through `WPSEO_Taxonomy_Meta`
 * (backed by the `wpseo_taxonomy_meta` option), so term operations are
 * gated on that class existing and go through its get_term_meta()/
 * set_value() API rather than get_term_meta()/update_term_meta().
 *
 * @package ELPHMCP
 * @since   3.9.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @since 3.9.0
 */
class ELPHMCP_Yoast_Integration extends ELPHMCP_SEO_Integration {

	/** @return string */
	public function id(): string {
		return 'yoast';
	}

	/** @return string */
	public function label(): string {
		return 'Yoast SEO';
	}

	/** @return bool */
	public function is_active(): bool {
		return defined( 'WPSEO_VERSION' );
	}

	/** @return array<string,array> */
	protected function operations(): array {
		$edit_posts = static function (): bool {
			return current_user_can( 'edit_posts' );
		};
		$manage     = static function (): bool {
			return current_user_can( 'manage_options' );
		};

		return array(
			'get-post-seo'    => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_post_seo' ),
				'perm' => $edit_posts,
				'desc' => 'Get a post\'s Yoast SEO metadata by { post_id } (title, description, canonical, noindex, nofollow, focus_keyword, og_image, twitter_image).',
			),
			'get-term-seo'    => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_term_seo' ),
				'perm' => $edit_posts,
				'desc' => 'Get a term\'s Yoast SEO metadata by { term_id, taxonomy }. Requires WPSEO_Taxonomy_Meta (bundled with Yoast).',
			),
			'get-settings'    => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_settings' ),
				'perm' => $manage,
				'desc' => 'Get Yoast\'s site-wide title/meta settings (the wpseo_titles option).',
			),
			'update-post-seo' => array(
				'mode' => 'write',
				'run'  => array( $this, 'op_update_post_seo' ),
				'perm' => $edit_posts,
				'desc' => 'Update a post\'s Yoast SEO metadata: { post_id, title?, description?, canonical?, noindex?, nofollow?, focus_keyword?, og_image?, og_image_id?, twitter_image? }. Only provided fields change.',
			),
			'update-term-seo' => array(
				'mode' => 'write',
				'run'  => array( $this, 'op_update_term_seo' ),
				'perm' => $edit_posts,
				'desc' => 'Update a term\'s Yoast SEO metadata: { term_id, taxonomy, title?, description?, ... }. Requires WPSEO_Taxonomy_Meta.',
			),
		);
	}

	/** Unified field => Yoast post-meta key. */
	private function post_map(): array {
		return array(
			'title'         => '_yoast_wpseo_title',
			'description'   => '_yoast_wpseo_metadesc',
			'canonical'     => '_yoast_wpseo_canonical',
			'focus_keyword' => '_yoast_wpseo_focuskw',
			'og_image'      => '_yoast_wpseo_opengraph-image',
			'og_image_id'   => '_yoast_wpseo_opengraph-image-id',
			'twitter_image' => '_yoast_wpseo_twitter-image',
		);
	}

	protected function recordable_meta_keys( string $object ): array {
		return ( 'post' === $object ) ? array_values( $this->post_map() ) : array();
	}

	/**
	 * @param array $args { post_id }.
	 * @return array|WP_Error
	 */
	public function op_get_post_seo( array $args ) {
		$id = isset( $args['post_id'] ) ? absint( $args['post_id'] ) : 0;
		if ( ! $id || ! get_post( $id ) ) {
			return $this->missing_or_not_found( 'post_id', $id, 'post' );
		}
		$out = array( 'post_id' => $id );
		foreach ( $this->post_map() as $field => $key ) {
			$out[ $field ] = (string) get_post_meta( $id, $key, true );
		}
		$out['noindex']  = '1' === (string) get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true );
		$out['nofollow'] = '1' === (string) get_post_meta( $id, '_yoast_wpseo_meta-robots-nofollow', true );
		return array( 'post_id' => $id, 'seo' => $out );
	}

	/**
	 * @param array $args { term_id, taxonomy }.
	 * @return array|WP_Error
	 */
	public function op_get_term_seo( array $args ) {
		if ( ! class_exists( 'WPSEO_Taxonomy_Meta' ) ) {
			return new WP_Error( 'unsupported', __( 'Term SEO requires WPSEO_Taxonomy_Meta (bundled with Yoast SEO).', 'elphmcp' ), array( 'status' => 409 ) );
		}
		$id  = isset( $args['term_id'] ) ? absint( $args['term_id'] ) : 0;
		$tax = isset( $args['taxonomy'] ) ? sanitize_key( (string) $args['taxonomy'] ) : '';
		if ( ! $id || ! $tax || ! get_term( $id, $tax ) ) {
			return $this->missing_or_not_found( 'term_id', $id, 'term' );
		}
		$out = array(
			'title'       => (string) \WPSEO_Taxonomy_Meta::get_term_meta( $id, $tax, 'wpseo_title' ),
			'description' => (string) \WPSEO_Taxonomy_Meta::get_term_meta( $id, $tax, 'wpseo_desc' ),
			'noindex'     => 'noindex' === \WPSEO_Taxonomy_Meta::get_term_meta( $id, $tax, 'wpseo_noindex' ),
		);
		return array( 'term_id' => $id, 'taxonomy' => $tax, 'seo' => $out );
	}

	/**
	 * @param array $args Unused.
	 * @return array
	 */
	public function op_get_settings( array $args ): array {
		$opt = get_option( 'wpseo_titles', array() );
		return array( 'settings' => is_array( $opt ) ? $opt : array() );
	}

	/**
	 * @param array $args { post_id, ...fields }.
	 * @return array|WP_Error
	 */
	public function op_update_post_seo( array $args ) {
		$id = isset( $args['post_id'] ) ? absint( $args['post_id'] ) : 0;
		if ( ! $id || ! get_post( $id ) ) {
			return $this->missing_or_not_found( 'post_id', $id, 'post' );
		}
		foreach ( $this->post_map() as $field => $key ) {
			if ( array_key_exists( $field, $args ) ) {
				update_post_meta( $id, $key, (string) $args[ $field ] );
			}
		}
		if ( array_key_exists( 'noindex', $args ) ) {
			update_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', ! empty( $args['noindex'] ) ? '1' : '2' );
		}
		if ( array_key_exists( 'nofollow', $args ) ) {
			update_post_meta( $id, '_yoast_wpseo_meta-robots-nofollow', ! empty( $args['nofollow'] ) ? '1' : '' );
		}
		return $this->op_get_post_seo( array( 'post_id' => $id ) );
	}

	/**
	 * @param array $args { term_id, taxonomy, ...fields }.
	 * @return array|WP_Error
	 */
	public function op_update_term_seo( array $args ) {
		if ( ! class_exists( 'WPSEO_Taxonomy_Meta' ) ) {
			return new WP_Error( 'unsupported', __( 'Term SEO requires WPSEO_Taxonomy_Meta (bundled with Yoast SEO).', 'elphmcp' ), array( 'status' => 409 ) );
		}
		$id  = isset( $args['term_id'] ) ? absint( $args['term_id'] ) : 0;
		$tax = isset( $args['taxonomy'] ) ? sanitize_key( (string) $args['taxonomy'] ) : '';
		if ( ! $id || ! $tax || ! get_term( $id, $tax ) ) {
			return $this->missing_or_not_found( 'term_id', $id, 'term' );
		}
		if ( array_key_exists( 'title', $args ) ) {
			\WPSEO_Taxonomy_Meta::set_value( 'wpseo_title', (string) $args['title'], $id, $tax );
		}
		if ( array_key_exists( 'description', $args ) ) {
			\WPSEO_Taxonomy_Meta::set_value( 'wpseo_desc', (string) $args['description'], $id, $tax );
		}
		if ( array_key_exists( 'noindex', $args ) ) {
			\WPSEO_Taxonomy_Meta::set_value( 'wpseo_noindex', ! empty( $args['noindex'] ) ? 'noindex' : 'default', $id, $tax );
		}
		return $this->op_get_term_seo( array( 'term_id' => $id, 'taxonomy' => $tax ) );
	}

	/**
	 * @param string $field Argument name.
	 * @param int    $id    Id.
	 * @param string $what  Object type.
	 * @return WP_Error
	 */
	private function missing_or_not_found( string $field, int $id, string $what ): WP_Error {
		if ( ! $id ) {
			return new WP_Error( 'missing_argument', sprintf( __( 'Missing required argument: %s.', 'elphmcp' ), $field ), array( 'status' => 400 ) );
		}
		return new WP_Error( 'not_found', sprintf( __( 'No %1$s with id %2$d.', 'elphmcp' ), $what, $id ), array( 'status' => 404 ) );
	}
}
