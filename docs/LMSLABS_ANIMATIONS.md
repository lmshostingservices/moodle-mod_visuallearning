# AI Visual Learning 1.7.0: animated SVG scenes (LMS Labs / Replit handover)

**Date:** 21 October 2026
**Plugin:** 1.7.0 (version 2026102100)
**What LMS Labs needs to build:** one new route, `POST /api/moodle/ai-visuallearning/v2/animations`, plus two
fields in the v2 capabilities. Nothing else changes.

## Summary

- Lessons get a new picture mode, **Animated scene per page**. For each page, Claude draws one animated SVG with a
  stage for each of the page's three cards.
- The plugin does all the playback work:
  - it switches the stages as the cards are read;
  - it plays each stage at a slow teaching pace, timed to the voiceover;
  - it offers "Play animation at normal speed" once the page has been heard.
- **LMS Labs' job:** take the plugin's brief, send it to Claude with the plugin's system prompt, and return the
  SVG. Charge 2 credits for each delivered scene.
- The plugin cleans every SVG before saving it (no scripts, handlers, links or external references) and scopes it
  to the page. LMS Labs should still check the basics before charging (section 4).
- Until LMS Labs publishes the capability below, the plugin shows "Waiting for LMS Labs" for scenes and never
  sends them. Everything else works as before.

## 1. Capabilities: `GET /api/moodle/ai-visuallearning/v2/capabilities`

Add one top-level field once the route is live:

```json
"animations": {"credits": 2, "contracts": ["svg-1"]}
```

| Field | Meaning | Missing means |
| --- | --- | --- |
| `animations.credits` | Price of one scene | Price unknown: scenes stay on hold |
| `animations.contracts` | The SVG contracts LMS Labs draws to | Scenes stay on hold until it lists `svg-1` |

**Price (owner approval needed):** the plugin's approved price is **2 credits per scene**, the same as a picture.
If LMS Labs publishes another number, teachers see "price changed" and nothing is sent.

## 2. `POST /api/moodle/ai-visuallearning/v2/animations`

### Headers

Headers are the same as for `/v2/images`:
- the usual site credentials;
- `Content-Type: application/json`;
- `Accept: image/svg+xml, application/json`;
- `Idempotency-Key` (a UUID, stored and reused on every retry).

### Body for a purchased slide (bundle-1)

```json
{
  "prompt": "Draw the animated SVG scene for one page of a narrated lesson.\n\nLESSON: …\nPAGE TITLE: …\nLANGUAGE OF EVERY LABEL AND CAPTION: English (Australia)\n\nTHE THREE CARDS …\nCARD 1 (Key point 1): …\nCARD 2 (Key point 2): …\nCARD 3 (Key point 3): …\n…\nAUDIENCE: …\nART DIRECTION: …\nCULTURAL SETTING: …",
  "contract": "svg-1",
  "language": "en-AU",
  "learnerLevel": "secondary",
  "teachingApproach": "science",
  "purpose": "animation",
  "bundleId": "…",
  "slideId": "…",
  "slot": "animation",
  "remake": false,
  "maxCredits": 2
}
```

- `prompt` is at most 12,000 characters. The plugin builds it in `prompt_builder::svg_prompt()`.
- `learnerLevel` is `primary`, `secondary`, `adult` or `advanced`. `teachingApproach` is `story` or `science`.
  Both are in the prompt too; the fields are for routing and reporting.
- A scene is an **extra of a purchased slide**, paid at `animations.credits`, like a card picture. There is no
  included slot and no free first delivery, and `remake` is always false: every scene, including a remake, costs
  the same.

### Body for an older slide (no bundle)

The body is the same without `bundleId`, `slideId`, `slot` and `remake`. Charge the site 2 credits in the usual way.

### Response

- **200** with either form:
  - the SVG itself, `Content-Type: image/svg+xml`; or
  - `application/json` with `{"svg": "<svg …</svg>"}`.
- **Headers:**
  - `X-Credits-Charged`;
  - `X-Credits-Balance` (optional);
  - **`X-Delivery-Id`, required whenever the body had a `bundleId`.** The plugin stores it as the slot receipt and
    treats a delivery without it as needing support.
- **202:** still in progress. Use it when drawing takes longer than about 150 seconds. The plugin waits up to 170
  seconds per try and asks again with the same key and body. The same key and body must return the same scene and
  never charge twice.
- **Errors:** as for `/v2/images` (`insufficient_credits`, `price_changed`, `provider_failed`, …). Charge nothing
  for any error.
- **Unusable answers:** if what is delivered is not a usable SVG, the plugin marks the request as lost and keeps
  the page picture. So never charge for an SVG that fails the checks in section 4; return an error instead.

## 3. How to draw a scene with Claude

- **Model:** `claude-sonnet-5-5`. It draws these scenes well and is the cheapest good option.
  - Optional: use `claude-opus-5-5` for `learnerLevel: "advanced"` science pages, where precision matters most.
- **System prompt:** the plugin's `schema/svg-animation-system.md`, **verbatim**. It is the contract: format,
  stages, animation rules, house style, spacing, safety and accuracy, with a worked example.
  - Cache it with prompt caching (`cache_control: {"type": "ephemeral"}` on the system block). It is identical for
    every request, so after the first call its input cost is close to zero.
  - When the plugin updates the file, LMS Labs updates its copy. The `contract` field changes only if the format
    changes.
- **User message:** the request's `prompt`, unchanged.
- **Settings:** `max_tokens: 16000`, default temperature, no tools.
- **Answer:** Claude is told to answer with the SVG only. Take the text from the first `<svg` to the last `</svg>`.
  This also strips a stray code fence.

Rough cost per scene on Sonnet 5.5 ($2 input / $10 output per million tokens):
- about 1,000 uncached input tokens;
- the cached system prompt;
- about 4,000 to 6,000 output tokens.

That comes to about **5 US cents**, against a 2-credit (20 US cents) price. The Batch API halves the cost, but
teachers wait for scenes, so batching suits only bulk remakes.

## 4. Checks before charging

Retry once with the same prompt if any check fails. If the second answer also fails, return `502` with
`{"error": {"code": "animation_failed"}}` and charge nothing.

1. The answer contains `<svg` … `</svg>`, and the root has a `viewBox` with a positive width and height.
2. It is at most 40 KB (the plugin accepts up to 300 KB, but anything near that is a bad answer).
3. It contains no `<script`, `<foreignObject`, `<iframe`, `<image`, `javascript:` or `on…=` attributes. The
   plugin removes these anyway; their presence means the answer ignored the contract.
4. It parses as XML.

## 5. Nothing else changes

- Pages, pictures, voiceover, card pictures, bundles, remakes and idempotency work as before.
- The page picture is still made and paid as today. It is the cover, recap and question picture, and the fallback
  until the scene is ready.
- **1.6.0 fixes need nothing from LMS Labs.** The plugin no longer blocks page writing while
  `animatedSceneVersions` is missing, and picture lessons are no longer turned into animated ones.

## Acceptance checks

1. Without `animations` in the capabilities, a quote for a lesson in this mode leaves the scenes out ("Waiting for
   LMS Labs") and still quotes pictures and voiceover.
2. With `"animations": {"credits": 2, "contracts": ["svg-1"]}`, a quote for a 4-page lesson's scenes totals 8
   credits, and nothing is sent until the teacher confirms.
3. A confirmed scene for a purchased slide sends the body above with `slot: "animation"` and returns 200, the SVG,
   `X-Credits-Charged: 2` and an `X-Delivery-Id`. The plugin shows the page's "Animated scene" as Ready.
4. The same key and body return the same SVG and never charge twice. A 202 followed by a retry delivers once.
5. An answer that fails section 4 twice returns `animation_failed` and charges nothing.
6. A `primary` page comes back with at most three main parts and large labels. An `advanced` page comes back with
   textbook detail. Labels are in the lesson's language.
7. Played in the lesson: each card's stage plays while the card is read, at half speed (CPR-style scenes marked
   `data-realtime="true"` play at real speed). "Play animation at normal speed" appears after the last card.

---

# 1.11.0: contract svg-2 (camera, draw-on, guide character, try it)

**Plugin:** 1.11.0 (version 2026112900). **Server work:** list `svg-2`, keep the plugin's system prompt in step, and
accept `data-vl-*` attributes in the checks. Route, price, idempotency and the response are unchanged.

## What changes

- svg-2 is svg-1 plus a motion layer. Claude still answers with one SVG, but tags shapes with `data-vl-*`
  attributes (camera per stage, draw-on, show/hide/pop, move, count, sequence, a guide character, and an optional
  try-it step). The plugin's player moves them, timed to each card's clip. The SVG holds no code.
- The rules are in the new **SVG-2 MOTION** section of `schema/svg-animation-system.md`. It is one system prompt for
  both contracts: the section applies only when the brief says `CONTRACT: svg-2`.
- `examples/svg2-macronutrients.svg` is a worked svg-2 scene (it passes the sanitiser and the plugin's tests).

## Capabilities

```json
"animations": {"credits": 6, "contracts": ["svg-1", "svg-2"]}
```

A 1.11.0 site asks for svg-2 as soon as it is listed, and falls back to svg-1 when only svg-1 is listed. Older sites
keep sending `"contract": "svg-1"`; keep answering those exactly as today.

## Request

The body is unchanged except `"contract": "svg-2"`. The brief (`prompt`) ends with four extra lines:
`CONTRACT: svg-2`, `MOTION: …`, `GUIDE CHARACTER: …` and `TRY IT: …`.

- System prompt: the 1.11.0 `schema/svg-animation-system.md`, byte for byte (re-sync it from the ZIP). Keep it
  cached as today.
- Output: allow up to **16,000 output tokens** for svg-2 (scenes run about 20-30% larger).
- Use the strongest model, as for svg-1.

## Checks before charging (svg-2)

Section 4 above, with two changes:
1. The size limit is **48 KB** for svg-2 (40 KB for svg-1).
2. Keep every `data-vl-*` attribute. If the root has `data-vl-try`, it must parse as JSON with a `controls` array;
   otherwise retry once (the plugin also rebuilds or drops it, so never fail a scene for it on the second try).

The EU AI Act marking (C2PA manifest and XMP for SVG) must not remove or reorder `data-vl-*` attributes.

## Acceptance checks

1. Capabilities list `["svg-1", "svg-2"]`: a 1.11.0 site sends `"contract": "svg-2"` and the brief has
   `CONTRACT: svg-2`. A 1.10.0 site still sends `svg-1` and gets an svg-1 answer.
2. A food-safety or science page comes back with `data-vl-camera-*`, `data-vl-draw` and a `data-vl-guide` group, and
   (where the concept has a number to change) a `data-vl-try` definition. A definition-only page has no try-it.
3. In the lesson, each card's stage plays over its clip; the camera glides, lines draw on, the guide points at what
   the card names. After the last card the scrub bar and "Try it yourself" appear and work.
4. Same key and body: same SVG, never charged twice. Two failed answers: `animation_failed`, no charge.

## 1.13.0: reference-first motion, real speed, realism, sound and MDS (server handover)

Contract stays **svg-3**; no route, price or schema change. A scene still costs 6 credits.

### 1. Renderer: one more bundle
`svgmotion` now depends on the new `svgmeasured`. Load the bundles in this order behind `PLAYER_AMD_SHIM`:
`svgactors`, `svgmeasured`, `svgmotion`, `svgscene`. A missing bundle makes the shim throw and the visual review
logs `render_unavailable` (the 1.11.0 bug again), so check the log after deploying.

### 2. System prompt and brief
Use the 1.13.0 `schema/svg-animation-system.md` byte for byte. New: MDS label rules (Noto Sans, MDS colours and radii,
12px minimum, WCAG AA) and the **SVG-3 MOTION, SOUND AND REALISM** section. The brief gains two lines:
`COMPLEX MOTION: allowed|not allowed ...` and `REALISM: ...`.

### 3. Quality gates before a scene is stored or charged
Render with Playwright and measure (do not ask a model to judge these):
- **Scene gate:** each stage at 0, 15, 50, 85 and 100% plus the final frame, at 1280px and 390px wide. Contrast of
  every text against the median of the real pixels behind it (texts hidden for that screenshot): 4.5:1, or 3:1
  for 18.66px bold / 24px text. Pills 12px side and 4px vertical padding; panels 14px. No overflow, no text-on-text,
  no label over a person (`data-vl-actor` box), nothing clipped, panels at least 10px apart (rows of one list
  excepted), rendered text at least 12px desktop and 9px mobile.
- **MDS gate:** every scene text in Noto Sans; text and panel fills only from the MDS palette
  (`@moodlehq/design-system` tokens); panel radii 4/6/8/12/16/32 or a pill.
- **Motion gate** (measured people): bones never stretch more than 8%, planted feet never slide, the club head never
  below the ground, no joint moves more than 0.05 of body height between frames. `tests/svgmeasured.test.cjs`
  is the reference implementation.
- **Realism gate** (frame by frame at 1/120 s): the struck object is within 9px of the tool at the contact time and
  never moves before it; it leaves at 1.2x or more of the tool's speed (putts at most 1.9x); rolling never speeds
  up; it enters a cup at under 40px/s; the next action starts only after the last one stops; every motion a card
  describes starts and ends inside that card's stage.
- **Sound gate:** each `data-vl-sfx` fires within 60ms of its visual event (the struck object starting to move,
  the drop into the cup).
Faults go back to the artist as measured facts ("row 'Eagle': contrast 1.9:1, needs 4.5:1") for one redraw. A second
failure returns `animation_failed` and charges nothing. Keep each scene's QA report with the scene.

### 4. Reference-first library (next server step)
- **Search** generic references per motion or object (never named people or logos), 5-10 images; provider to be
  chosen by the owner (Google Programmable Search suggested).
- **Measure** people with a pose model (MediaPipe Pose: 33 landmarks plus world z); keep the median per stage.
  Pose models cannot read flat-vector figures reliably, so check drawn people by comparing the skeleton the player
  drew with the reference skeleton, not by running the model on the render.
- **Objects:** a vision model writes the spec (parts, proportions, colours, distinguishing features) for the
  existing Opus asset drawer; the vision inspector compares the render with the references side by side.
- **Keep data, never pictures:** images are used once and discarded; store only source URLs in an audit log.
- New measured motions ship in the plugin's `svgmeasured` library (same keyframe format) until a motion contract
  exists.

### 5. Sounds
Plugin effects are made live with Web Audio (no files). For realistic sounds later: curated CC0 recordings, and any
AI-generated sound checked by an audio classifier (CLAP) against its description plus one human approval before it
joins the shared library.
