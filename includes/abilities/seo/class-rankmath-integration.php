<?php
/**
 * Rank Math integration (free) — two dispatcher tools (rankmath-read /
 * rankmath-write) over Rank Math's `rank_math_*` post/term meta.
 *
 * Unlike Yoast, Rank Math stores term SEO as plain term meta under the same
 * key prefix as post meta, so both object types share one field map.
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
class ELPHMCP_RankMath_Integration extends ELPHMCP_SEO_Integration {

	/** @return string */
	public function id(): string {
		return 'rankmath';
	}

	/** @return string */
	public function label(): string {
		return 'Rank Math';
	}

	/** @return bool */
	public function is_active(): bool {
		return defined( 'RANK_MATH_VERSION' );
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
				'desc' => 'Get a post\'s Rank Math SEO metadata by { post_id } (title, description, canonical, noindex, nofollow, focus_keyword, og_image).',
			),
			'get-term-seo'    => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_term_seo' ),
				'perm' => $edit_posts,
				'desc' => 'Get a term\'s Rank Math SEO metadata by { term_id }.',
			),
			'get-settings'    => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_settings' ),
				'perm' => $manage,
				'desc' => 'Get Rank Math\'s site-wide title/meta settings.',
			),
			'update-post-seo' => array(
				'mode' => 'write',
				'run'  => array( $this, 'op_update_post_seo' ),
				'perm' => $edit_posts,
				'desc' => 'Update a post\'s Rank Math SEO metadata: { post_id, title?, description?, canonical?, noindex?, nofollow?, focus_keyword?, og_image?, og_image_id? }. Only provided fields change.',
			),
			'update-term-seo' => array(
				'mode' => 'write',
				'run'  => array( $this, 'op_update_term_seo' ),
				'perm' => $edit_posts,
				'desc' => 'Update a term\'s Rank Math SEO metadata: { term_id, title?, description?, ... }.',
			),
		);
	}

	/** Unified field => Rank Math meta key (shared by posts and terms). */
	private function map(): array {
		return array(
			'title'          => 'rank_math_title',
			'description'    => 'rank_math_description',
			'canonical'      => 'rank_math_canonical_url',
			'focus_keyword'  => 'rank_math_focus_keyword',
			'og_image'       => 'rank_math_facebook_image',
			'og_image_id'    => 'rank_math_facebook_image_id',
		);
	}

	protected function recordable_meta_keys( string $object ): array {
		$keys   = array_values( $this->map() );
		$keys[] = 'rank_math_robots';
		return $keys;
	}

	/**
	 * @param int    $id     Post or term ID.
	 * @param bool   $is_term Whether to read term meta.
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
		$robots           = $get( $id, 'rank_math_robots' );
		$robots           = is_array( $robots ) ? $robots : array();
		$out['noindex']   = in_array( 'noindex', $robots, true );
		$out['nofollow']  = in_array( 'nofollow', $robots, true );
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
		if ( array_key_exists( 'noindex', $args ) || array_key_exists( 'nofollow', $args ) ) {
			$get      = $is_term
				? static function ( $id, $key ) { return get_term_meta( $id, $key, true ); }
				: static function ( $id, $key ) { return get_post_meta( $id, $key, true ); };
			$robots   = $get( $id, 'rank_math_robots' );
			$robots   = is_array( $robots ) ? $robots : array();
			$noindex  = array_key_exists( 'noindex', $args ) ? ! empty( $args['noindex'] ) : in_array( 'noindex', $robots, true );
			$nofollow = array_key_exists( 'nofollow', $args ) ? ! empty( $args['nofollow'] ) : in_array( 'nofollow', $robots, true );

			$robots = array_diff( $robots, array( 'noindex', 'nofollow' ) );
			if ( $noindex ) {
				$robots[] = 'noindex';
			}
			if ( $nofollow ) {
				$robots[] = 'nofollow';
			}
			$update( $id, 'rank_math_robots', array_values( $robots ) );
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
		$opt = get_option( 'rank-math-options-titles', array() );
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
