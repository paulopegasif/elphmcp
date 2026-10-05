---
name: elementor-responsive-grids
description: Rebuild the prototype/*.html pages as native Elementor containers on escolatecnica.institutoaria.com — control-key map, layout traps, cache traps, and the verification discipline that catches silent failures. Use whenever a rebuilt page doesn't match the prototype, a multi-column block renders stacked, or an Elementor setting "saves" but has no visible effect.
---

# Rebuilding prototype pages in Elementor

Learned rebuilding `prototype/tecnico-em-enfermagem.html` onto page 7 (Aug 2026).
Read this before touching a course page — most of it applies verbatim to
`tecnico-em-saude-bucal.html`.

---

## 0. The rule that matters most: `success: true` is not proof

Repeatedly in one session, a setting saved cleanly, read back correctly from
`get-element-settings`, and **still never reached the browser**. The API response
and the stored value both lied. Three distinct mechanisms produced this:

- the wrong control key for the element type (§1) — saved, never rendered;
- a stale compiled `post-{ID}.css` (§7) — settings perfect, CSS missing;
- writing `post_content` on an Elementor Custom Code snippet, whose code actually
  lives in the `_elementor_code` postmeta — see the `elementor-motion-system`
  skill, §0.

**A change is only done when you have seen it in the HTML the server actually
serves.** Not the editor, not the settings JSON, not `success: true`.

```bash
curl -s "https://escolatecnica.institutoaria.com/<slug>/?bust=$RANDOM$RANDOM" -o v.html
grep -oE 'elementor-element[^"]*js-parallax' v.html | wc -l   # expect > 0
```

Counting a class name across the whole file gives false positives — your own
CSS/JS snippets contain the same string. Always anchor the grep to
`elementor-element[^"]*<class>` so you only count real elements.

For "did this control even paint", use `getComputedStyle` on the live page
(`mcp__claude-in-chrome__javascript_tool`) rather than re-reading Elementor settings.

---

## 1. Control-key map (containers vs widgets)

Containers extend `Element_Base`; widgets extend `Widget_Base` and get a set of
common controls the container never had. **The keys are not interchangeable**,
and using the wrong one fails silently.

| Intent | Container | Widget |
|---|---|---|
| CSS classes | **`css_classes`** | **`_css_classes`** |
| HTML id / anchor | `_element_id` | `_element_id` |
| Custom CSS (Pro) | `custom_css` | `custom_css` (needs `!important`, see §4) |
| Width | `width` — **only if `content_width: "full"`** | `_element_width` + `_element_custom_width` |

Source of truth, verified by grep rather than guessed:

```
elphmcp-search-files query="'css_classes'" path="wp-content/plugins/elementor/includes/elements"
→ container.php:1786   'css_classes',     (no underscore)
```

When unsure about any key, grep the plugin source instead of trusting the schema:

```
elphmcp-search-files query="_flex_size" path="wp-content/plugins/elementor/includes"
elphmcp-read-file path="wp-content/plugins/elementor/includes/elements/container.php"
```

### Dead ends — don't spend time here

Both are exposed by `get-container-schema` and neither sizes a flex child:

- `_flex_size: "custom"` + `_flex_grow`/`_flex_shrink` — only toggles the
  `--flex-grow`/`--flex-shrink` vars (ratios), not a percentage width.
  `includes/controls/groups/flex-item.php` registers only
  `['align_self','order','order_custom','size','grow','shrink']` for containers —
  it deliberately excludes `basis_type`/`basis`.
- `_element_width` / `_element_custom_width` on a **container** — that's a
  `Widget_Common_Base` control. It saves and does nothing.

---

## 2. The layout traps, in the order they bite

### 2a. `width` silently does nothing on a boxed container

`includes/elements/container.php` guards the `width` control with
`'condition' => [ 'content_width' => 'full' ]`. On a `boxed` container the value
is stored and never compiled. No error — the child just falls back to flex-grow
and expands to 100%, so every "column" wraps onto its own line even though
`flex_direction: row` and `flex_wrap: wrap` are correct.

**Fix:** bypass the control system with `custom_css`.

### 2b. `flex_align_items: "center"` on a *column* container

This is the single most common cause of "the content inside the card is indented
and centered". On `flex-direction: column`, `align-items: center` shrinks each
child to `max-content` and centers it. The prototype centers with `text-align`,
never with flex.

**Fix:** set `flex_align_items: "stretch"` on every column container, then set
`align: "center"` on the individual widgets that should be centered.

### 2c. The invisible 10px default padding

Elementor containers default to 10px padding. It does **not** appear in
`get-element-settings` — only in `getComputedStyle`. On a boxed container it is
split: `0 10px` on the outer element and `10px 0` on `.e-con-inner`. It silently
breaks every `calc()` width. Zero it explicitly on every grid/column container.

### 2d. Column widths: use `calc()`, not fixed percentages

Fixed percentages (`48%`) leave slack and never match the prototype. Derive from
the gap instead:

```css
selector { flex: 0 1 calc(50% - <Gap/2>px); max-width: calc(50% - <Gap/2>px); }
@media(max-width: 900px){ selector { flex: 0 1 100%; max-width: 100%; } }
```

For an asymmetric grid (`1.05fr 0.95fr`, gap 40) → `calc(52.5% - 21px)` /
`calc(47.5% - 19px)`.

Always `flex: 0 1` (shrink allowed), never `0 0`. `flex-shrink: 0` was the cause
of a 4-column footer wrapping its last column: percentages must leave room for
`gap`, or items must be shrinkable. Shrinkable is more forgiving.

### 2e. Content width is 1132, not 1180

The prototype's `.container` is `max-width:1180px; padding:0 24px` → **1132px of
content**. Set `boxed_width: 1132` on every section container (keep
`padding: 0 24px` on the outer full-width one). The theme header is 1140 — a 4px
difference per side, invisible, and closer than the 1180 default.

### 2f. A card with its own max-width

Checklist (820), related-card (640), FAQ (780). If you leave the container
`boxed` with `boxed_width: 820`, only the *inner* content is capped — the
background still paints the full width. Use `content_width: "full"` plus
`custom_css { max-width: 820px }`. With the parent at `align-items: stretch` it
lands left-aligned automatically; add `margin: 0 auto` to center it.

### 2g. Raw-HTML grids don't collapse on mobile

Inline `display:grid; grid-template-columns:repeat(3,1fr)` inside a text-editor
has no media query and **overflows horizontally on phones**. Add:

```css
@media(max-width: 900px){ selector > div { grid-template-columns: 1fr !important; } }
```

Always finish with an overflow check at ~500px:
`document.documentElement.scrollWidth > window.innerWidth`.

---

## 3. Defaults that differ from the prototype

These are site-wide and worth checking on every rebuild:

| Element | Elementor default | Prototype |
|---|---|---|
| Button padding | `12px 24px` | `16px 34px` |
| Button line-height | `1` | `1.6` |
| `h4` weight | `500` | `700` |
| `h2`/`h3`/`h4` letter-spacing | `normal` | `-0.5px` |
| Card backgrounds | `#FFFFFF` | `#F7F8FC` (vantagens, depoimentos, módulos) |

Heading letter-spacing needs `.elementor-widget-heading .elementor-heading-title`
in the selector — the Heading widget's own rule outranks a bare `h2`.

---

## 4. Custom CSS: container vs widget specificity

- On a **container**, `custom_css` wins normally.
- On a **widget**, the widget's own CSS usually outranks it — use `!important`.
- Inline `style="..."` in a text-editor beats any stylesheet rule *except*
  `!important`, so that's how you override colors baked into raw HTML.
- Pick the right descendant selector: a **boxed** container has
  `selector > .e-con-inner > .elementor-widget`; a **full** container
  (`e-con-full`) has `selector > .elementor-widget` — widgets are direct children.
  Write both when the target could be either.
- `add-custom-css` **appends** by default. Editing an existing rule? Pass
  `replace: true` and rewrite the whole block, base rules first then media
  queries — an appended non-media rule otherwise overrides your mobile rule.

---

## 5. Anchors

`_element_id` works on containers and is the way to create scroll targets.

Audit before you finish — on this site **every** anchor link was dead
(`/#contato`, `/#cursos`, `/#escola`, `/#como-funciona`, `/#faq`, and a header
button on plain `#`) because no page defined the ids:

```bash
grep -oE 'href="[^"]*#[a-z-]+"' page.html | sort | uniq -c   # links
grep -oE 'id="(contato|cursos|escola|faq|como-funciona)"' page.html | sort -u   # targets
```

Current mapping: Home (post 5) → `cursos` `c7aa6d4`, `como-funciona` `a1c83cb`,
`escola` `b788035`, `faq` `d24773f`, `contato` `6ef54f0`. Course pages define
their own `contato` / `como-funciona` / `faq` and link to them **same-page**
(`#contato`, not `/#contato`, which bounces to the Home).

---

## 6. Sections that need no fixing

- A whole section built as one `text-editor` with inline `display:grid` — renders
  correctly on its own (but see §2g for its mobile fallback).
- Elementor Pro **Form** field grid — controlled by the widget's internal layout,
  not by wrapping containers. Style it with `custom_css` on the form widget:
  `--grid-row-gap` / `--grid-column-gap` on `.elementor-form-fields-wrapper`,
  plus `.elementor-field-label` / `.elementor-field-textual` / `.elementor-button`.
- Single-column stacks (timeline, curriculum modules, FAQ) — never broken.

---

## 7. Cache traps — see also the `elementor-cache-e-css-obsoleto` memory

Two independent layers, both able to make a correct fix look broken:

1. **Cloudflare** (the zone's own nameservers) serving HTML with
   `cache-control: public, max-age=604800`. A purge from the LiteSpeed plugin
   does **not** touch it — the plugin's Cloudflare integration is unconfigured
   (`litespeed.conf.cdn-cloudflare*` all empty). Check `cf-cache-status` and
   `age` in the response headers. Only "Purge Everything" in the Cloudflare
   dashboard clears it. That same header also makes the *browser* hold the page
   for 7 days — hard-reload after purging.
2. **Stale compiled `post-{ID}.css`.** Found on the footer template (176): the
   file only had rules for element ids that no longer existed, so the footer
   rendered with no background at all while the settings were perfect. Diagnose
   by fetching the CSS at its real `?ver=` URL and grepping for the current
   `data-id`s. Fix: any `update-container` / `update-element` on that template
   forces regeneration.

---

## 8. Workflow for the next page

1. Read the prototype's `<style>` block fully, including the
   `@media(max-width:900px)` block — it lists exactly which grids collapse.
2. Prefer **duplicating** a finished page over rebuilding: `save-as-template`
   → `delete-page-content` → `apply-template`. It is entirely server-side, so a
   90KB page never passes through context. (`export-page` + `import-template`
   costs ~50k tokens for the same result.)
3. Restoring an older revision uses the same trick — `save-as-template` accepts a
   revision post id directly.
4. Back up first: `export-content post_id=N` writes
   `uploads/elphmcp-content-mirror/page-N-<slug>.json`, and `restore-content`
   brings it back.
5. Fix layout in this order: `flex_align_items` → `boxed_width` → paddings →
   `calc()` widths → per-card overrides. Batch with `batch-update`.
6. Verify by **measuring**, not by eyeballing: pull `getBoundingClientRect()` for
   the same elements on the live page and on the prototype served from
   `python3 -m http.server`, and compare width/x. Every number should match.
7. Check ~500px for overflow, then confirm in the served HTML per §0.
