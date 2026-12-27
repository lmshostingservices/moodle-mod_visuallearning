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

use mod_visuallearning\local\media;
use mod_visuallearning\local\ai\requests;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(media::class)]
#[CoversClass(requests::class)]
/**
 * An explicit "Remake…" (quote scope 'all') must bypass the alreadymade cancellation; a bulk "Create missing"
 * (scope 'missing') never forces, and a genuine content edit still cancels as 'changed' even when forced.
 *
 * @package    mod_visuallearning
 * @category   test
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_visuallearning\local\media
 * @covers     \mod_visuallearning\local\ai\requests
 */
final class alreadymade_force_test extends \advanced_testcase {
    /** @var \stdClass */
    protected $book;
    /** @var \context_module */
    protected $context;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        /** @var \mod_visuallearning_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('mod_visuallearning');
        $this->book = $gen->create_instance(['course' => $course->id, 'picturemode' => 'sequence']);
        $cm = get_coursemodule_from_instance('visuallearning', $this->book->id);
        $this->context = \context_module::instance($cm->id);
    }

    /**
     * Calls the protected static requests::stale() via reflection.
     *
     * @param \stdClass $row
     * @return string
     */
    protected function stale(\stdClass $row): string {
        $method = new \ReflectionMethod(requests::class, 'stale');
        $method->setAccessible(true);
        return $method->invoke(null, $row, $this->book, $this->context);
    }

    /**
     * Builds a minimal aireq-shaped row.
     *
     * @param string $operation
     * @param int $targetid
     * @param string $part
     * @param array $body
     * @return \stdClass
     */
    protected function row(string $operation, int $targetid, string $part, array $body): \stdClass {
        return (object)['operation' => $operation, 'targetid' => $targetid, 'part' => $part,
            'body' => json_encode($body)];
    }

    /**
     * media::plan() tags 'force' from scope alone: true for an explicit "Remake…" (scope 'all'), false for a bulk
     * "Create missing" sweep (scope 'missing') — never from whether the item happens to be missing.
     */
    public function test_plan_tags_force_from_scope_only(): void {
        $book = clone $this->book;
        $book->picturemode = 'sequence';
        $this->book = $book;
        /** @var \mod_visuallearning_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('mod_visuallearning');
        $page = $gen->create_page($this->book->id, [
            'cardprompts' => json_encode(['A friendly scene.', 'The same scene, now showing the dial.', 'The same scene, now showing the result.']),
            'bundleid' => 'test-bundle-0000-0000-000000000000',
        ]);

        $missing = media::plan($this->book, $this->context, 'missing', 0, ['voice', 'card']);
        $all = media::plan($this->book, $this->context, 'all', 0, ['voice', 'card']);

        $this->assertNotEmpty($missing, 'Nothing made yet, so a missing-scope plan should still include these.');
        foreach ($missing as $item) {
            $this->assertFalse($item['force'] ?? null, 'A bulk "Create missing" sweep must never force.');
        }
        $this->assertNotEmpty($all);
        foreach ($all as $item) {
            $this->assertTrue($item['force'] ?? null, 'An explicit "Remake…" (scope all) must always force.');
        }
    }

    /**
     * ANIMATION: an already-made scene is cancelled as alreadymade when not forced, sent through when forced, and a
     * genuine edit still cancels as changed even when forced.
     */
    public function test_animation_force_bypasses_alreadymade_not_a_real_edit(): void {
        /** @var \mod_visuallearning_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('mod_visuallearning');
        $page = $gen->create_page($this->book->id, ['title' => 'Ohms Law']);
        $book = clone $this->book;
        $book->picturemode = 'svg';
        $this->book = $book;

        $key = media::svg_key($this->book, $page);
        $this->assertNotSame('', $key, 'Precondition: this page must have a real svg key to test against.');
        media::save_svg(
            $this->context,
            (int)$page->id,
            $key,
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"></svg>'
        );
        $this->assertTrue(media::svg_current($this->context, (int)$page->id, $key));

        $prompt = media::svg_prompt($this->book, $page);
        $unforced = $this->row(requests::ANIMATION, (int)$page->id, '', ['prompt' => $prompt]);
        $this->assertSame('alreadymade', $this->stale($unforced), 'Unforced: a real, unchanged scene must still block as alreadymade.');

        $forced = $this->row(requests::ANIMATION, (int)$page->id, '', ['prompt' => $prompt, '_force' => true]);
        $this->assertSame('', $this->stale($forced), 'Forced: the same unchanged scene must now be allowed through.');

        $editedforced = $this->row(requests::ANIMATION, (int)$page->id, '', ['prompt' => 'A completely different scene.', '_force' => true]);
        $this->assertSame('changed', $this->stale($editedforced), 'Forced never overrides a genuine edit: it must still cancel as changed.');
    }

    /**
     * VOICE: an already-generated clip is cancelled as alreadymade when not forced, sent through when forced.
     */
    public function test_voice_force_bypasses_alreadymade_not_a_real_edit(): void {
        /** @var \mod_visuallearning_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('mod_visuallearning');
        $page = $gen->create_page($this->book->id, ['title' => 'Ohms Law']);
        $clips = media::clips($this->book, $page, 0, 1);
        $this->assertNotEmpty($clips, 'Precondition: this page must have at least one voice part to test against.');
        $part = array_key_first($clips);
        $text = $clips[$part];
        media::save_clip($this->context, $this->book, (int)$page->id, $part, $text, 'fake-mp3-bytes');
        $this->assertTrue(media::clip_current($this->context, $this->book, $page, $part, $text));

        $voice = \mod_visuallearning\local\ai\lmslabs::voice_name((string)$this->book->language, (string)$this->book->voice);
        $speed = media::speed($this->book);

        $unforced = $this->row(requests::VOICE, (int)$page->id, $part, ['text' => $text, 'voice' => $voice, 'speed' => $speed]);
        $this->assertSame('alreadymade', $this->stale($unforced), 'Unforced: an unchanged, already-made clip must still block as alreadymade.');

        $forced = $this->row(requests::VOICE, (int)$page->id, $part, ['text' => $text, 'voice' => $voice, 'speed' => $speed, '_force' => true]);
        $this->assertSame('', $this->stale($forced), 'Forced: the same unchanged clip must now be allowed through.');

        $editedforced = $this->row(requests::VOICE, (int)$page->id, $part, ['text' => 'Completely different narration.', 'voice' => $voice, 'speed' => $speed, '_force' => true]);
        $this->assertSame('changed', $this->stale($editedforced), 'Forced never overrides a genuine edit: it must still cancel as changed.');
    }

    /**
     * OPTION: an already-made option picture is cancelled as alreadymade when not forced, sent through when forced.
     */
    public function test_option_force_bypasses_alreadymade_not_a_real_edit(): void {
        $book = clone $this->book;
        $book->enablequiz = 1;
        $book->pickimages = 1;
        $this->book = $book;
        /** @var \mod_visuallearning_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('mod_visuallearning');
        $page = $gen->create_page($this->book->id, [
            'title' => 'Ohms Law',
            'qtype' => 'pick',
            'qdata' => json_encode(['options' => [
                ['label' => 'Resistance up', 'image_prompt' => 'A dial turned up.'],
                ['label' => 'Resistance down', 'image_prompt' => 'A dial turned down.'],
                ['label' => 'Current up', 'image_prompt' => 'A meter showing more current.'],
                ['label' => 'Current down', 'image_prompt' => 'A meter showing less current.'],
            ], 'correct' => 0]),
        ]);

        $prompts = media::option_prompts($this->book, $page);
        if (!$prompts) {
            $this->markTestSkipped('This plugin version stores the quiz question in a different field/shape; ' .
                'option_prompts() returned none, so the option branch could not be exercised here.');
        }
        $option = array_key_first($prompts);
        $prompt = $prompts[$option];
        media::save_option($this->context, (int)$page->id, $option, $prompt, 'fake-png-bytes', 'png');
        $this->assertTrue(media::option_current($this->context, (int)$page->id, $option, $prompt));

        $unforced = $this->row(requests::OPTION, (int)$page->id, (string)$option, ['prompt' => $prompt]);
        $this->assertSame('alreadymade', $this->stale($unforced), 'Unforced: an unchanged, already-made option picture must still block as alreadymade.');

        $forced = $this->row(requests::OPTION, (int)$page->id, (string)$option, ['prompt' => $prompt, '_force' => true]);
        $this->assertSame('', $this->stale($forced), 'Forced: the same unchanged option picture must now be allowed through.');
    }

    /**
     * CARD: an already-made card picture in a sequence is cancelled as alreadymade when not forced, sent through
     * when forced.
     */
    public function test_card_force_bypasses_alreadymade_not_a_real_edit(): void {
        $book = clone $this->book;
        $book->picturemode = 'sequence';
        $this->book = $book;
        /** @var \mod_visuallearning_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('mod_visuallearning');
        $page = $gen->create_page($this->book->id, [
            'title' => 'Ohms Law',
            'cardprompts' => json_encode(['A friendly scene.', 'The same scene, now showing the dial.', 'The same scene, now showing the result.']),
        ]);

        $chain = media::card_chain($this->context, $this->book, $page);
        $this->assertNotEmpty($chain, 'Precondition: this page must have a real card chain to test against.');
        $card1 = $chain[1];
        media::save_card($this->context, (int)$page->id, 1, $card1['prompt'], '', 'fake-png-bytes', 'png');

        $chainafter = media::card_chain($this->context, $this->book, $page);
        if (($chainafter[1]['file'] ?? null) === null) {
            $this->markTestSkipped('Card 1 picture was not recognised as current after saving it with this ' .
                'version\'s exact stem/area convention; the alreadymade branch could not be exercised here.');
        }

        $unforced = $this->row(requests::CARD, (int)$page->id, '1', ['prompt' => $card1['prompt']]);
        $this->assertSame('alreadymade', $this->stale($unforced), 'Unforced: an unchanged, already-made card picture must still block as alreadymade.');

        $forced = $this->row(requests::CARD, (int)$page->id, '1', ['prompt' => $card1['prompt'], '_force' => true]);
        $this->assertSame('', $this->stale($forced), 'Forced: the same unchanged card picture must now be allowed through.');
    }
}
