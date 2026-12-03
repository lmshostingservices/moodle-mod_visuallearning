<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Step 3 of the lesson editor: the media status panel and the page gallery.
 *
 * Included by manage.php in its own scope (it reads the variables manage.php has set up), and by the gallery test
 * fixture, so the markup the test checks is exactly the markup teachers see.
 *
 * @package    mod_visuallearning
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_visuallearning\local\ai\requests;
use mod_visuallearning\local\media;

defined('MOODLE_INTERNAL') || die();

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
