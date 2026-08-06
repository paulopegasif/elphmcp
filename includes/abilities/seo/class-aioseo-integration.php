<?php
/**
 * All in One SEO (AIOSEO) integration (free) — two dispatcher tools
 * (aioseo-read / aioseo-write).
 *
 * Unlike every other adapter in this directory, AIOSEO v4+ does NOT store
 * per-post/per-term SEO in post/term meta — it uses its own custom tables
 * (`{prefix}aioseo_posts`, `{prefix}aioseo_terms`), one row per object,
 * upserted via $wpdb rather than update_post_meta()/update_term_meta().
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
class ELPHMCP_AIOSEO_Integration extends ELPHMCP_SEO_Integration {

	/** @return string */
	public function id(): string {
		return 'aioseo';
	}

	/** @return string */
	public function label(): string {
		return 'All in One SEO';
	}

	/** @return bool */
	public function is_active(): bool {
		return defined( 'AIOSEO_VERSION' ) || class_exists( 'AIOSEO\\Plugin\\AIOSEO' );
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
				'desc' => 'Get a post\'s AIOSEO metadata by { post_id } (title, description, canonical, noindex, nofollow, og_image).',
			),
			'get-term-seo'    => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_term_seo' ),
				'perm' => $edit_posts,
				'desc' => 'Get a term\'s AIOSEO metadata by { term_id }.',
			),
			'get-settings'    => array(
				'mode' => 'read',
				'run'  => array( $this, 'op_get_settings' ),
				'perm' => $manage,
				'desc' => 'Get AIOSEO\'s site-wide settings (the aioseo_options option).',
			),
			'update-post-seo' => array(
				'mode' => 'write',
				'run'  => array( $this, 'op_update_post_seo' ),
				'perm' => $edit_posts,
				'desc' => 'Update a post\'s AIOSEO metadata: { post_id, title?, description?, canonical?, noindex?, nofollow?, og_image? }. Only provided fields change. AIOSEO stores this in its own database table, not post meta.',
			),
			'update-term-seo' => array(
				'mode' => 'write',
				'run'  => array( $this, 'op_update_term_seo' ),
				'perm' => $edit_posts,
				'desc' => 'Update a term\'s AIOSEO metadata: { term_id, title?, description?, ... }.',
			),
		);
	}

	/**
	 * AIOSEO writes go straight to its own table (recorded on the raw row
	 * below rather than through the base's meta-key ledger snapshot, since
	 * there is no meta to snapshot).
	 */
	protected function recordable_meta_keys( string $object ): array {
		return array();
	}

	/**
	 * @param object|null $row DB row.
	 * @return array<string,mixed>
	 */
	private function read_view( $row ): array {
		return array(
			'title'       => (string) ( $row->title ?? '' ),
			'description' => (string) ( $row->description ?? '' ),
			'canonical'   => (string) ( $row->canonical_url ?? '' ),
			'noindex'     => ! empty( $row->robots_noindex ),
			'nofollow'    => ! empty( $row->robots_nofollow ),
			'og_image'    => (string) ( $row->og_image_custom_url ?? $row->og_image_url ?? '' ),
		);
	}

	/**
	 * @param array $args Unified fields.
	 * @return array<string,mixed> Column => value.
	 */
	private function apply( array $args ): array {
		$row = array();
		if ( array_key_exists( 'title', $args ) ) {
			$row['title'] = (string) $args['title'];
		}
		if ( array_key_exists( 'description', $args ) ) {
			$row['description'] = (string) $args['description'];
		}
		if ( array_key_exists( 'canonical', $args ) ) {
			$row['canonical_url'] = (string) $args['canonical'];
		}
		if ( array_key_exists( 'noindex', $args ) ) {
			$row['robots_noindex'] = ! empty( $args['noindex'] ) ? 1 : 0;
		}
		if ( array_key_exists( 'nofollow', $args ) ) {
			$row['robots_nofollow'] = ! empty( $args['nofollow'] ) ? 1 : 0;
		}
		if ( array_key_exists( 'og_image', $args ) ) {
			$row['og_image_custom_url'] = (string) $args['og_image'];
		}
		if ( $row ) {
			$row['robots_default'] = 0;
		}
		return $row;
	}

	/**
	 * @param array $args { post_id }.
	 * @return array|WP_Error
	 */
	public function op_get_post_seo( array $args ) {
		global $wpdb;
		$id = isset( $args['post_id'] ) ? absint( $args['post_id'] ) : 0;
		if ( ! $id || ! get_post( $id ) ) {
			return $this->missing_or_not_found( 'post_id', $id, 'post' );
		}
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}aioseo_posts WHERE post_id = %d", $id ) );
		return array( 'post_id' => $id, 'seo' => $this->read_view( $row ) );
	}

	/**
	 * @param array $args { term_id }.
	 * @return array|WP_Error
	 */
	public function op_get_term_seo( array $args ) {
		global $wpdb;
		$id = isset( $args['term_id'] ) ? absint( $args['term_id'] ) : 0;
		if ( ! $id || ! get_term( $id ) ) {
			return $this->missing_or_not_found( 'term_id', $id, 'term' );
		}
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}aioseo_terms WHERE term_id = %d", $id ) );
		return array( 'term_id' => $id, 'seo' => $this->read_view( $row ) );
	}

	/**
	 * @param array $args Unused.
	 * @return array
	 */
	public function op_get_settings( array $args ): array {
		$opt = get_option( 'aioseo_options', array() );
		return array( 'settings' => is_array( $opt ) ? $opt : array() );
	}

	/**
	 * @param array $args { post_id, ...fields }.
	 * @return array|WP_Error
	 */
	public function op_update_post_seo( array $args ) {
		global $wpdb;
		$id = isset( $args['post_id'] ) ? absint( $args['post_id'] ) : 0;
		if ( ! $id || ! get_post( $id ) ) {
			return $this->missing_or_not_found( 'post_id', $id, 'post' );
		}
		$row = $this->apply( $args );
		if ( $row ) {
			$table    = $wpdb->prefix . 'aioseo_posts';
			$existing = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$table} WHERE post_id = %d", $id ) );
			if ( $existing ) {
				$wpdb->update( $table, $row, array( 'post_id' => $id ) );
			} else {
				$wpdb->insert( $table, array_merge( array( 'post_id' => $id ), $row ) );
			}
		}
		return $this->op_get_post_seo( array( 'post_id' => $id ) );
	}

	/**
	 * @param array $args { term_id, ...fields }.
	 * @return array|WP_Error
	 */
	public function op_update_term_seo( array $args ) {
		global $wpdb;
		$id = isset( $args['term_id'] ) ? absint( $args['term_id'] ) : 0;
		if ( ! $id || ! get_term( $id ) ) {
			return $this->missing_or_not_found( 'term_id', $id, 'term' );
		}
		$row = $this->apply( $args );
		if ( $row ) {
			$table    = $wpdb->prefix . 'aioseo_terms';
			$existing = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$table} WHERE term_id = %d", $id ) );
			if ( $existing ) {
				$wpdb->update( $table, $row, array( 'term_id' => $id ) );
			} else {
				$wpdb->insert( $table, array_merge( array( 'term_id' => $id ), $row ) );
			}
		}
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
