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
 * Library functions for AI Moodle Support.
 * 
 * v1.16.0: STRIPPED - All navigation hooks removed to fix admin nav hiding bug.
 * Navigation hooks (extend_navigation, render_navbar_output, extend_navigation_frontpage)
 * were causing Moodle's primary/secondary navigation to break on all pages.
 *
 * @package    local_moodlesupport
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// NO NAVIGATION HOOKS - They break Moodle admin nav.
// Plugin is accessible via Site Admin > Plugins > Local plugins > AI Moodle Support
