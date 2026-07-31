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
 * API client for Essay Grader AI service.
 *
 * @package    local_moodlesupport
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_moodlesupport\openai;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/filelib.php');

/**
 * Client class for communicating with Essay Grader AI API.
 */
class client {
    
    /** @var string Site ID for authentication */
    private $siteid;
    
    /** @var string API key for authentication */
    private $apikey;
    
    /** @var string Base API endpoint */
    private $endpoint = 'https://lms-labs.com/api/moodle';
    
    /**
     * Constructor - loads configuration from Moodle settings.
     * Uses central config first, then fallback to plugin-specific settings.
     */
    public function __construct() {
        global $CFG;
        
        // v1.61.0: Explicitly include aiconfig lib.php if available
        $aiconfiglib = $CFG->dirroot . '/local/aiconfig/lib.php';
        if (file_exists($aiconfiglib)) {
            require_once($aiconfiglib);
        }
        
        // Priority 1: Central Config (recommended for multi-plugin setups)
        $this->siteid = '';
        $this->apikey = '';
        if (function_exists('local_aiconfig_get_siteid')) {
            $this->siteid = trim(local_aiconfig_get_siteid() ?? '');
        }
        if (function_exists('local_aiconfig_get_apikey')) {
            $this->apikey = trim(local_aiconfig_get_apikey() ?? '');
        }
        
        // Priority 2: Plugin settings as fallback
        if (empty($this->siteid)) {
            $this->siteid = trim(get_config('local_moodlesupport', 'siteid') ?? '');
        }
        if (empty($this->apikey)) {
            $this->apikey = trim(get_config('local_moodlesupport', 'apikey') ?? '');
        }
    }
    
    /**
     * Check if the plugin is properly configured.
     *
     * @return bool True if both siteid and apikey are set.
     */
    public function is_configured(): bool {
        return !empty($this->siteid) && !empty($this->apikey);
    }
    
    /**
     * Generate support content using Essay Grader AI service.
     *
     * @return array|null Generated content or null on failure.
     */
    public function generate_support_content(): ?array {
        if (!$this->is_configured()) {
            debugging('AI Moodle Support: Plugin not configured (missing Site ID or API Key)', DEBUG_DEVELOPER);
            return null;
        }
        
        $versioninfo = \local_moodlesupport\content_manager::get_moodle_version_info();
        
        $postdata = [
            'siteUrl' => $this->siteid,
            'apiKey' => $this->apikey,
            'action' => 'generate_support_content',
            'moodleVersion' => $versioninfo['release'],
            'majorVersion' => $versioninfo['major'],
            'isMoodle5' => $versioninfo['is_moodle5'],
            'isMoodle45' => $versioninfo['is_moodle45'],
        ];
        
        $url = $this->endpoint . '/moodlesupport/generate';
        
        // Release session lock before long-running API call to prevent blocking other requests.
        \core\session\manager::write_close();

        $curl = new \curl();
        $curl->setopt(['CURLOPT_TIMEOUT' => 180]);
        $curl->setHeader(['Content-Type: application/json', 'Accept: application/json']);
        $response = $curl->post($url, json_encode($postdata));
        $httpcode = $curl->info['http_code'];
        $error = $curl->error;
        
        if ($httpcode !== 200) {
            debugging('AI Moodle Support API error (HTTP ' . $httpcode . '): ' . $response, DEBUG_DEVELOPER);
            return null;
        }
        
        $result = json_decode($response, true);
        if (!$result || !isset($result['success']) || !$result['success']) {
            debugging('AI Moodle Support API returned invalid response', DEBUG_DEVELOPER);
            return null;
        }
        
        return $result['content'] ?? null;
    }
    
    /**
     * Get current credit balance.
     *
     * @return array Credit info with 'success', 'credits', 'message' keys.
     */
    public function get_credits(): array {
        if (!$this->is_configured()) {
            return [
                'success' => false,
                'credits' => 0,
                'message' => get_string('not_configured', 'local_moodlesupport'),
            ];
        }
        
        $url = $this->endpoint . '/credits?' . http_build_query([
            'siteUrl' => $this->siteid,
            'apiKey' => $this->apikey,
        ]);
        
        \core\session\manager::write_close();
        $curl = new \curl();
        $curl->setopt(['CURLOPT_TIMEOUT' => 10]);
        $curl->setHeader(['Content-Type: application/json']);
        $response = $curl->get($url);
        $httpcode = $curl->info['http_code'];
        
        if ($httpcode === 200) {
            $data = json_decode($response, true);
            return [
                'success' => true,
                'credits' => $data['credits'] ?? 0,
                'message' => 'Credits retrieved',
            ];
        }
        
        return [
            'success' => false,
            'credits' => 0,
            'message' => 'Failed to retrieve credits',
        ];
    }
    
    /**
     * Consume credits for a feature usage.
     *
     * @param string $taskkey The task identifier.
     * @param string $moodlepath The Moodle path accessed.
     * @param int $credits Number of credits to consume (default 1).
     * @return array Result with 'success', 'message', 'credits_remaining' keys.
     */
    public function consume_credit(string $taskkey, string $moodlepath, int $credits = 1): array {
        global $USER;
        
        if (!$this->is_configured()) {
            return [
                'success' => false,
                'message' => get_string('not_configured', 'local_moodlesupport'),
                'credits_remaining' => 0,
            ];
        }
        
        // FIXED: Correct endpoint and parameter names
        $postdata = [
            'siteId' => $this->siteid,      // FIXED: was siteUrl
            'apiKey' => $this->apikey,
            'amount' => $credits,            // FIXED: was credits
            'usageType' => 'grade',          // FIXED: was feature
            'metadata' => [
                'feature' => 'moodlesupport',
                'taskkey' => $taskkey,
                'moodlepath' => $moodlepath,
                'userid' => $USER->id,
                'username' => $USER->username,
            ],
        ];
        
        // FIXED: Correct endpoint
        $url = 'https://lms-labs.com/api/consume-credit';
        
        \core\session\manager::write_close();
        $curl = new \curl();
        $curl->setopt(['CURLOPT_TIMEOUT' => 10]);
        $curl->setHeader(['Content-Type: application/json']);
        $response = $curl->post($url, json_encode($postdata));
        $httpcode = $curl->info['http_code'];
        
        if ($httpcode === 200) {
            $data = json_decode($response, true);
            // FIXED: Check 'ok' field and use 'credits' for remaining
            if (!empty($data['ok'])) {
                return [
                    'success' => true,
                    'message' => 'Credit consumed',
                    'credits_remaining' => $data['credits'] ?? 0,
                ];
            } else {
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
}
