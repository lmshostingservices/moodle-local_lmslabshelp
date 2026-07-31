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
 * External function to consume credits.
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
 * External function to consume credits for feature usage.
 */
class consume_credit extends external_api {
    
    /**
     * Define parameters for execute function.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'taskkey' => new external_value(PARAM_ALPHANUMEXT, 'The task key that was clicked'),
            'moodlepath' => new external_value(PARAM_URL, 'The Moodle path being accessed'),
        ]);
    }
    
    /**
     * Execute credit consumption.
     *
     * @param string $taskkey Task identifier.
     * @param string $moodlepath Moodle path accessed.
     * @return array Consumption result.
     */
    public static function execute(string $taskkey, string $moodlepath): array {
        global $CFG, $USER, $DB;
        
        $params = self::validate_parameters(self::execute_parameters(), [
            'taskkey' => $taskkey,
            'moodlepath' => $moodlepath,
        ]);
        
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/moodlesupport:view', $context);

        // SESSION LOCK: Release before external credit-consumption API call.
        \core\session\manager::write_close();

        // v1.61.0: Explicitly include aiconfig lib.php if available
        $aiconfiglib = $CFG->dirroot . '/local/aiconfig/lib.php';
        if (file_exists($aiconfiglib)) {
            require_once($aiconfiglib);
        }
        
        // Priority 1: Central Config (recommended for multi-plugin setups)
        $siteid = '';
        $apikey = '';
        if (function_exists('local_aiconfig_get_siteid')) {
            $siteid = trim(local_aiconfig_get_siteid() ?? '');
        }
        if (function_exists('local_aiconfig_get_apikey')) {
            $apikey = trim(local_aiconfig_get_apikey() ?? '');
        }
        
        // Priority 2: Plugin settings as fallback
        if (empty($siteid)) {
            $siteid = trim(get_config('local_moodlesupport', 'siteid') ?? '');
        }
        if (empty($apikey)) {
            $apikey = trim(get_config('local_moodlesupport', 'apikey') ?? '');
        }
        
        if (empty($siteid) || empty($apikey)) {
            return [
                'success' => false,
                'message' => get_string('not_configured', 'local_moodlesupport'),
                'credits_remaining' => 0,
            ];
        }
        
        // FIXED: Correct endpoint and parameter names
        $apiurl = 'https://lms-labs.com/api/consume-credit';
        
        $postdata = json_encode([
            'siteId' => $siteid,      // FIXED: was siteUrl
            'apiKey' => $apikey,
            'amount' => 1,            // FIXED: was credits
            'usageType' => 'grade',   // FIXED: was feature
            'metadata' => [
                'feature' => 'moodlesupport',
                'taskkey' => $params['taskkey'],
                'moodlepath' => $params['moodlepath'],
                'userid' => $USER->id,
                'username' => $USER->username,
            ],
        ]);
        
        $curl = new \curl();
        $curl->setopt(['CURLOPT_TIMEOUT' => 10]);
        $curl->setHeader(['Content-Type: application/json']);
        $response = $curl->post($apiurl, $postdata);
        $httpcode = $curl->info['http_code'];
        
        if ($httpcode === 200) {
            $data = json_decode($response, true);
            
            // FIXED: Check 'ok' field (not just assume success) and use 'credits' field
            if (!empty($data['ok'])) {
                // Log the credit consumption locally.
                $log = new \stdClass();
                $log->userid = $USER->id;
                $log->taskkey = $params['taskkey'];
                $log->moodlepath = $params['moodlepath'];
                $log->credits = 1;
                $log->timecreated = time();
                $DB->insert_record('local_moodlesupport_credits', $log);
                
                return [
                    'success' => true,
                    'message' => 'Credit consumed',
                    'credits_remaining' => $data['credits'] ?? 0,  // FIXED: was creditsRemaining
                ];
            } else {
                // Insufficient credits or other error
                return [
                    'success' => false,
                    'message' => $data['error'] ?? 'Failed to consume credit',
                    'credits_remaining' => $data['credits'] ?? 0,
                ];
            }
        }
        
        return [
            'success' => false,
            'message' => 'Failed to consume credit',
            'credits_remaining' => 0,
        ];
    }
    
    /**
     * Define return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether the credit was consumed'),
            'message' => new external_value(PARAM_TEXT, 'Status message'),
            'credits_remaining' => new external_value(PARAM_INT, 'Remaining credits'),
        ]);
    }
}
