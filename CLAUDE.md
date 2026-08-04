# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

MCP Tools for Elementor Plugin — a WordPress plugin that extends the official WordPress MCP Adapter to expose Elementor data, widgets, structures, and methods as MCP (Model Context Protocol) tools. This enables AI tools (Claude, Cursor, etc.) to create and manipulate Elementor page designs programmatically via up to ~130 MCP tools (scales with environment; see live-verified counts below). **v3.0.0 is the first major release of the rebranded ELPHMCP and bundles the whole step beyond Elementor as a single release** (previous release: 2.2.0): (1) the MCP namespace + server route renamed `elementor-mcp` → `elphmcp`; (2) the 62 per-widget convenience tools folded into a catalog-backed model (5 widget tools), so the active surface is far smaller while every widget remains reachable; (3) **domain 1 — 8 general-WordPress Content tools** (create/read/update/list/delete posts of any type, plus taxonomy and post-type discovery) built on WP core, never touching `_elementor_data`; (4) **domain 2 — 2 WordPress Settings tools** (`get-settings`/`update-settings`) over a curated, typed allowlist of core WordPress settings; (5) **domain 3 — 13 WordPress Plugins & Themes tools** (discover/install/update/activate/delete plugins and themes; wordpress.org-only; writes disabled-by-default); (6) **domain 4 — 3 WordPress Media Library tools** (`get-media`/`update-media`/`delete-media`) to fetch attachment detail, edit metadata, and delete attachments — `delete-media` ships disabled-by-default and requires `confirm:true`; (7) **domain 5 — 4 WordPress Users tools** (`list-users`/`get-user`/`create-user`/`update-user`) for safe user management — reads enabled-by-default, writes disabled-by-default, no delete/role-change tool, administrators untouchable via MCP; (8) **domain 7 — 6 Filesystem tools** (`read-file`/`list-directory`/`search-files` enabled-by-default; `write-file`/`edit-file`/`delete-file` disabled-by-default) confined to ABSPATH, writes auto-backed-up and audit-logged, `wp-config.php`/`.htaccess` refused, `edit_files` capability enforced; and (9) **domain 8 — 6 Database tools** (`list-tables`/`describe-table`/`query` read-only enabled-by-default; `insert-row`/`update-rows`/`delete-rows` structured/parameterized writes disabled-by-default) — read path bounded by a read-only-SQL validator, writes use `$wpdb` (no raw write-SQL/DDL), refuse `wp_users`/`wp_usermeta`, force a WHERE clause, snapshot a before-image to an audit log. The Performance domain also gains a **Security & Malware Scanner** (`scan-security`) — the security counterpart to the Performance Analyzer — a read-only, self-contained scan across malware heuristics, core-file integrity, hardening, and outdated/abandoned software that returns a scored report; it registers unconditionally and is enabled by default.

## Companion projects (sibling folders, edit from here)

| Project | Path | What it is |
|---|---|---|
| **Master prompts library** | `E:\MSR Builds\Products\ELPHMCP\prompts\` | Source-of-truth markdown files for the 50+ Premium Prompts. 10 categories (Automotive, Food & Dining, General, Health & Wellness, Home Services, Lifestyle & Entertainment, Pets, Professional Services, Retail, Weddings). Never bundled in the plugin zip. |
| **Website + docs + API** | `E:\MSR Builds\Products\ELPHMCP\website\` | Astro 5 + Starlight + Tailwind + Postgres + Drizzle. Hosts the marketing site, comprehensive docs, and the `/api/elphmcp/prompts.json` license-gated endpoint the plugin's Pro Prompts page fetches from. See `website/PLAN.md` for the full implementation spec. Hosted via Dokploy at `github.com/paulopegasif/elphmcp` (planned). |

When editing premium-prompts behavior, the plugin code (`includes/admin/class-pro-prompts.php`) and the website's API endpoint (`website/src/pages/api/elphmcp/prompts.json.ts` per the PLAN) must stay in sync via the contract in `docs/PREMIUM_PROMPTS_API.md`.

**Prior status: v3.3.0 — the "intelligence, not just transport" release.** Adds five cross-cutting features + a community contribution, all free & always-on: **Page Snapshot** (`get-page-snapshot` — one normalized page digest; a11y/seo audit sections are Pro), **AI-safe Transactions** (`list-changes`/`get-change`/`rollback-change` — unified change ledger + rollback, over Elementor/filesystem/database, surfaced via MCP and a new **History** admin tab; `ELPHMCP_Change_Log` recorder), **Content Search** (`search-content`/`reindex-search` — lexical field-weighted retrieval over the plugin's first custom table `{prefix}elphmcp_search_index`, incremental on-save reindex; `ELPHMCP_Search_Ranker`/`_Index`), **Content Mirror** (`export-content`/`restore-content`/`list-content-exports` — git-trackable JSON export of page content, opt-in on-save), **Navigation Menus** (`menu-read`/`menu-write` dispatchers + `[elphmcp_menu]` shortcode, community PR #85), and the **multi-site proxy** (`@msrbuilds/elphmcp-proxy` 1.9.0 — `ELPHMCP_SITES` registry + `elphmcp_list_sites`/`elphmcp_use_site`). +11 always-on MCP tools over the pre-3.3.0 baseline. Design/plan docs in `docs/superpowers/`; roadmap follow-ups (embedding rerank, broad dry-run/preview, media/settings rollback) deferred to future releases.

**Current status: v3.7.0 (in `main`, tagged) — the Sandbox Blocks + Agent Project Memory release.** Two Pro features: (1) **Gutenberg Block authoring in the Sandbox** — the Sandbox parent page is now a 3-card overview (Blocks / Widgets / PHP Snippets), each with its own `?page=elphmcp-widgets&view=…` management screen. An AI agent designs a custom Gutenberg block from a structured spec; the plugin compiles it into a **sandboxed dynamic block** (block.json + PHP render) under `wp-content/elphmcp-sandbox` via a shared `Sandbox_Template_Compiler`, draft-by-default, activated by a human, appearing in the inserter under "ELPHMCP Custom" with a server-side live preview. `ELPHMCP_Block_Store` + block loader; blocks/widgets export/import as portable JSON bundles (MCP + admin, imports always land as a new inactive draft) — the **cloud-ready artifact backbone** for a future ELPHMCP Cloud sync. New `elphmcp-blocks` skill. **DEFAULTS_VERSION=24** for the sandbox work. **Two live-caught traps:** a `file:`-registered render omits `editorScript`/`style` and the loader registers them with `Sandbox_Store::artifact_url()` + wp-* deps set directly on the `WP_Block_Type` (block.json `file:` URLs mangle for uploads-dir blocks); and `render.php` must **echo, not return** (WP wraps it in its own `ob_start`/`require`/`ob_get_clean` and ignores the return). (2) **Agent Project Memory** — the plugin remembers a site across agent sessions so a connected agent stops guessing (the AUTO-populated companion to the free **Context** tab). CPT `elphmcp_memory` where **post status is the trust gate** (`pending` agent-proposed → `publish` admin-approved → injected); approved guidance composes a "## Project memory" block injected into discovery context via a new free `elphmcp_discovery_memory` seam (mirrors the skills seam). 3 Pro MCP tools (`recall`/`remember`/`save-session-summary`, disabled-by-default), a capped `elphmcp_memory_sessions` option, a change-ledger-derived `ELPHMCP_Memory_Digest`, an hourly rollup + opt-in AI-Chat LLM summary, and a new **Memory** admin tab (approve/reject/edit/settings). Behind a **Memory** module kill-switch (on by default). **DEFAULTS_VERSION=25.** Deferred fast-follows (data models ready): guardrail ENFORCEMENT (a `Memory_Enforcer` on `severity=block` + structured `target`) and cross-site memory sync over the sandbox cloud-bundle contract. Classes in `pro/includes/memory/`; tests `pro/tests/unit/memory/` (Memory suite).

**Prior status: v3.6.0 — the Elementor Addons release.** Adds the **Elementor Addons domain** (Pro, 3 plugins, 4 tools) on a new **Elementor Addons** group under the Plugins Tools sub-tab, plus free Themer/UAE conflict handling and the #100 resilience fix.

**This domain deliberately breaks the two-dispatcher rule — read this before touching it.** Two shapes:

1. **Widget packs, discovery ONLY** — `essential-addons-read` (Essential Addons for Elementor, prefix `eael-`) and `premium-addons-read` (Premium Addons, prefix `premium-`). **There is no add tool, on purpose.** Addon widgets register into **Elementor's own widget registry**, so `add-free-widget` already places them (proven live with a real `eael-fancy-text`); what was missing was *discovery*, since `list-widgets` serves the curated core catalog. Adding a second placement path would only duplicate `add-free-widget`.
2. **`uae-read` / `uae-write`** — **Ultimate Addons for Elementor (UAE)**. **There are TWO separate, independent plugins here, and assuming one is an add-on of the other is the bug fixed in 3.6.2.** (a) The FREE one, *formerly Header Footer Elementor*: Brainstorm Force renamed it, but the wordpress.org **slug is still `header-footer-elementor`** and every internal identifier still says HFE (`Header_Footer_Elementor`, `HFE_VER`, the `elementor-hf` CPT, `ehf_*` meta, the `hfe-` widget prefix). It supplies the **templates** (header/footer/block + display conditions) and 7 `hfe-*` widgets. (b) **UAE Pro**, slug **`ultimate-elementor`**, plugin name "Ultimate Addons for Elementor Pro", constants `UAEL_*`: a **standalone** 40+ widget pack (`uael-*`) with **no CPT and no templates of its own**. It does NOT require the free plugin and is commonly installed alone. So detection is split: `templates_available()` = free plugin (`Header_Footer_Elementor` / `elementor-hf`), `pro_pack_available()` = `UAEL_VER`/`UAEL_Loader`, and `is_active()` = **either**. `ELPHMCP_UAE_Integration` **extends** `ELPHMCP_Addon_Pack_Integration`; its read dispatcher carries `list-widgets`/`get-widget-schema` always, plus `list-templates`/`get-template` **only when the free plugin is present**; the write dispatcher (`create-template`/`update-template`/`set-display-conditions`/`delete-template`, confirm-gated) is **not registered at all** without it, since every op targets the CPT. Template CONTENT is built with the normal Elementor tools against the returned `template_id` (same split as ELPHMCP Themer). `get_ability_names()` on the pack base was un-`final`ed so a pack that is also a data plugin can add a write dispatcher. **Live-verified on a UAE-Pro-only site: 42 `uael-*` widgets, `uael-advanced-heading` = 283 controls (capped to 80), placed successfully with `add-free-widget`.**

**Schema filtering is mandatory, not cosmetic.** Live control counts: `eael-pricing-table` 456, `eael-adv-accordion` 467, `premium-addon-banner` 391, `hfe-infocard` 279. Tab-filtering is useless (EA reports every control as `tab=content`); the base filters by control TYPE (`CONTENT_TYPES`) and caps at `DEFAULT_CAP = 80`, reporting `total_controls` vs `shown`. `full:true` returns everything.

Classes: `ELPHMCP_Addon_Pack_Integration` (abstract base), `ELPHMCP_EssentialAddons_Integration`, `ELPHMCP_PremiumAddons_Integration`, `ELPHMCP_UAE_Integration` — all in `pro/includes/abilities/addons/`, loaded via `ELPHMCP_Pro_Loader`, registered in `class-ability-registrar.php`. Admin: `plugin_groups()` gains `addons`; catalog keys `wp_ea` / `wp_premium` / `wp_uae`, each carrying an `available` flag from `essential_addons_available()` / `premium_addons_available()` / `uae_available()`; `ELPHMCP_Admin::addon_tool_slugs()` (4 slugs, drift-guard exclusion). **`DEFAULTS_VERSION = 23`** seeds `elphmcp/uae-write` disabled-by-default (site-wide render). Skill: `pro/skills/elphmcp-plugins/addons/SKILL.md` (nested sub-skill). Tests: `pro/tests/unit/addons/`.

**ELPHMCP Themer / UAE conflict (free tree — the clash exists whenever the free Themer module + UAE are both active).** `ELPHMCP_Themer_HFE_Conflict` (`includes/themer/class-themer-hfe-conflict.php`, wired from `ELPHMCP_Themer_Module::register()`) shows a dismissible admin notice and gives **Themer priority PER SLOT** by filtering UAE's own render gates `enable_hfe_render_header` / `enable_hfe_render_footer` / `enable_hfe_render_before_footer` (real hook names, read from source — do not guess). Per-slot, not global: blanket-disabling UAE would silently delete a working footer to fix a header. **Fail-safe:** `themer_claims()` returns false on any resolution failure, so a bug here can never leave a site with no header.

**Also in 3.6.0 — issue #100, a fatal on every wp-admin page load and REST request.** Host malware scanners (Imunify360/maldet/Wordfence/ModSecurity) were **quarantining `includes/security/class-security-malware-audit.php`**, because a malware scanner necessarily contains the webshell signatures it hunts for and that file spelled them out verbatim. Quarantining **zeroes the file in place**, so `require_once` SUCCEEDS silently but the class is never declared, and the fatal then surfaces far away at `class-security-scanner.php:43`. **Diagnostic tell:** a missing file would fatal at the require line; a fatal *inside* the scanner proves the file loaded but declared nothing. Two independent fixes, keep both: (1) `signature_tokens()` + `expand()` assemble signature literals from fragments at runtime so no intact signature sits on disk (compiled patterns verified byte-identical, test-pinned); (2) registration must never build a scan engine — `ELPHMCP_Security_Scanner` creates its audits **lazily**, and `ELPHMCP_Ability_Registrar::register_all()` wraps `register_groups()` in a `Throwable` guard so one unavailable group degrades to those tools being absent instead of fataling wp-admin. **Never write malware/webshell signature literals out intact anywhere, including tests.** Guards: `pro/tests/unit/Security/Issue100QuarantineResilienceTest.php`.

**Prior status: v3.4.0 — the Themes / WP-CLI / SVG release.** Beyond the Themes domain detailed below, v3.4.0 also ships: **WP-CLI tools** (`run-wp-cli`/`dispatch-wp-cli`/`get-wp-cli-job`/`list-wp-cli-jobs` — sync + background jobs, disabled-by-default, `manage_options`, blocklist-guarded, in-process or `proc_open` shell path; `ELPHMCP_WPCLI_Validator`/`_Runner`/`_Jobs` in `includes/wpcli/` + `ELPHMCP_WPCLI_Abilities`; new "WP-CLI" Tools category; defaults v18); the **SVG Uploads module** (`includes/modules/svg-support/`, free, opt-in — registers the `svg` mime, fixes `wp_check_filetype_and_ext()` on the REST/sideload path, and sanitizes every upload with the bundled `enshrined/svg-sanitize`, fail-closed; `ELPHMCP_SVG_Support_Module` + `ELPHMCP_SVG_Sanitizer`); `get-block-schema` now surfaces Spectra's shared-helper container attributes (`shared_attributes` map); and `search-images`/`sideload-image` register as **core** WordPress tools (no Elementor gate). The Themes domain: a new **Themes** Tools sub-tab hosting theme integrations on the ACF two-dispatcher pattern (one Read tool, one Write tool bundling internal operations), on a shared abstract base `ELPHMCP_Theme_Integration` (register/dispatch/catalog/per-op permission). Three layers: (1) **Active Theme** (`theme-read`/`theme-write`, any active theme) with `get-theme-context` (active/parent, detected framework, is_block_theme, supports, menu locations, child status), `get-mods`/`set-mods` (theme_mod, structural keys refused), and `create-child-theme` (`ELPHMCP_Child_Theme_Builder`: scaffold style.css + functions.php and activate a child of the active parent so the agent can then edit theme files via the Filesystem tools; `confirm:true`, idempotent, refuses grandchildren); (2) **Astra** (`astra-read`/`astra-write`, registers only when `get_template()==='astra'`) with generic `get-settings`/`update-settings` over a curated `astra-settings` allowlist (colors/typography/layout/header-footer), refreshing Astra's CSS cache via `astra_clear_all_assets_cache()`; (3) **Spectra Blocks** (`spectra-read`/`spectra-write`, registers only when the Spectra plugin — Ultimate Addons for Gutenberg — is active; a 3rd Themes card, the blocks/builder pack). Spectra-aware discover -> inspect -> act mirroring the Elementor widget catalog: `list-blocks` (dynamic catalog from `UAGB_Block_Module::get_blocks_info()`, excludes child/extension/deprecated), `get-block-schema` (a block's **real attributes — names + defaults read from Spectra's own `includes/blocks/<slug>/attributes.php`**, a highlighted verified subset by default or the first `DEFAULT_CAP` capped, `full:true` = whole set — plus an example + doc link), `add-block` (insert caller attrs + a generated `block_id`; Spectra applies its own defaults; container blocks get their inner-block template via a `STRUCTURE` hint map). Reads on by default; the three write dispatchers ship disabled-by-default (defaults v17). Building pages with a theme's blocks reuses the Gutenberg tools; this domain supplies the context. New classes: `ELPHMCP_Theme_Integration` (base), `ELPHMCP_Active_Theme_Integration`, `ELPHMCP_Astra_Integration`, `ELPHMCP_Child_Theme_Builder`, `ELPHMCP_Spectra_Integration` (`includes/abilities/`), `ELPHMCP_Spectra_Catalog` (`includes/blocks-catalog/`); registered in `class-ability-registrar.php` (available-integrations loop) and loaded in `class-bootstrap.php`. Admin: `platform_tabs()` gains `themes`; catalog categories `theme_active` and a combined `theme_astra_spectra` (Astra + Spectra grouped as one "combo" section — each tool carries an `available` flag from `ELPHMCP_Admin::astra_available()` / `spectra_available()`, so its toggle greys out + disables when its component is inactive, mirroring the Elementor-inactive gating, with a per-card `unavailable_note`); `ELPHMCP_Admin::theme_tool_slugs()` (drift-guard exclusion, 6 slugs). **Risk note (like Filesystem):** `create-child-theme` writes `functions.php` and activating a theme + the subsequent Filesystem file writes are effectively code execution; both stay behind the disabled-by-default + `edit_files`/`switch_themes` gates. Tests: `pro/tests/unit/themes/` (a `Themes` phpunit suite, 44 tests). Kadence/GeneratePress packs are follow-ups on the same base. **Two gotchas learned live:** (a) a theme integration's `register()` MUST pass `'category' => 'elphmcp'` to `elphmcp_register_ability` or `wp_register_ability` silently drops it (the no-op test stub hid this; caught by a WP-CLI smoke test); (b) never hand-guess Spectra attribute names — WordPress stores any `uagb/*` attribute silently, so a wrong name looks like it "works" but never drives the block. Read the real names from `attributes.php`.

**Prior status: v3.0.0 — All phases implemented (P0/P1/P2) plus Elementor 4.0 atomic elements, top-level admin menu, the catalog-backed widget consolidation, the namespace rename, and the seven beyond-Elementor domains (8 WordPress Content tools + 2 WordPress Settings tools + 13 WordPress Plugins & Themes tools + 3 WordPress Media Library tools + 4 WordPress Users tools + 6 Filesystem tools + 6 Database tools), all shipping together as the single 3.0.0 release.** Foundation layer, query tools, page CRUD, layout, the 5 catalog-backed widget tools, template, global, composite tools, stock images, SVG icons, custom code tools, 13 atomic element tools for Elementor 4.0+, 8 general-WordPress content tools, 2 WordPress settings tools, 13 plugins & themes tools, 3 media library tools, 4 WordPress users tools, 6 filesystem tools, 6 database tools, the Security & Malware Scanner (`scan-security`, the security counterpart to the Performance Analyzer), and a curated essentials filter (Low-tools mode, now largely obsolete after the consolidation).

**Tool counts by configuration (REGISTERED counts. The 4.1.4/Pro-4.1.2 baseline was live-verified via `WP_Abilities_Registry` on 2026-07-05 [Pro+atomic = 138 elphmcp + 3 core = 141 after the v3.1.0 Gutenberg tools]; v3.3.0 then adds 11 always-on tools — 1 snapshot + 3 transactions + 2 search + 3 content-mirror + 2 nav-menu — in every configuration, giving the numbers below. Each total = `elphmcp/*` + the 3 surfaced `core/*` abilities):**
- Free Elementor only: **128** (125 elphmcp + 3 core) — **104** active by default
- Free Elementor + Elementor 4.0+ atomic: **142** (139 + 3) — **118** active by default
- With Elementor Pro: **138** (135 + 3) — **99** active by default
- With Elementor Pro + Elementor 4.0+: **152** (149 + 3) — **113** active by default
- With Pro + WooCommerce + Elementor 4.0+: **152** — WooCommerce widgets are reached through `add-pro-widget` (catalog tier `woo`), so they add **no** new tools.
- Low-tools mode: **removed in v3.2.0** (superseded by Compact tool mode, the Tools-tab dispatcher toggle). The catalog-backed consolidation already keeps the surface well under common client caps; clients that still cap tool counts use Compact tool mode.

> **v3.1.0 adds the 10 always-on Gutenberg block tools** (`list-blocks`, `get-block-schema`, `get-post-blocks`, `list-patterns`, `add-block`, `update-block`, `remove-block`, `move-block`, `duplicate-block`, `insert-pattern`) — config-independent, **+10 registered and +10 active-by-default in every configuration** (all enabled by default; only `remove-block` is badged destructive). v3.1.0 also brings the **AI Chat editor FAB to the Gutenberg block editor** (`ELPHMCP_Gutenberg_Editor`, a Pro AI-Chat-module feature; adds no MCP tools).

> **v3.3.0 adds 11 always-on MCP tools** (all free, all enabled-by-default, config-independent, already reflected in the bullets above): `get-page-snapshot` (1); `list-changes`/`get-change`/`rollback-change` (3); `search-content`/`reindex-search` (2); `export-content`/`restore-content`/`list-content-exports` (3); `menu-read`/`menu-write` (2). Because none ship disabled-by-default, the **39 disabled-by-default** count is unchanged. New free classes: `ELPHMCP_Page_Snapshot`, `ELPHMCP_Change_Log`, `ELPHMCP_Search_Ranker`/`_Index`, `ELPHMCP_Content_Mirror`, `ELPHMCP_Nav_Menu_Abilities` + the `[elphmcp_menu]` shortcode; the snapshot's `a11y`/`seo` sections are added by a Pro overlay (`ELPHMCP_Page_Snapshot_Pro`) via the `elphmcp_page_snapshot_sections` seam. New admin **History** tab (change ledger + one-click rollback). New DB table `{prefix}elphmcp_search_index` (dbDelta, version-gated) and option `elphmcp_changelog` (capped). Public tests live in `tests/` (`-c tests/phpunit.xml`, 70 = 49 ACF + 13 nav-menu + 8 mcpb); the pro suite is 1043. The proxy (`bin/mcp-proxy.mjs`, pkg 1.9.0) gains a multi-site registry (node-tested via `bin/mcp-proxy.test.mjs`).

> The beyond-Elementor surface in v3.0.0 adds: 8 Content + 3 `core/*` + 2 Settings + 13 Plugins & Themes + 3 Media Library + 4 Users + 6 Filesystem + 6 Database = 45 tools. Of those 45, the 9 Plugins & Themes mutation tools, 1 Media Library delete tool, 2 Users write tools, 3 Filesystem write tools, and 3 Database write tools ship disabled-by-default (admin opts in on the Tools tab), so the net enabled-by-default addition is +27. Separately, the Performance domain is now effectively 2 read-only tools — the Performance Analyzer (`analyze-performance`) plus the Security & Malware Scanner (`scan-security`) — both enabled by default (+1 registered and +1 enabled-by-default in every configuration).

> **These are REGISTERED counts** (without ACF; when Advanced Custom Fields free/Pro is active, **+2 ACF dispatcher tools** register on top — `acf-read` + `acf-write`, exposing **15 ACF operations** [8 read on by default, 7 write off], the CPT/taxonomy operations needing ACF 6.1+, v3.2.1). **39 tools ship disabled-by-default** — SEO & Accessibility (**7**, Pro), Widget Builder (**8**, Pro), PHP Snippets / Sandbox (**6**, free), the **9** Plugins & Themes write tools, **1** `delete-media`, the **2** Users write tools, the **3** Filesystem write tools, and the **3** Database write tools — plus the **7** ACF write operations are off by default within `acf-write` (env-gated). So the typical **active** surface is up to 39 smaller until a user enables them on the Tools tab (e.g. Pro + Elementor 4.0+ = **141** registered, **102** active by default). Verified reconciliation: 141 registered − 12 currently-off writes (SEO/WB/PHP-Snippets) − 3 filesystem writes − 3 database writes = 123 in the live `tools/list` when SEO/Widget-Builder/PHP-Snippets are manually enabled.
>
> **What the v3.0.0 consolidation changed.** Every per-widget convenience tool (62) plus the old universal `add-widget` were removed; `add-free-widget` (always) and `add-pro-widget` (Pro only) were added. The 62 curated widgets are now catalog DATA (27 free / 30 pro / 5 woo) served by `ELPHMCP_Widget_Catalog`, not individual tools. The widget portion of the per-turn `tools/list` dropped from ~18–20k tokens to ~1.2k (the five widget tool schemas total ~5 KB). Verified end-to-end via the WP-CLI MCP stdio server: `tools/list` shows exactly the 5 widget tools and none of the 62 old names, and a real `add-container` → `add-free-widget` round-trip persists to `_elementor_data`.

See `PLAN.md` for the full architectural specification.

## Dependencies & Requirements

- WordPress >= 6.9 (the Abilities API — `wp_register_ability()` — is core in 6.9+/7.0)
- Elementor — **optional**. The plugin and every beyond-Elementor tool (WordPress Content, Settings, Plugins & Themes, Users, Media, Performance, Security, Filesystem, Database, PHP Snippets) load and work without it. Installing/activating Elementor (>= 3.20; >= 4.0 for atomic elements) enables the Elementor tool family (query, pages, layout, widgets, templates, globals, composite, stock images, SVG icons, custom code, atomic, global classes, brand kits, widget builder, SEO/A11y). When Elementor is inactive those groups don't register and the admin shows a warning. The only hard dependencies are PHP 8.1+, the WordPress Abilities API (core in WP 6.9+), and the bundled MCP Adapter.
- WordPress Abilities API — core in WP 6.9+/7.0
- WordPress MCP Adapter — **bundled** with the plugin since v1.7.4; no separate install needed. Since v3.2.0 it is a committed **Composer** dependency (`wordpress/mcp-adapter`) loaded via the **Automattic Jetpack Autoloader** (`vendor/autoload_packages.php`), which arbitrates the highest version process-wide when several active plugins bundle the same adapter (WooCommerce, Automattic MCP, …) — no "class already declared" clash regardless of load order. `ELPHMCP_Adapter_Bootstrap::ensure()` requires that autoloader and boots the adapter (idempotent) so `mcp_adapter_init` fires even if another plugin only autoloaded the classes.
- PHP >= 8.1

## Build & Development Commands

The plugin uses WordPress core, Elementor, the core Abilities API, and a **bundled** copy of the MCP Adapter. Since v3.2.0 the adapter is a committed Composer runtime dependency (`wordpress/mcp-adapter` + `automattic/jetpack-autoloader` + `wordpress/php-mcp-schema`) under `vendor/`, loaded via the Jetpack Autoloader (`vendor/autoload_packages.php`) by `ELPHMCP_Adapter_Bootstrap::ensure()`. Run `composer install` to restore dev tooling (phpunit) — only the runtime `vendor/` subset is committed/shipped (per-package `tests/`/`.github/`/`docs` and dev packages are git-ignored).

For plugin review tooling, the `.claude/skills/wp-plugin-review/scripts/setup_tools.sh` script installs PHPCS, WPCS, PHPStan, and PHPUnit.

### Release build (free/pro split)

- **Free zip** (`elphmcp-X.Y.Z.zip`, GitHub release): built from the public repo **excluding `pro/`, `tests/`, `tools/`, `skills/`** (plus the usual `.*`, `docs/`, `composer.json`/`composer.lock`, etc.). **`vendor/` IS shipped** (v3.2.0+): the MCP adapter is a committed Composer dep loaded via the Jetpack Autoloader, so `git archive HEAD` includes the runtime `vendor/` subset automatically — do NOT prune `vendor/` in the build. Dev tooling stays git-ignored and never reaches the archive. No `.elphmcp-pro` marker.
- **Pro zip** (`elphmcp-pro-X.Y.Z.zip`, Freemius): the free tree with **`pro/*` overlaid onto plugin paths** (`cp -r pro/includes/. includes/`, `cp -r pro/assets/. assets/`), plus `skills/` and the `.elphmcp-pro` marker. `pro/tests` + `pro/tools` are NOT shipped.
- **Always run** `tools/verify-release-zip.sh <zip> pro-manifest.txt` on the free zip (hard-fails on any Pro-path leak) and `tools/verify-release-zip.sh <pro-zip>` on the Pro zip. `tools/` lives in the `pro/` submodule.

### Freemius policy (do NOT regress)

Freemius has **no separate free-zip upload** — it auto-generates a free build from the premium upload. Since that generated build is derived from the premium tree, it would contain Pro source. Therefore: **upload the premium zip only, and keep the auto-generated free build UNRELEASED on Freemius.** Free distribution **and updates** happen via **GitHub only** (`is_org_compliant => false` means the SDK would otherwise serve Freemius updates to connected free installs). The generated free zip is reachable only from the private Developer Dashboard — never publish/Release it.

**Free-tier in-dashboard updates (`ELPHMCP_GitHub_Updater`, `includes/class-github-updater.php`, free tree).** Since free installs get neither wordpress.org nor Freemius updates, this class bridges GitHub releases into WordPress's native plugin-update flow so free users see "update available" on Dashboard → Updates / the Plugins screen and can one-click update (auto-updates too). It hooks `pre_set_site_transient_update_plugins` (inject the update when the latest release tag > `ELPHMCP_VERSION`), `plugins_api` (the "View details" modal, rendered from the release body), and `upgrader_source_selection` (rename the extracted `elphmcp/` folder to the installed plugin dir). The latest-release lookup (`api.github.com/repos/msrbuilds/elementor-mcp/releases/latest`) is transient-cached (6h ok / 2h on failure) to respect GitHub's unauthenticated rate limit, skips drafts/pre-releases, and selects the `elphmcp-*.zip` asset (never the Pro zip, which is never on GitHub). **It self-disables on premium builds** (the `.elphmcp-pro` marker / `elphmcp_fs()->is_premium()`) so it never fights Freemius. **Release dependency:** every GitHub release MUST attach the built free zip named `elphmcp-<ver>.zip` (already the documented release step) — the updater keys off that asset name.

### Release finish (always, after tag + GitHub release + Freemius upload)

Every release ends with a **FB launch post + banner copy** — this is a standing part of the release process, not optional. Save it to the session memory as `social-post-X.Y.Z.md`. Format: FB group only, plain-text/emoji (no markdown); the banner is a **sentence-case tagline + a CAPS bullet row** of the headline features; flat design (no gradients — the brand's design rule). Follow the shape of the prior posts. Also push an empty commit to the website repo so Dokploy regenerates the changelog cards from the pushed `CHANGELOG.md`.

## Repository topology (free/pro split — 2026-07-02)

The plugin is split across **two repos** so no Pro-tier source ships in any free artifact:

- **`msrbuilds/elementor-mcp`** (public) — the free plugin + source of truth for all free-tier code.
- **`msrbuilds/elphmcp-pro`** (**private**) — the Pro overlay, mounted as a **git submodule at `pro/`**. Mirrors plugin paths (`pro/includes/…`, `pro/assets/…`) plus `tests/`, `tools/`, and `skills/`.

**Loader.** `includes/class-pro-loader.php` (`ELPHMCP_Pro_Loader`, a free class) is the single boundary that conditionally loads Pro units. `path()`/`url()` resolve each Pro file **dual-root**: from the plugin root (premium build, where `pro/*` is overlaid) or from `pro/<rel>` (dev checkout with the submodule). The free plugin runs with `pro/` absent — every Pro `require`/instantiation is guarded by `file_exists`/`class_exists`, and each Pro unit still self-gates on `can_use_premium_code()`.

**Classification rule.** A file belongs in `pro/` **only if every consumer is Pro**. Anything a free file references stays free (its Pro-only methods stay license-gated). `pro-manifest.txt` (public repo root) is the authoritative Pro-path list; the build + `tools/verify-release-zip.sh` Pro-leak gate consume it.

**Dev workflow.** Clone with `--recurse-submodules` (Pro devs only; free clones can't fetch the private submodule and just get the free plugin). Edit Pro code directly in `pro/` — no in-place copies, no sync. Run tests from the plugin root: `phpunit` (config points at `pro/tests`). Verified counts: Pro present = 134 abilities; free (`pro/` absent) = 115.

**History note.** Pre-split Pro code remains in the public repo's *history* (HEAD-only removal, by decision). The AI-chat crypto was reviewed — no hardcoded secrets, keys derive from per-site `AUTH_KEY` — so nothing exploitable was disclosed. See `pro/SECURITY.md`.

## Architecture

### MCP Server Registration

The plugin registers a dedicated MCP server `elphmcp-server` at `/wp-json/mcp/elphmcp-server`. All abilities use the `elphmcp/` namespace.

### Directory Structure

```
elphmcp/
├── elementor-mcp.php                          # Bootstrap: plugin header, constants, dependency checks, require_once, singleton init
├── includes/
│   ├── class-plugin.php                       # Singleton orchestrator — hooks into wp_abilities_api_categories_init, wp_abilities_api_init, mcp_adapter_init
│   ├── class-elementor-data.php               # Data access layer wrapping Elementor documents, widgets, element tree
│   ├── class-element-factory.php              # Builds valid Elementor JSON element structures (container, widget, section, column)
│   ├── class-id-generator.php                 # 7-char hex unique IDs via random_bytes()
│   ├── class-unsplash-client.php              # Stock-photo client: Unsplash (also class-pexels-client.php, class-pixabay-client.php + class-stock-image-providers.php registry). Each needs a free API key
│   ├── class-pro-loader.php                   # ELPHMCP_Pro_Loader — conditional dual-root loader for the private Pro overlay (pro/). Free class; no-op when pro/ absent
│   ├── widgets/                               # Curated widget catalog (v3.0.0): class-widget-catalog.php + catalog-{free,pro,woo}.php (27/30/5 = 62 widgets as DATA, not tools)
│   ├── abilities/
│   │   ├── class-ability-registrar.php        # Coordinates registration of all ability groups across all phases
│   │   ├── class-query-abilities.php          # P0: 7 read-only tools (list-widgets, get-widget-schema, get-page-structure, etc.)
│   │   ├── class-page-abilities.php           # P1: 5 page CRUD tools (create-page, update-page-settings, delete-page-content, import-template, export-page)
│   │   ├── class-layout-abilities.php         # P1: 4 layout tools (add-container, move-element, remove-element, duplicate-element)
│   │   ├── class-widget-abilities.php         # Catalog-backed: add-free-widget + update-widget (+ add-pro-widget when Pro). Serves ELPHMCP_Widget_Catalog
│   │   ├── class-template-abilities.php       # P2: 2 template tools (save-as-template, apply-template)
│   │   ├── class-global-abilities.php         # P2: 2 global tools (update-global-colors, update-global-typography)
│   │   ├── class-composite-abilities.php      # P2: 1 composite tool (build-page)
│   │   ├── class-stock-image-abilities.php    # 3 stock image tools (search-images, sideload-image, add-stock-image)
│   │   ├── class-custom-code-abilities.php   # 4 custom code tools (add-custom-css, add-custom-js, add-code-snippet, list-code-snippets)
│   │   └── class-content-abilities.php       # v3.0.0: 8 WordPress Content tools (list-post-types, list-taxonomies, create/get/update/list/delete-post, set-post-terms) — WP core only, never touches _elementor_data
│   ├── class-admin-bar.php                    # ELPHMCP_Admin_Bar (free, loaded unconditionally by the bootstrap — the admin bar renders on the front end too). Admin-bar MCP status node (green/grey/red dot) + one-click nonce toggle of elphmcp_server_enabled (same option the Connection tab writes); manage_options-gated; `admin_post_elphmcp_toggle_server` handler flips + redirects back. Pure status() unit-tested (pro/tests/unit/admin/AdminBarTest.php)
│   ├── admin/
│   │   ├── class-admin.php                    # Admin top-level menu (ELPHMCP) with 4 native submenu pages (Tools, Connection, Prompts, Changelog), stats bar, header, Compact-tool-mode toggle + Pro-disabled-by-default defaults
│   │   └── views/
│   │       ├── page-tools.php                 # Tools tab: category-grouped tool toggles with bulk actions
│   │       ├── page-connection.php            # Connection tab: status cards, credential form, MCP client configs
│   │       └── page-prompts.php               # Prompts tab: sample prompt cards with one-click copy, CTA banner
│   ├── schemas/
│   │   ├── class-schema-generator.php         # Generates JSON Schema from Elementor widget controls
│   │   └── class-control-mapper.php           # Maps individual Elementor control types → JSON Schema fragments
│   └── validators/
│       ├── class-element-validator.php         # Validates element structure (id, elType, widgetType)
│       └── class-settings-validator.php        # Validates widget settings against generated schema
├── prompts/                                    # Sample landing page prompt blueprints (Markdown)
│   ├── LOCAL_BUSINESS.md
│   ├── DENTAL_CLINIC.md
│   ├── WEB_DEVELOPER_PORTFOLIO.md
│   ├── HAIR_SALON.md
│   └── CAR_WASH.md
└── pro/                                        # PRIVATE Pro overlay — git submodule → msrbuilds/elphmcp-pro. Absent in free clones.
    ├── includes/abilities/                     #   Pro abilities: seo, a11y, widget-builder, system-kit
    ├── includes/ai-chat/                       #   AI Chat (key-crypto, providers, controller, store, admin page)
    ├── includes/admin/                         #   class-pro-{prompts,templates,ajax,skills,brand-kits}.php + views page-ai-chat/page-skills
    ├── includes/                               #   Pro helpers: color-contrast, content-extractor, seo-meta, widget-generator
    ├── assets/{js,css}/ai-chat.*               #   Pro assets
    ├── skills/                                 #   premium-only skills content
    ├── tests/                                  #   PHPUnit suite (run from plugin root: `phpunit` → config points at pro/tests)
    └── tools/                                  #   release + verify tooling (verify-release-zip.sh)
```

> **Note:** `tests/` and `tools/` moved into the private `pro/` submodule; the public repo ships neither. `phpunit.xml`/`.dist` (dev-only, excluded from zips) point at `pro/tests`.

### Hook Registration Flow

The plugin integrates via three WordPress hooks (in execution order):
1. **`wp_abilities_api_categories_init`** → Registers the `elementor-mcp` ability category
2. **`wp_abilities_api_init`** → Registers all abilities via `wp_register_ability()` (ability names must match `[a-z0-9-]+/[a-z0-9-]+`)
3. **`mcp_adapter_init`** → Creates MCP server via `$mcp_adapter->create_server()`, passing ability names as the tools array

The MCP Adapter converts ability names like `elphmcp/list-widgets` to tool names `elphmcp-list-widgets` (replacing `/` with `-`).

### Core Layers

1. **Data Layer** (`class-elementor-data.php`) — Read/write wrapper around `_elementor_data` post meta, widget registry, and element tree traversal. All saves go through `\Elementor\Plugin::$instance->documents->get()->save()` (never raw meta updates) to trigger CSS regeneration and cache busting.

2. **Element Factory** (`class-element-factory.php`) — Creates valid Elementor JSON structures for containers, widgets, sections, and columns. Each element gets a 7-char random hex ID.

3. **Schema Generator** (`class-schema-generator.php` + `class-control-mapper.php`) — Maps Elementor control types (TEXT, SLIDER, SELECT, MEDIA, DIMENSIONS, REPEATER, etc.) to JSON Schema. This powers the `get-widget-schema` tool that tells AI agents what settings each widget accepts.

4. **Abilities** — Grouped by domain: query (7 read-only tools, including the catalog-backed `list-widgets`/`get-widget-schema`), page CRUD (5), layout/container (4), widgets (3 catalog-backed: `add-free-widget`, `update-widget`, and `add-pro-widget` when Pro), templates (2), globals (2), and the composite `build-page` tool.

### Implementation Phases (from PLAN.md)

| Priority | Phase | Scope |
|----------|-------|-------|
| P0 | Foundation | Bootstrap, data layer, factory, schemas, 7 read/query tools |
| P1 | Pages & Widgets | Page CRUD (5), layout tools (4), widget tools (10+) |
| P2 | Templates & Composite | Template tools (2), global tools (2), build-page composite (1) |

### Key Design Patterns

- **Container-first**: Uses modern Elementor Container element (flexbox), not legacy Sections/Columns
- **Schema-driven validation**: Widget settings validated against auto-generated JSON schemas before saving
- **Catalog-backed widgets (v3.0.0)**: instead of 62 per-widget tools, a curated catalog (`includes/widgets/`) holds each widget's tier/category/curated params as DATA. The flow is discover → inspect → act: `list-widgets` (compact index, `tier`/`category`/`search` filters) → `get-widget-schema` (curated `params`, `types[]` batch, `full:true` for raw control schema) → `add-free-widget` / `add-pro-widget` (catalog defaults merged automatically) → `update-widget`. Per-turn widget tool-list cost drops ~10×; no capability is lost (any valid Elementor control passes through).
- **Pro-aware**: Pro widget tools only register when Elementor Pro is active; core tools work with free Elementor
- **`elphmcp_ability_names` filter** lives in `ELPHMCP_Plugin::filter_disabled_tools()` (always loaded — NOT in the admin class, which only loads on `is_admin()`). It reads the single `elphmcp_disabled_tools` option (user toggles) and removes those names — the runtime path that honors the per-tool grid. (The old Low-tools-mode essentials filter + `get_essential_tool_slugs()` were **removed in v3.2.0**, superseded by Compact tool mode, which is now the single "stay under the client tool cap" control.)
- **Pro widgets disabled-by-default**: on first admin page load (tracked via `elementor_mcp_defaults_applied` marker option), every Pro-badged slug from `get_all_tools()` is merged into `elementor_mcp_disabled_tools`. Users can re-enable individual Pro widgets from the Tools admin screen.
- **Compact tool mode (dispatcher) — v3.2.0, opt-in.** Option `elphmcp_dispatcher_mode` (**Tools tab**, default OFF — its toggle replaced the removed Low-tools-mode card, registered under `SETTINGS_GROUP` so it saves with the per-tool grid; the Connection tab shows a "moved to Tools" pointer). When ON, `register_mcp_server()` surfaces only **3 meta-tools** — `elphmcp/list-tools` (compact catalog: name/description/category/destructive, `search`/`category` filters), `elphmcp/get-tool-schema` (batch input schemas by name), `elphmcp/call-tool` (run a tool by name+arguments) — instead of the ~141 individual tools, to escape client tool-count caps. `call-tool` **delegates to each target ability's own `check_permissions()`** (no privilege escalation) and refuses disabled/unknown tools; the individual abilities stay registered (reachable via `call-tool`), and the per-tool toggles still gate what `call-tool` will run (the grid stays interactive). `ELPHMCP_Dispatcher_Abilities` (`includes/abilities/class-dispatcher-abilities.php`) with `active_names()`/`resolve_ability()` seams; registered by the ability registrar but kept out of `ability_names`. Replaces the removed Low-tools mode. The discovery context (server description + `list-tools`' `context`) also carries an environment + active-plugin inventory via `ELPHMCP_Site_Context::environment_summary()`.
- **Agent-facing Skills (read-side) — v3.2.0, Pro.** `ELPHMCP_Skill_Catalog` (`pro/includes/class-skill-catalog.php`) parses the bundled `SKILL.md` skills (`pro/skills/*/SKILL.md` **plus one nesting level `pro/skills/*/*/SKILL.md`** — a domain folder can hold per-topic sub-skills with compound slugs like `elphmcp-themes/astra`; `get()` allows a single `/` in the slug, dots still blocked for traversal safety) and exposes them to connected MCP agents through **2 Pro-gated tools** — `elphmcp/list-skills` (catalog: slug/name/description, `search` filter) and `elphmcp/get-skill` (full body by slug, path-traversal-guarded). Read-only; both self-gate on `can_use_premium_code()` (via `ELPHMCP_Skill_Abilities`). The free `ELPHMCP_Site_Context::environment_summary()` gains an `elphmcp_discovery_skills` filter seam that the catalog hooks (in `ELPHMCP_Skill_Catalog::init()`, wired by `ELPHMCP_Pro_Loader::wire_runtime_hooks()`) to inject a `## Skills` catalog into the discovery context — progressive disclosure: the agent sees the catalog, then pulls full bodies on demand. The skill abilities are registered by the ability registrar **outside** the Elementor gate (not Elementor-dependent). A `elphmcp_skill_sources` filter is the extensibility seam for future sources (Premium Prompts, a user CPT). Free ships only the empty filter seam; the catalog + abilities live in `pro/` (`pro-manifest.txt` guards the leak). Reachable via `call-tool` in dispatcher mode. **Gated by the Agent Skills module (v3.2.0):** `ELPHMCP_Agent_Skills_Module` (`includes/modules/class-agent-skills-module.php`, free-tree metadata-only, Pro tier, **on by default**) is the admin kill-switch for the *runtime* exposure — its static `is_enabled()` gates BOTH the ability registration (in the registrar) and the discovery injection (in `discovery_catalog()`), so switching it off on the Modules tab drops the ~900-token footprint (catalog + 2 tool schemas) to 0. It does **not** touch the Skills admin tab (local download + guides); the Skills page's runtime panel reflects the module state. Tests: `pro/tests/unit/skills/` (a `Skills` suite) + `pro/tests/unit/Modules/AgentSkillsModuleTest.php`. **The bundle now ships 10 skills:** `elphmcp-skills`, `elphmcp-performance`, `elphmcp-security`, `elphmcp-themer`, `elphmcp-gutenberg`, `elphmcp-seo-a11y`, `elphmcp-php-snippets`, `elphmcp-plugins` (the Plugins-domain skill — how to drive each plugin integration's two dispatcher tools + their operations; currently ACF/ACF PRO; v3.2.1), plus the **Themes domain** skills: `elphmcp-themes` (main router — the two-dispatcher Themes pattern, active-theme detection, which per-theme sub-skill to load) and the nested **`elphmcp-themes/astra`** (the field-tested Astra + Spectra playbook: block_id-in-attributes, `variationSelected`, static-block RichText, save-safety [inline styles are stripped on editor save → use native attrs or `core/html`], inline-vs-file asset generation, verified container/advanced-heading attribute names, Astra page-layout meta). The Astra sub-skill is a **living doc — keep appending new findings as more Astra/Spectra pages are built.** Per-theme packs (Kadence, GeneratePress) get their own `elphmcp-themes/<theme>` sub-skills as they land.

### Modules Framework (v3.1.0)

A pluggable feature system: substantial features an admin turns on/off from the **Modules** admin tab. `ELPHMCP_Module` (abstract base) + `ELPHMCP_Modules_Registry` (singleton) live in `includes/modules/` (free). Active module IDs are stored in the single `elphmcp_active_modules` option; each module owns `elphmcp_module_<id>_*` keys. The registry seeds defaults **incrementally per module** — a `elphmcp_modules_seeded` list of module IDs already considered, so a module added in a later version (e.g. AI Chat) is seeded once on upgrade without re-seeding or removing anything the user already set — and boots active+available modules on `init` (priority 5). Pro modules register via `ELPHMCP_Pro_Loader::register_modules()` or the `elphmcp_register_modules` action. Wired in `ELPHMCP_Bootstrap::wire_hooks()`. A module with a dedicated config page returns its URL from `settings_url()` (the card shows a "Configure →" link); a module with `settings_fields()` shows a "Show Settings" overlay instead.

**Image Optimization module** (`includes/modules/image-optimization/`, free, opt-in — it mutates uploads): compresses generated image sub-sizes on upload and generates `.webp` siblings (`WP_Image_Editor`, no external binaries), then serves WebP by rewriting `wp_get_attachment_*` URLs — frontend gated by `Accept: image/webp`, always in REST/CLI so the MCP media tools (`get-media`/`sideload-image`/`add-stock-image`/etc.) resolve to WebP with no tool changes. Full-size is preserved (trimmed only by an optional max-dimension cap); touched files are backed up under `uploads/elphmcp-originals/` (reversible). A resumable admin-ajax bulk optimizer (`class-bulk-optimizer.php`, batches of 10, cursor option) processes the existing library, with a Restore-originals companion. Each module's settings live in a per-module overlay modal (own settings group via `ELPHMCP_Module::settings_group()`, saved independently of the active-modules toggles). Options: `compress`, `webp`, `webp_serve` (frontend WebP serving — MCP/REST/CLI always serve WebP regardless), `quality` (1–100, default 60), `max_dimension` (0=off), `keep_originals`. Availability gates on the image editor supporting WebP output; the card disables the toggle + shows a notice when unsupported. **Also ships an in-place resizer + MCP tool** (`class-image-resizer.php` = `ELPHMCP_Image_Resizer::resize($id,$w,$h,$crop)`; ability `class-image-resize-abilities.php` = `elphmcp/resize-media`, registered by the ability registrar only when the module is active — gated on `ELPHMCP_Image_Optimization_Module::module_is_active()`): resizes an existing Media Library attachment in place (scale-to-fit by default, `crop:true` for exact width×height), backs up the original under `uploads/elphmcp-originals/`, then regenerates sub-sizes + metadata via `wp_generate_attachment_metadata()` — which re-runs the module's own compress+WebP pipeline (the `_elphmcp_optim` marker is cleared first). The attachment ID + URLs are unchanged. Classes: `class-module.php`, `class-modules-registry.php`, `image-optimization/class-{image-optimization-module,image-optimizer,image-resizer,webp-generator,webp-rewriter,bulk-optimizer}.php`, `abilities/class-image-resize-abilities.php`. Tests: `pro/tests/unit/Modules/` (phpunit.xml `Modules` suite; `ImageResizerTest`) — one test class per file (PHPUnit's directory discovery collects only the class matching the filename, so each module test lives in its own file).

**Prompts / Brand Kits / Templates modules** (`includes/modules/class-{prompts,brand-kits,templates}-module.php`, free tree, on by default): tab-backed modules — the module gates its admin tab + stat card; `register()` is a no-op (the admin class reads the module's active state via `ELPHMCP_Admin::module_tab_visible()`, the generalized AI-Chat helper). Prompts + Brand Kits are Free (they have bundled free content); Templates is Pro (`is_available()` = `can_use_premium_code()`; free users see a locked card + the standalone tab is hidden). The card shows a "Configure → [tab]" link (`settings_url()`). The Templates module class is metadata-only, so it lives safely in the public tree.

**AI Chat module** (`pro/includes/modules/class-ai-chat-module.php`, Pro, on by default): AI Chat is a Pro module. Its `register()` owns all AI Chat wiring (REST controller, conversation CPT, model-list cron, admin page assets, Elementor editor FAB), booted by the registry on `init` only when active — so disabling it is a true kill switch (the AI Chat submenu tab, editor FAB, REST routes, and cron all stop). The card shows a "Configure AI Chat →" link to the dedicated AI Chat tab (`settings_url()`) rather than an overlay. Registered via `ELPHMCP_Pro_Loader::register_modules()`; free builds never load it. The free admin gates the AI Chat submenu tab + render dispatch on `ai_chat_tab_visible()` (visible when the module is unregistered — free/upsell — or active). AI Chat wiring was **removed** from `ELPHMCP_Pro_Loader::wire_runtime_hooks()`/`wire_admin_hooks()` — the module owns it now. The AI Chat editor panel runs in **both** page editors: the Elementor editor (`ELPHMCP_Elementor_Editor`, `elementor/editor/*` hooks) and the **WordPress block (Gutenberg) editor** (`ELPHMCP_Gutenberg_Editor`, `enqueue_block_editor_assets` + `admin_footer`). Both mount the same FAB + draggable window — the window UI is shared in `pro/assets/js/editor-window.js`; each editor has its own bridge (`editor-elementor.js` / `editor-gutenberg.js`) supplying `onBeforeEdit`/`onAfterEdit`. In Gutenberg the AI edits the current post's **block content** via the WordPress Content tools (`get-post`/`update-post` with block markup); after each edit the bridge saves the post, fetches fresh content from the `elphmcp/v1/post-content` route, `wp.blocks.parse`s it, and `resetBlocks()` in place (full-reload fallback). Both editors are wired by the AI Chat module's `register()`, so disabling AI Chat removes both FABs.

**ELPHMCP Themer module** (`includes/modules/class-themer-module.php` + `includes/themer/*`, **free tree, on by default**, `feature/elphmcp-themer`): a builder-agnostic WordPress **theme builder** — design **Header / Footer / Single / Archive / Search / 404** layouts with any page builder (Gutenberg / Elementor / …), assign display conditions, and the plugin injects them on the front end. **Loops (Loop Item / Loop Grid) are out of scope.** One CPT `elphmcp_theme_template` (editable by any builder, Elementor-enabled), typed by `_elphmcp_themer_type` meta; conditions in `_elphmcp_themer_conditions`. `register()` owns all wiring (CPT, index rebuild hooks, render controller, metabox); the MCP ability group is gated in the ability registrar on `ELPHMCP_Themer_Module::is_enabled()` (abilities register on `wp_abilities_api_init`, before the module's `init:5` boot) — disabling the module is a true kill switch for CPT + front-end + tools + menu. **The CPT has its OWN top-level WP dashboard menu** (`show_in_menu:true`, `dashicons-layout`, "ELPHMCP Themer") — NOT a tab inside the ELPHMCP page — gated by module status (the CPT only registers when the module is active); the module's `settings_url()` and its Modules-card "Configure →" open `edit.php?post_type=elphmcp_theme_template`. The CPT list adds a Type column + a theme-adapter status admin notice.
- **Slot model + resolver.** Every request fills up to three slots — header / body / footer; the body slot's type is derived from the main query (singular→single, archive→archive, search, 404). `ELPHMCP_Themer_Resolver::resolve()` (pure) picks one winner per slot: highest matched **specificity** → then **priority** → then newest id. Conditions are **Include / Exclude** rules; `ELPHMCP_Themer_Conditions::evaluate()` returns the best matched-include specificity or null. Selectors resolve through `ELPHMCP_Themer_Matcher_Registry` (a `elphmcp_themer_matchers` filter seam). Efficiency: a rebuilt-on-save autoloaded **condition index** (`elphmcp_themer_index`) means zero front-end DB queries; `ELPHMCP_Themer_Context::from_query()` snapshots the request into a plain array matchers consume.
- **Hybrid render engine.** Body template present → `ELPHMCP_Themer_Render_Controller` takes over `template_include` (pri 99) with `includes/themer/templates/template-canvas.php` (full document: header + body + footer + `wp_head`/`wp_footer`), and defers to an existing Elementor Pro theme-builder body match. Standalone header/footer → per-theme adapters (`ELPHMCP_Themer_Theme_Adapters`: Astra/GeneratePress/Kadence/OceanWP/Blocksy/Neve/Hello) inject at the theme's hook; unsupported themes fall back to the `elphmcp_themer_location('header'|'footer')` template tag or an optional force-render (full-page takeover) toggle. `ELPHMCP_Themer_Content_Renderer` renders a template's built content per detected builder (Elementor frontend + per-post CSS / `do_blocks` / `the_content` fallback), keeping the main query intact so dynamic tags resolve to the viewed post. **Honest limitation:** dynamic single/archive templates are most powerful with Elementor dynamic tags; Gutenberg shines for header/footer/404/search.
- **Free vs Pro (clean split).** Free = the whole engine + **1 template per type** (`elphmcp_themer_quota` seam, default 1) + broad scope selectors (entire-site / all-singular / front-page / one post-type / all-archives / one post-type-archive / one tax-archive) + **all 8 MCP tools**. Pro (private `pro/includes/themer/*`) = **unlimited per type** + granular matchers (per-ID `post`, per-term `tax`/`term`, `author`/`author-archive`, `date`) + **Exclude** rules + **priority**, attached to four free seams — `elphmcp_themer_matchers` / `elphmcp_themer_selectors` / `elphmcp_themer_rank` / `elphmcp_themer_quota` — by `ELPHMCP_Themer_Pro::init()` (license-gated) via `ELPHMCP_Pro_Loader`. No paid differentiator code in the public repo. `pro-manifest.txt` carries the three `includes/themer/class-themer-pro*.php` paths.
- **Condition builder UI.** The template edit screen's metabox is a **step-wise cascading builder** (Elementor-style: Relation → Group → Sub-type → [Pro] Object + Add-Condition repeater), driven by a type-aware `ELPHMCP_Themer_Condition_Schema::for_type()` (Single→Singular, Archive→Archives, Header/Footer→all, Search/404→no builder), filterable via `elphmcp_themer_condition_schema` (Pro adds Exclude + specific-object search + Author/Date/In-term/By-author nodes + priority). `assets/js/themer-conditions.js` + `.css` (free) mount it and serialize to a hidden `elphmcp_themer_conditions_json`; save validates selectors against `elphmcp_themer_selectors`. Pro object search: `wp_ajax_elphmcp_themer_object_search` (posts/terms/authors).
- **8 MCP tools** (`includes/abilities/class-themer-abilities.php`, registered when the module is active; basic tools free-usable): `create-theme-template`, `list-theme-templates`, `get-theme-template`, `update-theme-template`, `set-template-conditions` (granular selectors/exclude/priority rejected without Pro), `delete-theme-template`, `resolve-template` (verify which templates fill each slot for a post/context), `list-condition-targets` (discovery). Content is built with the existing Gutenberg/Elementor tools against the returned `template_id`. Tests: `pro/tests/unit/Themer/` (a `Themer` phpunit suite). **Test-harness note:** the Themer work upgraded `pro/tests/bootstrap.php` to a real `add_filter`/`apply_filters` hook registry + real postmeta storage (see `[[elphmcp-themer-build]]` memory); Themer tests are namespaced `ELPHMCP\Tests\Themer` `extends TestCase` (NOT `WP_UnitTestCase`).
- **PHP Templates sub-feature (`includes/themer/php/*`, free tree, disabled-by-default).** Lets connected AI agents author fully custom **PHP** region templates (header/footer/single/archive, or `any`) that a human then **selects** on a template to take over its render — the split is Themer = routing (type + conditions), PHP template = rendering. A dedicated private CPT `elphmcp_theme_php` store (`ELPHMCP_Themer_PHP_Store`) reuses the **PHP-Snippet sandbox infra** (shared `wp-content/elphmcp-sandbox/` base under `theme-php/`, the strict `ELPHMCP_PHP_Snippet_Validator` which blocks eval/exec/include/network/file-writes and forbids a closing `?>` tag, a hash-verified manifest, and fatal-recovery). **Attachment is the execution gate**: a draft has no on-disk file; the executable is compiled only while a Themer post references it (`_elphmcp_themer_php_template` meta), reference-counted, at metabox-save time — there is deliberately **no MCP attach tool**. `ELPHMCP_Themer_Content_Renderer::render()` delegates to `ELPHMCP_Themer_PHP_Renderer::render()` (manifest-only, hash-verified include + `ob`/`try`/shutdown guard) when a template is attached and the feature is on, else falls back to builder content — the slot model (render modes, theme adapters) is unchanged (region-only output). Master switch `elphmcp_themer_php_enabled` (Tools tab, off by default) gates the CPT admin page (**PHP Templates** submenu under the ELPHMCP Themer menu), the metabox selector (`ELPHMCP_Themer_Metabox::eligible_templates()`/`validate_attachment()`/`apply_attachment()`, type-enforced), and the abilities. **5 MCP tools** (`class-themer-php-abilities.php`, gated on `ELPHMCP_Themer_PHP::enabled()`, all disabled-by-default via defaults marker v11): `create/list/get/update/delete-theme-php-template`. Tests: `pro/tests/unit/Themer/Php{FeatureFlag,StoreCrud,Compile,Renderer,Delegation,Metabox,Abilities}Test.php`.

### Permission Model

| Ability Group | Required WordPress Capability |
|---------------|-------------------------------|
| Read/Query | `edit_posts` |
| Page creation | `publish_pages` or `edit_pages` |
| Widget/layout manipulation | `edit_posts` + ownership check |
| Template management | `edit_posts` |
| Global settings | `manage_options` |
| Delete operations | `delete_posts` + ownership check |
| Stock image search | `edit_posts` |
| Stock image sideload | `upload_files` |
| Stock image add | `edit_posts` + `upload_files` + ownership check |
| Custom CSS (element/page) | `edit_posts` + ownership check |
| Custom JS via HTML widget | `edit_posts` + ownership check |
| Code snippets (create) | `manage_options` + `unfiltered_html` |
| Code snippets (list) | `manage_options` |

## All Implemented Tools (130 registered with Pro + Elementor 4.0+; 127 `elphmcp/*` + 3 `core/*` — see counts above)

### Gutenberg Blocks (10 tools, always-on, v3.1.0)

Block-editor counterpart to the Elementor family — minimal + systematic (no per-block tools). Pure WordPress core (no Elementor dependency); registered always-on next to the WordPress Content tools. Raw block markup in/out; existing blocks are addressed by an **index path** (`[2,1]`) obtained from `get-post-blocks`. `ELPHMCP_Block_Tree` (`includes/class-block-tree.php`) parses (`parse_blocks`) → navigates by path → mutates → serializes (`serialize_blocks`), preserving container wrapper markup (it keeps the leading/trailing `innerContent` chunks and re-distributes null child placeholders); `ELPHMCP_Gutenberg_Abilities` (`includes/abilities/class-gutenberg-abilities.php`) is the thin ability layer. Surfaced under a new **Gutenberg** tab on the Tools admin page (`platform => 'gutenberg'` in `platform_tabs()` + the `gutenberg_blocks` catalog category). All 10 enabled by default (`remove-block` badged destructive). The Gutenberg editor FAB steers the AI to prefer these incremental tools over a full `update-post` rewrite. Tests: `pro/tests/unit/Gutenberg/` (a `Gutenberg` phpunit suite).

| Ability Name | Purpose |
|---|---|
| `elphmcp/list-blocks` | Compact index of registered block types (name, title, category); `category`/`search` filters. Read-only. |
| `elphmcp/get-block-schema` | A block's attributes + supports + a markup example (`name` or `names[]` batch). Read-only. |
| `elphmcp/get-post-blocks` | A post's parsed block tree with an index path per block. Read-only. |
| `elphmcp/list-patterns` | Registered block patterns (name, title, categories, description). Read-only. |
| `elphmcp/add-block` | Insert raw block markup at a position (append/prepend/before/after/inside). |
| `elphmcp/update-block` | Replace the block at an index path with new markup. |
| `elphmcp/remove-block` | Delete the block at an index path (destructive). |
| `elphmcp/move-block` | Move a block to a new position. |
| `elphmcp/duplicate-block` | Clone the block at a path; insert the copy after it. |
| `elphmcp/insert-pattern` | Insert a registered pattern's markup at a position. |

### P0 — Query/Discovery (7 read-only)

| Ability Name | Purpose |
|---|---|
| `elphmcp/list-widgets` | Compact catalog index of widgets; filter by `tier`/`category`/`search` (v3.0.0) |
| `elphmcp/get-widget-schema` | Curated `params` for a widget by default (or `types[]` batch); `full:true` returns the raw auto-generated control schema (v3.0.0) |
| `elphmcp/get-page-structure` | Element tree for a page (containers, widgets, nesting) |
| `elphmcp/get-element-settings` | Current settings for a specific element on a page |
| `elphmcp/list-pages` | All Elementor-enabled pages/posts |
| `elphmcp/list-templates` | Saved Elementor templates from the template library |
| `elphmcp/get-global-settings` | Active kit/global settings (colors, typography, spacing) |

### WordPress Content (beyond Elementor) — v3.0.0 (8 tools + 3 surfaced core abilities)

The plugin's first step beyond Elementor: general WordPress content management over MCP. Built entirely on WP core functions (`wp_insert_post`, `wp_update_post`, `get_post`, `WP_Query`, `wp_set_object_terms`, etc.) — these tools **never touch `_elementor_data`**. Every returned post carries an `is_elementor` flag so an agent knows to switch to the Elementor tools for builder pages. Capability-gated and **enabled by default**. Featured image + custom-field meta are parameters of create/update (not separate tools). `delete-post` trashes by default (pass `force` to permanently delete).

| Ability Name | Purpose |
|---|---|
| `elphmcp/list-post-types` | Discovery: list registered public post types (read-only) |
| `elphmcp/list-taxonomies` | Discovery: list registered taxonomies and their object types (read-only) |
| `elphmcp/create-post` | Create a post/page/CPT — title, content (classic HTML or block markup), status, slug, author, terms, custom fields, featured image |
| `elphmcp/get-post` | Read a single post by ID (read-only; includes `is_elementor` flag) |
| `elphmcp/update-post` | Update an existing post's fields, terms, custom fields, and featured image |
| `elphmcp/list-posts` | List/query posts of any type with filters (read-only) |
| `elphmcp/delete-post` | Delete a post — trashes by default; `force:true` permanently deletes (destructive) |
| `elphmcp/set-post-terms` | Assign taxonomy terms to a post |

Additionally, WordPress core's three read-only context abilities — `core/get-site-info`, `core/get-user-info`, `core/get-environment-info` — are now **surfaced on the ELPHMCP server** so agents can read site/user/environment context without a separate connection.

### WordPress Plugins & Themes — domain 3 (13 tools, v3.0.0)

Discover and manage WordPress plugins and themes over MCP — built on WP core upgrader APIs (`get_plugins`, `activate_plugin`, `delete_plugins`, `Plugin_Upgrader`, `Theme_Upgrader`, `plugins_api`, `themes_api`, `switch_theme`, etc.). Installs are **wordpress.org-only** (by slug; no arbitrary URLs accepted). All 13 tools are enabled-by-default only for the 4 read/search tools; the **9 mutation tools ship disabled-by-default** (admin opts in on the Tools tab).

**Safety model:**
- `ELPHMCP_Package_Guard` — shared guard class; protected-plugin list (`ELPHMCP_BASENAME`, `elementor/elementor.php`, `elementor-pro/elementor-pro.php`); active-plugin/active-theme checks; direct-filesystem gate (`get_filesystem_method()` must return `'direct'` — otherwise a clean WP_Error is returned instead of hanging on an FTP-credential prompt); on-demand wp-admin upgrader includes; quiet `Automatic_Upgrader_Skin` (messages captured, not echoed)
- Per-op capability gating: `activate_plugins` for list/activate/deactivate; `install_plugins`/`install_themes` for install/search; `update_plugins`/`update_themes` for update; `delete_plugins`/`delete_themes` for delete; `switch_themes` for list-themes/switch-theme
- ELPHMCP, Elementor, and Elementor Pro can **never** be deactivated or deleted via MCP
- The active plugin/theme is protected from delete

| Ability Name | Purpose |
|---|---|
| `elphmcp/list-plugins` | List installed plugins with active/inactive status, version, update-available flag, and protected marker (read-only) |
| `elphmcp/search-plugins` | Search the wordpress.org plugin directory by keyword — returns slug, name, version, rating, requirements (read-only) |
| `elphmcp/install-plugin` | Install a plugin from wordpress.org by slug; optionally activate after install |
| `elphmcp/activate-plugin` | Activate an installed plugin by file path or folder slug |
| `elphmcp/deactivate-plugin` | Deactivate a plugin; refuses ELPHMCP and Elementor |
| `elphmcp/update-plugin` | Update an installed plugin to the latest wordpress.org version; reports up-to-date when no update is pending |
| `elphmcp/delete-plugin` | Permanently delete an inactive, unprotected plugin (direct FS required) |
| `elphmcp/list-themes` | List installed themes with active status, version, update-available flag, and protected marker (read-only) |
| `elphmcp/search-themes` | Search the wordpress.org theme directory by keyword (read-only) |
| `elphmcp/install-theme` | Install a theme from wordpress.org by slug (direct FS required) |
| `elphmcp/switch-theme` | Switch the active theme by stylesheet slug |
| `elphmcp/update-theme` | Update an installed theme to the latest wordpress.org version (direct FS required) |
| `elphmcp/delete-theme` | Permanently delete an inactive, unprotected theme (direct FS required) |

### WordPress Media Library — domain 4 (3 tools, v3.0.0)

Manage existing Media Library attachments over MCP — built on WP core attachment functions (`get_post`, `wp_get_attachment_metadata`, `wp_get_attachment_image_src`, `wp_get_attachment_url`, `wp_update_post`, `update_post_meta`, `wp_delete_attachment`). `get-media` and `update-media` are **enabled by default**; `delete-media` ships **disabled-by-default**.

**Three-way delete gate:** `delete-media` requires (1) it is enabled in the Tools tab (disabled-by-default), (2) the caller has `delete_post` on the attachment ID, and (3) an explicit `confirm:true` in the tool input. WordPress bypasses Trash for media unless the `MEDIA_TRASH` constant is defined — so deletion is effectively permanent on most sites. Pass `force:true` to skip Trash even when `MEDIA_TRASH` is on. URL uploads continue to use the existing `sideload-image`.

| Ability Name | Purpose |
|---|---|
| `elphmcp/get-media` | Full detail for one attachment — every registered image size (URL + dimensions), mime type, filesize, alt text, caption, description, raw attachment metadata. Read-only (`edit_posts`). |
| `elphmcp/update-media` | Edit an attachment's title, alt text, caption, and/or description. Only fields passed in the input change (`edit_post` on attachment ID). |
| `elphmcp/delete-media` | Delete an attachment; **destructive and effectively permanent**; disabled-by-default; requires `confirm:true`; pass `force:true` to skip Trash even when `MEDIA_TRASH` is defined (`delete_post` on attachment ID). |

### WordPress Users — domain 5 (4 tools, v3.0.0)

Safe user management over MCP — built on WP core user functions (`WP_User_Query`, `get_userdata`, `wp_insert_user`, `wp_update_user`, `wp_generate_password`, `wp_send_new_user_notifications`, `get_role`, `user_can`). The security boundary is the design itself: no delete-user tool, no role-change tool, passwords are auto-generated and emailed (never returned), and a strict privilege guard means agents can only create non-admin accounts and can never edit any user with admin-level capabilities.

**Privilege guard:** A protected-capability set (`manage_options`, `promote_users`, `edit_users`, `delete_users`, `manage_network`) is checked against both role capabilities (`role_has_admin_caps`) and the target user's actual capabilities (`user_has_admin_caps`). Any role or user that holds one of these caps is off-limits via MCP. `list-users`/`get-user` are **enabled by default** (`list_users`); `create-user`/`update-user` ship **disabled-by-default** (admin opts in on the Tools tab; `create_users`/`edit_users` caps).

| Ability Name | Purpose |
|---|---|
| `elphmcp/list-users` | List WordPress users; filter by role or search text; paginated. Returns id, username, display name, email, roles, registration date, and post count. Never returns passwords or auth data. Read-only (`list_users`). |
| `elphmcp/get-user` | Full profile detail for one user — adds first/last name, nickname, URL, description, and an `is_admin` flag (true = off-limits to `update-user`). Read-only (`list_users`). |
| `elphmcp/create-user` | Create a new non-admin WordPress user. A strong password is auto-generated and emailed via `wp_send_new_user_notifications` — the password is **never returned**. Role defaults to `subscriber`; administrator and any admin-grade role are refused. (`create_users`) |
| `elphmcp/update-user` | Update a non-admin user's profile (email, first/last name, display name, nickname, URL, description). Cannot change roles or passwords; refuses any user with admin-level capabilities. (`edit_users`) |

### P1 — Page CRUD (5 tools)

| Ability Name | Purpose |
|---|---|
| `elphmcp/create-page` | Create a new WP page/post with Elementor enabled |
| `elphmcp/update-page-settings` | Update page-level Elementor settings (background, padding, etc.) |
| `elphmcp/delete-page-content` | Clear all Elementor content from a page (destructive) |
| `elphmcp/import-template` | Import JSON template structure into a page |
| `elphmcp/export-page` | Export page's full Elementor data as JSON |

### P1 — Layout (4 tools)

| Ability Name | Purpose |
|---|---|
| `elphmcp/add-container` | Add a flexbox container (top-level or nested) |
| `elphmcp/move-element` | Move an element to a new parent/position |
| `elphmcp/remove-element` | Remove an element and all children (destructive) |
| `elphmcp/duplicate-element` | Duplicate element with fresh IDs |

### Widgets — catalog-backed (5 tools, v3.0.0)

The 62 per-widget convenience tools and the old universal `add-widget` were removed in v3.0.0. They are replaced by a **catalog-backed** model: the 62 widgets' tiers, categories, and curated params now live as DATA in `includes/widgets/` (`class-widget-catalog.php` + `catalog-{free,pro,woo}.php`, 27 free / 30 pro / 5 woo), served by `ELPHMCP_Widget_Catalog`. No capability is lost — every widget and every curated parameter is still reachable through **discover → inspect → act**, and any valid Elementor control passes straight through. This cuts per-turn widget tool-list context ~10× (~18–20k → ~2k tokens).

| Ability Name | Purpose |
|---|---|
| `elphmcp/list-widgets` | Compact catalog index of widgets; filter by `tier`/`category`/`search`. Step 1 of discover → inspect → act. |
| `elphmcp/get-widget-schema` | Curated `params` for a widget (or `types[]` batch); `full:true` for the raw control schema. |
| `elphmcp/add-free-widget` | Add any free/core widget by type (always registered; folds the old `add-widget`). |
| `elphmcp/add-pro-widget` | Add an Elementor Pro / WooCommerce widget by type (registered only when Elementor Pro is active). |
| `elphmcp/update-widget` | Update settings on an existing widget. |

### P2 — Templates (2 tools)

| Ability Name | Purpose |
|---|---|
| `elphmcp/save-as-template` | Save a page or element as reusable template |
| `elphmcp/apply-template` | Apply a saved template to a page |

### P2 — Global Settings (2 tools)

| Ability Name | Purpose |
|---|---|
| `elphmcp/update-global-colors` | Update site-wide color palette in Elementor kit |
| `elphmcp/update-global-typography` | Update site-wide typography in Elementor kit |

### P2 — Composite (1 tool)

| Ability Name | Purpose |
|---|---|
| `elphmcp/build-page` | Create complete page from declarative structure in one call |

### Media Library (4 tools total — 1 legacy + 3 domain-4 additions, v3.0.0)

| Ability Name | Purpose |
|---|---|
| `elphmcp/list-media` | List/search images already in the WordPress Media Library (the site's own uploads). Optional `search` matches title, alt text, caption, and description; `mime_type` / pagination / sort filters. Read-only WP_Query, no HTTP. ([#25](https://github.com/msrbuilds/elementor-mcp/issues/25)) |
| `elphmcp/get-media` | Full detail for one attachment — every registered image size (URL + dimensions), mime type, filesize, alt text, caption, description, raw attachment metadata. Read-only. (v3.0.0) |
| `elphmcp/update-media` | Edit an attachment's title, alt text, caption, and/or description. Only fields passed change. (v3.0.0) |
| `elphmcp/delete-media` | Delete an attachment; **destructive and effectively permanent**; disabled-by-default; requires `confirm:true`. (v3.0.0) |

### WordPress Users — domain 5 (4 tools, v3.0.0)

| Ability Name | Purpose |
|---|---|
| `elphmcp/list-users` | List WordPress users (admin-only); filter by role/search; paginated. Never returns passwords or auth data. Read-only, enabled by default. |
| `elphmcp/get-user` | Full profile detail for one user plus an `is_admin` flag. Read-only, enabled by default. |
| `elphmcp/create-user` | Create a new non-admin user; auto-generates a password and emails a set-password link — password never returned. Admin-grade roles refused. Disabled-by-default. |
| `elphmcp/update-user` | Edit a non-admin user's profile fields only (no role/password change; admins refused). Disabled-by-default. |

### ACF (Advanced Custom Fields) — 2 dispatcher tools / 15 operations (v3.2.1)

Read/write ACF field values on posts and options pages, discover + author field groups, and register ACF-managed Custom Post Types and taxonomies over MCP — built on the public ACF API (`acf_get_field_groups`, `acf_get_fields`, `get_field`, `update_field`, `acf_import_field_group`, `acf_update_field_group`/`acf_update_field`, plus `acf_get_acf_post_types`/`acf_get_acf_taxonomies`/`acf_import_post_type`/`acf_import_taxonomy`/`acf_get_internal_post_type`/`acf_update_internal_post_type` for CPT/tax). **Consolidated surface (v3.2.1):** to keep the MCP tool-list small, the domain registers as **2 dispatcher tools** — `elphmcp/acf-read` and `elphmcp/acf-write` — instead of 15 individual abilities. Each takes `{ operation, arguments }`; call with no `operation` to get the discovery catalog (op name + description). `ELPHMCP_ACF_Abilities::operations()` is the single op map (`mode`/`run`/`perm`/`slug`/`cpt_tax`/`desc`); `dispatch()` gates each call by (1) ACF-6.1+ availability for `cpt_tax` ops, then (2) the operation's **own** capability check (`check_read_permission`/`check_fields_permission`/`check_manage_permission`) — no privilege escalation. **Read-vs-write access is gated at the tool level, not per-operation:** the two dispatchers are the toggles (`acf-read` on, `acf-write` off by default), enabled/disabled by the standard `filter_disabled_tools()` mechanism like any other tool — a disabled dispatcher never reaches `dispatch()`, and in compact mode `call-tool` refuses it. The dispatchers **only register when ACF (free or Pro) is active** (`acf_active()` gate in the registrar); both slugs are excluded from the drift guard via `ELPHMCP_Admin::acf_tool_slugs()` (which now returns the 2 dispatcher slugs). CPT/taxonomy operations require **ACF 6.1+** (`cpt_tax_supported()`, checked in `dispatch()`/catalog and omitted from the catalog below 6.1). Pro-only field features (options pages; repeater/flexible_content/gallery/clone) degrade gracefully on free ACF (`is_pro()`). Writes resolve field **names → keys** before `update_field()`; flexible rows validated against the field's layouts. CPTs/taxonomies registered **as data** through ACF (never `register_post_type` — no executable PHP). Deliberately conservative: **no delete operations**, fields never removed, a field's `name`/`key`/`type` or a slug never changes (`immutable_slug`), code-registered (acf-json/PHP, `local`) groups refused by the `update-field-group` operation. `acf-read` enabled by default; `acf-write` ships disabled-by-default — seeded by the **v14** defaults step (`DEFAULTS_VERSION = 14`), which adds `elphmcp/acf-write` to `elphmcp_disabled_tools` and strips any pre-release per-operation ACF slugs (`ELPHMCP_Admin::legacy_acf_operation_slugs()`). Admin category `wp_acf` on the new **Plugins** sub-tab, showing the two dispatcher toggles (each listing its operations). Implemented in `includes/abilities/class-acf-abilities.php`; standalone public tests in `tests/` (`vendor/bin/phpunit -c tests/phpunit.xml`, 49 tests — dispatcher routing/catalog/permission-delegation + the 15 executors), runnable without the private `pro/tests` submodule.

**Field values, field groups & options pages:**

| Ability Name | Purpose |
|---|---|
| `elphmcp/list-acf-field-groups` | List field groups (key, title, active, field count, `local` flag); `search`/`active_only`/`post_id` filters. Read-only. |
| `elphmcp/get-acf-field-group` | One group's location rules + recursive field tree (sub_fields, flexible layouts). The schema-discovery step before writing. Read-only. |
| `elphmcp/list-acf-options-pages` | Registered options pages (ACF PRO; `pro:false` + empty on free). Read-only. |
| `elphmcp/get-acf-fields` | Read formatted field values from a post (`post_id`) or options page (`options_page`); unsaved fields return null; compact image/post objects. Read-only. |
| `elphmcp/update-acf-fields` | Write field values (repeater/flexible/gallery as nested arrays); name→key resolution; unknown fields skipped with reason; re-reads to confirm. Disabled-by-default. |
| `elphmcp/create-acf-field-group` | Create a field group (fields + location rules), persisted via `acf_import_field_group()`. Disabled-by-default. |
| `elphmcp/update-acf-field-group` | Edit a DB-stored group: settings, append fields, per-field setting changes by key (no deletes/renames; local groups refused). Disabled-by-default. |

**Custom Post Types & Taxonomies (ACF 6.1+):**

| Ability Name | Purpose |
|---|---|
| `elphmcp/list-acf-post-types` | List ACF-managed CPTs (slug, title, visibility, supports, taxonomies); `search`/`active_only`. Read-only, `manage_options`. |
| `elphmcp/get-acf-post-type` | One ACF-managed CPT's full definition by key/ID. Read-only, `manage_options`. |
| `elphmcp/create-acf-post-type` | Register a CPT via `acf_import_post_type()` (data, no code); slug validated (≤20, not reserved/existing); labels auto-generated. Disabled-by-default. |
| `elphmcp/update-acf-post-type` | Edit an ACF-managed CPT (labels/visibility/supports/taxonomies); slug immutable. Disabled-by-default. |
| `elphmcp/list-acf-taxonomies` | List ACF-managed taxonomies (slug, title, hierarchy, `object_type`); `search`/`active_only`. Read-only, `manage_options`. |
| `elphmcp/get-acf-taxonomy` | One ACF-managed taxonomy's full definition by key/ID. Read-only, `manage_options`. |
| `elphmcp/create-acf-taxonomy` | Register a taxonomy via `acf_import_taxonomy()`; requires `object_type` (CPT slugs); slug validated (≤32). Disabled-by-default. |
| `elphmcp/update-acf-taxonomy` | Edit an ACF-managed taxonomy (labels/hierarchy/`object_type`); slug immutable. Disabled-by-default. |

### WordPress Performance & Security — domain 6 (2 tools, v3.0.0)

Two read-only diagnostics over MCP, both self-contained (the only off-site calls are wordpress.org, optional + graceful). The admin tools section was renamed **"Performance" → "Performance & Security"** (internal category id unchanged); both tools appear under it with a read-only badge.

**Performance Analyzer.** Built on WP core (`$wpdb`, `wp_remote_get`, `_get_cron_array`, `DOMDocument`). Audits server config + WordPress internals in-process, and analyzes a target page via a **same-host-enforced loopback fetch** (rejects off-host URLs and off-host redirects). Returns a scored report (0-100 + A–F grade) grouped into `server`/`database`/`config`/`page`/`assets`, with ranked `top_recommendations`. Degrades gracefully when the loopback fetch is blocked. `manage_options`; enabled by default. Implemented in `includes/abilities/class-performance-abilities.php` + `includes/performance/class-performance-{finding,server-audit,page-audit,analyzer}.php`.

**Security & Malware Scanner.** The security counterpart to the Performance Analyzer — a read-only scan across 4 dimensions returning a scored report (0-100 + A–F grade) with severities and ranked recommendations: (1) **malware heuristics** — scans PHP in uploads + active plugins/themes (`deep:true` for the whole tree) for eval/base64 obfuscation, request-driven code execution, command execution, webshell markers, large encoded blobs, and executable PHP under uploads — ABSPATH-confined, bounded by file-count + time caps (partial results flagged), never returns full file contents (path:line + short snippet only), excludes the plugin's own dir + the managed snippet sandbox, skips benign empty/comment-only guards; (2) **core integrity** — verifies WordPress core files against official wordpress.org checksums (modified→critical, missing→warning; degrades gracefully offline); (3) **hardening** — DISALLOW_FILE_EDIT, debug output in production, `admin` username, XML-RPC, version disclosure (readme.html / generator meta), HTTPS, security headers (one same-host loopback GET); (4) **outdated/abandoned software** — outdated core/plugins/themes + plugins closed/removed from wordpress.org (bounded, transient-cached) and inactive-component housekeeping. Inputs (all optional): `checks` (subset of malware/integrity/hardening/software), `deep`, `max_files`, `max_seconds`. `manage_options`; enabled by default; registers unconditionally. Implemented in `includes/abilities/class-security-abilities.php` + `includes/security/class-security-{finding,malware-audit,integrity-audit,hardening-audit,software-audit,scanner}.php`.

| Ability Name | Purpose |
|---|---|
| `elphmcp/analyze-performance` | Audit server config, WordPress internals (DB size, autoloaded options, revisions, cron backlog, object cache, OPcache, plugin count), and a target page (default frontpage; optional `url`/`post_id`) for bottlenecks; returns a scored, severity-tagged report with recommendations. Read-only. |
| `elphmcp/scan-security` | Scan across malware heuristics, core-file integrity, hardening, and outdated/abandoned software; returns a scored (0-100 + A–F) report with severities + ranked recommendations. Bounded ABSPATH-confined malware walk (`deep`/`max_files`/`max_seconds`; partial results flagged) that never returns full file contents; optional `checks` subset. Self-contained (only wordpress.org calls, graceful offline). Read-only; enabled by default. |

### Filesystem — domain 7 (6 tools, v3.0.0)

Read and scan any file inside the WordPress install; write/delete are disabled-by-default. All paths are confined to ABSPATH — no directory traversal and no symlink escape outside the root. Writes auto-back up the original file before mutating, refuse `wp-config.php` and `.htaccess`, require the `edit_files` capability (honoring `DISALLOW_FILE_EDIT`), and record every mutation to an audit log. `delete-file` requires an explicit `confirm:true`. All tools require `manage_options`. Implemented in `includes/abilities/class-filesystem-abilities.php`.

> **Risk notice (per explicit project decision).** File read can expose `wp-config.php` and any secret stored as a plain file in the WordPress tree. Enabling the write tools is effectively remote code execution — an agent can edit any PHP file that WordPress then loads and executes. These tools are confined to ABSPATH, ship disabled-by-default, are admin-gated, auto-back up files, and audit-log every write. Arbitrary filesystem access is contrary to WordPress.org plugin guidelines — this feature is included per an explicit project decision and is disabled unless the admin opts in on the Tools tab.

| Ability Name | Purpose |
|---|---|
| `elphmcp/read-file` | Return the contents of any file inside ABSPATH. Read-only. (`manage_options`) |
| `elphmcp/list-directory` | List entries in a directory inside ABSPATH — names, types, sizes, modified times. Read-only. (`manage_options`) |
| `elphmcp/search-files` | Search for files matching a name pattern or containing a string within ABSPATH. Read-only. (`manage_options`) |
| `elphmcp/write-file` | Write (create or overwrite) a file inside ABSPATH; auto-backs up original; refuses `wp-config.php`/`.htaccess`; audit-logged. Disabled-by-default. (`edit_files` + `manage_options`) |
| `elphmcp/edit-file` | Apply a targeted find-and-replace or line-range edit to a file inside ABSPATH; auto-backs up original; refuses `wp-config.php`/`.htaccess`; audit-logged. Disabled-by-default. (`edit_files` + `manage_options`) |
| `elphmcp/delete-file` | Delete a file inside ABSPATH; requires `confirm:true`; refuses `wp-config.php`/`.htaccess`; audit-logged. Disabled-by-default. (`edit_files` + `manage_options`) |

### Database — domain 8 (6 tools, v3.0.0)

Direct database inspection and structured writes over MCP. The 3 read tools are **enabled by default**; the **3 write tools ship disabled-by-default** (admin opts in on the Tools tab). All tools require `manage_options`. Implemented in `includes/abilities/class-database-abilities.php`.

> **Direct DB access. The read path (`query`) is bounded by a read-only-SQL validator that rejects writes/DDL/stacked statements, MySQL `/*!` executable comments, and file-access SQL (`INTO OUTFILE`/`LOAD_FILE`); writes are structured/parameterized via `$wpdb` (no raw write-SQL/DDL), disabled-by-default + admin-gated, refuse `wp_users`/`wp_usermeta`, force a non-empty WHERE clause, snapshot a before-image to an audit log, and `delete-rows` needs `confirm:true`. Arbitrary DB access is contrary to WordPress.org plugin guidelines — included per an explicit project decision.**

| Ability Name | Purpose |
|---|---|
| `elphmcp/list-tables` | List all tables in the WordPress database with row counts and sizes. Read-only. (`manage_options`) |
| `elphmcp/describe-table` | Return column definitions and indexes for a table. Read-only. (`manage_options`) |
| `elphmcp/query` | Run a read-only SQL query (SELECT/SHOW/DESCRIBE/EXPLAIN only); results capped; writes/DDL/stacked statements/`/*!` comments/file-access SQL rejected. Read-only. (`manage_options`) |
| `elphmcp/insert-row` | Insert a row into a table using `$wpdb`; refuses `wp_users`/`wp_usermeta`; audit-logged. Disabled-by-default. (`manage_options`) |
| `elphmcp/update-rows` | Update rows matching a forced non-empty WHERE clause; before-image snapshot; audit-logged. Disabled-by-default. (`manage_options`) |
| `elphmcp/delete-rows` | Delete rows matching a forced non-empty WHERE clause; requires `confirm:true`; before-image snapshot; audit-logged. Disabled-by-default. (`manage_options`) |

### Stock Images (3 tools)

| Ability Name | Purpose |
|---|---|
| `elphmcp/search-images` | Search a stock provider (Unsplash / Pexels / Pixabay) for photos by keyword; optional `provider` param, else first connected. Needs a free API key for ≥1 provider on the Connection tab |
| `elphmcp/sideload-image` | Download an external image URL into the WordPress Media Library |
| `elphmcp/add-stock-image` | Search + sideload + add image widget to page in one call |

### Custom Code (4 tools)

| Ability Name | Purpose |
|---|---|
| `elphmcp/add-custom-css` | Add custom CSS to a specific element or page-level (Pro only, uses `selector` keyword) |
| `elphmcp/add-custom-js` | Add JavaScript to a page via HTML widget with auto `<script>` wrapping |
| `elphmcp/add-code-snippet` | Create a site-wide Custom Code snippet for head/body injection (Pro only) |
| `elphmcp/list-code-snippets` | List existing Custom Code snippets with locations and statuses (Pro only) |

### PHP Snippets — Sandbox (6 tools, FREE, off by default)

Free but capability-gated and powerful, so all six are **disabled-by-default** (the `php_snippets` category in `get_all_tools()`; the v4 defaults marker seeds them via `ELPHMCP_Admin::php_snippet_tool_slugs()`). The whole point is the **human approval gate**: AI can author + validate **drafts**, but there is **no activate tool** — only an admin can activate a snippet (in ELPHMCP → Sandbox), which is the only way it ever executes. Write tools require `manage_options` + `unfiltered_html`; reads require `manage_options`.

- `ELPHMCP_PHP_Snippet_Validator` (`includes/class-php-snippet-validator.php`) — parse check (`token_get_all(…, TOKEN_PARSE)`) + token-walk security scan. CRITICAL findings block create/activate (exec/eval/backtick/variable-functions/file-writes/network/obfuscation-decoders/destructive-SQL/dynamic-include); WARNING findings are surfaced to the reviewer. Static analysis is a guardrail, not a guarantee.
- `ELPHMCP_PHP_Snippet_Store` (`includes/class-php-snippet-store.php`) — `elphmcp_php_snippet` CPT + sandbox (`wp-content/elphmcp-sandbox/snippets/{id}.php`, `.htaccess`-blocked). Drafts have **no executable file**; activation wraps the code in `elphmcp_php_snippet_{id}()`, writes it, records a sha256 manifest entry.
- `ELPHMCP_PHP_Snippet_Loader` (`includes/class-php-snippet-loader.php`) — manifest-only, hash-verified include; runs ACTIVE snippets on their hook and/or via `[elphmcp_snippet id="N"]`, inside try/catch + a `register_shutdown_function` that auto-deactivates a snippet that fatals.

| Ability Name | Purpose |
|---|---|
| `elphmcp/validate-php-snippet` | Static parse + security scan of code; no store, no run. Returns critical/warning findings |
| `elphmcp/create-php-snippet` | Create an **inactive draft** (validated; critical = rejected). Never runs until an admin activates it |
| `elphmcp/update-php-snippet` | Update a snippet's code/settings; re-validates |
| `elphmcp/get-php-snippet` | Return code, status, shortcode, and validation report |
| `elphmcp/list-php-snippets` | List snippets with status and run context |
| `elphmcp/delete-php-snippet` | Delete a snippet and its sandbox file |

### SEO & Accessibility Toolkit — Pro (7 tools, off by default)

Pro-only, registered only when `elphmcp_pro_fs()->can_use_premium_code()` (self-guarded like the brand-kit tools). All seven are **disabled-by-default** (the `seo_a11y` category in `get_all_tools()` carries the `pro` badge; the v2 defaults marker in `maybe_apply_default_disabled_tools()` seeds them into `elementor_mcp_disabled_tools` on upgrade — `Elementor_MCP_Admin::seo_a11y_tool_slugs()` is the canonical list). Users re-enable individual tools on the Tools tab. No external API — pure PHP over the Elementor data layer + SEO-plugin meta. The five audits/generators are **read-only**; the two fixers **mutate only when `apply: true`** (dry-run preview by default) and are reversible via Elementor revisions. Shared helpers: `Elementor_MCP_Content_Extractor` (normalized page view), `Elementor_MCP_Color_Contrast` (WCAG math), `Elementor_MCP_Seo_Meta` (Yoast/Rank Math/core).

| Ability Name | Purpose |
|---|---|
| `elphmcp/audit-page-seo` | Scored on-page SEO report: H1 presence, title/meta length, canonical, heading hierarchy, image alts, internal links, word count, optional target-keyword usage |
| `elphmcp/extract-keywords-from-content` | Frequency/TF-IDF-style keyword + bigram extraction from page text (stop-word filtered, no external service) |
| `elphmcp/generate-meta-tags` | Proposes an SEO title (≤60) + meta description (≤155) from page content, keyword-front-loaded; proposal-only |
| `elphmcp/generate-schema-markup` | Generates JSON-LD (Article / LocalBusiness / FAQPage / Service / Product); LocalBusiness takes a `business` object, FAQPage a `faqs` array; proposal-only |
| `elphmcp/audit-page-a11y` | WCAG-oriented report: color contrast (best-effort, `inconclusive` when background unresolved), missing alts, heading order, generic/empty link text, form-label coverage |
| `elphmcp/fix-color-contrast` | Proposes (and with `apply:true` writes) adjusted text colors so failing pairs meet WCAG AA. Dry-run by default; writes the resolved `*_color` setting via the data layer |
| `elphmcp/add-alt-text-from-context` | Proposes (and with `apply:true` writes) alt text for images lacking it, derived from filename → nearest heading → page title. Dry-run by default; writes `_wp_attachment_image_alt` + the image widget's alt |

### Atomic Elements — Elementor 4.0+ (13 tools)

These tools only register when Elementor >= 4.0 is detected. Legacy tools continue to work alongside them.

**Atomic elements use a typed props system (`$$type` wrappers) and a separate `styles` map for visual styling. The convenience tools handle this automatically — AI agents pass simple flat values.**

| Ability Name | Purpose |
|---|---|
| `elphmcp/detect-elementor-version` | Returns Elementor version and whether atomic elements are supported. Call first to choose tool family. |
| `elphmcp/add-atomic-widget` | Universal: add any atomic widget by type name with raw $$type settings |
| `elphmcp/update-atomic-widget` | Universal: partial-merge update on an existing atomic widget's settings |
| `elphmcp/add-atomic-heading` | Convenience: atomic heading (e-heading). Params: title, tag (h1-h6), link, css_id |
| `elphmcp/add-atomic-paragraph` | Convenience: atomic paragraph (e-paragraph). Params: content, link, css_id |
| `elphmcp/add-atomic-button` | Convenience: atomic button (e-button). Params: text, link, target_blank, css_id |
| `elphmcp/add-atomic-image` | Convenience: atomic image (e-image). Params: image_id, image_url, alt, link, css_id |
| `elphmcp/add-atomic-svg` | Convenience: atomic SVG (e-svg). Params: svg_id, svg_url, css_id |
| `elphmcp/add-atomic-youtube` | Convenience: atomic YouTube embed (e-youtube). Params: video_url, css_id |
| `elphmcp/add-atomic-video` | Convenience: atomic self-hosted video (e-self-hosted-video). Params: video_url, video_id, css_id |
| `elphmcp/add-atomic-divider` | Convenience: atomic divider (e-divider). Params: css_id |
| `elphmcp/add-flexbox` | Atomic flexbox container (e-flexbox). Params: direction, justify, align, gap, wrap, tag, padding, background_color |
| `elphmcp/add-div-block` | Atomic div-block container (e-div-block). Params: tag, padding, background_color |

### Global Classes — Class Manager (1 tool, Elementor 4.0+)

Registers only when Elementor's `Global_Classes_Repository` exists (Elementor 4.0+). Read-only (`edit_posts`); resolves the `g-` style IDs applied to elements. Implemented in `includes/abilities/class-global-classes-abilities.php`; uses Elementor's own repository + `ELPHMCP_Atomic_Props::unwrap()` to flatten the `$$type` CSS props. ([#55](https://github.com/msrbuilds/elementor-mcp/issues/55))

| Ability Name | Purpose |
|---|---|
| `elphmcp/list-global-classes` | Map Class Manager `g-` IDs → human label + CSS properties (per breakpoint/state). Optional `class_ids` filter; omit for all. |

### Atomic Element Data Model (Elementor 4.0+)

Atomic elements have a different JSON structure from legacy widgets:

- **`settings`** contains content props using `$$type` wrappers: `{ "tag": { "$$type": "string", "value": "h2" } }`
- **`styles`** (sibling of settings) contains visual/layout CSS using local style classes
- **`interactions`** (sibling) stores entrance/hover/click interactions
- Style properties use CSS property names (kebab-case): `flex-direction`, `justify-content`, `gap`
- Layout props are NOT in settings — they're in `styles[class_id].variants[].props`

### Key Architecture Files (Atomic)

| File | Purpose |
|---|---|
| `includes/class-atomic-props.php` | Static helpers to wrap/unwrap $$type values |
| `includes/class-atomic-styles.php` | Builds local style classes for flex layout, spacing, colors |
| `includes/abilities/class-atomic-widget-abilities.php` | 10 atomic widget tools |
| `includes/abilities/class-atomic-layout-abilities.php` | 2 container tools + detect-version |

## Connecting to the MCP Server

### Prerequisites

- WordPress with Elementor + MCP Adapter + MCP Tools for Elementor all active
- One of: WP-CLI (for local) or Node.js 18+ (for remote/proxy)
- A WordPress Application Password (Users > Profile > Application Passwords)

### Option A: WP-CLI stdio (local dev, recommended)

The MCP Adapter includes a built-in WP-CLI stdio bridge. No HTTP round-trip, no sessions, no auth config needed.

**Claude Code** (`.mcp.json` already in project root):
```json
{
  "mcpServers": {
    "elphmcp": {
      "type": "stdio",
      "command": "wp",
      "args": ["mcp-adapter", "serve", "--server=elphmcp-server", "--user=admin", "--path=/path/to/wordpress"]
    }
  }
}
```

**Claude Desktop** (add to `%APPDATA%\Claude\claude_desktop_config.json`):
```json
{
  "mcpServers": {
    "elphmcp": {
      "command": "wp",
      "args": ["mcp-adapter", "serve", "--server=elphmcp-server", "--user=admin", "--path=/path/to/wordpress"]
    }
  }
}
```

**Verify:** `wp mcp-adapter list --path=/path/to/wordpress` should show `elphmcp-server`.

### Option B: Node.js proxy (remote sites)

For remote WordPress sites or environments without WP-CLI, use the Node.js proxy. It bridges stdio ↔ WordPress HTTP endpoint with Application Password auth. **The client launches it as a local subprocess, so it must run on the client machine, not the server** — on shared hosting there's no local access to `wp-content/plugins/...`. Two ways to run it:

**Recommended — npx runner** (`@msrbuilds/elphmcp-proxy`, published from `bin/` — see [bin/package.json](bin/package.json)). Nothing to copy or keep in sync:

```json
{
  "mcpServers": {
    "elphmcp": {
      "command": "npx",
      "args": ["-y", "@msrbuilds/elphmcp-proxy@latest"],
      "env": {
        "WP_URL": "https://your-site.com",
        "WP_USERNAME": "admin",
        "WP_APP_PASSWORD": "xxxx xxxx xxxx xxxx xxxx xxxx",
        "MCP_PROTOCOL_VERSION": "2024-11-05"
      }
    }
  }
}
```

**Alternative — local copy:** extract `bin/mcp-proxy.mjs` from the ZIP to the client machine and point `args` at that local path (`["C:\\local\\path\\to\\mcp-proxy.mjs"]`). For local dev from the plugin dir, `["bin/mcp-proxy.mjs"]` works since client and server share the filesystem.

`MCP_PROTOCOL_VERSION=2024-11-05` makes the proxy rewrite the adapter's `2025-06-18` handshake for clients that reject it (e.g. some Claude Desktop builds).

### Option C: Direct HTTP (VS Code MCP extension)

```json
{
  "servers": {
    "elphmcp": {
      "type": "http",
      "url": "https://your-site.com/wp-json/mcp/elphmcp-server",
      "headers": {
        "Authorization": "Basic BASE64_ENCODED_CREDENTIALS"
      }
    }
  }
}
```

### Testing with MCP Inspector

```bash
npx @modelcontextprotocol/inspector wp mcp-adapter serve --server=elphmcp-server --user=admin --path=/path/to/wordpress
```

### Troubleshooting

- **"No MCP servers registered"**: Ensure MCP Tools for Elementor plugin is active and dependencies are met
- **HTTP 401**: Check Application Password is correct and user has `edit_posts` capability
- **Session errors**: The HTTP endpoint requires `Mcp-Session-Id` header after `initialize`; the proxy handles this automatically
- **WP-CLI not found on Windows**: Use full path to `php.exe` and `wp-cli.phar`

See `mcp-config-examples.json` for copy-paste configs for all supported clients.

## WordPress Plugin Conventions

This project follows the patterns defined in `.claude/skills/wp-plugin-dev/`:

- **Bootstrap file is minimal** — `elementor-mcp.php` contains only plugin header, constants, dependency checks, `require_once` statements, and singleton init. No feature logic.
- **WordPress naming**: `snake_case` for functions/variables, `Upper_Snake_Case` for classes, `UPPER_SNAKE` for constants
- **Prefix everything**: All functions, classes, hooks, options use the plugin prefix
- **All strings translatable** using `__()`, `_e()`, `esc_html__()`, etc.
- **Security is non-negotiable**: Sanitize all input (`sanitize_text_field`, `absint`, etc.), escape all output (`esc_html`, `esc_attr`, `esc_url`), use `$wpdb->prepare()` for SQL, verify nonces on forms/AJAX, check capabilities before privileged operations
- **Enqueue assets properly** via `wp_enqueue_script()`/`wp_enqueue_style()`, never hardcode tags
- **GPL-2.0-or-later** license required

## Claude Skills Available

Two custom skills are configured in `.claude/skills/`:

- **wp-plugin-dev** — Scaffolding and building WordPress plugins following WP coding standards. Has reference docs for architecture patterns, security functions, and WP.org guidelines.
- **wp-plugin-review** — Automated + manual plugin review (PHPCS/WPCS, PHPStan, PHPUnit, security audit, accessibility). Produces a structured Markdown report.
