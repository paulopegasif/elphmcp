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
- `blank_page` — a render with essentially no content, which is what a
  builder-output bug usually looks like
- `navigation_failed` / `http_error` / `selector_timeout`

## Determinism

Two renders of an unchanged page must diff to zero, so the runner pauses
animations and transitions, hides the caret, requests reduced motion, and
scrolls the full page once to settle lazy-loaded media before capturing.

## Tests

```bash
node --test bin/visual/shot.test.mjs
```

These cover job normalization only — the clamping and the path-traversal
stripping. Browser behaviour is verified end to end against a fixture page.
