<?php
/**
 * Context tab: site-wide guidance the MCP server delivers to AI agents as
 * `instructions` (applied automatically at connection).
 *
 * @package ELPHMCP
 * @since   3.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$elphmcp_ctx       = ELPHMCP_Site_Context::get_context();
$elphmcp_ctx_on    = ELPHMCP_Site_Context::is_enabled();
$elphmcp_ctx_base  = ELPHMCP_Site_Context::default_base();
$elphmcp_ctx_final = ELPHMCP_Site_Context::compose_instructions( $elphmcp_ctx_base );
?>

<div class="elementor-mcp-context">
	<div class="elementor-mcp-section">
		<h2><?php esc_html_e( 'Site Context', 'elphmcp' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Stable, site-wide guidance that every AI agent connecting to this site receives automatically and applies to all of its work here, your business identity, brand voice, content rules, technical constraints, and guardrails. It is delivered as the MCP server\'s instructions at connection; changes take effect the next time an agent connects.', 'elphmcp' ); ?>
		</p>

		<form method="post" action="options.php" class="elementor-mcp-context-form">
			<?php settings_fields( ELPHMCP_Admin::SETTINGS_GROUP_CONTEXT ); ?>

			<label class="elementor-mcp-activate-toggle">
				<input type="checkbox" name="<?php echo esc_attr( ELPHMCP_Site_Context::OPTION_ENABLED ); ?>" value="1" <?php checked( $elphmcp_ctx_on ); ?> />
				<strong><?php esc_html_e( 'Send this context to connected AI agents', 'elphmcp' ); ?></strong>
			</label>

			<p class="elementor-mcp-context-toolbar">
				<button type="button" class="button" id="elementor-mcp-context-template"><?php esc_html_e( 'Insert starter template', 'elphmcp' ); ?></button>
				<span class="elementor-mcp-context-counter" id="elementor-mcp-context-counter" aria-live="polite"></span>
			</p>

			<textarea
				id="elementor-mcp-context-text"
				name="<?php echo esc_attr( ELPHMCP_Site_Context::OPTION_CONTEXT ); ?>"
				class="large-text code"
				rows="16"
				maxlength="<?php echo esc_attr( (string) ELPHMCP_Site_Context::MAX_CHARS ); ?>"
				placeholder="<?php esc_attr_e( '# About this site&#10;&#10;Write guidance in Markdown…', 'elphmcp' ); ?>"
			><?php echo esc_textarea( $elphmcp_ctx ); ?></textarea>

			<p class="elementor-mcp-activate-note elementor-mcp-activate-note--security">
				<strong><?php esc_html_e( 'Note:', 'elphmcp' ); ?></strong>
				<?php esc_html_e( 'Whatever you write here steers every connected agent. Keep it accurate, and avoid instructions you would not want an agent to follow.', 'elphmcp' ); ?>
			</p>

			<?php submit_button( __( 'Save Context', 'elphmcp' ) ); ?>
		</form>
	</div>

	<div class="elementor-mcp-section">
		<h2><?php esc_html_e( 'What agents receive', 'elphmcp' ); ?></h2>
		<p class="description"><?php esc_html_e( 'The exact instructions string sent to an AI client when it connects (server overview + your context).', 'elphmcp' ); ?></p>
		<pre class="elementor-mcp-context-preview" id="elementor-mcp-context-preview"><?php echo esc_html( $elphmcp_ctx_final ); ?></pre>
	</div>
</div>
