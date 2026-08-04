<?php
/**
 * Context tab: site-wide guidance the MCP server delivers to AI agents as
 * `instructions` (applied automatically at connection).
 *
 * @package Aria
 * @since   3.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$aria_ctx       = Aria_Site_Context::get_context();
$aria_ctx_on    = Aria_Site_Context::is_enabled();
$aria_ctx_base  = Aria_Site_Context::default_base();
$aria_ctx_final = Aria_Site_Context::compose_instructions( $aria_ctx_base );
?>

<div class="elementor-mcp-context">
	<div class="elementor-mcp-section">
		<h2><?php esc_html_e( 'Site Context', 'aria' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Stable, site-wide guidance that every AI agent connecting to this site receives automatically and applies to all of its work here, your business identity, brand voice, content rules, technical constraints, and guardrails. It is delivered as the MCP server\'s instructions at connection; changes take effect the next time an agent connects.', 'aria' ); ?>
		</p>

		<form method="post" action="options.php" class="elementor-mcp-context-form">
			<?php settings_fields( Aria_Admin::SETTINGS_GROUP_CONTEXT ); ?>

			<label class="elementor-mcp-activate-toggle">
				<input type="checkbox" name="<?php echo esc_attr( Aria_Site_Context::OPTION_ENABLED ); ?>" value="1" <?php checked( $aria_ctx_on ); ?> />
				<strong><?php esc_html_e( 'Send this context to connected AI agents', 'aria' ); ?></strong>
			</label>

			<p class="elementor-mcp-context-toolbar">
				<button type="button" class="button" id="elementor-mcp-context-template"><?php esc_html_e( 'Insert starter template', 'aria' ); ?></button>
				<span class="elementor-mcp-context-counter" id="elementor-mcp-context-counter" aria-live="polite"></span>
			</p>

			<textarea
				id="elementor-mcp-context-text"
				name="<?php echo esc_attr( Aria_Site_Context::OPTION_CONTEXT ); ?>"
				class="large-text code"
				rows="16"
				maxlength="<?php echo esc_attr( (string) Aria_Site_Context::MAX_CHARS ); ?>"
				placeholder="<?php esc_attr_e( '# About this site&#10;&#10;Write guidance in Markdown…', 'aria' ); ?>"
			><?php echo esc_textarea( $aria_ctx ); ?></textarea>

			<p class="elementor-mcp-activate-note elementor-mcp-activate-note--security">
				<strong><?php esc_html_e( 'Note:', 'aria' ); ?></strong>
				<?php esc_html_e( 'Whatever you write here steers every connected agent. Keep it accurate, and avoid instructions you would not want an agent to follow.', 'aria' ); ?>
			</p>

			<?php submit_button( __( 'Save Context', 'aria' ) ); ?>
		</form>
	</div>

	<div class="elementor-mcp-section">
		<h2><?php esc_html_e( 'What agents receive', 'aria' ); ?></h2>
		<p class="description"><?php esc_html_e( 'The exact instructions string sent to an AI client when it connects (server overview + your context).', 'aria' ); ?></p>
		<pre class="elementor-mcp-context-preview" id="elementor-mcp-context-preview"><?php echo esc_html( $aria_ctx_final ); ?></pre>
	</div>
</div>
