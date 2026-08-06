<?php
/**
 * SEO toolkit — 5 read/generator MCP abilities over the Elementor + WP
 * content layer. No external API: pure PHP over ELPHMCP_Content_Extractor
 * and ELPHMCP_Seo_Meta. `audit-page-seo` and `extract-keywords` are
 * read-only; `generate-meta-tags` and `generate-schema-markup` are
 * proposal-only (never write); `set-social-image` is the one write op.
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
class ELPHMCP_Seo_Abilities {

	/** @var string[] */
	private $ability_names = array();

	/** @var ELPHMCP_Data */
	private $data;

	/** Common English stop words, filtered out of keyword extraction. */
	const STOP_WORDS = array(
		'a', 'an', 'the', 'and', 'or', 'but', 'if', 'then', 'else', 'of', 'in', 'on', 'at', 'to', 'for',
		'with', 'without', 'by', 'from', 'up', 'down', 'is', 'are', 'was', 'were', 'be', 'been', 'being',
		'this', 'that', 'these', 'those', 'it', 'its', 'as', 'we', 'you', 'your', 'our', 'their', 'they',
		'i', 'he', 'she', 'his', 'her', 'them', 'not', 'no', 'so', 'do', 'does', 'did', 'can', 'will',
		'would', 'should', 'could', 'have', 'has', 'had', 'about', 'into', 'over', 'more', 'most', 'all',
	);

	public function __construct( ELPHMCP_Data $data ) {
		$this->data = $data;
	}

	public function get_ability_names(): array {
		return $this->ability_names;
	}

	public function register(): void {
		$this->register_audit_page_seo();
		$this->register_generate_meta_tags();
		$this->register_generate_schema_markup();
		$this->register_extract_keywords();
		$this->register_set_social_image();
	}

	public function can_read(): bool {
		return current_user_can( 'edit_posts' );
	}

	public function can_write(): bool {
		return current_user_can( 'edit_posts' ) && current_user_can( 'upload_files' );
	}

	// ---------------------------------------------------------------
	// audit-page-seo
	// ---------------------------------------------------------------

	private function register_audit_page_seo(): void {
		$this->ability_names[] = 'elphmcp/audit-page-seo';
		elphmcp_register_ability(
			'elphmcp/audit-page-seo',
			array(
				'label'               => __( 'Audit Page SEO', 'elphmcp' ),
				'description'         => __( 'Scored on-page SEO report for one post: H1 presence, title/meta-description length, canonical presence, heading hierarchy, image alt coverage, internal link count, word count, and optional target-keyword usage. Read-only.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_audit_page_seo' ),
				'permission_callback' => array( $this, 'can_read' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer', 'description' => __( 'Target post ID.', 'elphmcp' ) ),
						'keyword' => array( 'type' => 'string', 'description' => __( 'Optional target keyword to check usage of.', 'elphmcp' ) ),
					),
					'required'   => array( 'post_id' ),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'score'    => array( 'type' => 'integer' ),
						'grade'    => array( 'type' => 'string' ),
						'findings' => array( 'type' => 'array' ),
					),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_audit_page_seo( $input ) {
		$post_id = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
		if ( $post_id <= 0 || ! get_post( $post_id ) ) {
			return new WP_Error( 'elphmcp_invalid_post', __( 'post_id does not resolve to a post.', 'elphmcp' ) );
		}
		return $this->run_audit_seo( $post_id, isset( $input['keyword'] ) ? (string) $input['keyword'] : '' );
	}

	/**
	 * Core report builder — also called directly by ELPHMCP_Page_Snapshot_Pro,
	 * bypassing the MCP permission wrapper (the snapshot already checked its
	 * own caller's permission).
	 *
	 * @param int    $post_id Post ID.
	 * @param string $keyword Optional target keyword.
	 * @return array{score:int,grade:string,findings:array}
	 */
	public function run_audit_seo( int $post_id, string $keyword = '' ): array {
		$content = ELPHMCP_Content_Extractor::extract( $post_id );
		$meta    = ELPHMCP_Seo_Meta::read( $post_id );
		$title   = ( '' !== $meta['title'] ) ? $meta['title'] : $content['title'];

		$findings = array();
		$critical = 0;
		$warning  = 0;

		$h1s = array_values( array_filter( $content['headings'], static function ( $h ) {
			return 'h1' === strtolower( (string) ( $h['tag'] ?? '' ) );
		} ) );
		if ( 0 === count( $h1s ) ) {
			$findings[] = self::finding( 'no_h1', 'critical', __( 'Page has no H1 heading.', 'elphmcp' ) );
			++$critical;
		} elseif ( count( $h1s ) > 1 ) {
			$findings[] = self::finding( 'multiple_h1', 'warning', __( 'Page has more than one H1 heading.', 'elphmcp' ) );
			++$warning;
		} else {
			$findings[] = self::finding( 'h1', 'pass', __( 'Exactly one H1 heading.', 'elphmcp' ) );
		}

		$title_len = function_exists( 'mb_strlen' ) ? mb_strlen( $title ) : strlen( $title );
		if ( '' === $title ) {
			$findings[] = self::finding( 'title_missing', 'critical', __( 'No SEO title set.', 'elphmcp' ) );
			++$critical;
		} elseif ( $title_len > 60 ) {
			$findings[] = self::finding( 'title_too_long', 'warning', sprintf( __( 'Title is %d characters; search engines typically truncate past ~60.', 'elphmcp' ), $title_len ) );
			++$warning;
		} elseif ( $title_len < 15 ) {
			$findings[] = self::finding( 'title_too_short', 'warning', __( 'Title is very short — consider making it more descriptive.', 'elphmcp' ) );
			++$warning;
		} else {
			$findings[] = self::finding( 'title', 'pass', __( 'Title length is within range.', 'elphmcp' ) );
		}

		$desc_len = function_exists( 'mb_strlen' ) ? mb_strlen( $meta['description'] ) : strlen( $meta['description'] );
		if ( '' === $meta['description'] ) {
			$findings[] = self::finding( 'description_missing', 'critical', __( 'No meta description set.', 'elphmcp' ) );
			++$critical;
		} elseif ( $desc_len > 155 ) {
			$findings[] = self::finding( 'description_too_long', 'warning', sprintf( __( 'Meta description is %d characters; typically truncated past ~155.', 'elphmcp' ), $desc_len ) );
			++$warning;
		} elseif ( $desc_len < 50 ) {
			$findings[] = self::finding( 'description_too_short', 'warning', __( 'Meta description is short — there is room to be more compelling.', 'elphmcp' ) );
			++$warning;
		} else {
			$findings[] = self::finding( 'description', 'pass', __( 'Meta description length is within range.', 'elphmcp' ) );
		}

		if ( '' === $meta['canonical'] ) {
			$findings[] = self::finding( 'canonical_missing', 'warning', __( 'No canonical URL set.', 'elphmcp' ) );
			++$warning;
		} else {
			$findings[] = self::finding( 'canonical', 'pass', __( 'Canonical URL is set.', 'elphmcp' ) );
		}

		$prev_level = 1;
		$skipped    = false;
		foreach ( $content['headings'] as $h ) {
			$level = (int) preg_replace( '/\D/', '', (string) ( $h['tag'] ?? 'h2' ) );
			if ( $level - $prev_level > 1 ) {
				$skipped = true;
			}
			$prev_level = $level;
		}
		if ( $skipped ) {
			$findings[] = self::finding( 'heading_skip', 'warning', __( 'Heading levels skip (e.g. H2 straight to H4).', 'elphmcp' ) );
			++$warning;
		}

		$missing_alt = count( array_filter( $content['images'], static function ( $img ) {
			return empty( $img['alt'] );
		} ) );
		if ( $missing_alt > 0 ) {
			$findings[] = self::finding( 'images_missing_alt', 'warning', sprintf( __( '%d image(s) missing alt text.', 'elphmcp' ), $missing_alt ) );
			++$warning;
		}

		if ( $content['word_count'] < 300 ) {
			$findings[] = self::finding( 'thin_content', 'warning', sprintf( __( 'Only %d words of content — thin content can under-rank.', 'elphmcp' ), $content['word_count'] ) );
			++$warning;
		}

		if ( '' !== $keyword ) {
			$hay = strtolower( $title . ' ' . $meta['description'] . ' ' . $content['text'] );
			if ( false === strpos( $hay, strtolower( $keyword ) ) ) {
				$findings[] = self::finding( 'keyword_absent', 'warning', sprintf( __( 'Target keyword "%s" was not found in title, description, or body.', 'elphmcp' ), $keyword ) );
				++$warning;
			} else {
				$findings[] = self::finding( 'keyword_present', 'pass', __( 'Target keyword found in the page.', 'elphmcp' ) );
			}
		}

		$score = max( 0, min( 100, 100 - ( $critical * 20 ) - ( $warning * 8 ) ) );
		$grade = self::grade_for( $score );

		return array(
			'score'    => $score,
			'grade'    => $grade,
			'findings' => $findings,
			'stats'    => array(
				'word_count'  => $content['word_count'],
				'heading_count' => count( $content['headings'] ),
				'image_count' => count( $content['images'] ),
				'link_count'  => count( $content['links'] ),
			),
		);
	}

	// ---------------------------------------------------------------
	// generate-meta-tags
	// ---------------------------------------------------------------

	private function register_generate_meta_tags(): void {
		$this->ability_names[] = 'elphmcp/generate-meta-tags';
		elphmcp_register_ability(
			'elphmcp/generate-meta-tags',
			array(
				'label'               => __( 'Generate Meta Tags', 'elphmcp' ),
				'description'         => __( 'Proposes an SEO title (<=60 chars) and meta description (<=155 chars) derived from the page\'s actual content, keyword-front-loaded when a keyword is given. Proposal-only — never writes.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_generate_meta_tags' ),
				'permission_callback' => array( $this, 'can_read' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer' ),
						'keyword' => array( 'type' => 'string', 'description' => __( 'Front-load this keyword into the proposed title/description.', 'elphmcp' ) ),
					),
					'required'   => array( 'post_id' ),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_generate_meta_tags( $input ) {
		$post_id = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
		if ( $post_id <= 0 || ! get_post( $post_id ) ) {
			return new WP_Error( 'elphmcp_invalid_post', __( 'post_id does not resolve to a post.', 'elphmcp' ) );
		}
		$keyword = isset( $input['keyword'] ) ? trim( (string) $input['keyword'] ) : '';
		$content = ELPHMCP_Content_Extractor::extract( $post_id );

		$title = $content['title'];
		if ( '' !== $keyword && false === stripos( $title, $keyword ) ) {
			$title = $keyword . ' — ' . $title;
		}
		$title = ELPHMCP_Content_Extractor::snippet_safe( $title, 60 );

		$first_para = '';
		foreach ( $content['headings'] as $h ) {
			// Best-effort: description text itself isn't segmented by heading, so
			// just use the leading slice of the page's full extracted text.
			unset( $h );
			break;
		}
		$body = $content['text'];
		if ( '' !== $keyword && false === stripos( $body, $keyword ) ) {
			$body = $keyword . '. ' . $body;
		}
		$description = ELPHMCP_Content_Extractor::snippet_safe( $body, 155 );

		return array(
			'proposed' => array(
				'title'       => $title,
				'description' => $description,
			),
			'current'  => array(
				'title'       => ELPHMCP_Seo_Meta::read( $post_id )['title'],
				'description' => ELPHMCP_Seo_Meta::read( $post_id )['description'],
			),
			'note'     => __( 'Proposal only — nothing was written. Apply it through your SEO plugin or set-social-image/update-post as appropriate.', 'elphmcp' ),
		);
	}

	// ---------------------------------------------------------------
	// generate-schema-markup
	// ---------------------------------------------------------------

	private function register_generate_schema_markup(): void {
		$this->ability_names[] = 'elphmcp/generate-schema-markup';
		elphmcp_register_ability(
			'elphmcp/generate-schema-markup',
			array(
				'label'               => __( 'Generate Schema Markup', 'elphmcp' ),
				'description'         => __( 'Generates JSON-LD structured data for a post: Article, LocalBusiness, FAQPage, Service, or Product. LocalBusiness takes a `business` object, FAQPage a `faqs` array. Proposal-only — returns the JSON-LD, never writes it into the page.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_generate_schema_markup' ),
				'permission_callback' => array( $this, 'can_read' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'  => array( 'type' => 'integer' ),
						'type'     => array( 'type' => 'string', 'enum' => array( 'Article', 'LocalBusiness', 'FAQPage', 'Service', 'Product' ) ),
						'business' => array( 'type' => 'object', 'description' => __( 'LocalBusiness fields: name, address, phone, price_range, opening_hours[].', 'elphmcp' ) ),
						'faqs'     => array( 'type' => 'array', 'items' => array( 'type' => 'object' ), 'description' => __( 'FAQPage entries: [{question, answer}].', 'elphmcp' ) ),
						'product'  => array( 'type' => 'object', 'description' => __( 'Product fields: name, price, currency, availability, sku.', 'elphmcp' ) ),
					),
					'required'   => array( 'post_id', 'type' ),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_generate_schema_markup( $input ) {
		$post_id = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
		$post    = get_post( $post_id );
		if ( ! $post ) {
			return new WP_Error( 'elphmcp_invalid_post', __( 'post_id does not resolve to a post.', 'elphmcp' ) );
		}
		$type = isset( $input['type'] ) ? (string) $input['type'] : '';
		$url  = get_permalink( $post_id );

		switch ( $type ) {
			case 'Article':
				$jsonld = array(
					'@context'      => 'https://schema.org',
					'@type'         => 'Article',
					'headline'      => get_the_title( $post ),
					'url'           => $url,
					'datePublished' => get_the_date( 'c', $post ),
					'dateModified'  => get_the_modified_date( 'c', $post ),
					'author'        => array( '@type' => 'Person', 'name' => get_the_author_meta( 'display_name', (int) $post->post_author ) ),
				);
				break;

			case 'LocalBusiness':
				$b      = is_array( $input['business'] ?? null ) ? $input['business'] : array();
				$jsonld = array(
					'@context'   => 'https://schema.org',
					'@type'      => 'LocalBusiness',
					'name'       => (string) ( $b['name'] ?? get_bloginfo( 'name' ) ),
					'url'        => $url,
					'telephone'  => (string) ( $b['phone'] ?? '' ),
					'priceRange' => (string) ( $b['price_range'] ?? '' ),
				);
				if ( ! empty( $b['address'] ) ) {
					$jsonld['address'] = array( '@type' => 'PostalAddress' ) + (array) $b['address'];
				}
				if ( ! empty( $b['opening_hours'] ) && is_array( $b['opening_hours'] ) ) {
					$jsonld['openingHours'] = array_values( $b['opening_hours'] );
				}
				break;

			case 'FAQPage':
				$faqs      = is_array( $input['faqs'] ?? null ) ? $input['faqs'] : array();
				$questions = array();
				foreach ( $faqs as $f ) {
					if ( empty( $f['question'] ) || empty( $f['answer'] ) ) {
						continue;
					}
					$questions[] = array(
						'@type'          => 'Question',
						'name'           => (string) $f['question'],
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => (string) $f['answer'],
						),
					);
				}
				$jsonld = array(
					'@context'   => 'https://schema.org',
					'@type'      => 'FAQPage',
					'mainEntity' => $questions,
				);
				break;

			case 'Service':
				$jsonld = array(
					'@context'    => 'https://schema.org',
					'@type'       => 'Service',
					'name'        => get_the_title( $post ),
					'url'         => $url,
					'description' => ELPHMCP_Content_Extractor::snippet_safe( ELPHMCP_Content_Extractor::extract( $post_id )['text'], 300 ),
					'provider'    => array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ) ),
				);
				break;

			case 'Product':
				$p      = is_array( $input['product'] ?? null ) ? $input['product'] : array();
				$jsonld = array(
					'@context'    => 'https://schema.org',
					'@type'       => 'Product',
					'name'        => (string) ( $p['name'] ?? get_the_title( $post ) ),
					'url'         => $url,
					'sku'         => (string) ( $p['sku'] ?? '' ),
				);
				if ( isset( $p['price'] ) ) {
					$jsonld['offers'] = array(
						'@type'         => 'Offer',
						'price'         => (string) $p['price'],
						'priceCurrency' => (string) ( $p['currency'] ?? 'USD' ),
						'availability'  => 'https://schema.org/' . (string) ( $p['availability'] ?? 'InStock' ),
					);
				}
				break;

			default:
				return new WP_Error( 'elphmcp_invalid_schema_type', __( 'Unsupported schema type.', 'elphmcp' ) );
		}

		return array(
			'jsonld'       => $jsonld,
			'script_tag'   => '<script type="application/ld+json">' . wp_json_encode( $jsonld ) . '</script>',
			'note'         => __( 'Proposal only — nothing was written to the page.', 'elphmcp' ),
		);
	}

	// ---------------------------------------------------------------
	// extract-keywords
	// ---------------------------------------------------------------

	private function register_extract_keywords(): void {
		$this->ability_names[] = 'elphmcp/extract-keywords';
		elphmcp_register_ability(
			'elphmcp/extract-keywords',
			array(
				'label'               => __( 'Extract Keywords', 'elphmcp' ),
				'description'         => __( 'Frequency-based keyword and bigram extraction from a page\'s text, stop-word filtered. No external service. Read-only.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_extract_keywords' ),
				'permission_callback' => array( $this, 'can_read' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer' ),
						'limit'   => array( 'type' => 'integer', 'description' => __( 'Max keywords/bigrams to return (default 15).', 'elphmcp' ) ),
					),
					'required'   => array( 'post_id' ),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_extract_keywords( $input ) {
		$post_id = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
		if ( $post_id <= 0 || ! get_post( $post_id ) ) {
			return new WP_Error( 'elphmcp_invalid_post', __( 'post_id does not resolve to a post.', 'elphmcp' ) );
		}
		$limit = isset( $input['limit'] ) ? max( 1, (int) $input['limit'] ) : 15;

		$text  = strtolower( ELPHMCP_Content_Extractor::extract( $post_id )['text'] );
		$words = preg_split( '/[^a-z0-9\']+/i', $text );
		$words = array_values( array_filter( $words, static function ( $w ) {
			return strlen( $w ) > 2 && ! in_array( $w, ELPHMCP_Seo_Abilities::STOP_WORDS, true );
		} ) );

		$freq = array();
		foreach ( $words as $w ) {
			$freq[ $w ] = ( $freq[ $w ] ?? 0 ) + 1;
		}
		arsort( $freq );
		$keywords = array();
		foreach ( array_slice( $freq, 0, $limit, true ) as $word => $count ) {
			$keywords[] = array( 'word' => $word, 'count' => $count );
		}

		$bigram_freq = array();
		for ( $i = 0; $i < count( $words ) - 1; $i++ ) {
			$bg                 = $words[ $i ] . ' ' . $words[ $i + 1 ];
			$bigram_freq[ $bg ] = ( $bigram_freq[ $bg ] ?? 0 ) + 1;
		}
		arsort( $bigram_freq );
		$bigrams = array();
		foreach ( array_slice( $bigram_freq, 0, $limit, true ) as $bg => $count ) {
			if ( $count < 2 ) {
				continue;
			}
			$bigrams[] = array( 'phrase' => $bg, 'count' => $count );
		}

		return array(
			'keywords' => $keywords,
			'bigrams'  => $bigrams,
		);
	}

	// ---------------------------------------------------------------
	// set-social-image
	// ---------------------------------------------------------------

	private function register_set_social_image(): void {
		$this->ability_names[] = 'elphmcp/set-social-image';
		elphmcp_register_ability(
			'elphmcp/set-social-image',
			array(
				'label'               => __( 'Set Social Image', 'elphmcp' ),
				'description'         => __( 'Sets the Open Graph / social-share image for a post from an existing Media Library attachment. Writes to the active SEO plugin\'s field (Yoast/Rank Math) when recognized, else a plugin-agnostic fallback; also sets the featured image if the post has none.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_set_social_image' ),
				'permission_callback' => array( $this, 'can_write' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'       => array( 'type' => 'integer' ),
						'attachment_id' => array( 'type' => 'integer', 'description' => __( 'Media Library attachment ID to use as the social image.', 'elphmcp' ) ),
					),
					'required'   => array( 'post_id', 'attachment_id' ),
				),
				'meta'                => array(
					'annotations'  => array( 'readonly' => false, 'destructive' => false, 'idempotent' => true ),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_set_social_image( $input ) {
		$post_id = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
		if ( $post_id <= 0 || ! get_post( $post_id ) ) {
			return new WP_Error( 'elphmcp_invalid_post', __( 'post_id does not resolve to a post.', 'elphmcp' ) );
		}
		$attachment_id = isset( $input['attachment_id'] ) ? (int) $input['attachment_id'] : 0;
		if ( $attachment_id <= 0 || 'attachment' !== get_post_type( $attachment_id ) ) {
			return new WP_Error( 'elphmcp_invalid_attachment', __( 'attachment_id does not resolve to a Media Library attachment.', 'elphmcp' ) );
		}
		return ELPHMCP_Seo_Meta::write_social_image( $post_id, $attachment_id );
	}

	// ---------------------------------------------------------------
	// shared helpers
	// ---------------------------------------------------------------

	/**
	 * @param string $id      Finding id.
	 * @param string $status  pass|warning|critical.
	 * @param string $message Human message.
	 * @return array{id:string,status:string,message:string}
	 */
	private static function finding( string $id, string $status, string $message ): array {
		return array(
			'id'      => $id,
			'status'  => $status,
			'message' => $message,
		);
	}

	/**
	 * @param int $score 0-100.
	 * @return string A-F.
	 */
	private static function grade_for( int $score ): string {
		if ( $score >= 90 ) {
			return 'A';
		}
		if ( $score >= 80 ) {
			return 'B';
		}
		if ( $score >= 70 ) {
			return 'C';
		}
		if ( $score >= 60 ) {
			return 'D';
		}
		return 'F';
	}
}
