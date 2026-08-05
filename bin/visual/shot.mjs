#!/usr/bin/env node
/**
 * ELPHMCP headless render sidecar.
 *
 * Reads ONE job as JSON on stdin and writes ONE result as JSON on stdout. The
 * job never comes in via argv: the PHP side builds it from tool input, and
 * stdin keeps URLs and selectors out of the process table and away from any
 * shell quoting.
 *
 * Job:
 *   {
 *     "url": "https://site.test/page/?elphmcp_preview=…",
 *     "outDir": "/…/wp-content/elphmcp-sandbox/visual/42",
 *     "prefix": "after",
 *     "breakpoints": [{ "name": "mobile", "width": 390, "height": 844 }, …],
 *     "fullPage": true,
 *     "timeoutMs": 30000,
 *     "hideSelectors": ["#cookie-banner"],
 *     "waitForSelector": null
 *   }
 *
 * Result:
 *   { "ok": true, "shots": [...], "issues": [...], "console": [...] }
 *
 * Exit codes: 0 = job ran (check `ok`), 2 = bad job, 3 = Playwright missing.
 *
 * @license GPL-2.0-or-later
 */

import { mkdir, writeFile } from 'node:fs/promises';
import { join } from 'node:path';

const DEFAULT_BREAKPOINTS = [
  { name: 'mobile', width: 390, height: 844 },
  { name: 'tablet', width: 834, height: 1112 },
  { name: 'desktop', width: 1440, height: 900 },
];

/** Reads all of stdin. */
async function readStdin() {
  const chunks = [];
  for await (const chunk of process.stdin) chunks.push(chunk);
  return Buffer.concat(chunks).toString('utf8');
}

function fail(code, message) {
  process.stdout.write(JSON.stringify({ ok: false, error: message }) + '\n');
  process.exit(code);
}

// ---------------------------------------------------------------------------
// Pure audit helpers.
//
// These are exported so they can be unit-tested under node, and they are ALSO
// shipped into the browser: buildAuditSource() serializes them next to
// auditPage(), because page.evaluate() sends a detached function that cannot
// reach this module scope. Serializing beats duplicating — there is one copy of
// the WCAG math, and the tests exercise the same code the browser runs.
// ---------------------------------------------------------------------------

/**
 * Parses a CSS color. getComputedStyle always normalizes to rgb()/rgba(), so
 * that is the only form worth handling.
 *
 * @param {string} str Color string.
 * @returns {number[]|null} [r, g, b, a] or null when unparseable.
 */
export function parseCssColor(str) {
  const m = /^rgba?\(\s*([\d.]+)[,\s]+([\d.]+)[,\s]+([\d.]+)(?:[,/\s]+([\d.]+))?\s*\)/i.exec(String(str || ''));
  if (!m) return null;
  return [+m[1], +m[2], +m[3], m[4] === undefined ? 1 : +m[4]];
}

/**
 * WCAG 2.x relative luminance.
 *
 * @param {number[]} rgb [r, g, b] in 0-255.
 * @returns {number} 0..1
 */
export function relativeLuminance(rgb) {
  const [r, g, b] = [rgb[0], rgb[1], rgb[2]].map((c) => {
    const s = c / 255;
    return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
  });
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

/**
 * WCAG contrast ratio between two colors. 1 = identical, 21 = black on white.
 *
 * @param {number[]} a First color.
 * @param {number[]} b Second color.
 * @returns {number}
 */
export function contrastRatio(a, b) {
  const la = relativeLuminance(a);
  const lb = relativeLuminance(b);
  return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
}

/**
 * Composites a possibly-translucent foreground over an opaque background.
 * Without this, `color: rgba(0,0,0,.4)` would score as pure black and pass a
 * contrast check it actually fails.
 *
 * @param {number[]} fg Foreground with optional alpha.
 * @param {number[]} bg Opaque background.
 * @returns {number[]} Opaque composited color.
 */
export function blendOver(fg, bg) {
  const a = fg[3] === undefined ? 1 : fg[3];
  return [0, 1, 2].map((i) => fg[i] * a + bg[i] * (1 - a));
}

/**
 * The contrast WCAG AA requires for this text. Large text gets a lower bar.
 *
 * @param {number} fontSizePx Computed font size.
 * @param {number} fontWeight Computed numeric weight.
 * @returns {number} 3 or 4.5
 */
export function requiredContrast(fontSizePx, fontWeight) {
  const large = fontSizePx >= 24 || (fontSizePx >= 18.66 && Number(fontWeight) >= 700);
  return large ? 3 : 4.5;
}

/**
 * Fraction of the SMALLER rectangle that the two rectangles share.
 *
 * Measuring against the smaller box is what makes this useful: a caption
 * swallowed by an image is a defect even though it covers little of the image.
 *
 * @param {{left:number,top:number,right:number,bottom:number}} a First rect.
 * @param {{left:number,top:number,right:number,bottom:number}} b Second rect.
 * @returns {number} 0..1
 */
export function overlapFraction(a, b) {
  const w = Math.min(a.right, b.right) - Math.max(a.left, b.left);
  const h = Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top);
  if (w <= 0 || h <= 0) return 0;
  const areaA = Math.max(0, a.right - a.left) * Math.max(0, a.bottom - a.top);
  const areaB = Math.max(0, b.right - b.left) * Math.max(0, b.bottom - b.top);
  const smaller = Math.min(areaA, areaB);
  return smaller > 0 ? (w * h) / smaller : 0;
}

/** Helpers serialized into the page alongside auditPage(). */
const AUDIT_HELPERS = [parseCssColor, relativeLuminance, contrastRatio, blendOver, requiredContrast, overlapFraction];

/**
 * The expression page.evaluate() runs: helper definitions, the audit, and a call.
 *
 * @returns {string}
 */
export function buildAuditSource() {
  const helpers = AUDIT_HELPERS.map((fn) => fn.toString().replace(/^export\s+/, '')).join('\n');
  return `(() => {\n${helpers}\n${auditPage.toString()}\nreturn auditPage();\n})()`;
}

/**
 * In-page audit. Runs in the browser, so it may only call the helpers above
 * (which buildAuditSource injects) and the DOM.
 * Returns layout problems a screenshot alone would not make machine-readable.
 */
/* c8 ignore start -- executes in the browser context, not under node coverage */
function auditPage() {
  const issues = [];
  const doc = document.documentElement;

  /** A short, human-recognizable handle for an element. */
  const describe = (el) =>
    el.tagName.toLowerCase() +
    (el.id ? '#' + el.id : '') +
    (el.className && typeof el.className === 'string'
      ? '.' + el.className.trim().split(/\s+/).slice(0, 2).join('.')
      : '');

  // Horizontal overflow: the single most common responsive break.
  if (doc.scrollWidth > doc.clientWidth + 1) {
    const offenders = [];
    for (const el of document.querySelectorAll('body *')) {
      const r = el.getBoundingClientRect();
      if (r.width > 0 && r.right > doc.clientWidth + 1) {
        offenders.push({
          selector: describe(el),
          overflowPx: Math.round(r.right - doc.clientWidth),
        });
        if (offenders.length >= 5) break;
      }
    }
    issues.push({
      type: 'horizontal_overflow',
      severity: 'high',
      detail: `Page scrolls horizontally by ${doc.scrollWidth - doc.clientWidth}px.`,
      offenders,
    });
  }

  // Text too small to read on the rendered viewport.
  const tiny = [];
  for (const el of document.querySelectorAll('p,span,li,a,td,h1,h2,h3,h4,h5,h6')) {
    if (!el.textContent || !el.textContent.trim()) continue;
    const size = parseFloat(getComputedStyle(el).fontSize);
    if (size > 0 && size < 10) {
      tiny.push({ text: el.textContent.trim().slice(0, 40), fontSizePx: Math.round(size * 10) / 10 });
      if (tiny.length >= 5) break;
    }
  }
  if (tiny.length) {
    issues.push({ type: 'text_too_small', severity: 'medium', detail: 'Text below 10px.', offenders: tiny });
  }

  // Images that failed to load leave holes a diff would flag but not explain.
  const broken = [];
  for (const img of document.images) {
    if (img.complete && img.naturalWidth === 0) {
      broken.push({ src: (img.currentSrc || img.src || '').slice(0, 200) });
      if (broken.length >= 10) break;
    }
  }
  if (broken.length) {
    issues.push({ type: 'broken_image', severity: 'high', detail: `${broken.length} image(s) failed to load.`, offenders: broken });
  }

  // Empty page: builder output that silently rendered nothing.
  const textLen = (document.body?.innerText || '').trim().length;
  if (textLen < 20 && document.images.length === 0) {
    issues.push({ type: 'blank_page', severity: 'high', detail: 'Rendered page has almost no visible content.' });
  }

  // --- Element collision ---------------------------------------------------
  // Two pieces of content sitting on top of each other. Restricted hard,
  // because the naive version reports every page as broken:
  //   - LEAF nodes only; a container always "overlaps" its own children.
  //   - Unpositioned only. Absolute/fixed/sticky boxes, offset relatives,
  //     transforms and negative margins are how designers deliberately stack
  //     things (badges, hero overlays, pulled-up cards).
  // What survives those filters is a genuine collision: text that ran into its
  // neighbour because a container stopped constraining it.
  const boxes = [];
  for (const el of document.querySelectorAll('body *')) {
    if (boxes.length >= 400) break;
    const isLeafText = el.children.length === 0 && el.textContent && el.textContent.trim().length > 1;
    if (!isLeafText && el.tagName !== 'IMG') continue;

    const cs = getComputedStyle(el);
    if (cs.visibility === 'hidden' || cs.display === 'none' || parseFloat(cs.opacity) < 0.1) continue;
    if (cs.position === 'absolute' || cs.position === 'fixed' || cs.position === 'sticky') continue;
    if (cs.position === 'relative' &&
        (cs.top !== 'auto' || cs.left !== 'auto' || cs.right !== 'auto' || cs.bottom !== 'auto')) continue;
    if (cs.transform && cs.transform !== 'none') continue;
    if (parseFloat(cs.marginTop) < 0 || parseFloat(cs.marginLeft) < 0 ||
        parseFloat(cs.marginRight) < 0 || parseFloat(cs.marginBottom) < 0) continue;

    const r = el.getBoundingClientRect();
    if (r.width < 4 || r.height < 4) continue;
    boxes.push({ el, r });
  }

  const collisions = [];
  for (let i = 0; i < boxes.length && collisions.length < 5; i++) {
    for (let j = i + 1; j < boxes.length; j++) {
      const a = boxes[i];
      const b = boxes[j];
      if (a.el.contains(b.el) || b.el.contains(a.el)) continue;

      const frac = overlapFraction(a.r, b.r);
      if (frac < 0.25) continue;
      // Sub-pixel rounding produces hairline intersections between stacked
      // blocks; require a real 2D overlap before calling it a collision.
      const w = Math.min(a.r.right, b.r.right) - Math.max(a.r.left, b.r.left);
      const h = Math.min(a.r.bottom, b.r.bottom) - Math.max(a.r.top, b.r.top);
      if (w < 4 || h < 4) continue;

      collisions.push({
        a: describe(a.el),
        b: describe(b.el),
        overlapPercent: Math.round(frac * 100),
      });
      break; // One report per element; the pair is the finding.
    }
  }
  if (collisions.length) {
    issues.push({
      type: 'element_collision',
      severity: collisions.some((c) => c.overlapPercent > 50) ? 'high' : 'medium',
      detail: `${collisions.length} pair(s) of elements overlap each other.`,
      offenders: collisions,
    });
  }

  // --- Color contrast ------------------------------------------------------
  // Computed in the browser, where the real cascade is already resolved. That
  // beats inferring colors from builder settings: it sees inherited color,
  // theme CSS, and translucent text the settings tree knows nothing about.
  const resolveBackground = (el) => {
    let node = el;
    while (node) {
      const cs = getComputedStyle(node);
      // A background image could be any color behind the text. Say nothing
      // rather than report a confident wrong answer.
      if (cs.backgroundImage && cs.backgroundImage !== 'none') return null;
      const c = parseCssColor(cs.backgroundColor);
      if (c && c[3] > 0.95) return c;
      if (c && c[3] > 0) return null; // Translucent stack; not worth guessing.
      node = node.parentElement;
    }
    return [255, 255, 255, 1]; // Nothing painted anywhere: the canvas is white.
  };

  const lowContrast = [];
  for (const el of document.querySelectorAll('body *')) {
    if (lowContrast.length >= 5) break;
    if (el.children.length !== 0) continue;
    const text = (el.textContent || '').trim();
    if (text.length < 2) continue;

    const cs = getComputedStyle(el);
    if (cs.visibility === 'hidden' || cs.display === 'none' || parseFloat(cs.opacity) < 0.1) continue;
    const r = el.getBoundingClientRect();
    if (r.width < 1 || r.height < 1) continue;

    const fg = parseCssColor(cs.color);
    const bg = resolveBackground(el);
    if (!fg || !bg) continue;

    const need = requiredContrast(parseFloat(cs.fontSize) || 16, cs.fontWeight);
    const ratio = contrastRatio(blendOver(fg, bg), bg);
    if (ratio + 0.05 >= need) continue;

    lowContrast.push({
      selector: describe(el),
      text: text.slice(0, 40),
      contrastRatio: Math.round(ratio * 100) / 100,
      required: need,
      color: cs.color,
      background: 'rgb(' + bg.slice(0, 3).map((n) => Math.round(n)).join(', ') + ')',
    });
  }
  if (lowContrast.length) {
    issues.push({
      type: 'low_contrast',
      severity: lowContrast.some((c) => c.contrastRatio < 3) ? 'high' : 'medium',
      detail: `${lowContrast.length} text element(s) fall below the WCAG AA contrast minimum.`,
      offenders: lowContrast,
    });
  }

  return issues;
}
/* c8 ignore stop */

export function normalizeJob(raw) {
  if (!raw || typeof raw !== 'object') throw new Error('Job must be a JSON object.');
  if (typeof raw.url !== 'string' || !/^https?:\/\//i.test(raw.url)) {
    throw new Error('Job needs an http(s) url.');
  }
  if (typeof raw.outDir !== 'string' || !raw.outDir) {
    throw new Error('Job needs an outDir.');
  }
  const bps = Array.isArray(raw.breakpoints) && raw.breakpoints.length
    ? raw.breakpoints
    : DEFAULT_BREAKPOINTS;
  return {
    url: raw.url,
    outDir: raw.outDir,
    prefix: typeof raw.prefix === 'string' && raw.prefix ? raw.prefix.replace(/[^a-z0-9_-]/gi, '') : 'shot',
    breakpoints: bps.map((b) => ({
      name: String(b.name || 'bp').replace(/[^a-z0-9_-]/gi, ''),
      width: Math.max(240, Math.min(3840, parseInt(b.width, 10) || 1440)),
      height: Math.max(240, Math.min(4320, parseInt(b.height, 10) || 900)),
    })),
    fullPage: raw.fullPage !== false,
    timeoutMs: Math.max(1000, Math.min(120000, parseInt(raw.timeoutMs, 10) || 30000)),
    hideSelectors: Array.isArray(raw.hideSelectors) ? raw.hideSelectors.filter((s) => typeof s === 'string').slice(0, 50) : [],
    waitForSelector: typeof raw.waitForSelector === 'string' ? raw.waitForSelector : null,
  };
}

async function run(job) {
  let chromium;
  try {
    ({ chromium } = await import('playwright'));
  } catch {
    fail(3, 'Playwright is not installed. Run: npm install --prefix bin/visual');
  }

  await mkdir(job.outDir, { recursive: true });

  const browser = await chromium.launch({ args: ['--no-sandbox', '--disable-dev-shm-usage'] });
  const shots = [];
  const issues = [];
  const consoleMessages = [];

  try {
    for (const bp of job.breakpoints) {
      const context = await browser.newContext({
        viewport: { width: bp.width, height: bp.height },
        deviceScaleFactor: 1,
        // Freeze anything time-based so two runs of an unchanged page diff to zero.
        reducedMotion: 'reduce',
      });
      const page = await context.newPage();

      page.on('console', (msg) => {
        if (msg.type() === 'error' || msg.type() === 'warning') {
          consoleMessages.push({ breakpoint: bp.name, type: msg.type(), text: msg.text().slice(0, 500) });
        }
      });
      page.on('pageerror', (err) => {
        consoleMessages.push({ breakpoint: bp.name, type: 'pageerror', text: String(err.message).slice(0, 500) });
      });

      let status = null;
      try {
        const resp = await page.goto(job.url, { waitUntil: 'networkidle', timeout: job.timeoutMs });
        status = resp ? resp.status() : null;
      } catch (e) {
        // networkidle can never settle on pages with long-polling widgets;
        // fall back rather than losing the whole breakpoint.
        try {
          const resp = await page.goto(job.url, { waitUntil: 'domcontentloaded', timeout: job.timeoutMs });
          status = resp ? resp.status() : null;
        } catch (e2) {
          issues.push({ type: 'navigation_failed', severity: 'high', breakpoint: bp.name, detail: String(e2.message).slice(0, 300) });
          await context.close();
          continue;
        }
      }

      if (status && status >= 400) {
        issues.push({ type: 'http_error', severity: 'high', breakpoint: bp.name, detail: `Server returned HTTP ${status}.` });
      }

      if (job.waitForSelector) {
        await page.waitForSelector(job.waitForSelector, { timeout: job.timeoutMs }).catch(() => {
          issues.push({ type: 'selector_timeout', severity: 'medium', breakpoint: bp.name, detail: `Never saw ${job.waitForSelector}.` });
        });
      }

      // Suppress overlays the site owner does not want in a baseline, and stop
      // animations mid-flight so the capture is deterministic.
      if (job.hideSelectors.length) {
        await page.addStyleTag({ content: job.hideSelectors.join(',') + '{visibility:hidden !important}' }).catch(() => {});
      }
      await page.addStyleTag({
        content: '*,*::before,*::after{animation-play-state:paused !important;transition:none !important;caret-color:transparent !important}',
      }).catch(() => {});

      // Lazy-loaded media below the fold never fires without a scroll pass.
      //
      // This runs for EVERY capture, not just fullPage ones. The audit below
      // walks the whole document regardless of what region gets photographed,
      // so on an unsettled page it measures a layout that is still reflowing:
      // a lazy <img> that has not reserved its height yet reads as overlapping
      // whatever follows it, and the run reports a collision that no user will
      // ever see. Settling is about DOM state; fullPage is about framing.
      await page.evaluate(async () => {
        await new Promise((resolve) => {
          let y = 0;
          const step = () => {
            y += window.innerHeight;
            window.scrollTo(0, y);
            if (y < document.body.scrollHeight) setTimeout(step, 60);
            else { window.scrollTo(0, 0); setTimeout(resolve, 150); }
          };
          step();
        });
      }).catch(() => {});
      await page.waitForLoadState('networkidle', { timeout: 5000 }).catch(() => {});

      // A source string, not a function reference: the audit needs the helper
      // definitions travelling with it (see buildAuditSource).
      const pageIssues = await page.evaluate(buildAuditSource()).catch(() => []);
      for (const i of pageIssues) issues.push({ ...i, breakpoint: bp.name });

      const file = join(job.outDir, `${job.prefix}-${bp.name}.png`);
      const buf = await page.screenshot({ fullPage: job.fullPage, type: 'png' });
      await writeFile(file, buf);
      shots.push({ breakpoint: bp.name, width: bp.width, height: bp.height, path: file, bytes: buf.length });

      await context.close();
    }
  } finally {
    await browser.close();
  }

  return { ok: true, shots, issues, console: consoleMessages.slice(0, 50) };
}

// Only run when invoked directly, so the unit tests can import normalizeJob.
if (!process.env.ELPHMCP_VISUAL_NO_MAIN) {
  const input = await readStdin();
  let job;
  try {
    job = normalizeJob(JSON.parse(input));
  } catch (e) {
    fail(2, String(e.message));
  }
  try {
    const result = await run(job);
    process.stdout.write(JSON.stringify(result) + '\n');
  } catch (e) {
    process.stdout.write(JSON.stringify({ ok: false, error: String(e.message).slice(0, 500) }) + '\n');
    process.exit(0);
  }
}
