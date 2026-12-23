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
 * AI Visual Learning upgrade steps.
 *
 * @package    mod_visuallearning
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_visuallearning_upgrade($oldversion) {
    global $CFG, $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026101800) {
        // Mixed check questions (true or false, picture pick, matching, sorting), feedback and interface sounds.
        $table = new xmldb_table('visuallearning');
        $fields = [
            new xmldb_field(
                'questiontypes',
                XMLDB_TYPE_CHAR,
                '64',
                null,
                XMLDB_NOTNULL,
                null,
                'truefalse,pick,match,sort',
                'enablequiz'
            ),
            new xmldb_field('pickimages', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'questiontypes'),
            new xmldb_field('sounds', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'pickimages'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        $table = new xmldb_table('visuallearning_pages');
        $fields = [
            new xmldb_field('qtype', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'truefalse', 'tfanswer'),
            new xmldb_field('qdata', XMLDB_TYPE_TEXT, null, null, null, null, null, 'qtype'),
            new xmldb_field('feedback', XMLDB_TYPE_TEXT, null, null, null, null, null, 'qdata'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        $table = new xmldb_table('visuallearning_progress');
        $field = new xmldb_field('relisten', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'timepassed');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // The true/false clip is now the question clip. Same text, so the clip already made keeps playing (and is
        // not paid for again): only its file name changes.
        $fs = get_file_storage();
        $files = $DB->get_records_select(
            'files',
            "component = 'mod_visuallearning' AND filearea = 'audio' AND " . $DB->sql_like('filename', ':prefix'),
            ['prefix' => 'statement-%']
        );
        foreach ($files as $record) {
            $file = $fs->get_file_instance($record);
            $name = 'question-' . substr($file->get_filename(), strlen('statement-'));
            if (!$fs->file_exists($file->get_contextid(), 'mod_visuallearning', 'audio', $file->get_itemid(), '/', $name)) {
                $file->rename('/', $name);
            }
        }
        $DB->set_field('visuallearning_aireq', 'part', 'question', ['operation' => 'voice', 'part' => 'statement']);

        upgrade_mod_savepoint(true, 2026101800, 'visuallearning');
    }

    if ($oldversion < 2026101802) {
        $table = new xmldb_table('visuallearning_pages');
        foreach (['bundleid' => 36, 'slideid' => 36, 'bundlesite' => 64, 'bundledeliveries' => null] as $name => $length) {
            $field = new xmldb_field($name, $length ? XMLDB_TYPE_CHAR : XMLDB_TYPE_TEXT, $length, null, null);
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2026101802, 'visuallearning');
    }

    if ($oldversion < 2026101811) {
        // Gradebook: every lesson gets a grade out of 100 (the share of check questions answered correctly).
        $table = new xmldb_table('visuallearning');
        $field = new xmldb_field('grade', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '100', 'completionquiz');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Grade items and learners' grades are made by a one-off task straight after the upgrade: writing grades
        // updates completion, which Moodle does not allow while an upgrade is running.
        \core\task\manager::queue_adhoc_task(new \mod_visuallearning\task\regrade(), true);
        upgrade_mod_savepoint(true, 2026101811, 'visuallearning');
    }

    if ($oldversion < 2026101815) {
        // Teaching approach and visual style: existing lessons are workplace stories in the illustration style, which
        // make exactly the same prompts as before, so no picture needs making again.
        $table = new xmldb_table('visuallearning');
        $fields = [
            new xmldb_field('teachingapproach', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'story', 'imagestyle'),
            new xmldb_field(
                'visualstyle',
                XMLDB_TYPE_CHAR,
                '30',
                null,
                XMLDB_NOTNULL,
                null,
                'illustration',
                'teachingapproach'
            ),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2026101815, 'visuallearning');
    }

    if ($oldversion < 2026101816) {
        // Picture modes: one picture per page (as before), one per card, or animated diagrams.
        $table = new xmldb_table('visuallearning');
        $field = new xmldb_field('picturemode', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'single', 'visualstyle');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $table = new xmldb_table('visuallearning_pages');
        foreach (['cardprompts', 'diagram'] as $name) {
            $field = new xmldb_field($name, XMLDB_TYPE_TEXT, null, null, null, null, null, 'lasterror');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2026101816, 'visuallearning');
    }

    if ($oldversion < 2026102006) {
        // Lessons are written with 4, 8 or 12 pages (whole recap groups): each setting moves to the nearest
        // allowed count. Pages already in a lesson are kept as they are.
        $table = new xmldb_table('visuallearning');
        $field = new xmldb_field('maxpages', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '8', 'sourcecontent');
        $dbman->change_field_default($table, $field);
        $DB->execute("UPDATE {visuallearning} SET maxpages = 4 WHERE maxpages <= 4");
        $DB->execute("UPDATE {visuallearning} SET maxpages = 8 WHERE maxpages > 4 AND maxpages <= 8");
        $DB->execute("UPDATE {visuallearning} SET maxpages = 12 WHERE maxpages > 8");
        $default = get_config('mod_visuallearning', 'defaultmaxpages');
        if ($default !== false) {
            $value = (int)$default;
            set_config('defaultmaxpages', $value <= 4 ? 4 : ($value <= 8 ? 8 : 12), 'mod_visuallearning');
        }
        // Who the lesson is for; existing lessons are for adult learners, as before.
        $field = new xmldb_field('learnerlevel', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'adult', 'picturemode');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Animated diagrams are now chosen as a visual style.
        if (get_config('mod_visuallearning', 'defaultpicturemode') === 'animated') {
            set_config('defaultvisualstyle', 'animated', 'mod_visuallearning');
            set_config('defaultpicturemode', 'single', 'mod_visuallearning');
        }
        upgrade_mod_savepoint(true, 2026102006, 'visuallearning');
    }
    if ($oldversion < 2026102010) {
        $table = new xmldb_table('visuallearning');
        foreach (\mod_visuallearning\local\animation_settings::OPTIONS as $name => $values) {
            $field = new xmldb_field($name, XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, $values[0]);
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2026102010, 'visuallearning');
    }
    if ($oldversion < 2026102100) {
        // 1.6.0 gave every new lesson the "Automatic" animation engine, which turned picture lessons into animated
        // ones and blocked page writing until LMS Labs shipped the engine. The engine now applies only to
        // animated-diagram lessons; picture lessons go back to their own picture mode.
        $DB->execute("UPDATE {visuallearning} SET animationmode = 'legacy'
                       WHERE animationmode = 'automatic' AND picturemode <> 'animated'");
        upgrade_mod_savepoint(true, 2026102100, 'visuallearning');
    }
    if ($oldversion < 2026102102) {
        $table = new xmldb_table('visuallearning_pages');
        $field = new xmldb_field('sceneplan', XMLDB_TYPE_TEXT, null, null, null, null, null, 'diagram');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026102102, 'visuallearning');
    }
    if ($oldversion < 2026102200) {
        // 1.8.0: optional learning objectives, prior knowledge and unit code, and the lesson-wide scene style.
        $table = new xmldb_table('visuallearning');
        $fields = [
            new xmldb_field('objectives', XMLDB_TYPE_TEXT, null, null, null, null, null, 'sourcecontent'),
            new xmldb_field('priorknowledge', XMLDB_TYPE_TEXT, null, null, null, null, null, 'objectives'),
            new xmldb_field('unitcode', XMLDB_TYPE_CHAR, '100', null, null, null, null, 'priorknowledge'),
            new xmldb_field('scenestyle', XMLDB_TYPE_TEXT, null, null, null, null, null, 'unitcode'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2026102200, 'visuallearning');
    }

    if ($oldversion < 2026102201) {
        // 1.8.0: the callouts choice, and new picture prompts for Nano Banana and Claude.
        $table = new xmldb_table('visuallearning');
        $field = new xmldb_field('callouts', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'scenestyle');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Explanations always allowed a few labels: they keep them. Workplace stories stay free of words.
        $DB->set_field_select('visuallearning', 'callouts', 1, 'teachingapproach = ?', ['science']);
        // The prompts changed, so every picture already made is renamed to its new prompt: nothing is made again.
        \mod_visuallearning\local\media::restamp_all();
        upgrade_mod_savepoint(true, 2026102201, 'visuallearning');
    }

    if ($oldversion < 2026102202) {
        // 1.8.0: the teacher's extra instructions for the AI.
        $table = new xmldb_table('visuallearning');
        $field = new xmldb_field('aiinstructions', XMLDB_TYPE_TEXT, null, null, null, null, null, 'scenestyle');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026102202, 'visuallearning');
    }

    if ($oldversion < 2026102203) {
        // 1.8.0: every still picture is made by OpenAI GPT Image. The default art direction no longer names an audience
        // ("for adult learners" contradicted school lessons), and picture prompts carry the lesson's fixed layout.
        foreach (\mod_visuallearning\local\visual_styles::LEGACY_DEFAULTS as $legacy) {
            if (trim((string)get_config('mod_visuallearning', 'defaultimagestyle')) === $legacy) {
                unset_config('defaultimagestyle', 'mod_visuallearning');
            }
            // Compared in PHP: a text column cannot be compared in full in SQL on every database.
            $like = $DB->sql_like('imagestyle', '?');
            $rows = $DB->get_records_select(
                'visuallearning',
                $like,
                [$DB->sql_like_escape(substr($legacy, 0, 60)) . '%'],
                '',
                'id, imagestyle'
            );
            foreach ($rows as $row) {
                if (trim((string)$row->imagestyle) === $legacy) {
                    $DB->set_field('visuallearning', 'imagestyle', '', ['id' => $row->id]);
                }
            }
        }
        // Pictures already made stay current: they are renamed to their new prompts, so nothing is made again.
        \mod_visuallearning\local\media::restamp_all();
        upgrade_mod_savepoint(true, 2026102203, 'visuallearning');
    }

    if ($oldversion < 2026102302) {
        // 1.8.3: teachers can let learners simply try again after a wrong answer (on by default, as before).
        $table = new xmldb_table('visuallearning');
        $field = new xmldb_field('relistenlock', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'sounds');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026102302, 'visuallearning');
    }

    if ($oldversion < 2026112400) {
        // 1.10.0: Moodle learning outcomes. Pages are tagged with the outcomes they teach; lessons can show them to
        // learners and rate scaled outcomes from the check questions.
        $table = new xmldb_table('visuallearning');
        $fields = [
            new xmldb_field('showoutcomes', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'grade'),
            new xmldb_field('outcomerating', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'showoutcomes'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        $table = new xmldb_table('visuallearning_pages');
        $field = new xmldb_field('outcomes', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'sceneplan');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026112400, 'visuallearning');
    }

    if ($oldversion < 2026112600) {
        // 1.10.0: responsible AI (EU AI Act). Record the teacher who checked an AI-made lesson.
        $table = new xmldb_table('visuallearning');
        $fields = [
            new xmldb_field('reviewedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'outcomerating'),
            new xmldb_field('timereviewed', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'reviewedby'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2026112600, 'visuallearning');
    }

    if ($oldversion < 2026112800) {
        // 1.10.0 was also released to main as 2026112600 (Bring your own AI) without the fields added in 2026112400 and
        // 2026112600 above, so a site on that build skipped those steps. Add any field that is still missing.
        $fields = [
            'visuallearning' => [
                new xmldb_field('showoutcomes', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'grade'),
                new xmldb_field('outcomerating', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'showoutcomes'),
                new xmldb_field('reviewedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'outcomerating'),
                new xmldb_field('timereviewed', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'reviewedby'),
            ],
            'visuallearning_pages' => [
                new xmldb_field('outcomes', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'sceneplan'),
            ],
        ];
        foreach ($fields as $tablename => $tablefields) {
            $table = new xmldb_table($tablename);
            foreach ($tablefields as $field) {
                if (!$dbman->field_exists($table, $field)) {
                    $dbman->add_field($table, $field);
                }
            }
        }
        upgrade_mod_savepoint(true, 2026112800, 'visuallearning');
    }

    if ($oldversion < 2026120800) {
        // 1.14.0: the lesson setting "Animation type" (which Try it types the AI may use), and what each learner did
        // with Try it on each page.
        $fields = [
            'visuallearning' => [
                new xmldb_field(
                    'animationtypes',
                    XMLDB_TYPE_CHAR,
                    '64',
                    null,
                    XMLDB_NOTNULL,
                    null,
                    'slider,switch,find,order',
                    'animationpacing'
                ),
            ],
            'visuallearning_progress' => [
                new xmldb_field('tryit', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'relisten'),
                new xmldb_field('timetryit', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'tryit'),
            ],
        ];
        foreach ($fields as $tablename => $tablefields) {
            $table = new xmldb_table($tablename);
            foreach ($tablefields as $field) {
                if (!$dbman->field_exists($table, $field)) {
                    $dbman->add_field($table, $field);
                }
            }
        }
        upgrade_mod_savepoint(true, 2026120800, 'visuallearning');
    }

    if ($oldversion < 2026120900) {
        // 1.15.0: "Do the steps" replaces the retired "Put in order". A lesson that allowed put in order allows do the
        // steps instead, and new lessons allow every type.
        $table = new xmldb_table('visuallearning');
        $field = new xmldb_field(
            'animationtypes',
            XMLDB_TYPE_CHAR,
            '64',
            null,
            XMLDB_NOTNULL,
            null,
            'slider,switch,find,steps',
            'animationpacing'
        );
        $dbman->change_field_default($table, $field);
        $rs = $DB->get_recordset_select(
            'visuallearning',
            $DB->sql_like('animationtypes', ':o'),
            ['o' => '%order%'],
            '',
            'id, animationtypes'
        );
        foreach ($rs as $book) {
            $types = array_map(fn($t) => $t === 'order' ? 'steps' : $t, explode(',', $book->animationtypes));
            $DB->set_field('visuallearning', 'animationtypes', implode(',', array_unique($types)), ['id' => $book->id]);
        }
        $rs->close();
        upgrade_mod_savepoint(true, 2026120900, 'visuallearning');
    }

    if ($oldversion < 2026121400) {
        // 1.16.0: Motion Explainer. Each page keeps its beats; each lesson keeps its stage and accent colour.
        $fields = [
            'visuallearning' => [
                new xmldb_field('accentcolor', XMLDB_TYPE_CHAR, '7', null, null, null, null, 'animationtypes'),
                new xmldb_field('stagestyle', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'white', 'accentcolor'),
            ],
            'visuallearning_pages' => [
                new xmldb_field('explainer', XMLDB_TYPE_TEXT, null, null, null, null, null, 'sceneplan'),
            ],
        ];
        foreach ($fields as $tablename => $tablefields) {
            $table = new xmldb_table($tablename);
            foreach ($tablefields as $field) {
                if (!$dbman->field_exists($table, $field)) {
                    $dbman->add_field($table, $field);
                }
            }
        }
        upgrade_mod_savepoint(true, 2026121400, 'visuallearning');
    }

    if ($oldversion < 2026122206) {
        // 1.18.0: a learner's private notes, one per page.
        $table = new xmldb_table('visuallearning_notes');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('visuallearningid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('pageid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('note', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('visuallearningid', XMLDB_KEY_FOREIGN, ['visuallearningid'], 'visuallearning', ['id']);
            $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $table->add_index('useritem', XMLDB_INDEX_UNIQUE, ['visuallearningid', 'userid', 'pageid']);
            $dbman->create_table($table);
        }
        upgrade_mod_savepoint(true, 2026122206, 'visuallearning');
    }

    if ($oldversion < 2026122301) {
        // 1.19.19: a short heading per card, summarising its text, instead of a generic "Key point N" always.
        $table = new xmldb_table('visuallearning_pages');
        $fields = [
            new xmldb_field('concepttitle', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'concepttext'),
            new xmldb_field('actiontitle', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'actiontext'),
            new xmldb_field('outcometitle', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'outcometext'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2026122301, 'visuallearning');
    }
    return true;
}
