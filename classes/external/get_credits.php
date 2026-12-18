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

namespace local_lmslabshelp\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_lmslabshelp\local\access;

/**
 * Read the site's LMS Labs credit balance. Managers only.
 *
 * @package    local_lmslabshelp
 * @copyright  2025 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_credits extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    /**
     * Read the balance.
     *
     * @return array
     */
    public static function execute(): array {
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/lmslabshelp:manage', $context);

        $credits = access::fetch_credits();
        if ($credits === null) {
            return [
                'success' => false,
                'credits' => 0,
                'unlimited' => false,
                'message' => get_string('credits_unavailable', 'local_lmslabshelp'),
            ];
        }
        return [
            'success' => true,
            'credits' => max(0, $credits),
            'unlimited' => $credits === -1,
            'message' => '',
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether the balance was read'),
            'credits' => new external_value(PARAM_INT, 'Current credit balance'),
            'unlimited' => new external_value(PARAM_BOOL, 'Whether the site has unlimited credits'),
            'message' => new external_value(PARAM_TEXT, 'Error message, if any'),
        ]);
    }
}
