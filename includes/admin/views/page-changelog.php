<?php
/**
 * Changelog tab view.
 *
 * Reads CHANGELOG.md and renders version entries as styled cards — matching the
 * website's changelog: a card per version with a LATEST badge, color-coded
 * Fixed/New/Improved tags, blockquote note callouts, nested sub-items, and
 * inline markdown (bold, `code`, and links) rendered to HTML.
 *
 * @package Aria
 * @since   1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders a single line of inline markdown (bold, code, links) to safe HTML.
 * The whole string is escaped first, then the markdown tokens are converted, so
 * nothing user-facing can inject markup.
 *
 * @param string $text Raw markdown text.
 * @return string Sanitized HTML.
 */
if ( ! function_exists( 'aria_changelog_inline_md' ) ) {
	function aria_changelog_inline_md( string $text ): string {
		$html = esc_html( $text );

		// Inline code: `code`.
		$html = preg_replace( '/`([^`]+)`/', '<code>$1</code>', $html );

		// Links: [text](url).
		$html = preg_replace_callback(
			'/\[([^\]]+)\]\(([^)\s]+)\)/',
			static function ( $m ) {
				$url = esc_url( html_entity_decode( $m[2], ENT_QUOTES ) );
				if ( '' === $url ) {
					return $m[1];
				}
				return '<a href="' . $url . '" target="_blank" rel="noopener noreferrer">' . $m[1] . '</a>';
			},
			$html
		);

		// Bold: **text**.
		$html = preg_replace( '/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $html );

		// Italic: *text*. Word-bounded so a lone '*' inside code (e.g.
		// `elementor_mcp_*`) can't open an italic span, and it never spans tags.
		$html = preg_replace( '/(?<![\w*])\*([^*<>]+)\*(?![\w*])/', '<em>$1</em>', $html );

		return wp_kses(
			$html,
			array(
				'strong' => array(),
				'em'     => array(),
				'code'   => array(),
				'a'      => array(
					'href'   => array(),
					'target' => array(),
					'rel'    => array(),
				),
			)
		);
	}
}

/**
 * Splits a leading "Fixed:/New:/Improved:/…" keyword off an item so it can be
 * rendered as a color-coded tag.
 *
 * @param string $text Item text.
 * @return array{tag:string,rest:string}
 */
if ( ! function_exists( 'aria_changelog_tag' ) ) {
	function aria_changelog_tag( string $text ): array {
		if ( preg_match( '/^(Fixed|New|Improved|Changed|Removed|Security|Deprecated|Note):\s*/i', $text, $m ) ) {
			return array(
				'tag'  => ucfirst( strtolower( $m[1] ) ),
				'rest' => substr( $text, strlen( $m[0] ) ),
			);
		}
		return array( 'tag' => '', 'rest' => $text );
	}
}

$aria_changelog_file = ARIA_DIR . 'CHANGELOG.md';

if ( ! file_exists( $aria_changelog_file ) ) {
	echo '<p>' . esc_html__( 'Changelog file not found.', 'aria' ) . '</p>';
	return;
}

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading local plugin file.
$aria_changelog_raw = (string) file_get_contents( $aria_changelog_file );

// Parse markdown into version blocks: each has notes[] (blockquotes) and
// items[] (each item = text + nested children for sub-bullets).
$aria_versions = array();
$aria_current  = null;

foreach ( explode( "\n", $aria_changelog_raw ) as $aria_line ) {
	$aria_line = rtrim( $aria_line );

	// Version header: ## [x.y.z]
	if ( preg_match( '/^##\s+\[([^\]]+)\]/', $aria_line, $m ) ) {
		if ( null !== $aria_current ) {
			$aria_versions[] = $aria_current;
		}
		$aria_current = array(
			'version' => $m[1],
			'notes'   => array(),
			'items'   => array(),
		);
		continue;
	}

	if ( null === $aria_current ) {
		continue;
	}

	// Blockquote note: > text
	if ( preg_match( '/^>\s?(.*)/', $aria_line, $m ) ) {
		if ( '' !== trim( $m[1] ) ) {
			$aria_current['notes'][] = $m[1];
		}
		continue;
	}

	// Sub-item (indented bullet): "  - text" or tab-indented.
	if ( preg_match( '/^(?:\t|\s{2,})[-*]\s+(.+)/', $aria_line, $m ) ) {
		$aria_last = count( $aria_current['items'] ) - 1;
		if ( $aria_last >= 0 ) {
			$aria_current['items'][ $aria_last ]['children'][] = $m[1];
		}
		continue;
	}

	// Top-level bullet: "- text"
	if ( preg_match( '/^[-*]\s+(.+)/', $aria_line, $m ) ) {
		$aria_current['items'][] = array(
			'text'     => $m[1],
			'children' => array(),
		);
		continue;
	}
}

if ( null !== $aria_current ) {
	$aria_versions[] = $aria_current;
}

$aria_latest_version = isset( $aria_versions[0]['version'] ) ? $aria_versions[0]['version'] : '';
?>

<div class="elementor-mcp-changelog">

	<div class="elementor-mcp-changelog-intro">
		<h2><?php esc_html_e( 'Changelog', 'aria' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'What changed in each release of Aria.', 'aria' ); ?>
		</p>
	</div>

	<div class="elementor-mcp-changelog-list">
		<?php foreach ( $aria_versions as $aria_entry ) : ?>
			<?php $aria_is_latest = ( $aria_entry['version'] === $aria_latest_version ); ?>
			<div class="elementor-mcp-changelog-version <?php echo esc_attr( $aria_is_latest ? 'is-latest' : '' ); ?>">
				<div class="elementor-mcp-changelog-version-header">
					<h3>
						<?php
						/* translators: %s: version number */
						printf( esc_html__( 'Version %s', 'aria' ), esc_html( $aria_entry['version'] ) );
						?>
					</h3>
					<?php if ( $aria_is_latest ) : ?>
						<span class="elementor-mcp-changelog-badge"><?php esc_html_e( 'Latest', 'aria' ); ?></span>
					<?php endif; ?>
				</div>

				<?php foreach ( $aria_entry['notes'] as $aria_note ) : ?>
					<div class="elementor-mcp-changelog-note">
						<?php echo aria_changelog_inline_md( $aria_note ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via wp_kses inside the renderer. ?>
					</div>
				<?php endforeach; ?>

				<?php if ( ! empty( $aria_entry['items'] ) ) : ?>
					<ul class="elementor-mcp-changelog-items">
						<?php
						foreach ( $aria_entry['items'] as $aria_item ) :
							$aria_parts = aria_changelog_tag( $aria_item['text'] );
							?>
							<li>
								<?php if ( '' !== $aria_parts['tag'] ) : ?>
									<span class="elementor-mcp-cl-tag elementor-mcp-cl-tag--<?php echo esc_attr( strtolower( $aria_parts['tag'] ) ); ?>"><?php echo esc_html( $aria_parts['tag'] ); ?></span>
								<?php endif; ?>
								<?php echo aria_changelog_inline_md( $aria_parts['rest'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via wp_kses inside the renderer. ?>
								<?php if ( ! empty( $aria_item['children'] ) ) : ?>
									<ul class="elementor-mcp-changelog-subitems">
										<?php foreach ( $aria_item['children'] as $aria_child ) : ?>
											<li><?php echo aria_changelog_inline_md( $aria_child ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via wp_kses inside the renderer. ?></li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>

</div>
