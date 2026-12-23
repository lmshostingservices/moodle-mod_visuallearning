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

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->dirroot . '/mod/visuallearning/lib.php');

/**
 * Builds the data the player needs.
 *
 * @package    mod_visuallearning
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class book_data {
    /**
     * Player payload.
     *
     * @param \stdClass $book
     * @param \cm_info|\stdClass $cm
     * @param \context_module $context
     * @param int $userid
     * @return array
     */
    public static function player(\stdClass $book, $cm, \context_module $context, int $userid): array {
        global $DB;
        $pages = visuallearning_get_pages($book->id);
        $progress = $DB->get_records(
            'visuallearning_progress',
            ['visuallearningid' => $book->id, 'userid' => $userid],
            '',
            'pageid, listened, timespent, tfpassed, tfattempts, relisten'
        );

        $out = [];
        $missing = false;
        $position = 0;
        $mode = picture_modes::of($book);
        foreach ($pages as $page) {
            // Learners play what has been made; nothing here ever asks LMS Labs for anything.
            $image = media::image_file($context, media::AREA_IMAGE, (int)$page->id);
            $clips = media::clips($book, $page, $position++, count($pages));
            $clipurl = function (string $part) use ($context, $book, $page, $clips): string {
                return isset($clips[$part])
                    ? visuallearning_file_url(media::clip_file($context, $book, $page, $part, $clips[$part])) : '';
            };
            // One picture per card: each card's current picture in the chain (none yet: the page picture shows).
            $cardimages = [];
            if ($mode === picture_modes::SEQUENCE) {
                foreach (media::card_chain($context, $book, $page) as $n => $link) {
                    $cardimages[$n] = $link['file'] ? visuallearning_file_url($link['file']) : '';
                }
            }
            $diagram = $mode === picture_modes::ANIMATED
                ? diagram::clean(json_decode((string)($page->diagram ?? ''), true)) : null;
            if ($mode === picture_modes::SVG && ($svgfile = media::svg_file($context, (int)$page->id))) {
                // Cleaned and scoped when it was saved; shown inline so the player can stage and time it.
                $diagram = ['type' => 'svg_scene', 'svg' => $svgfile->get_content()];
            }
            if ($mode === picture_modes::EXPLAINER) {
                // Motion Explainer: one beat per card, drawn by the player; nothing is bought for it.
                $diagram = explainer::payload($book, $page);
            }
            if ($htmlfile = media::html_file($context, (int)$page->id)) {
                // The teacher's own HTML replaces the picture (and any animation) in the page figure. The picture is
                // still used for the recap, the cover and the downloads.
                $diagram = ['type' => 'html_embed', 'url' => visuallearning_file_url($htmlfile),
                    'title' => (string)$page->alttext];
            }
            $cards = [];
            foreach (VISUALLEARNING_CARDS as $card) {
                $text = trim((string)$page->{$card . 'text'});
                if ($text === '') {
                    continue;
                }
                $audio = $clipurl($card);
                if ($audio === '') {
                    $missing = true;
                }
                $cardtitle = trim((string)($page->{$card . 'title'} ?? ''));
                $cards[] = [
                    'key' => $card,
                    'label' => $cardtitle !== ''
                        ? format_string($cardtitle, true, ['context' => $context])
                        : approaches::card_label($book, $card),
                    'text' => format_text($text, FORMAT_PLAIN, ['context' => $context, 'para' => false]),
                    'audio' => $audio,
                    'image' => $cardimages[array_search($card, VISUALLEARNING_CARDS, true) + 1] ?? '',
                ];
            }
            if (!$image) {
                $missing = true;
            }
            $p = $progress[$page->id] ?? null;
            $summary = trim((string)$page->summarytext) !== '' ? $page->summarytext : $page->concepttext;
            $q = $book->enablequiz ? question::of_page($page) : null;
            $out[] = [
                'id' => (int)$page->id,
                'num' => (int)$page->pagenum,
                'title' => format_string($page->title, true, ['context' => $context]),
                'image' => visuallearning_file_url($image),
                'alt' => s((string)$page->alttext),
                'cards' => $cards,
                'diagram' => $diagram,
                'summary' => format_text($summary, FORMAT_PLAIN, ['context' => $context, 'para' => false]),
                // The recap clip says its number first, so no separate number clip is needed.
                'summaryaudio' => $clipurl('summary'),
                // The right answer (and the feedback that explains it) is never sent to the browser.
                'question' => $q === null ? null : question::for_player($q, $page, $context, $book),
                'questionaudio' => $clipurl('question'),
                'passed' => $p ? (bool)$p->tfpassed : false,
                'attempts' => $p ? (int)$p->tfattempts : 0,
                'relisten' => $p ? (bool)$p->relisten && !$p->tfpassed : false,
                'listened' => $p ? (bool)$p->listened : false,
                'timespent' => $p ? (int)$p->timespent : 0,
            ];
        }

        $cover = media::image_file($context, media::AREA_COVER, 0);
        $chips = array_values(
            array_filter(
                [
                format_string((string)$book->industry, true, ['context' => $context]),
                format_string((string)$book->subindustry, true, ['context' => $context]),
                ],
            ),
        );

        // Kept for the player: the numbers are spoken inside each recap clip.
        $numbers = [];

        $strings = [];
        foreach (
            ['start', 'continuefrom', 'startover', 'contents', 'close', 'previous', 'next', 'finish', 'pause',
                'play', 'replay', 'pageof', 'listenedof', 'taptolisten', 'finishedtitle', 'finishedtext',
                'readagain', 'backtocourse', 'nextactivity', 'coverabout', 'coveraboutauto', 'coveraboutautoone',
                'coverhow', 'coverlearn', 'coveroutcomes', 'coverpage', 'coverpages', 'coverpart', 'coverpassall', 'coverpasssome',
                'coverquestion', 'coverquestions', 'coverrecap', 'coverthen', 'factminutes', 'factpage', 'factpages',
                'factquestion', 'factquestions', 'stepcheck', 'stepchecktext', 'steplisten', 'steplistenfree',
                'steplistenlinear', 'steprecap', 'steprecaptext', 'steprecaponce', 'stepcheckonce',
                'passedtitle', 'notpassedtitle', 'gradepassed',
                'gradepassedfull', 'gradenotyet', 'gradenotyetpages', 'gradeonly', 'gotoquestion', 'gradeheadpassed',
                'gradeheadnotyet', 'locked', 'listenedstatus', 'notlistened', 'nowreading',
                'toc_pages', 'toc_recap', 'toc_activities',
                'imagecoming', 'listenfirst', 'pagescount', 'cover', 'listen', 'listening', 'listenagain',
                'recaptitle', 'recapsubtitle', 'recapsubtitleone', 'recaptoc', 'recaptocone', 'true', 'false', 'correct',
                'continue', 'pressplay',
                'checkx', 'questionof', 'frompage', 'qtype_truefalse', 'qtype_pick', 'qtype_picktext', 'qtype_match', 'qtype_sort',
                'checkanswer', 'nextquestion', 'notquite', 'notquitetext', 'golisten', 'nopenalty', 'attemptx',
                'nextlocked', 'relistentitle', 'relistentext', 'backtoquestion', 'welcomeback', 'thatsit',
                'gotfirst', 'gotnth', 'tapmatch', 'matchedof', 'tapsort', 'stilltosort', 'dropin', 'soundon',
                'soundoff', 'yourresults', 'firsttry', 'ntries', 'rightfirst', 'answerstotal', 'timespent', 'notyet',
                'startcheck', 'finishedall', 'teachersees', 'pickhint', 'timelabel', 'cardpicture', 'diagramlabel',
                'animationreplay', 'animationstagereplay', 'animationnormal', 'animationscrub', 'animationtryit',
                'animationtryitdone', 'tryagain', 'tryagaintext', 'tryswitchon', 'tryswitchoff', 'tryfindprogress',
                'tryfinddone', 'tryordercard', 'tryordercheck', 'tryorderhint', 'tryorderright', 'tryorderdone',
                'trymoveearlier', 'trymovelater', 'trystepsalldone', 'trystepsdone', 'trystepsearly', 'trystepshint',
                'trystepsprogress', 'notes', 'notesempty', 'notesplaceholder', 'notessaved', 'notessaving', 'notesfailed',
                'notespage', 'notestitle', 'fullscreen', 'exitfullscreen', 'settings', 'settingstitle', 'speed', 'speednormal',
                'zoomtitle', 'zoomin', 'zoomout', 'zoomclose', 'zoomopen'] as $key
        ) {
            $strings[$key] = get_string('player_' . strtolower($key), 'mod_visuallearning');
        }

        return [
            'cmid' => (int)$cm->id,
            // The Motion Explainer icon set, sent once (pages name their icons by key).
            'explainericons' => $mode === picture_modes::EXPLAINER ? explainer::icons() : null,
            'animationsettings' => animation_settings::values($book) + [
                'allowcomplexmotion' => animation_settings::allow_complex_motion($book),
                'trytypes' => animation_settings::try_types($book),
            ],
            'title' => format_string($book->name, true, ['context' => $context]),
            'intro' => trim(strip_tags((string)$book->intro)) !== ''
                ? format_module_intro('visuallearning', $book, $cm->id, false) : '',
            'chips' => $chips,
            'cover' => visuallearning_file_url($cover),
            'coveralt' => format_string($book->name, true, ['context' => $context]),
            'navmode' => (int)$book->navmode,
            'autoplay' => (bool)$book->autoplay,
            'recap' => (bool)$book->enablerecap,
            'quiz' => (bool)$book->enablequiz,
            'sounds' => !empty($book->sounds),
            // A wrong answer sends the learner back to the page (Next locked until it is heard again), or not.
            'relistenlock' => !isset($book->relistenlock) || !empty($book->relistenlock),
            'pictures' => question::pictures($book),
            'numbered' => approaches::of($book)->numbered_cards(),
            'groupsize' => VISUALLEARNING_GROUP_SIZE,
            'numbers' => $numbers,
            'pages' => $out,
            'missingmedia' => $missing,
            'courseurl' => (new \moodle_url('/course/view.php', ['id' => $cm->course]))->out(false),
            'nextactivity' => self::next_activity($cm, $userid),
            'grade' => self::grade_info($book),
            // The learning outcomes linked to the activity, shown on the opening page when the teacher chooses.
            'outcomes' => !isset($book->showoutcomes) || !empty($book->showoutcomes)
                ? array_values(array_map(fn($o) => ['code' => $o->code,
                    'name' => format_string($o->name, true, ['context' => $context])], outcomes::for_cm($cm)))
                : [],
            // Tells learners which parts AI made and who checked them (EU AI Act, Article 50).
            'ai' => responsible_ai::player_data($book, $out),
            // The learner's own private notes: page id (0 = the whole lesson) => text.
            'notes' => self::notes($book, $userid),
            'strings' => $strings,
        ];
    }

    /**
     * The learner's private notes in a lesson.
     *
     * @param \stdClass $book
     * @param int $userid
     * @return object page id => note (an object, so an empty set is `{}` in JSON)
     */
    public static function notes(\stdClass $book, int $userid): object {
        global $DB;
        $out = new \stdClass();
        if ($userid <= 0) {
            return $out;
        }
        $rows = $DB->get_records('visuallearning_notes', ['visuallearningid' => $book->id, 'userid' => $userid]);
        foreach ($rows as $n) {
            $out->{(string)(int)$n->pageid} = $n->note;
        }
        return $out;
    }

    /**
     * The gradebook settings the finish screen explains: the grade type, the maximum and the grade to pass.
     *
     * @param \stdClass $book
     * @return array|null null when the lesson is not graded
     */
    public static function grade_info(\stdClass $book): ?array {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        $item = \grade_item::fetch(['itemtype' => 'mod', 'itemmodule' => 'visuallearning', 'iteminstance' => $book->id,
            'itemnumber' => 0, 'courseid' => $book->course]);
        if (!$item || (int)$item->gradetype === GRADE_TYPE_NONE || (int)$item->gradetype === GRADE_TYPE_TEXT) {
            return null;
        }
        $out = ['scale' => [], 'max' => (float)$item->grademax, 'min' => (float)$item->grademin,
            'pass' => (float)$item->gradepass];
        if ((int)$item->gradetype === GRADE_TYPE_SCALE && ($scale = $item->load_scale())) {
            $out['scale'] = array_map('trim', $scale->scale_items);
            $out['min'] = 1.0;
            $out['max'] = (float)count($out['scale']);
        }
        return $out;
    }

    /**
     * The next activity in the course index that this learner can open, or null at the end of the course.
     *
     * @param \cm_info|\stdClass $cm
     * @param int $userid
     * @return array|null ['url', 'name']
     */
    public static function next_activity($cm, int $userid): ?array {
        $modinfo = get_fast_modinfo($cm->course, $userid);
        // The course index order: each section in turn, with a subsection's activities where the subsection sits.
        $ordered = [];
        $walk = function ($section) use (&$walk, &$ordered, $modinfo): void {
            if (!$section->uservisible) {
                return;
            }
            foreach ($modinfo->sections[$section->section] ?? [] as $cmid) {
                $item = $modinfo->get_cm($cmid);
                if ($item->modname === 'subsection' && method_exists($modinfo, 'get_section_info_by_component')) {
                    $delegated = $modinfo->get_section_info_by_component('mod_subsection', (int)$item->instance);
                    if ($delegated) {
                        $walk($delegated);
                    }
                    continue;
                }
                $ordered[] = $item;
            }
        };
        foreach ($modinfo->get_section_info_all() as $section) {
            if (method_exists($section, 'is_delegated') && $section->is_delegated()) {
                continue;
            }
            $walk($section);
        }
        $found = false;
        foreach ($ordered as $next) {
            if ((int)$next->id === (int)$cm->id) {
                $found = true;
                continue;
            }
            // Only real activity pages: no labels or other in-page content, nothing hidden or being deleted.
            if ($found && $next->uservisible && $next->url && empty($next->deletioninprogress)) {
                return ['url' => $next->url->out(false), 'name' => $next->get_formatted_name()];
            }
        }
        return null;
    }
}
