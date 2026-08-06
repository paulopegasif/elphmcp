# ELPHMCP roadmap

Status after the fork commit: the plugin boots, 205 PHP files lint clean, 110
PHPUnit tests and 11 proxy tests pass, and nothing is license-gated.

Everything below is work ELPHMCP has to do itself. Items in **Reimplement** are
features upstream keeps in its private `pro/` overlay — they must be written
from scratch under the GPL, **not** copied, since that code is not public.

**Section 1 (Reimplement) is tracked in detail as an OpenSpec change:**
`openspec/changes/pro-parity-reimplementation/` (`proposal.md`, `design.md`,
`tasks.md`, `specs/`). That's the resumable source of truth for what's done,
what's in progress, and the exact file paths/class names/method signatures
already fixed by the free-tree code — read it before picking this back up.

---

## 0. Inherited debt (do first — it blocks everything else)

- [ ] **Test coverage.** Upstream kept its full suite in the private submodule;
      this fork inherited 7 test files / 110 tests for ~121k lines. Every item
      below lands with tests, and the existing untested subsystems (OAuth,
      guards, change ledger, dispatcher) need retroactive coverage.
- [ ] **CI.** No workflow runs lint or tests today. Add PHP 8.1/8.2/8.3 matrix
      running `phpunit` + `php -l` + PHPCS (WordPress standard).
- [x] **Project name settled: ELPHMCP.** (The earlier working name collided with
      the WAI-ARIA attribute prefix, which was untenable for a plugin that will
      ship accessibility tooling.)
- [ ] Audit `CLAUDE.md` (105 KB of upstream dev notes) for stale guidance.

## 1. Reimplement — parity with the upstream Pro tier

Grouped roughly by dependency order. Source of truth for the list is upstream's
`class-pro-loader.php` as of v3.8.0.

### 1a. Content intelligence
- [ ] `class-content-extractor` — readable-text extraction from a page tree
- [ ] `class-seo-meta` + `class-seo-abilities` — `audit-page-seo`,
      `generate-meta-tags`, `generate-schema-markup`, `extract-keywords`,
      `set-social-image`
- [ ] SEO plugin adapters: Yoast, RankMath, AIOSEO, SEOPress, SEO Framework,
      SureRank (Slim SEO adapter is already public and shows the interface)
- [ ] `class-color-contrast` + `class-a11y-abilities` — `audit-page-a11y`,
      `fix-color-contrast`
- [ ] `class-page-snapshot-pro` — a11y + deep SEO sections on the free seam

### 1b. Generators
- [ ] `class-widget-generator` + `class-widget-builder-abilities` — compile a
      validated spec into an Elementor `Widget_Base` subclass in the sandbox
- [ ] `class-block-generator` / `-store` / `-loader` + `class-block-builder-abilities`
- [ ] `class-sandbox-template-compiler`
- [ ] `class-system-kit-abilities`

### 1c. Form builders
- [ ] WPForms, Gravity Forms, Fluent Forms, Ninja Forms, Formidable, MetForm,
      SureForms, Forminator. The CF7 adapter is public — mirror its interface.

### 1d. Elementor addon packs
- [ ] `class-addon-pack-integration` base + Essential Addons, Premium Addons, UAE

### 1e. Project Memory
- [ ] `memory/` store, digest, injector, summarizer
- [ ] `class-memory-abilities` — `remember`, `recall`, `save-session-summary`
- [ ] Admin page

### 1f. Themer Pro
- [ ] `class-themer-pro`, `-matchers`, `-conditions`

### 1g. AI Chat in WordPress (largest single piece)
- [ ] `ai-chat/` — providers, key crypto, store, tool groups, settings, prompt,
      web fetch, image reader, controller
- [ ] Admin panel + in-editor panels for Elementor and Gutenberg
- [ ] Prefer routing providers through a gateway rather than hardcoding SDKs

### 1h. Catalogs and libraries
- [ ] `class-skill-catalog` + `class-skill-abilities`
- [ ] Brand kits (the free set is public; Pro adds the rest)
- [ ] Prompt library — write originals, do not lift upstream's 50+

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
