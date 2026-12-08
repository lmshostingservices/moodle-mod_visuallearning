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

use html_writer;

/**
 * Try it on animated pages (1.14.0): what a page's hands-on step asks of learners, shown to teachers in the teacher
 * check, and taking it off a page.
 *
 * Try it is written by the AI with the scene. Its verdicts tell learners what is safe or right ("Safe: below 5 °C"),
 * so teachers see every range, switch, target, step and message before learners do, and can take it off a page.
 *
 * @package    mod_visuallearning
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tryit {
    /**
     * A page's Try it, or null when its scene has none.
     *
     * @param \context $context
     * @param int $pageid
     * @return array|null the cleaned definition (see svg_sanitiser::clean_try())
     */
    public static function of_page(\context $context, int $pageid): ?array {
        $file = media::svg_file($context, $pageid);
        return $file ? svg_sanitiser::try_of($file->get_content()) : null;
    }

    /**
     * The kind of a definition: controls, find, steps or order (retired).
     *
     * @param array $def
     * @return string
     */
    public static function kind(array $def): string {
        if (isset($def['find'])) {
            return 'find';
        }
        if (isset($def['steps'])) {
            return 'steps';
        }
        return isset($def['order']) ? 'order' : 'controls';
    }

    /**
     * Take Try it off a page's scene. Everything else in the scene stays exactly as it was.
     *
     * @param \context $context
     * @param int $pageid
     * @return bool whether there was one to take off
     */
    public static function remove(\context $context, int $pageid): bool {
        $file = media::svg_file($context, $pageid);
        if (!$file) {
            return false;
        }
        $svg = $file->get_content();
        if (svg_sanitiser::try_of($svg) === null) {
            return false;
        }
        $without = svg_sanitiser::without_try($svg);
        if ($without === null) {
            return false;
        }
        media::replace_svg($context, $pageid, $file->get_filename(), $without);
        return true;
    }

    /**
     * A number for a teacher to read.
     *
     * @param float|null $v
     * @return string
     */
    protected static function num($v): string {
        return $v === null ? '' : format_float((float)$v, -1);
    }

    /**
     * One rule's range, in words ("5 to 60", "up to 5", "60 or more").
     *
     * @param array $when {id: [lo, hi]}
     * @param array $labels {id: label}
     * @param array $switches {id: [off, on]} switch controls
     * @return string
     */
    protected static function when_text(array $when, array $labels, array $switches): string {
        $parts = [];
        foreach ($when as $id => [$lo, $hi]) {
            $name = $labels[$id] ?? $id;
            if (isset($switches[$id]) && $lo !== null && $lo === $hi) {
                $parts[] = $name . ': ' . ((int)$lo === 1 ? $switches[$id][1] : $switches[$id][0]);
            } else if ($lo !== null && $lo === $hi) {
                $parts[] = get_string('tryit_range_exact', 'mod_visuallearning', ['name' => $name, 'lo' => self::num($lo)]);
            } else if ($lo !== null && $hi !== null) {
                $parts[] = get_string(
                    'tryit_range_between',
                    'mod_visuallearning',
                    ['name' => $name, 'lo' => self::num($lo), 'hi' => self::num($hi)]
                );
            } else if ($lo !== null) {
                $parts[] = get_string('tryit_range_from', 'mod_visuallearning', ['name' => $name, 'lo' => self::num($lo)]);
            } else if ($hi !== null) {
                $parts[] = get_string('tryit_range_upto', 'mod_visuallearning', ['name' => $name, 'hi' => self::num($hi)]);
            } else {
                $parts[] = get_string('tryit_range_any', 'mod_visuallearning', $name);
            }
        }
        return implode(' · ', $parts);
    }

    /**
     * What the page's Try it asks of learners, for the teacher check.
     *
     * @param array $def
     * @return string HTML
     */
    public static function summary(array $def): string {
        $kind = self::kind($def);
        $items = [];
        $labels = [];
        $switches = [];
        if ($kind === 'controls') {
            foreach ($def['controls'] as $c) {
                $labels[$c['id']] = s($c['label'] !== '' ? $c['label'] : $c['id']);
                if (($c['type'] ?? 'slider') === 'switch') {
                    $off = $c['off'] !== '' ? $c['off'] : get_string('player_tryswitchoff', 'mod_visuallearning');
                    $on = $c['on'] !== '' ? $c['on'] : get_string('player_tryswitchon', 'mod_visuallearning');
                    $switches[$c['id']] = [s($off), s($on)];
                    $items[] = get_string(
                        'tryit_switch',
                        'mod_visuallearning',
                        ['label' => $labels[$c['id']], 'off' => s($off), 'on' => s($on)]
                    );
                } else {
                    $items[] = get_string('tryit_slider', 'mod_visuallearning', ['label' => $labels[$c['id']],
                        'min' => self::num($c['min']), 'max' => self::num($c['max']), 'unit' => s($c['unit'] ?? ''),
                        'value' => self::num($c['value'])]);
                }
            }
        } else if ($kind === 'find') {
            $labels['found'] = get_string('tryit_found', 'mod_visuallearning');
            $items[] = html_writer::tag('em', s($def['find']['prompt']));
            foreach ($def['find']['targets'] as $t) {
                $items[] = html_writer::tag('strong', s($t['label'])) . ($t['say'] !== '' ? ': ' . s($t['say']) : '');
            }
            if ($def['find']['done'] !== '') {
                $items[] = get_string('tryit_whendone', 'mod_visuallearning', s($def['find']['done']));
            }
        } else if ($kind === 'steps') {
            $labels['steps'] = get_string('tryit_stepsdone', 'mod_visuallearning');
            $items[] = html_writer::tag('em', s($def['steps']['prompt']));
            $steps = [];
            foreach ($def['steps']['items'] as $t) {
                $line = html_writer::tag('strong', s($t['label']));
                if (!empty($t['card'])) {
                    $line .= ' ' . html_writer::span(
                        get_string('tryit_card', 'mod_visuallearning', $t['card']),
                        'vl-tryit-tone mds-badge badge mds-badge--subtle mds-badge--secondary'
                    );
                }
                if ($t['say'] !== '') {
                    $line .= html_writer::div(get_string('tryit_stepright', 'mod_visuallearning', s($t['say'])));
                }
                if ($t['early'] !== '') {
                    $line .= html_writer::div(get_string('tryit_stepearly', 'mod_visuallearning', s($t['early'])));
                }
                $steps[] = html_writer::tag('li', $line);
            }
            $items[] = get_string('tryit_rightorder', 'mod_visuallearning') . html_writer::tag('ol', implode('', $steps));
            if ($def['steps']['done'] !== '') {
                $items[] = get_string('tryit_whendone', 'mod_visuallearning', s($def['steps']['done']));
            }
        } else {
            $labels['order'] = get_string('tryit_inplace', 'mod_visuallearning');
            $items[] = html_writer::tag('em', s($def['order']['prompt']));
            $steps = [];
            foreach ($def['order']['items'] as $t) {
                $steps[] = html_writer::tag('li', s($t['label']));
            }
            $items[] = get_string('tryit_rightorder', 'mod_visuallearning') . html_writer::tag('ol', implode('', $steps));
            if ($def['order']['done'] !== '') {
                $items[] = get_string('tryit_whendone', 'mod_visuallearning', s($def['order']['done']));
            }
            if ($def['order']['wrong'] !== '') {
                $items[] = get_string('tryit_whenwrong', 'mod_visuallearning', s($def['order']['wrong']));
            }
        }
        $html = html_writer::tag('ul', implode('', array_map(fn($i) => html_writer::tag('li', $i), $items)), [
            'class' => 'vl-tryit-items',
        ]);
        if (!empty($def['rules'])) {
            $rows = '';
            foreach ($def['rules'] as $r) {
                $rows .= html_writer::tag(
                    'li',
                    html_writer::span(
                        get_string('tryit_tone_' . $r['tone'], 'mod_visuallearning'),
                        'vl-tryit-tone mds-badge badge mds-badge--subtle mds-badge--' .
                            ['ok' => 'success', 'warn' => 'warning', 'bad' => 'danger'][$r['tone']]
                    ) . ' ' . html_writer::span(self::when_text($r['when'], $labels, $switches), 'vl-tryit-when') .
                        ' → ' . s($r['say'])
                );
            }
            $html .= html_writer::tag('p', get_string('tryit_verdicts', 'mod_visuallearning'), ['class' => 'vl-tryit-sub']) .
                html_writer::tag('ul', $rows, ['class' => 'vl-tryit-rules']);
        }
        return $html;
    }

    /**
     * The teacher-check box for a page: its Try it and a button to take it off.
     *
     * @param array $def
     * @param \moodle_url $removeurl
     * @param bool $lessonon whether the lesson's "Let learners try it" is on
     * @return string HTML
     */
    public static function teacher_box(array $def, \moodle_url $removeurl, bool $lessonon): string {
        // The badge names the type the page really uses (sliders, switches, or both).
        $types = animation_settings::types_of($def);
        $label = count($types) === 1 ? 'tryit_kind_' . $types[0] : 'tryit_kind_' . self::kind($def);
        $head = html_writer::span(
            get_string($label, 'mod_visuallearning'),
            'vl-tryit-badge mds-badge badge mds-badge--primary mds-badge--subtle'
        ) .
            html_writer::span(get_string('tryit_teacher_check', 'mod_visuallearning'), 'vl-tryit-note');
        $body = self::summary($def);
        if (!$lessonon) {
            $body .= html_writer::tag('p', get_string('tryit_lessonoff', 'mod_visuallearning'), ['class' => 'vl-tryit-off']);
        }
        $button = visuallearning_button(
            $removeurl,
            get_string('tryit_remove', 'mod_visuallearning'),
            'post',
            false,
            get_string('tryit_remove_confirm', 'mod_visuallearning'),
        );
        return html_writer::tag(
            'details',
            html_writer::tag('summary', get_string('tryit_onpage', 'mod_visuallearning') . ' ' . $head) .
                html_writer::div($body . html_writer::div($button, 'vl-tryit-actions'), 'vl-tryit-body'),
            ['class' => 'vl-tryit-review', 'open' => 'open']
        );
    }
}
