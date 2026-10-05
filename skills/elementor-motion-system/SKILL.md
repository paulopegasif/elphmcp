---
name: elementor-motion-system
description: The GSAP + ScrollTrigger + Lenis motion layer installed site-wide on escolatecnica.institutoaria.com via Elementor Custom Code — how it picks up elements, the pinned-section recipe, and the four silent-failure traps that took eight iterations to find. Use when adding, debugging, or extending animations on any page, or when a new page needs the same premium scroll behaviour.
---

# Motion system — GSAP + ScrollTrigger + Lenis

Two Elementor Pro **Custom Code** snippets, active on every page:

| Snippet | id | Location | Contents |
|---|---|---|---|
| `Aria — Motion System (CSS)` | 1072 | `head` | hover states, header scroll state, focus rings, reduced-motion guard |
| `Aria — Motion System v8 (GSAP + Lenis)` | 1085 | `body_end` | the three libraries + the init script |

Libraries (jsDelivr, pinned): `gsap@3.12.5`, `gsap@3.12.5/ScrollTrigger`,
`lenis@1.1.14`. ~45 KB gzipped.

---

## 0. Editing a snippet — read this first

**Elementor Custom Code stores the code in the `_elementor_code` postmeta, not
in `post_content`.** `update-post` with a `content` field returns success, writes
`post_content`, and the site keeps serving the old script forever. Writing the
meta directly is refused (`Refusing to write protected meta key`).

The working flow is:

1. `add-code-snippet` with the new code → new snippet id
2. `update-post` the previous one to `status: "draft"` (rename it `[OBSOLETO]`)
3. **Verify the library loads exactly once** — two published snippets means GSAP
   is fetched twice and the animations fight each other:
   ```bash
   grep -c 'gsap@3.12.5/dist/gsap.min.js' page.html   # must be 1
   ```

Syntax-check before publishing — a thrown error inside the IIFE is swallowed by
the `try/catch` and looks exactly like "nothing happened":

```bash
sed -n '/<script id="aria-motion-js">/,/<\/script>/p' snippet.html | sed '1d;$d' > check.js
node --check check.js
```

---

## The two non-negotiable design rules

**1. Never hide content with CSS.** Every reveal uses `gsap.from()`, which sets
the start state itself. If the CDN fails or the script throws, nothing is hidden
and the page reads normally. Do not "optimise" this into a `.is-hidden` class —
that trades a broken animation for a blank page.

**2. Load the libraries synchronously at `body_end`.** The browser parses, blocks
on the scripts, runs `gsap.from()` (which applies the initial state immediately),
then paints — so there is no flash. LiteSpeed here has JS optimisation off
(`optm-js_defer=0`, `optm-js_comb`/`optm-js_min` empty). **If anyone turns JS
defer or combine on, the reveals will flash.**

---

## How elements get picked up

Structural, no per-element setup. For each top-level `.e-con.e-parent` under
`body > div.elementor`: descend through single-child containers, expand *layout*
containers into their children so grid cards stagger individually, and leave
*cards* intact so they reveal as one block. "Card" = non-transparent
`background-color`, a border, or a background image (via `getComputedStyle`).
Cards found inside a grid also get `.is-card`, which drives the CSS hover lift.

Section 0 gets a load-time timeline instead (breadcrumb → text column staggered →
photo scaling in).

After each reveal, `clearProps: 'transform,opacity,filter,willChange'` runs —
**required**, otherwise GSAP's inline transform outranks the CSS `:hover`
transform and cards stop lifting.

### There is deliberately no exit animation

An earlier version faded and blurred each section's content as it left
(`bottom 60%` → `bottom 5%`). It looked broken: the sections on these pages are
short and stacked, so the "exit" ran while the block was still the main thing on
screen — "O que dizem nossos alunos" rendered washed out as the focus of the
viewport. **Do not reintroduce a section-level exit fade on this layout.** The
depth-of-field effect belongs to the pinned section, where one item is genuinely
the subject.

---

## Opt-in hooks (CSS classes)

Add with `css_classes` on containers / `_css_classes` on widgets — the keys
differ and the wrong one fails silently (see `elementor-responsive-grids` §1).

| Class | Applied to | Effect |
|---|---|---|
| `js-parallax` | container with a background image | background-position 38%→62% on scroll |
| `js-timeline` | the timeline container | pinned focus sequence (below) |
| `js-modules` | container holding raw-HTML cards | hover lift for `> .elementor-widget > div` |
| `js-infra` | text-editor widget with an inline grid | hover lift for `> div > div` |

On page 7: `d3ca447` + `d7add6c` (parallax), `a2e0ad0` (timeline),
`a1a3854` (modules), `2b1f8c1` (infra).

---

## The pinned section recipe

This is the part that took the most iterations. All five points matter.

**1. Build the pin before every other trigger.** It sets the document's final
height; triggers created earlier end up with stale start/end values and you get
a huge blank gap where the pin-spacer sits.

**2. `start: 'top top'`, and no `anticipatePin`.** `anticipatePin: 1` exists to
avoid jitter but it pins *early* — the section sticks before its top edge reaches
the viewport, which reads as a jump. The spec here is "pin when the division
between the containers touches the top of the viewport", which is literally
`top top`. Verify: the trigger's `start` must equal the section's absolute
`offsetTop`.

**3. Compute the padding, never hardcode it.** A pinned section taller than the
viewport has its bottom clipped — on this page the CTA button disappeared. The
top padding must reserve the sticky header's height (otherwise the eyebrow sits
under the header), and only the bottom shrinks:

```js
var padTop = Math.max(headerH(), 40);      // header is 85px here
var padBottom = 90;
while (section.offsetHeight > window.innerHeight - 8 && padBottom > 16) padBottom -= 6;
if (section.offsetHeight > window.innerHeight - 8) { undoPad(); fallback(); return; }
```

Measure the real numbers in the live page before publishing, rather than guessing
a media-query gate — a fixed `min-height: 860px` gate plus a `header + 24` top
padding silently disabled the pin because the section came to 882px in an 878px
viewport. On this page the working combination is `padTop 85 / padBottom 30` →
864px.

**4. `gsap.set` + `.to()`, never `fromTo` inside the timeline.** `fromTo`
pre-renders its end state at creation time, so every step is born sharp and only
the ones already scrolled past look dimmed. Set the dim state once with
`gsap.set(steps, {...})`, then use `.to()` tweens.

**5. End the timeline with a resolution.** Entrances at positions `0..n-1` and
exits at `1..n-1` leave the last step focused and the other four stuck at
`opacity 0.16` — the pin releases in that state and the section scrolls away
looking greyed out. Add a final segment at position `n` that restores everything,
and size the scroll for it:

```js
tl.to(steps, { opacity:1, filter:'blur(0px)', y:0, willChange:'auto',
               duration:0.9, ease:'power2.out', stagger:0.06 }, n);
// end: '+=' + ((n + 1) * 40) + '%'
```

`willChange: 'auto'` in that tween avoids a compositing artefact when the element
leaves `position: fixed`.

### The connector line

A `::before` pseudo-element, so GSAP can't target it. CSS reads
`transform: scaleY(var(--line, 1))`; GSAP animates the custom property `--line`
on the widget. The `1` default keeps the line drawn if JS never runs.

### The trap that hides all of this

The generic section reveal **expands the timeline container into its five steps**
(it has no background, so it's classified as a grid) and its `onComplete`
`clearProps` wipes the dim state the pin had just set. Exclude them:

```js
if (section === pinnedSection && tlHost)
  t = t.filter(function(el){ return !tlHost.contains(el) && el !== tlHost; });
```

Below 901px there is no pin — just the scrubbed line draw.

---

## What's automatic, no markup needed

- **Lenis** — `duration: 1.05`, exponential ease, wheel only. Wired via
  `lenis.on('scroll', ScrollTrigger.update)` + `gsap.ticker` with
  `lagSmoothing(0)`. Lenis v1 scrolls `window` and applies no transform, so the
  sticky header and fixed footer CTA keep working.
- **Anchor interception** — same-host, same-path, has hash → `lenis.scrollTo`
  with a live header offset. Cross-page `/#contato` is left alone.
- **Reading progress bar**, **`html.is-scrolled`** past 60px, and a debounced
  `softRefresh()` (`ScrollTrigger.sort()` + `refresh()` + `lenis.resize()`) on
  load, resize, accordion clicks and `document.fonts.ready`.

---

## Guards to preserve

- `prefers-reduced-motion: reduce` → no Lenis, durations 0.01, no parallax or
  progress bar, `--line` forced to 1, CSS transitions killed.
- `elementor-editor-active` on body → bail out entirely.
- Everything in `try/catch` with `console.warn('[aria-motion]', err)`.

---

## Debugging checklist

```js
var st = ScrollTrigger.getAll().filter(function(t){ return t.pin; })[0];
({ lenis: document.documentElement.classList.contains('lenis'),
   gsapScripts: document.querySelectorAll('script[src*="gsap.min.js"]').length,  // must be 1
   triggers: ScrollTrigger.getAll().length,
   pinStart: st && Math.round(st.start), pinEnd: st && Math.round(st.end),
   cards: document.querySelectorAll('.is-card').length })
```

- Elements at `opacity: 0` **below the fold are expected** — that's the pending
  reveal. It's a bug only if something above the fold is stuck, or scrolling to
  it doesn't reveal it.
- To check the pin's release state, scroll to `st.end - 30` and read every step's
  computed `opacity` and `filter`. All must be `1` / `blur(0px)`.
- `js-*` counts of 0 while the class appears in `curl` output → you counted
  occurrences inside the snippets themselves. Anchor the grep to
  `elementor-element[^"]*<class>`.
- Nothing appears at all → check `cf-cache-status`; the edge holds pages 7 days.

---

## Extending to a new page

The baseline is structural and applies automatically. Only add the four opt-in
classes where the page has a parallax photo, a timeline, or raw-HTML card grids.
