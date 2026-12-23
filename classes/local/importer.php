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

/**
 * Validates and imports the pages JSON written by the page writer (Claude at LMS Labs), and pages added by hand.
 *
 * @package    mod_visuallearning
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class importer {
    /**
     * Append a confirmed manually written slide without replacing existing content.
     *
     * @param \stdClass $book Activity
     * @param array $page Confirmed page and purchased bundle identity
     * @param \context_module $context Activity context
     */
    public static function append(\stdClass $book, array $page, \context_module $context): void {
        global $DB;
        $number = (int)$DB->get_field_sql(
            'SELECT MAX(pagenum) FROM {visuallearning_pages} WHERE visuallearningid = ?',
            [$book->id]
        ) + 1;
        $DB->insert_record('visuallearning_pages', (object)(
            question::to_fields($page['question'] ?? null) + ($page['_bundle'] ?? []) + [
                'visuallearningid' => $book->id, 'pagenum' => $number, 'title' => $page['title'],
                'concepttext' => $page['concept'], 'actiontext' => $page['action'], 'outcometext' => $page['outcome'],
                'concepttitle' => $page['concept_title'] ?? '', 'actiontitle' => $page['action_title'] ?? '',
                'outcometitle' => $page['outcome_title'] ?? '',
                'imageprompt' => $page['image_prompt'], 'alttext' => $page['alt_text'], 'summarytext' => $page['summary'],
                'outcomes' => self::outcome_field($book, $page),
                'imagestatus' => VISUALLEARNING_MEDIA_PENDING, 'audiostatus' => VISUALLEARNING_MEDIA_PENDING,
                'timemodified' => time(),
            ] + self::picture_fields($page)
        ));
    }

    /**
     * The stored outcome ids for a parsed page: its codes mapped to the lesson's linked outcomes (unknown codes dropped).
     *
     * @param \stdClass $book
     * @param array $page
     * @param \stdClass[]|null $linked The lesson's outcomes, when already known
     * @return string|null
     */
    public static function outcome_field(\stdClass $book, array $page, ?array $linked = null): ?string {
        $codes = $page['outcomes'] ?? [];
        if (!$codes) {
            return null;
        }
        return outcomes::to_field(outcomes::codes_to_ids($codes, $linked ?? outcomes::for_book($book)));
    }

    /**
     * The per-card picture prompts and the diagram of a parsed page, as stored.
     *
     * @param array $page
     * @return array
     */
    public static function picture_fields(array $page): array {
        $cards = $page['card_image_prompts'] ?? [];
        $diagram = $page['diagram'] ?? null;
        return [
            'cardprompts' => count($cards) === picture_modes::CARDS ? json_encode($cards, JSON_UNESCAPED_UNICODE) : null,
            'diagram' => is_array($diagram) ? diagram::json($diagram) : null,
            'sceneplan' => scene_plan::json($page['scene_plan'] ?? null),
            'explainer' => explainer::json($page['explainer'] ?? null),
        ];
    }

    /**
     * Three card picture prompts, or none.
     *
     * @param mixed $list
     * @return string[]
     */
    public static function card_prompts($list): array {
        if (!is_array($list)) {
            return [];
        }
        $out = [];
        foreach (array_slice(array_values($list), 0, picture_modes::CARDS) as $prompt) {
            $text = is_string($prompt) ? \core_text::substr(self::clean($prompt), 0, 600) : '';
            if ($text === '') {
                return [];
            }
            $out[] = $text;
        }
        return count($out) === picture_modes::CARDS ? $out : [];
    }
    /**
     * Parse and validate pasted text.
     *
     * @param string $raw
     * @param int $maxpages
     * @return array [array|null $data, string[] $errors, string[] $warnings]
     */
    public static function parse(string $raw, int $maxpages): array {
        $errors = [];
        $warnings = [];
        $json = self::extract_json($raw);
        if ($json === null) {
            return [null, [get_string('import_nojson', 'mod_visuallearning')], []];
        }
        $data = json_decode($json, true);
        if (!is_array($data)) {
            // Common model slip: trailing commas.
            $data = json_decode(preg_replace('/,\s*([\]}])/', '$1', $json), true);
        }
        if (!is_array($data)) {
            return [null, [get_string('import_invalidjson', 'mod_visuallearning', json_last_error_msg())], []];
        }
        if (empty($data['pages']) || !is_array($data['pages'])) {
            return [null, [get_string('import_nopages', 'mod_visuallearning')], []];
        }

        $pages = [];
        foreach (array_values($data['pages']) as $i => $p) {
            $n = $i + 1;
            if (!is_array($p)) {
                $errors[] = get_string('import_badpage', 'mod_visuallearning', $n);
                continue;
            }
            $page = [
                'title' => self::clean($p['title'] ?? ''),
                'concept' => self::clean($p['concept'] ?? ''),
                'concept_title' => \core_text::substr(self::clean($p['concept_title'] ?? ''), 0, 255),
                'action' => self::clean($p['action'] ?? ''),
                'action_title' => \core_text::substr(self::clean($p['action_title'] ?? ''), 0, 255),
                'outcome' => self::clean($p['outcome'] ?? ''),
                'outcome_title' => \core_text::substr(self::clean($p['outcome_title'] ?? ''), 0, 255),
                'image_prompt' => self::clean($p['image_prompt'] ?? ''),
                'alt_text' => self::clean($p['alt_text'] ?? ''),
                'summary' => self::clean($p['summary'] ?? ''),
                'outcomes' => outcomes::clean_codes($p['outcomes'] ?? []),
                'question' => question::from_ai($p),
                'card_image_prompts' => self::card_prompts($p['card_image_prompts'] ?? null),
                'diagram' => diagram::clean($p['diagram'] ?? null),
                // Either "scene" (1.8; null = nothing to animate) or "scene_plan" (1.7.2).
                'scene_plan' => array_key_exists('scene', $p)
                    ? ($p['scene'] === null ? scene_plan::NONE : scene_plan::clean($p['scene']))
                    : scene_plan::clean($p['scene_plan'] ?? null),
                // Motion Explainer beats (1.16.0); a page without usable beats is drawn from its own cards.
                'explainer' => explainer::clean($p['explainer'] ?? null),
            ];
            if ((!empty($p['scene']) || !empty($p['scene_plan'])) && $page['scene_plan'] === null) {
                // A plan that cannot be used is left out: the scene is drawn from the cards alone.
                $warnings[] = get_string('import_badsceneplan', 'mod_visuallearning', $n);
            }
            foreach (['title', 'concept', 'action', 'outcome', 'image_prompt'] as $key) {
                if ($page[$key] === '') {
                    $errors[] = get_string('import_missingfield', 'mod_visuallearning', (object)['page' => $n, 'field' => $key]);
                }
            }
            if ($page['alt_text'] === '') {
                $page['alt_text'] = $page['title'];
            }
            if ($page['summary'] === '') {
                $page['summary'] = $page['concept'];
            }
            if ($page['question'] === null) {
                $given = is_array($p['question'] ?? null) || trim((string)($p['tf_statement'] ?? '')) !== '';
                $warnings[] = get_string($given ? 'import_badquestion' : 'import_notf', 'mod_visuallearning', $n);
            }
            $page['title'] = \core_text::substr($page['title'], 0, 255);
            foreach (['concept', 'action', 'outcome', 'summary'] as $key) {
                // Each card is read as one voiceover clip, which has a maximum length.
                if (\core_text::strlen($page[$key]) > \mod_visuallearning\local\ai\lmslabs::MAX_CLIP) {
                    $page[$key] = self::shorten($page[$key], \mod_visuallearning\local\ai\lmslabs::MAX_CLIP);
                    $warnings[] = get_string('import_shortened', 'mod_visuallearning', (object)['page' => $n, 'field' => $key]);
                }
            }
            $pages[] = $page;
        }
        if (count($pages) > $maxpages) {
            $warnings[] = get_string(
                'import_truncated',
                'mod_visuallearning',
                (object)['found' => count($pages), 'max' => $maxpages]
            );
            $pages = array_slice($pages, 0, $maxpages);
        }

        $chars = [];
        if (!empty($data['characters']) && is_array($data['characters'])) {
            foreach ($data['characters'] as $c) {
                if (is_array($c) && !empty($c['name'])) {
                    $chars[] = ['name' => self::clean($c['name']), 'description' => self::clean($c['description'] ?? '')];
                }
            }
        }

        $result = [
            'book_title' => self::clean($data['book_title'] ?? ''),
            'industry' => self::clean($data['industry'] ?? ''),
            'subindustry' => self::clean($data['subindustry'] ?? ''),
            'style_guide' => self::clean($data['style_guide'] ?? ''),
            'characters' => $chars,
            'cover_image_prompt' => self::clean($data['cover_image_prompt'] ?? ''),
            'scene_style' => scene_plan::clean_style($data['scene_style'] ?? null),
            'pages' => $pages,
        ];
        return [$errors ? null : $result, $errors, $warnings];
    }

    /**
     * Replace the lesson's pages with the imported ones.
     *
     * @param \stdClass $book
     * @param array $data Parsed data from parse().
     * @param \context_module $context
     */
    public static function import(\stdClass $book, array $data, \context_module $context): void {
        global $DB;
        $transaction = $DB->start_delegated_transaction();

        $DB->delete_records('visuallearning_progress', ['visuallearningid' => $book->id]);
        $DB->delete_records('visuallearning_pages', ['visuallearningid' => $book->id]);
        $fs = get_file_storage();
        foreach (['image', 'audio', 'cover', media::AREA_OPTION, media::AREA_CARD, media::AREA_SVG] as $area) {
            $fs->delete_area_files($context->id, 'mod_visuallearning', $area);
        }

        $update = (object)[
            'id' => $book->id,
            'styleguide' => $data['style_guide'],
            'characters' => json_encode($data['characters']),
            'coverprompt' => $data['cover_image_prompt'],
            'scenestyle' => scene_plan::style_json($data['scene_style'] ?? null),
            'coverstatus' => VISUALLEARNING_MEDIA_PENDING,
            'covererror' => null,
            'timemodified' => time(),
        ];
        if (trim((string)$book->industry) === '' && $data['industry'] !== '') {
            $update->industry = \core_text::substr($data['industry'], 0, 255);
        }
        if (trim((string)$book->subindustry) === '' && $data['subindustry'] !== '') {
            $update->subindustry = \core_text::substr($data['subindustry'], 0, 255);
        }
        $DB->update_record('visuallearning', $update);

        $linked = outcomes::for_book($book);
        $n = 1;
        foreach ($data['pages'] as $p) {
            $DB->insert_record(
                'visuallearning_pages',
                (object)(question::to_fields($p['question'] ?? null) + ($p['_bundle'] ?? []) + [
                    'visuallearningid' => $book->id,
                    'pagenum' => $n++,
                    'title' => $p['title'],
                    'concepttext' => $p['concept'],
                    'concepttitle' => $p['concept_title'] ?? '',
                    'actiontext' => $p['action'],
                    'actiontitle' => $p['action_title'] ?? '',
                    'outcometext' => $p['outcome'],
                    'outcometitle' => $p['outcome_title'] ?? '',
                    'imageprompt' => $p['image_prompt'],
                    'alttext' => $p['alt_text'],
                    'summarytext' => $p['summary'],
                    'outcomes' => self::outcome_field($book, $p, $linked),
                    'imagestatus' => VISUALLEARNING_MEDIA_PENDING,
                    'audiostatus' => VISUALLEARNING_MEDIA_PENDING,
                    'timemodified' => time(),
                ] + self::picture_fields($p)),
            );
        }
        $transaction->allow_commit();
    }

    /**
     * Pull the JSON object out of a model reply (handles code fences and chatter).
     *
     * @param string $raw
     * @return string|null
     */
    public static function extract_json(string $raw): ?string {
        $raw = trim($raw);
        // Strip a UTF-8 BOM and smart quotes models sometimes use around keys.
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        if (preg_match('/\x60{3}(?:json)?\s*(\{.*\})\s*\x60{3}/s', $raw, $m)) {
            return $m[1];
        }
        $start = strpos($raw, '{');
        $end = strrpos($raw, '}');
        if ($start === false || $end === false || $end <= $start) {
            return null;
        }
        return substr($raw, $start, $end - $start + 1);
    }

    /**
     * Shortens text to at most $max characters, at the end of a sentence where possible, else at a space.
     *
     * @param string $text
     * @param int $max
     * @return string
     */
    public static function shorten(string $text, int $max): string {
        if (\core_text::strlen($text) <= $max) {
            return $text;
        }
        $cut = \core_text::substr($text, 0, $max);
        if (preg_match('/^(.*[.!?…。！？])\s/us', $cut . ' ', $m) && \core_text::strlen($m[1]) >= $max / 3) {
            return trim($m[1]);
        }
        $space = \core_text::strrpos(\core_text::substr($cut, 0, $max - 1), ' ');
        return rtrim($space ? \core_text::substr($cut, 0, $space) : \core_text::substr($cut, 0, $max - 1)) . '…';
    }

    /**
     * Clean a string value.
     *
     * @param mixed $value
     * @return string
     */
    protected static function clean($value): string {
        if (!is_scalar($value)) {
            return '';
        }
        $value = clean_param((string)$value, PARAM_TEXT);
        return trim(preg_replace('/\s+/u', ' ', $value));
    }
}
