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

namespace mod_visuallearning;

use mod_visuallearning\local\explainer;
use mod_visuallearning\local\importer;
use mod_visuallearning\local\picture_modes;

/**
 * Motion Explainer (1.16.0): beats are rebuilt from an allowlist, gaps are filled from the page, colours always read,
 * and the player gets exactly what it draws.
 *
 * @package    mod_visuallearning
 * @category   test
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_visuallearning\local\explainer
 */
final class explainer_test extends \advanced_testcase {
    /**
     * Three valid beats.
     *
     * @return array
     */
    protected function beats(): array {
        return ['beats' => [
            ['part' => 'bignum', 'label' => 'The new {range}', 'range' => [4, 4.25], 'suffix' => '%', 'delta' => '+0.25'],
            ['part' => 'crowd', 'title' => 'Who decides?', 'count' => 12, 'tone' => 'accent', 'label' => '12 members'],
            ['part' => 'balance', 'title' => 'The {balancing act}', 'tilt' => 'left',
                'left' => ['label' => 'Inflation', 'icon' => 'cart', 'tone' => 'bad'],
                'right' => ['label' => 'Jobs', 'icon' => 'briefcase', 'tone' => 'two']],
        ]];
    }

    /**
     * A lesson in a picture mode, with one page.
     *
     * @param array $settings
     * @param array $page
     * @return array [lesson, page]
     */
    protected function lesson(array $settings = [], array $page = []): array {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $gen = $this->getDataGenerator()->get_plugin_generator('mod_visuallearning');
        $book = $gen->create_instance(['course' => $course->id] + $settings);
        $record = $gen->create_page($book->id, $page);
        return [$DB->get_record('visuallearning', ['id' => $book->id]),
            $DB->get_record('visuallearning_pages', ['id' => $record->id])];
    }

    public function test_valid_beats_are_kept(): void {
        $clean = explainer::clean($this->beats());
        $this->assertCount(3, $clean);
        $this->assertSame('bignum', $clean[0]['part']);
        $this->assertSame([4, 4.25], $clean[0]['range']);
        $days = explainer::clean(['beats' => [['part' => 'bignum', 'value' => 12, 'suffix' => ' days']]]);
        $this->assertSame(' days', $days[0]['suffix']);
        $this->assertSame('The new {range}', $clean[0]['label']);
        $this->assertSame(12, $clean[1]['count']);
        $this->assertSame('cart', $clean[2]['left']['icon']);
        // The list on its own is read too.
        $this->assertSame($clean, explainer::clean($this->beats()['beats']));
        $this->assertSame($clean, explainer::clean(explainer::json($this->beats())));
    }

    public function test_beats_are_rebuilt_from_the_allowlist(): void {
        $beats = $this->beats();
        $beats['beats'][0]['onclick'] = 'alert(1)';
        $beats['beats'][0]['label'] = "<script>x</script>The {range}\u{0007}";
        $beats['beats'][1]['tone'] = 'red; background:url(x)';
        $beats['beats'][2]['left']['icon'] = 'not-an-icon';
        $beats['beats'][2]['left']['style'] = 'position:fixed';
        $beats['beats'][1]['title'] = str_repeat('a', 500);
        $clean = explainer::clean($beats);
        $this->assertArrayNotHasKey('onclick', $clean[0]);
        $this->assertStringNotContainsString('<', $clean[0]['label']);
        $this->assertStringNotContainsString("\u{0007}", $clean[0]['label']);
        $this->assertSame('accent', $clean[1]['tone']);
        $this->assertSame('star', $clean[2]['left']['icon']);
        $this->assertArrayNotHasKey('style', $clean[2]['left']);
        $this->assertSame(explainer::MAX_TEXT, \core_text::strlen($clean[1]['title']));
    }

    public function test_unusable_beats_are_left_out(): void {
        $this->assertNull(explainer::clean(null));
        $this->assertNull(explainer::clean('not json'));
        $this->assertNull(explainer::clean(['beats' => [['part' => 'hologram', 'text' => 'x']]]));
        $this->assertNull(explainer::clean(['beats' => [['part' => 'title']]]), 'A beat must say something.');
        $mixed = explainer::clean(['beats' => [['part' => 'hologram'], ['part' => 'title', 'text' => 'Hi']]]);
        $this->assertSame([null, ['part' => 'title', 'text' => 'Hi'], null], $mixed);
        $this->assertNull(explainer::json(['beats' => []]));
    }

    public function test_every_part_the_player_draws_is_allowed(): void {
        $player = file_get_contents(__DIR__ . '/../amd/src/explainer.js');
        preg_match('/const PARTS = \{(.*)\n\};/s', $player, $match);
        preg_match_all('/^    ([a-z]+): \{$/m', $match[1], $names);
        $this->assertCount(61, $names[1]);
        $this->assertEqualsCanonicalizing($names[1], array_keys(explainer::PARTS));
        // And the writer is told about every one of them.
        $parts = file_get_contents(__DIR__ . '/../schema/explainer-parts.txt');
        foreach (array_keys(explainer::PARTS) as $part) {
            $this->assertStringContainsString('"part":"' . $part . '"', $parts, $part);
        }
    }

    public function test_pages_without_beats_are_drawn_from_their_cards(): void {
        $this->resetAfterTest();
        [, $page] = $this->lesson(['picturemode' => 'explainer'], [
            'title' => 'Why trust matters',
            'concepttext' => 'Trust lets a team take risks together. It grows slowly.',
            'actiontext' => 'Ask for help early, and offer it freely. People notice.',
            'outcometext' => 'The team speaks up sooner. Problems shrink.',
        ]);
        $this->assertFalse(explainer::has_beats($page));
        $beats = explainer::beats($page);
        $this->assertCount(3, $beats);
        $this->assertSame(['part' => 'title', 'text' => 'Why trust matters'], $beats[0]);
        $this->assertSame('Ask for help early, and offer it freely', $beats[1]['label']);
        $this->assertSame(['Trust lets a team take risks together', 'Ask for help early, and offer it freely',
            'The team speaks up sooner'], $beats[2]['items']);
        // A written beat wins; a missing one is filled.
        $page->explainer = json_encode(['beats' => [null, ['part' => 'chips', 'items' => ['Listen', 'Decide']]]]);
        $beats = explainer::beats($page);
        $this->assertSame('title', $beats[0]['part']);
        $this->assertSame('chips', $beats[1]['part']);
        $this->assertSame('checklist', $beats[2]['part']);
        $long = 'A long sentence that goes on and on and on.';
        $this->assertSame('A long sentence that goes on and…', explainer::short($long, 36));
        $this->assertSame('Short and sweet', explainer::short('Short and sweet. Then more.', 36));
    }

    public function test_the_accent_is_the_site_colour_unless_the_teacher_picks_one(): void {
        $this->resetAfterTest();
        $book = (object)['accentcolor' => '', 'stagestyle' => 'mist'];
        $this->assertSame('#0f6cbf', explainer::colours($book)['accent']);
        set_config('brandcolor', '#2E7D32', 'theme_boost');
        $colours = explainer::colours($book);
        $this->assertSame('#2e7d32', $colours['accent']);
        $this->assertSame('', $colours['chosen']);
        $book->accentcolor = '#6f42c1';
        $this->assertSame('#6f42c1', explainer::colours($book)['accent']);
        $this->assertSame('#ffffff', explainer::colours($book)['onaccent']);
        // Too light to read on white: darkened until it does, with dark text on it.
        $book->accentcolor = '#ffd400';
        $yellow = explainer::colours($book);
        $this->assertTrue($yellow['adjusted']);
        $this->assertGreaterThanOrEqual(3, explainer::contrast($yellow['accent'], '#ffffff'));
        $book->accentcolor = '';
        $this->assertSame('#008196', explainer::colours((object)['accentcolor' => '#0f6cbf'])['second']);
        // A teal accent moves the second colour away from teal.
        $book->accentcolor = '#008196';
        $this->assertSame('#6f42c1', explainer::colours($book)['second']);
    }

    public function test_colours_and_stages_are_checked(): void {
        $this->assertSame('#aabbcc', explainer::clean_colour('#ABC'));
        $this->assertSame('#e4572e', explainer::clean_colour('e4572e'));
        $this->assertSame('', explainer::clean_colour('red'));
        $this->assertSame('', explainer::clean_colour('#12345g'));
        $this->assertSame('night', explainer::clean_stage('night'));
        $this->assertSame('white', explainer::clean_stage('neon'));
    }

    public function test_the_form_choice_becomes_the_lesson_settings(): void {
        $this->resetAfterTest();
        $data = (object)['animate' => 2, 'accentchoice' => 'custom', 'accentcustom' => '#E4572E', 'stagestyle' => 'tint',
            'visualstyle' => 'illustration'];
        visuallearning_clean_instance_data($data);
        $this->assertSame(picture_modes::EXPLAINER, $data->picturemode);
        $this->assertSame('#e4572e', $data->accentcolor);
        $this->assertSame('tint', $data->stagestyle);
        $data = (object)['animate' => 2, 'accentchoice' => '', 'stagestyle' => 'disco', 'visualstyle' => 'illustration'];
        visuallearning_clean_instance_data($data);
        $this->assertSame('', $data->accentcolor);
        $this->assertSame('white', $data->stagestyle);
    }

    public function test_imported_pages_keep_their_beats(): void {
        $json = json_encode(['book_title' => 'Fed', 'style_guide' => 'Clean', 'characters' => [],
            'cover_image_prompt' => 'A bank.', 'pages' => [[
                'page' => 1, 'title' => 'One rate', 'concept' => 'The Fed sets one rate.', 'action' => 'It votes.',
                'outcome' => 'Prices cool.', 'image_prompt' => 'A bank building.', 'alt_text' => 'A bank',
                'summary' => 'One rate.', 'explainer' => $this->beats(),
            ]]]);
        [$parsed, $errors] = importer::parse($json, 4);
        $this->assertSame([], $errors);
        $this->assertSame('bignum', $parsed['pages'][0]['explainer'][0]['part']);
        $fields = importer::picture_fields($parsed['pages'][0]);
        $this->assertSame(explainer::json($this->beats()), $fields['explainer']);
    }

    public function test_the_player_gets_three_beats_and_the_icons(): void {
        global $USER;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$book, $page] = $this->lesson(
            ['picturemode' => 'explainer', 'stagestyle' => 'night', 'accentcolor' => '#f98012'],
            ['explainer' => explainer::json($this->beats())]
        );
        $cm = get_coursemodule_from_instance('visuallearning', $book->id);
        $data = \mod_visuallearning\local\book_data::player($book, $cm, \context_module::instance($cm->id), (int)$USER->id);
        $diagram = $data['pages'][0]['diagram'];
        $this->assertSame('explainer', $diagram['type']);
        $this->assertSame('night', $diagram['stage']);
        $this->assertCount(3, $diagram['beats']);
        $this->assertSame('balance', $diagram['beats'][2]['part']);
        $this->assertArrayHasKey('briefcase', $data['explainericons']);
        // Other modes send no icons and no explainer.
        [$plain] = $this->lesson();
        $cm = get_coursemodule_from_instance('visuallearning', $plain->id);
        $data = \mod_visuallearning\local\book_data::player($plain, $cm, \context_module::instance($cm->id), (int)$USER->id);
        $this->assertNull($data['explainericons']);
        $this->assertNull($data['pages'][0]['diagram']);
    }

    public function test_the_writer_is_asked_for_beats_only_when_it_writes_them(): void {
        $this->resetAfterTest();
        [$book] = $this->lesson(['picturemode' => 'explainer']);
        $brief = \mod_visuallearning\local\prompt_builder::writer_prompt($book);
        $this->assertStringNotContainsString('MOTION EXPLAINER', $brief);
        $this->assertStringContainsString('STEP 6 - MOTION EXPLAINER', explainer::brief('English'));
        $this->assertStringContainsString('briefcase', explainer::brief('English'));
    }

    public function test_backup_and_restore_keep_the_beats_and_the_look(): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        [$book] = $this->lesson(
            ['picturemode' => 'explainer', 'stagestyle' => 'mist', 'accentcolor' => '#357a32'],
            ['explainer' => explainer::json($this->beats())]
        );
        $newcourse = $this->getDataGenerator()->create_course();
        $cm = get_coursemodule_from_instance('visuallearning', $book->id);
        $bc = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $cm->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            get_admin()->id
        );
        $bc->execute_plan();
        $backupid = $bc->get_backupid();
        $bc->destroy();
        $rc = new \restore_controller(
            $backupid,
            $newcourse->id,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            get_admin()->id,
            \backup::TARGET_EXISTING_ADDING
        );
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();
        $copy = $DB->get_record('visuallearning', ['course' => $newcourse->id]);
        $this->assertSame('mist', $copy->stagestyle);
        $this->assertSame('#357a32', $copy->accentcolor);
        $page = $DB->get_record('visuallearning_pages', ['visuallearningid' => $copy->id]);
        $this->assertSame(explainer::json($this->beats()), $page->explainer);
    }
}
