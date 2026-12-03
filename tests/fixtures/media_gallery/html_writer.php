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
 * Gallery test fixture: inert double of html_writer.
 *
 * @package    mod_visuallearning
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Minimal html_writer with the methods the gallery uses.
 *
 * @package mod_visuallearning
 */
class html_writer {
    /**
     * Attributes as HTML.
     *
     * @param array $attrs
     * @return string
     */
    public static function attrs($attrs) {
        $html = '';
        foreach ($attrs as $name => $value) {
            $html .= ' ' . $name . '="' . s($value) . '"';
        }
        return $html;
    }
    /**
     * An element.
     *
     * @param string $tag
     * @param string $content
     * @param array $attrs
     * @return string
     */
    public static function tag($tag, $content, $attrs = []) {
        return '<' . $tag . self::attrs($attrs) . '>' . $content . '</' . $tag . '>';
    }
    /**
     * A div.
     *
     * @param string $content
     * @param string $class
     * @param array $attrs
     * @return string
     */
    public static function div($content, $class, $attrs = []) {
        return self::tag('div', $content, ['class' => $class] + $attrs);
    }
    /**
     * A span.
     *
     * @param string $content
     * @param string $class
     * @param array $attrs
     * @return string
     */
    public static function span($content, $class, $attrs = []) {
        return self::tag('span', $content, ['class' => $class] + $attrs);
    }
    /**
     * An empty element.
     *
     * @param string $tag
     * @param array $attrs
     * @return string
     */
    public static function empty_tag($tag, $attrs) {
        return '<' . $tag . self::attrs($attrs) . '>';
    }
}
