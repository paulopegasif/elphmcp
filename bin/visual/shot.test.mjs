import { test } from 'node:test';
import assert from 'node:assert/strict';

process.env.ELPHMCP_VISUAL_NO_MAIN = '1';
const {
  normalizeJob,
  parseCssColor,
  relativeLuminance,
  contrastRatio,
  blendOver,
  requiredContrast,
  overlapFraction,
  buildAuditSource,
} = await import('./shot.mjs');

test('normalizeJob: rejects a non-object job', () => {
  assert.throws(() => normalizeJob(null), /JSON object/);
  assert.throws(() => normalizeJob('nope'), /JSON object/);
});

test('normalizeJob: requires an http(s) url', () => {
  assert.throws(() => normalizeJob({ outDir: '/tmp' }), /url/);
  assert.throws(() => normalizeJob({ url: 'file:///etc/passwd', outDir: '/tmp' }), /url/);
  assert.throws(() => normalizeJob({ url: 'javascript:alert(1)', outDir: '/tmp' }), /url/);
});

test('normalizeJob: requires an outDir', () => {
  assert.throws(() => normalizeJob({ url: 'https://a.test/' }), /outDir/);
});

test('normalizeJob: defaults to three breakpoints', () => {
  const j = normalizeJob({ url: 'https://a.test/', outDir: '/tmp/x' });
  assert.equal(j.breakpoints.length, 3);
  assert.deepEqual(j.breakpoints.map((b) => b.name), ['mobile', 'tablet', 'desktop']);
  assert.equal(j.fullPage, true);
});

test('normalizeJob: clamps absurd viewport sizes', () => {
  const j = normalizeJob({
    url: 'https://a.test/',
    outDir: '/tmp/x',
    breakpoints: [{ name: 'huge', width: 99999, height: -5 }],
  });
  assert.equal(j.breakpoints[0].width, 3840);
  assert.equal(j.breakpoints[0].height, 240);
});

test('normalizeJob: strips path characters from prefix and breakpoint names', () => {
  const j = normalizeJob({
    url: 'https://a.test/',
    outDir: '/tmp/x',
    prefix: '../../etc/passwd',
    breakpoints: [{ name: '../evil', width: 400, height: 800 }],
  });
  assert.ok(!j.prefix.includes('/'), 'prefix must not contain a path separator');
  assert.ok(!j.prefix.includes('.'), 'prefix must not contain a dot');
  assert.ok(!j.breakpoints[0].name.includes('/'), 'breakpoint name must not traverse');
});

test('normalizeJob: clamps the timeout into a sane band', () => {
  assert.equal(normalizeJob({ url: 'https://a.test/', outDir: '/t', timeoutMs: 1 }).timeoutMs, 1000);
  assert.equal(normalizeJob({ url: 'https://a.test/', outDir: '/t', timeoutMs: 9e9 }).timeoutMs, 120000);
  assert.equal(normalizeJob({ url: 'https://a.test/', outDir: '/t' }).timeoutMs, 30000);
});

test('normalizeJob: caps and type-filters hideSelectors', () => {
  const many = Array.from({ length: 80 }, (_, i) => `.s${i}`);
  const j = normalizeJob({ url: 'https://a.test/', outDir: '/t', hideSelectors: [...many, 42, null] });
  assert.equal(j.hideSelectors.length, 50);
  assert.ok(j.hideSelectors.every((s) => typeof s === 'string'));
});

test('normalizeJob: fullPage can be turned off but defaults on', () => {
  assert.equal(normalizeJob({ url: 'https://a.test/', outDir: '/t', fullPage: false }).fullPage, false);
  assert.equal(normalizeJob({ url: 'https://a.test/', outDir: '/t', fullPage: undefined }).fullPage, true);
});

// ---------------------------------------------------------------------------
// Contrast math. These numbers come from the WCAG 2.1 definition, not from
// running the code — a self-referential fixture would pin a bug in place.
// ---------------------------------------------------------------------------

test('parseCssColor: reads the forms getComputedStyle actually emits', () => {
  assert.deepEqual(parseCssColor('rgb(255, 0, 0)'), [255, 0, 0, 1]);
  assert.deepEqual(parseCssColor('rgba(0, 0, 0, 0.5)'), [0, 0, 0, 0.5]);
  assert.deepEqual(parseCssColor('rgb(1 2 3 / 0.25)'), [1, 2, 3, 0.25]);
  assert.equal(parseCssColor('transparent'), null);
  assert.equal(parseCssColor(''), null);
  assert.equal(parseCssColor(undefined), null);
});

test('relativeLuminance: anchors at the two extremes', () => {
  assert.equal(relativeLuminance([0, 0, 0]), 0);
  assert.equal(Math.round(relativeLuminance([255, 255, 255]) * 1000) / 1000, 1);
});

test('contrastRatio: black on white is 21:1 and a color against itself is 1:1', () => {
  assert.equal(Math.round(contrastRatio([0, 0, 0], [255, 255, 255])), 21);
  assert.equal(Math.round(contrastRatio([120, 40, 200], [120, 40, 200])), 1);
});

test('contrastRatio: the canonical mid-grey #767676 just passes AA on white', () => {
  // 4.54:1 — the darkest grey WordPress admin guidance treats as AA-safe.
  const ratio = contrastRatio([0x76, 0x76, 0x76], [255, 255, 255]);
  assert.ok(ratio >= 4.5 && ratio < 4.6, `expected ~4.54, got ${ratio}`);
});

test('contrastRatio: #999 on white fails AA, which is the case we must catch', () => {
  assert.ok(contrastRatio([0x99, 0x99, 0x99], [255, 255, 255]) < 4.5);
});

test('blendOver: translucent text is scored as what the eye sees', () => {
  // Pure black at 40% over white reads as #999-ish, and must NOT score 21:1.
  const composited = blendOver([0, 0, 0, 0.4], [255, 255, 255]);
  assert.deepEqual(composited.map(Math.round), [153, 153, 153]);
  assert.ok(contrastRatio(composited, [255, 255, 255]) < 4.5);
});

test('requiredContrast: large text gets the 3:1 bar, body text 4.5:1', () => {
  assert.equal(requiredContrast(16, 400), 4.5);
  assert.equal(requiredContrast(24, 400), 3);
  assert.equal(requiredContrast(19, 700), 3);
  assert.equal(requiredContrast(19, 400), 4.5, 'large-but-light text is not "large text"');
});

// ---------------------------------------------------------------------------
// Collision geometry
// ---------------------------------------------------------------------------

const rect = (left, top, right, bottom) => ({ left, top, right, bottom });

test('overlapFraction: disjoint and merely touching rects do not overlap', () => {
  assert.equal(overlapFraction(rect(0, 0, 10, 10), rect(20, 20, 30, 30)), 0);
  assert.equal(overlapFraction(rect(0, 0, 10, 10), rect(10, 0, 20, 10)), 0);
});

test('overlapFraction: is measured against the SMALLER box', () => {
  // A tiny caption fully inside a big image covers 100% of itself, even though
  // it covers almost none of the image. That is the defect we want flagged.
  const big = rect(0, 0, 100, 100);
  const small = rect(10, 10, 20, 20);
  assert.equal(overlapFraction(big, small), 1);
  assert.equal(overlapFraction(small, big), 1);
});

test('overlapFraction: reports a partial overlap proportionally', () => {
  // 10x10 boxes sharing a 5x10 strip = half the smaller box.
  assert.equal(overlapFraction(rect(0, 0, 10, 10), rect(5, 0, 15, 10)), 0.5);
});

test('overlapFraction: a zero-area rect cannot collide', () => {
  assert.equal(overlapFraction(rect(0, 0, 0, 0), rect(0, 0, 10, 10)), 0);
});

// ---------------------------------------------------------------------------
// The browser payload
// ---------------------------------------------------------------------------

test('buildAuditSource: is a valid self-contained expression', () => {
  const src = buildAuditSource();
  assert.ok(!/\bexport\b/.test(src), 'module syntax cannot survive page.evaluate');
  // Compiles, and runs against a DOM with nothing in it.
  const run = new Function('document', 'getComputedStyle', 'return ' + src);
  const issues = run(
    {
      documentElement: { scrollWidth: 100, clientWidth: 100 },
      querySelectorAll: () => [],
      images: [],
      body: { innerText: 'x'.repeat(50) },
    },
    () => ({})
  );
  assert.deepEqual(issues, []);
});

test('buildAuditSource: carries every helper the audit calls', () => {
  const src = buildAuditSource();
  for (const name of ['parseCssColor', 'relativeLuminance', 'contrastRatio', 'blendOver', 'requiredContrast', 'overlapFraction']) {
    assert.ok(src.includes('function ' + name), `${name} must travel with the audit`);
  }
});

test('buildAuditSource: flags a blank page', () => {
  const run = new Function('document', 'getComputedStyle', 'return ' + buildAuditSource());
  const issues = run(
    {
      documentElement: { scrollWidth: 100, clientWidth: 100 },
      querySelectorAll: () => [],
      images: [],
      body: { innerText: '   ' },
    },
    () => ({})
  );
  assert.equal(issues.length, 1);
  assert.equal(issues[0].type, 'blank_page');
  assert.equal(issues[0].severity, 'high');
});
