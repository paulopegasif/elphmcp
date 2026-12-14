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
	<div class="elph-page-head">
		<div>
			<h2><?php esc_html_e( 'Skills', 'elphmcp' ); ?></h2>
			<p><?php esc_html_e( 'Guides a connected agent loads on demand (list-skills, get-skill) to build pages, fix responsive layouts and review plugins.', 'elphmcp' ); ?></p>
		</div>
		<div class="elph-actions">
			<?php if ( $elphmcp_is_active ) : ?>
				<span class="elph-pill elph-pill--ok"><?php esc_html_e( 'Active over MCP', 'elphmcp' ); ?></span>
			<?php else : ?>
				<span class="elph-pill"><?php esc_html_e( 'Disabled in Modules', 'elphmcp' ); ?></span>
			<?php endif; ?>
			<?php if ( ! empty( $elphmcp_download_url ) && ! empty( $elphmcp_skills ) ) : ?>
				<a href="<?php echo esc_url( $elphmcp_download_url ); ?>" class="elph-btn elph-btn--secondary"><?php esc_html_e( 'Download skills (.zip)', 'elphmcp' ); ?></a>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( empty( $elphmcp_skills ) ) : ?>
		<div class="notice notice-warning inline">
			<p><?php esc_html_e( 'No skills found in skills/ or .agents/skills/ directories.', 'elphmcp' ); ?></p>
		</div>
	<?php else : ?>
		<div class="elementor-mcp-skills-grid">
			<?php foreach ( $elphmcp_skills as $slug => $skill ) : ?>
				<div class="elph-card elphmcp-skill">
					<div>
						<div>
							<h3 class="elph-card-title">
								<?php echo esc_html( $skill['name'] ); ?>
							</h3>
						</div>
						<div>
							<code>
								<?php echo esc_html( $slug ); ?>
							</code>
							<span class="elph-count">
								<?php echo esc_html( sprintf( _n( '%d file', '%d files', $skill['files_count'], 'elphmcp' ), $skill['files_count'] ) ); ?>
							</span>
						</div>
						<p class="elph-row-desc">
							<?php echo esc_html( $skill['description'] ); ?>
						</p>
					</div>

					<?php if ( ! empty( $skill['files'] ) && count( $skill['files'] ) > 1 ) : ?>
						<details>
							<summary>
								<?php esc_html_e( 'Included files & recipes', 'elphmcp' ); ?> (<?php echo (int) count( $skill['files'] ); ?>)
							</summary>
							<ul>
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

	<div class="elph-card elphmcp-skill-guides">
		<h3 class="elph-card-title"><?php esc_html_e( 'How agents load these skills', 'elphmcp' ); ?></h3>

		<!-- MCP Native (Automatic) -->
		<details open>
			<summary>
				<?php esc_html_e( '1. Dynamic MCP Access (no setup)', 'elphmcp' ); ?>
			</summary>
			<div>
				<p>
					<?php esc_html_e( 'When your AI agent connects to this WordPress site via the ELPHMCP server, the skills catalog is automatically injected into the server context. Any connected agent can use:', 'elphmcp' ); ?>
				</p>
				<ul>
					<li><code>elphmcp/list-skills</code> — <?php esc_html_e( 'lists all available skills with search filters', 'elphmcp' ); ?></li>
					<li><code>elphmcp/get-skill</code> — <?php esc_html_e( 'fetches the exact instructions or recipe by slug (e.g. slug: "wp-elementor-skill", file: "widget-button.md")', 'elphmcp' ); ?></li>
				</ul>
				<p>
					<?php esc_html_e( 'No manual file copying is needed when your agent uses the MCP tools.', 'elphmcp' ); ?>
				</p>
			</div>
		</details>

		<!-- Antigravity / Workspace -->
		<details>
			<summary>
				<?php esc_html_e( '2. Antigravity IDE', 'elphmcp' ); ?>
			</summary>
			<div>
				<p>
					<?php esc_html_e( 'Skills placed in the plugin repository are located under `skills/` and `.agents/skills/`. Antigravity automatically detects workspace skills located in `.agents/skills/<skill_name>/SKILL.md` or global skills in `~/.gemini/config/skills/`.', 'elphmcp' ); ?>
				</p>
			</div>
		</details>

		<!-- Claude Code -->
		<details>
			<summary>
				<?php esc_html_e( '3. Claude Code & Claude Desktop', 'elphmcp' ); ?>
			</summary>
			<div>
				<p><?php esc_html_e( 'Download the zip bundle and extract each skill folder into:', 'elphmcp' ); ?></p>
				<ul>
					<li><strong>Project-scoped:</strong> <code>&lt;project-root&gt;/.claude/skills/&lt;skill-name&gt;/</code></li>
					<li><strong>Global:</strong> <code>~/.claude/skills/&lt;skill-name&gt;/</code></li>
				</ul>
			</div>
		</details>

		<!-- Cursor / Windsurf -->
		<details>
			<summary>
				<?php esc_html_e( '4. Cursor & Windsurf', 'elphmcp' ); ?>
			</summary>
			<div>
				<p><?php esc_html_e( 'Extract the skills and place them in:', 'elphmcp' ); ?></p>
				<ul>
					<li><strong>Cursor:</strong> <code>&lt;project-root&gt;/.cursor/rules/&lt;skill-name&gt;/</code></li>
					<li><strong>Windsurf:</strong> <code>&lt;workspace&gt;/.windsurf/rules/&lt;skill-name&gt;/</code></li>
				</ul>
			</div>
		</details>
	</div>
</div>
