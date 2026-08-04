# Aria roadmap

Status after the fork commit: the plugin boots, 205 PHP files lint clean, 110
PHPUnit tests and 11 proxy tests pass, and nothing is license-gated.

Everything below is work Aria has to do itself. Items in **Reimplement** are
features upstream keeps in its private `pro/` overlay — they must be written
from scratch under the GPL, **not** copied, since that code is not public.

---

## 0. Inherited debt (do first — it blocks everything else)

- [ ] **Test coverage.** Upstream kept its full suite in the private submodule;
      this fork inherited 7 test files / 110 tests for ~121k lines. Every item
      below lands with tests, and the existing untested subsystems (OAuth,
      guards, change ledger, dispatcher) need retroactive coverage.
- [ ] **CI.** No workflow runs lint or tests today. Add PHP 8.1/8.2/8.3 matrix
      running `phpunit` + `php -l` + PHPCS (WordPress standard).
- [ ] **Decide the real project name.** "Aria" collides with WAI-ARIA, which is
      awkward for a plugin that will ship accessibility tooling. Renaming later
      costs another 11k-occurrence sweep — decide now.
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

No upstream equivalent. The agent currently builds blind; this closes the loop.

- [ ] Node sidecar under `bin/` driving Playwright (headless Chromium)
- [ ] Bridge from PHP: signed short-lived preview URLs so drafts render without
      exposing them publicly
- [ ] New abilities:
      - `render-page` — render a post/template to a real URL
      - `screenshot-page` — full-page and above-the-fold, per breakpoint
      - `visual-diff` — compare against a stored baseline, return a score plus
        the changed regions
      - `check-responsive` — screenshot a breakpoint matrix, flag overflow,
        collision, and unreadable contrast
- [ ] Return images as MCP image content so the agent actually *sees* them
- [ ] Wire into the change ledger: snapshot before/after every write
- [ ] Degrade cleanly when the sidecar is absent — this must stay optional

## 3. Beyond parity (later)

- [ ] Progressive disclosure for the dispatcher: semantic search over ~300 tools
      instead of a flat catalog
- [ ] Page staging: build on a branch, diff, then merge — richer than per-change
      rollback
- [ ] More builders: Bricks (biggest gap in the ecosystem), Breakdance, Oxygen,
      Divi, Kadence, GeneratePress
- [ ] Eval suite: does the agent build the *right* page? Fixture prompts scored
      against reference layouts
