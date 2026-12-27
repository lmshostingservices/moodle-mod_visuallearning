# Changelog

All notable changes to mod_visuallearning are documented here.

## 1.19.22 - 2026-12-27

- Fixed: a teacher's explicit "Remake…" on one item (an animation, a voice clip, an option
  picture, or a card picture) could silently do nothing and charge nothing, because the
  same guard that stops a bulk "Create missing" sweep from re-buying unchanged work was
  also blocking a direct remake request for content it judged unchanged. An explicit
  remake now always goes through, even when nothing about the content changed; a bulk
  sweep is unaffected and still never re-buys unchanged work, and the request is still
  correctly cancelled first if the page itself was edited after the remake was asked for
  (the quote is then stale, and a fresh one is needed). Covered by new automated tests.
  Nothing to do after upgrading.

## 1.19.21 - 2026-12-23

- Fixed: 1.19.20's camera fix only updated the SVG-2/SVG-3 tag-based animation system (`data-vl-camera-N`). The separate JSON animated-scene engine (`@camera` zoom/pan actions, used by pages like the circular diagrams in "How a Smoke Alarm Works") had no such rule at all, so a stage could still open already zoomed in and never pull back out. The scene writer is now told every stage starts at the full view, zooms in only for a genuinely small or crowded detail, and must zoom back out again inside that same stage before it ends. A new check also rejects any generated scene that leaves a stage's camera zoomed or panned away from the full view. This changes new animations only — existing lessons keep their stored scenes until regenerated. The LMS Labs server's own copy of this prompt (the shared/credit-based generation path) needs the same text change; this repo's fix covers BYOK generation only.
- Changed: more gap between a key-point card's numbered circle/label row and the sentence below it.
- Changed: key-point card text is noticeably larger by default, so a short sentence no longer sits with a lot of empty space in a tall card; the existing auto-shrink for longer text is unchanged.

## 1.19.20 - 2026-12-23

- Fixed: the AI scene writer was told to "zoom in to the part a card is about" as a default move on every stage, so almost every animated scene zoomed in somewhere even when the full picture already read fine, and a zoomed-in stage did not reliably pull back out before the next stage, losing the learner's sense of the whole picture. The camera now defaults to the full scene view on every stage, and only zooms in when a card is genuinely about one small, hard-to-read part (a tiny detail, a crowded label group); a stage that zooms in is always followed by a stage that pulls back out (or a different close-up), never left parked on the same crop. This changes new animations only — existing lessons keep their stored scenes until regenerated.

## 1.19.19 - 2026-12-23

- Fixed: the picture (and, on an animated page, its "Play animation at normal speed" row) could get smaller each time the Contents panel or Moodle's course index was opened and closed, and showed very small in full screen. The picture now always sizes from the full height available first, and the text cards fit themselves to that height, instead of the other way around.
- Changed: the 4px corner rounding added in 1.19.15 was too subtle; cards, buttons and slides now round at 10px (the header and bottom bars stay square).
- Changed: each of the three text cards now gets its own short heading that sums up what the card says, instead of always "Key point 1 / 2 / 3". Existing lessons keep the generic label until they are regenerated or a teacher adds a heading by hand.
- Changed: the page writer is now told every card needs at least two sentences, never exactly two, so a card that would have landed on one sentence gets a second instead of being accepted as is.

## 1.19.18 - 2026-12-23

- Tidied the player's narration code so it passes Moodle's own code checks, and brought the automated tests up to date with lessons of up to 30 pages. Nothing changes for teachers or learners, and there is nothing to do after upgrading.

## 1.19.17 - 2026-12-23

- Fixed: on animated pages the "Play animation at normal speed" and "Try it yourself" buttons could be cut off by the bottom bar once the page had been heard. The picture now leaves room for the scrub bar and both buttons, so they are always fully visible.

## 1.19.16 - 2026-12-23

- Fixed: after opening a lesson with "Continue from page 2", the whole player could sit a few pixels to the left, cutting off the Contents button and the page title. The player can no longer be pushed sideways by the hidden notes panel.

## 1.19.15 - 2026-12-23

- Changed: the three text cards no longer grow, lift or show scroll bars when the mouse is over them. Each card now floats up on its own just before its voice starts, the card being read rises a little higher, and the next card arrives as the previous one finishes.
- Changed: the 1, 2, 3 number tiles are circles, and the Listen button, cards, slides and activities have a tiny 4px rounding instead of perfectly square corners (the top and bottom bars stay square).
- Changed: Play the whole animation, the scrub bar and Try it show from the start on animated pages, greyed out until the page has been heard, and are ready at once on pages already heard.

## 1.19.14 - 2026-12-23

- Changed: a lesson can now have up to 30 pages (4, 8, 12, 16, 20, 24, 28 or 30), up from 12. Every four pages are still recapped and checked together; a 30-page lesson ends with a recap of two. The lesson price still follows the number of pages.

## 1.19.13 - 2026-12-22

- Deleting a lesson now also deletes the learners' private notes in it. The player script is rebuilt with Moodle's own tools so it passes Moodle's code checks. No lesson text, price or grade changes.

## 1.19.12 - 2026-12-22

- Animated scene lessons: waiting key-point cards no longer sit 12px low, so the first card's top and the last card's bottom line up exactly with the picture.

## 1.19.11 - 2026-12-22

- Animated scene lessons: the 3 key points now run the full height of the picture (an old 54px bottom padding left them short), so top and bottom edges line up.

## 1.19.10 - 2026-12-22

- Animated scene lessons: the picture is no longer shrunk by its play bar. The 3 key points are exactly as tall as the picture, the picture sits at the left edge with a 24px gap to the cards, and the play bar sits under it.

## 1.19.9 - 2026-12-22

- Fixed: the gap between the picture and the key points is now the same 24px as every other gap on the page (the picture no longer leaves a wide empty strip beside it).

## 1.19.8 - 2026-12-22

- Fixed: on Premium SaaS the picture is now flush with the page heading on the left, and the three key points match its top and bottom exactly. The picture size is read from its layout, so the page-turn animation no longer skews the match.

## [1.19.7] - 2026-12-22

- Page heading stacked (page number above title); the heading, picture, key points and Listen button share the same edges and 24px gaps.

## [1.19.6] - 2026-12-22

- The contents menu pushes the lesson across instead of covering it. The three key point cards now match the picture's top and bottom with even 24px gaps, and their right edge lines up with Listen. The contents progress ring is 2px and its label larger.

## [1.19.5] - 2026-12-22

- With the course index open, the lesson starts beside it instead of underneath, and follows it opening and closing.

## [1.19.4] - 2026-12-22

- The lesson frame sits flush under the site bar and fills the window when the course index is open (a drawer margin pushed it 342px right); the contents heading is 16px on every theme.

## [1.19.3] - 2026-12-22

- Progress ring and number-circle outlines are a true 1px.

## [1.19.2] - 2026-12-22

- Full screen fills the whole window with the bottom bar on its lower edge; the pinned player is the right width beside Moodle's course index; contents heading is 16px.

## [1.19.1] - 2026-12-22

- The player is pinned to the space the page gives it: the green header sits directly under the site bar with no gap, the green bottom bar sits on the bottom edge of the window, and there is nothing to scroll (Boost and Premium SaaS).
- Contents menu progress ring is 48px with compact text and a smaller heading.

## [1.19.0] - 2026-12-22

- Contents menu redesigned on the Moodle Design System scale: a topic sub-heading, then Slides, Recap and Activities groups, small Font Awesome icons, 14px rows, a clear marker for where you are.

## [1.18.8] - 2026-12-22

- Removed the gap above the green header; it no longer changes when the course index opens.

## [1.18.7] - 2026-12-22

- Contents panel top now matches Content Creator: logo and close, lesson title, and a progress card with a 2px ring, on a soft grey block.

## [1.18.6] - 2026-12-22

- Contents panel title aligned left next to the logo.

## [1.18.5] - 2026-12-22

- Contents panel shows the site logo in its head, as Content Creator does.

## [1.18.4] - 2026-12-22

- Contents panel head matches Content Creator: soft grey block with the lesson title; number outlines are 2px.

## [1.18.3] - 2026-12-22

- Nothing to do after upgrading. The white strip above the lesson header is gone, the contents numbers use the same green as the buttons, and the contents panel header matches AI Content Creator.

## [1.18.2] - 2026-12-22

Version 2026122208. **Progress and completion circles are round again.** Number badges, tick badges and the finish badge are circles; panels, bars, buttons and cards stay square. No lesson text, price or data changes.

## [1.18.1] - 2026-12-22

Version 2026122207. **Header never hidden by the course index.** The player now starts after Moodle's course index when it is open, so the Contents button and title are always visible. No lesson text, price or data changes.

## [1.18.0] - 2026-12-22

Version 2026122206. **Same player as AI Content Creator.** A 56px green header with the Contents button, title and icon
buttons for notes, sound, full screen and settings; a matching 56px green bottom bar with Back, audio and Next; a contents
menu that slides in from the left (built for up to 60 slides); a private notes panel (one note per page, saved to your own
account, never shown to others); narration speed in settings. New table `visuallearning_notes` (added on upgrade, covered by
privacy export and delete). No lesson text, price or grade changes.

## [1.17.4] - 2026-12-22

Version 2026122205. **Square shapes.** Every round button, badge and ring in the player is now square, matching Content Creator. No lesson text, price or data changes.

## [1.17.3] - 2026-12-22

Version 2026122204. **No gap around the player.** The side padding that the theme added around the player is removed, so
the green banner sits flush against the course index. No lesson text, price or data changes.

## [1.17.2] - 2026-12-22

Version 2026122203. **The player fills the whole space.** The top bar now uses the same bright green as the course
index, and the page padding around the player is gone, so there is no gap between the course index and the banner.
No lesson text, price or data changes.

## [1.17.1] - 2026-12-22

Version 2026122202. **Square corners everywhere.** Cover image, cards, chips, buttons, lesson parts and tags are now
square to match the new top bar. No lesson text, price or data changes.

## [1.17.0] - 2026-12-22

Version 2026122201. **Full-size player with a matching top bar.** The lesson now fills the whole space with no outer
border or frame. The top bar is a solid, square bar like AI Content Creator's: page label above the lesson title,
the progress bar with "x of N pages listened", the sound button and the Contents button, all at least 40px tall and
spaced so they sit cleanly under the theme's own top bar. All corners are square. No lesson text, price or data changes.

## [1.16.0] - 2026-12-14

Version 2026121400. **Motion Explainer**: a new way to show each page, as a short animated infographic in the style of
explainer videos. Upgrade step 2026121400 adds three fields; settings and data are kept.

### Motion Explainer (new)
- A third choice under Animation, beside Still pictures and Animated diagrams. While each card is read, one beat plays
  on a 16:9 stage beside the three cards: a number that counts up, people who change sides, a balance that tips, a road
  map, an iceberg, a decision tree and 61 parts in all (words, people, numbers, compare, process, structure).
- Made for general topics where a diagram has nothing physical to draw: how the economy works, teamwork, leadership,
  communication, projects, compliance.
- The page writer adds three beats to each page in the same request, so Motion Explainer costs nothing extra. The beats
  are plain JSON checked against an allowlist (`classes/local/explainer.php`); the AI writes no drawing and no code, and
  the player escapes every word again before drawing it.
- A page without written beats (an earlier lesson, or a writer that does not yet know the mode) gets plain beats made
  from its own title and cards, so the stage is never empty. Teachers can edit each page's beats as JSON.
- Accent colour: this Moodle site's own primary colour by default, a preset, or any colour the teacher chooses. A colour
  too light to read on white is darkened, and text on it is white or ink, whichever reads.
- Stage: White (default), Soft blue, Mist or Night.
- Styled to the Moodle Design System (Noto Sans, MDS colours, Font Awesome 6.7.2 icons); respects reduced motion.

### For LMS Labs
- The writer brief asks for beats only when LMS Labs lists `explainer` in `draftPictureModes` (or the site's own AI
  writes the pages). Until then lessons are written as usual and every page is drawn from its cards.
- New files: `schema/explainer-parts.txt` (the parts and their fields) and `schema/explainer-icons.json` (icon keys).

## [1.15.0] - 2026-12-08

Version 2026120900. Every Try it type now makes the scene react: **Do the steps** is new, and **Tap to find** reacts to
each find. Upgrade step 2026120900 (no new fields).

### Do the steps (new Try it type)
- Learners carry out a procedure on the scene itself, tapping the thing that does each step: the stop button, the
  isolator, the lock; an ear to listen, a speech bubble to say sorry, the new kettle.
- The next step plays its part of the scene. A step tapped too soon plays its real consequence for a moment (the
  customer pushes back, the switch arcs, the tester reads live) with an amber message saying why; nothing is lost.
- Done steps fill a strip with the card that taught each one ("Card 1", "Card 2"...), so the link to the narrated cards
  is plain. Nothing on screen gives the order away in advance.
- Scene contract: `{"steps": {"prompt", "done", "items": [{id, label, card, say, early}]}}` (2-5 steps, in order),
  targets tagged `data-vl-step="id"`; values `steps`, `early` and each step id drive `data-vl-when`.
- Animation type offers it in place of the retired Put in order. Lessons that allowed Put in order now allow Do the
  steps; new lessons allow every type.
- Teacher check lists each step with its card, its "right" message and its "too soon" message.

### Tap to find reacts
- Each target's own id becomes 1 when found, so the scene can show what is really there (the link's real address, the
  malware warning on the attachment). The brief asks for it, and for clear space around each target.

### Examples
- `svg2-complaint-steps.svg` and `svg2-lockout-steps.svg` (were the put-in-order scenes); `svg2-phishing-find.svg` reacts
  to each find.

## [1.14.1] - 2026-12-08

Version 2026120801. A tidier Try it, and "Put in order" retired. No database changes.

### Try it layout
- **One row under the picture while Try it is open:** only "Back to the animation". The scrub bar and "Play animation at
  normal speed" (which do nothing during Try it) are hidden, and the scrub bar has its own row otherwise.
- **The magnifier steps aside** while Try it is open, so it never sits on the panel's corner.
- **A smaller panel:** at most 40% of the picture for every type, so the scene stays in view.
- **Switch rows** keep the switch close to its name.
- **Tap to find rings** are lighter (3px) and sit 5px off the shape, so they no longer cover nearby text.
- **Messages** wrap without leaving one word alone on the last line.

### Put in order retired
- Sorting word chips over a picture is an ordering question, not something only an animation can do. It is no longer
  offered in Animation type, asked of the AI, or shown to learners; pages that had it play as watch only. "Do the
  steps", where learners carry out the procedure on the scene itself, replaces it in 1.15.0.

## [1.14.0] - 2026-12-08

Version 2026120800. Animated pages get four hands-on Try it types, chosen by the teacher. Two new database fields (one
lesson setting, two progress fields); upgrade step 2026120800.

### Animation type (new lesson setting)
- **Animation type** in the lesson form: watching the narrated animation is always on; teachers tick which hands-on Try it
  types the AI may use: **Sliders**, **On/off switches**, **Tap to find**, **Put in order** (all ticked by default; untick
  them all for watch-only lessons). The AI adds one only where a page has something real to change, find or order, never
  on every page. Unticking a type also hides it on pages that already have it. Field `animationtypes`, kept by backup.

### Try it types (scene contract, still no code from the AI)
- **On/off switches:** `{"id","type":"switch","label","off","on"}` controls (0 or 1), alongside sliders (at most two).
- **Tap to find:** shapes tagged `data-vl-find="id"`, with a prompt, a done message and one sentence per target (1-5).
  Found shapes get a ring and a running count; the value `found` can drive the scene and rules.
- **Put in order:** 3-5 steps, shown mixed up (never already right); learners tap two to swap or use the arrows, then
  check. Steps in place glow; the value `order` (steps right from the first) can build the scene step by step.
- The sanitiser rebuilds each kind from its allowed fields only. `schema/svg-animation-system.md` documents all three, and
  the scene brief's TRY IT line names only the ticked types.
- The panel is compact and stays inside the page picture, over the bottom of the scene (put in order may use up to half);
  on a small scene (a phone) it sits under the scene instead. The three cards never move.

### Teacher check and reports
- **Teacher check:** each animated page lists its Try it: every slider range, switch, target, step and every message
  learners are shown, with its tone. **Take Try it off this page** removes it and keeps the animation exactly as it was.
- **Listening report:** a Try it column (opened / worked through per learner, and per page for one learner). Worked
  through means two different outcomes seen, all targets found, or the steps put in the right order. It never counts
  towards grades or completion. New `track_page` actions `tryopen` and `trydone`; privacy API covers both fields.

### Moodle Design System
- Every Try it control is an MDS component with the premium finish: the Try it and "Play animation at normal speed"
  buttons are MDS buttons (outline-primary / secondary, Font Awesome icons), Check is an MDS primary button, the step
  arrows are MDS ghost icon buttons, switches use the MDS Switch anatomy on a real checkbox (the label never changes;
  the state shows beside it), counters, values and step numbers are MDS badges, and outcome messages are MDS alerts.
- MDS spacing, radius, type and focus tokens throughout, and three declared control heights (32 / 42 / 48px).
  Measured in the real player at desktop and phone sizes: every control is 32 or 42px, every row is centred within
  1px, nothing clickable is under 32px, and no panel scrolls.

### Fixed
- An svg-2/3 camera zoom could leave a title condensed for good: the label fitter no longer squeezes a free-standing label
  while the camera is zoomed in.

### Examples
- `examples/svg2-solar-watch.svg` (watch only), `svg2-ohms-law-slider.svg`, `svg2-isolator-switch.svg`,
  `svg2-phishing-find.svg`, `svg2-complaint-order.svg`, plus `svg2-noise-slider.svg`, `svg2-workshop-hazards-find.svg` and
  `svg2-lockout-order.svg`.

## [1.13.0] - 2026-12-02

Version 2026120200. Animations become measured, real-speed, realistic, audible and Moodle Design System throughout.
No database change; one new site setting.

### Reference-first people (measured, not guessed)
- **Measured people (`mod_visuallearning/svgmeasured`):** a person doing a sport or technique is drawn from a motion
  measured from reference images: a pose model reads 19 body points from 5 to 10 photos per stage and the median is
  kept. The new 2.5D figure turns its hips, chest and head, plants its feet and is drawn in the flat house style. The
  first measured set is golf: `golf-strike`, `golf-chip`, `golf-putt`, `golf-address` and `golf-swing`
  (`<g data-vl-actor="golfer" data-vl-motion-N="golf-strike" data-vl-motion-at-N="0.3">`).
- **Complexity limit:** motions have tiers (1 objects, 2 simple person actions, 3 complex full-body motion). Tier 3
  (a full golf swing) is swapped for its simple version unless the new site setting **Allow complex motion in
  animations** is on and the lesson is set to detailed animations (off by default). The sanitiser also keeps every
  scene to two people, two poses a stage, known motions and known sounds.

### Real speed, real physics
- **Real-speed motion:** `data-vl-secs="a b"` times anything in real seconds from the start of its stage, so a ball
  flies at the same speed however long the narration is. Measured motions always play at real speed.
- **Paths:** `data-vl-along-N` moves an element along a path (a ball's flight or roll) with `data-vl-ease`
  (`out` for a struck ball that slows down) and `data-vl-drop` (into a cup or drain).
- **Realism rules in the scene prompt:** contact at the measured contact time, the struck thing leaves faster than
  the thing that hit it and then only slows, the next action waits for the last to finish, everything a card
  describes happens inside its stage, and a ball drops in only at a slow roll.

### Sound effects inside animations
- **`data-vl-sfx-N="strike@0.86s land@1.9s cup@3.1s"`** plays effects at exact moments of a stage, only while it plays
  (never when scrubbed). New effects, made live with Web Audio (no files, no ElevenLabs): strike, chip, putt, land,
  roll, cup and cheer, alongside pop, swoosh, chime, clack and sparkle. The lesson's sound switch mutes them.

### Moodle Design System everywhere
- Scene labels, cards, pills, tags, legends and panels follow MDS tokens: Noto Sans (bundled as "VL Sans" so SCORM
  and offline packages look the same), MDS colours, radii and a 12px minimum, with WCAG AA contrast required.
- Every plugin button now uses the MDS Button classes (`mds-btn`), the export link uses MDS Link, and the stylesheet's
  remaining raw colours and radii were moved to MDS tokens (with MDS fallbacks).
- Plus Jakarta Sans is replaced by Noto Sans (SIL OFL 1.1).

### Quality gates (LMS Labs server)
- Scenes are measured before they are shown or charged: contrast against the real pixels behind each text, padding
  and fit, collisions and clipping, type size on desktop and mobile, MDS conformance, the motion gate (bones,
  planted feet, ground contact, frame jumps), the realism gate (contact, speed ratio, deceleration, order, fit) and
  the sound gate (peak, loudness against the voice, length, sync within one frame). See
  `docs/LMSLABS_ANIMATIONS.md` and the 1.13.0 handover.

### Found by building the PGA golf sample on the real player
- Something a scene shows later now always becomes visible, even if the scene also set opacity="0" on it (that kept it hidden for good). The realism check now fails a shot whose ball is not visible, instead of measuring a hidden one.

### Found by reviewing every question style in the real player
- A pick question with text answers is labelled "Pick the answer" (it said "Pick the picture").
- Pick the picture: the right or wrong panel now sits under the four picture cards instead of squeezing them into a narrow column.

### Found and fixed by testing 10 scenes in the real player
- Short strokes now accelerate into contact like a pendulum (they used to slow almost to a stop at the ball) and use
  a real tempo (backstroke about twice the forward stroke) with a backswing sized to the shot.
- "Replay complete animation" gives real-time scenes full 4-second stages (it used 3.2 s, cutting off late events).
- The label fitter never shrinks scene text below 12px.
- Eyebrows use #495057: #6a737b fails AA contrast on tinted plates.
- The svg-3 wet-floor example uses MDS label styles.

### Tests
- `tests/svgmeasured.test.cjs`: the motion gate for every measured motion, contact timing and the complexity
  fallback, and the club at full speed at contact (8 tests).

## [1.12.0] - 2026-12-01

Version 2026120100. Animated scenes get a cast: real-looking people, library equipment and effects (contract svg-3).
No database change.

### Animated scenes: svg-3
- **People drawn by the player, not the AI:** Claude no longer draws people, hands or faces (they looked wrong). It
  places an empty `data-vl-actor` with a role (worker, miner, electrician, nurse, doctor, paramedic, chef, office,
  teacher, student, scientist, welder, beekeeper, cleaner, farmer, retail, person) and the player draws a rigged,
  consistently proportioned figure in the right uniform and PPE, with six skin tones and nine hair styles (hijab
  included).
- **Poses and moves timed to the narration:** 25 poses (point, carry, lift, bend, kneel, cpr, climb, weld, slip, fall,
  hurt ...) and moving poses (walk, run, scrub, compress, nod, gesture). People walk between places with their feet on
  the ground, carry on holding what they hold while they walk, point at what each card names and change face (happy,
  talk, focus, worried, alarmed, pain). Every frame is still worked out from (stage, progress), so scrubbing, pausing
  and replays stay exact.
- **Held props:** clipboard, phone, tablet, spanner, torch, cup, box, hose, pen, welding torch, smoker, frame, mop.
- **Library objects with moving parts:** when LMS Labs draws the scene, equipment comes from its shared asset library
  (`data-vl-asset`), already drawn and checked, with named parts the scene moves from 0 to 1 (`data-vl-set-N`):
  forks rise, a tray tips about its hinge, a lid opens, a clock's hands turn. A part can also pulse (`chest:~1`), in
  step with CPR compressions.
- **Effects:** sparks, smoke, steam, drips, fire, and flowing dashes along a path (`data-vl-fx`).
- **Smaller, cheaper scenes:** the AI writes a few kilobytes of placement instead of drawing every shape.
- The plugin asks for svg-3 only when LMS Labs lists it in `animations.contracts`; until then it keeps svg-2 or
  svg-1. Sites on "Bring your own AI" get svg-3 with people and effects, but no library (`LIBRARY: none`): their AI
  still draws objects itself. Existing scenes are unchanged; Remake gives a page the new style.
- The AI still writes no code. The cast's shapes are made by the plugin's own module; looks and props accept only known
  names and `#hex` colours. The sanitiser is unchanged and keeps every `data-vl-*` tag.
- New example scene: `examples/svg3-wet-floor.svg` (a slip on an unmarked spill, then the sign and the clean-up).
- New module `mod_visuallearning/svgactors`; `svgmotion` builds the cast and moves it with the rest of the motion layer.
- Tests: `tests/svgactors.test.cjs` (poses, grounding, looks, effects).

## [1.11.0] - 2026-11-29

Version 2026112900. Animated scenes get explainer-video motion (contract svg-2). No database change.

### Animated scenes: svg-2
- **Camera moves:** each card can zoom in on the part it is about and pull back out for the next card, gliding in
  time with the voice.
- **Lines that draw themselves:** outlines, arrows, graph lines and bars draw on as the narration names them.
- **A guide character:** one friendly mascot per lesson enters, points at what each card names and reacts with its
  face (calm, thinking, worried, wow). It never covers what is taught.
- **Counters and sequences:** numbers count up (or double, for growth) and groups build up while a card is read.
- **Timed exactly to the narration:** every svg-2 movement is worked out from the card's own clip length, so it pauses,
  resumes and lands on its final frame with the voice. The three cards, their text and the narration are unchanged.
- **Try it yourself:** where the concept has a number learners can change (temperature, time, voltage, load...),
  sliders appear under the scene once the page has been heard. The scene, the guide's face and a short outcome
  message respond as the learner moves them.
- **Scrub bar:** once the page has been heard, learners can drag through the whole animation or tap a card to replay
  its stage.
- The AI writes no code: Claude only tags shapes with data-vl-* attributes and the player moves them. The sanitiser
  still removes every script and handler, and rebuilds the try-it definition from its allowed fields.
- The plugin asks LMS Labs for svg-2 only when LMS Labs lists it in `animations.contracts`; until then new scenes stay
  svg-1. Sites on "Bring your own AI" get svg-2 straight away. Existing scenes are unchanged; Remake gives a page the
  new style.
- New example scene: `examples/svg2-macronutrients.svg` (carbohydrate, protein and fat, with a try-it step).
- New module `mod_visuallearning/svgmotion`; `svgscene` drives it from the narration hooks the player already calls.


### Fixed
- AI Course Builder: a lesson could be reported as built with no narration at all, when the order for its voice
  clips failed to go out (for example while the service was busy); nothing was charged, but learners got a silent
  lesson. The builder now orders any missing narration and pictures again and waits for them, for up to half an
  hour, before it reports the lesson as built.

## [1.10.0] - 2026-11-28

Version 2026112800. Brings together "Bring your own AI" (merged to main on 26 November as 2026112600) with Moodle 5.3
learning outcomes, the Moodle Design System look and responsible AI (EU AI Act). The new upgrade step 2026112800 adds
any database field a 2026112600 site is missing, so both routes upgrade safely.

### Bring your own AI
- With an LMS Labs "Bring your own AI" licence (set up in AI Grader Central Config 1.1.0 or later), lessons,
  pictures, animated scenes and narration can run on the site's own AI (Moodle AI or the site's own Anthropic,
  OpenAI, Google or ElevenLabs key) instead of LMS Labs credits. Each kind is chosen separately: text (pages and
  animated scenes), pictures and voice.
- Work on the site's own AI runs inside this Moodle site, straight to the provider, and costs no credits. It uses
  the LMS Labs service's own logic, ported to PHP: the same writer brief word for word, the same checks of every
  written lesson (with one repair try that names the failing fields), the same SVG and MP3 checks and the same
  answers. It was compared with the service code on more than 60,000 randomised requests and AI answers.
- No LMS Labs Site ID, API key or activation is needed for work on the site's own AI.
- When pages are written on the site's own AI but pictures or voice stay on credits, the pages are written here
  and then bought as imported slides, so each slide's first picture and narration stay included in its price.
- Card pictures 2 and 3 edit the card before, which needs an own OpenAI image key (Moodle AI and DALL-E only draw
  new pictures); without one, card lessons show one picture per page. Lessons written on the site's own AI use the
  classic animated diagrams instead of illustrated scenes, which are composed only at LMS Labs.
- Other voices than Google's: OpenAI voices get the closest match to the chosen Chirp 3 HD voice; ElevenLabs uses
  the voice chosen in Central Config.
- The price page and the activity form show "Your own AI" and no credits for this work; a failure on the site's own
  AI is shown as failed (never as an unknown charge) and can be asked for again.

### Added: responsible AI (EU AI Act)
- Every picture, voice clip and animated diagram is marked as AI-generated in a machine-readable way when it is saved:
  IPTC digital source type `trainedAlgorithmicMedia` with provenance, as XMP in PNG, JPEG and WebP, an ID3 tag in MP3
  and RDF metadata in SVG (Article 50(2)). Markings already in a file, such as a signed C2PA manifest, are kept.
- Learners see a "Made with AI" note on the opening page: which parts AI made, the teacher who checked the lesson and
  when, and to tell their teacher if something looks wrong.
- Teacher check on the Ready step: the teacher marks the lesson as checked; it is cleared whenever AI writes new pages.
  Learning outcomes are only rated after the check.
- "Using AI responsibly" panel for teachers (AI literacy, Article 4).
- Download all content adds ai-provenance.json.
- New site settings under Responsible AI (EU AI Act): Pause AI generation, Mark AI media (on), Tell learners about AI
  (on) and Teacher check before learners (off).
- Privacy API declares, exports and removes the teacher who checked a lesson.
- docs/eu-ai-act.md: classification, dates, provider and deployer duties, feature matrix and instructions for use.
- Database: reviewedby and timereviewed on the activity (upgrade step 2026112600).

### Moodle 5.3 learning outcomes
- AI Visual Learning now supports Moodle learning outcomes. The Learning outcomes section appears on the activity's
  settings (it was switched off before), and its links show on Moodle 5.3's course Learning outcomes page.
  Scale-less outcomes (Moodle 5.3) and scaled outcomes (every version) both work.
- The lesson is written to the ticked outcomes. They travel in the lesson inputs (so LMS Labs AI and the ChatGPT prompt
  both see them), and the writer tags every page with the codes of the outcomes it teaches. Unknown codes are dropped.
- Check your pages shows outcome coverage: each outcome with the pages that teach it, and a warning (never a block) for
  any outcome not taught yet. Each page shows its outcome tags; teachers can change them on the page editor.
- Show learning outcomes (on by default): the lesson's opening page lists them for learners.
- Rate learning outcomes (off by default): scaled outcomes are rated from the check questions once every question on
  the outcome's pages is right. All right first time gives the top of the scale. A teacher's rating is never changed,
  and each outcome is rated once.
- Download all content adds outcomes/mapping.csv (outcome, pages, check questions: evidence for auditors) and
  outcomes/learning-outcomes-import.csv (Moodle's own import format).
- Backup and restore keep page tags, pointing at the restored outcomes.
- Database: showoutcomes and outcomerating on the activity, outcomes on pages (upgrade step 2026112400).

### Moodle Design System look
- The plugin's colours now come from the Moodle Design System tokens: Moodle blue instead of indigo, MDS neutrals and
  feedback colours, and MDS radii (8px controls, 12px cards, 16px panels). On Moodle 5.3 it follows the site's brand
  colour and Boost dark mode; earlier versions get MDS's own values.
- Premium finish on top: MDS button shapes with a crisp edge and highlight, hairline borders, soft layered shadows,
  a visible focus halo and 150 ms transitions (none when reduced motion is set).
- Idea, action and outcome cards keep their colour coding (blue, teal, orange), mixed so they stay readable in dark mode.
- Animated diagrams, scenes and full-screen viewers keep their own colours.

### Tests
- New outcomes_test (8 tests). Fixed a backup test that depended on database row order.
- Full suite on Moodle 5.3.1+ (PHP 8.3, PostgreSQL 16): 127 tests, 1,248 assertions.

## [1.9.4] - 2026-11-14

- Every card is now written as exactly two sentences. The writer brief (LMS Labs AI and the ChatGPT prompt file)
  asked for "1-2 sentences", and its example pages had one-sentence cards, so most cards came back as a single
  sentence. The brief now asks for exactly two (never one, never three), with the second adding a reason, detail or
  example, still within the 230-character limit per card. Both example pages (story and science approaches) now show
  two-sentence cards, and the card help text says "2 short sentences".
- New test: the writer brief asks for exactly two sentences and no longer says "1-2 sentences".
- Applies to lessons written from now on. Existing cards are not changed. No database or server route changes.

## [1.9.3] - 2026-11-13

- "Make it with Claude" prompt for "Use my own HTML" now asks for:
  - everything built into the one file, with no libraries, fonts or images loaded from other websites (charts in plain
    SVG or canvas), so the file keeps working with nothing outside it to break;
  - accessibility: WCAG 2.2 AA contrast, no meaning by colour alone, full keyboard use with visible focus, real
    buttons, a role="img" summary label and an aria-live region for changing numbers;
  - mobile: fits any screen from a phone held upright, with 44 px tap targets;
  - reduced motion from the browser setting as well as the lesson's message.
- Language string change only. No database or code changes.

## [1.9.2] - 2026-11-09

- Built on 1.8.14 (AI Course Builder adapter): adds the "Use my own HTML" feature from 1.9.0 and 1.9.1, which that
  release did not include. Sites on 1.9.1 or 1.8.14 both upgrade to this version. No change to Course Builder.
- Release review: the three places that handle a teacher's own HTML carry their reviewed justification inline (the
  raw form field, the sandboxed file response and the opaque-origin message).

## [1.9.0] - 2026-11-09

- New: teachers can show their own HTML in place of any page picture, for example an animated chart, numbers that
  count up or a drill-down made in Claude. On Pictures and voice, open Remake on a page and choose "Use my own HTML…",
  then upload the .html file or paste it, add a description for screen readers, and preview it.
- The HTML runs in a sandboxed frame with an origin of its own, and the file is served with a Content-Security-Policy
  sandbox header, so its scripts cannot reach Moodle, the learner's session or the page around it, even when the file
  is opened directly. Learners can click and tap inside it, and the magnifier opens it full screen.
- While the voiceover reads each key point, the player sends the HTML a message (vl:card with the card number and the
  clip length, vl:finish, vl:pause, vl:reset, plus reducedMotion), so the HTML can count up or highlight in time with
  the voice. HTML that ignores the messages plays as it was made. The preview has buttons that send the same messages.
- A ready-made prompt for Claude on the same screen holds the page's key points and the message protocol.
- The page picture is kept: the recap, the cover, pick-the-picture questions and the Word export still use it, and it
  comes back when the HTML is removed. "Download all content" adds the HTML files (custom-html/), and backup and restore
  include them.
- New capability mod/visuallearning:addcustomhtml (editing teachers and managers) and a site setting, "Teachers can use
  their own HTML", on by default. When it is off, pages show their pictures again and the HTML is kept.

## [1.8.14] - 2026-11-09
- Run the native access check before quoting Course Builder lesson generation on sites that have not yet checked free access.

## [1.8.13] - 2026-11-07
- Load the module library before estimating page counts from scheduled Course Builder tasks.

## [1.8.12] - 2026-11-07
- Fix Course Builder estimates and saved-page status handling so the quoted page count matches the generated lesson and completed native saves settle the job.

## [1.8.11] - 2026-11-07
- Add the native Course Builder adapter using Visual Learning's existing estimate, quote, confirmation, status, and page-storage flow.
- Make estimate and generation use the same page-count rule, preserving the teacher-approved price for the content the adapter will create.
- Derive a stable RFC-4122 UUID idempotency key for the LMS Labs bundle draft endpoint.
- Persist the activity update in a short transaction, reuse a stable idempotency key, and avoid a second commit after the paid request is queued.

## [1.8.5] - 2026-11-05
- Complete the AI Course Builder adapter: quote and confirm generated lessons through Visual Learning's existing v2 request queue, poll its durable request record, and verify its native page importer saved the completed result.
- Use stable idempotency for Course Builder draft requests and do not automatically start a second paid generation after a failed or uncertain request.

## [1.8.4] - 2026-11-05
- Add the AI Course Builder generator adapter; shared lesson levels and outcomes map to the plugin's existing learner-level and objectives fields.

## [1.8.3] - 2026-10-23

- Fixed: labels in animated scenes ran past their cards, pills and legends ("Oxygen-poor blood" overflowing its
  legend). The player now fits every label in its card when the scene is shown: it widens the card where there is
  room (or moves a legend at the edge inwards), keeps 12-14px of padding, and only then makes the text a little
  smaller. The scene brief also gives exact widths for legends and asks for every card to be sized from its text.
- Page slides: the page number, title and Listen button are now one row across the top, so the three cards have the
  full height of the picture beside them. When cards would still run below the picture, their type and spacing
  tighten a little.
- Zoom: every page picture, animated scene, recap picture and question picture opens full screen with a click (or the
  magnifier button). Zoom in up to 400% with the buttons, the mouse wheel or a double click, and drag to move around.
  Esc closes it.
- Build the lesson: while LMS Labs works, step 3 now updates itself in place every 10 seconds (no more spinning until
  the page is refreshed by hand), and loads the finished page once everything has arrived.
- The Contents and sound buttons keep their dark text in themes that colour all buttons.
- Settings: with animation on, a note explains that the picture style is the style of the still pictures (cover,
  recap, question pictures), and the lesson summary shows "Still pictures: ...".

## [1.8.2] - 2026-10-23

- Fixed: lessons with "pick the picture" questions shown as text cards always failed to write. The writer was told
  to leave the option picture prompts empty, which LMS Labs' delivery check rejects. It now writes a short
  description, which is not used.
- Fixed: notes pasted from PowerPoint, Word or a PDF made LMS Labs refuse the whole lesson. Soft line breaks and page
  breaks are now sent as normal line breaks, and other invisible control characters are removed.
- The writer is told to keep each card to 230 characters, and to never use the characters < or >. LMS Labs rejects a
  whole lesson for one card over 250 characters or one of those characters.

## [1.8.1] - 2026-10-23

- **One click makes the whole lesson.** The teacher fills in a short form and presses "Create my lesson": Claude
  writes the pages, then the pictures, animated diagrams and narration are made automatically, within the price
  approved on one confirmation screen. A new lesson opens straight on this step.
- **Visual settings.** Who it is for, teaching style, picture style, animation and callouts are clickable cards. The
  picture-style cards show the same heart in each style (made with GPT Image), and the animated card beats.
- **"What to teach" stays short** (the topic and key points, with a grey example), and a separate box, **"Your notes,
  documents and instructions"**, takes up to 50,000 characters pasted from notes, a unit outline, a procedure, a PDF,
  Word document or PowerPoint. The writer uses it as a source of facts with its line breaks kept; short instructions
  also reach the drawings.
- **One price, shown twice.** The form shows the lesson's total live as the teacher chooses (pages, animation, card
  pictures), and the confirmation screen shows the same single total with a plain list of what will be made. No
  per-item prices anywhere; remakes also show one total. A built lesson's settings page shows no price (saving costs
  nothing).
- While Claude writes, step 1 shows a live "Claude is writing your lesson…" status and hides the button, so a lesson
  can never be bought twice. Once written, step 1 shows "Your pages are written" and keeps "Write the whole lesson
  again…" as a quiet secondary option.
- Removed the "Add questions to the question bank" button. The questions are still in the content download as Moodle
  XML, GIFT and CSV.
- Fixed: "New animated scene" in step 3 said nothing needed making instead of offering the remake.
- **The ChatGPT prompt file and paste-back are gone**, and so is pasting SVG from another AI: everything is made
  through LMS Labs (Claude for the pages and the animated diagrams; OpenAI GPT Image 2.5 Flare for every picture).
  Pages can still be added and edited by hand.
- **Five picture styles**, all made by **OpenAI GPT Image 2.5 Flare**: Illustration, Photo-realistic, 3D diagram,
  Technical model and Hand-drawn sketch. Side-by-side tests showed it far ahead of Nano Banana, above all for exact
  labels.
- **Callouts**: labels and a short info card on pictures, or no words at all.
- New picture prompts, tuned for GPT Image:
  - sharper art direction and a specific "avoid" list for each style;
  - one scene per picture;
  - science pictures show only the page's step (a pathway stops where the page says) with arrows pointing the real
    way, and only the colours that page needs;
  - the lesson's fixed layout ("same on every page") reaches every picture, so the pages match;
  - labels are exactly the quoted words and nothing else, and with callouts off the picture is completely text-free;
  - workplace pictures keep hands outside machines and show the right protective gear;
  - the page writer states where each pathway starts and stops, which way its arrows point and what is not shown;
  - each page picture names what the page teaches (its title), and card-picture edits list what must stay unchanged
    (camera, people's appearance, colours, structures).
- From the first real GPT Image 2.5 Flare test (about US$0.015 a picture, 11 to 14 seconds):
  - people in explanation pictures are fully clothed, with anatomy as a see-through overlay on the clothing (never a
    bare chest);
  - square answer-option pictures no longer get the page layout, and each colour of the colour code appears only
    where the picture shows that part;
  - card-picture edits keep every object, above all locks, tags and guards, exactly as before;
  - tighter rule wording, so less of each lesson's own content is cut while LMS Labs caps prompts at 2,000
    characters, and the style's name is never cut mid-word.
- Recap: the four pictures keep their 4:3 shape, so nothing is cropped (labels at the edges were cut off), and the
  pages not being read fade slightly instead of being blurred, so every picture stays sharp. The grid is also larger.
- Each delivered picture's request keeps a receipt: the model, its token use and cost when LMS Labs reports them, the
  size and the file type, so image models can be compared.
- Fixed: the default illustration look said "for adult learners" in every lesson, school lessons included. Lessons
  and sites holding the old wording get the new one on upgrade, and existing pictures are kept.
- Fixed: shortening a long picture prompt could drop the characters' descriptions and the whole look. The look and
  the start of each named character's description now always stay; picture prompts can be up to 6,000 characters
  once LMS Labs publishes `maxPromptChars`.
- Animated diagrams in a new house style: realistic shaded drawing, parts that change shape, label cards in the
  bundled "VL Sans" font (Plus Jakarta Sans, OFL), and a wider scene on the page. Scene plans v3 and a lesson-wide
  scene style with subject rule packs.
- Optional learning objectives, prior knowledge and unit code under More options.
- Prices (1 credit = US$0.10, every price at least twice its cost): animated diagram 6 credits a page; page 10
  credits including its first picture and narration; picture or voice remake 2 credits. LMS Labs must publish the
  same prices before they can be bought.
- Upgrading keeps every picture already made: stored pictures are renamed to their new prompt fingerprints.

## [1.7.2] - 2026-10-21

- Animated SVG lessons use the supplied three-stage scene-plan brief and exact house-style art direction.
- Import, validate, store and edit each page's scene plan; pass it to Claude after the three cards.
- Include scene plans in Moodle backups and restore older lessons without requiring a plan.
- Request scene plans from the LMS Labs page writer once its SVG draft capability is available.
- Clarify that AI-drawn scenes cost 2 credits per generation or deliberate remake; playback is free.
- Redesign the media workspace with larger previews, at most four cards across, clearer remake controls and a spacious price-confirmation screen.
- Preserve other picture modes, existing narration playback, the svg-1 system prompt and delivery retry protection.

## [1.7.1] - 2026-10-21

- Release-pipeline compliance: place the existing SVG sanitisation annotation beside the raw SVG input declaration.
- Correct anonymous-function spacing in the SVG sanitiser; animation behaviour and pricing are unchanged.
- Includes all animated-scene features and fixes documented in 1.7.0 below.

## [1.7.0] - 2026-10-21

- **New picture mode: Animated scene per page.** Claude draws one animated SVG scene for each page, through LMS
  Labs, with a stage for each card.
  - While a card is read aloud, its stage plays at a slow teaching pace (half speed by default; the lesson's
    animation pacing sets slow, normal or fast). Scenes that teach a real rhythm, such as CPR at 100 to 120 a
    minute, mark themselves to always play at real speed.
  - Once the last card has been read, a "Play animation at normal speed" button appears under the scene and plays
    the whole animation at full speed. Tapping a card shows its stage at normal speed.
  - Scenes are drawn for the lesson's learner level, language, teaching approach and art direction.
  - Price: 2 credits per scene, quoted and confirmed first, like every other paid request. Pages keep their picture
    for the cover, recap and questions, and show it until their scene is ready.
  - Teachers can also make a scene with their own AI assistant: download the prompt from the page's edit form and
    paste the SVG back (free).
- **Safety:** every scene is cleaned before it is saved: no scripts, event handlers, links, images, foreign content
  or external references. Its ids, styles and keyframes are scoped, so it cannot change the rest of the Moodle page.
- **Fixes to 1.6.0:**
  - New lessons defaulted to the "Automatic" animation engine. That turned picture lessons into animated ones and
    blocked AI page writing ("The AI server has not enabled the universal animation engine yet") until LMS Labs
    shipped the engine. The engine settings now apply only to animated-diagram lessons. New lessons default to
    "Keep existing visual mode", and the upgrade moves lessons created under 1.6.0 back to their own picture mode.
  - While the scene engine is not live on LMS Labs, animated-diagram lessons ask for the classic animated
    diagrams instead of being blocked.
  - The player asked for two missing strings (player_animationreplay, player_animationstagereplay).
- Backup, restore, page deletion and full re-imports include the scenes.

## [1.6.0] - 2026-10-20

- Add a versioned universal animated-scene engine, strict scene validation, declarative
  vector composition, deterministic narration stages and all 21 animation actions.
- Add automatic/static/animated preferences, complexity and pacing, preserving existing lessons.
- Preserve legacy diagrams and image fallback; add reduced-motion descriptions and replay controls.
- Extend generated and downloadable lesson briefs without changing acquisition or usage pricing.

## [1.5.7] - 2026-10-20

- Includes Replit's 1.5.5 and 1.5.6 billing changes (below).
- **Learner level** (new setting, with a site default): Primary school (about 5 to 11), Secondary school (about
  12 to 17), Adult and vocational learners (as before), and University and professional.
  - It sets how the cards, recaps and questions are written.
  - It sets how every picture is drawn: page, cover, option and card pictures, and card edits. Young learners get
    very simple, bright pictures with at most three main parts. University and professional learners get detailed,
    textbook-quality figures.
  - It sets how detailed animated diagrams are.
  - Adult lessons send exactly the same picture prompts as before.
  - LMS Labs AI gets the level as a field once it lists it, and as text until then.
- **Pages come in 4, 8 or 12** ("Number of pages"), so every recap shows four even, square pictures.
  - The AI is asked for exactly that many pages.
  - Existing settings move to the nearest count; existing pages are kept.
  - A short group left at the end by pages added by hand is recapped and checked on its own, with square pictures.
    It is no longer merged into a squashed five-picture recap.
- **Animated diagrams are now a Visual style choice**: "Animated diagrams (drawn live with the narration, no
  credits)". Picture mode (one picture per page or per card) is hidden when it is chosen.
- Activity settings: Teaching approach, Visual style, Picture mode and the art direction have their own section,
  "Teaching approach and pictures" (open by default). The voice section becomes "Voice and playback".
- The build page shows the picture mode and the learner level.

## [1.5.6] - 2026-10-20

- Align the packaged pricing table with the approved 2-credit charge for every deliberate
  picture or voice remake, including legacy clips. No change to the 10-credit inclusive slide price.

## [1.5.5] - 2026-10-20

- Slides remain 10 credits including their first pictures and narration.
- Every deliberate picture or voice remake costs 2 credits; no free voice-remake allowance.
- Quotes use the server's current remake allowance rather than a hard-coded allowance.
- Simplified included-media wording; retries still cannot create duplicate charges.
- Requires the matching LMS Labs billing update. Existing receipts remain unchanged.

## [1.5.4] - 2026-10-20

- Striking pictures, for any topic. The prompt file now gives your AI assistant a recipe for every picture prompt.
  - Workplace stories:
    - a hero subject;
    - a deliberate camera viewpoint with depth;
    - light that carries meaning;
    - the moment of action, with small motion cues;
    - a subtle reveal when the idea is invisible (germs, heat, trust).
  - Scientific lessons:
    - the real object as the hero;
    - a cutaway, x-ray or magnified reveal of the mechanism inside it;
    - glow and colour as information;
    - motion cues (arrows, flowing particles, a faded "before" view);
    - a three-quarter camera view.
  - The worked examples and the AI's self-checks follow the recipe.
- Only the prompt file changes. The art style and rules wrapped around each picture prompt are unchanged, so no
  existing picture needs remaking.
- Pictures for scientific lessons can tell LMS Labs what they are for (`"teachingApproach": "science"`), so it can
  use the image model best at accurate technical illustration. This is sent only once LMS Labs lists it, and story
  pictures send exactly what they always did.

## [1.5.3] - 2026-10-20

- Every visit to a page starts again from the beginning, even on pages already heard:
  - the animated diagram rebuilds from card 1;
  - with one picture per card, card 1's picture shows first.

## [1.5.2] - 2026-10-20

- Animated diagrams now play in stages, card by card. Each card's movement plays once while that card is read,
  lasting exactly as long as its voiceover clip, and stops where the next card carries on. For example:
  - card 1: the voltage trace rises to its peak;
  - card 2: it falls through zero to the trough;
  - card 3: it returns to zero, completing the cycle.
- What stages can do, by diagram type:
  - waveform: trace a range of the wave;
  - phasor: turn the vectors to an angle;
  - circuit: make the current flow clockwise or anticlockwise, or stop;
  - process, cycle, forces and bars: highlight one step, force or bar.
- Each stage can carry a short caption ("Voltage rises to its peak"), shown under the diagram while its card is read.
- Pausing the narration pauses the movement. Replaying the page starts it again from card 1. Reduced motion jumps
  straight to each card's end state.
- The prompt file explains stages to your AI assistant. Stages are optional: diagrams without them move as in 1.5.0.

## [1.5.1] - 2026-10-20

- Document the validated JSON-only diagram form field for the release security checker.
- Preserve all 1.5.0 picture modes, whiteboard sketches and existing request contracts.

## [1.5.0] - 2026-10-19

- New lesson setting **Picture mode** (with a site default):
  - **One picture per page**: as before (default; existing lessons keep it).
  - **One picture per card (builds the scene)**: three pictures per page, one for each card, shown as that card is
    read. Card 2's picture is made by editing card 1's picture, and card 3's by editing card 2's, so the scene builds
    step by step. Each card picture is priced before anything is made (proposed 2 credits each). Card pictures are
    made only once LMS Labs offers them; until then the page picture shows and nothing else is held up. A new card 1
    picture makes cards 2 and 3 out of date, because they were edits of the old picture. If a card picture fails,
    the cards after it are cancelled before sending, so nothing is charged for them.
  - **Animated diagrams**: the player draws an accurate, moving SVG diagram from a small spec the AI writes, and
    builds it card by card in time with the narration. Types: waveforms (half-cycles, period, phase lag), phasors,
    circuits with flowing (or alternating) current, process steps, cycles, force arrows and bar charts. No credits.
    Movement stops for people who ask for reduced motion. Pages without a diagram keep their picture.
- The prompt file asks your AI assistant for `card_image_prompts` or a `diagram` only when that mode is chosen. Both
  can also be edited per page. Invalid specs are refused with a clear message.
- New visual style **Whiteboard sketch**: hand-drawn marker sketches on a white board, like a teacher explaining at
  the board.
- Scientific lessons show the cards as numbered steps: a coloured tile with 1, 2 or 3 in the card's own colour, next
  to the Key point heading.
- Every picture (page, card, cover and question pictures, and diagrams) now fades in and rises gently into place. It
  uses the same easing and length as the cards' entrance.
- Build step 3 shows a "Card pictures n/3" status per page and a "New card pictures" remake button.
- Exports include the card pictures.
- Story lessons in the illustration style send exactly the same requests and prompts as 1.4.0.

## [1.4.0] - 2026-10-19

- New: Teaching approach and Visual style, two independent lesson settings (with site defaults).
  - Teaching approach decides what each page explains, what its three cards say and what its picture must show:
    - Workplace story: the original approach;
    - Scientific and technical explanation: the cards are Key point 1, 2 and 3, building in order (the core idea,
      how it works, the result), with no invented people or workplace stories. The picture is an accurate
      explanatory diagram of the mechanism, with characters optional.
  - Visual style decides only how pictures look: Illustration (the original) or Technical diagram.
  - Any approach works with any style.
- Scientific pictures use a dedicated master prompt: explain what happens, why, how and what changes, in the clearest
  format. The AI builds each picture from the concept, mechanism, relationships, format, style, accuracy constraints
  and exclusions, and is told never to invent mechanisms, values or equations. A few short labels are allowed.
- Card labels follow the approach everywhere: player, page editor, build page and exports.
- Approaches and styles live in two registries (classes/local/approaches.php with classes/local/approach/*, and
  classes/local/visual_styles.php), so more can be added without touching the rest of the code.
- Existing lessons become workplace stories in the illustration style. Their prompts and LMS Labs requests are
  unchanged, so no picture or clip needs making again.
- LMS Labs AI receives the approach and style as new fields once LMS Labs lists them, and as text until then.

## [1.3.1] - 2026-10-18

- Fixed: "custom_completion::get_sort_order() is missing one or more completion conditions" once the activity became
  graded. The display order now lists the standard grade conditions (receive a grade, receive a passing grade)
  alongside view, listen to every page and answer every question.

## [1.3.0] - 2026-10-17

- New cover page:
  - quick facts: pages, an estimated time and the number of check questions;
  - "What this lesson is about": the activity description, or a plain summary when there is none;
  - "What you will learn": every page by number, in its parts, each part followed by its recap and its questions.
    Pages already listened to are ticked; pages the learner may open are links;
  - "How this lesson works": Listen, Recap and Check. It explains that a wrong answer takes the learner straight back
    to the page to listen again and then back to the same question, with no penalty;
  - what is needed to pass, from the teacher's grade to pass (for example "answer at least 9 of the 12 questions
    correctly. That is the passing grade of 75%").
- Only the parts a lesson has are described (no recap or check text when they are switched off).
- Phones: picture, title, facts, about, Start, how it works, then the outline.

## [1.2.9] - 2026-10-17

- Fixed: the 1.2.8 upgrade stopped with "cannotexecduringupgrade". It wrote learners' grades during the upgrade, which
  updates completion, and Moodle does not allow that while an upgrade runs. The upgrade now only adds the grade setting
  and queues a one-off task ("regrade") that creates the grade items and fills in learners' grades straight after.
  A site stopped part-way through the 1.2.8 upgrade finishes cleanly with this version.

## [1.2.8] - 2026-10-17

- Gradebook: the activity now has a grade (default out of 100; points, a scale or none). The grade is the share of
  check questions answered correctly, on any attempt, so a learner who eventually gets every question right has 100%.
  A lesson without check questions is graded on pages listened to. Grade to pass (default 100%) and the core
  "Receive a grade" / "Receive a passing grade" completion conditions work as for any graded activity. Existing
  lessons get a grade item and their learners' grades on upgrade. Grades follow page and question edits, deletions,
  course reset and backup/restore (scales are remapped).
- Finish screen: "You passed!" with a green banner "You have passed this activity. You have achieved the passing grade
  of 75%. Your grade: 100%." (the teacher's own grade to pass). If not passed yet: "Almost there!", the grade, the
  passing grade, how many questions are left, a "Go to the question" button, and no confetti.
- Finish screen: "Go to next activity" button (with the activity's name) that opens the next activity in the course
  index the learner can access, including activities inside subsections. Not shown at the end of the course.

## [1.2.7] - 2026-10-17

- After a wrong answer the narrator reads a new per-page clip: "Not quite. Listen to “page title” again, then come
  straight back here to try once more." The clip ("retry", bundle slot `clip:retry`) is requested, priced and counted
  as missing only once LMS Labs lists `clip:retry` in its v2 capabilities; until then nothing changes. It is made only
  in languages the plugin has the sentence for (English for now); other lessons stay silent rather than read English.
- Question text is smaller (about 1.35rem on desktop, 1.1rem on phones).
- Sort chips that wrap onto two lines are left-aligned with proper padding.

## [1.2.6] - 2026-10-17

- Check questions no longer sit white on white: true and false cards are tinted green and red, picture and text
  options, match items and the sort tray have a grey or indigo tint with a clear edge, sort groups and the answer
  panels are stronger. Beside a picture, answers keep their natural height and the question is centred.

## [1.2.5] - 2026-10-17

- Build step 3 redesigned: one status panel (page pictures, page voiceover, cover, progress bar and what LMS Labs is
  doing now), a page-by-page grid with each page's picture and Picture/Voice status, and remakes on each page card.
  Only requests that need the teacher are listed in full; requests still running are collapsed into one line. The
  pricing detail moved under "How pricing works".

## [1.2.4] - 2026-10-17

- The price screen now says which pictures and clips are included in the slide price already paid, instead of
  listing them at 2 credits each (and calling included clips "free remakes") above a total of 0. When nothing is
  charged, the confirm button reads "Make them (no charge)".

## [1.2.3] - 2026-10-17

- Check questions show the page's illustration beside the question (above it on phones). Picture-pick questions with
  picture answers keep the full width and show no page illustration, so it cannot give the answer away.

## [1.2.2] - 2026-10-17

- Every page is now recapped and checked. A single page left over after the groups of four joins the group before it
  (5 pages make one recap of 5; 9 make 4 + 5) instead of being skipped. In existing lessons with 5, 9, 13... pages,
  the last page's recap narration needs regenerating, because its spoken number changes from "1." to "5.".

## [1.2.1] - 2026-10-17

- Recap slide spotlights the illustration for the concept being read aloud; the other illustrations frost over until
  their turn, and all clear when the recap finishes.

## [1.2.0] - 2026-10-17

- New slides use the approved 10-credit bundle, including first pictures and narration.
- Persist slide entitlements and delivery receipts, including backup and restore.
- Recover lost included media without another slide charge; retain legacy media pricing.
- Manual additions require price confirmation and append without deleting existing pages.
- Fixed question types preserve the media entitlements purchased with each slide.

## [1.1.0] - 2026-10-17

### Added
- One check question per page in four types: true or false, pick the picture (four square picture cards, or text
  cards), match them up and sort into groups. The AI rotates the types the teacher allows; every question can be edited.
- A wrong answer no longer jumps away: the learner sees where the answer is, presses "Go back and listen", hears the
  page again (Next stays locked, also after a reload) and comes straight back to the same question with their earlier
  choice crossed out.
- Feedback for every question, shown and read aloud after a right answer.
- Little interface sounds (hover, choose, match, page turn, right, not quite, recap, finish) with one remembered mute
  switch; a teacher setting turns them off.
- Finish screen with a green tick, confetti, a success sound and the learner's own results (tries per question).
- Class attempts grid in the report (learners x questions), attempts CSV, headline numbers and the pages to go over
  again.
- Download all content in one ZIP (questions as Moodle XML, GIFT and CSV; text as Word, Markdown and CSV; pictures;
  voiceover and transcript; an AI prompt pack) and Add questions to the question bank.
- Step-by-step build wizard with a "Your lesson is ready" step: slide filmstrip, preview, what to do next.

### Changed
- Option pictures are square (1:1) Nano Banana pictures at the picture price; question and feedback clips at the
  clip price. Every one is priced and confirmed first; option pictures wait for LMS Labs to publish 1:1 support
  without holding up anything else.
- New calm teacher look (no theme-coloured button clutter) and a refreshed learner player.

## [1.0.0] - 2026-10-17

### Added
- AI Visual Learning activity: one concept per page, with an illustration on the left and three colour-coded,
  narrated cards on the right (The idea, Put it into action, The outcome), each with an icon, a thin colour outline
  and a staggered entrance.
- Listen button on every slide; narration reads card content only, card by card. Optional autoplay. Next appears
  when the narration ends.
- Recap after every four concepts with four even, square illustrations (2 x 2; four in a row on phones) and
  numbered summaries narrated one at a time; true/false checks after each recap, where a wrong answer returns the
  learner to that concept's page. Both can be switched off per activity.
- Culturally matched examples and illustrations based on the country of the narration language, with an
  international / neutral option.
- All AI through LMS Labs with the site's LMS Labs credentials (Central Config first): pages written by LMS Labs AI
  or imported from the teacher's own AI assistant (the same price per page), illustrations (Google Nano Banana) and
  voiceover clips (Google Chirp 3 HD, voices from the LMS Labs catalogue). No Google or OpenAI key needed.
- One-time LMS Labs activation (Check access, Unlock with the live price; verified Marketplace purchases are not
  charged again).
- Every paid action priced and confirmed first; requests stored with their Idempotency-Key and exact body before
  sending, never retried automatically, checked again with the same key and body; uncertain, lost, conflicting and
  failed requests listed with plain-language reasons; new paid generation fails closed.
- Media named after what made it: an edit needs only the changed clip or picture, and existing media keeps playing
  until its replacement arrives. Stable clip identities (site, component, activity, page, part).
- Linear or free navigation, contents drawer, resume; tracking of views, time on page, listens and true/false
  answers; listening report with drill-down and CSV export; completion rules (listen to every page, answer every
  check correctly); course Activities overview (Moodle 5.0+).
- Capabilities, Privacy API (including data sent to LMS Labs), backup and restore, course reset, events, PHPUnit and
  Behat tests. Supports Moodle 4.4 to 5.3.
