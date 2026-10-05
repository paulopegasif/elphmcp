<h1 align="center">
  <img src="assets/img/logo.svg" width="72" alt="ELPHMCP logo"><br>
  ELPHMCP
</h1>

<div align="center">

**WordPress as an MCP server — fully open source, no paid tier.**

[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-green.svg)](LICENSE)
[![PHP](https://img.shields.io/badge/PHP-%3E%3D8.1-8892BF.svg)](https://php.net)
[![WordPress](https://img.shields.io/badge/WordPress-%3E%3D6.9-21759B.svg)](https://wordpress.org)

</div>

ELPHMCP turns your WordPress site into something an AI agent can actually operate —
and, uniquely, **verify**. Claude, Cursor, or any MCP client can build Elementor
and Gutenberg pages, write content, manage plugins and users, audit performance
and security, then *render the result and look at it*.

Built on the [WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter)
and the WordPress Abilities API, both bundled.

> **ELPHMCP is a fork of [EMCP Tools](https://github.com/msrbuilds/elementor-mcp)**
> by Mian Shahzad Raza (GPL-2.0-or-later), which deserves the credit for the
> foundation. See [NOTICE](NOTICE) for full attribution and how ELPHMCP diverges.
> If you want a commercially supported product, buy their Pro tier.

## What makes ELPHMCP different

| | EMCP Tools | ELPHMCP |
|---|---|---|
| License model | Open-core (free + proprietary Pro) | **Fully GPL, no paid tier** |
| SEO / a11y / form / builder tools | Pro only | **Included** |
| AI Chat in WP, Project Memory | Pro only | **Included** |
| Agent Skills & Recipes | Pro only | **Included (bundled in `skills/` + dynamic MCP tools)** |
| Agent sees what it built | ✗ | **✓ render → screenshot → diff** |

## Status

**Early development.** The forked foundation works; the reimplemented feature
set and the visual loop are in progress. Not yet recommended for production.

- [x] Fork, rebrand, license cleanup — no Freemius, no gates
- [x] Agent Skills catalog & bundled recipes (`list-skills`, `get-skill`)
- [x] Compatibility verified up to WordPress 7.1.2 and Elementor 4.3.3
- [ ] Reimplement remaining Pro feature parity under GPL
- [ ] Visual verification loop (render / screenshot / diff)

## What it does

**Build pages.** The full Elementor workflow — containers, widgets, templates,
global styles, and atomic elements for Elementor 4.0+. Also Gutenberg blocks and
a builder-agnostic theme builder for headers, footers, and archives.

**Teach your agent with Skills.** Bundled Agent Skills in `skills/` for Elementor motion systems (GSAP + Lenis), responsive grids, WordPress and Elementor Pro development, plugin authoring, and automated code review. Connected agents query them on the fly over MCP (`elphmcp/list-skills` and `elphmcp/get-skill`).

**Run the site.** Content and taxonomies, media, users, settings, plugins and
themes, nav menus, the filesystem, and the database — all over MCP.

**Understand and undo.** One-call page snapshots, content search across pages and
templates, a change ledger with rollback, and read-only performance and security
scans that return a scored report.

**Speak your plugins.** Integrations that register only when the plugin is
active: ACF, Meta Box, WooCommerce, form builders, SEO plugins, and Elementor
addon packs.

Elementor is **optional** — every WordPress domain works without it.

## Install

Requires WordPress 6.9+ (tested up to 7.1.2) and PHP 8.1+. Elementor 3.20+ is optional (tested up to 4.3.3; 4.0+ for
atomic elements). The MCP Adapter and Abilities API need no separate install.

```bash
git clone https://github.com/paulopegasif/elphmcp.git wp-content/plugins/elphmcp
cd wp-content/plugins/elphmcp && composer install --no-dev
```

Then activate from **Plugins**, and open the **ELPHMCP** menu.

## Safe by default

Every tool runs a real WordPress capability check before it does anything, so an
agent can only do what the authenticating user could do by hand.

Anything that writes, deletes, or renders site-wide **ships disabled** and is
opt-in. Destructive operations additionally require an explicit `confirm: true`.
Administrators cannot be edited over MCP, there is no delete-user tool, and
filesystem access is confined to the WordPress root with automatic backups and
an audit log.

## Multi-site proxy

`bin/mcp-proxy.mjs` is a stdio MCP proxy that can front several WordPress sites
and switch between them with the `elphmcp_use_site` tool. See [bin/README.md](bin/README.md).

## Contributing

Bug reports, feature requests, and pull requests are welcome. See
[CONTRIBUTING.md](CONTRIBUTING.md).

## License

[GNU General Public License v2.0 or later](LICENSE) — same as upstream, as the
GPL requires.
