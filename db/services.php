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
 * local_lmslabshelp file.
 *
 * @package    local_lmslabshelp
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_lmslabshelp_consume_credit' => [
        'classname' => 'local_lmslabshelp\external\consume_credit',
        'methodname' => 'execute',
        'description' => 'Consume a credit when clicking a support task link',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/lmslabshelp:view',
    ],
    'local_lmslabshelp_get_credits' => [
        'classname' => 'local_lmslabshelp\external\get_credits',
        'methodname' => 'execute',
        'description' => 'Get current credit balance from EssayGraderAI',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/lmslabshelp:view',
    ],
    'local_lmslabshelp_get_plugin_info' => [
        'classname' => 'local_lmslabshelp\external\get_plugin_info',
        'methodname' => 'execute',
        'description' => 'Get AI-generated info and instructions for a plugin',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/lmslabshelp:view',
    ],
    'local_lmslabshelp_ai_search' => [
        'classname' => 'local_lmslabshelp\external\ai_search',
        'methodname' => 'execute',
        'description' => 'AI-powered search for Moodle help with site-specific URLs',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/lmslabshelp:view',
    ],
];

$services = [
    'LMS Labs Help Assistant' => [
        'functions' => [
            'local_lmslabshelp_consume_credit',
            'local_lmslabshelp_get_credits',
            'local_lmslabshelp_get_plugin_info',
            'local_lmslabshelp_ai_search',
        ],
        'restrictedusers' => 0,
        'enabled' => 1,
        'shortname' => 'lmslabshelp',
    ],
];
