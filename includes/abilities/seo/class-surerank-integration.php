<?php
/**
 * SureRank integration (free) — two dispatcher tools (surerank-read /
 * surerank-write).
 *
 * CONFIDENCE NOTE: SureRank is a newer, less-documented SEO plugin than the
 * others in this directory. This adapter assumes a single `surerank_settings`
 * post/term meta array (the pattern Slim SEO also uses), which is a
 * reasonable default for a plugin this shape but has NOT been verified
 * against a live install the way Slim SEO's field map was. Treat the field
 * names here as a starting point — verify against a real SureRank site
 * before relying on this adapter, and update this file (like the Astra
 * skill, this should become a living doc as findings come in).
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
class ELPHMCP_SureRank_Integration extends ELPHMCP_SEO_Integration {

	const META_KEY = 'surerank_settings';

	/** @return string */
	public function id(): string {
		return 'surerank';
	}

	/** @return string */
	public function label(): string {
		return 'SureRank';
	}

	/** @return bool */
	public function is_active(): bool {
		return defined( 'SURERANK_VERSION' ) || defined( 'SURERANK_FILE' ) || class_exists( 'SureRank\\Inc\\Plugin' );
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
				'desc' => 'Get a post\'s SureRank metadata by { post_id } (title, description, canonical, noindex, nofollow, og_image). See this file\'s header: field names are a best-effort default, not yet live-verified.',
			),
			'get-term-seo'    => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_term_seo' ),
				'perm' => $edit_posts,
				'desc' => 'Get a term\'s SureRank metadata by { term_id }.',
			),
			'get-settings'    => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_settings' ),
				'perm' => $manage,
				'desc' => 'Get SureRank\'s site-wide settings (the surerank_settings option).',
			),
			'update-post-seo' => array(
				'mode' => 'write',
				'run'  => array( $this, 'op_update_post_seo' ),
				'perm' => $edit_posts,
				'desc' => 'Update a post\'s SureRank metadata: { post_id, title?, description?, canonical?, noindex?, nofollow?, og_image? }. Only provided fields change.',
			),
			'update-term-seo' => array(
				'mode' => 'write',
				'run'  => array( $this, 'op_update_term_seo' ),
				'perm' => $edit_posts,
				'desc' => 'Update a term\'s SureRank metadata: { term_id, title?, description?, ... }.',
			),
		);
	}

	/** Unified field => assumed SureRank meta-array key. */
	private function map(): array {
		return array(
			'title'       => 'page_title',
			'description' => 'page_description',
			'canonical'   => 'canonical_url',
			'og_image'    => 'facebook_image_url',
		);
	}

	protected function recordable_meta_keys( string $object ): array {
		return array( self::META_KEY );
	}

	/**
	 * @param array $data Stored meta array.
	 * @return array<string,mixed>
	 */
	private function read_view( array $data ): array {
		$out = array();
		foreach ( $this->map() as $field => $key ) {
			$out[ $field ] = isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ? (string) $data[ $key ] : '';
		}
		$out['noindex']  = ! empty( $data['no_index'] );
		$out['nofollow'] = ! empty( $data['no_follow'] );
		return $out;
	}

	/**
	 * @param array $current Existing meta.
	 * @param array $args    Operation arguments.
	 * @return array
	 */
	private function apply( array $current, array $args ): array {
		foreach ( $this->map() as $field => $key ) {
			if ( array_key_exists( $field, $args ) ) {
				$current[ $key ] = (string) $args[ $field ];
			}
		}
		if ( array_key_exists( 'noindex', $args ) ) {
			$current['no_index'] = ! empty( $args['noindex'] );
		}
		if ( array_key_exists( 'nofollow', $args ) ) {
			$current['no_follow'] = ! empty( $args['nofollow'] );
		}
		return $current;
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
		$data = get_post_meta( $id, self::META_KEY, true );
		return array( 'post_id' => $id, 'seo' => $this->read_view( is_array( $data ) ? $data : array() ) );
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
		$data = get_term_meta( $id, self::META_KEY, true );
		return array( 'term_id' => $id, 'seo' => $this->read_view( is_array( $data ) ? $data : array() ) );
	}

	/**
	 * @param array $args Unused.
	 * @return array
	 */
	public function op_get_settings( array $args ): array {
		$opt = get_option( self::META_KEY, array() );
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
		$current = get_post_meta( $id, self::META_KEY, true );
		$merged  = $this->apply( is_array( $current ) ? $current : array(), $args );
		update_post_meta( $id, self::META_KEY, $merged );
		return array( 'updated' => true, 'post_id' => $id, 'seo' => $this->read_view( $merged ) );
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
		$current = get_term_meta( $id, self::META_KEY, true );
		$merged  = $this->apply( is_array( $current ) ? $current : array(), $args );
		update_term_meta( $id, self::META_KEY, $merged );
		return array( 'updated' => true, 'term_id' => $id, 'seo' => $this->read_view( $merged ) );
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
