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
use local_lmslabshelp\local\languages;

/**
 * Ask LMS Labs AI a Moodle question. Spends one site credit.
 *
 * @package    local_lmslabshelp
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ai_search extends external_api {
    /** @var int Longest question accepted, in characters. */
    const MAX_QUESTION_LENGTH = 500;

    /** @var int Credits used by one question. */
    const SEARCH_CREDITS = 1;

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'query' => new external_value(PARAM_TEXT, 'The question'),
            'language' => new external_value(PARAM_ALPHANUMEXT, 'Answer language code', VALUE_DEFAULT, 'en'),
        ]);
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether the search was successful'),
            'answer' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW web service return description, not input.
                'The AI answer with steps'
            ),
            'message' => new external_value(PARAM_TEXT, 'Status message'),
            'credits_remaining' => new external_value(PARAM_INT, 'Credits left, or -1 when unknown or hidden from the user'),
            'credits_used' => new external_value(PARAM_INT, 'Credits used by this search'),
        ]);
    }

    /**
     * Ask the question.
     *
     * @param string $query The question.
     * @param string $language Answer language code.
     * @return array
     */
    public static function execute(string $query, string $language = 'en'): array {
        global $CFG, $USER, $DB;
        require_once($CFG->libdir . '/filelib.php');

        $params = self::validate_parameters(self::execute_parameters(), ['query' => $query, 'language' => $language]);
        $context = \context_system::instance();
        self::validate_context($context);
        access::require_use();

        $query = trim($params['query']);
        $language = languages::is_valid($params['language']) ? $params['language'] : 'en';

        if ($query === '') {
            return self::failure(get_string('question_required', 'local_lmslabshelp'));
        }
        if (\core_text::strlen($query) > self::MAX_QUESTION_LENGTH) {
            return self::failure(get_string('question_too_long', 'local_lmslabshelp', self::MAX_QUESTION_LENGTH));
        }
        if (access::limit_reached($USER->id)) {
            return self::failure(get_string('daily_limit_reached', 'local_lmslabshelp', access::get_daily_limit()));
        }

        [$siteid, $apikey] = access::get_credentials();
        if ($siteid === '' || $apikey === '') {
            return self::failure(get_string('not_configured', 'local_lmslabshelp'));
        }

        $userrole = \local_lmslabshelp\capability_helper::get_user_role_type();
        $moodlerelease = (string) ($CFG->release ?? '');
        $docsbaseurl = \local_lmslabshelp\content_manager::get_docs_base_url();

        $postdata = json_encode([
            'siteId' => $siteid,
            'apiKey' => $apikey,
            'siteUrl' => $CFG->wwwroot,
            'query' => self::build_prompt($query, $userrole, $moodlerelease, $docsbaseurl),
            'moodleVersion' => $moodlerelease,
            'creditsToUse' => self::SEARCH_CREDITS,
            'userRole' => $userrole,
            'language' => $language,
            'metadata' => [
                'feature' => 'moodlesupport_search',
                'userid' => $USER->id,
                'role' => $userrole,
            ],
        ]);
        if ($postdata === false) {
            return self::failure(get_string('search_failed', 'local_lmslabshelp'));
        }

        $curl = new \curl();
        $curl->setopt([
            'CURLOPT_TIMEOUT' => 60,
            'CURLOPT_HTTPHEADER' => ['Content-Type: application/json', 'Accept: application/json'],
        ]);
        $response = $curl->post('https://lms-labs.com/api/moodle/ai-search', $postdata);
        $info = $curl->get_info();
        $httpcode = (int) ($info['http_code'] ?? 0);

        if ($response === false || $curl->get_errno()) {
            return self::failure(get_string('network_error', 'local_lmslabshelp'));
        }
        $data = json_decode($response, true);
        if (!is_array($data)) {
            return self::failure(get_string('invalid_response', 'local_lmslabshelp'));
        }

        $seecredits = access::can_see_credits();
        // Left as -1 when the balance is unknown or the user may not see it; the page then leaves it unchanged.
        $remaining = ($seecredits && isset($data['credits']) && (int) $data['credits'] >= 0) ? (int) $data['credits'] : -1;

        if ($httpcode === 402) {
            return self::failure(get_string('no_credits', 'local_lmslabshelp'), $remaining);
        }
        if ($httpcode === 401) {
            return self::failure(get_string('invalid_credentials', 'local_lmslabshelp'));
        }
        if ($httpcode !== 200 || (empty($data['ok']) && empty($data['success']))) {
            return self::failure(get_string('search_failed', 'local_lmslabshelp'), $remaining);
        }

        $DB->insert_record('local_lmslabshelp_credits', (object) [
            'userid' => $USER->id,
            'taskkey' => access::SEARCH_TASKKEY,
            'moodlepath' => '/local/lmslabshelp/',
            'credits' => self::SEARCH_CREDITS,
            'timecreated' => time(),
        ]);

        return [
            'success' => true,
            'answer' => isset($data['answer']) && is_string($data['answer']) ? $data['answer'] : '',
            'message' => '',
            'credits_remaining' => $remaining,
            'credits_used' => self::SEARCH_CREDITS,
        ];
    }

    /**
     * A failed result.
     *
     * @param string $message What went wrong.
     * @param int $remaining Credits left, if known and visible to the user.
     * @return array
     */
    private static function failure(string $message, int $remaining = -1): array {
        return [
            'success' => false,
            'answer' => '',
            'message' => $message,
            'credits_remaining' => $remaining,
            'credits_used' => 0,
        ];
    }

    /**
     * Wrap the user's question in the answer-format instructions.
     *
     * The instructions are built here, not in the browser, so the service can only
     * be used for Moodle help questions.
     *
     * @param string $question The question.
     * @param string $role admin, manager, teacher, student or guest.
     * @param string $release Moodle release.
     * @param string $docsbaseurl Moodle Docs address for this version.
     * @return string
     */
    public static function build_prompt(string $question, string $role, string $release, string $docsbaseurl): string {
        return "[SYSTEM INSTRUCTIONS]\n" .
            "You are a Moodle expert. Provide clear, actionable instructions.\n\n" .
            "USER CONTEXT:\n" .
            '- Role: ' . strtoupper($role) . "\n" .
            '- Moodle Version: ' . $release . "\n" .
            '- Docs: ' . $docsbaseurl . "\n\n" .
            "PERMISSIONS:\n" .
            "- STUDENT: Cannot do admin/teacher tasks. Politely explain they need to contact their administrator.\n" .
            "- TEACHER: Can manage their courses only, not site-wide settings.\n" .
            "- ADMIN/MANAGER: Full access to all features.\n\n" .
            "RESPONSE FORMAT - USE EXACTLY THIS STRUCTURE:\n\n" .
            "OVERVIEW: [1-2 sentences explaining what this feature does]\n\n" .
            "Step 1: [Action title - e.g., \"Open the Cohorts page\"]\n" .
            "Go to Site administration > Users > Accounts > Cohorts\n\n" .
            "Step 2: [Next action title]\n[Brief instruction]\n\n" .
            "Step 3: [Next action title]\n[Brief instruction]\n\n" .
            "TIP: [One helpful tip]\n\n" .
            "RULES:\n" .
            "- Only answer questions about using Moodle. Politely decline anything else.\n" .
            "- Each step must be ONE distinct action (not multiple)\n" .
            "- Put the menu path IN the step, not as a separate step\n" .
            "- NO redundant steps (don't say \"Navigate to X\" then \"Go to X\")\n" .
            "- NO filler phrases like \"certainly\" or \"I'd be happy to\"\n" .
            "- Start directly with OVERVIEW:\n" .
            "- Keep steps concise - max 3-5 steps for simple tasks\n" .
            '- Include doc link: ' . $docsbaseurl . "\n\n" .
            "[END INSTRUCTIONS]\n\n" .
            'Question: ' . $question;
    }
}
