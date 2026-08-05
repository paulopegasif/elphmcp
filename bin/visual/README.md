# Visual verification sidecar

Headless render/screenshot runner for ELPHMCP, built on Playwright.

**This is optional.** The plugin works without it — the four visual tools simply
report that the sidecar is not installed, and tell the user how to install it.
Nothing else degrades. That matters because most shared WordPress hosts have
neither Node nor a way to run Chromium.

## Install

```bash
npm install --prefix bin/visual
```

`postinstall` downloads Chromium (~150 MB). Node 20+ required.

If Node is not on PATH for the PHP process (common with cPanel and MAMP), set
the absolute path in the `elphmcp_visual_node_path` option:

```bash
wp option update elphmcp_visual_node_path /usr/local/bin/node
```

## Why a sidecar rather than a service

A long-running browser service would render faster, but it needs a supervisor, a
port, and its own auth. A per-call `proc_open` costs about a second of browser
startup and needs none of that, which is the right trade for a tool an agent
calls a handful of times per page. If that becomes the bottleneck, the interface
here (one JSON job in, one JSON result out) is what a service would keep.

## Protocol

One job as JSON on **stdin**, one result as JSON on **stdout**. Never argv — the
PHP side builds jobs from tool input, and stdin keeps URLs and selectors out of
the process table and away from shell quoting entirely.

```bash
echo '{"url":"https://example.test/","outDir":"/tmp/shots"}' | node shot.mjs
```

### Job

| Field | Type | Default | Notes |
|---|---|---|---|
| `url` | string | — | Required. Must be `http(s)`. |
| `outDir` | string | — | Required. PNGs are written here. |
| `prefix` | string | `shot` | Filename prefix; path characters stripped. |
| `breakpoints` | array | mobile/tablet/desktop | `{name,width,height}`; sizes clamped. |
| `fullPage` | bool | `true` | Whole scrollable page vs viewport. |
| `timeoutMs` | int | `30000` | Clamped to 1s–120s. |
| `hideSelectors` | string[] | `[]` | Hidden before capture; max 50. |
| `waitForSelector` | string | `null` | Wait for this before capturing. |

### Result

```json
{
  "ok": true,
  "shots":   [{ "breakpoint": "mobile", "width": 390, "path": "…", "bytes": 84213 }],
  "issues":  [{ "type": "horizontal_overflow", "severity": "high", "offenders": [] }],
  "console": [{ "breakpoint": "mobile", "type": "pageerror", "text": "…" }]
}
```

Exit codes: `0` job ran (check `ok`), `2` malformed job, `3` Playwright missing.

## What the audit detects

Run in-page, so the findings are machine-readable rather than something the
model has to infer from pixels:

- `horizontal_overflow` — with the offending selectors and the overflow in px
- `broken_image` — images that finished loading at zero natural width
- `text_too_small` — computed font size under 10px
- `element_collision` — two pieces of content printed on top of each other,
  with the pair and how much of the smaller one is covered
- `low_contrast` — text below the WCAG AA minimum, with the measured ratio and
  the two colors it was measured between
- `blank_page` — a render with essentially no content, which is what a
  builder-output bug usually looks like
- `navigation_failed` / `http_error` / `selector_timeout`

### Why collision and contrast are so heavily filtered

The naive versions of both report every real page as broken, which is worse
than not shipping them.

**Collision** only considers leaf nodes that are unpositioned, untransformed,
and free of negative margins, and needs a 25% overlap of the smaller box across
at least 4px in both axes. Absolute/fixed/sticky boxes, offset relatives,
transforms and negative margins are how designers deliberately stack things —
badges, hero overlays, pulled-up cards — so an overlap between those is a design,
not a defect. What survives is text that ran into its neighbour because a
container stopped constraining it.

**Contrast** is computed from the resolved cascade, not from builder settings,
so it sees inherited color and translucent text. It composites `rgba()`
foregrounds over the background before measuring, walks up for the nearest
opaque background, and **says nothing** when it hits a background image or a
translucent stack — an honest silence beats a confident wrong answer.

## Determinism

Two renders of an unchanged page must diff to zero, so the runner pauses
animations and transitions, hides the caret, requests reduced motion, and
scrolls the full page once to settle lazy-loaded media before capturing.

## Tests

```bash
node --test bin/visual/shot.test.mjs
```

These cover job normalization (clamping, path-traversal stripping) and the pure
audit helpers — the WCAG math and the overlap geometry, checked against the spec
definitions rather than against their own output.

The helpers are exported AND serialized into the page by `buildAuditSource()`,
because `page.evaluate()` sends a detached function that cannot reach module
scope. That is why there is one copy of the contrast math instead of a tested
one and a shipped one. The DOM walking around them is verified end to end
against fixture pages: one with planted defects, and one whose overlaps are all
deliberate, which must report nothing.
