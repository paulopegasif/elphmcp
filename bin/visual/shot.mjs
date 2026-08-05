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

/**
 * In-page audit. Runs in the browser, so it must be self-contained.
 * Returns layout problems a screenshot alone would not make machine-readable.
 */
/* c8 ignore start -- executes in the browser context, not under node coverage */
function auditPage() {
  const issues = [];
  const doc = document.documentElement;

  // Horizontal overflow: the single most common responsive break.
  if (doc.scrollWidth > doc.clientWidth + 1) {
    const offenders = [];
    for (const el of document.querySelectorAll('body *')) {
      const r = el.getBoundingClientRect();
      if (r.width > 0 && r.right > doc.clientWidth + 1) {
        offenders.push({
          selector: el.tagName.toLowerCase() +
            (el.id ? '#' + el.id : '') +
            (el.className && typeof el.className === 'string'
              ? '.' + el.className.trim().split(/\s+/).slice(0, 2).join('.')
              : ''),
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
      if (job.fullPage) {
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
      }

      const pageIssues = await page.evaluate(auditPage).catch(() => []);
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
