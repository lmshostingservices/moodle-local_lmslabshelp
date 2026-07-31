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
 * Version information for AI Moodle Support.
 *
 * @package    local_moodlesupport
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'local_moodlesupport';
$plugin->version   = 2026072300218;  // 2026-06-05, v1.66.7
$plugin->requires = 2022041900; // Moodle 4.0+
$plugin->maturity = MATURITY_STABLE;
$plugin->release   = '1.66.12'; // FIX-SEARCH: (1) Catch \Throwable instead of \Exception in ajax.php so PHP 7+ \Error types (class-not-found etc.) are caught and returned as JSON instead of propagating to Moodle AJAX error handler which produces {"error":"..."} without a "message" field, causing JS to show generic "Search failed". (2) Inline Moodle version detection from $CFG->release to remove content_manager autoload dependency. (3) Set CURLOPT_HTTPHEADER via setopt() for reliable JSON Content-Type. (4) Guard json_encode() failure. No DB schema changes. Savepoint 2026060500171.
$plugin->supported = [400, 500]; // Moodle 4.0 to 5.x
