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
 * Persistent animation choices. Legacy preserves existing lesson behaviour.
 *
 * @package mod_visuallearning
 * @copyright 2026 LMS Hosting Services
 * @license https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class animation_settings {
    /** @var array Valid setting values. */
    public const OPTIONS = [
        'animationmode' => ['legacy', 'automatic', 'animated', 'static'],
        'animationcomplexity' => ['standard', 'simple', 'detailed'],
        'animationpacing' => ['normal', 'slow', 'fast'],
    ];

    /**
     * Normalise settings without changing an old lesson's visual mode.
     *
     * @param \stdClass $book Lesson record
     * @return array Setting values
     */
    public static function values(\stdClass $book): array {
        $out = [];
        foreach (self::OPTIONS as $field => $values) {
            $out[$field] = in_array($book->{$field} ?? '', $values, true) ? $book->{$field} : $values[0];
        }
        return $out;
    }

    /**
     * Prompt guidance used by both downloaded prompts and fallback old-server requests.
     *
     * @param \stdClass $book Lesson record
     * @return string
     */
    public static function brief(\stdClass $book): string {
        $settings = self::values($book);
        if ($settings['animationmode'] === 'legacy') {
            return '';
        }
        return "Animation preference: {$settings['animationmode']}; complexity: {$settings['animationcomplexity']}; "
            . "pacing: {$settings['animationpacing']}. Teaching content determines subjects and mechanisms. "
            . "Art direction controls appearance, not an unrelated lesson topic. Never invent measurements. "
            . "Use static fallback if the explanation cannot be represented accurately.";
    }

    /**
     * @var string[] Hands-on Try it types a lesson can allow (1.14.0 "Animation type"; watching is always on).
     *
     * 1.14.1: "put in order" is retired. Sorting word chips over a picture is an ordering question, not something only an
     * animation can do. 1.15.0: "Do the steps" (carrying out the procedure on the scene itself) replaces it.
     */
    public const TRY_TYPES = ['slider', 'switch', 'find', 'steps'];

    /**
     * The Try it types a lesson allows (all of them unless the teacher unticked some).
     *
     * @param \stdClass $book
     * @return string[]
     */
    public static function try_types(\stdClass $book): array {
        if (!isset($book->animationtypes)) {
            return self::TRY_TYPES;
        }
        return array_values(array_intersect(self::TRY_TYPES, explode(',', (string)$book->animationtypes)));
    }

    /**
     * Whether learners get any Try it on animated pages (at least one type ticked).
     *
     * @param \stdClass $book
     * @return bool
     */
    public static function try_it(\stdClass $book): bool {
        return (bool)self::try_types($book);
    }

    /**
     * The Try it types a definition uses (a sliders-and-switches step can use both).
     *
     * @param array $def a cleaned definition (svg_sanitiser::clean_try())
     * @return string[]
     */
    public static function types_of(array $def): array {
        if (isset($def['find'])) {
            return ['find'];
        }
        if (isset($def['steps'])) {
            return ['steps'];
        }
        if (isset($def['order'])) {
            return ['order'];
        }
        return array_values(array_unique(array_map(
            fn($c) => ($c['type'] ?? 'slider') === 'switch' ? 'switch' : 'slider',
            $def['controls'] ?? []
        )));
    }

    /**
     * Whether a lesson shows a page's Try it: every type it uses is ticked.
     *
     * @param \stdClass $book
     * @param array $def
     * @return bool
     */
    public static function shows(\stdClass $book, array $def): bool {
        $types = self::types_of($def);
        return $types && !array_diff($types, self::try_types($book));
    }

    /**
     * Whether complex full-body motion (tier 3, such as a full golf swing) may play in this lesson.
     *
     * Off unless the site allows it AND the lesson asks for detailed animations: complex motion is the easiest thing
     * to get wrong, so by default the player swaps it for its simple version and lets the objects tell the story.
     *
     * @param \stdClass $book Lesson record
     * @return bool
     */
    public static function allow_complex_motion(\stdClass $book): bool {
        return (bool)get_config('mod_visuallearning', 'allowcomplexmotion')
            && self::values($book)['animationcomplexity'] === 'detailed';
    }
}
