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

namespace local_lmslabshelp\local;

/**
 * Who may use the help assistant, spend credits and see the balance.
 *
 * @package    local_lmslabshelp
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class access {
    /** @var string Log key for one AI search. */
    const SEARCH_TASKKEY = 'ai_search';

    /** @var int Default number of AI questions one person may ask in 24 hours. */
    const DEFAULT_DAILY_LIMIT = 20;

    /** @var string[] Role archetypes that must not get the view capability by default. */
    const LEARNER_ARCHETYPES = ['student', 'user', 'guest', 'frontpage'];

    /**
     * Whether the current user may use the help page.
     *
     * The capability can be given at site level (for example to managers) or in a
     * course (teachers), so a teacher of any course may use the page.
     *
     * @return bool
     */
    public static function can_use(): bool {
        global $USER;

        if (!isloggedin() || isguestuser()) {
            return false;
        }
        if (has_capability('local/lmslabshelp:view', \context_system::instance())) {
            return true;
        }
        foreach (enrol_get_users_courses($USER->id, true, 'id') as $course) {
            if (has_capability('local/lmslabshelp:view', \context_course::instance($course->id))) {
                return true;
            }
        }
        return false;
    }

    /**
     * Throw an exception unless the current user may use the help page.
     *
     * @return void
     * @throws \required_capability_exception
     */
    public static function require_use(): void {
        if (!self::can_use()) {
            throw new \required_capability_exception(
                \context_system::instance(),
                'local/lmslabshelp:view',
                'nopermissions',
                ''
            );
        }
    }

    /**
     * Whether the current user may see the site's credit balance.
     *
     * @return bool
     */
    public static function can_see_credits(): bool {
        return has_capability('local/lmslabshelp:manage', \context_system::instance());
    }

    /**
     * The number of AI questions one person may ask in 24 hours (0 means no limit).
     *
     * @return int
     */
    public static function get_daily_limit(): int {
        $limit = get_config('local_lmslabshelp', 'dailylimit');
        if ($limit === false || $limit === '') {
            return self::DEFAULT_DAILY_LIMIT;
        }
        return max(0, (int) $limit);
    }

    /**
     * How many AI questions the user asked in the last 24 hours.
     *
     * @param int $userid The user.
     * @return int
     */
    public static function count_recent_searches(int $userid): int {
        global $DB;

        return $DB->count_records_select(
            'local_lmslabshelp_credits',
            'userid = :userid AND taskkey = :taskkey AND timecreated > :since',
            ['userid' => $userid, 'taskkey' => self::SEARCH_TASKKEY, 'since' => time() - DAYSECS]
        );
    }

    /**
     * Whether the user has reached the daily question limit.
     *
     * @param int $userid The user.
     * @return bool
     */
    public static function limit_reached(int $userid): bool {
        $limit = self::get_daily_limit();
        return $limit > 0 && self::count_recent_searches($userid) >= $limit;
    }

    /**
     * Take the view capability away from learner, guest and authenticated-user roles.
     *
     * Versions before 2.1.0 gave it to every signed-in user, so any learner could
     * spend the site's credits. Only roles that still have the old default allow are
     * changed, at site level.
     *
     * @return void
     */
    public static function remove_learner_access(): void {
        global $DB;

        $systemcontext = \context_system::instance();
        [$insql, $params] = $DB->get_in_or_equal(self::LEARNER_ARCHETYPES, SQL_PARAMS_NAMED);
        $roles = $DB->get_records_select('role', "archetype $insql", $params, '', 'id');
        foreach ($roles as $role) {
            unassign_capability('local/lmslabshelp:view', $role->id, $systemcontext->id);
        }
        $systemcontext->mark_dirty();
    }

    /**
     * The Site ID and API key, from LMS Labs Central Config if installed, else this plugin.
     *
     * @return array{0: string, 1: string} Site ID and API key.
     */
    public static function get_credentials(): array {
        global $CFG;

        $siteid = '';
        $apikey = '';
        $aiconfiglib = $CFG->dirroot . '/local/aiconfig/lib.php';
        if (file_exists($aiconfiglib)) {
            require_once($aiconfiglib);
        }
        if (function_exists('local_aiconfig_get_siteid')) {
            $siteid = trim((string) local_aiconfig_get_siteid());
        }
        if (function_exists('local_aiconfig_get_apikey')) {
            $apikey = trim((string) local_aiconfig_get_apikey());
        }
        if ($siteid === '') {
            $siteid = trim((string) get_config('local_lmslabshelp', 'siteid'));
        }
        if ($apikey === '') {
            $apikey = trim((string) get_config('local_lmslabshelp', 'apikey'));
        }
        return [$siteid, $apikey];
    }

    /**
     * Read the site's credit balance from LMS Labs.
     *
     * @return int|null The balance (-1 means unlimited), or null if it could not be read.
     */
    public static function fetch_credits(): ?int {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        [$siteid, $apikey] = self::get_credentials();
        if ($siteid === '' || $apikey === '') {
            return null;
        }
        $curl = new \curl();
        $curl->setopt(['CURLOPT_TIMEOUT' => 15]);
        $curl->setHeader(['Content-Type: application/json', 'Accept: application/json']);
        $response = $curl->post('https://lms-labs.com/api/credits', json_encode([
            'siteId' => $siteid,
            'apiKey' => $apikey,
        ]));
        $info = $curl->get_info();
        if (empty($info['http_code']) || (int) $info['http_code'] !== 200 || !$response) {
            return null;
        }
        $data = json_decode($response, true);
        if (!is_array($data) || !isset($data['credits'])) {
            return null;
        }
        return (int) $data['credits'];
    }
}
