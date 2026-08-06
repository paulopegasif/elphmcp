<?php
/**
 * SEOPress integration (free) — two dispatcher tools (seopress-read /
 * seopress-write) over SEOPress's `_seopress_*` post/term meta.
 *
 * SEOPress's robots checkboxes are inverted from the unified `noindex`/
 * `nofollow` fields this adapter exposes: `_seopress_robots_index` = 'yes'
 * means "disable indexing" (i.e. noindex=true), and `_seopress_robots_follow`
 * = 'yes' means "disable following" (i.e. nofollow=true). The mapping
 * accounts for that inversion.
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
class ELPHMCP_SEOPress_Integration extends ELPHMCP_SEO_Integration {

	/** @return string */
	public function id(): string {
		return 'seopress';
	}

	/** @return string */
	public function label(): string {
		return 'SEOPress';
	}

	/** @return bool */
	public function is_active(): bool {
		return defined( 'SEOPRESS_VERSION' );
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
				'desc' => 'Get a post\'s SEOPress metadata by { post_id } (title, description, canonical, noindex, nofollow, og_image).',
			),
			'get-term-seo'    => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_term_seo' ),
				'perm' => $edit_posts,
				'desc' => 'Get a term\'s SEOPress metadata by { term_id }.',
			),
			'get-settings'    => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_settings' ),
				'perm' => $manage,
				'desc' => 'Get SEOPress\'s site-wide title settings (the seopress_titles_option_name option).',
			),
			'update-post-seo' => array(
				'mode' => 'write',
				'run'  => array( $this, 'op_update_post_seo' ),
				'perm' => $edit_posts,
				'desc' => 'Update a post\'s SEOPress metadata: { post_id, title?, description?, canonical?, noindex?, nofollow?, og_image? }. Only provided fields change.',
			),
			'update-term-seo' => array(
				'mode' => 'write',
				'run'  => array( $this, 'op_update_term_seo' ),
				'perm' => $edit_posts,
				'desc' => 'Update a term\'s SEOPress metadata: { term_id, title?, description?, ... }.',
			),
		);
	}

	/** Unified field => SEOPress meta key. */
	private function map(): array {
		return array(
			'title'       => '_seopress_titles_title',
			'description' => '_seopress_titles_desc',
			'canonical'   => '_seopress_robots_canonical',
			'og_image'    => '_seopress_social_fb_img',
		);
	}

	protected function recordable_meta_keys( string $object ): array {
		return array_merge( array_values( $this->map() ), array( '_seopress_robots_index', '_seopress_robots_follow' ) );
	}

	/**
	 * @param int  $id      Post or term ID.
	 * @param bool $is_term Whether to read term meta.
	 * @return array<string,mixed>
	 */
	private function read_view( int $id, bool $is_term ): array {
		$get = $is_term
			? static function ( $id, $key ) { return get_term_meta( $id, $key, true ); }
			: static function ( $id, $key ) { return get_post_meta( $id, $key, true ); };

		$out = array();
		foreach ( $this->map() as $field => $key ) {
			$out[ $field ] = (string) $get( $id, $key );
		}
		$out['noindex']  = 'yes' === (string) $get( $id, '_seopress_robots_index' );
		$out['nofollow'] = 'yes' === (string) $get( $id, '_seopress_robots_follow' );
		return $out;
	}

	/**
	 * @param int   $id      Post or term ID.
	 * @param bool  $is_term Whether to write term meta.
	 * @param array $args    Field values.
	 */
	private function apply( int $id, bool $is_term, array $args ): void {
		$update = $is_term
			? static function ( $id, $key, $val ) { update_term_meta( $id, $key, $val ); }
			: static function ( $id, $key, $val ) { update_post_meta( $id, $key, $val ); };

		foreach ( $this->map() as $field => $key ) {
			if ( array_key_exists( $field, $args ) ) {
				$update( $id, $key, (string) $args[ $field ] );
			}
		}
		if ( array_key_exists( 'noindex', $args ) ) {
			$update( $id, '_seopress_robots_index', ! empty( $args['noindex'] ) ? 'yes' : '' );
		}
		if ( array_key_exists( 'nofollow', $args ) ) {
			$update( $id, '_seopress_robots_follow', ! empty( $args['nofollow'] ) ? 'yes' : '' );
		}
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
		return array( 'post_id' => $id, 'seo' => $this->read_view( $id, false ) );
	}

	/**
	 * @param array $args { term_id }.
	 * @return array|WP_Error
	 */
	public function op_get_term_seo( array $args ) {
		$id = isset( $args['term_id'] ) ? absint( $args['term_id'] ) : 0;
		if ( ! $id || ! get_term( $id ) ) {
			return $this->missing_or_not_found( 'term_id', $id, 'term' );
		}
		return array( 'term_id' => $id, 'seo' => $this->read_view( $id, true ) );
	}

	/**
	 * @param array $args Unused.
	 * @return array
	 */
	public function op_get_settings( array $args ): array {
		$opt = get_option( 'seopress_titles_option_name', array() );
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
		$this->apply( $id, false, $args );
		return $this->op_get_post_seo( array( 'post_id' => $id ) );
	}

	/**
	 * @param array $args { term_id, ...fields }.
	 * @return array|WP_Error
	 */
	public function op_update_term_seo( array $args ) {
		$id = isset( $args['term_id'] ) ? absint( $args['term_id'] ) : 0;
		if ( ! $id || ! get_term( $id ) ) {
			return $this->missing_or_not_found( 'term_id', $id, 'term' );
		}
		$this->apply( $id, true, $args );
		return $this->op_get_term_seo( array( 'term_id' => $id ) );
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
