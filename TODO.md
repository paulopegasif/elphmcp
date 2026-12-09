# ELPHMCP roadmap

Status (2026-12-09): the plugin boots, every PHP file lints clean, 326 PHPUnit
tests and 34 proxy tests pass with no warnings or deprecations, and nothing is
license-gated. CI (`.github/workflows/ci.yml`) runs lint + PHPUnit on PHP
8.1–8.4 plus the proxy tests.

The Pro-parity reimplementation was tracked as an OpenSpec change, now archived
under `openspec/changes/archive/2026-08-06-pro-parity-reimplementation/`
(93/96 tasks done). Note `openspec/` is git-ignored — it lives only in local
checkouts.

---

## 0. Inherited debt

- [ ] **Test coverage.** 326 tests now, but OAuth, the guards, the change
      ledger and the dispatcher still have little or no direct coverage.
- [x] **CI.** Lint + PHPUnit matrix (PHP 8.1–8.4) + proxy tests.
- [ ] **PHPCS.** No ruleset in the repo yet; add a `phpcs.xml.dist` (WordPress
      standard, scoped to `includes/`) and a baseline before wiring it into CI.
- [x] **Project name settled: ELPHMCP.**
- [x] `CLAUDE.md` rewritten for the fork (the upstream dev notes were stale).
- [x] Updater points at this fork (`paulopegasif/elphmcp`), not upstream.
- [ ] **Publish the proxy** as `@paulopegasif/elphmcp-proxy` (`cd bin && npm
      publish --access public`). The admin Connection tab, `bin/README.md` and
      `mcp-config-examples.json` already reference that name, so the npx
      snippets do not work until it is published.
- [ ] Publish a stable (non-pre-release) GitHub release with the
      `elphmcp-X.Y.Z.zip` asset — the updater ignores pre-releases.
- [ ] `readme.txt` / `CHANGELOG.md` still carry upstream's v3.x history mixed
      with the fork's 0.x versions; split into "fork" and "inherited" sections.

## 1. Reimplement — parity with the upstream Pro tier

Written from scratch under the GPL (upstream's `pro/` code is not public).

- [x] 1a. Content intelligence — content extractor, SEO meta + abilities
      (`audit-page-seo`, `generate-meta-tags`, `generate-schema-markup`,
      `extract-keywords`, `set-social-image`), SEO adapters (Yoast, Rank Math,
      AIOSEO, SEOPress, SEO Framework, SureRank, Slim SEO), color contrast +
      a11y abilities, page snapshot a11y/SEO sections
  - [ ] Verify SureRank's field names against a live install (OpenSpec 2.4)
- [x] 1b. Generators — widget generator/builder, block generator/store/loader/
      builder, sandbox template compiler, system kit
- [x] 1c. Form builders — CF7, WPForms, Gravity Forms, Fluent Forms, Ninja
      Forms, Formidable, MetForm, SureForms, Forminator
- [x] 1d. Elementor addon packs — base + Essential Addons, Premium Addons, UAE
- [x] 1e. Project Memory — store, digest, injector, summarizer, abilities,
      admin page
- [x] 1f. Themer Pro — matchers, conditions
- [ ] **1g. AI Chat in WordPress** (largest remaining piece) — providers, key
      crypto, store, tool groups, settings, prompt, web fetch, image reader,
      controller; admin panel + Elementor/Gutenberg editor panels. Prefer
      routing providers through a gateway rather than hardcoding SDKs.
- [x] 1h. Catalogs and libraries — skill catalog + abilities, brand kits,
      original prompt library

## 2. Visual verification loop (the actual differentiator)

No upstream equivalent. The agent used to build blind; this closes the loop.

**v1 landed and verified end to end** against a fixture page with three planted
defects: the audit caught all three, flagged the overflow *only* at the
breakpoint where it actually overflows, and the diff scored a real change at
20.7% while scoring an unchanged page at 0.0%.

- [x] Node sidecar at `bin/visual/` driving Playwright (headless Chromium)
- [x] Bridge from PHP: signed, single-post, 120s preview tokens so drafts render
      without being exposed publicly (`class-visual-preview.php`)
- [x] Abilities: `screenshot-page`, `check-responsive`, `visual-diff`,
      `save-visual-baseline`
- [x] `screenshot-page` returns MCP image content — the model sees real pixels
- [x] Perceptual diff on GD with a channel tolerance, so antialiasing noise does
      not read as a change, plus grid localization ("top center")
- [x] Degrades cleanly when the sidecar is absent: tools still register and
      return an actionable install message

**v2 landed.** The loop now closes itself, reports two more classes of defect,
and can hand back a picture instead of a number.

- [x] Wired into the change ledger: `elphmcp_before_page_write` captures a
      baseline, `elphmcp_change_recorded` queues the diff, and a shutdown pass
      annotates the entry (`ELPHMCP_Visual_Ledger`). One baseline and one diff
      per request, not per write. **Off by default** — a render costs seconds,
      so the admin opts in; the verdict shows on the History tab.
- [x] Admin UI: sidecar status card on the Tools tab (ready / why not), the
      Node path override, the auto-verify toggle, and the four visual tools now
      have their own toggles in the catalog (they had none)
- [x] `check-responsive`: `element_collision` and `low_contrast`. Both are
      heavily filtered — see `bin/visual/README.md` for why the naive versions
      report every real page as broken
- [x] `visual-diff overlay:true` returns the comparison as an image: the
      current page washed out with changed areas tinted red. Score and picture
      come from one scan pass, so they cannot disagree

Remaining:

- [ ] Integration test exercising the abilities against a real WordPress, not
      just the sidecar and the diff in isolation
- [ ] Consider a persistent browser process if per-call startup becomes the
      bottleneck (the stdin/stdout job contract already allows swapping it).
      Auto-verify makes this matter more than it did.
- [ ] Auto-verify only watches Elementor writes. Gutenberg and Themer templates
      go through different write paths and record different ledger domains.

## 3. Beyond parity (later)

- [ ] Progressive disclosure for the dispatcher: semantic search over ~300 tools
      instead of a flat catalog
- [ ] Page staging: build on a branch, diff, then merge — richer than per-change
      rollback
- [ ] More builders: Bricks (biggest gap in the ecosystem), Breakdance, Oxygen,
      Divi, Kadence, GeneratePress
- [ ] Eval suite: does the agent build the *right* page? Fixture prompts scored
      against reference layouts
