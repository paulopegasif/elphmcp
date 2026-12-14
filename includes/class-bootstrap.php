<?php
/**
 * Plugin bootstrap: dependency check, class loading, and hook wiring.
 *
 * Hooked to `plugins_loaded` (priority 20) by the main plugin file. Everything
 * here is orchestration — loading class files and wiring them together — not
 * feature logic, which lives in the loaded classes.
 *
 * @package ELPHMCP
 * @since   2.1.0 (extracted from elphmcp_init)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads and wires the plugin.
 *
 * @since 2.1.0
 */
class ELPHMCP_Bootstrap {

	/**
	 * Boots the plugin: runs the fallback migration, makes the MCP Adapter
	 * available, checks dependencies, then loads classes and wires hooks.
	 *
	 * @since 2.1.0 (since 1.0.0 as elphmcp_init)
	 */
	public static function boot(): void {
		// A legacy-data migration ran here for the elementor-mcp → emcp-tools
		// rename. This fork has no upgrade path from either plugin, so the class
		// was deleted in the rebrand — but the call survived it and fataled on
		// the very first line of boot(), which is why the plugin never activated.

		// Make the MCP Adapter available (active standalone plugin, else our
		// bundled copy) BEFORE the dependency check, so the adapter is never a
		// "go install this" blocker. The Abilities API is core in WP 6.9+/7.0.
		require_once ELPHMCP_DIR . 'includes/class-mcp-adapter-bootstrap.php';
		ELPHMCP_Adapter_Bootstrap::ensure();

		// Support Pro Elements (which acts as Elementor Pro but might not define the constant early).
		if ( ! defined( 'ELEMENTOR_PRO_VERSION' ) && class_exists( '\ElementorPro\Plugin' ) ) {
			define( 'ELEMENTOR_PRO_VERSION', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '4.3.3' );
		}

		if ( ! self::check_dependencies() ) {
			return;
		}

		self::load_classes();

		// Relocate the sandbox from the legacy uploads/elphmcp-widgets location to
		// wp-content/elphmcp-sandbox once. Runs here (plugins_loaded) so it completes
		// before the artifact loaders fire on `init`. Idempotent, option-gated.
		ELPHMCP_Sandbox_Paths::maybe_migrate();

		self::wire_hooks();

		if ( is_admin() ) {
			self::load_admin();
		}

		// Boot the plugin singleton.
		ELPHMCP_Plugin::instance();
	}

	/**
	 * Whether Elementor is loaded/active in this request.
	 *
	 * Single source of truth for the optional-Elementor gate: the tool registrar,
	 * the admin Tools page, and the Brand Kits / Templates tabs all read this.
	 *
	 * @since 3.0.0
	 *
	 * @return bool
	 */
	public static function elementor_active(): bool {
		return (bool) did_action( 'elementor/loaded' );
	}

	/**
	 * Loads all class files (core, data, abilities, features). Self-guarded
	 * feature groups (Pro / atomic) are loaded unconditionally; they no-op on
	 * registration when their gate isn't met.
	 *
	 * @since 2.1.0
	 */
	private static function load_classes(): void {
		// Schema compatibility + the elphmcp_register_ability() entry point
		// must load before any ability group registers.
		require_once ELPHMCP_DIR . 'includes/class-post-authorization.php';
		require_once ELPHMCP_DIR . 'includes/class-schema-compat.php';
		require_once ELPHMCP_DIR . 'includes/class-id-generator.php';
		require_once ELPHMCP_DIR . 'includes/class-url-guard.php';
		require_once ELPHMCP_DIR . 'includes/class-site-context.php';
		require_once ELPHMCP_DIR . 'includes/class-elementor-data.php';
		require_once ELPHMCP_DIR . 'includes/class-element-factory.php';
		require_once ELPHMCP_DIR . 'includes/class-element-label.php';
		require_once ELPHMCP_DIR . 'includes/schemas/class-control-mapper.php';
		require_once ELPHMCP_DIR . 'includes/schemas/class-schema-generator.php';
		require_once ELPHMCP_DIR . 'includes/validators/class-element-validator.php';
		require_once ELPHMCP_DIR . 'includes/validators/class-settings-validator.php';
		// Widget catalog — source of truth for the 5 catalog-backed widget tools.
		require_once ELPHMCP_DIR . 'includes/widgets/class-widget-catalog.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-query-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-page-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-layout-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-widget-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-template-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-global-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-composite-abilities.php';
		require_once ELPHMCP_DIR . 'includes/class-secret.php';
		require_once ELPHMCP_DIR . 'includes/class-unsplash-client.php';
		require_once ELPHMCP_DIR . 'includes/class-pexels-client.php';
		require_once ELPHMCP_DIR . 'includes/class-pixabay-client.php';
		require_once ELPHMCP_DIR . 'includes/class-stock-image-providers.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-stock-image-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-media-library-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-image-resize-abilities.php';
		require_once ELPHMCP_DIR . 'includes/class-block-tree.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-gutenberg-abilities.php';
		require_once ELPHMCP_DIR . 'includes/class-page-snapshot.php';
		require_once ELPHMCP_DIR . 'includes/oauth/class-oauth-util.php';
		require_once ELPHMCP_DIR . 'includes/cloud/class-cloud.php';
		require_once ELPHMCP_DIR . 'includes/cloud/class-cloud-http.php';
		require_once ELPHMCP_DIR . 'includes/cloud/class-cloud-connect.php';
		require_once ELPHMCP_DIR . 'includes/cloud/class-cloud-client.php';
		require_once ELPHMCP_DIR . 'includes/cloud/class-cloud-sync.php';
		require_once ELPHMCP_DIR . 'includes/cloud/class-settings-sync.php';
		require_once ELPHMCP_DIR . 'includes/oauth/class-oauth-store.php';
		require_once ELPHMCP_DIR . 'includes/oauth/class-oauth-metadata.php';
		require_once ELPHMCP_DIR . 'includes/oauth/class-oauth-clients.php';
		require_once ELPHMCP_DIR . 'includes/oauth/class-oauth-authorize.php';
		require_once ELPHMCP_DIR . 'includes/oauth/class-oauth-token.php';
		require_once ELPHMCP_DIR . 'includes/oauth/class-oauth-bearer.php';
		require_once ELPHMCP_DIR . 'includes/oauth/class-oauth-server.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-snapshot-abilities.php';
		require_once ELPHMCP_DIR . 'includes/class-change-log.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-transaction-abilities.php';
		require_once ELPHMCP_DIR . 'includes/class-search-ranker.php';
		require_once ELPHMCP_DIR . 'includes/class-search-index.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-search-abilities.php';
		require_once ELPHMCP_DIR . 'includes/class-content-mirror.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-content-mirror-abilities.php';
		// Visual verification loop. The Node/Playwright sidecar is optional; the
		// classes always load so the tools can explain how to enable it.
		require_once ELPHMCP_DIR . 'includes/visual/class-visual-preview.php';
		require_once ELPHMCP_DIR . 'includes/visual/class-visual-runner.php';
		require_once ELPHMCP_DIR . 'includes/visual/class-visual-diff.php';
		require_once ELPHMCP_DIR . 'includes/visual/class-visual-last-check.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-visual-abilities.php';
		require_once ELPHMCP_DIR . 'includes/visual/class-visual-ledger.php';
		require_once ELPHMCP_DIR . 'includes/class-admin-bar.php';
		require_once ELPHMCP_DIR . 'includes/class-github-updater.php';
		require_once ELPHMCP_DIR . 'includes/class-self-updater.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-content-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-dispatcher-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-settings-abilities.php';
		require_once ELPHMCP_DIR . 'includes/class-package-guard.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-plugin-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-theme-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-user-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-nav-menu-abilities.php';
		require_once ELPHMCP_DIR . 'includes/class-nav-menu-shortcode.php';
		add_action( 'init', array( 'ELPHMCP_Nav_Menu_Shortcode', 'register' ) );
		// ACF tools (field values + field group discovery/authoring; writes off by default).
		require_once ELPHMCP_DIR . 'includes/abilities/class-acf-abilities.php';
		// Meta Box tools (field values + field group discovery; writes off by default).
		require_once ELPHMCP_DIR . 'includes/abilities/class-metabox-abilities.php';

		// Themes domain: the child-theme builder + the dispatcher base (must load
		// before its subclasses) + the integrations.
		require_once ELPHMCP_DIR . 'includes/class-child-theme-builder.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-theme-integration.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-active-theme-integration.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-astra-integration.php';
		require_once ELPHMCP_DIR . 'includes/blocks-catalog/class-spectra-catalog.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-spectra-integration.php';
		// Forms-tab integrations — abstract base + CF7 (free). Pro form adapters
		// (WPForms/Gravity/Fluent/Ninja/Formidable) load via ELPHMCP_Pro_Loader.
		require_once ELPHMCP_DIR . 'includes/abilities/forms/class-form-integration.php';
		require_once ELPHMCP_DIR . 'includes/abilities/forms/class-cf7-integration.php';
		// SEO plugin integrations — abstract base + Slim SEO (free). The 6 Pro SEO
		// adapters (Yoast/RankMath/AIOSEO/SeoPress/SEOFramework/SureRank) load via
		// ELPHMCP_Pro_Loader.
		require_once ELPHMCP_DIR . 'includes/abilities/seo/class-seo-integration.php';
		require_once ELPHMCP_DIR . 'includes/abilities/seo/class-slimseo-integration.php';
		// Performance Analyzer (v3.0.0) — read-only server/WP/page audit.
		require_once ELPHMCP_DIR . 'includes/performance/class-performance-finding.php';
		require_once ELPHMCP_DIR . 'includes/performance/class-performance-server-audit.php';
		require_once ELPHMCP_DIR . 'includes/performance/class-performance-page-audit.php';
		require_once ELPHMCP_DIR . 'includes/performance/class-performance-analyzer.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-performance-abilities.php';
		// Filesystem tools (read/scan + write/edit/delete; writes off by default).
		require_once ELPHMCP_DIR . 'includes/class-filesystem-guard.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-filesystem-abilities.php';
		// Database tools (read-only query + structured writes; writes off by default).
		require_once ELPHMCP_DIR . 'includes/sql/class-sql-lexer.php';
		require_once ELPHMCP_DIR . 'includes/sql/class-sql-policy.php';
		require_once ELPHMCP_DIR . 'includes/class-database-guard.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-database-abilities.php';
		// WP-CLI tools (run + background jobs; disabled-by-default, manage_options).
		require_once ELPHMCP_DIR . 'includes/wpcli/class-wpcli-validator.php';
		require_once ELPHMCP_DIR . 'includes/wpcli/class-wpcli-runner.php';
		require_once ELPHMCP_DIR . 'includes/wpcli/class-wpcli-jobs.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-wpcli-abilities.php';
		// Security & Malware Scanner (v3.0.0) — read-only multi-audit scan.
		require_once ELPHMCP_DIR . 'includes/security/class-security-finding.php';
		require_once ELPHMCP_DIR . 'includes/security/class-security-malware-audit.php';
		require_once ELPHMCP_DIR . 'includes/security/class-security-integrity-audit.php';
		require_once ELPHMCP_DIR . 'includes/security/class-security-hardening-audit.php';
		require_once ELPHMCP_DIR . 'includes/security/class-security-software-audit.php';
		require_once ELPHMCP_DIR . 'includes/security/class-security-scanner.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-security-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-svg-icon-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-custom-code-abilities.php';
		// Brand Kits. The free writer + backup store + free-kit fetcher load
		// unconditionally so the MCP REST/CLI/proxy surface can reach them. The
		// Pro brand-kit admin + system-kit abilities live in the private Pro
		// overlay and are loaded by ELPHMCP_Pro_Loader below.
		require_once ELPHMCP_DIR . 'includes/class-system-kit-writer.php';
		require_once ELPHMCP_DIR . 'includes/class-kit-backup-store.php';
		require_once ELPHMCP_DIR . 'includes/class-free-brand-kits.php';
		// Widget Builder infra (free base). The store + loader load unconditionally
		// so the MCP surface + CPT registration can reach them; the generator +
		// builder abilities ship in the Pro overlay (loaded via Pro_Loader).
		// Central sandbox storage location (wp-content/elphmcp-sandbox). Every store
		// resolves paths through this, so it must load before them.
		require_once ELPHMCP_DIR . 'includes/sandbox/class-sandbox-paths.php';
		require_once ELPHMCP_DIR . 'includes/class-widget-store.php';
		require_once ELPHMCP_DIR . 'includes/class-widget-loader.php';
		// Sandbox Bundle — portable cloud-ready format for blocks/widgets/snippets.
		require_once ELPHMCP_DIR . 'includes/sandbox/class-sandbox-bundle.php';
		require_once ELPHMCP_DIR . 'includes/sandbox/interface-sandbox-artifact.php';
		require_once ELPHMCP_DIR . 'includes/sandbox/class-sandbox-store.php';
		// Bundle adapters — present the Widget Builder + PHP Snippet stores as the
		// same cloud-ready artifact surface (ELPHMCP_Sandbox_Artifact) as the
		// block store, without touching either store's internals.
		require_once ELPHMCP_DIR . 'includes/sandbox/class-widget-bundle-adapter.php';
		require_once ELPHMCP_DIR . 'includes/sandbox/class-snippet-bundle-adapter.php';
		// Sandbox Cloud abilities — export/import any sandbox artifact (block/
		// widget/snippet) as a portable bundle over the cloud contract. Free tree;
		// registration is wired by the ability registrar (a later task).
		require_once ELPHMCP_DIR . 'includes/abilities/class-sandbox-cloud-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-cloud-abilities.php';
		// PHP Code Snippets (Sandbox) — free, capability-gated. AI can author +
		// validate drafts via MCP; only an admin can activate. The loader runs
		// ACTIVE snippets (hash-verified, fatal-isolated).
		require_once ELPHMCP_DIR . 'includes/class-php-snippet-validator.php';
		require_once ELPHMCP_DIR . 'includes/class-php-snippet-store.php';
		require_once ELPHMCP_DIR . 'includes/class-php-snippet-loader.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-php-snippet-abilities.php';
		// Atomic elements support (Elementor 4.0+).
		require_once ELPHMCP_DIR . 'includes/class-atomic-props.php';
		require_once ELPHMCP_DIR . 'includes/class-atomic-styles.php';
		require_once ELPHMCP_DIR . 'includes/class-atomic-widget-map.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-atomic-widget-abilities.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-atomic-layout-abilities.php';
		// Global Classes (Class Manager) reader — self-gates on Elementor 4.0+.
		require_once ELPHMCP_DIR . 'includes/abilities/class-global-classes-abilities.php';
		// Background library refresh.
		require_once ELPHMCP_DIR . 'includes/class-library-refresher.php';
		// Modules framework (free) + built-in modules. The registry boots active
		// modules on `init`; each module self-gates on its options + availability.
		require_once ELPHMCP_DIR . 'includes/modules/class-module.php';
		require_once ELPHMCP_DIR . 'includes/modules/class-modules-registry.php';
		require_once ELPHMCP_DIR . 'includes/modules/image-optimization/class-webp-generator.php';
		require_once ELPHMCP_DIR . 'includes/modules/image-optimization/class-image-optimizer.php';
		require_once ELPHMCP_DIR . 'includes/modules/image-optimization/class-webp-rewriter.php';
		require_once ELPHMCP_DIR . 'includes/modules/image-optimization/class-bulk-optimizer.php';
		require_once ELPHMCP_DIR . 'includes/modules/image-optimization/class-image-resizer.php';
		require_once ELPHMCP_DIR . 'includes/modules/image-optimization/class-image-optimization-module.php';
		require_once ELPHMCP_DIR . 'includes/modules/class-prompts-module.php';
		require_once ELPHMCP_DIR . 'includes/modules/class-brand-kits-module.php';
		require_once ELPHMCP_DIR . 'includes/modules/class-templates-module.php';
		require_once ELPHMCP_DIR . 'includes/modules/class-agent-skills-module.php';
		require_once ELPHMCP_DIR . 'includes/modules/svg-support/class-svg-sanitizer.php';
		require_once ELPHMCP_DIR . 'includes/modules/svg-support/class-svg-support-module.php';
		require_once ELPHMCP_DIR . 'includes/modules/class-cloud-module.php';
		// ELPHMCP Themer (free): builder-agnostic theme builder engine + module + MCP tools.
		require_once ELPHMCP_DIR . 'includes/themer/class-themer-matcher-registry.php';
		require_once ELPHMCP_DIR . 'includes/themer/class-themer-conditions.php';
		require_once ELPHMCP_DIR . 'includes/themer/class-themer-context.php';
		require_once ELPHMCP_DIR . 'includes/themer/class-themer-index.php';
		require_once ELPHMCP_DIR . 'includes/themer/class-themer-resolver.php';
		require_once ELPHMCP_DIR . 'includes/themer/class-themer-condition-schema.php';
		require_once ELPHMCP_DIR . 'includes/themer/class-themer-cpt.php';
		require_once ELPHMCP_DIR . 'includes/themer/class-themer-content-renderer.php';
		require_once ELPHMCP_DIR . 'includes/themer/class-themer-theme-adapters.php';
		require_once ELPHMCP_DIR . 'includes/themer/class-themer-render-controller.php';
		require_once ELPHMCP_DIR . 'includes/themer/class-themer-hfe-conflict.php';
		require_once ELPHMCP_DIR . 'includes/themer/class-themer-dynamic.php';
		require_once ELPHMCP_DIR . 'includes/themer/blocks/class-themer-blocks.php';
		require_once ELPHMCP_DIR . 'includes/themer/widgets/class-themer-widgets.php';
		require_once ELPHMCP_DIR . 'includes/themer/class-themer-metabox.php';
		require_once ELPHMCP_DIR . 'includes/themer/php/class-themer-php-store.php';
		require_once ELPHMCP_DIR . 'includes/themer/php/class-themer-php.php';
		require_once ELPHMCP_DIR . 'includes/themer/php/class-themer-php-renderer.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-themer-php-abilities.php';
		require_once ELPHMCP_DIR . 'includes/themer/php/class-themer-php-admin.php';
		require_once ELPHMCP_DIR . 'includes/abilities/class-themer-abilities.php';
		require_once ELPHMCP_DIR . 'includes/modules/class-themer-module.php';
		// Pro-tier units (SEO/a11y helpers + abilities, widget generator + builder
		// abilities, system-kit abilities, Pro brand kits, AI Chat). These ship in
		// the private Pro overlay (pro/) and are absent from the free build; the
		// loader require_once's each only when present, so the free plugin runs
		// with zero Pro references. Each unit still self-gates on license.
		require_once ELPHMCP_DIR . 'includes/class-pro-loader.php';
		ELPHMCP_Pro_Loader::load_runtime();

		require_once ELPHMCP_DIR . 'includes/abilities/class-ability-registrar.php';
		require_once ELPHMCP_DIR . 'includes/class-plugin.php';
	}

	/**
	 * Registers the non-admin runtime hooks shared by all contexts (post types,
	 * sandbox loaders, background library refresh).
	 *
	 * @since 2.1.0
	 */
	private static function wire_hooks(): void {
		// structuredContent must be a JSON object; the adapter assigns a tool's
		// return value to it verbatim, so a list result makes strict clients
		// reject the response. Our own abilities are normalized at registration,
		// but this catches everything else the server surfaces, including the
		// three core/* abilities we do not register ourselves. Normalization is
		// idempotent, so running on both paths is harmless.
		add_filter(
			'mcp_adapter_tool_call_result',
			array( 'ELPHMCP_Schema_Compat', 'normalize_result' ),
			99
		);

		// Sitewide Elementor templates (headers, footers, popups…) need theme rights.
		ELPHMCP_Post_Authorization::register();

		// Content search index: install-on-init + incremental re-index on save/delete.
		ELPHMCP_Search_Index::init();
		// OAuth sign-in: install storage on init (routes wired in later phases).
		ELPHMCP_OAuth_Server::init();
		// Content mirror: auto-export-on-save (gated by its option) + delete cleanup.
		ELPHMCP_Content_Mirror::init();
		// Headless-render preview tokens. Must hook early: the token has to be
		// honoured before template_redirect would bounce an unpublished post.
		ELPHMCP_Visual_Preview::init();
		// Automatic before/after verification around recorded page writes. The
		// hooks are always registered; each one self-gates on the opt-in setting.
		ELPHMCP_Visual_Ledger::init();
		add_action( 'init', array( 'ELPHMCP_Kit_Backup_Store', 'register_post_type' ) );
		add_action( 'init', array( 'ELPHMCP_Widget_Store', 'register_post_type' ) );
		( new ELPHMCP_Widget_Loader() )->register_hooks();
		add_action( 'init', array( 'ELPHMCP_PHP_Snippet_Store', 'register_post_type' ) );
		( new ELPHMCP_PHP_Snippet_Loader() )->register_hooks();
		// Block Builder (Pro overlay). Registers the elphmcp_block CPT + Gutenberg
		// block-category/init hooks only when the Pro class is present; the
		// loader self-gates on license internally.
		if ( class_exists( 'ELPHMCP_Block_Store' ) ) {
			add_action( 'init', array( 'ELPHMCP_Block_Store', 'register_post_type' ) );
			( new ELPHMCP_Block_Loader() )->register_hooks();
		}
		// Background refresh of the Pro Prompts / Brand Kits libraries — registered
		// unconditionally (cron runs in a non-admin context) so an expired 24h
		// cache self-heals without the user clicking "Sync Library".
		ELPHMCP_Library_Refresher::register();
		// Modules: register built-ins + Pro modules, seed defaults once, boot the
		// active ones on `init` (after registration, before most feature hooks).
		$elphmcp_modules = ELPHMCP_Modules_Registry::instance();
		$elphmcp_modules->register( new ELPHMCP_Image_Optimization_Module() );
		$elphmcp_modules->register( new ELPHMCP_Prompts_Module() );
		$elphmcp_modules->register( new ELPHMCP_Brand_Kits_Module() );
		$elphmcp_modules->register( new ELPHMCP_Templates_Module() );
		$elphmcp_modules->register( new ELPHMCP_Themer_Module() );
		$elphmcp_modules->register( new ELPHMCP_Agent_Skills_Module() );
		$elphmcp_modules->register( new ELPHMCP_SVG_Support_Module() );
		$elphmcp_modules->register( new ELPHMCP_Cloud_Module() );
		ELPHMCP_Pro_Loader::register_modules( $elphmcp_modules );
		do_action( 'elphmcp_register_modules', $elphmcp_modules );
		$elphmcp_modules->apply_defaults();
		add_action( 'init', array( $elphmcp_modules, 'boot_active' ), 5 );
		// AI Chat (Pro): REST routes + weekly model-list refresh cron + saved-
		// conversation CPT. No-op in the free build (classes absent).
		ELPHMCP_Pro_Loader::wire_runtime_hooks();

		// Admin-bar MCP status + exposure toggle (front-end + wp-admin; the class
		// self-gates on capability + is_admin_bar_showing()).
		( new ELPHMCP_Admin_Bar() )->init();

		// Updates from this fork's stable GitHub releases, installed unattended
		// by the self-updater (hosts may disable WordPress's own auto-updater).
		$elphmcp_github = new ELPHMCP_GitHub_Updater();
		$elphmcp_github->init();
		( new ELPHMCP_Self_Updater( $elphmcp_github ) )->init();
	}

	/**
	 * Loads admin-only classes and wires the Pro library admin-ajax handlers.
	 *
	 * @since 2.1.0
	 */
	private static function load_admin(): void {
		require_once ELPHMCP_DIR . 'includes/admin/class-admin.php';
		require_once ELPHMCP_DIR . 'includes/admin/class-mcpb-builder.php';

		// Brand Kits tab: Apply + Restore admin-ajax handlers.
		require_once ELPHMCP_DIR . 'includes/admin/class-brand-kits-ajax.php';
		ELPHMCP_Brand_Kits_Ajax::register();

		// Pro admin units (AI Chat page assets + Pro prompts/templates/skills +
		// Pro-library ajax). Loaded from the private Pro overlay when present;
		// no-op in the free build. wire_admin_hooks() replicates the previous
		// order: AI-chat page init, then the elphmcp_fs()-gated Pro handlers.
		ELPHMCP_Pro_Loader::load_admin();
		ELPHMCP_Pro_Loader::wire_admin_hooks();

		// Non-blocking, per-user-dismissible nudge to install Elementor when it is
		// absent (Elementor is optional; every other tool works without it).
		require_once ELPHMCP_DIR . 'includes/admin/class-elementor-notice.php';
		( new ELPHMCP_Elementor_Notice() )->init();

		// The upgrade banner and the Facebook community banner used to load here.
		// Both were Freemius-era upsell surfaces and were deleted when the license
		// gates came out; their require_once lines outlived them and fataled every
		// wp-admin request, because require_once on a missing file is fatal and
		// this whole method runs behind is_admin(). That is also why the front end
		// and the REST API kept serving normally while the dashboard was dead.
	}

	/**
	 * Checks that all required dependencies are available, queuing an admin
	 * notice listing anything missing.
	 *
	 * @since 2.1.0 (since 1.0.0 as elphmcp_check_dependencies)
	 *
	 * @return bool True if all dependencies are met.
	 */
	private static function check_dependencies(): bool {
		// PHP 8.1+ is required. Elementor 4.0+ uses 8.1+ features that silently
		// fail on older PHP (writes no-op, _elementor_data never persists).
		// WordPress only enforces Requires PHP at activation, not on every load —
		// so we re-check here to surface a clear admin notice if the host
		// downgraded PHP after the plugin was already installed.
		if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
			add_action(
				'admin_notices',
				function () {
					if ( ! current_user_can( 'manage_options' ) ) {
						return;
					}
					printf(
						'<div class="notice notice-error"><p>%s</p></div>',
						sprintf(
							/* translators: %s: current PHP version */
							esc_html__( 'ELPHMCP requires PHP 8.1 or higher. Your server is running PHP %s, please upgrade PHP to avoid silent Elementor write failures.', 'elphmcp' ),
							esc_html( PHP_VERSION )
						)
					);
				}
			);
			return false;
		}

		$missing = array();

		// WordPress Abilities API must be available. Core in WordPress 6.9+ (and
		// 7.0); only missing on older WordPress, which the plugin doesn't support.
		if ( ! function_exists( 'wp_register_ability' ) ) {
			$missing[] = 'WordPress Abilities API (requires WordPress 6.9+)';
		}

		// MCP Adapter: bundled with the plugin (ELPHMCP_Adapter_Bootstrap::ensure()
		// ran above). Only fails if the bundled source is missing/corrupt — a
		// broken build, not a user action.
		if ( ! class_exists( '\WP\MCP\Core\McpAdapter' ) ) {
			$missing[] = 'WordPress MCP Adapter (bundled, reinstall the plugin if this persists)';
		}

		if ( ! empty( $missing ) ) {
			add_action(
				'admin_notices',
				function () use ( $missing ) {
					$list = implode( ', ', $missing );
					printf(
						'<div class="notice notice-error"><p>%s</p></div>',
						sprintf(
							/* translators: %s: comma-separated list of missing dependencies */
							esc_html__( 'MCP Tools for Elementor requires the following to be installed and active: %s', 'elphmcp' ),
							'<strong>' . esc_html( $list ) . '</strong>'
						)
					);
				}
			);

			return false;
		}

		// Elementor is OPTIONAL. When absent, the plugin still loads and every
		// beyond-Elementor tool works; only the Elementor tool family + the
		// Elementor admin areas are unavailable. The non-blocking, per-user
		// dismissible "Install Elementor" nudge is handled by
		// ELPHMCP_Elementor_Notice, wired in load_admin().

		return true;
	}
}
