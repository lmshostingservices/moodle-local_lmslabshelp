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
 * External function to get credit balance.
 *
 * @package    local_moodlesupport
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_moodlesupport\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;

/**
 * External function to retrieve credit balance from Essay Grader AI.
 */
class get_credits extends external_api {
    /**
     * Define parameters for execute function.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    /**
     * Execute the credit check.
     *
     * @return array Credit information.
     */
    public static function execute(): array {
        global $CFG;

        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/moodlesupport:view', $context);

        // SESSION LOCK: Release before external credit-check API call.
        \core\session\manager::write_close();

        // V1.61.0: Explicitly include aiconfig lib.php if available.
        $aiconfiglib = $CFG->dirroot . '/local/aiconfig/lib.php';
        if (file_exists($aiconfiglib)) {
            require_once($aiconfiglib);
        }

        // Priority 1: Central Config (recommended for multi-plugin setups).
        $siteid = '';
        $apikey = '';
        if (function_exists('local_aiconfig_get_siteid')) {
            $siteid = trim(local_aiconfig_get_siteid() ?? '');
        }
        if (function_exists('local_aiconfig_get_apikey')) {
            $apikey = trim(local_aiconfig_get_apikey() ?? '');
        }

        // Priority 2: Plugin settings as fallback.
        if (empty($siteid)) {
            $siteid = trim(get_config('local_moodlesupport', 'siteid') ?? '');
        }
        if (empty($apikey)) {
            $apikey = trim(get_config('local_moodlesupport', 'apikey') ?? '');
        }

        // Debug: Log what we have.
        $debug = [
            'siteid_set' => !empty($siteid),
            'siteid_len' => strlen($siteid),
            'apikey_set' => !empty($apikey),
            'apikey_len' => strlen($apikey),
        ];

        if (empty($siteid) || empty($apikey)) {
            return [
                'success' => false,
                'credits' => 0,
                'message' => 'siteid and apikey required',
                'debug' => json_encode($debug),
            ];
        }

        // Use /api/credits endpoint with siteId and apiKey params (same as Knowledge Check).
        $apiurl = 'https://lms-labs.com/api/credits?' . http_build_query([
            'siteId' => $siteid,
            'apiKey' => $apikey,
        ], '', '&');

        $curl = new \curl();
        $curl->setopt(['CURLOPT_TIMEOUT' => 30, 'CURLOPT_SSL_VERIFYPEER' => true, 'CURLOPT_FOLLOWLOCATION' => true]);
        $response = $curl->get($apiurl);
        $httpcode = $curl->info['http_code'];
        $curlerror = $curl->error;

        // Debug: Add API response info.
        $debug['httpcode'] = $httpcode;
        $debug['curlerror'] = $curlerror;
        $debug['response_len'] = strlen($response ?? '');

        if ($httpcode === 200) {
            $data = json_decode($response, true);
            return [
                'success' => true,
                'credits' => $data['credits'] ?? 0,
                'message' => 'Credits retrieved',
                'debug' => json_encode($debug),
            ];
        }

        // Parse error response if available.
        $errordata = json_decode($response, true);
        $errormsg = 'Failed to retrieve credits';
        if ($httpcode === 401) {
            $errormsg = 'Invalid Site ID or API Key - check settings';
        } else if ($httpcode === 0 && !empty($curlerror)) {
            $errormsg = 'Network error: ' . $curlerror;
        } else if (isset($errordata['error'])) {
            $errormsg = $errordata['error'];
        }

        $debug['error_msg'] = $errormsg;

        return [
            'success' => false,
            'credits' => 0,
            'message' => $errormsg,
            'debug' => json_encode($debug),
        ];
    }

    /**
     * Define return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether credits were retrieved'),
            'credits' => new external_value(PARAM_INT, 'Current credit balance'),
            'message' => new external_value(PARAM_TEXT, 'Status message'),
            'debug' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW web service return description, not input.
                'Debug information',
                VALUE_OPTIONAL
            ),
        ]);
    }
}
