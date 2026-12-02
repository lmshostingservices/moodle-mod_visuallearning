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

/**
 * Teacher workflow: pages written by Claude through LMS Labs, pictures (OpenAI GPT Image), animated diagrams and
 * voiceover through LMS Labs (each priced and confirmed first), page editing and the requests that need attention.
 *
 * @package    mod_visuallearning
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

use mod_visuallearning\local\ai\lmslabs;
use mod_visuallearning\local\ai\requests;
use mod_visuallearning\local\importer;
use mod_visuallearning\local\media;
use mod_visuallearning\local\responsible_ai;
use mod_visuallearning\local\unlock;
use mod_visuallearning\local\voices;

$id = required_param('id', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$pageid = optional_param('pageid', 0, PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'visuallearning');
$book = $DB->get_record('visuallearning', ['id' => $cm->instance], '*', MUST_EXIST);
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/visuallearning:manage', $context);
$canai = has_capability('mod/visuallearning:useai', $context);
$canhtml = media::html_enabled() && has_capability('mod/visuallearning:addcustomhtml', $context);

$baseurl = new moodle_url('/mod/visuallearning/manage.php', ['id' => $cm->id]);
$PAGE->set_url($baseurl);
$PAGE->set_title(format_string($book->name) . ': ' . get_string('managepages', 'mod_visuallearning'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_activity_record($book);
$PAGE->activityheader->disable();

// Setting up lessons needs this site to be unlocked with LMS Labs. Learners keep the lessons already made.
if (!unlock::active()) {
    echo $OUTPUT->header();
    echo $OUTPUT->heading(format_string($book->name) . ' — ' . get_string('managepages', 'mod_visuallearning'));
    echo unlock::locked_notice(true);
    echo $OUTPUT->footer();
    exit;
}

// Paid actions: price first (free), then the teacher confirms.
if (in_array($action, ['quote', 'writequote', 'confirm', 'cancelquote', 'check', 'dismiss'], true)) {
    require_sesskey();
    require_capability('mod/visuallearning:useai', $context);
    if ($action === 'quote') {
        $what = optional_param('what', 'missing', PARAM_ALPHA);
        $kinds = array_intersect(
            explode(',', optional_param('kinds', 'image,option,cover,voice,card,animation', PARAM_TEXT)),
            ['image', 'option', 'cover', 'voice', 'card', 'animation']
        );
        $plans = media::plan($book, $context, $what === 'all' ? 'all' : 'missing', $pageid, array_values($kinds));
        \mod_visuallearning\local\quote_page::show(requests::quote($book, (int)$USER->id, $plans), $baseurl);
    }
    if ($action === 'writequote') {
        $summary = requests::quote($book, (int)$USER->id, [['operation' => requests::WRITE]]);
        \mod_visuallearning\local\quote_page::show($summary, $baseurl);
    }
    if ($action === 'cancelquote') {
        requests::cancel_quote((int)$book->id, required_param('batch', PARAM_ALPHANUMEXT));
        redirect($baseurl, get_string('quote_cancelled', 'mod_visuallearning'));
    }
    if ($action === 'confirm') {
        $rows = requests::confirm(
            $book,
            required_param('batch', PARAM_ALPHANUMEXT),
            (int)$USER->id,
            required_param('credits', PARAM_INT)
        );
        media::refresh($book, $context);
        if (count($rows) === 1 && $rows[0]->operation === requests::IMPORT) {
            $row = $rows[0];
            $type = $row->status === 'completed' ? \core\output\notification::NOTIFY_SUCCESS
                : \core\output\notification::NOTIFY_WARNING;
            $next = new moodle_url($baseurl, ['step' => $row->status === 'completed' ? 2 : 1]);
            redirect($next, requests::export($row, $context)['message'], null, $type);
        }
        $written = count($rows) === 1 && $rows[0]->operation === requests::WRITE;
        redirect(
            new moodle_url($baseurl, ['step' => $written ? 1 : 3]),
            get_string($written ? 'confirmed_lesson' : 'confirmed', 'mod_visuallearning'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    $row = requests::get((int)$book->id, required_param('requestid', PARAM_INT));
    if ($action === 'check') {
        $row = requests::check($row, $book, (int)$USER->id);
        redirect(new moodle_url($baseurl, ['step' => 3]), requests::export($row, $context)['message']);
    }
    requests::dismiss($row);
    media::refresh($book, $context);
    redirect(new moodle_url($baseurl, ['step' => 3]));
}

// The teacher checks the AI-made lesson, or withdraws the check (editorial responsibility, EU AI Act).
if (in_array($action, ['reviewed', 'unreview'], true)) {
    require_sesskey();
    if ($action === 'reviewed') {
        responsible_ai::mark_reviewed($book, (int)$USER->id);
        $msg = get_string('review_done', 'mod_visuallearning');
    } else {
        responsible_ai::reset_review((int)$book->id);
        $msg = get_string('review_withdrawn', 'mod_visuallearning');
    }
    redirect(new moodle_url($baseurl, ['step' => 4]), $msg, null, \core\output\notification::NOTIFY_SUCCESS);
}

// Free page actions.
if (in_array($action, ['delete', 'moveup', 'movedown'], true)) {
    require_sesskey();
    $msg = '';
    if ($action === 'delete') {
        $page = $DB->get_record('visuallearning_pages', ['id' => $pageid, 'visuallearningid' => $book->id], '*', MUST_EXIST);
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'mod_visuallearning', 'image', $page->id);
        $fs->delete_area_files($context->id, 'mod_visuallearning', 'audio', $page->id);
        $fs->delete_area_files($context->id, 'mod_visuallearning', 'option', $page->id);
        $fs->delete_area_files($context->id, 'mod_visuallearning', 'card', $page->id);
        $fs->delete_area_files($context->id, 'mod_visuallearning', 'svg', $page->id);
        $fs->delete_area_files($context->id, 'mod_visuallearning', 'html', $page->id);
        $DB->delete_records('visuallearning_progress', ['pageid' => $page->id]);
        $DB->delete_records('visuallearning_pages', ['id' => $page->id]);
        visuallearning_renumber_pages($book->id);
        $msg = get_string('pagedeleted', 'mod_visuallearning');
    } else {
        $pages = array_values(visuallearning_get_pages($book->id));
        foreach ($pages as $i => $p) {
            if ((int)$p->id === $pageid) {
                $j = $action === 'moveup' ? $i - 1 : $i + 1;
                if (isset($pages[$j])) {
                    $DB->set_field('visuallearning_pages', 'pagenum', $pages[$j]->pagenum, ['id' => $p->id]);
                    $DB->set_field('visuallearning_pages', 'pagenum', $p->pagenum, ['id' => $pages[$j]->id]);
                }
                break;
            }
        }
        visuallearning_renumber_pages($book->id);
    }
    // Moving pages changes recap numbers, so some recap clips may need making again.
    media::refresh($book, $context);
    if ($action === 'delete') {
        // One question fewer: grades are out of the questions that are left.
        visuallearning_update_grades($book);
    }
    \course_modinfo::purge_course_module_cache($course->id, $cm->id);
    rebuild_course_cache($course->id, true);
    redirect(new moodle_url($baseurl, ['step' => 2]), $msg, null, $msg ? \core\output\notification::NOTIFY_SUCCESS : null);
}

// Edit / add a page.
if ($action === 'edit' || $action === 'add') {
    $page = null;
    if ($action === 'edit') {
        $page = $DB->get_record('visuallearning_pages', ['id' => $pageid, 'visuallearningid' => $book->id], '*', MUST_EXIST);
    }
    $count = $DB->count_records('visuallearning_pages', ['visuallearningid' => $book->id]);
    if ($action === 'add' && $count >= 20) {
        redirect($baseurl, get_string('maxpagesreached', 'mod_visuallearning'), null, \core\output\notification::NOTIFY_ERROR);
    }
    $linkedoutcomes = \mod_visuallearning\local\outcomes::for_cm($cm);
    $form = new \mod_visuallearning\form\page_form(
        new moodle_url($baseurl, ['action' => $action, 'pageid' => $pageid]),
        ['cmid' => $cm->id, 'approach' => $book->teachingapproach ?? null, 'picturemode' => $book->picturemode ?? null,
            'outcomes' => array_map(fn($o) => $o->code . ': ' . $o->name, $linkedoutcomes)]
    );
    if ($form->is_cancelled()) {
        redirect(new moodle_url($baseurl, ['step' => 2]));
    }
    if ($data = $form->get_data()) {
        $record = (object)[
            'title' => $data->title,
            'concepttext' => $data->concepttext,
            'actiontext' => $data->actiontext,
            'outcometext' => $data->outcometext,
            'imageprompt' => $data->imageprompt,
            'alttext' => $data->alttext,
            'summarytext' => $data->summarytext,
            'timemodified' => time(),
        ];
        if ($linkedoutcomes) {
            // Only the activity's own outcomes can be tagged; anything else on the form is ignored.
            $chosen = array_values(array_intersect(
                array_map('intval', (array)($data->outcomeids ?? [])),
                array_map('intval', array_keys($linkedoutcomes))
            ));
            $record->outcomes = \mod_visuallearning\local\outcomes::to_field($chosen);
        }
        // Card picture prompts and the diagram are only on the form in their picture mode; elsewhere they are kept.
        if (property_exists($data, 'cardprompt1')) {
            $cards = importer::card_prompts([$data->cardprompt1, $data->cardprompt2 ?? '', $data->cardprompt3 ?? '']);
            $record->cardprompts = $cards ? json_encode($cards, JSON_UNESCAPED_UNICODE) : null;
        }
        if (property_exists($data, 'diagram')) {
            $record->diagram = \mod_visuallearning\local\diagram::json($data->diagram);
        }
        if (property_exists($data, 'sceneplan')) {
            $record->sceneplan = !empty($data->noscene) ? \mod_visuallearning\local\scene_plan::NONE
                : \mod_visuallearning\local\scene_plan::json($data->sceneplan);
        }
        $fields = \mod_visuallearning\local\question::to_fields(\mod_visuallearning\local\question::from_form($data));
        foreach ($fields as $field => $value) {
            $record->$field = $value;
        }
        if ($page) {
            if (!empty($page->bundleid) && ($record->qtype ?? 'none') !== ($page->qtype ?? 'none')) {
                throw new moodle_exception('bundlequestiontype', 'mod_visuallearning');
            }
            $record->id = $page->id;
            $DB->update_record('visuallearning_pages', $record);
        } else {
            require_capability('mod/visuallearning:useai', $context);
            $parsed = ['pages' => [[
                'title' => $record->title, 'concept' => $record->concepttext, 'action' => $record->actiontext,
                'outcome' => $record->outcometext, 'image_prompt' => $record->imageprompt,
                'alt_text' => $record->alttext, 'summary' => $record->summarytext,
                'outcomes' => array_map(
                    fn($id) => $linkedoutcomes[$id]->code,
                    \mod_visuallearning\local\outcomes::page_ids($record)
                ),
                'question' => \mod_visuallearning\local\question::from_form($data),
                'card_image_prompts' => json_decode((string)($record->cardprompts ?? ''), true) ?: [],
                'diagram' => \mod_visuallearning\local\diagram::clean($record->diagram ?? null),
                'scene_plan' => \mod_visuallearning\local\scene_plan::clean($record->sceneplan ?? null),
            ]]];
            $summary = requests::quote($book, (int)$USER->id, [[
                'operation' => requests::IMPORT,
                'body' => ['_manual' => true, 'pageCount' => 1, 'titles' => [$record->title],
                    'maxCredits' => lmslabs::PAGE_CREDITS],
            ]], json_encode($parsed));
            \mod_visuallearning\local\quote_page::show($summary, $baseurl);
            exit;
        }
        // Edited text or prompts need new media, made only when the teacher confirms its price (step 3).
        media::refresh($book, $context);
        // A question added to or removed from the page changes what a full grade needs.
        visuallearning_update_grades($book);
        redirect(
            new moodle_url($baseurl, ['step' => 2]),
            get_string('pagesaved', 'mod_visuallearning'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    if ($page) {
        $form->set_data(
            [
                'pageid' => $page->id, 'title' => $page->title, 'concepttext' => $page->concepttext,
                'actiontext' => $page->actiontext, 'outcometext' => $page->outcometext,
                'imageprompt' => $page->imageprompt, 'alttext' => $page->alttext,
                'summarytext' => $page->summarytext,
                'outcomeids' => \mod_visuallearning\local\outcomes::page_ids($page),
                'cardprompt1' => \mod_visuallearning\local\picture_modes::card_prompts($page)[0],
                'cardprompt2' => \mod_visuallearning\local\picture_modes::card_prompts($page)[1],
                'cardprompt3' => \mod_visuallearning\local\picture_modes::card_prompts($page)[2],
                'diagram' => (string)($page->diagram ?? '') !== ''
                    ? json_encode(
                        json_decode($page->diagram),
                        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    ) : '',
                'noscene' => \mod_visuallearning\local\scene_plan::is_none($page) ? 1 : 0,
                'sceneplan' => \mod_visuallearning\local\scene_plan::is_none($page) ? ''
                    : \mod_visuallearning\local\scene_plan::for_editor($page),
            ] + \mod_visuallearning\local\question::to_form($page),
        );
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(
        $page ? get_string('editpage', 'mod_visuallearning', $page->pagenum)
            : get_string('addpage', 'mod_visuallearning'),
    );
    $form->display();
    echo $OUTPUT->footer();
    exit;
}


$pages = visuallearning_get_pages($book->id);

// The lesson is built in four steps, shown one at a time like slides.
media::refresh($book, $context);
$book = $DB->get_record('visuallearning', ['id' => $book->id], '*', MUST_EXIST);
$pages = visuallearning_get_pages($book->id);
$open = requests::open((int)$book->id);
$inprogress = count(array_filter($open, fn($r) => $r->status === 'pending'));
$total = count($pages);
$ready = ['image' => 0, 'audio' => 0];
foreach ($pages as $p) {
    $ready['image'] += (int)$p->imagestatus === VISUALLEARNING_MEDIA_READY ? 1 : 0;
    $ready['audio'] += (int)$p->audiostatus === VISUALLEARNING_MEDIA_READY ? 1 : 0;
}
$hascover = trim((string)$book->coverprompt) !== '';
$coverready = !$hascover || (int)$book->coverstatus === VISUALLEARNING_MEDIA_READY;
$mediadone = $total > 0 && $ready['image'] === $total && $ready['audio'] === $total && $coverready;
$mediastarted = $ready['image'] + $ready['audio'] > 0 || $open;
$done = [1 => $total > 0, 2 => $total > 0 && ($mediastarted || $mediadone), 3 => $mediadone, 4 => false];

// Open on the step the action belongs to, or on the first step still to do.
$step = optional_param('step', 0, PARAM_INT);
if ($step < 1 || $step > 4) {
    $step = !$total ? 1 : ($mediadone ? 4 : ($mediastarted ? 3 : 2));
}
// Refresh while LMS Labs requests run in the background.
$PAGE->requires->js_call_amd('mod_visuallearning/manage', 'init', [$inprogress ? 10 : 0, $step]);

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($book->name) . ' — ' . get_string('managepages', 'mod_visuallearning'));

// The lesson's choices in one quiet line, as the teacher made them on the settings cards.
$mode = \mod_visuallearning\local\picture_modes::of($book);
$stylename = \mod_visuallearning\local\visual_styles::options()[\mod_visuallearning\local\visual_styles::of($book)];
$summary = [
    \mod_visuallearning\local\learner_levels::options()[\mod_visuallearning\local\learner_levels::of($book)],
    \mod_visuallearning\local\approaches::options()[\mod_visuallearning\local\approaches::of($book)->key()],
    $mode === \mod_visuallearning\local\picture_modes::SVG ? get_string('summary_stills', 'mod_visuallearning', $stylename)
        : $stylename,
    $mode === \mod_visuallearning\local\picture_modes::ANIMATED ? get_string('visualstyle_animated', 'mod_visuallearning')
        : get_string($mode === \mod_visuallearning\local\picture_modes::SVG ? 'animate_on' : 'animate_off', 'mod_visuallearning'),
    get_string(\mod_visuallearning\local\visual_styles::callouts($book) ? 'callouts_on' : 'callouts_off', 'mod_visuallearning'),
    s(voices::language_name($book->language)) . ', ' . s($book->voice),
    get_string('summary_pages', 'mod_visuallearning', (int)$book->maxpages),
];
echo html_writer::tag(
    'p',
    implode(' &nbsp;·&nbsp; ', $summary) . ' &nbsp; ' .
        html_writer::link(
            new moodle_url('/course/modedit.php', ['update' => $cm->id, 'return' => 1]),
            get_string('editsettings', 'mod_visuallearning')
        ),
    ['class' => 'text-muted small'],
);
if (!$canai) {
    echo $OUTPUT->notification(get_string('nouseai', 'mod_visuallearning'), \core\output\notification::NOTIFY_INFO);
}

// Notices for the paid operations of one step that cannot run now (they fail closed).
$holdnotice = function (array $ops): string {
    global $OUTPUT;
    $holds = [];
    foreach ($ops as $op => $name) {
        if (($hold = lmslabs::hold($op)) !== null) {
            $holds[$hold][] = get_string('holdop_' . $name, 'mod_visuallearning');
        }
    }
    $html = '';
    foreach ($holds as $hold => $names) {
        $msg = get_string('hold_' . $hold, 'mod_visuallearning') . ' (' . implode(', ', $names) . ')';
        if (in_array($hold, ['nocredentials', 'off'], true) && has_capability('moodle/site:config', context_system::instance())) {
            $msg .= ' ' . html_writer::link(
                new moodle_url('/admin/settings.php', ['section' => 'modsettingvisuallearning']),
                get_string('configure', 'mod_visuallearning')
            );
        }
        $html .= $OUTPUT->notification($msg, \core\output\notification::NOTIFY_WARNING);
    }
    return $html;
};

// Slide navigation: Back and Next.
$nav = function (int $n, bool $nextok, string $hint = ''): string {
    $back = $n > 1 ? html_writer::tag(
        'button',
        get_string('wizard_back', 'mod_visuallearning'),
        ['type' => 'button', 'class' => 'mds-btn btn btn-secondary mds-btn--size-md', 'data-goto' => $n - 1]
    ) : html_writer::span('');
    $next = '';
    if ($n < 4) {
        $attrs = ['type' => 'button', 'class' => 'mds-btn btn btn-primary mds-btn--size-md', 'data-goto' => $n + 1];
        if (!$nextok) {
            $attrs['disabled'] = 'disabled';
        }
        $next = html_writer::tag('button', get_string('wizard_next_' . ($n + 1), 'mod_visuallearning'), $attrs);
    }
    $hint = $hint !== '' ? html_writer::span($hint, 'vl-wizard-hint text-muted small') : '';
    return html_writer::div($back . html_writer::div($hint . $next, 'vl-wizard-next'), 'vl-wizard-nav');
};

echo html_writer::start_div('vl-wizard', ['data-step' => $step, 'data-refresh' => $inprogress ? 10 : 0]);

// Step tracker.
$items = '';
for ($n = 1; $n <= 4; $n++) {
    $state = $done[$n] ? 'is-done' : '';
    $items .= html_writer::tag(
        'li',
        html_writer::tag(
            'button',
            html_writer::span($done[$n] ? '✓' : (string)$n, 'vl-wizard-dot') .
                html_writer::span(get_string('wizard_short_' . $n, 'mod_visuallearning'), 'vl-wizard-label'),
            ['type' => 'button', 'data-goto' => $n, 'class' => 'vl-wizard-tab ' . $state,
                'aria-current' => $n === $step ? 'step' : 'false']
        )
    );
}
$label = get_string('managepages', 'mod_visuallearning');
echo html_writer::tag('ol', $items, ['class' => 'vl-wizard-steps', 'aria-label' => $label]);

echo html_writer::start_div('vl-wizard-slides');

// Step 1: write the pages.
echo html_writer::start_tag('section', ['class' => 'vl-slide', 'data-slide' => 1, 'aria-labelledby' => 'vl-slide-1']);
echo html_writer::tag('h3', get_string('wizard_title_1', 'mod_visuallearning'), ['id' => 'vl-slide-1', 'tabindex' => '-1']);
$intro = get_string('wizard_intro_1', 'mod_visuallearning');
echo html_writer::tag('p', $intro, ['class' => 'vl-slide-intro']);
if ($total) {
    echo html_writer::div(
        html_writer::tag('h4', get_string('wizard_written', 'mod_visuallearning', $total)) .
        html_writer::tag('p', get_string('wizard_written_desc', 'mod_visuallearning')),
        'vl-written'
    );
}
echo $holdnotice(['page' => 'write', 'import' => 'import']);
// While Claude writes, the teacher sees that it is happening, and cannot buy the same lesson twice.
$writing = array_filter($open, fn($r) => in_array($r->operation, [requests::WRITE, requests::IMPORT], true));
foreach ($writing as $row) {
    if ($row->status !== 'pending') {
        echo $OUTPUT->notification(s(requests::export($row, $context)['message']), \core\output\notification::NOTIFY_WARNING);
    }
}
$writingnow = (bool)array_filter($writing, fn($r) => $r->status === 'pending');
if ($writingnow) {
    echo html_writer::div(
        html_writer::span('', 'vl-writing-pulse', ['aria-hidden' => 'true']) .
        html_writer::div(
            html_writer::tag('h4', get_string('wizard_writing', 'mod_visuallearning')) .
            html_writer::tag('p', get_string('wizard_writing_desc', 'mod_visuallearning')),
            'vl-writing-text'
        ),
        'vl-writing',
        ['role' => 'status']
    );
}
echo html_writer::start_div('vl-choice vl-choice-single' . ($writingnow ? ' d-none' : '') . ($total ? ' is-again' : ''));
echo html_writer::tag('h4', get_string($total ? 'wizard_choice_again' : 'wizard_choice_ai', 'mod_visuallearning'));
echo html_writer::tag('p', $total ? get_string('wizard_haspages', 'mod_visuallearning', $total)
    : get_string('wizard_choice_ai_desc', 'mod_visuallearning'));
if ($canai && !$writingnow && lmslabs::hold('page') === null) {
    echo visuallearning_button(
        new moodle_url($baseurl, ['action' => 'writequote', 'sesskey' => sesskey()]),
        get_string($pages ? 'writewithai_again' : 'writewithai', 'mod_visuallearning'),
        'post',
        !$pages,
        $pages ? get_string('writewithai_replace', 'mod_visuallearning') : ''
    );
}
echo html_writer::end_div();
echo $nav(1, $total > 0, $total ? '' : get_string('wizard_hint_1', 'mod_visuallearning'));
echo html_writer::end_tag('section');

// Step 2: check the pages.
echo html_writer::start_tag('section', ['class' => 'vl-slide', 'data-slide' => 2, 'aria-labelledby' => 'vl-slide-2']);
echo html_writer::tag('h3', get_string('wizard_title_2', 'mod_visuallearning'), ['id' => 'vl-slide-2', 'tabindex' => '-1']);
echo html_writer::tag('p', get_string('wizard_intro_2', 'mod_visuallearning', $total), ['class' => 'vl-slide-intro']);
// Learning outcome coverage: which pages teach each outcome linked to the activity (a warning only, never a block).
$pageoutcomes = \mod_visuallearning\local\outcomes::for_cm($cm);
if ($pageoutcomes && $total) {
    $coverage = \mod_visuallearning\local\outcomes::coverage($pageoutcomes, $pages);
    $missing = count(array_filter($coverage, fn($nums) => !$nums));
    $chips = '';
    foreach ($pageoutcomes as $o) {
        $nums = $coverage[$o->id];
        $chips .= html_writer::tag(
            'li',
            html_writer::span(s($o->code), 'vl-outcome-code') .
            html_writer::span(s($o->name), 'vl-outcome-name') .
            html_writer::span($nums ? get_string(
                count($nums) === 1 ? 'outcome_taughtonone' : 'outcome_taughton',
                'mod_visuallearning',
                implode(', ', $nums)
            )
                : get_string('outcome_nottaught', 'mod_visuallearning'), 'vl-outcome-status'),
            ['class' => 'vl-outcome ' . ($nums ? 'is-covered' : 'is-missing'), 'title' => s($o->text)]
        );
    }
    echo html_writer::div(
        html_writer::div(
            html_writer::tag('h4', get_string('outcomes_coverage', 'mod_visuallearning')) .
            html_writer::span(
                $missing ? get_string('outcomes_missing', 'mod_visuallearning', $missing)
                : get_string('outcomes_allcovered', 'mod_visuallearning'),
                'vl-outcomes-summary ' . ($missing ? 'is-missing' : 'is-covered')
            ),
            'vl-outcomes-head'
        ) .
        html_writer::tag('ul', $chips, ['class' => 'vl-outcomes-list']) .
        ($missing ? html_writer::tag('p', get_string('outcomes_missinghelp', 'mod_visuallearning'), ['class' => 'vl-outcomes-help'])
            : ''),
        'vl-outcomes-coverage'
    );
}
// Page thumbnails: the animated scene when the lesson has scenes and the page's scene is made, else the picture.
$scenethumbs = \mod_visuallearning\local\picture_modes::of($book) === \mod_visuallearning\local\picture_modes::SVG;
$thumbfile = function (stdClass $page) use ($context, $scenethumbs): ?stored_file {
    $scene = $scenethumbs ? media::svg_file($context, (int)$page->id) : null;
    return $scene ?? media::image_file($context, media::AREA_IMAGE, (int)$page->id);
};
echo html_writer::start_div('pb-manage-pages');
$position = 0;
foreach ($pages as $page) {
    $clips = media::clips($book, $page, $position++, count($pages));
    $image = $thumbfile($page);
    echo html_writer::start_div('pb-manage-page');
    echo html_writer::div(
        $image ? html_writer::empty_tag('img', ['src' => visuallearning_file_url($image), 'alt' => s($page->alttext)])
            : visuallearning_status_label((int)$page->imagestatus),
        'pb-manage-thumb',
    );
    echo html_writer::start_div('pb-manage-body');
    echo html_writer::tag('strong', (int)$page->pagenum . '. ' . format_string($page->title));
    foreach (VISUALLEARNING_CARDS as $card) {
        echo html_writer::tag(
            'p',
            html_writer::span(\mod_visuallearning\local\approaches::card_label($book, $card), 'pb-tag pb-tag-' . $card) .
                s($page->{$card . 'text'}),
        );
    }
    if ($pageoutcomes) {
        $tags = '';
        foreach (\mod_visuallearning\local\outcomes::page_ids($page) as $oid) {
            if (isset($pageoutcomes[$oid])) {
                $tags .= html_writer::span(
                    s($pageoutcomes[$oid]->code),
                    'vl-outcome-tag',
                    ['title' => s($pageoutcomes[$oid]->name)]
                );
            }
        }
        echo html_writer::div(
            $tags !== '' ? $tags
            : html_writer::span(get_string('pageoutcomes_none', 'mod_visuallearning'), 'vl-outcome-tag is-empty'),
            'vl-page-outcomes',
            ['aria-label' => get_string('pageoutcomes', 'mod_visuallearning')]
        );
    }
    if ($book->enablequiz) {
        echo \mod_visuallearning\local\question::teacher_summary($page, $context, $book);
    }
    echo html_writer::tag(
        'p',
        get_string('image', 'mod_visuallearning') . ': ' . visuallearning_status_label((int)$page->imagestatus) .
            ' &nbsp;·&nbsp; ' . get_string('voiceover', 'mod_visuallearning') . ': ' .
            visuallearning_status_label((int)$page->audiostatus),
        ['class' => 'small'],
    );
    $players = '';
    foreach ($clips as $part => $text) {
        $audio = media::clip_file($context, $book, $page, $part, $text);
        if ($audio) {
            $players .= html_writer::tag(
                'audio',
                '',
                ['controls' => 'controls', 'preload' => 'none', 'src' => visuallearning_file_url($audio),
                    'style' => 'width:100%;height:32px', 'title' => get_string('clip_' . $part, 'mod_visuallearning')],
            );
        }
    }
    if ($players !== '') {
        echo html_writer::tag(
            'details',
            html_writer::tag('summary', get_string('listen', 'mod_visuallearning'), ['class' => 'small']) . $players,
        );
    }
    $actions = [];
    $actions[] = visuallearning_button(
        new moodle_url($baseurl, ['action' => 'edit', 'pageid' => $page->id]),
        get_string('edit'),
        'get'
    );
    if ((int)$page->pagenum > 1) {
        $actions[] = visuallearning_button(
            new moodle_url($baseurl, ['action' => 'moveup', 'pageid' => $page->id, 'sesskey' => sesskey()]),
            '↑',
            'post',
        );
    }
    if ((int)$page->pagenum < $total) {
        $actions[] = visuallearning_button(
            new moodle_url($baseurl, ['action' => 'movedown', 'pageid' => $page->id, 'sesskey' => sesskey()]),
            '↓',
            'post',
        );
    }
    $actions[] = visuallearning_button(
        new moodle_url($baseurl, ['action' => 'delete', 'pageid' => $page->id, 'sesskey' => sesskey()]),
        get_string('delete'),
        'post',
        false,
        get_string('deletepage_confirm', 'mod_visuallearning'),
    );
    echo html_writer::div(implode('', $actions), 'pb-manage-actions');
    echo html_writer::end_div();
    echo html_writer::end_div();
}
echo html_writer::end_div();
if ($total < 20) {
    echo html_writer::div(
        visuallearning_button(
            new moodle_url($baseurl, ['action' => 'add']),
            get_string('addpage', 'mod_visuallearning'),
            'get'
        ),
        'mt-3',
    );
}
echo $nav(2, $total > 0);
echo html_writer::end_tag('section');

// Step 3: pictures and voiceover.
echo html_writer::start_tag('section', ['class' => 'vl-slide', 'data-slide' => 3, 'aria-labelledby' => 'vl-slide-3']);
echo html_writer::tag('h3', get_string('wizard_title_3', 'mod_visuallearning'), ['id' => 'vl-slide-3', 'tabindex' => '-1']);
echo html_writer::tag('p', get_string('wizard_intro_3', 'mod_visuallearning'), ['class' => 'vl-slide-intro']);
$optioncount = 0;
foreach ($pages as $p) {
    $optioncount += count(media::option_prompts($book, $p));
}
$sequence = \mod_visuallearning\local\picture_modes::of($book) === \mod_visuallearning\local\picture_modes::SEQUENCE;
$svgmode = \mod_visuallearning\local\picture_modes::of($book) === \mod_visuallearning\local\picture_modes::SVG;
echo $holdnotice(['image' => 'image'] + ($optioncount ? ['option' => 'option'] : []) + ($sequence ? ['card' => 'card'] : [])
    + ($svgmode ? ['animation' => 'animation'] : []) + ['voice' => 'voice']);
if ($svgmode) {
    echo html_writer::tag(
        'p',
        get_string('svgmode_intro', 'mod_visuallearning'),
        ['class' => 'small text-muted']
    );
}

// Open requests, by page: what is being made, and what needs the teacher.
$pendingby = [];
$problems = [];
$pendingrows = [];
foreach ($open as $row) {
    if ($row->status === 'pending') {
        if (
            !in_array($row->operation, [requests::IMAGE, requests::COVER, requests::OPTION, requests::VOICE, requests::CARD,
                requests::ANIMATION], true)
        ) {
            $pendingrows[] = $row;
            continue;
        }
        $kind = [requests::VOICE => 'audio', requests::CARD => 'card', requests::ANIMATION => 'animation'][$row->operation]
            ?? 'image';
        $pendingby[(int)$row->targetid][$kind] = ($pendingby[(int)$row->targetid][$kind] ?? 0) + 1;
        $pendingrows[] = $row;
    } else {
        $problems[] = $row;
    }
}
// One status chip: Ready / Being made (n) / Needs attention / Not made yet.
$chip = function (string $label, int $status, int $pending): string {
    $map = [
        VISUALLEARNING_MEDIA_READY => ['media_chip_ready', 'is-ready'],
        VISUALLEARNING_MEDIA_QUEUED => ['media_chip_making', 'is-making'],
        VISUALLEARNING_MEDIA_FAILED => ['media_chip_failed', 'is-failed'],
        VISUALLEARNING_MEDIA_PENDING => ['media_chip_todo', 'is-todo'],
    ];
    if ($pending && $status !== VISUALLEARNING_MEDIA_FAILED) {
        $status = VISUALLEARNING_MEDIA_QUEUED;
    }
    [$key, $class] = $map[$status] ?? $map[VISUALLEARNING_MEDIA_PENDING];
    $text = get_string($key, 'mod_visuallearning') . ($pending > 1 ? ' (' . $pending . ')' : '');
    return html_writer::span(
        html_writer::span($label, 'vl-chip-label') . html_writer::span($text, 'vl-chip-state'),
        'vl-chip ' . $class
    );
};
// Request rows (compact): title, status message and the buttons that apply.
$requestrow = function (stdClass $row) use ($context, $canai, $baseurl): string {
    $item = requests::export($row, $context);
    $buttons = '';
    if ($canai && $item['canrecheck'] && $row->status !== 'pending') {
        $buttons .= visuallearning_button(
            new moodle_url($baseurl, ['action' => 'check', 'requestid' => $row->id, 'sesskey' => sesskey()]),
            get_string('aireq_checkagain', 'mod_visuallearning'),
            'post'
        );
    }
    if ($canai && $item['candismiss']) {
        $buttons .= visuallearning_button(
            new moodle_url($baseurl, ['action' => 'dismiss', 'requestid' => $row->id, 'sesskey' => sesskey()]),
            get_string('aireq_dismiss', 'mod_visuallearning'),
            'post',
            false,
            in_array($row->status, requests::CHECKABLE, true) ? get_string('aireq_dismissconfirm', 'mod_visuallearning') : ''
        );
    }
    return html_writer::tag(
        'li',
        html_writer::div(
            html_writer::div(s($item['title']), 'vl-req-title') .
            html_writer::div(s($item['message']) . ' · ' . s($item['time']), 'vl-req-meta'),
            'vl-req-text'
        ) . ($buttons !== '' ? html_writer::div($buttons, 'vl-req-actions') : ''),
        ['class' => 'vl-req is-' . s($row->status)]
    );
};

if ($total) {
    // Status panel: the counts, one bar, and the one thing to do next.
    $made = $ready['image'] + $ready['audio'] + ($hascover && $coverready ? 1 : 0);
    $needed = 2 * $total + ($hascover ? 1 : 0);
    $percent = (int)round(100 * $made / max(1, $needed));
    $tile = function (string $label, string $value, string $class = ''): string {
        return html_writer::div(
            html_writer::div($value, 'vl-stat-value') . html_writer::div($label, 'vl-stat-label'),
            'vl-stat ' . $class
        );
    };
    $tiles = $tile(
        get_string('media_pictures', 'mod_visuallearning'),
        $ready['image'] . '/' . $total,
        $ready['image'] === $total ? 'is-ready' : ''
    );
    $tiles .= $tile(
        get_string('media_voiceover', 'mod_visuallearning'),
        $ready['audio'] . '/' . $total,
        $ready['audio'] === $total ? 'is-ready' : ''
    );
    if ($hascover) {
        $tiles .= $tile(get_string('cover', 'mod_visuallearning'), get_string(
            $coverready ? 'status_ready'
            : ((int)$book->coverstatus === VISUALLEARNING_MEDIA_QUEUED ? 'status_queued' : 'status_pending'),
            'mod_visuallearning'
        ), $coverready ? 'is-ready' : '');
    }
    if ($inprogress) {
        $live = html_writer::span('', 'vl-spinner', ['aria-hidden' => 'true']) .
            get_string('media_making', 'mod_visuallearning', $inprogress);
        $liveclass = 'is-making';
    } else if ($mediadone) {
        $live = get_string('media_alldone', 'mod_visuallearning');
        $liveclass = 'is-ready';
    } else {
        $live = get_string('media_todo', 'mod_visuallearning', $needed - $made);
        $liveclass = 'is-todo';
    }
    $actions = '';
    if ($canai && !$mediadone) {
        $actions .= visuallearning_button(
            new moodle_url($baseurl, ['action' => 'quote', 'what' => 'missing', 'sesskey' => sesskey()]),
            get_string('generatemissing', 'mod_visuallearning'),
            'post',
            !$inprogress
        );
    }
    echo html_writer::div(
        html_writer::div($tiles, 'vl-stats') .
        html_writer::div(
            html_writer::div('', 'vl-meter-fill', ['style' => 'width:' . $percent . '%']),
            'vl-meter',
            ['role' => 'progressbar', 'aria-valuenow' => $percent, 'aria-valuemin' => 0, 'aria-valuemax' => 100]
        ) .
        html_writer::div(
            html_writer::div($live, 'vl-live ' . $liveclass, ['role' => 'status']) .
            ($actions !== '' ? html_writer::div($actions, 'vl-panel-actions') : ''),
            'vl-panel-foot'
        ),
        'vl-media-panel'
    );
}

// Only the requests that need the teacher are shown in full.
if ($problems) {
    echo html_writer::tag('h4', get_string('media_attention', 'mod_visuallearning', count($problems)), ['class' => 'vl-h4']);
    echo html_writer::tag('ul', implode('', array_map($requestrow, $problems)), ['class' => 'vl-req-list is-problems']);
}

// Every page, with what it has and what is being made.
if ($total) {
    echo html_writer::tag('h4', get_string('media_bypage', 'mod_visuallearning'), ['class' => 'vl-h4']);
    $cards = '';
    $remake = function (array $buttons): string {
        return html_writer::tag(
            'details',
            html_writer::tag('summary', get_string('media_remake', 'mod_visuallearning')) .
            html_writer::div(implode('', $buttons), 'vl-remake-buttons'),
            ['class' => 'vl-remake']
        );
    };
    $quoteurl = fn(string $kinds, int $pageid = 0) => new moodle_url($baseurl, ['action' => 'quote', 'what' => 'all',
        'kinds' => $kinds, 'pageid' => $pageid, 'sesskey' => sesskey()]);
    if ($hascover) {
        $cover = media::image_file($context, media::AREA_COVER, 0);
        $coverpending = $pendingby[0]['image'] ?? 0;
        $cards .= html_writer::div(
            html_writer::div(
                $cover ? html_writer::empty_tag('img', ['src' => visuallearning_file_url($cover), 'alt' => ''])
                    : html_writer::span('', $coverpending ? 'vl-shimmer' : 'vl-empty'),
                'vl-media-thumb'
            ) .
            html_writer::div(
                html_writer::div(get_string('cover', 'mod_visuallearning'), 'vl-media-title') .
                html_writer::div($chip(
                    get_string('media_picture', 'mod_visuallearning'),
                    (int)$book->coverstatus,
                    $coverpending
                ), 'vl-chips') .
                ($canai ? $remake([visuallearning_button(
                    $quoteurl('cover'),
                    get_string('regenimage', 'mod_visuallearning'),
                    'post'
                )]) : ''),
                'vl-media-body'
            ),
            'vl-media-card is-cover'
        );
    }
    foreach ($pages as $page) {
        $image = $thumbfile($page);
        $pend = $pendingby[(int)$page->id] ?? [];
        $buttons = [visuallearning_button(
            $quoteurl('image', (int)$page->id),
            get_string('regenpageimage', 'mod_visuallearning'),
            'post'
        )];
        if (media::option_prompts($book, $page)) {
            $buttons[] = visuallearning_button(
                $quoteurl('option', (int)$page->id),
                get_string('regenoptions', 'mod_visuallearning'),
                'post'
            );
        }
        $cardchip = '';
        if ($sequence && !empty($page->bundleid) && media::card_prompts($book, $page)) {
            $made = count(array_filter(array_column(media::card_chain($context, $book, $page), 'file')));
            $buttons[] = visuallearning_button(
                $quoteurl('card', (int)$page->id),
                get_string('regencards', 'mod_visuallearning'),
                'post'
            );
            $cardchip = $chip(
                get_string('media_cards', 'mod_visuallearning', $made),
                $made === \mod_visuallearning\local\picture_modes::CARDS
                    ? VISUALLEARNING_MEDIA_READY : VISUALLEARNING_MEDIA_PENDING,
                $pend['card'] ?? 0
            );
        }
        if ($svgmode && ($svgprompt = media::svg_prompt($book, $page)) !== '') {
            $svgready = media::svg_current($context, (int)$page->id, media::svg_key($book, $page));
            $buttons[] = visuallearning_button(
                $quoteurl('animation', (int)$page->id),
                get_string('regenanimation', 'mod_visuallearning'),
                'post'
            );
            $cardchip .= $chip(
                get_string('media_animation', 'mod_visuallearning'),
                $svgready ? VISUALLEARNING_MEDIA_READY
                    : VISUALLEARNING_MEDIA_PENDING,
                $pend['animation'] ?? 0
            );
        }
        $buttons[] = visuallearning_button(
            $quoteurl('voice', (int)$page->id),
            get_string('regenaudio', 'mod_visuallearning'),
            'post'
        );
        // The teacher's own HTML in place of the picture (no credits: nothing is made by LMS Labs).
        $ownhtml = media::html_file($context, (int)$page->id);
        if ($ownhtml) {
            $cardchip .= $chip(get_string('media_customhtml', 'mod_visuallearning'), VISUALLEARNING_MEDIA_READY, 0);
        }
        if (!$canai) {
            $buttons = [];
        }
        if ($canhtml) {
            $buttons[] = visuallearning_button(
                new moodle_url('/mod/visuallearning/customhtml.php', ['id' => $cm->id, 'pageid' => $page->id]),
                get_string($ownhtml ? 'customhtml_change' : 'customhtml_use', 'mod_visuallearning'),
                'get'
            );
        }
        $cards .= html_writer::div(
            html_writer::div(
                $image ? html_writer::empty_tag('img', ['src' => visuallearning_file_url($image), 'alt' => s($page->alttext)])
                    : html_writer::span('', !empty($pend['image']) ? 'vl-shimmer' : 'vl-empty'),
                'vl-media-thumb'
            ) .
            html_writer::div(
                html_writer::div(
                    (int)$page->pagenum . '. ' . format_string($page->title, true, ['context' => $context]),
                    'vl-media-title'
                ) .
                html_writer::div(
                    $chip(get_string('media_picture', 'mod_visuallearning'), (int)$page->imagestatus, $pend['image'] ?? 0) .
                    $cardchip .
                    $chip(get_string('media_voice', 'mod_visuallearning'), (int)$page->audiostatus, $pend['audio'] ?? 0),
                    'vl-chips'
                ) .
                ($buttons ? $remake($buttons) : ''),
                'vl-media-body'
            ),
            'vl-media-card' . ($ownhtml ? ' has-customhtml' : '')
        );
    }
    echo html_writer::div($cards, 'vl-media-grid vl-media-grid-production');
    if ($canai) {
        echo html_writer::div(
            visuallearning_button(
                new moodle_url($baseurl, ['action' => 'quote', 'what' => 'all', 'sesskey' => sesskey()]),
                get_string('regenerateall', 'mod_visuallearning'),
                'post'
            ),
            'vl-remake-all'
        );
    }
}

// Requests still running: one line, with the list behind it.
if ($pendingrows) {
    echo html_writer::tag(
        'details',
        html_writer::tag('summary', get_string('media_inprogresslist', 'mod_visuallearning', count($pendingrows))) .
        html_writer::tag('ul', implode('', array_map($requestrow, $pendingrows)), ['class' => 'vl-req-list']),
        ['class' => 'vl-inprogress']
    );
}
echo $nav(3, $total > 0, $mediadone || !$total ? '' : get_string('wizard_hint_3', 'mod_visuallearning'));
echo html_writer::end_tag('section');

// Step 4: the lesson is ready - what learners will see, and what to do next.
echo html_writer::start_tag('section', ['class' => 'vl-slide', 'data-slide' => 4, 'aria-labelledby' => 'vl-slide-4']);
$visible = (bool)$cm->visible;
if ($mediadone) {
    echo html_writer::div(
        html_writer::div(
            '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" ' .
                'stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'vl-ready-tick'
        ) . html_writer::div(
            html_writer::tag('h3', get_string('wizard_title_4', 'mod_visuallearning'), ['id' => 'vl-slide-4', 'tabindex' => '-1']) .
            html_writer::tag('p', get_string('wizard_intro_4', 'mod_visuallearning', (object)['pages' => $total,
                'questions' => count(array_filter($pages, fn($p) => \mod_visuallearning\local\question::of_page($p)))])),
            'vl-ready-text'
        ),
        'vl-ready-hero'
    );
} else {
    echo html_writer::tag(
        'h3',
        get_string('wizard_title_4_notready', 'mod_visuallearning'),
        ['id' => 'vl-slide-4', 'tabindex' => '-1']
    );
    echo html_writer::tag('p', get_string('wizard_intro_4_notready', 'mod_visuallearning'), ['class' => 'vl-slide-intro']);
}
// A filmstrip of the slides learners will see.
$strip = '';
$cover = $hascover ? media::image_file($context, media::AREA_COVER, 0) : null;
if ($cover) {
    $strip .= html_writer::div(html_writer::empty_tag('img', ['src' => visuallearning_file_url($cover), 'alt' => '']) .
        html_writer::span(get_string('cover', 'mod_visuallearning')), 'vl-frame');
}
foreach ($pages as $page) {
    $image = $thumbfile($page);
    $strip .= html_writer::div(
        ($image ? html_writer::empty_tag('img', ['src' => visuallearning_file_url($image), 'alt' => ''])
            : html_writer::span('', 'vl-frame-empty')) .
        html_writer::span((int)$page->pagenum . '. ' . format_string($page->title)),
        'vl-frame'
    );
}
if ($strip !== '') {
    echo html_writer::div($strip, 'vl-filmstrip', ['aria-label' => get_string('wizard_slides', 'mod_visuallearning')]);
}
// Teacher check: AI writes the lesson, the teacher answers for it (EU AI Act, editorial responsibility).
if ($total) {
    $checked = responsible_ai::is_reviewed($book);
    $reviewurl = new moodle_url($baseurl, ['action' => $checked ? 'unreview' : 'reviewed', 'sesskey' => sesskey()]);
    $reviewtext = $checked
        ? get_string('review_checkedby', 'mod_visuallearning', (object)[
            'name' => s(responsible_ai::reviewer_name($book) ?: get_string('defaultcourseteacher')),
            'date' => userdate((int)$book->timereviewed, get_string('strftimedate', 'langconfig')),
        ])
        : get_string(responsible_ai::review_required() ? 'review_needed_required' : 'review_needed', 'mod_visuallearning');
    echo html_writer::div(
        html_writer::div(
            html_writer::tag('h4', get_string('review_heading', 'mod_visuallearning'), ['class' => 'vl-sub']) .
            html_writer::tag('p', $reviewtext)
        ) .
        html_writer::link(
            $reviewurl,
            get_string($checked ? 'review_withdraw' : 'review_markchecked', 'mod_visuallearning'),
            ['class' => 'btn ' . ($checked ? 'btn-secondary' : 'btn-primary')]
        ),
        'vl-review-card' . ($checked ? ' is-checked' : '')
    );
    // AI literacy for the teacher: what AI did, its limits, and their part (EU AI Act, Article 4).
    echo html_writer::tag(
        'details',
        html_writer::tag('summary', get_string('ailiteracy_heading', 'mod_visuallearning')) .
            html_writer::alist([
                get_string('ailiteracy_made', 'mod_visuallearning'),
                get_string('ailiteracy_limits', 'mod_visuallearning'),
                get_string('ailiteracy_you', 'mod_visuallearning'),
                get_string('ailiteracy_learners', 'mod_visuallearning'),
                get_string('ailiteracy_report', 'mod_visuallearning'),
            ], ['class' => 'vl-checklist']),
        ['class' => 'vl-ailiteracy']
    );
}
$preview = new moodle_url('/mod/visuallearning/view.php', ['id' => $cm->id]);
$actions = html_writer::link(
    $preview,
    get_string('previewbook', 'mod_visuallearning'),
    ['class' => 'mds-btn btn btn-primary mds-btn--size-md']
);
$actions .= html_writer::link(
    new moodle_url('/mod/visuallearning/export.php', ['id' => $cm->id]),
    get_string('export_button', 'mod_visuallearning'),
    ['class' => 'mds-btn btn btn-secondary mds-btn--size-md']
);
echo html_writer::div($actions, 'pb-manage-actions vl-ready-actions');
// What to do next.
$next = [
    get_string($visible ? 'wizard_next_visible' : 'wizard_next_hidden', 'mod_visuallearning'),
    get_string('wizard_next_preview', 'mod_visuallearning'),
    get_string('wizard_next_report', 'mod_visuallearning', html_writer::link(
        new moodle_url('/mod/visuallearning/report.php', ['id' => $cm->id]),
        get_string('report', 'mod_visuallearning')
    )),
    get_string('wizard_next_reuse', 'mod_visuallearning'),
];
echo html_writer::tag('h4', get_string('wizard_whatnext', 'mod_visuallearning'), ['class' => 'vl-sub']);
echo html_writer::alist($next, ['class' => 'vl-checklist'], 'ol');
echo $nav(4, false);
echo html_writer::end_tag('section');

echo html_writer::end_div();
echo html_writer::end_div();

echo $OUTPUT->footer();
