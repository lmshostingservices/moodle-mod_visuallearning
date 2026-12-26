<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_visuallearning\local;

use mod_visuallearning\local\ai\lmslabs;
use stdClass;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->dirroot . '/mod/visuallearning/lib.php');

/**
 * The illustrations and voiceover clips a lesson needs, and the files that hold them.
 *
 * Every file name carries a hash of what made it, so a file is "current" only when it matches the page as it is now.
 * A new file replaces the old one only after it has been saved, so a failed or unfinished request never removes
 * media learners already have. Only the card contents are read aloud - never page titles or card headings.
 *
 * @package    mod_visuallearning
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class media {
    /** @var string Illustration of a page (item id: page id). */
    public const AREA_IMAGE = 'image';

    /** @var string Cover illustration (item id 0). */
    public const AREA_COVER = 'cover';

    /** @var string Voiceover clips (item id: page id). */
    public const AREA_AUDIO = 'audio';

    /** @var string Pictures of picture-pick options (item id: page id; one file per option). */
    public const AREA_OPTION = 'option';

    /** @var string File area of the per-card pictures (item: page id; files card1-…, card2-…, card3-…). */
    public const AREA_CARD = 'card';

    /** @var string File area of the AI-drawn animated SVG scenes (item: page id; one file, anim-<hash of its brief>.svg). */
    public const AREA_SVG = 'svg';

    /** @var string File area of a teacher's own HTML shown in place of a page picture (item id: page id). */
    public const AREA_HTML = 'html';

    /** @var int Largest custom HTML file accepted, in bytes. */
    public const HTML_MAX_BYTES = 2097152;

    /** @var string Aspect ratio of page and cover illustrations. */
    public const ASPECT = '4:3';

    /** @var string Aspect ratio of picture-pick options (square tiles). */
    public const OPTION_ASPECT = '1:1';

    /**
     * The voiceover speed sent to LMS Labs for a lesson's speaking rate.
     *
     * @param stdClass $book
     * @return string slow, normal or fast
     */
    public static function speed(stdClass $book): string {
        $rate = (float)$book->speakingrate;
        return $rate < 0.95 ? 'slow' : ($rate > 1.05 ? 'fast' : 'normal');
    }

    /**
     * The clips of one page, in playing order: part => text (cards, recap sentence, question, feedback).
     *
     * The recap sentence starts with its number in the recap (1 to 4), which the narrator reads in the lesson's
     * language, so no separate number clips are needed.
     *
     * @param stdClass $book
     * @param stdClass $page
     * @param int $position 0-based position of the page in the lesson
     * @param int $total number of pages in the lesson (0: count them)
     * @return array part => text
     */
    public static function clips(stdClass $book, stdClass $page, int $position, int $total = 0): array {
        global $DB;
        $out = [];
        foreach (VISUALLEARNING_CARDS as $card) {
            $text = self::clean((string)$page->{$card . 'text'});
            if ($text !== '') {
                $out[$card] = $text;
            }
        }
        if (!empty($book->enablerecap)) {
            $summary = self::clean((string)$page->summarytext) ?: self::clean((string)$page->concepttext);
            if ($summary !== '') {
                if ($total <= 0) {
                    $total = $DB->count_records('visuallearning_pages', ['visuallearningid' => $book->id]);
                }
                $out['summary'] = visuallearning_recap_number($position, $total) . '. ' . $summary;
            }
        }
        if (!empty($book->enablequiz) && ($q = question::of_page($page)) !== null) {
            // The question is read when it opens; the feedback after a right answer (never before: it explains it).
            $out['question'] = self::clean($q['prompt']);
            $feedback = self::clean($q['feedback']);
            if ($feedback !== '') {
                $out['feedback'] = $feedback;
            }
            // Read after a wrong answer, in the narrator's voice, when the lesson's language has the sentence.
            $retry = self::retry_text($book, $page);
            if ($retry !== null) {
                $out['retry'] = $retry;
            }
        }
        return $out;
    }

    /**
     * The sentence read after a wrong answer, in the lesson's language, or null when there is none in that language.
     *
     * It names the page by its title (not its number), so reordering pages does not change it.
     *
     * @param stdClass $book
     * @param stdClass $page
     * @return string|null
     */
    public static function retry_text(stdClass $book, stdClass $page): ?string {
        $lang = strtolower(str_replace('-', '_', (string)$book->language));
        $sm = get_string_manager();
        $title = self::clean((string)$page->title);
        $candidates = array_unique([$lang, strtok($lang, '_')]);
        foreach ($candidates as $code) {
            if ($code === 'en' || str_starts_with($code, 'en_')) {
                return self::clean($sm->get_string('retry_narration', 'mod_visuallearning', $title, 'en'));
            }
            if (!$sm->translation_exists($code, false)) {
                continue;
            }
            $strings = $sm->load_component_strings('mod_visuallearning', $code);
            $english = $sm->load_component_strings('mod_visuallearning', 'en');
            if (isset($strings['retry_narration']) && $strings['retry_narration'] !== ($english['retry_narration'] ?? '')) {
                return self::clean($sm->get_string('retry_narration', 'mod_visuallearning', $title, $code));
            }
        }
        // No sentence in this language: nothing is read (an English sentence in another voice would be wrong).
        return null;
    }

    /**
     * Whether a clip part may be made now. The wrong-answer clip needs LMS Labs to publish its slot first.
     *
     * @param string $part
     * @return bool
     */
    public static function part_available(string $part): bool {
        return $part !== 'retry' || \mod_visuallearning\local\ai\lmslabs::retry_supported();
    }

    /**
     * Text as read aloud: one line, no control characters, at most the longest clip.
     *
     * @param string $text
     * @return string
     */
    public static function clean(string $text): string {
        $text = trim(preg_replace('/\s+/u', ' ', preg_replace('/[^\P{Cc}\t\n]/u', '', $text) ?? '') ?? '');
        return \core_text::substr($text, 0, lmslabs::MAX_CLIP);
    }

    /**
     * The file name of a clip: its part, a hash of its text and a hash of the voice that reads it.
     *
     * @param stdClass $book
     * @param string $part
     * @param string $text
     * @return string
     */
    public static function clip_filename(stdClass $book, string $part, string $text): string {
        $voice = substr(sha1($book->language . '|' . $book->voice . '|' . self::speed($book)), 0, 10);
        return $part . '-' . sha1($text) . '-' . $voice . '.mp3';
    }

    /**
     * The clip learners hear for one part: the current one, or an older one with the same text (read in an
     * earlier voice or speed) until the new one has been made. Null when none matches the text.
     *
     * @param \context $context
     * @param stdClass $book
     * @param stdClass $page
     * @param string $part
     * @param string $text
     * @return \stored_file|null
     */
    public static function clip_file(
        \context $context,
        stdClass $book,
        stdClass $page,
        string $part,
        string $text
    ): ?\stored_file {
        $fs = get_file_storage();
        $name = self::clip_filename($book, $part, $text);
        $current = $fs->get_file($context->id, 'mod_visuallearning', self::AREA_AUDIO, (int)$page->id, '/', $name);
        if ($current) {
            return $current;
        }
        $prefix = $part . '-' . sha1($text) . '-';
        $sort = 'timemodified DESC';
        $files = $fs->get_area_files($context->id, 'mod_visuallearning', self::AREA_AUDIO, (int)$page->id, $sort, false);
        foreach ($files as $file) {
            if (str_starts_with($file->get_filename(), $prefix)) {
                return $file;
            }
        }
        return null;
    }

    /**
     * Whether the current clip of a part exists.
     *
     * @param \context $context
     * @param stdClass $book
     * @param stdClass $page
     * @param string $part
     * @param string $text
     * @return bool
     */
    public static function clip_current(\context $context, stdClass $book, stdClass $page, string $part, string $text): bool {
        $name = self::clip_filename($book, $part, $text);
        return get_file_storage()->file_exists($context->id, 'mod_visuallearning', self::AREA_AUDIO, (int)$page->id, '/', $name);
    }

    /**
     * Saves a delivered clip, then removes the older clips of the same part.
     *
     * @param \context $context
     * @param stdClass $book
     * @param int $pageid
     * @param string $part
     * @param string $text
     * @param string $mp3
     */
    public static function save_clip(
        \context $context,
        stdClass $book,
        int $pageid,
        string $part,
        string $text,
        string $mp3
    ): void {
        $name = self::clip_filename($book, $part, $text);
        self::save($context, self::AREA_AUDIO, $pageid, $name, $mp3, 'audio/mpeg');
        $files = get_file_storage()->get_area_files($context->id, 'mod_visuallearning', self::AREA_AUDIO, $pageid, 'id', false);
        foreach ($files as $file) {
            if (str_starts_with($file->get_filename(), $part . '-') && $file->get_filename() !== $name) {
                $file->delete();
            }
        }
    }

    /**
     * Renames every lesson's current pictures to the stems of today's prompts (after the prompt builder changes in an
     * upgrade), so pictures already made stay current and are never made or charged again.
     */
    public static function restamp_all(): void {
        global $DB;
        $fetch = lmslabs::$fetch;
        lmslabs::$fetch = false;
        try {
            foreach ($DB->get_recordset('visuallearning', null, 'id') as $book) {
                $cm = get_coursemodule_from_instance('visuallearning', $book->id, $book->course, false, IGNORE_MISSING);
                if ($cm) {
                    self::restamp($book, \context_module::instance($cm->id));
                }
            }
        } finally {
            lmslabs::$fetch = $fetch;
        }
    }

    /**
     * Renames one lesson's latest pictures (page, cover, option and card pictures) to their current prompt stems.
     *
     * @param stdClass $book
     * @param \context $context
     */
    public static function restamp(stdClass $book, \context $context): void {
        global $DB;
        $rename = function (?\stored_file $file, string $stem): void {
            if (!$file || str_starts_with($file->get_filename(), $stem . '.')) {
                return;
            }
            $name = $stem . '.' . pathinfo($file->get_filename(), PATHINFO_EXTENSION);
            if (
                !get_file_storage()->file_exists(
                    $file->get_contextid(),
                    'mod_visuallearning',
                    $file->get_filearea(),
                    $file->get_itemid(),
                    $file->get_filepath(),
                    $name
                )
            ) {
                $file->rename($file->get_filepath(), $name);
            }
        };
        $latest = function (string $area, int $itemid, string $prefix) use ($context): ?\stored_file {
            $files = get_file_storage()->get_area_files(
                $context->id,
                'mod_visuallearning',
                $area,
                $itemid,
                'timemodified DESC, id DESC',
                false
            );
            foreach ($files as $file) {
                if ($prefix === '' || str_starts_with($file->get_filename(), $prefix)) {
                    return $file;
                }
            }
            return null;
        };
        $rename($latest(self::AREA_COVER, 0, 'image-'), self::image_stem(self::image_prompt($book, null)));
        foreach ($DB->get_records('visuallearning_pages', ['visuallearningid' => $book->id]) as $page) {
            $rename($latest(self::AREA_IMAGE, (int)$page->id, 'image-'), self::image_stem(self::image_prompt($book, $page)));
            foreach (self::option_prompts($book, $page) as $option => $prompt) {
                $rename(
                    $latest(self::AREA_OPTION, (int)$page->id, 'option' . $option . '-'),
                    self::option_stem((int)$option, $prompt)
                );
            }
            $reference = '';
            foreach (self::card_prompts($book, $page) as $card => $prompt) {
                $file = $latest(self::AREA_CARD, (int)$page->id, 'card' . $card . '-');
                $rename($file, self::card_stem((int)$card, $prompt, $reference));
                $reference = $file ? $file->get_contenthash() : '';
            }
        }
    }

    /**
     * The full illustration prompt of a page, or of the cover (page null).
     *
     * @param stdClass $book
     * @param stdClass|null $page
     * @return string
     */
    public static function image_prompt(stdClass $book, ?stdClass $page): string {
        $scene = $page ? (string)$page->imageprompt : (string)$book->coverprompt;
        if (trim($scene) === '' && $page) {
            $scene = $page->title . '. ' . $page->actiontext;
        }
        return prompt_builder::image_prompt(
            $book,
            $scene,
            lmslabs::max_prompt(),
            self::ASPECT,
            $page ? trim((string)$page->title) : ''
        );
    }

    /**
     * The picture prompts of a page's picture-pick options: option number => full prompt. Empty when the page has
     * no picture question, or the lesson shows options as text cards.
     *
     * @param stdClass $book
     * @param stdClass $page
     * @return array int => string
     */
    public static function option_prompts(stdClass $book, stdClass $page): array {
        if (empty($book->enablequiz) || !question::pictures($book)) {
            return [];
        }
        $q = question::of_page($page);
        if ($q === null || $q['type'] !== question::PICK) {
            return [];
        }
        $out = [];
        foreach ($q['data']['options'] as $i => $option) {
            $scene = trim($option['image_prompt']) !== '' ? $option['image_prompt'] : $option['label'];
            $out[$i] = prompt_builder::image_prompt($book, $scene, lmslabs::max_prompt(), self::OPTION_ASPECT);
        }
        return $out;
    }

    /**
     * The file name stem of one option picture.
     *
     * @param int $option
     * @param string $prompt
     * @return string
     */
    public static function option_stem(int $option, string $prompt): string {
        return 'option' . $option . '-' . sha1($prompt);
    }

    /**
     * The picture learners see for one option: the latest one made for it, or null.
     *
     * @param \context $context
     * @param int $pageid
     * @param int $option
     * @return \stored_file|null
     */
    public static function option_file(\context $context, int $pageid, int $option): ?\stored_file {
        $files = self::option_files($context, $pageid, 'timemodified DESC, id DESC');
        foreach ($files as $file) {
            if (str_starts_with($file->get_filename(), 'option' . $option . '-')) {
                return $file;
            }
        }
        return null;
    }

    /**
     * The option pictures of a page.
     *
     * @param \context $context
     * @param int $pageid
     * @param string $sort
     * @return \stored_file[]
     */
    protected static function option_files(\context $context, int $pageid, string $sort = 'id'): array {
        return get_file_storage()->get_area_files($context->id, 'mod_visuallearning', self::AREA_OPTION, $pageid, $sort, false);
    }

    /**
     * Whether the picture made from this prompt exists for an option.
     *
     * @param \context $context
     * @param int $pageid
     * @param int $option
     * @param string $prompt
     * @return bool
     */
    public static function option_current(\context $context, int $pageid, int $option, string $prompt): bool {
        $stem = self::option_stem($option, $prompt) . '.';
        foreach (self::option_files($context, $pageid) as $file) {
            if (str_starts_with($file->get_filename(), $stem)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Saves a delivered option picture, then removes the older pictures of the same option.
     *
     * @param \context $context
     * @param int $pageid
     * @param int $option
     * @param string $prompt
     * @param string $bytes
     * @param string $ext
     */
    public static function save_option(
        \context $context,
        int $pageid,
        int $option,
        string $prompt,
        string $bytes,
        string $ext
    ): void {
        $name = self::option_stem($option, $prompt) . '.' . $ext;
        $mimes = ['png' => 'image/png', 'webp' => 'image/webp', 'jpg' => 'image/jpeg'];
        self::save($context, self::AREA_OPTION, $pageid, $name, $bytes, $mimes[$ext]);
        foreach (self::option_files($context, $pageid) as $file) {
            if (str_starts_with($file->get_filename(), 'option' . $option . '-') && $file->get_filename() !== $name) {
                $file->delete();
            }
        }
    }

    /**
     * The full prompts of a page's three card pictures (empty when the lesson is not in "one picture per card" or the
     * page has no card prompts). Card 1 is a picture like any other; cards 2 and 3 edit the picture before.
     *
     * @param stdClass $book
     * @param stdClass $page
     * @return array card number (1-3) => full prompt
     */
    public static function card_prompts(stdClass $book, stdClass $page): array {
        if (picture_modes::of($book) !== picture_modes::SEQUENCE || !picture_modes::has_sequence($page)) {
            return [];
        }
        $out = [];
        foreach (picture_modes::card_prompts($page) as $i => $scene) {
            $out[$i + 1] = $i === 0 ? prompt_builder::image_prompt(
                $book,
                $scene,
                lmslabs::max_prompt(),
                self::ASPECT,
                trim((string)$page->title)
            )
                : prompt_builder::edit_prompt($book, $scene, lmslabs::max_prompt());
        }
        return $out;
    }

    /**
     * The chain of a page's card pictures: for each card, its prompt, the picture it edits (content hash of the
     * current picture of the card before; '' for card 1) and its current picture, or null when it must be made.
     *
     * A card picture is current only when it was made from this prompt AND from the current picture before it, so a new
     * picture for card 1 makes cards 2 and 3 out of date too.
     *
     * @param \context $context
     * @param stdClass $book
     * @param stdClass $page
     * @return array card => ['prompt', 'reference' (content hash or ''), 'file' (stored_file|null)]
     */
    public static function card_chain(\context $context, stdClass $book, stdClass $page): array {
        $out = [];
        $reference = '';
        foreach (self::card_prompts($book, $page) as $card => $prompt) {
            $file = null;
            if ($card === 1 || $reference !== '') {
                $name = self::card_stem($card, $prompt, $reference);
                foreach (self::card_files($context, (int)$page->id) as $candidate) {
                    if (str_starts_with($candidate->get_filename(), $name . '.')) {
                        $file = $candidate;
                    }
                }
            }
            $out[$card] = ['prompt' => $prompt, 'reference' => $card === 1 ? '' : $reference, 'file' => $file];
            $reference = $file ? $file->get_contenthash() : '';
        }
        return $out;
    }

    /**
     * File name stem of a card picture: its card, its prompt and the picture it edits.
     *
     * @param int $card
     * @param string $prompt
     * @param string $reference content hash of the picture it edits, '' for card 1
     * @return string
     */
    public static function card_stem(int $card, string $prompt, string $reference): string {
        return 'card' . $card . '-' . sha1($prompt . '|' . $reference);
    }

    /**
     * Every card picture of a page.
     *
     * @param \context $context
     * @param int $pageid
     * @param string $sort
     * @return \stored_file[]
     */
    public static function card_files(\context $context, int $pageid, string $sort = 'id'): array {
        return get_file_storage()->get_area_files($context->id, 'mod_visuallearning', self::AREA_CARD, $pageid, $sort, false);
    }

    /**
     * The picture learners see for one card: the latest made for it, or null.
     *
     * @param \context $context
     * @param int $pageid
     * @param int $card
     * @return \stored_file|null
     */
    public static function card_file(\context $context, int $pageid, int $card): ?\stored_file {
        foreach (self::card_files($context, $pageid, 'timemodified DESC, id DESC') as $file) {
            if (str_starts_with($file->get_filename(), 'card' . $card . '-')) {
                return $file;
            }
        }
        return null;
    }

    /**
     * A card picture by content hash (the picture a later card edits).
     *
     * @param \context $context
     * @param int $pageid
     * @param string $contenthash
     * @return \stored_file|null
     */
    public static function card_by_hash(\context $context, int $pageid, string $contenthash): ?\stored_file {
        foreach (self::card_files($context, $pageid) as $file) {
            if ($file->get_contenthash() === $contenthash) {
                return $file;
            }
        }
        return null;
    }

    /**
     * Saves a delivered card picture; older pictures of that card are removed.
     *
     * @param \context $context
     * @param int $pageid
     * @param int $card
     * @param string $prompt
     * @param string $reference content hash of the picture it edits, '' for card 1
     * @param string $bytes
     * @param string $ext
     */
    public static function save_card(
        \context $context,
        int $pageid,
        int $card,
        string $prompt,
        string $reference,
        string $bytes,
        string $ext
    ): void {
        $name = self::card_stem($card, $prompt, $reference) . '.' . $ext;
        $mimes = ['png' => 'image/png', 'webp' => 'image/webp', 'jpg' => 'image/jpeg'];
        self::save($context, self::AREA_CARD, $pageid, $name, $bytes, $mimes[$ext]);
        foreach (self::card_files($context, $pageid) as $file) {
            if (str_starts_with($file->get_filename(), 'card' . $card . '-') && $file->get_filename() !== $name) {
                $file->delete();
            }
        }
    }

    /**
     * The brief of a page's animated SVG scene, or '' when the lesson does not use animated SVG scenes.
     *
     * @param stdClass $book
     * @param stdClass $page
     * @return string
     */
    public static function svg_prompt(stdClass $book, stdClass $page): string {
        if (picture_modes::of($book) !== picture_modes::SVG || scene_plan::is_none($page)) {
            return '';
        }
        return prompt_builder::svg_prompt($book, $page);
    }

    /**
     * What a page's scene is made from: its cards, its plan and the lesson inputs that change the drawing. A scene
     * stays current while these stay the same, even when the wording of the brief changes in a plugin update.
     *
     * @param stdClass $book
     * @param stdClass $page
     * @return string 40 hex characters
     */
    public static function svg_key(stdClass $book, stdClass $page): string {
        return sha1(json_encode([
            'svg-1', (string)$page->title, (string)$page->concepttext, (string)$page->actiontext, (string)$page->outcometext,
            (string)($page->sceneplan ?? ''), (string)($book->scenestyle ?? ''), (string)$book->language,
            learner_levels::of($book), visual_styles::of($book) === 'whiteboard' ? 'sketch' : 'clean',
            approaches::of($book)->key(), trim((string)($book->imagestyle ?? '')),
        ], JSON_UNESCAPED_UNICODE));
    }

    /**
     * The id an animated SVG scene of a page is scoped to.
     *
     * @param int $pageid
     * @return string
     */
    public static function svg_scope(int $pageid): string {
        return 'vls' . $pageid;
    }

    /**
     * The animated SVG scene learners see: the latest one saved for the page, or null.
     *
     * @param \context $context
     * @param int $pageid
     * @return \stored_file|null
     */
    public static function svg_file(\context $context, int $pageid): ?\stored_file {
        return self::image_file($context, self::AREA_SVG, $pageid);
    }

    /**
     * Whether the page's animated SVG scene was made from these inputs (see svg_key()).
     *
     * @param \context $context
     * @param int $pageid
     * @param string $key
     * @return bool
     */
    public static function svg_current(\context $context, int $pageid, string $key): bool {
        if ($key === '') {
            return false;
        }
        $files = get_file_storage()->get_area_files($context->id, 'mod_visuallearning', self::AREA_SVG, $pageid, 'id', false);
        foreach ($files as $file) {
            if ($file->get_filename() === 'scene-' . $key . '.svg') {
                return true;
            }
        }
        // A scene saved before 1.8 (named after its brief) counts as current until the page is made again.
        foreach ($files as $file) {
            if (str_starts_with($file->get_filename(), 'scene-')) {
                return false;
            }
        }
        return (bool)$files;
    }

    /**
     * Cleans and saves an animated SVG scene for a page (older ones are removed).
     *
     * @param \context $context
     * @param int $pageid
     * @param string $key what it was made from (svg_key())
     * @param string $svg the SVG as delivered or pasted
     * @return bool false when it is not a usable SVG (nothing is saved)
     */
    public static function save_svg(\context $context, int $pageid, string $key, string $svg): bool {
        $clean = svg_sanitiser::clean($svg, self::svg_scope($pageid));
        if ($clean === null) {
            return false;
        }
        $name = 'scene-' . $key . '.svg';
        self::save($context, self::AREA_SVG, $pageid, $name, $clean, 'image/svg+xml');
        foreach (
            get_file_storage()->get_area_files(
                $context->id,
                'mod_visuallearning',
                self::AREA_SVG,
                $pageid,
                'id',
                false
            ) as $file
        ) {
            if ($file->get_filename() !== $name) {
                $file->delete();
            }
        }
        return true;
    }

    /**
     * Replaces a stored scene's content in place (same name, so it still counts as made from the same inputs), for a
     * change a teacher makes to an already cleaned scene (1.14.0: taking Try it off a page).
     *
     * @param \context $context
     * @param int $pageid
     * @param string $name the scene's file name
     * @param string $svg the changed scene, already clean
     */
    public static function replace_svg(\context $context, int $pageid, string $name, string $svg): void {
        self::save($context, self::AREA_SVG, $pageid, $name, $svg, 'image/svg+xml');
    }

    /**
     * Whether teachers' own HTML may be shown in place of page pictures on this site.
     *
     * @return bool
     */
    public static function html_enabled(): bool {
        $value = get_config('mod_visuallearning', 'allowcustomhtml');
        // On unless an administrator has switched it off.
        return $value === false || $value === null || (bool)$value;
    }

    /**
     * The teacher's own HTML shown in place of the page picture, or null (also null when the site has switched it off).
     *
     * @param \context $context
     * @param int $pageid
     * @param bool $evenifdisabled return it even when the site setting is off (the teacher's own screens)
     * @return \stored_file|null
     */
    public static function html_file(\context $context, int $pageid, bool $evenifdisabled = false): ?\stored_file {
        if (!$evenifdisabled && !self::html_enabled()) {
            return null;
        }
        return self::image_file($context, self::AREA_HTML, $pageid);
    }

    /**
     * Checks a teacher's HTML before it is saved.
     *
     * The HTML is not cleaned: it runs in a sandboxed frame with an origin of its own, so its scripts cannot reach
     * Moodle. It only has to be a single, reasonably sized HTML document.
     *
     * @param string $html
     * @return string|null the language string key of the problem, or null when it can be saved
     */
    public static function html_problem(string $html): ?string {
        if (trim($html) === '') {
            return 'customhtml_err_empty';
        }
        if (strlen($html) > self::HTML_MAX_BYTES) {
            return 'customhtml_err_size';
        }
        if (!preg_match('/<\s*(html|body|div|svg|canvas|script|style|section|main|p|h[1-6]|table|span)\b/i', $html)) {
            return 'customhtml_err_nothtml';
        }
        return null;
    }

    /**
     * Saves a teacher's own HTML for a page (replacing any earlier one). The file name carries a hash of the HTML so
     * browsers never show an old copy.
     *
     * @param \context $context
     * @param int $pageid
     * @param string $html
     * @return \stored_file
     */
    public static function save_html(\context $context, int $pageid, string $html): \stored_file {
        // A complete document, so the browser reads it as UTF-8 even when the paste is only a fragment.
        if (!preg_match('/<!doctype|<html\b/i', $html)) {
            $html = "<!doctype html>\n<html><head><meta charset=\"utf-8\">" .
                "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\"></head><body>\n" . $html .
                "\n</body></html>\n";
        }
        $name = 'page-' . substr(sha1($html), 0, 16) . '.html';
        self::delete_html($context, $pageid);
        self::save($context, self::AREA_HTML, $pageid, $name, $html, 'text/html');
        return self::image_file($context, self::AREA_HTML, $pageid);
    }

    /**
     * Removes the teacher's own HTML from a page (the page shows its picture again).
     *
     * @param \context $context
     * @param int $pageid
     */
    public static function delete_html(\context $context, int $pageid): void {
        get_file_storage()->delete_area_files($context->id, 'mod_visuallearning', self::AREA_HTML, $pageid);
    }

    /**
     * The file name stem of an illustration: a hash of its full prompt.
     *
     * @param string $prompt
     * @return string
     */
    public static function image_stem(string $prompt): string {
        return 'image-' . sha1($prompt);
    }

    /**
     * The illustration learners see: the current one, or the latest earlier one until a new one has been made.
     *
     * @param \context $context
     * @param string $area image or cover
     * @param int $itemid
     * @return \stored_file|null
     */
    public static function image_file(\context $context, string $area, int $itemid): ?\stored_file {
        $sort = 'timemodified DESC, id DESC';
        $files = get_file_storage()->get_area_files($context->id, 'mod_visuallearning', $area, $itemid, $sort, false);
        return $files ? reset($files) : null;
    }

    /**
     * Whether the current illustration (made from this prompt) exists.
     *
     * @param \context $context
     * @param string $area
     * @param int $itemid
     * @param string $prompt
     * @return bool
     */
    public static function image_current(\context $context, string $area, int $itemid, string $prompt): bool {
        $stem = self::image_stem($prompt);
        foreach (get_file_storage()->get_area_files($context->id, 'mod_visuallearning', $area, $itemid, 'id', false) as $file) {
            if (str_starts_with($file->get_filename(), $stem . '.')) {
                return true;
            }
        }
        return false;
    }

    /**
     * Saves a delivered illustration, then removes the older ones of the same item.
     *
     * @param \context $context
     * @param string $area
     * @param int $itemid
     * @param string $prompt
     * @param string $bytes
     * @param string $ext png, webp or jpg
     */
    public static function save_image(
        \context $context,
        string $area,
        int $itemid,
        string $prompt,
        string $bytes,
        string $ext
    ): void {
        $name = self::image_stem($prompt) . '.' . $ext;
        $mimes = ['png' => 'image/png', 'webp' => 'image/webp', 'jpg' => 'image/jpeg', 'svg' => 'image/svg+xml'];
        self::save($context, $area, $itemid, $name, $bytes, $mimes[$ext]);
        foreach (get_file_storage()->get_area_files($context->id, 'mod_visuallearning', $area, $itemid, 'id', false) as $file) {
            if ($file->get_filename() !== $name) {
                $file->delete();
            }
        }
    }

    /**
     * The picture format of some bytes, or '' when they are not a PNG, WebP, JPEG or a cleaned SVG.
     *
     * @param string $bytes
     * @return string png, webp, jpg, svg or ''
     */
    public static function image_type(string $bytes): string {
        if (str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            return 'png';
        }
        if (str_starts_with($bytes, "\xff\xd8\xff")) {
            return 'jpg';
        }
        if (substr($bytes, 0, 4) === 'RIFF' && substr($bytes, 8, 4) === 'WEBP') {
            return 'webp';
        }
        // A still drawn as SVG (already cleaned by svg_sanitiser, so it starts with the svg element itself).
        if (str_starts_with($bytes, '<svg ') && str_ends_with(rtrim($bytes), '</svg>')) {
            return 'svg';
        }
        return '';
    }

    /**
     * Whether bytes are MP3 audio (an ID3 tag or an MPEG audio frame) of at most 4 MB.
     *
     * @param string $bytes
     * @return bool
     */
    public static function is_mp3(string $bytes): bool {
        if ($bytes === '' || strlen($bytes) > 4 * 1048576) {
            return false;
        }
        $frame = strlen($bytes) > 1 && ord($bytes[0]) === 255 && (ord($bytes[1]) & 0xe0) === 0xe0;
        return substr($bytes, 0, 3) === 'ID3' || $frame;
    }

    /**
     * Stores one file (replacing a file of the same name).
     *
     * @param \context $context
     * @param string $area
     * @param int $itemid
     * @param string $name
     * @param string $content
     * @param string $mime
     */
    protected static function save(
        \context $context,
        string $area,
        int $itemid,
        string $name,
        string $content,
        string $mime
    ): void {
        $fs = get_file_storage();
        if ($old = $fs->get_file($context->id, 'mod_visuallearning', $area, $itemid, '/', $name)) {
            $old->delete();
        }
        // Everything stored here except the teacher's own HTML is made by LMS Labs AI: mark it as AI-generated in a
        // machine-readable way (EU AI Act, Article 50(2)), keeping any marking the file already carries.
        if ($area !== self::AREA_HTML && ai_marking::enabled()) {
            $kind = ['audio' => 'voice', self::AREA_SVG => 'animation'][$area] ?? 'picture';
            $content = ai_marking::mark($content, $mime, ai_marking::provenance($kind));
        }
        $fs->create_file_from_string(
            ['contextid' => $context->id, 'component' => 'mod_visuallearning', 'filearea' => $area, 'itemid' => $itemid,
                'filepath' => '/', 'filename' => $name, 'mimetype' => $mime],
            $content
        );
    }

    /**
     * What a lesson still needs (or everything, for a full remake), as request plans.
     *
     * @param stdClass $book
     * @param \context $context
     * @param string $scope missing or all
     * @param int $pageid 0 for every page
     * @param string[] $kinds image, option, cover and/or voice
     * @return array list of ['operation', 'targetid', 'part', 'text' (voice) or 'prompt' (image, option, cover)]
     */
    public static function plan(stdClass $book, \context $context, string $scope, int $pageid, array $kinds): array {
        $out = [];
        $position = 0;
        $pages = visuallearning_get_pages((int)$book->id);
        foreach ($pages as $page) {
            $index = $position++;
            if ($pageid && (int)$page->id !== $pageid) {
                continue;
            }
            if (in_array('image', $kinds, true)) {
                $prompt = self::image_prompt($book, $page);
                if ($scope === 'all' || !self::image_current($context, self::AREA_IMAGE, (int)$page->id, $prompt)) {
                    $out[] = ['operation' => 'image', 'targetid' => (int)$page->id, 'part' => '', 'prompt' => $prompt];
                }
            }
            if (in_array('option', $kinds, true)) {
                foreach (self::option_prompts($book, $page) as $option => $prompt) {
                    if ($scope === 'all' || !self::option_current($context, (int)$page->id, $option, $prompt)) {
                        $out[] = ['operation' => 'option', 'targetid' => (int)$page->id, 'part' => (string)$option,
                            'prompt' => $prompt, 'force' => $scope === 'all'];
                    }
                }
            }
            if (in_array('card', $kinds, true) && !empty($page->bundleid)) {
                // Made in order; a card whose picture before is still to be made waits for it when sent.
                $remake = $scope === 'all';
                foreach (self::card_chain($context, $book, $page) as $card => $link) {
                    $remake = $remake || $link['file'] === null;
                    if ($remake) {
                        $out[] = ['operation' => 'card', 'targetid' => (int)$page->id, 'part' => (string)$card,
                            'prompt' => $link['prompt'], 'force' => $scope === 'all'];
                    }
                }
            }
            if (in_array('animation', $kinds, true) && ($svgprompt = self::svg_prompt($book, $page)) !== '') {
                $svgkey = self::svg_key($book, $page);
                if ($scope === 'all' || !self::svg_current($context, (int)$page->id, $svgkey)) {
                    $out[] = ['operation' => 'animation', 'targetid' => (int)$page->id, 'part' => '',
                        'prompt' => $svgprompt, 'key' => $svgkey, 'force' => $scope === 'all'];
                }
            }
            if (in_array('voice', $kinds, true)) {
                foreach (self::clips($book, $page, $index, count($pages)) as $part => $text) {
                    if (!self::part_available($part)) {
                        continue;
                    }
                    if ($scope === 'all' || !self::clip_current($context, $book, $page, $part, $text)) {
                        $out[] = ['operation' => 'voice', 'targetid' => (int)$page->id, 'part' => $part, 'text' => $text,
                            'force' => $scope === 'all'];
                    }
                }
            }
        }
        if (in_array('cover', $kinds, true) && !$pageid && trim((string)$book->coverprompt) !== '') {
            $prompt = self::image_prompt($book, null);
            if ($scope === 'all' || !self::image_current($context, self::AREA_COVER, 0, $prompt)) {
                $out[] = ['operation' => 'cover', 'targetid' => 0, 'part' => '', 'prompt' => $prompt];
            }
        }
        return $out;
    }

    /**
     * Brings the stored media statuses of a lesson up to date with its files and LMS Labs requests.
     *
     * @param stdClass $book
     * @param \context $context
     */
    public static function refresh(stdClass $book, \context $context): void {
        global $DB;
        $open = [];
        $failed = [];
        foreach ($DB->get_records('visuallearning_aireq', ['visuallearningid' => $book->id], 'id ASC') as $row) {
            $kind = ['voice' => 'audio', 'option' => 'image', 'card' => 'image', 'animation' => 'image'][$row->operation]
                ?? $row->operation;
            $key = $kind . ':' . $row->targetid;
            if (in_array($row->status, ['pending', 'uncertain'], true)) {
                $open[$key] = true;
            }
            $failed[$key] = in_array($row->status, ['failed', 'lost', 'conflict', 'expired'], true);
        }
        $state = function (bool $current, string $key) use ($open, $failed): int {
            if ($current) {
                return VISUALLEARNING_MEDIA_READY;
            }
            if (!empty($open[$key])) {
                return VISUALLEARNING_MEDIA_QUEUED;
            }
            return !empty($failed[$key]) ? VISUALLEARNING_MEDIA_FAILED : VISUALLEARNING_MEDIA_PENDING;
        };
        $position = 0;
        $pages = visuallearning_get_pages((int)$book->id);
        foreach ($pages as $page) {
            $index = $position++;
            $prompt = self::image_prompt($book, $page);
            $pictures = self::image_current($context, self::AREA_IMAGE, (int)$page->id, $prompt);
            foreach (self::option_prompts($book, $page) as $option => $optionprompt) {
                $pictures = $pictures && self::option_current($context, (int)$page->id, $option, $optionprompt);
            }
            if (!empty($page->bundleid)) {
                foreach (self::card_chain($context, $book, $page) as $link) {
                    $pictures = $pictures && $link['file'] !== null;
                }
            }
            if (($svgprompt = self::svg_prompt($book, $page)) !== '') {
                $pictures = $pictures && self::svg_current($context, (int)$page->id, self::svg_key($book, $page));
            }
            $image = $state($pictures, 'image:' . $page->id);
            $allclips = true;
            foreach (self::clips($book, $page, $index, count($pages)) as $part => $text) {
                if (!self::part_available($part)) {
                    continue;
                }
                $allclips = $allclips && self::clip_current($context, $book, $page, $part, $text);
            }
            $audio = $state($allclips, 'audio:' . $page->id);
            if ((int)$page->imagestatus !== $image || (int)$page->audiostatus !== $audio) {
                $DB->update_record('visuallearning_pages', (object)['id' => $page->id, 'imagestatus' => $image,
                    'audiostatus' => $audio]);
            }
        }
        $cover = trim((string)$book->coverprompt) === '' ? VISUALLEARNING_MEDIA_PENDING
            : $state(self::image_current($context, self::AREA_COVER, 0, self::image_prompt($book, null)), 'cover:0');
        if ((int)$book->coverstatus !== $cover) {
            $DB->set_field('visuallearning', 'coverstatus', $cover, ['id' => $book->id]);
        }
    }
}
