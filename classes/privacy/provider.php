<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Privacy Subsystem implementation for local_lmslabshelp.
 *
 * @package    local_lmslabshelp
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_lmslabshelp\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider: the credit log, and the questions sent to LMS Labs.
 *
 * @package    local_lmslabshelp
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the data this plugin stores and sends.
     *
     * @param collection $collection The collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_lmslabshelp_credits', [
            'userid' => 'privacy:metadata:credits:userid',
            'taskkey' => 'privacy:metadata:credits:taskkey',
            'moodlepath' => 'privacy:metadata:credits:moodlepath',
            'credits' => 'privacy:metadata:credits:credits',
            'timecreated' => 'privacy:metadata:credits:timecreated',
        ], 'privacy:metadata:credits');
        $collection->add_external_location_link('lmslabs', [
            'userid' => 'privacy:metadata:lmslabs:userid',
            'username' => 'privacy:metadata:lmslabs:username',
            'role' => 'privacy:metadata:lmslabs:role',
            'query' => 'privacy:metadata:lmslabs:query',
        ], 'privacy:metadata:lmslabs');
        return $collection;
    }

    /**
     * Get the contexts holding data for a user.
     *
     * @param int $userid The user.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();
        if ($DB->record_exists('local_lmslabshelp_credits', ['userid' => $userid])) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    /**
     * Get the users with data in a context.
     *
     * @param userlist $userlist The userlist to fill.
     */
    public static function get_users_in_context(userlist $userlist) {
        if ($userlist->get_context() instanceof \context_system) {
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_lmslabshelp_credits}', []);
        }
    }

    /**
     * Export a user's data.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_system) {
                continue;
            }
            $records = $DB->get_records('local_lmslabshelp_credits', ['userid' => $contextlist->get_user()->id], 'timecreated');
            $entries = array_map(fn($r) => (object) [
                'taskkey' => $r->taskkey,
                'moodlepath' => $r->moodlepath,
                'credits' => $r->credits,
                'timecreated' => transform::datetime($r->timecreated),
            ], array_values($records));
            if ($entries) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_lmslabshelp')],
                    (object) ['credits' => $entries]
                );
            }
        }
    }

    /**
     * Delete all data in a context.
     *
     * @param \context $context The context.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context instanceof \context_system) {
            $DB->delete_records('local_lmslabshelp_credits');
        }
    }

    /**
     * Delete a user's data in the approved contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_system) {
                $DB->delete_records('local_lmslabshelp_credits', ['userid' => $contextlist->get_user()->id]);
            }
        }
    }

    /**
     * Delete data for the approved users in a context.
     *
     * @param approved_userlist $userlist The approved users.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        if (!$userlist->get_context() instanceof \context_system || !$userlist->get_userids()) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids());
        $DB->delete_records_select('local_lmslabshelp_credits', "userid $insql", $params);
    }
}
