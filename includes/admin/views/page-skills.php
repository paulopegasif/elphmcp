<?php
/**
 * Skills tab view for the ELPHMCP admin settings page.
 *
 * @package ELPHMCP
 * @since   1.7.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$elphmcp_skills      = class_exists( 'ELPHMCP_Skill_Catalog' ) ? ELPHMCP_Skill_Catalog::all() : array();
$elphmcp_is_active   = class_exists( 'ELPHMCP_Agent_Skills_Module' ) && ELPHMCP_Agent_Skills_Module::is_enabled();
$elphmcp_download_url = class_exists( 'ELPHMCP_Pro_Skills' ) ? ELPHMCP_Pro_Skills::download_url() : '';
?>

<div class="elementor-mcp-skills-wrap">
	<div class="elementor-mcp-skills-header" style="margin-bottom: 24px;">
		<div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px;">
			<div>
				<h2 style="margin: 0 0 8px;">
					<?php esc_html_e( 'Agent Skills', 'elphmcp' ); ?>
					<?php if ( $elphmcp_is_active ) : ?>
						<span class="elementor-mcp-badge" style="background: #10b981; color: #fff; font-size: 11px; padding: 2px 8px; border-radius: 9999px; vertical-align: middle; margin-left: 8px;">
							<?php esc_html_e( 'Active over MCP', 'elphmcp' ); ?>
						</span>
					<?php else : ?>
						<span class="elementor-mcp-badge" style="background: #6b7280; color: #fff; font-size: 11px; padding: 2px 8px; border-radius: 9999px; vertical-align: middle; margin-left: 8px;">
							<?php esc_html_e( 'Disabled in Modules', 'elphmcp' ); ?>
						</span>
					<?php endif; ?>
				</h2>
				<p class="description" style="max-width: 780px; margin: 0; font-size: 14px; line-height: 1.5;">
					<?php esc_html_e( 'Agent Skills teach AI assistants (Claude, Cursor, Antigravity, Windsurf) how to build Elementor containers, debug responsive layouts, review plugins, and extend WordPress using battle-tested patterns. Connected agents access these skills dynamically via the MCP tools (elphmcp/list-skills, elphmcp/get-skill) or through local client configurations.', 'elphmcp' ); ?>
				</p>
			</div>
			<?php if ( ! empty( $elphmcp_download_url ) && ! empty( $elphmcp_skills ) ) : ?>
				<div>
					<a href="<?php echo esc_url( $elphmcp_download_url ); ?>" class="button button-primary button-hero" style="display: inline-flex; align-items: center; gap: 8px;">
						<span class="dashicons dashicons-download" style="margin-top: 4px;"></span>
						<?php esc_html_e( 'Download Skills Bundle (.zip)', 'elphmcp' ); ?>
					</a>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( empty( $elphmcp_skills ) ) : ?>
		<div class="notice notice-warning inline" style="padding: 12px; margin-bottom: 24px;">
			<p><?php esc_html_e( 'No skills found in skills/ or .agents/skills/ directories.', 'elphmcp' ); ?></p>
		</div>
	<?php else : ?>
		<div class="elementor-mcp-skills-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 16px; margin-bottom: 32px;">
			<?php foreach ( $elphmcp_skills as $slug => $skill ) : ?>
				<div class="elementor-mcp-card" style="background: #fff; border: 1px solid #ccd0d4; border-radius: 8px; padding: 18px; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
					<div>
						<div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 8px;">
							<h3 style="margin: 0; font-size: 16px; font-weight: 600; color: #1e293b;">
								<?php echo esc_html( $skill['name'] ); ?>
							</h3>
						</div>
						<div style="margin-bottom: 10px;">
							<code style="font-size: 11px; background: #f1f5f9; padding: 2px 6px; border-radius: 4px; color: #475569;">
								<?php echo esc_html( $slug ); ?>
							</code>
							<span style="font-size: 11px; color: #64748b; margin-left: 8px;">
								<?php echo esc_html( sprintf( _n( '%d file', '%d files', $skill['files_count'], 'elphmcp' ), $skill['files_count'] ) ); ?>
							</span>
						</div>
						<p style="font-size: 13px; color: #475569; line-height: 1.5; margin: 0 0 14px;">
							<?php echo esc_html( $skill['description'] ); ?>
						</p>
					</div>

					<?php if ( ! empty( $skill['files'] ) && count( $skill['files'] ) > 1 ) : ?>
						<details style="border-top: 1px solid #f1f5f9; padding-top: 10px; font-size: 12px; color: #64748b;">
							<summary style="cursor: pointer; font-weight: 500;">
								<?php esc_html_e( 'Included files & recipes', 'elphmcp' ); ?> (<?php echo (int) count( $skill['files'] ); ?>)
							</summary>
							<ul style="margin: 8px 0 0 16px; max-height: 120px; overflow-y: auto; list-style: disc;">
								<?php foreach ( array_slice( $skill['files'], 0, 10 ) as $file ) : ?>
									<li><code><?php echo esc_html( $file ); ?></code></li>
								<?php endforeach; ?>
								<?php if ( count( $skill['files'] ) > 10 ) : ?>
									<li><em><?php echo esc_html( sprintf( __( '... and %d more files', 'elphmcp' ), count( $skill['files'] ) - 10 ) ); ?></em></li>
								<?php endif; ?>
							</ul>
						</details>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="elementor-mcp-skills-guides" style="background: #fff; border: 1px solid #ccd0d4; border-radius: 8px; padding: 24px;">
		<h3 style="margin-top: 0; margin-bottom: 16px;"><?php esc_html_e( 'How AI Agents Load These Skills', 'elphmcp' ); ?></h3>

		<!-- MCP Native (Automatic) -->
		<details style="margin-bottom: 12px; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px;" open>
			<summary style="font-weight: 600; cursor: pointer; color: #0f172a;">
				<?php esc_html_e( '1. Dynamic MCP Access (Recommended — Zero Setup)', 'elphmcp' ); ?>
			</summary>
			<div style="margin-top: 10px; font-size: 13px; line-height: 1.6; color: #334155;">
				<p>
					<?php esc_html_e( 'When your AI agent connects to this WordPress site via the ELPHMCP server, the skills catalog is automatically injected into the server context. Any connected agent can use:', 'elphmcp' ); ?>
				</p>
				<ul>
					<li><code>elphmcp/list-skills</code> — <?php esc_html_e( 'lists all available skills with search filters', 'elphmcp' ); ?></li>
					<li><code>elphmcp/get-skill</code> — <?php esc_html_e( 'fetches the exact instructions or recipe by slug (e.g. slug: "wp-elementor-skill", file: "widget-button.md")', 'elphmcp' ); ?></li>
				</ul>
				<p>
					<?php esc_html_e( 'No manual file copying is required if your agent uses MCP tools!', 'elphmcp' ); ?>
				</p>
			</div>
		</details>

		<!-- Antigravity / Workspace -->
		<details style="margin-bottom: 12px; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px;">
			<summary style="font-weight: 600; cursor: pointer; color: #0f172a;">
				<?php esc_html_e( '2. Antigravity IDE', 'elphmcp' ); ?>
			</summary>
			<div style="margin-top: 10px; font-size: 13px; line-height: 1.6; color: #334155;">
				<p>
					<?php esc_html_e( 'Skills placed in the plugin repository are located under `skills/` and `.agents/skills/`. Antigravity automatically detects workspace skills located in `.agents/skills/<skill_name>/SKILL.md` or global skills in `~/.gemini/config/skills/`.', 'elphmcp' ); ?>
				</p>
			</div>
		</details>

		<!-- Claude Code -->
		<details style="margin-bottom: 12px; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px;">
			<summary style="font-weight: 600; cursor: pointer; color: #0f172a;">
				<?php esc_html_e( '3. Claude Code & Claude Desktop', 'elphmcp' ); ?>
			</summary>
			<div style="margin-top: 10px; font-size: 13px; line-height: 1.6; color: #334155;">
				<p><?php esc_html_e( 'Download the zip bundle and extract each skill folder into:', 'elphmcp' ); ?></p>
				<ul>
					<li><strong>Project-scoped:</strong> <code>&lt;project-root&gt;/.claude/skills/&lt;skill-name&gt;/</code></li>
					<li><strong>Global:</strong> <code>~/.claude/skills/&lt;skill-name&gt;/</code></li>
				</ul>
			</div>
		</details>

		<!-- Cursor / Windsurf -->
		<details style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px;">
			<summary style="font-weight: 600; cursor: pointer; color: #0f172a;">
				<?php esc_html_e( '4. Cursor & Windsurf', 'elphmcp' ); ?>
			</summary>
			<div style="margin-top: 10px; font-size: 13px; line-height: 1.6; color: #334155;">
				<p><?php esc_html_e( 'Extract the skills and place them in:', 'elphmcp' ); ?></p>
				<ul>
					<li><strong>Cursor:</strong> <code>&lt;project-root&gt;/.cursor/rules/&lt;skill-name&gt;/</code></li>
					<li><strong>Windsurf:</strong> <code>&lt;workspace&gt;/.windsurf/rules/&lt;skill-name&gt;/</code></li>
				</ul>
			</div>
		</details>
	</div>
</div>
