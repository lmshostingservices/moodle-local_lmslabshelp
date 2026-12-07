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
 * AI Moodle Support - Main Page
 * v1.64.0 - Full AI Search with site-specific step-by-step instructions
 *
 * @package    local_moodlesupport
 * @copyright  2024 AI Grader
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();
require_capability('local/moodlesupport:view', context_system::instance());

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/moodlesupport/index.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('pluginname', 'local_moodlesupport'));
$PAGE->set_heading(get_string('pluginname', 'local_moodlesupport'));

// V1.64.0: Explicitly include aiconfig lib.php if available.
$aiconfiglib = $CFG->dirroot . '/local/aiconfig/lib.php';
if (file_exists($aiconfiglib)) {
    require_once($aiconfiglib);
}

// Priority 1: Central Config (recommended for multi-plugin setups).
$siteid = '';
$apikey = '';
if (function_exists('local_aiconfig_get_siteid')) {
    $siteid = trim(local_aiconfig_get_siteid() ?? '');
}
if (function_exists('local_aiconfig_get_apikey')) {
    $apikey = trim(local_aiconfig_get_apikey() ?? '');
}

// Priority 2: Plugin settings as fallback.
if (empty($siteid)) {
    $siteid = trim(get_config('local_moodlesupport', 'siteid') ?? '');
}
if (empty($apikey)) {
    $apikey = trim(get_config('local_moodlesupport', 'apikey') ?? '');
}

// Release session lock before API call to prevent blocking other requests.
\core\session\manager::write_close();

// Fetch credits from API using same pattern as Knowledge Check plugin.
$credits = 0;
$isunlimited = false;
if (!empty($siteid) && !empty($apikey)) {
    // Use /api/credits endpoint with siteId and apiKey params (same as Knowledge Check).
    $apiurl = 'https://lms-labs.com/api/credits?' . http_build_query([
        'siteId' => $siteid,
        'apiKey' => $apikey,
    ], '', '&');

    $ch = curl_init($apiurl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpcode === 200 && $response) {
        $data = json_decode($response, true);
        if (isset($data['credits'])) {
            $credits = (int)$data['credits'];
            // V1.64.0: Handle unlimited credits (-1).
            if ($credits === -1) {
                $isunlimited = true;
            }
        }
    }
}

// Detect installed AI plugins with more details
// Only show 'ready' plugins - hide testing plugins from the help interface.
$plugins = [];
$pluginlist = [
    ['component' => 'local_moodlesupport', 'name' => 'AI Moodle Support', 'docpath' => '/docs/ai-support', 'downloadpath' =>
        '/api/downloads/moodlesupport', 'status' => 'ready'],
    [
        'component' => 'quiz_aigrader',
        'name' => 'AI Essay Grader',
        'docpath' => '/docs/ai-grader',
        'downloadpath' => '/api/downloads/aigrader',
        'status' => 'ready',
    ],
    ['component' => 'mod_contentcreator', 'name' => 'AI Content Creator', 'docpath' => '/docs/ai-content-creator', 'downloadpath' =>
        '/api/downloads/contentcreator', 'status' => 'ready'],
    ['component' => 'mod_aiknowledgecheck', 'name' => 'AI Knowledge Check', 'docpath' => '/docs/ai-knowledge-check',
        'downloadpath' =>
        '/api/downloads/knowledgecheck', 'status' => 'ready'],
    [
        'component' => 'mod_aiquiz',
        'name' => 'AI Quiz',
        'docpath' => '/docs/ai-quiz',
        'downloadpath' => '/api/downloads/aiquiz',
        'status' => 'ready',
    ],
    [
        'component' => 'mod_aiactivities',
        'name' => 'AI Learning Activities',
        'docpath' => '/docs/ai-learning-activities',
        'downloadpath' => '/api/downloads/aiactivities',
        'status' => 'ready',
    ],
    ['component' => 'mod_practicalassessment', 'name' => 'AI Practical Assessment', 'docpath' =>
        '/docs/ai-practical-assessment', 'downloadpath' =>
        '/api/downloads/practicalassessment', 'status' => 'ready'],
    [
        'component' => 'mod_verifyid',
        'name' => 'AI Verify ID',
        'docpath' => '/docs/ai-verify-id',
        'downloadpath' => '/api/downloads/verifyid',
        'status' => 'ready',
    ],
    [
        'component' => 'local_essaymaker',
        'name' => 'AI Essay Maker',
        'docpath' => '/docs/ai-essay-maker',
        'downloadpath' => '/api/downloads/essaymaker',
        'status' => 'ready',
    ],
    [
        'component' => 'mod_aivideoconf',
        'name' => 'AI Video Conference',
        'docpath' => '/docs/ai-video-conference',
        'downloadpath' => '/api/downloads/aivideoconf',
        'status' => 'ready',
    ],
    ['component' => 'format_aicourse', 'name' => 'AI Course Format', 'docpath' => '/docs/ai-course-format', 'downloadpath' =>
        '/api/downloads/aicourseformat', 'status' => 'ready'],
    ['component' => 'local_rtocompliance', 'name' => 'RTO Compliance', 'docpath' => '/docs/rto-compliance', 'downloadpath' =>
        '/api/downloads/rtocompliance', 'status' => 'ready'],
    ['component' => 'local_trainingmatrix', 'name' => 'AI Training Matrix', 'docpath' => '/docs/training-matrix', 'downloadpath' =>
        '/api/downloads/trainingmatrix', 'status' => 'ready'],
    [
        'component' => 'block_aigrader_dashboard',
        'name' => 'AI Dashboard Block',
        'docpath' => '/docs/dashboard-block',
        'downloadpath' => '/api/downloads/dashboard',
        'status' => 'ready',
    ],
    ['component' => 'block_aiplugin_nav', 'name' => 'AI Dashboard Quick Links', 'docpath' =>
        '/docs/ai-dashboard-quick-links', 'downloadpath' => '/api/downloads/aipluginnav', 'status' => 'ready'],
    [
        'component' => 'block_my_progress',
        'name' => 'My Progress Block',
        'docpath' => '/docs/my-progress',
        'downloadpath' => '/api/downloads/myprogress',
        'status' => 'ready',
    ],
    ['component' => 'block_my_students_progress', 'name' => 'My Students Progress Block',
        'docpath' => '/docs/my-students-progress', 'downloadpath' =>
        '/api/downloads/mystudentsprogress', 'status' => 'ready'],
    ['component' => 'quizaccess_aisubmission', 'name' => 'Quiz Access Rule', 'docpath' => '/docs/quiz-access-rule',
        'downloadpath' =>
        '/api/downloads/quizaccessrule', 'status' => 'ready'],
    ['component' => 'local_courseprerequisite', 'name' => 'Course Prerequisite', 'docpath' => '/docs/course-prerequisite',
        'downloadpath' =>
        '/api/downloads/courseprerequisite', 'status' => 'ready'],
    [
        'component' => 'local_activitynav',
        'name' => 'Activity Navigation',
        'docpath' => '/docs/activity-navigation',
        'downloadpath' => '/api/downloads/activitynav',
        'status' => 'ready',
    ],
    ['component' => 'local_videocompress', 'name' => 'Video Compress', 'docpath' => '/docs/video-compress', 'downloadpath' =>
        '/api/downloads/videocompress', 'status' => 'ready'],
    [
        'component' => 'report_performanceintel',
        'name' => 'Speed',
        'docpath' => '/docs/speed',
        'downloadpath' => '/api/downloads/speed',
        'status' => 'ready',
    ],
    ['component' => 'local_courseversion', 'name' => 'Course Version Control', 'docpath' => '/docs/courseversion', 'downloadpath' =>
        '/api/downloads/courseversion', 'status' => 'ready'],
    ['component' => 'local_groupsmanagement', 'name' => 'Groups Management', 'docpath' => '/docs/groups-management',
        'downloadpath' =>
        '/api/downloads/groupsmanagement', 'status' => 'ready'],
    ['component' => 'local_changesitefont', 'name' => 'Change Site Font', 'docpath' => '/docs/change-site-font', 'downloadpath' =>
        '/api/downloads/changesitefont', 'status' => 'ready'],
    ['component' => 'local_cohortbranding', 'name' => 'Cohort Branding', 'docpath' => '/docs/cohort-branding', 'downloadpath' =>
        '/api/downloads/cohortbranding', 'status' => 'ready'],
    [
        'component' => 'gradingform_benchmarks',
        'name' => 'Assignment Benchmarks',
        'docpath' => '/docs/benchmarks',
        'downloadpath' => '/api/downloads/benchmarks',
        'status' => 'ready',
    ],
    [
        'component' => 'local_simple2fa',
        'name' => 'Simple 2FA & SSO',
        'docpath' => '/docs/simple-2fa',
        'downloadpath' => '/api/downloads/simple2fa',
        'status' => 'ready',
    ],
    [
        'component' => 'local_aiconfig',
        'name' => 'AI Grader Central Config',
        'docpath' => '/docs/ai-central-config',
        'downloadpath' => '/api/downloads/aiconfig',
        'status' => 'ready',
    ],
];

$pluginman = core_plugin_manager::instance();
$allplugins = $pluginman->get_plugins();

foreach ($pluginlist as $p) {
    $installed = false;
    $version = '-';

    $parts = explode('_', $p['component'], 2);
    if (count($parts) === 2) {
        $type = $parts[0];
        $name = $parts[1];
        if (isset($allplugins[$type][$name])) {
            $installed = true;
            $plugininfo = $allplugins[$type][$name];
            if (isset($plugininfo->release)) {
                $version = $plugininfo->release;
            } else if (isset($plugininfo->versiondb)) {
                $version = $plugininfo->versiondb;
            }
        }
    }

    $plugins[] = [
        'name' => $p['name'],
        'installed' => $installed,
        'version' => $version,
        'docurl' => 'https://lms-labs.com' . $p['docpath'],
        'downloadurl' => 'https://lms-labs.com' . $p['downloadpath'],
        'isready' => ($p['status'] === 'ready'),
    ];
}

// Build common admin paths with labels for AI responses.
$adminpaths = json_encode([
    'cohort' => ['path' => '/cohort/index.php', 'label' => 'Go to Cohorts'],
    'users' => ['path' => '/admin/user.php', 'label' => 'Go to Users'],
    'course' => ['path' => '/course/management.php', 'label' => 'Go to Courses'],
    'plugin' => ['path' => '/admin/plugins.php', 'label' => 'Go to Plugins'],
    'setting' => ['path' => '/admin/search.php', 'label' => 'Go to Settings'],
    'enrol' => ['path' => '/admin/settings.php?section=manageenrols', 'label' => 'Go to Enrolments'],
    'role' => ['path' => '/admin/roles/manage.php', 'label' => 'Go to Roles'],
    'categor' => ['path' => '/course/editcategory.php', 'label' => 'Go to Categories'],
    'badge' => ['path' => '/badges/index.php', 'label' => 'Go to Badges'],
    'competenc' => ['path' => '/admin/tool/lp/competencyframeworks.php', 'label' => 'Go to Competencies'],
    'grade' => ['path' => '/grade/report/index.php', 'label' => 'Go to Grades'],
    'report' => ['path' => '/report/log/index.php', 'label' => 'Go to Reports'],
    'backup' => ['path' => '/backup/backup.php', 'label' => 'Go to Backup'],
    'restore' => ['path' => '/backup/restorefile.php', 'label' => 'Go to Restore'],
    'question' => ['path' => '/question/edit.php', 'label' => 'Go to Questions'],
    'file' => ['path' => '/user/files.php', 'label' => 'Go to Files'],
    'site admin' => ['path' => '/admin/search.php', 'label' => 'Go to Site Administration'],
    'dashboard' => ['path' => '/my/', 'label' => 'Go to Dashboard'],
    'calendar' => ['path' => '/calendar/view.php', 'label' => 'Go to Calendar'],
    'message' => ['path' => '/message/index.php', 'label' => 'Go to Messages'],
    'notif' => ['path' => '/message/notificationpreferences.php', 'label' => 'Go to Notifications'],
    'profile' => ['path' => '/user/profile.php', 'label' => 'Go to Profile'],
    'preference' => ['path' => '/user/preferences.php', 'label' => 'Go to Preferences'],
]);

// Get user role and Moodle version for header badges.
$userrole = \local_moodlesupport\capability_helper::get_user_role_type();
$versioninfo = \local_moodlesupport\content_manager::get_moodle_version_info();

// Build Moodle docs URL based on version (e.g., 4.5 → docs.moodle.org/405/en/)
// Extract only numeric major.minor from release string (handles "4.5 (Build: 20240708)" etc.)
$moodlerelease = $versioninfo['release'] ?? '4.5';
$docsversion = '405'; // Default fallback.
if (preg_match('/^(\d+)\.(\d+)/', $moodlerelease, $matches)) {
    $docsversion = $matches[1] . '0' . $matches[2];
}
$docsbaseurl = 'https://docs.moodle.org/' . $docsversion . '/en/';

// Map role to display name.
$rolenames = [
    'admin' => 'Administrator',
    'manager' => 'Manager',
    'teacher' => 'Teacher',
    'student' => 'Student',
    'guest' => 'Guest',
];
$roledisplay = $rolenames[$userrole] ?? ucfirst($userrole);

// Build pix URL for version-specific Moodle logos.
$pixurl = (new moodle_url('/local/moodlesupport/pix/'))->out(false);

// Prepare template data.
$templatedata = [
    'credits' => $isunlimited ? 'Unlimited' : number_format($credits),
    'creditsraw' => $credits,
    'isunlimited' => $isunlimited,
    'purchaseurl' => 'https://lms-labs.com/pricing',
    'plugins' => $plugins,
    'pluginversion' => '1.60.0',
    'sitebase' => $CFG->wwwroot,
    'sesskey' => sesskey(),
    'ajaxurl' => (new moodle_url('/local/moodlesupport/ajax.php'))->out(false),
    'adminpaths' => $adminpaths,
    'hascredentials' => !empty($siteid) && !empty($apikey),
    'userrole' => $roledisplay,
    'userroletype' => $userrole,
    'moodleversion' => $versioninfo['display_name'],
    'moodleversionraw' => $moodlerelease,
    'docsbaseurl' => $docsbaseurl,
    'pixurl' => $pixurl,
    'isadmin' => $userrole === 'admin',
    'isteacher' => $userrole === 'teacher' || $userrole === 'manager',
    'isstudent' => $userrole === 'student',
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_moodlesupport/main', $templatedata);
echo $OUTPUT->footer();
