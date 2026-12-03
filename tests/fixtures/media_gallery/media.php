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
 * Gallery test fixture: inert double of mod_visuallearning\local\media, aliased in by the fixture.
 *
 * @package    mod_visuallearning
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_visuallearning\fixtures\gallery;

/**
 * Inert double of the media class: only what the gallery markup reads.
 *
 * @package mod_visuallearning
 */
class media_double {
    /** @var string Cover file area. */
    const AREA_COVER = 'cover';
    /** @var string Page picture file area. */
    const AREA_IMAGE = 'image';

    /**
     * A picture exists for the first five pages.
     *
     * @param object $context
     * @param string $area
     * @param int $id
     * @return object|null
     */
    public static function image_file($context, $area, $id) {
        return $id < 6 ? (object)['id' => $id] : null;
    }

    /**
     * Page 2 has answer-picture prompts.
     *
     * @param object $book
     * @param object $page
     * @return array
     */
    public static function option_prompts($book, $page) {
        return $page->id === 2 ? ['fixture option'] : [];
    }

    /**
     * Page 3 has card-picture prompts.
     *
     * @param object $book
     * @param object $page
     * @return array
     */
    public static function card_prompts($book, $page) {
        return $page->id === 3 ? ['first', 'second', 'third'] : [];
    }

    /**
     * Card pictures: two made, one missing.
     *
     * @param object $context
     * @param object $book
     * @param object $page
     * @return array
     */
    public static function card_chain($context, $book, $page) {
        return [['file' => true], ['file' => true], ['file' => false]];
    }

    /**
     * The teacher's own HTML for a page: none in the fixture.
     *
     * @param object $context
     * @param int $pageid
     * @return null
     */
    public static function html_file($context, $pageid) {
        return null;
    }

    /**
     * Scene prompt: the fixture lesson has no animated scenes.
     *
     * @param object $book
     * @param object $page
     * @return string
     */
    public static function svg_prompt($book, $page) {
        return '';
    }

    /**
     * Scene key.
     *
     * @param object $book
     * @param object $page
     * @return string
     */
    public static function svg_key($book, $page) {
        return '';
    }

    /**
     * Whether a page's scene is current.
     *
     * @param object $context
     * @param int $pageid
     * @param string $key
     * @return bool
     */
    public static function svg_current($context, $pageid, $key) {
        return false;
    }
}
