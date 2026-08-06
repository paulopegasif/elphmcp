<?php
/**
 * Unified SEO meta read/write across the common SEO plugins, with a
 * plugin-agnostic fallback.
 *
 * This is the built-in layer the SEO toolkit (`class-seo-abilities.php`)
 * uses directly. It is intentionally lighter than the per-plugin adapters
 * under `includes/abilities/seo/` (Yoast/RankMath/.../Slim SEO): those are
 * two-dispatcher tools for driving one specific plugin's full settings
 * surface, while this class only needs read + a single write (the social
 * image) and has to work even when no recognized SEO plugin is active.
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
class ELPHMCP_Seo_Meta {

	/**
	 * Generic fallback meta key used when no recognized SEO plugin is active.
	 */
	const FALLBACK_KEY = '_elphmcp_seo_meta';

	/**
	 * Reads the effective SEO meta for a post — title, description,
	 * canonical, and social (og) image — trying, in order, Yoast, Rank
	 * Math, and the plugin-agnostic fallback key.
	 *
	 * @param int $post_id Post ID.
	 * @return array{title:string,description:string,canonical:string,og_image:string,og_image_id:int,source:string}
	 */
	public static function read( int $post_id ): array {
		$fallback = get_post_meta( $post_id, self::FALLBACK_KEY, true );
		$fallback = is_array( $fallback ) ? $fallback : array();

		$sources = array(
			'yoast'    => array(
				'title'       => '_yoast_wpseo_title',
				'description' => '_yoast_wpseo_metadesc',
				'canonical'   => '_yoast_wpseo_canonical',
				'og_image'    => '_yoast_wpseo_opengraph-image',
				'og_image_id' => '_yoast_wpseo_opengraph-image-id',
			),
			'rankmath' => array(
				'title'       => 'rank_math_title',
				'description' => 'rank_math_description',
				'canonical'   => 'rank_math_canonical_url',
				'og_image'    => 'rank_math_facebook_image',
				'og_image_id' => 'rank_math_facebook_image_id',
			),
		);

		foreach ( $sources as $source => $map ) {
			$title = (string) get_post_meta( $post_id, $map['title'], true );
			$desc  = (string) get_post_meta( $post_id, $map['description'], true );
			if ( '' === $title && '' === $desc ) {
				continue;
			}
			return array(
				'title'       => $title,
				'description' => $desc,
				'canonical'   => (string) get_post_meta( $post_id, $map['canonical'], true ),
				'og_image'    => (string) get_post_meta( $post_id, $map['og_image'], true ),
				'og_image_id' => (int) get_post_meta( $post_id, $map['og_image_id'], true ),
				'source'      => $source,
			);
		}

		return array(
			'title'       => (string) ( $fallback['title'] ?? '' ),
			'description' => (string) ( $fallback['description'] ?? '' ),
			'canonical'   => (string) ( $fallback['canonical'] ?? '' ),
			'og_image'    => (string) ( $fallback['og_image'] ?? '' ),
			'og_image_id' => (int) ( $fallback['og_image_id'] ?? 0 ),
			'source'      => 'fallback',
		);
	}

	/**
	 * Sets the social share (Open Graph) image, writing to whichever
	 * recognized SEO plugin is active, else the plugin-agnostic fallback key.
	 * Also mirrors into the post's featured image when it has none, since
	 * that is the most common source WordPress core itself falls back to.
	 *
	 * @param int $post_id       Post ID.
	 * @param int $attachment_id Media Library attachment ID.
	 * @return array{written_to:string,image_url:string}|\WP_Error
	 */
	public static function write_social_image( int $post_id, int $attachment_id ) {
		$url = wp_get_attachment_url( $attachment_id );
		if ( ! $url ) {
			return new WP_Error( 'elphmcp_invalid_attachment', __( 'Attachment ID does not resolve to an image.', 'elphmcp' ) );
		}

		$written_to = 'fallback';

		if ( defined( 'WPSEO_VERSION' ) ) {
			update_post_meta( $post_id, '_yoast_wpseo_opengraph-image', $url );
			update_post_meta( $post_id, '_yoast_wpseo_opengraph-image-id', $attachment_id );
			$written_to = 'yoast';
		} elseif ( class_exists( 'RankMath' ) ) {
			update_post_meta( $post_id, 'rank_math_facebook_image', $url );
			update_post_meta( $post_id, 'rank_math_facebook_image_id', $attachment_id );
			update_post_meta( $post_id, 'rank_math_twitter_image', $url );
			$written_to = 'rankmath';
		} else {
			$fallback               = get_post_meta( $post_id, self::FALLBACK_KEY, true );
			$fallback               = is_array( $fallback ) ? $fallback : array();
			$fallback['og_image']    = $url;
			$fallback['og_image_id'] = $attachment_id;
			update_post_meta( $post_id, self::FALLBACK_KEY, $fallback );
		}

		if ( ! has_post_thumbnail( $post_id ) ) {
			set_post_thumbnail( $post_id, $attachment_id );
		}

		return array(
			'written_to' => $written_to,
			'image_url'  => $url,
		);
	}
}
