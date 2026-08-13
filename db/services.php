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
 * local_moodlesupport file.
 *
 * @package    local_moodlesupport
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_moodlesupport_consume_credit' => [
        'classname' => 'local_moodlesupport\external\consume_credit',
        'methodname' => 'execute',
        'description' => 'Consume a credit when clicking a support task link',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/moodlesupport:view',
    ],
    'local_moodlesupport_get_credits' => [
        'classname' => 'local_moodlesupport\external\get_credits',
        'methodname' => 'execute',
        'description' => 'Get current credit balance from EssayGraderAI',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/moodlesupport:view',
    ],
    'local_moodlesupport_get_plugin_info' => [
        'classname' => 'local_moodlesupport\external\get_plugin_info',
        'methodname' => 'execute',
        'description' => 'Get AI-generated info and instructions for a plugin',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/moodlesupport:view',
    ],
    'local_moodlesupport_ai_search' => [
        'classname' => 'local_moodlesupport\external\ai_search',
        'methodname' => 'execute',
        'description' => 'AI-powered search for Moodle help with site-specific URLs',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/moodlesupport:view',
    ],
];

$services = [
    'AI Moodle Support' => [
        'functions' => [
            'local_moodlesupport_consume_credit',
            'local_moodlesupport_get_credits',
            'local_moodlesupport_get_plugin_info',
            'local_moodlesupport_ai_search',
        ],
        'restrictedusers' => 0,
        'enabled' => 1,
        'shortname' => 'moodlesupport',
    ],
];
