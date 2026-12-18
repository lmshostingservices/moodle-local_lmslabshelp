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
 * LMS Labs Help Assistant main page.
 *
 * @package    local_lmslabshelp
 * @copyright  2024 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_lmslabshelp\local\access;
use local_lmslabshelp\local\languages;

require_once(__DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
access::require_use();

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/lmslabshelp/index.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('pluginname', 'local_lmslabshelp'));
$PAGE->set_heading(get_string('pluginname', 'local_lmslabshelp'));

[$siteid, $apikey] = access::get_credentials();
$hascredentials = $siteid !== '' && $apikey !== '';

// Only managers see the site's credit balance.
$showcredits = access::can_see_credits() && $hascredentials;
$credits = $showcredits ? access::fetch_credits() : null;

// LMS Labs plugins installed on this site, with links to their documentation.
$plugins = [];
foreach (\local_lmslabshelp\plugin_detector::get_essaygrader_plugins() as $plugin) {
    $plugins[] = [
        'name' => $plugin['name'],
        'version' => $plugin['release'] !== '' ? $plugin['release'] : $plugin['version'],
        'docurl' => $plugin['docs_url'],
    ];
}

// Site pages the answers can link to.
$adminpaths = [];
$pathlist = [
    'cohort' => '/cohort/index.php',
    'users' => '/admin/user.php',
    'course' => '/course/management.php',
    'plugin' => '/admin/plugins.php',
    'setting' => '/admin/search.php',
    'enrol' => '/admin/settings.php?section=manageenrols',
    'role' => '/admin/roles/manage.php',
    'categor' => '/course/management.php',
    'badge' => '/badges/index.php',
    'competenc' => '/admin/tool/lp/competencyframeworks.php',
    'grade' => '/grade/report/index.php',
    'report' => '/report/log/index.php',
    'backup' => '/backup/backup.php',
    'restore' => '/backup/restorefile.php',
    'question' => '/question/edit.php',
    'file' => '/user/files.php',
    'site admin' => '/admin/search.php',
    'dashboard' => '/my/',
    'calendar' => '/calendar/view.php',
    'message' => '/message/index.php',
    'notif' => '/message/notificationpreferences.php',
    'profile' => '/user/profile.php',
    'preference' => '/user/preferences.php',
];
foreach ($pathlist as $keyword => $path) {
    $stringkey = 'goto_' . str_replace(' ', '', $keyword);
    $adminpaths[$keyword] = ['path' => $path, 'label' => get_string($stringkey, 'local_lmslabshelp')];
}

$userrole = \local_lmslabshelp\capability_helper::get_user_role_type();
$versioninfo = \local_lmslabshelp\content_manager::get_moodle_version_info();
$moodlerelease = $versioninfo['release'] ?? '';
$release = core_plugin_manager::instance()->get_plugin_info('local_lmslabshelp')->release ?? '';
$limit = access::get_daily_limit();

$templatedata = [
    'showcredits' => $showcredits,
    'creditsknown' => $credits !== null,
    'credits' => $credits === -1 ? get_string('unlimited', 'local_lmslabshelp') : format_float((float) max(0, (int) $credits), 0),
    'hascredentials' => $hascredentials,
    'settingsurl' => (new moodle_url('/admin/settings.php', ['section' => 'local_lmslabshelp']))->out(false),
    'canconfigure' => has_capability('moodle/site:config', $context),
    'languages' => languages::get_options('en'),
    'hasplugins' => !empty($plugins),
    'plugins' => $plugins,
    'userrole' => \local_lmslabshelp\capability_helper::get_role_display_name($userrole),
    'isadmin' => $userrole === 'admin',
    'isteacher' => $userrole === 'teacher' || $userrole === 'manager',
    'isstudent' => $userrole === 'student',
    'moodleversion' => $versioninfo['display_name'],
    'haslimit' => $limit > 0,
    'limit' => $limit,
    'release' => $release,
    'docsurl' => 'https://lms-labs.com/docs/ai-support',
    // Settings for the page's JavaScript, read from a data attribute.
    'config' => json_encode([
        'siteBase' => $CFG->wwwroot,
        'adminPaths' => $adminpaths,
        'docsBaseUrl' => \local_lmslabshelp\content_manager::get_docs_base_url(),
        'moodleVersion' => $moodlerelease,
        'showCredits' => $showcredits,
    ]),
];

$PAGE->requires->js_call_amd('local_lmslabshelp/main', 'init', ['.local-lmslabshelp']);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_lmslabshelp/main', $templatedata);
echo $OUTPUT->footer();
