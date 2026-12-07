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
 * local_moodlesupport file.
 *
 * @package    local_moodlesupport
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_moodlesupport;

/**
 * Plugin detector.
 *
 * @package    local_moodlesupport
 */
class plugin_detector {
    /** @var array Essay grader plugins shown in the help interface. */
    private static $essaygraderplugins = [
        // READY PLUGINS (shown in help interface).
        'quiz_aigrader' => [
            'name' => 'AI Essay Grader',
            'type' => 'Quiz Report',
            'docs_url' => 'https://lms-labs.com/docs/ai-grader',
            'settings_path' => '/mod/quiz/report/aigrader/settings.php',
            'description' => 'AI-powered essay grading with flexible marking criteria and growth mindset feedback.',
            'icon' => 'fa-robot',
            'color' => 'primary',
            'status' => 'ready',
        ],
        'local_essaymaker' => [
            'name' => 'AI Essay Maker',
            'type' => 'Local Plugin',
            'docs_url' => 'https://lms-labs.com/docs/ai-essay-maker',
            'settings_path' => '/local/essaymaker/',
            'description' => 'Generate essay questions for any subject with competency mapping. Exports to Moodle XML format.',
            'icon' => 'fa-file-alt',
            'color' => 'accent',
            'status' => 'ready',
        ],
        'block_aigrader_dashboard' => [
            'name' => 'AI Dashboard Block',
            'type' => 'Block Plugin',
            'docs_url' => 'https://lms-labs.com/docs/dashboard-block',
            'settings_path' => '/blocks/aigrader_dashboard/',
            'description' => 'Centralized monitoring of ungraded essays with email notifications.',
            'icon' => 'fa-tachometer-alt',
            'color' => 'green',
            'status' => 'ready',
        ],
        'block_aiplugin_nav' => [
            'name' => 'AI Dashboard Quick Links',
            'type' => 'Block Plugin',
            'docs_url' => 'https://lms-labs.com/docs/ai-dashboard-quick-links',
            'settings_path' => '/blocks/aiplugin_nav/',
            'description' => 'Horizontal navigation bar with quick links to all AI plugins, settings pages, and site admin tools.',
            'icon' => 'fa-link',
            'color' => 'blue',
            'status' => 'ready',
        ],
        'mod_learningmapping' => [
            'name' => 'AI Mapping',
            'type' => 'Activity Module',
            'docs_url' => 'https://lms-labs.com/docs/learning-mapping',
            'settings_path' => '/mod/learningmapping/',
            'description' => 'ASQA-compliant mapping table linking training package elements to course content and assessments.',
            'icon' => 'fa-table',
            'color' => 'teal',
            'status' => 'ready',
        ],
        'mod_contentcreator' => [
            'name' => 'AI Content Creator',
            'type' => 'Activity Module',
            'docs_url' => 'https://lms-labs.com/docs/ai-content-creator',
            'settings_path' => '/mod/contentcreator/',
            'description' => 'Generate interactive e-learning slideshows with AI images and voiceovers. 52 languages supported.',
            'icon' => 'fa-images',
            'color' => 'purple',
            'status' => 'ready',
        ],
        'mod_knowledgecheck' => [
            'name' => 'AI Knowledge Check',
            'type' => 'Activity Module',
            'docs_url' => 'https://lms-labs.com/docs/ai-knowledge-check',
            'settings_path' => '/mod/knowledgecheck/',
            'description' => 'Generate interactive MCQ quizzes with AI voiceover explanations and gradebook integration.',
            'icon' => 'fa-question-circle',
            'color' => 'orange',
            'status' => 'ready',
        ],
        'quizaccess_aigrader' => [
            'name' => 'Quiz Access Rule',
            'type' => 'Quiz Access Rule',
            'docs_url' => 'https://lms-labs.com/docs/quiz-access-rule',
            'settings_path' => '/mod/quiz/accessrule/aigrader/',
            'description' => 'Prevents quiz reattempts until essays are AI graded. Ensures quality feedback loop.',
            'icon' => 'fa-lock',
            'color' => 'red',
            'status' => 'ready',
        ],
        'enrol_prerequisite' => [
            'name' => 'Course Prerequisite',
            'type' => 'Enrolment Plugin',
            'docs_url' => 'https://lms-labs.com/docs/course-prerequisite',
            'settings_path' => '/enrol/prerequisite/',
            'description' => 'Gatekeeper architecture to suspend enrolments until prerequisites are completed.',
            'icon' => 'fa-sitemap',
            'color' => 'indigo',
            'status' => 'ready',
        ],
        'mod_verifyid' => [
            'name' => 'AI Verify ID',
            'type' => 'Activity Module',
            'docs_url' => 'https://lms-labs.com/docs/ai-verify-id',
            'settings_path' => '/mod/verifyid/',
            'description' => 'AI-powered identity verification using face comparison with webcam photos.',
            'icon' => 'fa-id-card',
            'color' => 'cyan',
            'status' => 'ready',
        ],
        'local_moodlesupport' => [
            'name' => 'AI Moodle Support',
            'type' => 'Local Plugin',
            'docs_url' => 'https://lms-labs.com/docs/ai-support',
            'settings_path' => '/local/moodlesupport/',
            'description' => 'AI-powered help system with permission-based filtering and plugin detection.',
            'icon' => 'fa-question-circle',
            'color' => 'sky',
            'status' => 'ready',
        ],
        'block_moodlesupport' => [
            'name' => 'AI Moodle Support Block',
            'type' => 'Block Plugin',
            'docs_url' => 'https://lms-labs.com/docs/ai-support',
            'settings_path' => '/blocks/moodlesupport/',
            'description' => 'Compact dashboard block for quick access to AI Moodle Support.',
            'icon' => 'fa-th-large',
            'color' => 'sky',
            'status' => 'ready',
        ],
        'block_my_progress' => [
            'name' => 'My Progress',
            'type' => 'Block Plugin',
            'docs_url' => 'https://lms-labs.com/docs/my-progress',
            'settings_path' => '/blocks/my_progress/',
            'description' => 'Premium student progress dashboard with course completion tracking, activity' .
                ' status, and motivational labels.',
            'icon' => 'fa-chart-line',
            'color' => 'green',
            'status' => 'ready',
        ],
        'block_my_students_progress' => [
            'name' => 'My Students Progress',
            'type' => 'Block Plugin',
            'docs_url' => 'https://lms-labs.com/docs/my-students-progress',
            'settings_path' => '/blocks/my_students_progress/',
            'description' => 'Teacher dashboard for monitoring student progress across enrolled courses.',
            'icon' => 'fa-users',
            'color' => 'blue',
            'status' => 'ready',
        ],
        'local_videocompress' => [
            'name' => 'Video Compress',
            'type' => 'Local Plugin',
            'docs_url' => 'https://lms-labs.com/docs/video-compress',
            'settings_path' => '/local/videocompress/',
            'description' => 'Automatic video compression for assignment uploads using FFmpeg. Reduces file sizes by 10x or more.',
            'icon' => 'fa-film',
            'color' => 'rose',
            'status' => 'ready',
        ],
        'format_aicourse' => [
            'name' => 'AI Course Format',
            'type' => 'Course Format',
            'docs_url' => 'https://lms-labs.com/docs/ai-course-format',
            'settings_path' => '/course/format/aicourse/',
            'description' => 'Course format with integrated AI Tutor chatbot providing activity-aware guidance.',
            'icon' => 'fa-graduation-cap',
            'color' => 'indigo',
            'status' => 'ready',
        ],
        // TESTING PLUGINS (hidden from help interface).
        'mod_aiquiz' => [
            'name' => 'AI Quiz',
            'type' => 'Activity Module',
            'docs_url' => 'https://lms-labs.com/docs/ai-quiz',
            'settings_path' => '/mod/aiquiz/',
            'description' => 'AI-powered quiz activity with 5 question types, webcam proctoring, security' .
                ' features, and detailed analytics.',
            'icon' => 'fa-list-check',
            'color' => 'blue',
            'status' => 'testing',
        ],
        'mod_practicalassessment' => [
            'name' => 'AI Practical Assessment',
            'type' => 'Activity Module',
            'docs_url' => 'https://lms-labs.com/docs/ai-practical-assessment',
            'settings_path' => '/mod/practicalassessment/',
            'description' => 'Generate workplace practical assessments with skills checklists and supervisor verification.',
            'icon' => 'fa-clipboard-check',
            'color' => 'teal',
            'status' => 'testing',
        ],
        'quizaccess_webcamproctor' => [
            'name' => 'AI Webcam Proctoring',
            'type' => 'Quiz Access Rule',
            'docs_url' => 'https://lms-labs.com/docs/webcam-proctoring',
            'settings_path' => '/mod/quiz/accessrule/webcamproctor/',
            'description' => 'AI-powered webcam proctoring with GPT-4o Vision face matching, configurable' .
                ' intervals, and teacher notifications.',
            'icon' => 'fa-camera',
            'color' => 'cyan',
            'status' => 'testing',
        ],
        'local_rtocompliance' => [
            'name' => 'RTO Compliance',
            'type' => 'Local Plugin',
            'docs_url' => 'https://lms-labs.com/docs/rto-compliance',
            'settings_path' => '/local/rtocompliance/',
            'description' => 'ASQA 2025 compliant Student Management System for Australian RTOs.',
            'icon' => 'fa-shield-alt',
            'color' => 'emerald',
            'status' => 'testing',
        ],
        'mod_aivideoconf' => [
            'name' => 'AI Video Conference',
            'type' => 'Activity Module',
            'docs_url' => 'https://lms-labs.com/docs/ai-video-conference',
            'settings_path' => '/mod/aivideoconf/',
            'description' => 'AI-powered video conferencing with LiveKit integration, real-time transcription,' .
                ' and attendance tracking.',
            'icon' => 'fa-video',
            'color' => 'purple',
            'status' => 'testing',
        ],
        'local_trainingmatrix' => [
            'name' => 'AI Training Matrix HCM',
            'type' => 'Local Plugin',
            'docs_url' => 'https://lms-labs.com/docs/training-matrix',
            'settings_path' => '/local/trainingmatrix/',
            'description' => 'Human Capital Management for staff competency tracking with AI-powered competency' .
                ' generation (10 credits per position).',
            'icon' => 'fa-users',
            'color' => 'purple',
            'status' => 'testing',
        ],
        'block_trainingmatrix' => [
            'name' => 'My Training Progress',
            'type' => 'Block Plugin',
            'docs_url' => 'https://lms-labs.com/docs/training-matrix',
            'settings_path' => '/blocks/trainingmatrix/',
            'description' => 'Staff training progress dashboard with compliance ring and required competencies.',
            'icon' => 'fa-user-check',
            'color' => 'purple',
            'status' => 'testing',
        ],
        'block_trainingmatrix_teacher' => [
            'name' => 'Staff Training Dashboard',
            'type' => 'Block Plugin',
            'docs_url' => 'https://lms-labs.com/docs/training-matrix',
            'settings_path' => '/blocks/trainingmatrix_teacher/',
            'description' => 'Manager dashboard for staff compliance overview and expiring competency alerts.',
            'icon' => 'fa-user-tie',
            'color' => 'purple',
            'status' => 'testing',
        ],
        'report_performanceintel' => [
            'name' => 'Speed',
            'type' => 'Report Plugin',
            'docs_url' => 'https://lms-labs.com/docs/speed',
            'settings_path' => '/report/performanceintel/',
            'description' => 'Performance Intelligence plugin for real-time monitoring of user experience.',
            'icon' => 'fa-tachometer-alt',
            'color' => 'orange',
            'status' => 'testing',
        ],
        'assignfeedback_aipdf' => [
            'name' => 'AI PDF Assignment Grader',
            'type' => 'Assignment Feedback',
            'docs_url' => 'https://lms-labs.com/docs/ai-pdf-grader',
            'settings_path' => '/mod/assign/feedback/aipdf/',
            'description' => 'Complete assignment feedback plugin with SVG-based PDF annotation tools and' .
                ' AI-powered feedback improvement.',
            'icon' => 'fa-file-pdf',
            'color' => 'red',
            'status' => 'testing',
        ],
    ];

    /** @var array Course builder plugins. */
    private static $cbplugins = [
        'mod_textandimage' => [
            'name' => 'Text and Image',
            'type' => 'Content Activity',
            'url' => 'https://cbplugins.com/products/text-and-image-moodle-content-plugin',
            'description' => 'Create animated e-learning slides with synced voiceovers in under a minute.',
            'icon' => 'fa-image',
        ],
        'mod_tabs' => [
            'name' => 'Tabs',
            'type' => 'Content Activity',
            'url' => 'https://cbplugins.com/products/tabs-moodle-content-plugin',
            'description' => 'Customizable tabs with animated text boxes and navigation control.',
            'icon' => 'fa-folder',
        ],
        'mod_slides' => [
            'name' => 'Slides',
            'type' => 'Content Activity',
            'url' => 'https://cbplugins.com/products/slides-moodle-content-plugin',
            'description' => 'Create beautiful slideshow presentations within Moodle.',
            'icon' => 'fa-presentation',
        ],
        'mod_slideshow' => [
            'name' => 'Slideshow',
            'type' => 'Content Activity',
            'url' => 'https://cbplugins.com/products/slideshow-moodle-content-plugin',
            'description' => 'Display image slideshows with customizable transitions.',
            'icon' => 'fa-images',
        ],
        'mod_rapidvr' => [
            'name' => 'Rapid VR',
            'type' => 'Content Activity',
            'url' => 'https://cbplugins.com/products/rapid-vr-moodle-content-activity-plugin',
            'description' => 'Transform videos into immersive VR experiences compatible with Oculus.',
            'icon' => 'fa-vr-cardboard',
        ],
        'qtype_imageselect' => [
            'name' => 'Image Select',
            'type' => 'Quiz Question Type',
            'url' => 'https://cbplugins.com/products/image-select',
            'description' => 'Select correct answers from images with visual feedback.',
            'icon' => 'fa-image',
        ],
        'qtype_multiplechoiceordering' => [
            'name' => 'Multiple Choice Ordering',
            'type' => 'Quiz Question Type',
            'url' => 'https://cbplugins.com/products/multiple-choice-ordering',
            'description' => 'Drag-and-drop ordering of selected options in correct sequence.',
            'icon' => 'fa-sort-amount-down',
        ],
        'qtype_imagetimeline' => [
            'name' => 'Timeline',
            'type' => 'Quiz Question Type',
            'url' => 'https://cbplugins.com/products/image-timeline-moodle-quiz-question-type-plugin',
            'description' => 'Arrange images in chronological order on a timeline.',
            'icon' => 'fa-timeline',
        ],
    ];

    /**
     * Get cbplugins installed.
     *
     * @return array
     */
    public static function get_cbplugins_installed(): array {
        $pluginman = \core_plugin_manager::instance();
        $allplugins = $pluginman->get_plugins();

        $installed = [];

        foreach ($allplugins as $type => $plugins) {
            foreach ($plugins as $name => $plugininfo) {
                $component = $type . '_' . $name;

                if (isset(self::$cbplugins[$component])) {
                    global $CFG;
                    $cbinfo = self::$cbplugins[$component];
                    $installed[] = [
                        'component' => $component,
                        'name' => $cbinfo['name'],
                        'type_name' => $cbinfo['type'],
                        'release' => $plugininfo->release ?? ($plugininfo->versiondb ?? 'Unknown'),
                        'description' => $cbinfo['description'],
                        'icon' => $cbinfo['icon'],
                        'url' => $cbinfo['url'],
                        'settings_url' => self::get_plugin_settings_url($type, $name),
                    ];
                }
            }
        }

        return $installed;
    }

    /**
     * Get installed plugins.
     *
     * @return array
     */
    public static function get_installed_plugins(): array {
        global $CFG;

        $pluginman = \core_plugin_manager::instance();
        $allplugins = $pluginman->get_plugins();

        $installed = [];

        foreach ($allplugins as $type => $plugins) {
            foreach ($plugins as $name => $plugininfo) {
                if ($plugininfo->is_standard()) {
                    continue;
                }

                $component = $type . '_' . $name;

                $info = [
                    'component' => $component,
                    'name' => $plugininfo->displayname,
                    'type' => $type,
                    'type_name' => self::get_plugin_type_name($type),
                    'version' => $plugininfo->versiondb ?? $plugininfo->versiondisk ?? 'Unknown',
                    'release' => $plugininfo->release ?? '',
                    'is_essaygrader' => isset(self::$essaygraderplugins[$component]),
                    'root_dir' => $plugininfo->rootdir ?? '',
                    'settings_url' => '',
                    'docs_url' => '',
                    'description' => '',
                    'icon' => 'fa-puzzle-piece',
                    'color' => 'gray',
                ];

                if ($info['is_essaygrader']) {
                    $eginfo = self::$essaygraderplugins[$component];
                    $info['name'] = $eginfo['name'];
                    $info['type_name'] = $eginfo['type'];
                    $info['docs_url'] = $eginfo['docs_url'];
                    $info['description'] = $eginfo['description'];
                    $info['icon'] = $eginfo['icon'];
                    $info['color'] = $eginfo['color'];
                    $info['settings_url'] = $CFG->wwwroot . $eginfo['settings_path'];
                } else {
                    $info['settings_url'] = self::get_plugin_settings_url($type, $name);
                }

                $installed[] = $info;
            }
        }

        usort($installed, function ($a, $b) {
            if ($a['is_essaygrader'] !== $b['is_essaygrader']) {
                return $b['is_essaygrader'] - $a['is_essaygrader'];
            }
            return strcmp($a['name'], $b['name']);
        });

        return $installed;
    }

    /**
     * Get essaygrader plugins.
     *
     * @return array
     */
    public static function get_essaygrader_plugins(): array {
        $installed = self::get_installed_plugins();
        return array_filter($installed, fn($p) => $p['is_essaygrader']);
    }

    /**
     * Get thirdparty plugins.
     *
     * @return array
     */
    public static function get_thirdparty_plugins(): array {
        $installed = self::get_installed_plugins();
        return array_filter($installed, fn($p) => !$p['is_essaygrader']);
    }

    /**
     * Get plugin type name.
     *
     * @param string $type
     * @return string
     */
    private static function get_plugin_type_name(string $type): string {
        $types = [
            'mod' => 'Activity Module',
            'block' => 'Block Plugin',
            'local' => 'Local Plugin',
            'auth' => 'Authentication',
            'enrol' => 'Enrolment',
            'format' => 'Course Format',
            'theme' => 'Theme',
            'report' => 'Report',
            'quiz' => 'Quiz Plugin',
            'quizaccess' => 'Quiz Access Rule',
            'availability' => 'Availability Condition',
            'tool' => 'Admin Tool',
            'atto' => 'Atto Editor',
            'tiny' => 'TinyMCE Editor',
            'filter' => 'Text Filter',
            'repository' => 'Repository',
            'qtype' => 'Question Type',
            'qbehaviour' => 'Question Behaviour',
            'gradeexport' => 'Grade Export',
            'gradereport' => 'Grade Report',
        ];

        return $types[$type] ?? ucfirst($type);
    }

    /**
     * Get plugin settings url.
     *
     * @param string $type
     * @param string $name
     * @return string
     */
    private static function get_plugin_settings_url(string $type, string $name): string {
        global $CFG;

        $paths = [
            'mod' => '/mod/' . $name . '/settings.php',
            'block' => '/blocks/' . $name . '/settings.php',
            'local' => '/local/' . $name . '/settings.php',
            'auth' => '/auth/' . $name . '/settings.php',
            'enrol' => '/enrol/' . $name . '/settings.php',
            'theme' => '/admin/settings.php?section=themesetting' . $name,
            'report' => '/report/' . $name . '/',
            'tool' => '/admin/tool/' . $name . '/',
        ];

        if (isset($paths[$type])) {
            return $CFG->wwwroot . $paths[$type];
        }

        return $CFG->wwwroot . '/admin/settings.php?section=' . $type . '_' . $name;
    }

    /**
     * Get plugin info for ai.
     *
     * @param string $component
     * @return array|null
     */
    public static function get_plugin_info_for_ai(string $component): ?array {
        $installed = self::get_installed_plugins();

        foreach ($installed as $plugin) {
            if ($plugin['component'] === $component) {
                return $plugin;
            }
        }

        return null;
    }
}
