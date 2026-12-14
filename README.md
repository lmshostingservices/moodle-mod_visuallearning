# AI Visual Learning (mod_visuallearning)

A Moodle activity that teaches a topic **one concept per page**, as an illustrated, narrated lesson for adult learners.

Each page shows an AI illustration on the left and three colour-coded cards on the right:

| Card | Colour | What it says |
| --- | --- | --- |
| **The idea** | Indigo | The concept and why it matters |
| **Put it into action** | Teal | One concrete thing a person does at work to apply it (this is what the illustration shows) |
| **The outcome** | Amber | The result or consequence of that action |

Learners press **Listen** on each page. A natural AI voice reads each card in turn, and each card rises and glows while it is read. The **Next** button appears only when the whole page has been heard.

After every four concepts the lesson adds:

- a **Let's recap** slide, where four numbered summaries (with their four illustrations in an even 2 × 2 grid) animate in one at a time as they are read aloud;
- **one check question per page**, in four types the AI rotates: true or false, pick the picture (four square pictures or text cards), match them up and sort into groups. A wrong answer shows which page holds the answer; the learner presses **Go back and listen**, Next stays locked until they have heard the page again, and they come straight back to the same question. Feedback is shown and read aloud after a right answer.

Every page view, every listen, the time spent on each page and every answer is tracked. The finish screen gives each learner a green tick, confetti and their own results; little interface sounds (with a mute switch) make answering satisfying.

## Picture styles, callouts and animated diagrams (1.8.0)

The lesson settings are short and visual: **Your lesson** (title, what to teach, extra instructions and material,
who it is for and teaching style as cards, number of pages), **Pictures** (picture style, animation and callouts as
cards with examples), **Voice**, and everything else under **More options**. Saving a new lesson opens the
"Create my lesson" step: one confirmation and Claude writes the pages, then the pictures, animated diagrams and
narration are made automatically.

| Picture style | Made by | Best for |
| --- | --- | --- |
| Illustration | OpenAI GPT Image 2.5 Flare | people, places and workplace stories |
| Photo-realistic | OpenAI GPT Image 2.5 Flare | real equipment and settings |
| 3D diagram | OpenAI GPT Image 2.5 Flare | realistic 3D organs and machines with flow arrows |
| Technical model | OpenAI GPT Image 2.5 Flare | section views and schematics with exact labels |
| Hand-drawn sketch | OpenAI GPT Image 2.5 Flare | a teacher's sketchnote on plain off-white paper, without background grids |

Animated diagrams are drawn by Claude, as SVG.

- **Callouts** (tick box): pictures carry short labels and at most one small info card, written in the lesson's
  language. Without it, photographs and illustrations have no words at all.
- **Animate each page** (tick box): Claude draws one animated diagram per page with a stage for each card. While a
  card is read, its stage plays slowly in time with the voice; after the last card the learner can replay the
  whole animation at normal speed. Pages with nothing that moves keep their picture and cost nothing extra.
- Animated diagrams and technical models share one house style: shaded 3D drawing, label cards set in the
  bundled label font (Noto Sans, the Moodle Design System typeface), colour that carries meaning, and parts that change shape or move the way
  the real thing does.
- Every SVG is cleaned by the plugin's safety filter before it is saved or shown.

## Motion Explainer (1.16.0)

A third choice under **Animation**, beside Still pictures and Animated diagrams. Each page becomes a short animated
infographic, in the style of explainer videos: while each card is read, one **beat** plays on a 16:9 stage beside the
three cards. It suits general topics where a diagram has nothing physical to draw: how the economy works, teamwork,
leadership, communication, projects, compliance.

- **61 parts** to choose from: words (title, spotlight, quote, headline, chips, mystery reveal, scenario, definition,
  myth or fact, word by word, warning sign), people (crowd, two sides, conversation, network, overlap, many or one,
  persona, org chart), numbers (big number, stat tiles, bars, line, donut, gauge, meters, trend, funnel, titled stat
  cards, out of 100, then and now, stacked bar, ranking, coin stacks), compare (this or that, balance scale, pros and
  cons, 2×2 matrix, price tag, transfer, before and after, table, spectrum, gap), process (flow, timeline, cycle,
  stairs, dominoes, checklist, numbered steps, calendar, road map, gears, decision tree, bullseye) and structure
  (pyramid, icon cards, iceberg, pillars, puzzle).
- **Costs nothing extra.** The page writer adds three beats to each page in the same request. The beats are plain
  JSON checked against an allowlist; the AI writes no drawing and no code.
- **Never empty.** A page without written beats (an earlier lesson, or a writer that does not yet know the mode) gets
  plain beats made from its own title and cards. Teachers can edit each page's beats (Build the lesson > edit page).
- **Your colours.** The accent is this Moodle site's own primary colour by default; teachers can pick a preset or any
  colour. Colours too light to read on white are darkened automatically. Stage: White (default), Soft blue, Mist or
  Night.
- Moodle Design System look (Noto Sans, MDS colours, Font Awesome 6.7.2 icons); respects "reduce motion".

## Animation type: watch it, then try it (1.14.0, Do the steps 1.15.0)

Every animated page plays as a narrated animation, one stage per card. Once the page has been heard, learners can get
one hands-on **Try it** step inside the picture, of a type the teacher ticks under **Animation type**:

- **Sliders:** change a number (temperature, voltage, load) and watch the scene and a short verdict react.
- **On/off switches:** flip a switch (an isolator, a guard, PPE) and see what changes.
- **Tap to find:** tap the hazards, parts or warning signs the page is about.
- **Do the steps (1.15.0):** carry out a procedure on the scene itself, tapping the thing that does each step. A step
  tapped too soon plays its real consequence and says why; done steps show the card that taught them.

Every type makes the scene react: Tap to find shows what is really there as each thing is found (1.15.0). "Put in
order" (1.14.0) was retired in 1.14.1: sorting word chips is an ordering question, not something only an animation can
do; Do the steps replaces it.

The AI adds one only where a page has something real to change, find or do. Teachers see every range, target, step
and message in the teacher check and can take Try it off any page; the listening report shows who opened it and who
worked it through. Try it never counts towards grades or completion.

## Your own HTML in place of a picture (1.9.0)

Any page picture can be replaced with the teacher's own HTML: an animated chart, numbers that count up, a drill-down,
anything made in Claude or by hand. On **Pictures and voice**, open **Remake…** on a page, choose **Use my own HTML…**,
upload the .html file (or paste it), add a description for screen readers and preview it.

- The HTML runs in a sandboxed frame with an origin of its own (and the file is served with a CSP sandbox header), so
  its scripts cannot reach Moodle or the learner's session. Learners can click inside it; the magnifier opens it full
  screen.
- While each key point is read aloud, the player posts a message to the frame:
  `{source: 'visuallearning', type: 'vl:card', card: 1-3, ms}`, then `vl:finish` (card 0-4), `vl:pause` and
  `vl:reset`, each with `reducedMotion`. The screen has a ready-made Claude prompt with the page's key points and
  this protocol, and preview buttons that send the same messages.
- The page picture is kept for the recap, the cover, pick-the-picture questions and the Word export.
- Capability `mod/visuallearning:addcustomhtml`; site setting **Teachers can use their own HTML** (on by default).

## Requirements

- Moodle 4.4, 4.5, 5.0, 5.1, 5.2 or 5.3 (one code base; tested on 4.4, 4.5, 5.1 and 5.3).
- PHP 8.1 or later.
- Cron running: confirmed requests are sent to LMS Labs by background (ad hoc) tasks.
- An **LMS Labs** account. AI Visual Learning makes everything through LMS Labs and the site's shared LMS Labs credits;
  no Anthropic, OpenAI or Google key is needed or accepted. LMS Labs uses Anthropic Claude (page writing and animated
  diagrams), OpenAI GPT Image 2.5 Flare (every still picture) and Google Cloud Text-to-Speech Chirp 3 HD (voiceover).
- Recommended: **LMS Labs Central Config** (`local_aiconfig`) holding the site's LMS Labs Site ID and API key.
  Without it, both can be entered in the AI Visual Learning settings.

## Installation

1. Install the ZIP in *Site administration > Plugins > Install plugins*, or copy the `visuallearning` folder to
   `mod/visuallearning` (`public/mod/visuallearning` on Moodle 5.1 and later).
2. Complete the upgrade in *Site administration > Notifications*.
3. Open *Site administration > Plugins > Activity modules > AI Visual Learning*:
   - check that the credential line says the Site ID and API key are in use;
   - press **Check access** (free). This also reads the LMS Labs voice list and prices;
   - press **Unlock…** to activate the plugin for the site. The live one-time price is shown and confirmed first. A
     verified Moodle Marketplace purchase is recognised by LMS Labs and not charged again.

No Composer step or other build step is needed.

## Prices

AI Visual Learning charges LMS Labs credits only for what LMS Labs delivers, and never more than the price shown and
confirmed first. One credit costs the teacher US$0.10. Teachers never see this table: they see one total, in credits
and US dollars, on the lesson form and again on the confirmation screen.

| Operation | Unit | Approved price |
| --- | --- | --- |
| Activation (one time, per site) | site | 50 credits (US$5), free with a verified Marketplace purchase |
| New slide, whether AI-written, imported or manually added | slide | 10 credits, including text and first pictures and narration |
| Initial slide and cover pictures, question option pictures and narration | purchased slide | Included, no extra charge |
| Optional new picture after successful delivery | picture | 2 credits |
| Voice remake after successful delivery | clip | 2 credits for every deliberate remake |
| Animated diagram ("Animated diagrams" card) | page that has something that moves | 6 credits, and 6 credits for each deliberate remake |
| Pictures and voice for legacy v1.0 slides | picture or clip | 2 credits per generation, including every deliberate remake |

The slide charge settles when its text is delivered. Included media remains owed if delivery fails; do not buy another
slide to recover it. Prices are confirmed against the live server before spending. Text editing and reordering existing
slides are free. New slides use the `bundle-1` contract; existing slides retain their original billing.

## Bring your own AI (1.10.0)

With an LMS Labs "Bring your own AI" licence, set up in AI Grader Central Config (local_aiconfig 1.1.0 or later),
the site chooses for text (pages and animated scenes), pictures and voice whether each runs on LMS Labs credits,
Moodle AI or the site's own provider key. Work on the site's own AI:

- runs inside this Moodle site, straight to the provider, and costs no credits (no LMS Labs Site ID, API key or
  activation is needed for it);
- uses the LMS Labs service's own logic, ported to PHP: the same writer brief, lesson checks, one repair try, SVG
  and MP3 checks and answers;
- shows "Your own AI" and no credits on the lesson form and the confirmation page.

If pages are written on the site's own AI while pictures or voice stay on credits, the pages are bought as imported
slides, so each slide's first picture and narration stay included. Card pictures 2 and 3 edit the card before and
need an own OpenAI image key (Moodle AI cannot edit pictures). Illustrated animated scenes are made only at LMS Labs;
lessons written on the site's own AI use the classic animated diagrams. With Moodle AI or an own key, the teacher's
content goes to that provider instead of LMS Labs.

## How a teacher builds a lesson

1. **Add an AI Visual Learning** activity and fill in the short form: the title, what to teach (a grey example shows
   the idea), and optionally your notes, documents and instructions (up to 50,000 characters pasted from notes, a
   unit outline, a procedure, a PDF, Word document or PowerPoint). Then pick cards for who it is for, the teaching
   style, the picture style, animation and callouts, and choose the narration language and voice. The lesson's price
   is shown as one total above the save buttons and updates as you choose. Everything else is under More options.
2. Saving opens **Create my lesson**. The confirmation screen lists what will be made and shows the same one total;
   Claude then writes the pages and the pictures, animated diagrams and narration are made automatically. Step 1
   shows "Claude is writing your lesson…" and the screen refreshes itself as everything arrives.
3. **Check your pages**: read, edit, reorder, add or delete pages. Anything a change makes out of date can be made
   again in step 3; you always see one total price before confirming.
4. Preview and share. Only what changed needs making again: an edited card needs one new clip, and a new picture
   description needs one new picture. The old media keeps playing until the new media arrives.

### Charging, retries and media retention

- Every paid request is stored, with its own Idempotency-Key and its exact body, before it is sent.
- Nothing is sent again automatically after a timeout or an error. **Check again** asks LMS Labs about the same
  request with the same key and body, so it can never be made or charged twice. Asking for something again is a
  new request that is priced and confirmed separately.
- When an outcome is not known, it is shown as not known yet ("may still have been made and charged"). It is never
  shown as free or refunded. A charge is recorded only when LMS Labs reports one.
- LMS Labs does not keep pictures or audio. They are saved in Moodle the moment they arrive. When LMS Labs answers
  that a result is no longer available (HTTP 410), the request is shown as lost, with the LMS Labs reference for
  support. A 410 alone is not taken as proof of a charge.
- A failed request never removes media learners already have.
- Paid generation fails closed. It stops when:
  - credentials are missing;
  - the site is not activated;
  - the feature is switched off;
  - LMS Labs publishes no price, or a price that differs from the approved one;
  - the chosen voice is not in the LMS Labs voice list.
- Learners' pages never contact LMS Labs.

### Cultural setting

With **Match the country of the narration language** (the default), the language's country shapes the whole lesson. This applies both in the page writer's brief and in every picture prompt: character names and appearance, workplaces, food, clothing, customs and etiquette.

- Thai narration produces Thai settings, such as a team meal at a local Thai restaurant.
- Spanish (Spain) narration produces Spanish ones, such as paella with colleagues.
- Activities are adapted to local norms. For example, the prompt avoids alcohol where it is not customary.

Choose **International / neutral** for a mixed, location-neutral cast.

## Learning outcomes (Moodle 5.3)

Tick learning outcomes in the activity's settings (Moodle's Learning outcomes section; outcomes must be enabled for the
site). AI Visual Learning then:

- writes the lesson to those outcomes and tags each page with the outcomes it teaches;
- shows coverage on **Check your pages**, warning about any outcome not taught yet (you can tag pages yourself);
- lists the outcomes on the lesson's opening page (**Show learning outcomes**, on by default);
- optionally rates scaled outcomes from the check questions (**Rate learning outcomes**, off by default; a teacher's
  rating is never changed);
- adds an outcome mapping and Moodle's outcome import file to **Download all content**.

Scale-less outcomes need Moodle 5.3; scaled outcomes work on every supported version.

## Responsible AI (EU AI Act)

AI Visual Learning is a content generator under Article 50 of the EU AI Act. It is not a high-risk system under
Annex III as built: check questions are marked by fixed rules, not by AI. Release 1.10.0 adds:

- machine-readable "AI-generated" marking (IPTC `trainedAlgorithmicMedia`) on every picture, voice clip and animated
  diagram, keeping any existing marking such as C2PA;
- a "Made with AI" note for learners naming the teacher who checked the lesson;
- a teacher check on the Ready step (optionally required before learners can open a lesson);
- a site-wide pause switch, an AI literacy panel for teachers and an `ai-provenance.json` file in downloads.

Settings are under Site administration > Plugins > Activity modules > AI Visual Learning > Responsible AI.
Read [docs/eu-ai-act.md](docs/eu-ai-act.md) for the full guide and instructions for use. This is technical
information from the provider, not legal advice.

## Reusing the content

On the **Ready** step, **Download all content** gives one ZIP (free, nothing is sent to LMS Labs):

- `questions/`: the check questions as Moodle XML (imports into any question bank), GIFT and CSV. True or false
  becomes True/False, pick the picture becomes Multiple choice with its pictures, and match them up and sort into
  groups become Matching;
- `lesson/`: the text of every page as a Word document, Markdown and CSV;
- `pictures/`, `voiceover/` (with a transcript) and `prompts/` (ready-made prompts with the lesson's content inside, to
  make more quizzes, scenarios or flashcards with any AI assistant).


## Completion and reporting

Completion rules:

- **Listen to every page.** The full voiceover of every page must be heard.
- **Answer every check question correctly** (optional).

The **Listening report** shows, for each learner: pages listened, progress, questions right and attempts, time spent and last access, with a page-by-page drill-down and CSV export. The **Question attempts** grid shows the whole class against every question (1st try, 2 tries, 3 or more, not right yet), lists the pages to go over again, and downloads as CSV.

On Moodle 5.0 and later the activity also appears on the course **Activities** overview page.

## Privacy

- Only teacher-written content leaves the site, from the Moodle server to LMS Labs (lms-labs.com):
  - for pages written by LMS Labs AI: the title, industry, sub-industry, language, cultural setting, illustration
    style and the content to teach;
  - for a page added by hand: its title;
  - for illustrations: the illustration prompt, with the art style, cultural setting and recurring characters;
  - for voiceover: each clip's text, language, voice and speed, and a clip reference that contains no text.
- The Site ID and API key travel only in request headers. They never reach a browser, a URL or a log.
- No learner data is sent to any external service.
- Answers are checked on the server; right answers (and the feedback that explains them) are never sent to the browser before the learner answers.
- The plugin implements the Privacy API. It exports and deletes learner progress, and exports the teacher's link to
  the paid requests they confirmed. The requests themselves are kept for charge tracing. Backup and restore work
  with or without user data, and so does course reset.

## Support

- Documentation and discussion: <https://lms-labs.com/docs/ai-visual-learning> (Discussion: `?tab=discussion`) - page to be
  created by LMS Labs.
- Source and issues: <https://github.com/LMSHostingServices/moodle-mod_visuallearning> - repository to be created.
- Email: support@lmshostingservices.com

## Licence

GNU GPL v3 or later. © 2026 LMS Hosting Services.
