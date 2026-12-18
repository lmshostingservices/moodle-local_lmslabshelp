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
 * Settings for LMS Labs Help Assistant.
 *
 * @package    local_lmslabshelp
 * @copyright  2026 LMS Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_lmslabshelp', get_string('pluginname', 'local_lmslabshelp'));
    $ADMIN->add('localplugins', $settings);

    if ($ADMIN->fulltree) {
        $centralconfiginstalled = file_exists($CFG->dirroot . '/local/aiconfig/version.php');

        $settings->add(new admin_setting_heading(
            'local_lmslabshelp/apiheading',
            get_string('apiheading', 'local_lmslabshelp'),
            get_string('apiheading_desc', 'local_lmslabshelp')
        ));

        if ($centralconfiginstalled) {
            $centralconfigurl = new moodle_url('/admin/settings.php', ['section' => 'local_aiconfig']);
            $settings->add(new admin_setting_heading(
                'local_lmslabshelp/centralconfig_notice',
                '',
                html_writer::div(
                    get_string('centralconfig_installed', 'local_lmslabshelp', $centralconfigurl->out()),
                    'alert alert-success'
                )
            ));
        }

        $fallback = $centralconfiginstalled ? ' ' . get_string('centralconfig_fallback', 'local_lmslabshelp') : '';

        $settings->add(new admin_setting_configtext(
            'local_lmslabshelp/siteid',
            get_string('siteid', 'local_lmslabshelp'),
            get_string('siteid_desc', 'local_lmslabshelp') . $fallback,
            '',
            PARAM_TEXT
        ));

        $settings->add(new admin_setting_configpasswordunmask(
            'local_lmslabshelp/apikey',
            get_string('apikey', 'local_lmslabshelp'),
            get_string('apikey_desc', 'local_lmslabshelp') . $fallback,
            ''
        ));

        $settings->add(new admin_setting_configtext(
            'local_lmslabshelp/dailylimit',
            get_string('dailylimit', 'local_lmslabshelp'),
            get_string('dailylimit_desc', 'local_lmslabshelp'),
            \local_lmslabshelp\local\access::DEFAULT_DAILY_LIMIT,
            PARAM_INT
        ));
    }
}
