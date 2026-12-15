# CLAUDE.md

Guidance for Claude Code when working in this repository.

## What this is

**ELPHMCP** turns a WordPress site into an MCP server for AI agents: build
Elementor and Gutenberg pages, run the site (content, settings, plugins, media,
users, files, database), and **verify the result visually**.

It is a GPL fork of EMCP Tools / "MCP Tools for Elementor"
(`msrbuilds/elementor-mcp`, forked at v3.8.0). See `NOTICE`. Key divergences:

1. **No paid tier.** Freemius and every license gate were removed. There is no
   premium build, no `.elphmcp-pro` marker in use, no `pro/` submodule.
2. **Upstream's Pro features are reimplemented from scratch** under the GPL.
   **Never copy upstream `pro/` code** (it is not public). Mirror only the
   public interfaces already present in this tree.
3. **Visual verification loop** (screenshot / responsive audit / visual diff),
   which upstream does not have.

Version: `0.1.14` (header in `elphmcp.php` + `ELPHMCP_VERSION`). Roadmap and
open items: `TODO.md`. Detailed specs for the Pro-parity work live in
`openspec/` (git-ignored, local only).

## Requirements

PHP 8.1+, WordPress 6.9+ (Abilities API in core; tested to 7.1.2). Elementor is
**optional** (3.20+; 4.0+ for atomic elements; tested to 4.3.3) — every
non-Elementor tool works without it. The MCP Adapter is bundled via Composer.

## Commands

```bash
composer install                 # dev deps (phpunit); runtime vendor/ subset is committed
vendor/bin/phpunit               # unit tests (tests/, stubbed WP — no real WordPress)
(cd bin && node --test)          # MCP proxy tests
bin/build-zip.sh [out-dir]       # installable zip -> dist/elphmcp-<version>.zip
tests/integration/local.sh       # release zip on a real WordPress (DB in Docker); WITH_ELEMENTOR=1, WP_VERSION=6.9
npm install --prefix bin/visual  # optional: Playwright sidecar for the visual tools
```

CI (`.github/workflows/ci.yml`) runs `php -l` + PHPUnit on PHP 8.1–8.4, the
proxy tests, and `tests/integration/run.sh` (the zip on a real WordPress 6.9 and
latest, with and without Elementor: wp-admin screens, an MCP session, every
read-only tool against its own output schema, PHP errors from the plugin). Keep tests warning- and deprecation-free (`--fail-on-warning`).

Local MCP connection via WP-CLI:
`wp mcp-adapter serve --server=elphmcp-server --user=admin --path=/path/to/wp`.
Remote: `npx -y @paulopegasif/elphmcp-proxy@latest` with `WP_URL`,
`WP_USERNAME`, `WP_APP_PASSWORD` (see `bin/README.md`, `mcp-config-examples.json`).

## Architecture

- `elphmcp.php` — bootstrap only: header, constants, MCP-namespace claim, hand-off
  to `ELPHMCP_Bootstrap`. No feature logic.
- `includes/class-bootstrap.php` — requires every class and wires hooks.
- `includes/class-plugin.php` — singleton; hooks `wp_abilities_api_categories_init`,
  `wp_abilities_api_init`, `mcp_adapter_init`. Creates server **`elphmcp-server`**
  at `/wp-json/mcp/elphmcp-server`. Abilities use the **`elphmcp/`** namespace
  (tool names become `elphmcp-<name>`).
- `includes/abilities/class-ability-registrar.php` — registers every ability
  group; environment-gated groups (Elementor, Elementor Pro, atomic, ACF, theme
  and plugin integrations, modules) register only when available. One failing
  group must degrade to "tools absent", never fatal wp-admin (Throwable guard).
- `includes/class-pro-loader.php` — loads the reimplemented "Pro" units. They now
  live directly under `includes/`; there is no license check.
- `includes/admin/class-admin.php` — admin menu/tabs, tool catalog, per-tool
  toggles. `DEFAULTS_VERSION` (currently 27) seeds disabled-by-default tools
  incrementally into the `elphmcp_disabled_tools` option. Bump it and add a step
  when a new tool must ship disabled.
- `ELPHMCP_Plugin::filter_disabled_tools()` honors the per-tool grid at runtime.
  **Compact tool mode** (`elphmcp_dispatcher_mode`) exposes only
  `list-tools` / `get-tool-schema` / `call-tool`; `call-tool` delegates to each
  ability's own permission check.

Domains (each under `includes/abilities/` plus helpers): Elementor query/page/
layout/catalog-backed widgets (`includes/widgets/`), templates, globals,
composite `build-page`, atomic (4.0+), Gutenberg blocks (`class-block-tree.php`),
WordPress content/settings/plugins & themes/media/users, filesystem
(`class-filesystem-guard.php`), database (`class-database-guard.php`), WP-CLI
(`includes/wpcli/`), performance + security scan (`includes/performance/`,
`includes/security/`), ACF, SEO (`abilities/seo/`), forms (`abilities/forms/`),
Elementor addon packs (`abilities/addons/`), theme integrations, Themer
(`includes/themer/`), sandbox widgets/blocks/PHP snippets (`includes/sandbox/`,
`class-*-store.php`), Project Memory (`includes/memory/`), change ledger +
rollback (`class-change-log.php`), search index, content mirror, skills
(`class-skill-catalog.php`, bundled in `skills/`), OAuth (`includes/oauth/`),
cloud sync (`includes/cloud/`, off by default), modules (`includes/modules/`).

Visual loop: `includes/visual/` (preview tokens, diff on GD, ledger hook) +
Node sidecar `bin/visual/` (Playwright). Tools still register without the
sidecar and return an install hint.

## Conventions

- WordPress coding standards: `snake_case` functions/vars, `Upper_Snake_Case`
  classes, prefix everything `elphmcp`/`ELPHMCP_`, all strings translatable with
  text domain `elphmcp`.
- Sanitize input, escape output, `$wpdb->prepare()`, nonces + capability checks.
- Every ability does a real capability check. Anything that writes, deletes or
  renders site-wide **ships disabled-by-default**; destructive ops require
  `confirm: true`. Admins are untouchable over MCP; no delete-user tool.
- Elementor writes go through the document `save()` path (never raw
  `_elementor_data` meta) so CSS regenerates.
- Tests: one test class per file, named `*Test.php` in `tests/`; the stubbed WP
  lives in `tests/bootstrap.php`.

## Gotchas learned the hard way

- `elphmcp_register_ability()` must pass `'category' => 'elphmcp'`, or
  `wp_register_ability` silently drops the ability.
- **Never write malware/webshell signature literals intact anywhere** (incl.
  tests). Host scanners quarantine (zero) the file and the class silently
  disappears. Signatures are assembled from fragments at runtime.
- Sandbox block `render.php` must **echo, not return**.
- Never guess third-party attribute/field names (Spectra `uagb/*`, SEO plugins):
  read them from the plugin's source; WordPress stores wrong names silently.
- The committed Jetpack autoloader manifests must not reference dev packages —
  that fataled wp-admin once. After `composer install` (dev), don't commit
  changes under `vendor/composer/` or `vendor/jetpack-autoloader/`.
- **Keep the bundled MCP Adapter at least as new as the one Elementor ships.**
  Elementor 4.4+ bundles `wordpress/mcp-adapter` (0.7.1) via the Jetpack
  Autoloader. ELPHMCP once forced its older 0.5.0 copy over it and the whole
  `/wp-json/` API returned 500 on a production site. `ELPHMCP_Adapter_Bootstrap`
  now steps aside for a newer copy (`should_claim_namespace()`), but bump the
  bundle whenever Elementor does. Regenerate vendor with
  `composer install --no-dev` before committing: the Jetpack manifests list
  every installed package, dev ones included.
- UAE: the free plugin (slug `header-footer-elementor`) and UAE Pro
  (`ultimate-elementor`) are independent plugins; detect each separately.

## Upstream sync

`.github/workflows/sync-upstream.yml` checks upstream weekly and lists new
commits in one GitHub issue. It never merges: upstream re-introduces EMCP
branding, Freemius and license gates. Port by hand, then put the last reviewed
commit in `.github/upstream-reviewed`. The updater (`class-github-updater.php`) must keep
pointing at `paulopegasif/elphmcp` — upstream ships an `elphmcp-*.zip` asset at
a higher version, so pointing it upstream would replace the fork.

## Release

1. Bump `Version` in `elphmcp.php`, `ELPHMCP_VERSION`, `Stable tag` in
   `readme.txt`; add a `CHANGELOG.md` entry.
2. Commit, then `git tag v<version> && git push origin main v<version>`.
   `.github/workflows/release.yml` checks the tag matches all three version
   strings, runs PHPUnit, builds the zip and publishes the GitHub release with
   the CHANGELOG section as notes. Sites pick it up through the updater
   (release cached ~6 h). `ELPHMCP_Self_Updater` installs it under a
   twice-daily cron, because hosts like Hostinger disable WordPress's own
   auto-updater via a mu-plugin.
3. The updater only offers **stable** releases: a tag with a suffix
   (`v0.2.0-beta.1`) becomes a pre-release and is never offered. It reads the
   GitHub API unauthenticated, so the repo must stay **public**.
4. If `bin/` changed, bump `bin/package.json` and `npm publish --access public`.
