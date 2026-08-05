import { test } from 'node:test';
import assert from 'node:assert/strict';

process.env.ELPHMCP_VISUAL_NO_MAIN = '1';
const { normalizeJob } = await import('./shot.mjs');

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
