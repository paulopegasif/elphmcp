#!/usr/bin/env node
// Smoke checks against a real, running WordPress with the release zip active.
// Driven by tests/integration/run.sh, which sets the environment below.
//
//   SITE_URL         e.g. http://127.0.0.1:8899
//   ADMIN_USER       administrator login
//   ADMIN_PASS       its password (for the wp-admin cookie login)
//   APP_PASS         an application password for the same user (for MCP)
//   EXPECT_VERSION   the ELPHMCP version the zip was built from
//   DISABLED_TOOLS   JSON array of ability names seeded disabled-by-default
//   WITH_ELEMENTOR   "1" when Elementor is active on the site
//
// Uses ?rest_route= so it works without pretty permalinks.

import assert from 'node:assert/strict';

const env = (name, fallback) => {
  const v = process.env[name] ?? fallback;
  if (v === undefined) throw new Error(`missing env ${name}`);
  return v;
};

const SITE = env('SITE_URL').replace(/\/$/, '');
const ADMIN_USER = env('ADMIN_USER');
const ADMIN_PASS = env('ADMIN_PASS');
const APP_PASS = env('APP_PASS');
const EXPECT_VERSION = env('EXPECT_VERSION');
const DISABLED = JSON.parse(env('DISABLED_TOOLS', '[]'));
const WITH_ELEMENTOR = env('WITH_ELEMENTOR', '0') === '1';

const MCP = `${SITE}/?rest_route=/mcp/elphmcp-server`;
const BASIC = 'Basic ' + Buffer.from(`${ADMIN_USER}:${APP_PASS}`).toString('base64');
const toolName = (ability) => ability.replace('/', '-');

// WordPress's fatal-error handler page, or PHP's own formatted message. Not a
// bare "fatal error": the Changelog screen quotes that phrase from past fixes.
// run.sh also scans debug.log, which catches fatals this misses.
const FATAL = /There has been a critical error on this website|<b>(?:Fatal|Parse) error<\/b>:/i;

let failures = 0;
const results = [];
async function check(name, fn) {
  try {
    const note = await fn();
    results.push(`ok   ${name}${note ? ` (${note})` : ''}`);
  } catch (e) {
    failures++;
    results.push(`FAIL ${name}\n     ${String(e.message).split('\n').join('\n     ')}`);
  }
}

let rpcId = 0;
let session = null;
async function rpc(method, params, { auth = BASIC, notify = false } = {}) {
  const headers = { 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream' };
  if (auth) headers.Authorization = auth;
  if (session) headers['Mcp-Session-Id'] = session;
  const body = { jsonrpc: '2.0', method };
  if (params !== undefined) body.params = params;
  if (!notify) body.id = ++rpcId;
  const res = await fetch(MCP, { method: 'POST', headers, body: JSON.stringify(body) });
  const sid = res.headers.get('mcp-session-id');
  if (sid) session = sid;
  const text = await res.text();
  let json = null;
  try { json = text ? JSON.parse(text) : null; } catch { /* not JSON */ }
  return { status: res.status, json, text };
}

function toolResult(r) {
  assert.equal(r.status, 200, `HTTP ${r.status}: ${r.text.slice(0, 300)}`);
  assert.ok(r.json && !r.json.error, `JSON-RPC error: ${r.text.slice(0, 300)}`);
  const result = r.json.result;
  assert.ok(!result.isError, `tool returned isError: ${JSON.stringify(result).slice(0, 300)}`);
  if (result.structuredContent) return result.structuredContent;
  const text = result.content?.find((c) => c.type === 'text')?.text ?? '';
  return JSON.parse(text);
}

// ---------------------------------------------------------------------------

await check('REST index answers 200 (the 0.5.0-adapter outage returned 500 here)', async () => {
  const res = await fetch(`${SITE}/?rest_route=/`);
  const text = await res.text();
  assert.equal(res.status, 200, `HTTP ${res.status}: ${text.slice(0, 300)}`);
  const json = JSON.parse(text);
  assert.ok(Array.isArray(json.namespaces), 'no namespaces in REST index');
  assert.ok(json.namespaces.includes('mcp'), `mcp namespace missing: ${json.namespaces.join(', ')}`);
});

await check('front page renders without a fatal', async () => {
  const res = await fetch(`${SITE}/`);
  const text = await res.text();
  assert.equal(res.status, 200, `HTTP ${res.status}`);
  assert.doesNotMatch(text, FATAL);
});

await check('wp-admin dashboard and every ELPHMCP admin screen load', async () => {
  // Cookie login, the way a browser does it.
  const jar = new Map();
  const keep = (res) => {
    for (const c of res.headers.getSetCookie()) {
      const [pair] = c.split(';');
      const i = pair.indexOf('=');
      jar.set(pair.slice(0, i), pair.slice(i + 1));
    }
  };
  const cookie = () => [...jar].map(([k, v]) => `${k}=${v}`).join('; ');
  jar.set('wordpress_test_cookie', 'WP%20Cookie%20check');
  const login = await fetch(`${SITE}/wp-login.php`, {
    method: 'POST',
    redirect: 'manual',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', Cookie: cookie() },
    body: new URLSearchParams({ log: ADMIN_USER, pwd: ADMIN_PASS, testcookie: '1', redirect_to: `${SITE}/wp-admin/` }),
  });
  keep(login);
  assert.equal(login.status, 302, `login answered ${login.status}`);
  assert.ok([...jar.keys()].some((k) => k.startsWith('wordpress_logged_in_')), 'no logged-in cookie');

  // Follow redirects (Elementor sends a fresh install to its welcome screen);
  // a lost session still fails below, on the wp-login page's missing menu.
  const get = async (path) => {
    const res = await fetch(`${SITE}${path}`, { headers: { Cookie: cookie() } });
    const text = await res.text();
    assert.equal(res.status, 200, `${path}: HTTP ${res.status}`);
    assert.doesNotMatch(text, FATAL, `${path}: fatal error page`);
    return text;
  };

  await get('/wp-admin/');
  // Collect our submenu pages from the admin menu so new tabs are covered too.
  // Read it on our own screen: Elementor's welcome screen hides the menu.
  const dash = await get('/wp-admin/admin.php?page=elphmcp');
  const pages = new Set(['elphmcp']);
  for (const m of dash.matchAll(/admin\.php\?page=(elphmcp[a-z0-9_-]*)/g)) pages.add(m[1]);
  assert.ok(pages.size > 1, 'ELPHMCP submenu not found in the admin menu');
  for (const page of pages) await get(`/wp-admin/admin.php?page=${page}`);
});

await check('MCP refuses an unauthenticated initialize', async () => {
  const r = await rpc('initialize', {
    protocolVersion: '2025-06-18', capabilities: {}, clientInfo: { name: 'elphmcp-smoke', version: '1' },
  }, { auth: null });
  assert.ok([401, 403].includes(r.status), `expected 401/403, got ${r.status}: ${r.text.slice(0, 200)}`);
  session = null;
});

let tools = [];
let toolDefs = [];
await check('MCP initialize + tools/list with an application password', async () => {
  const init = await rpc('initialize', {
    protocolVersion: '2025-06-18', capabilities: {}, clientInfo: { name: 'elphmcp-smoke', version: '1' },
  });
  assert.equal(init.status, 200, `initialize HTTP ${init.status}: ${init.text.slice(0, 300)}`);
  assert.ok(init.json?.result?.serverInfo, `no serverInfo: ${init.text.slice(0, 300)}`);
  assert.ok(session, 'no Mcp-Session-Id header');
  await rpc('notifications/initialized', undefined, { notify: true });

  let cursor;
  do {
    const r = await rpc('tools/list', cursor ? { cursor } : {});
    assert.equal(r.status, 200, `tools/list HTTP ${r.status}: ${r.text.slice(0, 300)}`);
    assert.ok(r.json?.result?.tools, `tools/list: ${r.text.slice(0, 300)}`);
    toolDefs.push(...r.json.result.tools);
    tools.push(...r.json.result.tools.map((t) => t.name));
    cursor = r.json.result.nextCursor;
  } while (cursor);
  assert.ok(tools.length >= 30, `only ${tools.length} tools listed`);
  assert.ok(tools.includes('elphmcp-list-plugins'), 'elphmcp-list-plugins missing');
});

await check('tools that ship disabled are seeded and absent from tools/list', async () => {
  assert.ok(DISABLED.includes('elphmcp/install-plugin'), `seed missing; option holds ${DISABLED.length} entries`);
  const leaked = DISABLED.map(toolName).filter((n) => tools.includes(n));
  assert.deepEqual(leaked, [], `disabled tools exposed: ${leaked.join(', ')}`);
});

await check('tools/call list-plugins reports the installed build', async () => {
  const data = toolResult(await rpc('tools/call', { name: 'elphmcp-list-plugins', arguments: { status: 'active' } }));
  const mine = data.plugins.find((p) => p.slug === 'elphmcp');
  assert.ok(mine, 'elphmcp not in active plugins');
  assert.equal(mine.version, EXPECT_VERSION);
  if (WITH_ELEMENTOR) assert.ok(data.plugins.some((p) => p.slug === 'elementor'), 'elementor not active');
});

await check('tools/call get-settings returns the site title', async () => {
  const data = toolResult(await rpc('tools/call', { name: 'elphmcp-get-settings', arguments: {} }));
  assert.ok(JSON.stringify(data).includes('ELPHMCP Smoke'), `unexpected: ${JSON.stringify(data).slice(0, 300)}`);
});

await check('every read-only tool that needs no arguments answers within its own output schema', async () => {
  // Calls them with {}. A tool may still refuse (nothing to read, a missing
  // integration); what must never happen is a result the Abilities API rejects
  // against the tool's own schema, an internal error, or a broken response.
  const candidates = toolDefs.filter((t) =>
    t.annotations?.readOnlyHint === true && !(t.inputSchema?.required?.length));
  assert.ok(candidates.length >= 10, `only ${candidates.length} read-only tools without arguments`);
  const broken = [];
  for (const t of candidates) {
    const r = await rpc('tools/call', { name: t.name, arguments: {} });
    const text = r.text;
    if (r.status !== 200 || !r.json) broken.push(`${t.name}: HTTP ${r.status} ${text.slice(0, 160)}`);
    else if (r.json.error) broken.push(`${t.name}: JSON-RPC ${JSON.stringify(r.json.error).slice(0, 160)}`);
    else if (/has invalid (output|input)|Internal error|Uncaught|critical error/i.test(text)) {
      broken.push(`${t.name}: ${(r.json.result?.content?.[0]?.text ?? text).slice(0, 200)}`);
    }
  }
  assert.deepEqual(broken, [], `\n${broken.join('\n')}`);
  return `${candidates.length} tools called`;
});

if (WITH_ELEMENTOR) {
  await check('Elementor tools register and answer', async () => {
    assert.ok(tools.includes('elphmcp-detect-elementor-version'), 'detect-elementor-version missing');
    const data = toolResult(await rpc('tools/call', { name: 'elphmcp-detect-elementor-version', arguments: {} }));
    assert.match(JSON.stringify(data), /4\.\d+\.\d+/);
  });
}

console.log(results.join('\n'));
console.log(failures ? `\n${failures} check(s) failed` : `\nall ${results.length} checks passed`);
process.exit(failures ? 1 : 0);
