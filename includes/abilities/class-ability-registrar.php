<?php
/**
 * Registers all MCP Tools for Elementor abilities with the WordPress Abilities API.
 *
 * @package Aria
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Central registrar that coordinates registration of all ability groups.
 *
 * @since 1.0.0
 */
class Aria_Ability_Registrar {

	/**
	 * The data access layer.
	 *
	 * @var Aria_Data
	 */
	private $data;

	/**
	 * The element factory.
	 *
	 * @var Aria_Element_Factory
	 */
	private $factory;

	/**
	 * The schema generator.
	 *
	 * @var Aria_Schema_Generator
	 */
	private $schema_generator;

	/**
	 * The settings validator.
	 *
	 * @var Aria_Settings_Validator
	 */
	private $validator;

	/**
	 * All registered ability names.
	 *
	 * @var string[]
	 */
	private $ability_names = array();

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Aria_Data               $data             The data access layer.
	 * @param Aria_Element_Factory    $factory          The element factory.
	 * @param Aria_Schema_Generator   $schema_generator The schema generator.
	 * @param Aria_Settings_Validator $validator        The settings validator.
	 */
	public function __construct(
		Aria_Data $data,
		Aria_Element_Factory $factory,
		Aria_Schema_Generator $schema_generator,
		Aria_Settings_Validator $validator
	) {
		$this->data             = $data;
		$this->factory          = $factory;
		$this->schema_generator = $schema_generator;
		$this->validator        = $validator;
	}

	/**
	 * Registers all abilities across all phases.
	 *
	 * Must be called during the `wp_abilities_api_init` action.
	 *
	 * @since 1.0.0
	 *
	 * @param bool $elementor_active Whether Elementor is active. When false, only
	 *                               pure-WordPress tool groups are registered.
	 *                               Default true (preserves prior behavior for any
	 *                               caller that does not pass the flag).
	 *
	 * @return string[] Array of registered ability names.
	 */
	public function register_all( bool $elementor_active = true ): array {
		$profile = defined( 'ARIA_PROFILE_REGISTRATION' ) && ARIA_PROFILE_REGISTRATION;
		$started = $profile ? microtime( true ) : 0.0;
		try {
			$this->register_groups( $elementor_active );
		} catch ( \Throwable $e ) {
			// Ability registration runs on every admin page load and every REST
			// request, so an exception here is a site-wide fatal: wp-admin becomes
			// unreachable and the owner has to recover the site (issue #100, where a
			// host malware scanner had quarantined one of our class files, leaving
			// require_once satisfied but the class undeclared).
			//
			// No single tool group is worth locking an admin out of their own site.
			// Keep whatever registered before the failure and carry on; the tools
			// from the failed group are simply absent.
			if ( function_exists( 'error_log' ) ) {
				error_log( 'Aria: ability registration stopped early: ' . $e->getMessage() );
			}
		}

		if ( $profile && function_exists( 'error_log' ) ) {
			error_log( sprintf( 'Aria: ability registration took %.1f ms (%d tools).', ( microtime( true ) - $started ) * 1000, count( $this->ability_names ) ) );
		}

		/**
		 * Filters the registered ability names.
		 *
		 * @since 1.0.0
		 *
		 * @param string[] $ability_names The registered ability names.
		 */
		$this->ability_names = apply_filters( 'aria_ability_names', $this->ability_names );

		// F-013: aria_ability_names is a public seam, so a third-party
		// callback can hand back non-strings or names that don't match the MCP
		// ability-name grammar. Drop anything invalid before the list reaches
		// create_server(), which would otherwise register broken/undefined tools.
		$this->ability_names = self::sanitize_ability_names( $this->ability_names );

		return $this->ability_names;
	}

	/**
	 * Registers every ability group. Called through register_all()'s guard.
	 *
	 * @param bool $elementor_active Whether the Elementor-dependent groups load.
	 * @return void
	 */
	private function register_groups( bool $elementor_active = true ): void {
		// ---- Always-on: pure-WordPress tool groups (no Elementor needed) ----

		// Media Library query ability (list/search the site's own uploads).
		$media_library = new Aria_Media_Library_Abilities( $this->data );
		$media_library->register();
		$this->ability_names = array_merge( $this->ability_names, $media_library->get_ability_names() );

		// resize-media — only when the Image Optimization module is active (it reuses
		// that module's backup + compress + WebP machinery).
		if ( class_exists( 'Aria_Image_Resize_Abilities' )
			&& class_exists( 'Aria_Image_Optimization_Module' )
			&& Aria_Image_Optimization_Module::module_is_active() ) {
			$resize = new Aria_Image_Resize_Abilities();
			$resize->register();
			$this->ability_names = array_merge( $this->ability_names, $resize->get_ability_names() );
		}

		// WordPress Content abilities (posts/pages/CPT CRUD + taxonomy + meta).
		$content = new Aria_Content_Abilities();
		$content->register();
		$this->ability_names = array_merge( $this->ability_names, $content->get_ability_names() );

		// Gutenberg block abilities (discover blocks/patterns + incremental block-tree edits).
		$gutenberg = new Aria_Gutenberg_Abilities();
		$gutenberg->register();
		$this->ability_names = array_merge( $this->ability_names, $gutenberg->get_ability_names() );

		// Page Snapshot — always-on normalized page digest (read foundation).
		$snapshot = new Aria_Snapshot_Abilities( $this->data );
		$snapshot->register();
		$this->ability_names = array_merge( $this->ability_names, $snapshot->get_ability_names() );

		// AI-safe transactions — change ledger + rollback (always-on, write foundation).
		$transactions = new Aria_Transaction_Abilities();
		$transactions->register();
		$this->ability_names = array_merge( $this->ability_names, $transactions->get_ability_names() );

		// Content search — lexical index over pages/templates/widgets/globals (always-on).
		$search = new Aria_Search_Abilities();
		$search->register();
		$this->ability_names = array_merge( $this->ability_names, $search->get_ability_names() );

		// Content mirror — export/restore page content as git-trackable files (always-on).
		$mirror = new Aria_Content_Mirror_Abilities();
		$mirror->register();
		$this->ability_names = array_merge( $this->ability_names, $mirror->get_ability_names() );

		// Compact tool mode dispatcher (list-tools/get-tool-schema/call-tool).
		// Registered ALWAYS so wp_get_ability() resolves them, but deliberately
		// NOT added to $this->ability_names — register_mcp_server() surfaces them
		// only when dispatcher mode is on (otherwise they'd double the surface).
		$dispatcher = new Aria_Dispatcher_Abilities();
		$dispatcher->register();

		// Aria Themer MCP tools — only when the (free) Themer module is active.
		// The module boots on init:5, after this runs, so gate on the option directly.
		if ( class_exists( 'Aria_Themer_Abilities' )
			&& class_exists( 'Aria_Themer_Module' )
			&& Aria_Themer_Module::is_enabled() ) {
			$themer = new Aria_Themer_Abilities();
			$themer->register();
			$this->ability_names = array_merge( $this->ability_names, $themer->get_ability_names() );
		}

		// Aria Themer PHP-Template MCP tools — only when the feature toggle is on
		// (its own option, independent of the base Themer tools above).
		if ( class_exists( 'Aria_Themer_PHP_Abilities' )
			&& class_exists( 'Aria_Themer_PHP' )
			&& Aria_Themer_PHP::enabled() ) {
			$themer_php = new Aria_Themer_PHP_Abilities();
			$themer_php->register();
			$this->ability_names = array_merge( $this->ability_names, $themer_php->get_ability_names() );
		}

		// WordPress Settings abilities (curated site-settings read/update).
		$settings = new Aria_Settings_Abilities();
		$settings->register();
		$this->ability_names = array_merge( $this->ability_names, $settings->get_ability_names() );

		// WordPress Plugins & Themes abilities.
		$plugins = new Aria_Plugin_Abilities();
		$plugins->register();
		$this->ability_names = array_merge( $this->ability_names, $plugins->get_ability_names() );

		$themes = new Aria_Theme_Abilities();
		$themes->register();
		$this->ability_names = array_merge( $this->ability_names, $themes->get_ability_names() );

		// WordPress Users abilities.
		$users = new Aria_User_Abilities();
		$users->register();
		$this->ability_names = array_merge( $this->ability_names, $users->get_ability_names() );

		// WordPress Nav Menu abilities (menus, items, theme locations, render).
		$nav_menus = new Aria_Nav_Menu_Abilities();
		$nav_menus->register();
		$this->ability_names = array_merge( $this->ability_names, $nav_menus->get_ability_names() );

		// ACF abilities — only when Advanced Custom Fields (free or Pro) is active.
		if ( class_exists( 'Aria_ACF_Abilities' ) && Aria_ACF_Abilities::acf_active() ) {
			$acf = new Aria_ACF_Abilities();
			$acf->register();
			$this->ability_names = array_merge( $this->ability_names, $acf->get_ability_names() );
		}

		// WooCommerce abilities (Pro) — only when WooCommerce is active.
		if ( class_exists( 'Aria_Woo_Integration' ) && Aria_Woo_Integration::woo_active() ) {
			$woo = new Aria_Woo_Integration();
			$woo->register();
			$this->ability_names = array_merge( $this->ability_names, $woo->get_ability_names() );
		}

		// Meta Box abilities — only when Meta Box (free or extensions) is active.
		if ( class_exists( 'Aria_Meta_Box_Abilities' ) && Aria_Meta_Box_Abilities::metabox_active() ) {
			$metabox = new Aria_Meta_Box_Abilities();
			$metabox->register();
			$this->ability_names = array_merge( $this->ability_names, $metabox->get_ability_names() );
		}

		// Forms-tab integrations. Each registers only when its own plugin is
		// active (is_available()); adapters not yet implemented are skipped.
		$form_integrations = array();
		foreach ( array(
			'Aria_CF7_Integration',
			'Aria_WPForms_Integration',
			'Aria_GravityForms_Integration',
			'Aria_FluentForms_Integration',
			'Aria_NinjaForms_Integration',
			'Aria_Formidable_Integration',
			'Aria_MetForm_Integration',
			'Aria_SureForms_Integration',
			'Aria_Forminator_Integration',
		) as $aria_form_class ) {
			if ( class_exists( $aria_form_class ) ) {
				$form_integrations[] = new $aria_form_class();
			}
		}
		foreach ( $form_integrations as $form_integration ) {
			if ( $form_integration->is_available() ) {
				$form_integration->register();
				$this->ability_names = array_merge( $this->ability_names, $form_integration->get_ability_names() );
			}
		}

		// SEO-plugin integrations. Each registers only when its own SEO plugin is
		// active; adapters not yet implemented are skipped.
		$seo_integrations = array();
		foreach ( array(
			'Aria_SlimSEO_Integration',
			'Aria_Yoast_Integration',
			'Aria_RankMath_Integration',
			'Aria_AIOSEO_Integration',
			'Aria_SeoPress_Integration',
			'Aria_SEOFramework_Integration',
			'Aria_SureRank_Integration',
		) as $aria_seo_class ) {
			if ( class_exists( $aria_seo_class ) ) {
				$seo_integrations[] = new $aria_seo_class();
			}
		}
		foreach ( $seo_integrations as $seo_integration ) {
			if ( $seo_integration->is_available() ) {
				$seo_integration->register();
				$this->ability_names = array_merge( $this->ability_names, $seo_integration->get_ability_names() );
			}
		}

		// Themes-tab integrations — the framework-agnostic active-theme pack always,
		// per-framework packs only when that framework is the active theme.
		$theme_integrations = array();
		if ( class_exists( 'Aria_Active_Theme_Integration' ) ) {
			$theme_integrations[] = new Aria_Active_Theme_Integration();
		}
		if ( class_exists( 'Aria_Astra_Integration' ) ) {
			$theme_integrations[] = new Aria_Astra_Integration();
		}
		if ( class_exists( 'Aria_Spectra_Integration' ) ) {
			$theme_integrations[] = new Aria_Spectra_Integration();
		}
		foreach ( $theme_integrations as $theme_integration ) {
			if ( $theme_integration->is_available() ) {
				$theme_integration->register();
				$this->ability_names = array_merge( $this->ability_names, $theme_integration->get_ability_names() );
			}
		}

		// Elementor addon widget packs (Pro). Each pack contributes ONE read
		// tool for discovery + curation; widgets are placed with the generic
		// add-free-widget tool, so there is deliberately no write tool here.
		$addon_packs = array();
		foreach ( array( 'Aria_EssentialAddons_Integration', 'Aria_PremiumAddons_Integration' ) as $aria_addon_class ) {
			if ( class_exists( $aria_addon_class ) ) {
				$addon_packs[] = new $aria_addon_class();
			}
		}
		foreach ( $addon_packs as $addon_pack ) {
			if ( $addon_pack->is_available() ) {
				$addon_pack->register();
				$this->ability_names = array_merge( $this->ability_names, $addon_pack->get_ability_names() );
			}
		}

		// Ultimate Addons for Elementor (Pro), formerly Header Footer Elementor.
		// Both a widget pack AND a data plugin, so unlike the pure packs it keeps
		// the house read/write dispatcher pair: discovery + templates on read,
		// templates on write.
		if ( class_exists( 'Aria_UAE_Integration' ) ) {
			$aria_uae = new Aria_UAE_Integration();
			if ( $aria_uae->is_available() ) {
				$aria_uae->register();
				$this->ability_names = array_merge( $this->ability_names, $aria_uae->get_ability_names() );
			}
		}

		// Performance Analyzer (read-only).
		$performance = new Aria_Performance_Abilities();
		$performance->register();
		$this->ability_names = array_merge( $this->ability_names, $performance->get_ability_names() );

		// Filesystem abilities (writes disabled-by-default).
		$filesystem = new Aria_Filesystem_Abilities();
		$filesystem->register();
		$this->ability_names = array_merge( $this->ability_names, $filesystem->get_ability_names() );

		// Database abilities (writes disabled-by-default).
		$database = new Aria_Database_Abilities();
		$database->register();
		$this->ability_names = array_merge( $this->ability_names, $database->get_ability_names() );

		// WP-CLI tools (run + background jobs; disabled-by-default, manage_options).
		$wpcli = new Aria_WPCLI_Abilities();
		$wpcli->register();
		$this->ability_names = array_merge( $this->ability_names, $wpcli->get_ability_names() );

		// Security & Malware Scanner (read-only).
		$security = new Aria_Security_Abilities();
		$security->register();
		$this->ability_names = array_merge( $this->ability_names, $security->get_ability_names() );

		// PHP Snippet abilities (Sandbox) — free, capability-gated, no Elementor.
		if ( class_exists( 'Aria_PHP_Snippet_Abilities' ) ) {
			$php_snippets = new Aria_PHP_Snippet_Abilities();
			$php_snippets->register();
			$this->ability_names = array_merge( $this->ability_names, $php_snippets->get_ability_names() );
		}

		// Block Builder (Pro; self-guards on license). Gutenberg, not Elementor-gated.
		if ( class_exists( 'Aria_Block_Builder_Abilities' ) ) {
			$block_builder = new Aria_Block_Builder_Abilities();
			$block_builder->register();
			$this->ability_names = array_merge( $this->ability_names, $block_builder->get_ability_names() );
		}
		// Sandbox cloud export/import (free; operates over the bundle contract).
		if ( class_exists( 'Aria_Sandbox_Cloud_Abilities' ) ) {
			$cloud = new Aria_Sandbox_Cloud_Abilities();
			$cloud->register();
			$this->ability_names = array_merge( $this->ability_names, $cloud->get_ability_names() );
		}

		// Aria Cloud sync tools — only when the site is connected to a cloud account.
		if ( class_exists( 'Aria_Cloud_Abilities' ) && class_exists( 'Aria_Cloud_Module' )
			&& Aria_Cloud_Module::is_enabled() && Aria_Cloud::is_connected() ) {
			$cloud_sync = new Aria_Cloud_Abilities();
			$cloud_sync->register();
			$this->ability_names = array_merge( $this->ability_names, $cloud_sync->get_ability_names() );
		}

		// Stock-image provider tools (search-images + sideload-image) — pure WP core
		// (a stock-provider search + a Media Library sideload), no Elementor needed,
		// so they register on any site. add-stock-image (adds a widget) is gated below.
		$stock_images = new Aria_Stock_Image_Abilities( $this->data, $this->factory );
		$stock_images->register_provider_tools();
		$this->ability_names = array_merge( $this->ability_names, $stock_images->provider_tool_names() );

		// ---- Elementor-dependent groups: only when Elementor is active ----
		if ( $elementor_active ) {
			// P0 query/discovery.
			$query = new Aria_Query_Abilities( $this->data, $this->schema_generator );
			$query->register();
			$this->ability_names = array_merge( $this->ability_names, $query->get_ability_names() );

			// P1 page CRUD.
			$pages = new Aria_Page_Abilities( $this->data, $this->factory );
			$pages->register();
			$this->ability_names = array_merge( $this->ability_names, $pages->get_ability_names() );

			// P1 layout/container.
			$layout = new Aria_Layout_Abilities( $this->data, $this->factory );
			$layout->register();
			$this->ability_names = array_merge( $this->ability_names, $layout->get_ability_names() );

			// Widgets (catalog-backed).
			$widgets = new Aria_Widget_Abilities( $this->data, $this->factory, $this->schema_generator, $this->validator );
			$widgets->register();
			$this->ability_names = array_merge( $this->ability_names, $widgets->get_ability_names() );

			// Templates.
			$templates = new Aria_Template_Abilities( $this->data, $this->factory );
			$templates->register();
			$this->ability_names = array_merge( $this->ability_names, $templates->get_ability_names() );

			// Global settings.
			$globals = new Aria_Global_Abilities( $this->data );
			$globals->register();
			$this->ability_names = array_merge( $this->ability_names, $globals->get_ability_names() );

			// Composite build-page.
			$composite = new Aria_Composite_Abilities( $this->data, $this->factory );
			$composite->register();
			$this->ability_names = array_merge( $this->ability_names, $composite->get_ability_names() );

			// Stock images: the add-stock-image widget tool (provider search + sideload
			// registered unconditionally above); this one adds an image widget so it
			// needs Elementor.
			$stock_images->register_widget_tool();
			$this->ability_names[] = 'aria/add-stock-image';

			// SVG icons.
			$svg_icons = new Aria_Svg_Icon_Abilities( $this->data, $this->factory );
			$svg_icons->register();
			$this->ability_names = array_merge( $this->ability_names, $svg_icons->get_ability_names() );

			// Custom code (CSS, JS, snippets).
			$custom_code = new Aria_Custom_Code_Abilities( $this->data, $this->factory );
			$custom_code->register();
			$this->ability_names = array_merge( $this->ability_names, $custom_code->get_ability_names() );

			// Atomic widgets (Elementor 4.0+; self-guards on version).
			$atomic_widgets = new Aria_Atomic_Widget_Abilities( $this->data, $this->factory );
			$atomic_widgets->register();
			$this->ability_names = array_merge( $this->ability_names, $atomic_widgets->get_ability_names() );

			// Atomic layout (Elementor 4.0+; includes detect-elementor-version).
			$atomic_layout = new Aria_Atomic_Layout_Abilities( $this->data, $this->factory );
			$atomic_layout->register();
			$this->ability_names = array_merge( $this->ability_names, $atomic_layout->get_ability_names() );

			// Global Classes reader — self-gates on Elementor 4.0+.
			if ( class_exists( 'Aria_Global_Classes_Abilities' ) ) {
				$global_classes = new Aria_Global_Classes_Abilities();
				$global_classes->register();
				$this->ability_names = array_merge( $this->ability_names, $global_classes->get_ability_names() );
			}

			// Brand kit / system-kit (Pro; self-guards on license).
			if ( class_exists( 'Aria_System_Kit_Abilities' ) ) {
				$brand_kits = new Aria_System_Kit_Abilities();
				$brand_kits->register();
				$this->ability_names = array_merge( $this->ability_names, $brand_kits->get_ability_names() );
			}

			// SEO toolkit (Pro; self-guards on license).
			if ( class_exists( 'Aria_Seo_Abilities' ) ) {
				$seo = new Aria_Seo_Abilities( $this->data );
				$seo->register();
				$this->ability_names = array_merge( $this->ability_names, $seo->get_ability_names() );
			}

			// Accessibility toolkit (Pro; self-guards on license).
			if ( class_exists( 'Aria_A11y_Abilities' ) ) {
				$a11y = new Aria_A11y_Abilities( $this->data );
				$a11y->register();
				$this->ability_names = array_merge( $this->ability_names, $a11y->get_ability_names() );
			}

			// Widget Builder (Pro; self-guards on license).
			if ( class_exists( 'Aria_Widget_Builder_Abilities' ) ) {
				$widget_builder = new Aria_Widget_Builder_Abilities();
				$widget_builder->register();
				$this->ability_names = array_merge( $this->ability_names, $widget_builder->get_ability_names() );
			}
		}

		// Skills read-side (Pro; self-guards on license). Not Elementor-dependent,
		// so it registers regardless of whether Elementor is active — but gated by
		// the Agent Skills module so the admin can switch the runtime exposure off.
		if ( class_exists( 'Aria_Skill_Abilities' )
			&& class_exists( 'Aria_Agent_Skills_Module' )
			&& Aria_Agent_Skills_Module::is_enabled() ) {
			$skills = new Aria_Skill_Abilities();
			$skills->register();
			$this->ability_names = array_merge( $this->ability_names, $skills->get_ability_names() );
		}

		// Project Memory (Pro; self-guards on license). Not Elementor-dependent;
		// gated by the Memory module so the admin can switch the runtime exposure
		// off. is_enabled() runs before the module's init boot.
		if ( class_exists( 'Aria_Memory_Abilities' )
			&& class_exists( 'Aria_Memory_Module' )
			&& Aria_Memory_Module::is_enabled() ) {
			$memory = new Aria_Memory_Abilities();
			$memory->register();
			$this->ability_names = array_merge( $this->ability_names, $memory->get_ability_names() );
		}
	}

	/**
	 * Keeps only well-formed MCP ability names — `[a-z0-9-]+/[a-z0-9-]+` — from
	 * whatever the aria_ability_names filter returned. Non-array input
	 * yields an empty list.
	 *
	 * @since 3.3.1
	 *
	 * @param mixed $names Filter return value.
	 * @return string[] Validated ability names.
	 */
	private static function sanitize_ability_names( $names ): array {
		if ( ! is_array( $names ) ) {
			return array();
		}

		return array_values(
			array_filter(
				$names,
				static function ( $name ) {
					return is_string( $name ) && (bool) preg_match( '/^[a-z0-9-]+\/[a-z0-9-]+$/', $name );
				}
			)
		);
	}

	/**
	 * Gets the list of registered ability names.
	 *
	 * @since 1.0.0
	 *
	 * @return string[] Array of ability names.
	 */
	public function get_ability_names(): array {
		return $this->ability_names;
	}
}
