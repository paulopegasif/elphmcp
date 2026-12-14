<?php
/**
 * Changelog tab view.
 *
 * Reads CHANGELOG.md and renders version entries as styled cards — matching the
 * website's changelog: a card per version with a LATEST badge, color-coded
 * Fixed/New/Improved tags, blockquote note callouts, nested sub-items, and
 * inline markdown (bold, `code`, and links) rendered to HTML.
 *
 * @package ELPHMCP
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
if ( ! function_exists( 'elphmcp_changelog_inline_md' ) ) {
	function elphmcp_changelog_inline_md( string $text ): string {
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
if ( ! function_exists( 'elphmcp_changelog_tag' ) ) {
	function elphmcp_changelog_tag( string $text ): array {
		if ( preg_match( '/^(Fixed|New|Improved|Changed|Removed|Security|Deprecated|Note):\s*/i', $text, $m ) ) {
			return array(
				'tag'  => ucfirst( strtolower( $m[1] ) ),
				'rest' => substr( $text, strlen( $m[0] ) ),
			);
		}
		return array( 'tag' => '', 'rest' => $text );
	}
}

$elphmcp_changelog_file = ELPHMCP_DIR . 'CHANGELOG.md';

if ( ! file_exists( $elphmcp_changelog_file ) ) {
	echo '<p>' . esc_html__( 'Changelog file not found.', 'elphmcp' ) . '</p>';
	return;
}

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading local plugin file.
$elphmcp_changelog_raw = (string) file_get_contents( $elphmcp_changelog_file );

// Parse markdown into version blocks: each has notes[] (blockquotes) and
// items[] (each item = text + nested children for sub-bullets).
$elphmcp_versions = array();
$elphmcp_current  = null;

foreach ( explode( "\n", $elphmcp_changelog_raw ) as $elphmcp_line ) {
	$elphmcp_line = rtrim( $elphmcp_line );

	// Version header: ## [x.y.z]
	if ( preg_match( '/^##\s+\[([^\]]+)\]/', $elphmcp_line, $m ) ) {
		if ( null !== $elphmcp_current ) {
			$elphmcp_versions[] = $elphmcp_current;
		}
		$elphmcp_current = array(
			'version' => $m[1],
			'notes'   => array(),
			'items'   => array(),
		);
		continue;
	}

	if ( null === $elphmcp_current ) {
		continue;
	}

	// Blockquote note: > text
	if ( preg_match( '/^>\s?(.*)/', $elphmcp_line, $m ) ) {
		if ( '' !== trim( $m[1] ) ) {
			$elphmcp_current['notes'][] = $m[1];
		}
		continue;
	}

	// Sub-item (indented bullet): "  - text" or tab-indented.
	if ( preg_match( '/^(?:\t|\s{2,})[-*]\s+(.+)/', $elphmcp_line, $m ) ) {
		$elphmcp_last = count( $elphmcp_current['items'] ) - 1;
		if ( $elphmcp_last >= 0 ) {
			$elphmcp_current['items'][ $elphmcp_last ]['children'][] = $m[1];
		}
		continue;
	}

	// Top-level bullet: "- text"
	if ( preg_match( '/^[-*]\s+(.+)/', $elphmcp_line, $m ) ) {
		$elphmcp_current['items'][] = array(
			'text'     => $m[1],
			'children' => array(),
		);
		continue;
	}

	// Hard-wrapped continuation of the previous bullet: indented plain text.
	if ( $elphmcp_current['items'] && preg_match( '/^\s+(\S.*)/', $elphmcp_line, $m ) ) {
		$elphmcp_last = count( $elphmcp_current['items'] ) - 1;
		$elphmcp_kids = count( $elphmcp_current['items'][ $elphmcp_last ]['children'] );
		if ( $elphmcp_kids > 0 ) {
			$elphmcp_current['items'][ $elphmcp_last ]['children'][ $elphmcp_kids - 1 ] .= ' ' . $m[1];
		} else {
			$elphmcp_current['items'][ $elphmcp_last ]['text'] .= ' ' . $m[1];
		}
		continue;
	}
}

if ( null !== $elphmcp_current ) {
	$elphmcp_versions[] = $elphmcp_current;
}

$elphmcp_latest_version = isset( $elphmcp_versions[0]['version'] ) ? $elphmcp_versions[0]['version'] : '';
?>

<div class="elementor-mcp-changelog">

	<div class="elph-page-head">
		<div>
			<h2><?php esc_html_e( 'Changelog', 'elphmcp' ); ?></h2>
			<p><?php esc_html_e( 'What changed in each release of ELPHMCP.', 'elphmcp' ); ?></p>
		</div>
	</div>

	<div class="elementor-mcp-changelog-list">
		<?php foreach ( $elphmcp_versions as $elphmcp_entry ) : ?>
			<?php $elphmcp_is_latest = ( $elphmcp_entry['version'] === $elphmcp_latest_version ); ?>
			<div class="elementor-mcp-changelog-version <?php echo esc_attr( $elphmcp_is_latest ? 'is-latest' : '' ); ?>">
				<div class="elementor-mcp-changelog-version-header">
					<h3>
						<?php
						/* translators: %s: version number */
						printf( esc_html__( 'Version %s', 'elphmcp' ), esc_html( $elphmcp_entry['version'] ) );
						?>
					</h3>
					<?php if ( $elphmcp_is_latest ) : ?>
						<span class="elementor-mcp-changelog-badge"><?php esc_html_e( 'Latest', 'elphmcp' ); ?></span>
					<?php endif; ?>
				</div>

				<?php foreach ( $elphmcp_entry['notes'] as $elphmcp_note ) : ?>
					<div class="elementor-mcp-changelog-note">
						<?php echo elphmcp_changelog_inline_md( $elphmcp_note ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via wp_kses inside the renderer. ?>
					</div>
				<?php endforeach; ?>

				<?php if ( ! empty( $elphmcp_entry['items'] ) ) : ?>
					<ul class="elementor-mcp-changelog-items">
						<?php
						foreach ( $elphmcp_entry['items'] as $elphmcp_item ) :
							$elphmcp_parts = elphmcp_changelog_tag( $elphmcp_item['text'] );
							?>
							<li>
								<?php if ( '' !== $elphmcp_parts['tag'] ) : ?>
									<span class="elementor-mcp-cl-tag elementor-mcp-cl-tag--<?php echo esc_attr( strtolower( $elphmcp_parts['tag'] ) ); ?>"><?php echo esc_html( $elphmcp_parts['tag'] ); ?></span>
								<?php endif; ?>
								<?php echo elphmcp_changelog_inline_md( $elphmcp_parts['rest'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via wp_kses inside the renderer. ?>
								<?php if ( ! empty( $elphmcp_item['children'] ) ) : ?>
									<ul class="elementor-mcp-changelog-subitems">
										<?php foreach ( $elphmcp_item['children'] as $elphmcp_child ) : ?>
											<li><?php echo elphmcp_changelog_inline_md( $elphmcp_child ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via wp_kses inside the renderer. ?></li>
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
