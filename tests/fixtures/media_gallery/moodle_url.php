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
 * Gallery test fixture: inert double of moodle_url.
 *
 * @package    mod_visuallearning
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Minimal moodle_url: keeps parameters only.
 *
 * @package mod_visuallearning
 */
class moodle_url {
    /** @var array URL parameters. */
    public $params;

    /**
     * Build from a path or another URL plus parameters.
     *
     * @param string|moodle_url $url
     * @param array $params
     */
    public function __construct($url, $params = []) {
        $this->params = ($url instanceof self ? $url->params : []) + $params;
    }
    /**
     * The URL as text.
     *
     * @return string
     */
    public function __toString() {
        return '/fixture?' . http_build_query($this->params);
    }
}
