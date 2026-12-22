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
