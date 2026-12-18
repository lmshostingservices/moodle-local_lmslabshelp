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
 * Install steps for local_lmslabshelp.
 *
 * @package    local_lmslabshelp
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Carry settings, help content and the credit log over from local_moodlesupport.
 *
 * LMS Labs Help Assistant was called local_moodlesupport (AI Moodle Support)
 * before version 2.0.0. On a site that still has the old plugin, this copies its
 * settings, its generated help content, its credit log and any permission
 * overrides, so nothing has to be set up or generated again. The old plugin can
 * then be uninstalled.
 *
 * @return bool
 */
function xmldb_local_lmslabshelp_install() {
    global $DB;

    $dbman = $DB->get_manager();

    $oldconfig = (array) get_config('local_moodlesupport');
    unset($oldconfig['version']);
    foreach ($oldconfig as $name => $value) {
        set_config($name, $value, 'local_lmslabshelp');
    }

    if (!$dbman->table_exists('local_moodlesupport_sections')) {
        return true;
    }

    $transaction = $DB->start_delegated_transaction();

    $sectionmap = [];
    $rows = $DB->get_recordset('local_moodlesupport_sections');
    foreach ($rows as $row) {
        $oldid = $row->id;
        unset($row->id);
        $sectionmap[$oldid] = $DB->insert_record('local_lmslabshelp_sections', $row);
    }
    $rows->close();

    $rows = $DB->get_recordset('local_moodlesupport_tasks');
    foreach ($rows as $row) {
        if (!isset($sectionmap[$row->sectionid])) {
            continue;
        }
        unset($row->id);
        $row->sectionid = $sectionmap[$row->sectionid];
        $DB->insert_record('local_lmslabshelp_tasks', $row);
    }
    $rows->close();

    foreach (['meta', 'credits'] as $table) {
        if (!$dbman->table_exists('local_moodlesupport_' . $table)) {
            continue;
        }
        $rows = $DB->get_recordset('local_moodlesupport_' . $table);
        foreach ($rows as $row) {
            unset($row->id);
            $DB->insert_record('local_lmslabshelp_' . $table, $row);
        }
        $rows->close();
    }

    $caps = $DB->get_recordset_select('role_capabilities', $DB->sql_like('capability', '?'), ['local/moodlesupport:%']);
    foreach ($caps as $cap) {
        $cap->capability = 'local/lmslabshelp:' . substr($cap->capability, strlen('local/moodlesupport:'));
        if (
            !$DB->record_exists('role_capabilities', ['contextid' => $cap->contextid, 'roleid' => $cap->roleid,
                'capability' => $cap->capability])
        ) {
            unset($cap->id);
            $DB->insert_record('role_capabilities', $cap);
        }
    }
    $caps->close();

    // The old plugin gave the view capability to every signed-in user; keep it for staff only.
    \local_lmslabshelp\local\access::remove_learner_access();

    $transaction->allow_commit();

    return true;
}
