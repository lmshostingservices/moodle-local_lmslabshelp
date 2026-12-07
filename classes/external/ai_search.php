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
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_moodlesupport\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');
require_once($CFG->libdir . '/filelib.php');

/**
 * Ai search.
 *
 * @package    local_moodlesupport
 */
class ai_search extends \external_api {
    /**
     * Execute parameters.
     *
     * @return \external_function_parameters
     */
    public static function execute_parameters(): \external_function_parameters {
        return new \external_function_parameters([
            'query' => new \external_value(PARAM_TEXT, 'The search query'),
            'language' => new \external_value(PARAM_TEXT, 'Response language code', VALUE_DEFAULT, 'en'),
        ]);
    }

    /**
     * Execute returns.
     *
     * @return \external_single_structure
     */
    public static function execute_returns(): \external_single_structure {
        return new \external_single_structure([
            'success' => new \external_value(PARAM_BOOL, 'Whether the search was successful'),
            'answer' => new \external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW web service return description, not input.
                'The AI answer with steps'
            ),
            'message' => new \external_value(PARAM_TEXT, 'Status message'),
            'credits_remaining' => new \external_value(PARAM_INT, 'Credits remaining after search'),
            'credits_used' => new \external_value(PARAM_INT, 'Credits consumed for this search'),
        ]);
    }

    /**
     * Execute.
     *
     * @param string $query
     * @param string $language
     * @return array
     */
    public static function execute(string $query, string $language = 'en'): array {
        global $CFG, $USER, $DB;

        // Validate context and check capability.
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/moodlesupport:view', $context);

        $params = self::validate_parameters(self::execute_parameters(), ['query' => $query, 'language' => $language]);
        $query = trim($params['query']);
        $language = trim($params['language']) ?: 'en';

        // Detect user's highest role (admin > manager > teacher > student).
        $userrole = 'student'; // Default to most restrictive.
        $systemcontext = \context_system::instance();

        if (is_siteadmin($USER->id)) {
            $userrole = 'admin';
        } else if (has_capability('moodle/site:config', $systemcontext)) {
            $userrole = 'admin';
        } else if (has_capability('moodle/course:create', $systemcontext)) {
            $userrole = 'manager';
        } else if (has_capability('moodle/course:manageactivities', $systemcontext)) {
            $userrole = 'teacher';
        }

        if (empty($query)) {
            return [
                'success' => false,
                'answer' => '',
                'message' => 'Please enter a search query',
                'credits_remaining' => 0,
                'credits_used' => 0,
            ];
        }

        // V1.61.0: Explicitly include aiconfig lib.php if available.
        $aiconfiglib = $CFG->dirroot . '/local/aiconfig/lib.php';
        if (file_exists($aiconfiglib)) {
            require_once($aiconfiglib);
        }

        // Priority 1: Central Config (recommended for multi-plugin setups).
        $siteid = '';
        $apikey = '';
        if (function_exists('local_aiconfig_get_siteid')) {
            $siteid = local_aiconfig_get_siteid();
        }
        if (function_exists('local_aiconfig_get_apikey')) {
            $apikey = local_aiconfig_get_apikey();
        }

        // Priority 2: Plugin settings as fallback.
        if (empty($siteid)) {
            $siteid = get_config('local_moodlesupport', 'siteid');
        }
        if (empty($apikey)) {
            $apikey = get_config('local_moodlesupport', 'apikey');
        }
        $searchcredits = 1;

        if (empty($siteid) || empty($apikey)) {
            return [
                'success' => false,
                'answer' => '',
                'message' => 'Plugin not configured. Please set Site ID and API Key in settings.',
                'credits_remaining' => 0,
                'credits_used' => 0,
            ];
        }

        // V1.66.6: Inline version detection directly from $CFG to avoid autoload dependency on
        // content_manager class which caused a PHP \Error (not caught by Exception) on sites
        // with older plugin installs, resulting in a generic "Search failed" message.
        $moodlerelease = isset($CFG->release) ? (string) $CFG->release : '4.0';

        $apiurl = 'https://lms-labs.com/api/moodle/ai-search';

        $postdata = json_encode([
            'siteId' => $siteid,
            'apiKey' => $apikey,
            'siteUrl' => $CFG->wwwroot,
            'query' => $query,
            'moodleVersion' => $moodlerelease,
            'creditsToUse' => (int) $searchcredits,
            'userRole' => $userrole,
            'language' => $language,
            'metadata' => [
                'feature' => 'moodlesupport_search',
                'userid' => $USER->id,
                'username' => $USER->username,
                'role' => $userrole,
            ],
        ]);

        if ($postdata === false) {
            return [
                'success' => false,
                'answer' => '',
                'message' => 'Failed to encode request data. Please try again.',
                'credits_remaining' => 0,
                'credits_used' => 0,
            ];
        }

        // Release session lock before long-running API call to prevent blocking other requests.
        \core\session\manager::write_close();

        $curl = new \curl();
        // V1.66.6: Use setopt for CURLOPT_HTTPHEADER to avoid Moodle \curl::resetHeader()
        // stripping headers set via setHeader() before the request fires.
        $curl->setopt([
            'CURLOPT_TIMEOUT' => 60,
            'CURLOPT_HTTPHEADER' => ['Content-Type: application/json', 'Accept: application/json'],
        ]);
        $response = $curl->post($apiurl, $postdata);
        $httpcode = $curl->info['http_code'];
        $curlerror = $curl->error;

        // Handle cURL errors.
        if ($response === false || !empty($curlerror)) {
            return [
                'success' => false,
                'answer' => '',
                'message' => 'Network error: Unable to connect to AI service',
                'credits_remaining' => 0,
                'credits_used' => 0,
            ];
        }

        // Safely decode JSON response.
        $data = json_decode($response, true);
        if (!is_array($data)) {
            return [
                'success' => false,
                'answer' => '',
                'message' => 'Invalid response from AI service',
                'credits_remaining' => 0,
                'credits_used' => 0,
            ];
        }

        if ($httpcode !== 200) {
            $errormsg = 'Search failed';

            if ($httpcode === 402 || (isset($data['error']) && strpos($data['error'], 'credit') !== false)) {
                $errormsg = 'Insufficient credits. Please purchase more credits.';
            } else if ($httpcode === 401) {
                $errormsg = 'Invalid Site ID or API Key - check settings';
            } else if (isset($data['error']) && is_string($data['error'])) {
                $errormsg = $data['error'];
            }

            return [
                'success' => false,
                'answer' => '',
                'message' => $errormsg,
                'credits_remaining' => isset($data['credits']) ? (int) $data['credits'] : 0,
                'credits_used' => 0,
            ];
        }

        if (!empty($data['ok']) || !empty($data['success'])) {
            $log = new \stdClass();
            $log->userid = $USER->id;
            $log->taskkey = 'ai_search';
            $log->moodlepath = '/local/moodlesupport/';
            $log->credits = $searchcredits;
            $log->timecreated = time();
            $DB->insert_record('local_moodlesupport_credits', $log);

            return [
                'success' => true,
                'answer' => isset($data['answer']) && is_string($data['answer']) ? $data['answer'] : '',
                'message' => 'Search completed',
                'credits_remaining' => isset($data['credits']) ? (int) $data['credits'] : 0,
                'credits_used' => $searchcredits,
            ];
        }

        return [
            'success' => false,
            'answer' => '',
            'message' => isset($data['error']) && is_string($data['error']) ? $data['error'] : 'Search failed',
            'credits_remaining' => isset($data['credits']) ? (int) $data['credits'] : 0,
            'credits_used' => 0,
        ];
    }
}
