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
 * Upgrade steps for local_lmslabshelp.
 *
 * @package    local_lmslabshelp
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade local_lmslabshelp.
 *
 * @param int $oldversion The version being upgraded from.
 * @return bool
 */
function xmldb_local_lmslabshelp_upgrade($oldversion) {
    if ($oldversion < 2026121800) {
        // Learners and every signed-in user had the view capability, so they could spend the site's credits.
        \local_lmslabshelp\local\access::remove_learner_access();
        upgrade_plugin_savepoint(true, 2026121800, 'local', 'lmslabshelp');
    }

    return true;
}
