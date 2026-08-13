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
 * AI Moodle Support - AJAX Controller
 * Safely proxies to external services without AMD modules
 *
 * @package    local_moodlesupport
 * @copyright  2024 AI Grader
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/externallib.php');

require_login();
require_sesskey();

$context = context_system::instance();
require_capability('local/moodlesupport:view', $context);

$action = required_param('action', PARAM_ALPHA);

header('Content-Type: application/json; charset=utf-8');

try {
    switch ($action) {
        case 'search':
            $query = required_param('query', PARAM_TEXT);
            $language = optional_param('language', 'en', PARAM_ALPHANUMEXT);
            require_once($CFG->dirroot . '/local/moodlesupport/classes/external/ai_search.php');
            $result = \local_moodlesupport\external\ai_search::execute($query, $language);
            echo json_encode($result);
            break;
            
        case 'credits':
            require_once($CFG->dirroot . '/local/moodlesupport/classes/external/get_credits.php');
            $result = \local_moodlesupport\external\get_credits::execute();
            echo json_encode($result);
            break;
            
        case 'plugins':
            require_once($CFG->dirroot . '/local/moodlesupport/classes/external/get_plugin_info.php');
            $result = \local_moodlesupport\external\get_plugin_info::execute();
            echo json_encode($result);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (\Throwable $e) {
    // v1.66.6: Catch \Throwable (not just \Exception) to handle PHP 7+ \Error types
    // (class-not-found, type errors, etc.) that would otherwise propagate to Moodle's
    // AJAX error handler and produce {"error":"..."} without a "message" field, causing
    // the JS to show the generic "Search failed" fallback instead of the real error.
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
