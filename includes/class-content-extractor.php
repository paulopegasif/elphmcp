<?php
/**
 * Readable-text extraction from a page tree.
 *
 * Shared by the SEO and Accessibility toolkits: walks an Elementor element
 * tree (classic + atomic widgets) or falls back to classic/Gutenberg
 * post_content, and produces a normalized view — plain text, heading
 * outline, images, links — that the audits and generators reason over
 * instead of each re-parsing the raw tree.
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
class ELPHMCP_Content_Extractor {

	/**
	 * Extract normalized content for a post, auto-detecting Elementor vs.
	 * classic/Gutenberg content.
	 *
	 * @param int        $post_id  Target post.
	 * @param array|null $elements Elementor elements array, when already known
	 *                             (avoids a second `_elementor_data` read).
	 * @return array{title:string,text:string,headings:array,images:array,links:array,word_count:int,is_elementor:bool}
	 */
	public static function extract( int $post_id, ?array $elements = null ): array {
		$post  = function_exists( 'get_post' ) ? get_post( $post_id ) : null;
		$title = $post ? (string) get_the_title( $post ) : '';

		if ( null === $elements ) {
			$elements = self::maybe_elementor_elements( $post_id );
		}

		$acc = $elements ? self::from_elements( $elements ) : self::from_html( $post ? (string) $post->post_content : '' );

		$acc['title']        = $title;
		$acc['word_count']   = self::count_words( $acc['text'] );
		$acc['is_elementor'] = (bool) $elements;

		return $acc;
	}

	/**
	 * Reads `_elementor_data` for a post via the data layer when Elementor
	 * built it, else null.
	 *
	 * @param int $post_id Post ID.
	 * @return array|null
	 */
	private static function maybe_elementor_elements( int $post_id ): ?array {
		if ( ! function_exists( 'get_post_meta' ) || ! get_post_meta( $post_id, '_elementor_data', true ) ) {
			return null;
		}
		if ( ! class_exists( 'ELPHMCP_Data' ) ) {
			return null;
		}
		$data     = new ELPHMCP_Data();
		$elements = $data->get_page_data( $post_id );
		return is_array( $elements ) ? $elements : null;
	}

	/**
	 * Walk an Elementor elements array (classic + atomic widgets).
	 *
	 * @param array $elements Elementor elements array.
	 * @return array{text:string,headings:array,images:array,links:array}
	 */
	public static function from_elements( array $elements ): array {
		$acc = array(
			'text_parts' => array(),
			'headings'   => array(),
			'images'     => array(),
			'links'      => array(),
		);
		self::walk_elements( $elements, $acc );

		return array(
			'text'     => trim( implode( ' ', $acc['text_parts'] ) ),
			'headings' => $acc['headings'],
			'images'   => $acc['images'],
			'links'    => $acc['links'],
		);
	}

	/**
	 * Recursive element walker.
	 *
	 * @param array $elements Elements.
	 * @param array $acc      Accumulator (by reference).
	 */
	private static function walk_elements( array $elements, array &$acc ): void {
		foreach ( $elements as $el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			$wt = isset( $el['widgetType'] ) ? (string) $el['widgetType'] : '';
			$s  = ( isset( $el['settings'] ) && is_array( $el['settings'] ) ) ? $el['settings'] : array();
			$id = isset( $el['id'] ) ? (string) $el['id'] : '';

			// Classic heading.
			if ( 'heading' === $wt && ! empty( $s['title'] ) && is_string( $s['title'] ) ) {
				$text = self::strip( $s['title'] );
				if ( '' !== $text ) {
					$tag                = ( ! empty( $s['header_size'] ) && is_string( $s['header_size'] ) ) ? $s['header_size'] : 'h2';
					$acc['headings'][]  = array(
						'tag'        => $tag,
						'text'       => $text,
						'element_id' => $id,
					);
					$acc['text_parts'][] = $text;
				}
			}

			// Classic text-bearing fields.
			foreach ( array( 'editor', 'text', 'description_text', 'testimonial_content', 'caption' ) as $tk ) {
				if ( ! empty( $s[ $tk ] ) && is_string( $s[ $tk ] ) ) {
					$text = self::strip( $s[ $tk ] );
					if ( '' !== $text ) {
						$acc['text_parts'][] = $text;
					}
				}
			}

			// Classic image.
			if ( ( 'image' === $wt || 'theme-site-logo' === $wt ) && isset( $s['image'] ) && is_array( $s['image'] ) ) {
				$acc['images'][] = array(
					'id'         => $s['image']['id'] ?? null,
					'url'        => $s['image']['url'] ?? '',
					'alt'        => $s['image']['alt'] ?? '',
					'element_id' => $id,
				);
			}

			// Classic link.
			if ( isset( $s['link']['url'] ) && '' !== $s['link']['url'] ) {
				$acc['links'][] = array(
					'url'        => (string) $s['link']['url'],
					'text'       => self::nearest_text_label( $s ),
					'element_id' => $id,
				);
			}

			// Atomic (Elementor 4.0+) widgets.
			switch ( $wt ) {
				case 'e-heading':
					$text = self::atomic_scalar( $s['title'] ?? null );
					if ( '' !== $text ) {
						$tag                 = self::atomic_scalar( $s['tag'] ?? null );
						$acc['headings'][]   = array(
							'tag'        => ( '' !== $tag ) ? $tag : 'h2',
							'text'       => self::strip( $text ),
							'element_id' => $id,
						);
						$acc['text_parts'][] = self::strip( $text );
					}
					break;
				case 'e-paragraph':
					$text = self::strip( self::atomic_scalar( $s['paragraph'] ?? null ) );
					if ( '' !== $text ) {
						$acc['text_parts'][] = $text;
					}
					break;
				case 'e-button':
					$text = self::strip( self::atomic_scalar( $s['text'] ?? null ) );
					if ( '' !== $text ) {
						$acc['text_parts'][] = $text;
					}
					break;
				case 'e-image':
					$img = self::atomic_image( $s['image'] ?? null );
					if ( null !== $img ) {
						$acc['images'][] = array(
							'id'         => $img['id'] ?? null,
							'url'        => $img['url'] ?? '',
							'alt'        => self::atomic_scalar( $s['alt'] ?? null ),
							'element_id' => $id,
						);
					}
					break;
			}
			if ( isset( $s['link']['$$type'] ) ) {
				$url = self::atomic_scalar( $s['link'] );
				if ( '' !== $url ) {
					$acc['links'][] = array(
						'url'        => $url,
						'text'       => self::nearest_text_label( $s ),
						'element_id' => $id,
					);
				}
			}

			if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
				self::walk_elements( $el['elements'], $acc );
			}
		}
	}

	/**
	 * Best-effort link text: prefers a sibling text/title field on the same
	 * widget's settings, else empty (caller treats empty as "unlabeled").
	 *
	 * @param array $settings Widget settings.
	 * @return string
	 */
	private static function nearest_text_label( array $settings ): string {
		foreach ( array( 'title', 'text', 'editor' ) as $k ) {
			if ( ! empty( $settings[ $k ] ) && is_string( $settings[ $k ] ) ) {
				return self::strip( $settings[ $k ] );
			}
		}
		return '';
	}

	/**
	 * Fallback for non-Elementor content: strip HTML from post_content.
	 *
	 * @param string $html Raw post_content.
	 * @return array{text:string,headings:array,images:array,links:array}
	 */
	public static function from_html( string $html ): array {
		$headings = array();
		if ( preg_match_all( '/<h([1-6])[^>]*>(.*?)<\/h\1>/is', $html, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $h ) {
				$text = self::strip( $h[2] );
				if ( '' !== $text ) {
					$headings[] = array(
						'tag'        => 'h' . $h[1],
						'text'       => $text,
						'element_id' => '',
					);
				}
			}
		}

		$images = array();
		if ( preg_match_all( '/<img[^>]*>/i', $html, $m ) ) {
			foreach ( $m[0] as $tag ) {
				$src = '';
				$alt = '';
				if ( preg_match( '/src=["\']([^"\']*)["\']/i', $tag, $mm ) ) {
					$src = $mm[1];
				}
				if ( preg_match( '/alt=["\']([^"\']*)["\']/i', $tag, $mm ) ) {
					$alt = $mm[1];
				}
				$images[] = array(
					'id'         => null,
					'url'        => $src,
					'alt'        => $alt,
					'element_id' => '',
				);
			}
		}

		$links = array();
		if ( preg_match_all( '/<a\s[^>]*href=["\']([^"\']*)["\'][^>]*>(.*?)<\/a>/is', $html, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $a ) {
				$links[] = array(
					'url'        => $a[1],
					'text'       => self::strip( $a[2] ),
					'element_id' => '',
				);
			}
		}

		return array(
			'text'     => self::strip( $html ),
			'headings' => $headings,
			'images'   => $images,
			'links'    => $links,
		);
	}

	/**
	 * Strips tags/entities/whitespace down to plain readable text.
	 *
	 * @param string $html HTML or plain text.
	 * @return string
	 */
	public static function strip( string $html ): string {
		$text = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $html ) : strip_tags( $html );
		if ( function_exists( 'html_entity_decode' ) ) {
			$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
		}
		return trim( (string) preg_replace( '/\s+/', ' ', $text ) );
	}

	/**
	 * Truncates to a max length on a word boundary, with an ellipsis.
	 *
	 * @param string $text Text.
	 * @param int    $max  Max length.
	 * @return string
	 */
	public static function snippet_safe( string $text, int $max ): string {
		$text = trim( (string) preg_replace( '/\s+/', ' ', $text ) );
		$len  = function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
		if ( $len <= $max ) {
			return $text;
		}
		$cut = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max - 1 ) : substr( $text, 0, $max - 1 );
		$sp  = strrpos( $cut, ' ' );
		if ( false !== $sp && $sp > (int) ( $max * 0.6 ) ) {
			$cut = substr( $cut, 0, $sp );
		}
		return rtrim( $cut ) . '…';
	}

	/**
	 * @param string $text Plain text.
	 * @return int
	 */
	public static function count_words( string $text ): int {
		$text = trim( $text );
		if ( '' === $text ) {
			return 0;
		}
		return count( preg_split( '/\s+/', $text ) );
	}

	/**
	 * Unwraps an atomic ($$type-wrapped) prop to a scalar string.
	 *
	 * @param mixed $prop Atomic prop or plain value.
	 * @return string
	 */
	private static function atomic_scalar( $prop ): string {
		if ( is_string( $prop ) ) {
			return $prop;
		}
		if ( is_array( $prop ) && isset( $prop['$$type'] ) && class_exists( 'ELPHMCP_Atomic_Props' ) ) {
			$value = ELPHMCP_Atomic_Props::unwrap( $prop );
			return is_string( $value ) ? $value : '';
		}
		return '';
	}

	/**
	 * Unwraps an atomic image prop to { id, url }, or null.
	 *
	 * @param mixed $prop Atomic image prop.
	 * @return array{id:mixed,url:mixed}|null
	 */
	private static function atomic_image( $prop ): ?array {
		if ( ! is_array( $prop ) || ! isset( $prop['$$type'] ) || ! class_exists( 'ELPHMCP_Atomic_Props' ) ) {
			return null;
		}
		$image = ELPHMCP_Atomic_Props::unwrap( $prop );
		return ( is_array( $image ) && ( ! empty( $image['id'] ) || ! empty( $image['url'] ) ) ) ? $image : null;
	}
}
