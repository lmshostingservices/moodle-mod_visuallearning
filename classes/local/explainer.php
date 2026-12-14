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
 * Motion Explainer (1.16.0): kinetic-infographic beats, one per card, drawn by the lesson itself.
 *
 * The page writer fills "explainer": {"beats": [three beats]}. Each beat names one part from a fixed library (the
 * same list amd/src/explainer.js draws) and a few fields of plain text and numbers. Nothing the AI writes is code or
 * markup: every beat is rebuilt here from an allowlist, and the player escapes all text again before drawing it.
 *
 * A page without usable beats (written before 1.16.0, or by a writer that does not yet know the mode) gets plain
 * beats made from its own title and cards, so a Motion Explainer lesson never shows an empty stage.
 *
 * The accent colour is the Moodle site's primary (brand) colour unless the teacher picks another; any colour is
 * darkened until it reads on white, and the text on it is white or ink, whichever has the better contrast.
 *
 * @package    mod_visuallearning
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class explainer {
    /** @var int Beats on a page: one per card. */
    public const BEATS = 3;

    /** @var string[] The stage backgrounds a teacher can choose. */
    public const STAGES = ['white', 'tint', 'mist', 'night'];

    /** @var string The accent when the site has no brand colour (Moodle blue). */
    public const MOODLE_BLUE = '#0f6cbf';

    /** @var string[] Preset accents offered beside the site colour and a custom colour. */
    public const PRESETS = ['#0f6cbf', '#008196', '#357a32', '#6f42c1', '#f98012'];

    /** @var string[] Tones a part may use. */
    public const TONES = ['accent', 'good', 'bad', 'neutral', 'two', 'ink', 'warning'];

    /** @var int Longest text kept in any field. */
    public const MAX_TEXT = 160;

    /** @var int Most items kept in any list. */
    public const MAX_ITEMS = 24;

    /**
     * The parts and their top-level fields. Nested objects keep only {@see self::NESTED} keys.
     *
     * @var array
     */
    public const PARTS = [
        'title' => ['kicker', 'text', 'sub'],
        'spotlight' => ['icon', 'label', 'text', 'tone'],
        'quote' => ['text', 'who', 'role'],
        'headline' => ['title', 'source', 'date', 'text'],
        'chips' => ['title', 'items'],
        'mystery' => ['title', 'label', 'reveal'],
        'scenario' => ['title', 'label', 'icon', 'rows', 'result'],
        'definition' => ['term', 'kind', 'meaning', 'example'],
        'myth' => ['title', 'myth', 'fact'],
        'typewriter' => ['text', 'sub'],
        'callout' => ['tone', 'title', 'text', 'icon'],
        'crowd' => ['title', 'count', 'tone', 'label', 'flip', 'fliptone'],
        'split' => ['title', 'left', 'right'],
        'chat' => ['title', 'lines'],
        'network' => ['title', 'count', 'center'],
        'venn' => ['title', 'a', 'b', 'middle'],
        'groups' => ['title', 'left', 'right'],
        'persona' => ['name', 'role', 'icon', 'quote', 'needs'],
        'org' => ['title', 'top', 'children'],
        'bignum' => ['label', 'value', 'range', 'prefix', 'suffix', 'delta'],
        'stats' => ['title', 'items'],
        'bars' => ['title', 'items', 'source'],
        'line' => ['title', 'points', 'labels', 'note', 'mark'],
        'donut' => ['value', 'label'],
        'gauge' => ['label', 'value', 'low', 'high'],
        'meter' => ['title', 'items'],
        'trend' => ['label', 'value', 'prefix', 'suffix', 'dir', 'note'],
        'funnel' => ['title', 'items'],
        'statcards' => ['title', 'items', 'source'],
        'waffle' => ['title', 'value', 'label'],
        'vsnum' => ['title', 'left', 'right'],
        'stacked' => ['title', 'items'],
        'ranking' => ['title', 'items'],
        'piles' => ['title', 'items', 'note'],
        'versus' => ['title', 'left', 'right'],
        'balance' => ['title', 'left', 'right', 'tilt'],
        'proscons' => ['title', 'pros', 'cons'],
        'matrix' => ['title', 'x', 'y', 'quads', 'pick'],
        'tag' => ['title', 'text', 'sub', 'tone'],
        'transfer' => ['title', 'from', 'to', 'item', 'value'],
        'beforeafter' => ['title', 'before', 'after'],
        'table' => ['title', 'cols', 'rows'],
        'spectrum' => ['title', 'left', 'middle', 'right', 'value', 'label', 'scale'],
        'gap' => ['title', 'now', 'goal', 'gap'],
        'flow' => ['title', 'steps'],
        'timeline' => ['title', 'items'],
        'cycle' => ['title', 'center', 'steps'],
        'stairs' => ['title', 'steps'],
        'domino' => ['title', 'items'],
        'checklist' => ['title', 'items'],
        'steps' => ['title', 'items'],
        'calendar' => ['month', 'day', 'weekday', 'title', 'note'],
        'roadmap' => ['title', 'items'],
        'gears' => ['title', 'items'],
        'decision' => ['question', 'yes', 'no'],
        'bullseye' => ['label', 'sub'],
        'stack' => ['title', 'layers'],
        'cards' => ['title', 'items'],
        'iceberg' => ['title', 'above', 'below'],
        'pillars' => ['title', 'roof', 'items'],
        'puzzle' => ['title', 'items'],
    ];

    /** @var string[] Keys kept inside nested objects and list items. */
    public const NESTED = ['label', 'text', 'tone', 'icon', 'verdict', 'count', 'value', 'prefix', 'suffix', 'display',
        'note', 'when', 'k', 'v', 'who', 'side', 'role', 'i', 'cells'];

    /** @var string[] Fields that hold a number (or, for "value", a short figure such as "5 years"). */
    protected const NUMBERS = ['count', 'flip', 'pick', 'i'];

    /**
     * The icon set (Font Awesome Free 6.7.2 solid path data), keyed by short name.
     *
     * @return array name => [viewBox, path]
     */
    public static function icons(): array {
        static $icons = null;
        if ($icons === null) {
            $icons = json_decode((string)file_get_contents(__DIR__ . '/../../schema/explainer-icons.json'), true) ?: [];
        }
        return $icons;
    }

    /**
     * A page's beats as stored, or null when the value has no usable beat.
     *
     * @param mixed $value decoded JSON ({"beats": [...]} or the list itself) or a JSON string
     * @return array|null exactly three beats, with unusable beats replaced by null
     */
    public static function clean($value): ?array {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }
        if (!is_array($value)) {
            return null;
        }
        $list = isset($value['beats']) && is_array($value['beats']) ? $value['beats'] : $value;
        if (!array_is_list($list)) {
            return null;
        }
        $beats = [];
        foreach (array_slice($list, 0, self::BEATS) as $beat) {
            $beats[] = self::clean_beat($beat);
        }
        if (!array_filter($beats)) {
            return null;
        }
        return array_pad($beats, self::BEATS, null);
    }

    /**
     * One beat rebuilt from the allowlist, or null.
     *
     * @param mixed $beat
     * @return array|null
     */
    public static function clean_beat($beat): ?array {
        if (!is_array($beat) || !is_string($beat['part'] ?? null) || !isset(self::PARTS[$beat['part']])) {
            return null;
        }
        $out = ['part' => $beat['part']];
        foreach (self::PARTS[$beat['part']] as $key) {
            if (!array_key_exists($key, $beat)) {
                continue;
            }
            $value = self::clean_value($key, $beat[$key], 0);
            if ($value !== null && $value !== '' && $value !== []) {
                $out[$key] = $value;
            }
        }
        // A beat must say something: at least one piece of text or one number.
        $hastext = false;
        array_walk_recursive($out, function ($v, $k) use (&$hastext) {
            if ($k !== 'part' && $k !== 'icon' && $k !== 'tone' && (is_string($v) || is_int($v) || is_float($v))) {
                $hastext = true;
            }
        });
        return $hastext ? $out : null;
    }

    /**
     * A field's value: text without markup or control characters, a finite number, true/false, a short list or a
     * small object of {@see self::NESTED} keys.
     *
     * @param string $key
     * @param mixed $value
     * @param int $depth
     * @return mixed
     */
    protected static function clean_value(string $key, $value, int $depth) {
        if ($key === 'icon') {
            return is_string($value) && isset(self::icons()[$value]) ? $value : 'star';
        }
        if ($key === 'tone' || $key === 'fliptone') {
            return in_array($value, self::TONES, true) ? $value : 'accent';
        }
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return is_finite((float)$value) ? $value + 0 : null;
        }
        if (in_array($key, self::NUMBERS, true)) {
            return is_numeric($value) ? (int)$value : null;
        }
        if (is_string($value)) {
            $text = preg_replace('/\s+/u', ' ', preg_replace('/[\x00-\x1F\x7F<>]+/u', ' ', $value) ?? '') ?? '';
            // A prefix or suffix keeps its one space ("12 days"); everything else is trimmed.
            $text = in_array($key, ['prefix', 'suffix'], true) ? $text : trim($text);
            return \core_text::substr($text, 0, self::MAX_TEXT);
        }
        if (!is_array($value) || $depth > 2) {
            return null;
        }
        if (array_is_list($value)) {
            $out = [];
            foreach (array_slice($value, 0, self::MAX_ITEMS) as $item) {
                $clean = self::clean_value($key === 'cells' ? 'cell' : 'item', $item, $depth + 1);
                if ($clean !== null) {
                    $out[] = $clean;
                }
            }
            return $out;
        }
        $out = [];
        foreach (self::NESTED as $nested) {
            if (array_key_exists($nested, $value)) {
                $clean = self::clean_value($nested, $value[$nested], $depth + 1);
                if ($clean !== null && $clean !== '') {
                    $out[$nested] = $clean;
                }
            }
        }
        return $out ?: null;
    }

    /**
     * The JSON stored for a page, or null.
     *
     * @param mixed $value
     * @return string|null
     */
    public static function json($value): ?string {
        $beats = self::clean($value);
        return $beats === null ? null : json_encode(['beats' => $beats], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * The three beats the player draws for a page: the stored ones, with any gap filled from the page itself.
     *
     * @param \stdClass $page
     * @return array
     */
    public static function beats(\stdClass $page): array {
        $stored = self::clean($page->explainer ?? null) ?? array_fill(0, self::BEATS, null);
        $fallback = self::fallback($page);
        $out = [];
        foreach ($stored as $i => $beat) {
            $out[] = $beat ?? $fallback[$i];
        }
        return $out;
    }

    /**
     * Whether a page has beats written for it (not only the plain fallback).
     *
     * @param \stdClass $page
     * @return bool
     */
    public static function has_beats(\stdClass $page): bool {
        return self::clean($page->explainer ?? null) !== null;
    }

    /**
     * Plain beats made from the page: its title, the action card's first sentence, then its three key points.
     *
     * @param \stdClass $page
     * @return array
     */
    public static function fallback(\stdClass $page): array {
        $points = [];
        foreach (['concepttext', 'actiontext', 'outcometext'] as $field) {
            $point = self::short((string)($page->{$field} ?? ''), 60);
            if ($point !== '') {
                $points[] = $point;
            }
        }
        $title = self::short((string)($page->title ?? ''), 70);
        $title = $title !== '' ? $title : get_string('explainer_keypoints', 'mod_visuallearning');
        return [
            ['part' => 'title', 'text' => $title],
            ['part' => 'spotlight', 'icon' => 'bulb', 'label' => $points[1] ?? $points[0] ?? $title],
            ['part' => 'checklist', 'title' => get_string('explainer_keypoints', 'mod_visuallearning'),
                'items' => $points ?: [$title]],
        ];
    }

    /**
     * The first sentence of a text, cut at a word to at most $max characters.
     *
     * @param string $text
     * @param int $max
     * @return string
     */
    public static function short(string $text, int $max): string {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
        if (preg_match('/^(.+?[.!?])(\s|$)/u', $text, $m)) {
            $text = $m[1];
        }
        $text = rtrim($text, '.');
        if (\core_text::strlen($text) <= $max) {
            return $text;
        }
        $cut = \core_text::substr($text, 0, $max - 1);
        $space = \core_text::strrpos($cut, ' ');
        return rtrim($space > $max / 2 ? \core_text::substr($cut, 0, $space) : $cut, ' ,;:') . "\u{2026}";
    }

    /**
     * A stage style, checked.
     *
     * @param mixed $value
     * @return string
     */
    public static function clean_stage($value): string {
        return in_array($value, self::STAGES, true) ? $value : 'white';
    }

    /**
     * A colour as #rrggbb, or '' (the site colour).
     *
     * @param mixed $value
     * @return string
     */
    public static function clean_colour($value): string {
        $value = strtolower(trim((string)$value));
        if (preg_match('/^#?([0-9a-f]{3})$/', $value, $m)) {
            $value = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
        }
        if (preg_match('/^#?([0-9a-f]{6})$/', $value, $m)) {
            return '#' . $m[1];
        }
        return '';
    }

    /**
     * The Moodle site's primary colour: the current theme's brand colour, else Boost's, else Moodle blue.
     *
     * @return string
     */
    public static function site_colour(): string {
        global $CFG;
        foreach (['theme_' . ($CFG->theme ?? 'boost'), 'theme_boost'] as $component) {
            $colour = self::clean_colour(get_config($component, 'brandcolor'));
            if ($colour !== '') {
                return $colour;
            }
        }
        return self::MOODLE_BLUE;
    }

    /**
     * The colours a lesson's stage uses.
     *
     * @param \stdClass $book
     * @return array ['accent', 'onaccent', 'second', 'chosen' (the teacher's colour, '' = site), 'adjusted' (bool)]
     */
    public static function colours(\stdClass $book): array {
        $chosen = self::clean_colour($book->accentcolor ?? '');
        $base = $chosen !== '' ? $chosen : self::site_colour();
        $accent = $base;
        $k = 1.0;
        while (self::contrast($accent, '#ffffff') < 3 && $k > 0.3) {
            $k -= 0.05;
            $accent = self::scale($base, $k);
        }
        // The second colour is MDS teal, unless the accent is itself close to teal.
        $second = self::distance($accent, '#008196') < 30 ? '#6f42c1' : '#008196';
        return [
            'accent' => $accent,
            'onaccent' => self::contrast($accent, '#ffffff') >= 4.5 ? '#ffffff' : '#1d2125',
            'second' => $second,
            'chosen' => $chosen,
            'adjusted' => $accent !== $base,
        ];
    }

    /**
     * WCAG contrast ratio of two colours.
     *
     * @param string $a #rrggbb
     * @param string $b #rrggbb
     * @return float
     */
    public static function contrast(string $a, string $b): float {
        $la = self::luminance($a);
        $lb = self::luminance($b);
        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /**
     * Relative luminance of a colour.
     *
     * @param string $hex #rrggbb
     * @return float
     */
    protected static function luminance(string $hex): float {
        $out = [];
        foreach (self::rgb($hex) as $c) {
            $c = $c / 255;
            $out[] = $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }
        return 0.2126 * $out[0] + 0.7152 * $out[1] + 0.0722 * $out[2];
    }

    /**
     * The red, green and blue of a colour.
     *
     * @param string $hex #rrggbb
     * @return int[]
     */
    protected static function rgb(string $hex): array {
        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }

    /**
     * A colour darkened by a factor.
     *
     * @param string $hex
     * @param float $k
     * @return string
     */
    protected static function scale(string $hex, float $k): string {
        return '#' . implode('', array_map(fn($c) => sprintf('%02x', (int)round($c * $k)), self::rgb($hex)));
    }

    /**
     * How far apart two colours are.
     *
     * @param string $a
     * @param string $b
     * @return float
     */
    protected static function distance(string $a, string $b): float {
        [$r1, $g1, $b1] = self::rgb($a);
        [$r2, $g2, $b2] = self::rgb($b);
        return sqrt(($r1 - $r2) ** 2 + ($g1 - $g2) ** 2 + ($b1 - $b2) ** 2);
    }

    /**
     * What the player draws on a page.
     *
     * @param \stdClass $book
     * @param \stdClass $page
     * @return array
     */
    public static function payload(\stdClass $book, \stdClass $page): array {
        $colours = self::colours($book);
        return [
            'type' => 'explainer',
            'beats' => self::beats($page),
            'stage' => self::clean_stage($book->stagestyle ?? null),
            'accent' => $colours['accent'],
            'onaccent' => $colours['onaccent'],
            'second' => $colours['second'],
        ];
    }

    /**
     * Whether the page writer can write beats: the site's own AI, or LMS Labs once its capabilities list the mode.
     *
     * @return bool
     */
    public static function writer_ready(): bool {
        if (\mod_visuallearning\byok::uses('text')) {
            return true;
        }
        return in_array(picture_modes::EXPLAINER, ai\lmslabs::draft_picture_modes(), true);
    }

    /**
     * The page-writer step for Motion Explainer lessons.
     *
     * @param string $language learner-facing language name
     * @return string
     */
    public static function brief(string $language): string {
        $parts = (string)file_get_contents(__DIR__ . '/../../schema/explainer-parts.txt');
        $icons = implode(', ', array_keys(self::icons()));
        return <<<TXT


------------------------------------------------
STEP 6 - MOTION EXPLAINER
------------------------------------------------
Each page is shown as a short animated explainer, like a kinetic infographic video: while each card is read, one
"beat" plays on a stage beside the three cards. Write "explainer": {"beats": [beat 1, beat 2, beat 3]}, one beat per
card, in card order, each showing that card's point.
- The cards carry the sentences. A beat shows only short on-screen words in {$language}: a title of at most 8 words,
  labels of 1 to 4 words, items of 1 to 5 words. Never copy a card's sentence onto the stage.
- Put 1 to 3 key words of a title or label in {braces}: they are shown in the accent colour. Use at most one pair
  of braces per field.
- Choose the part that SHOWS the idea best: a number that matters (bignum, stats, bars, vsnum), a trade-off
  (balance, versus, spectrum), a sequence (flow, steps, domino, timeline, roadmap), people (crowd, split, chat,
  persona, org), a structure (pillars, stack, iceberg, puzzle) and so on. Use three different parts on a page and
  vary them across the lesson; use title or spotlight at most once every few pages.
- Use only facts and numbers the teaching content gives. Never invent statistics, dates, names or prices: when a
  part needs numbers the content does not have, choose a part that needs none.
- People are drawn as simple icons; give them first names only when the content does. No real people's photos,
  no logos, no brand names unless the content is about them.
- "icon" is one of: {$icons}.

{$parts}
TXT;
    }
}
