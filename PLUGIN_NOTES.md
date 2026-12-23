# mod_visuallearning (AI Visual Learning): plugin notes

## What it is
Narrated, illustrated lessons (pages, recap, check questions) played in a full-space player. Kept visually aligned with mod_contentcreator.

## Key files
- `templates/player.mustache`: player markup, including the contents panel (`.pb-toc`).
- `amd/src/player.js`: player logic. Build with Moodle's Grunt, see "Before every release" below.
- `styles.css`: must pass Moodle stylelint (`/tmp/sl/node_modules/.bin/stylelint --config <moodle>/.stylelintrc --config-basedir /tmp/sl --custom-syntax postcss-scss styles.css`). New CSS goes before the final `/* stylelint-enable declaration-no-important */`.

## Design rules (Jamie)
- Match Content Creator: 56px green header with icon actions, 56px green bottom bar, left contents menu, notes, square corners. Green is `#16a34a`.
- Contents panel top (1.18.4 to 1.18.7): grey `#f3f4f6` block, logo (from the theme's `img.ll-logo`) and ×, lesson title, white progress card with a 2px ring and "n of m pages listened"; number badges use 2px outlines.
- Same behaviour on Boost and Premium SaaS.

## Gotchas
- Theme `#page.drawers .main-inner` pads 32px; removing it on player pages needs `html body.path-mod-visuallearning #page.drawers #topofscroll.main-inner` with `!important` (a lower-specificity rule is silently ignored).
- Content must fill the full space between the two bars.
- CHANGELOG heading format is `## [x.y.z] - YYYY-MM-DD`.
- The theme (theme_lmslabs 1.9.14) hides the duplicate course-index icon and pads the page so the course index no longer covers section content on AI Course Format pages.

## Test
moodle.cbplugins.com: course id 10537, module cmid 1599 "Active Listening for Chefs" (`/mod/visuallearning/view.php?id=1599`). Open Contents, check the top block, the green, the console, and the section page `course/view.php?id=10537&section=1`.

## Release quirks
Release via the desk "Build from a pinned GitHub commit". Install the official ZIP on the test site, run the upgrade, purge caches.

## Before every release: Moodle's own checks
Build `amd/build` with Moodle's Grunt (Node 22, `npx grunt amd` from `mod/visuallearning/amd` inside a Moodle 5.3 checkout), not with `build.js`: Moodle Plugin CI rebuilds the files and fails with "File is stale" when they differ. JS lines stay under 132 characters. Wait for a green CI run before a Marketplace upload.
- Contents menu (1.19.0): `renderToc()` builds a topic heading (`.pb-toc-sec`), group labels (`.pb-toc-lab`) and rows (`.pb-toc-item`) with Font Awesome icons; styled on MDS tokens (Noto Sans, 14px, 4/8 spacing, 32px min row).

- 1.19.1: `Player.pinFrame()` (player.js) makes the root `position: fixed` between the site bar and the window bottom (top from nav/#page, left/width from #page-content), so header/bottom bar are flush on Boost and Premium SaaS; skipped under 768px and in fullscreen. `.is-pinned` CSS puts `.pb-controls` absolute at the bottom. Contents ring is 48px (viewBox 90, stroke 4).
- 1.19.3: ring strokes non-scaling 1px.
- 1.19.4: drawer-left margin rule (body:has(.drawer-left.show)) shifted pinned root 342px: pin sets margin 0 !important inline. Theme h3 rule is !important so contents title needs !important.
- 1.19.5: pinFrame starts beside an open .drawer-left (Premium overlays it); MutationObserver on drawers refits.

- 1.19.6: the contents panel (`.pb-toc.is-open`) pushes `.pb-stage` children right by 344px on desktop (not `.is-narrow`); key point cards are equal-height flex items (24px gaps) filling the picture's height; contents ring stroke is 2px (all other rings stay 1px). Menu locking follows `navmode` via `isUnlocked()`.
- 1.19.7: `fitCards()` measures the picture (svg scene / .is-shown / img) and sets --pb-pic-w/--pb-pic-h on `.pb-spread.is-aligned`: picture left-aligned, key points exactly as tall as the picture; page label stacked above title.

- 1.19.8: fitCards() must read the picture's layout size (computed width/height), never getBoundingClientRect, because the page-turn animation scales and shifts it. The figure is a centred grid, so is-aligned forces it to start-align. Background tabs pause animations: measure in a focused tab.
- 1.19.9: after adding is-aligned, fitCards() re-reads the picture size until stable, because the fixed row height can shrink the picture.

- 1.19.12: `.pb-card.is-waiting` has `transform: translateY(12px)` and the `pb-card-enter` keyframe ends there, so cards sat 12px low. In `.is-aligned` waiting/speaking have `transform:none` and use `pb-card-enter-aligned`. Measure with `getBoundingClientRect` after the 0.6s animation.
- 1.19.11: the legacy rule `.pb-spread:has(.pb-diagram.is-svgscene) > .pb-text {padding-bottom:54px}` (styles.css ~6604) made the cards 54px shorter than the picture once `.pb-text` was already picture height. Reset to 0 inside `.is-aligned`. Check: first card top = last card bottom span = svg top/bottom (heart lesson cmid 1608).
- 1.19.10: `fitCards()` measures the svg only and sets `--pb-bar-h` (diagram height minus svg height) so the figure is picture + play bar while the cards equal the picture. Before this the play bar was counted into the picture size and the svg shrank to 361px.

- 1.19.14: page counts are `VISUALLEARNING_PAGE_COUNTS` in lib.php (4, 8, 12, 16, 20, 24, 28, 30). Manual-add limit and the stale-import check in manage.php and classes/local/ai/requests.php are 30. Server side (lms-labs.com Replit) caps are 30 pages / 300 credits (10 per slide); the legacy pictureBookContract stays at 20. A recap group is 4 pages; a smaller last group is handled by `visuallearning_recap_number` and `pageGroups()` in player.js.
- Animated pictures: generated by the LMS Labs server (Replit repairs d518fb2dc, e6d5d3750). Test lesson cmid 1719 on moodle.cbplugins.com course 10537 shows them; each lesson costs test credits.
- 1.19.15: card hover never transforms (the old scale(1.015) on hover made scroll bars, because `.pb-text` is overflow-y:auto, and moved cards off the picture edges). `.pb-cards.is-staged` hides waiting cards until narrate() adds `is-speaking`; narrate waits CARD_LEAD_MS (550) so the card is in place as the voice starts. The global radius rule is 4px (circles list and bars stay as is). Play whole animation, scrub and Try it exist from the start, disabled until `diagram.narrated()` (called when the page is heard, or on render of a heard page).

- 1.19.17: `.pb-diagram.is-svgscene` width is `min(100cqw, (100cqh - 104px) * 1.4286)`. The bar under the picture is scrub 44 + buttons 42 + gaps, about 94px, so reserving 54px pushed Play/Try it under the bottom bar after narration. Check on a Try it page (test lesson 1720, page 4): button bottoms stay above `.pb-controls` top.
- 1.19.16: `.mod-visuallearning.is-pinned` uses `overflow: clip` (not hidden). The off-canvas `.pb-notes` drawer (translateX(105%)) widens scrollWidth, and with `hidden` the root could be scrolled sideways by focus/scrollIntoView (seen as scrollLeft 51 after "Continue from page 2" on lesson 1719, cutting off Contents and the title). Check: root `scrollLeft` is 0 after resuming a lesson.
- 23 Dec 2026: CI fixes without a release. player.js `narrate()` split into stageNarration/narrateClip/finishNarration (ESLint complexity limit 20, zero warnings allowed). `test_lessons_come_in_groups_of_four_up_to_thirty` updated: page counts are 4,8,12,16,20,24,28,30 since 1.19.x.

- 1.19.19: the picture (and its scrub bar, on an animated page) shrank a bit every time the Contents panel or Moodle's course index was opened/closed, and showed tiny in full screen. Root cause: `alignCards()`/`settleCards()` measured the picture in its natural (fractional-column, single full-height row) state and pinned BOTH `--pb-pic-w` and `--pb-pic-h` as fixed grid-track pixel values, with a 4-pass settle loop. Whenever the column's available width was temporarily narrowed (Contents panel open via `:has(.pb-toc.is-open)` margin, or the course-index drawer offset in `pinFrame()`), the natural-state measurement itself came out width-constrained, so the pinned height shrank too — and nothing ever re-measured from a wider state to grow it back, because every later `fitCards()` call started from the same already-shrunken pinned value. `fullscreenchange` also called `fitToViewport()` synchronously with no settle delay (unlike the Contents/drawer toggles, which already used a 350ms `setTimeout`), so a mid-transition measurement could get permanently pinned as a tiny box.
  - Fix: `.pb-spread.is-aligned` row height is now purely CSS (`grid-template-rows: auto minmax(0, 1fr)`), so it is always re-derived from the real available height, never from a past JS-pinned value. `alignCards()` now measures and pins ONLY the width, using a temporary oversized `--pb-pic-w: 8000px` placeholder column during measurement so the width read is never itself constrained by the column — the diagram/picture then sizes purely from the (CSS-correct) height via its container query. `settleCards()` (the old multi-pass convergence loop) is gone entirely; one measurement is enough now that height can't drift. Added a 350ms settle retry after `fullscreenchange`, matching the existing Contents/drawer pattern.
  - Check: open a lesson, toggle Contents and the course index open/closed a few times, then go full screen — the picture should look the same size as right after load each time, never progressively smaller. `--pb-pic-h` is removed from both CSS and JS; only `--pb-pic-w` and `--pb-bar-h` remain.
- 1.19.19: corner rounding bumped from 4px (1.19.15) to 10px — Jamie said 4px wasn't enough. Same global rule, header/bottom bars still forced square further down.
- 1.19.19: per-card headings. New nullable `concepttitle`/`actiontitle`/`outcometitle` char(255) columns on `visuallearning_pages` (upgrade savepoint 2026122301). AI-generated pages now get a short (`2-5` word) heading per card from `prompt_builder.php`/`approach/science.php`, parsed in `importer.php`, editable per-page in `classes/form/page_form.php` ("Card heading (optional)"), and shown by `book_data.php` (player) and `exporter.php` (markdown/docx), falling back to `approaches::card_label()`'s generic "Key point N" when a page has no stored heading (so existing/ungenerated lessons are unaffected until regenerated or hand-edited).
- 1.19.19: the AI writer's card-text rule changed from "exactly two sentences" to "at least two, never one, a third only if it truly earns its place" — `prompt_builder.php` and `approach/science.php` both updated; character cap (230, hard max 250) unchanged.
- 1.19.19 gotcha: a DIFFERENT Claude session released an unrelated "1.19.18: code check fixes" commit to `main` (`7d59846`) while this fix was being developed, independently claiming version `2026122300`/release `'1.19.18'`. Had to `git fetch --unshallow`, rebase onto it, and renumber this work to `2026122301`/`'1.19.19'` to avoid a collision, reordering the two CHANGELOG entries. **Before bumping the version number for any release, check the live feed and/or `git log origin/main` for a version someone else may have just claimed — don't assume the version you planned is still free.**
