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

namespace mod_visuallearning\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Saves a learner's private note for one page of a lesson (or, with page 0, for the whole lesson).
 *
 * Notes belong to the learner who wrote them: they are never shown to anyone else, never graded and never
 * count towards completion. An empty note deletes the row.
 *
 * @package    mod_visuallearning
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_note extends external_api {
    /** Longest note kept, in characters. */
    public const MAXLENGTH = 4000;

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters(
            [
                'cmid' => new external_value(PARAM_INT, 'Course module id'),
                'pageid' => new external_value(PARAM_INT, 'Page id, or 0 for the whole lesson'),
                'note' => new external_value(PARAM_TEXT, 'The note, plain text'),
            ],
        );
    }

    /**
     * Execute.
     *
     * @param int $cmid
     * @param int $pageid
     * @param string $note
     * @return array
     */
    public static function execute(int $cmid, int $pageid, string $note): array {
        global $DB, $USER;
        $params = self::validate_parameters(
            self::execute_parameters(),
            ['cmid' => $cmid, 'pageid' => $pageid, 'note' => $note]
        );

        [$course, $cm] = get_course_and_cm_from_cmid($params['cmid'], 'visuallearning');
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/visuallearning:view', $context);

        if ($params['pageid'] > 0) {
            $DB->get_record(
                'visuallearning_pages',
                ['id' => $params['pageid'], 'visuallearningid' => $cm->instance],
                'id',
                MUST_EXIST
            );
        }
        $text = trim(\core_text::substr(clean_param($params['note'], PARAM_TEXT), 0, self::MAXLENGTH));
        $key = ['visuallearningid' => $cm->instance, 'userid' => $USER->id, 'pageid' => $params['pageid']];
        $existing = $DB->get_record('visuallearning_notes', $key);
        if ($text === '') {
            if ($existing) {
                $DB->delete_records('visuallearning_notes', ['id' => $existing->id]);
            }
        } else if ($existing) {
            $DB->update_record('visuallearning_notes', (object)['id' => $existing->id, 'note' => $text,
                'timemodified' => time()]);
        } else {
            $DB->insert_record('visuallearning_notes', (object)($key + ['note' => $text, 'timemodified' => time()]));
        }
        return ['saved' => true, 'count' => $DB->count_records('visuallearning_notes', [
            'visuallearningid' => $cm->instance, 'userid' => $USER->id])];
    }

    /**
     * Return description.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure(
            [
                'saved' => new external_value(PARAM_BOOL, 'The note was saved'),
                'count' => new external_value(PARAM_INT, 'Notes this learner has in the lesson'),
            ],
        );
    }
}
