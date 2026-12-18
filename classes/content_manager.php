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
 * local_lmslabshelp file.
 *
 * @package    local_lmslabshelp
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_lmslabshelp;

/**
 * Content manager.
 *
 * @package    local_lmslabshelp
 */
class content_manager {
    /**
     * Get moodle version info.
     *
     * @return array
     */
    public static function get_moodle_version_info(): array {
        global $CFG;

        $release = $CFG->release ?? '4.0';
        $version = $CFG->version ?? 0;

        preg_match('/^(\d+\.\d+)/', $release, $matches);
        $major = $matches[1] ?? '4.0';

        $majornum = floatval($major);

        $docscode = self::get_docs_version_code($majornum);

        return [
            'release' => $release,
            'version' => $version,
            'major' => $major,
            'major_num' => $majornum,
            'is_moodle5' => $majornum >= 5.0,
            'is_moodle45' => $majornum >= 4.5 && $majornum < 5.0,
            'is_moodle4' => $majornum >= 4.0 && $majornum < 4.5,
            'display_name' => 'Moodle ' . $major,
            'docs_code' => $docscode,
            'docs_base' => 'https://docs.moodle.org/' . $docscode . '/en/',
        ];
    }

    /**
     * Moodle Docs address for this site's Moodle version, e.g. https://docs.moodle.org/405/en/.
     *
     * @return string
     */
    public static function get_docs_base_url(): string {
        global $CFG;

        $docsversion = '405';
        if (preg_match('/^(\d+)\.(\d+)/', (string) ($CFG->release ?? ''), $matches)) {
            $docsversion = $matches[1] . '0' . $matches[2];
        }
        return 'https://docs.moodle.org/' . $docsversion . '/en/';
    }

    /**
     * Get docs version code.
     *
     * @param float $majornum
     * @return string
     */
    private static function get_docs_version_code(float $majornum): string {
        if ($majornum >= 5.1) {
            return '501';
        } else if ($majornum >= 5.0) {
            return '500';
        } else if ($majornum >= 4.5) {
            return '405';
        } else if ($majornum >= 4.4) {
            return '404';
        } else if ($majornum >= 4.1) {
            return '401';
        } else {
            return '401';
        }
    }

    /**
     * Get all content.
     *
     * @return array
     */
    public static function get_all_content(): array {
        global $DB;

        $sections = $DB->get_records('local_lmslabshelp_sections', null, 'weight ASC');

        // Auto-seed fallback content on first access if database is empty
        // This ensures standard Moodle help topics are always available.
        if (empty($sections)) {
            self::seed_fallback_content();
            $sections = $DB->get_records('local_lmslabshelp_sections', null, 'weight ASC');
        }

        $result = [];
        foreach ($sections as $section) {
            $tasks = $DB->get_records('local_lmslabshelp_tasks', ['sectionid' => $section->id], 'weight ASC');
            $section->tasks = array_values($tasks);
            $result[] = $section;
        }

        return $result;
    }

    /**
     * Get filtered content.
     *
     * @return array
     */
    public static function get_filtered_content(): array {
        $allcontent = self::get_all_content();
        $systemcontext = \context_system::instance();

        $filtered = [];
        foreach ($allcontent as $section) {
            $filteredtasks = capability_helper::filter_tasks_by_permission($section->tasks, $systemcontext);

            if (!empty($filteredtasks)) {
                $section->tasks = $filteredtasks;
                $filtered[] = $section;
            }
        }

        return $filtered;
    }

    /**
     * Get last generated.
     *
     * @return int|null
     */
    public static function get_last_generated(): ?int {
        global $DB;
        $meta = $DB->get_record('local_lmslabshelp_meta', ['metakey' => 'last_generated']);
        return $meta ? (int)$meta->metavalue : null;
    }

    /**
     * Is using fallback.
     *
     * @return bool
     */
    public static function is_using_fallback(): bool {
        global $DB;
        $meta = $DB->get_record('local_lmslabshelp_meta', ['metakey' => 'content_source']);
        return $meta && $meta->metavalue === 'fallback';
    }

    /**
     * Get stored version.
     *
     * @return string|null
     */
    public static function get_stored_version(): ?string {
        global $DB;
        $meta = $DB->get_record('local_lmslabshelp_meta', ['metakey' => 'moodle_version']);
        return $meta ? $meta->metavalue : null;
    }

    /**
     * Regenerate from ai.
     *
     * @return bool
     */
    public static function regenerate_from_ai(): bool {
        $client = new openai\client();

        if (!$client->is_configured()) {
            return false;
        }

        $content = $client->generate_support_content();

        if (!$content || !isset($content['sections'])) {
            return false;
        }

        self::clear_content();
        self::save_content($content['sections'], 'ai');

        $versioninfo = self::get_moodle_version_info();
        self::set_meta('moodle_version', $versioninfo['major']);

        return true;
    }

    /**
     * Clear content.
     */
    public static function clear_content(): void {
        global $DB;
        $DB->delete_records('local_lmslabshelp_tasks');
        $DB->delete_records('local_lmslabshelp_sections');
    }

    /**
     * Save content.
     *
     * @param array $sections
     * @param string $source
     */
    public static function save_content(array $sections, string $source = 'ai'): void {
        global $DB;

        $now = time();
        $weight = 0;

        foreach ($sections as $section) {
            $sectionrecord = new \stdClass();
            $sectionrecord->sectionkey = $section['sectionkey'];
            $sectionrecord->heading = $section['heading'];
            $sectionrecord->description = $section['description'] ?? '';
            $sectionrecord->icon = $section['icon'] ?? 'folder';
            $sectionrecord->weight = $weight++;
            $sectionrecord->timecreated = $now;
            $sectionrecord->timemodified = $now;

            $sectionid = $DB->insert_record('local_lmslabshelp_sections', $sectionrecord);

            if (!empty($section['tasks'])) {
                $taskweight = 0;
                foreach ($section['tasks'] as $task) {
                    $taskrecord = new \stdClass();
                    $taskrecord->sectionid = $sectionid;
                    $taskrecord->taskkey = $task['taskkey'];
                    $taskrecord->title = $task['title'];
                    $taskrecord->description = $task['description'] ?? '';
                    $taskrecord->moodlepath = $task['moodlepath'];
                    $taskrecord->docsurl = $task['docsurl'] ?? '';
                    $taskrecord->icon = $task['icon'] ?? 'circle-o';
                    $taskrecord->weight = $taskweight++;
                    $taskrecord->timecreated = $now;
                    $taskrecord->timemodified = $now;

                    $DB->insert_record('local_lmslabshelp_tasks', $taskrecord);
                }
            }
        }

        self::set_meta('last_generated', (string)$now);
        self::set_meta('content_source', $source);
    }

    /**
     * Set meta.
     *
     * @param string $key
     * @param string $value
     */
    private static function set_meta(string $key, string $value): void {
        global $DB;

        $existing = $DB->get_record('local_lmslabshelp_meta', ['metakey' => $key]);
        if ($existing) {
            $existing->metavalue = $value;
            $existing->timemodified = time();
            $DB->update_record('local_lmslabshelp_meta', $existing);
        } else {
            $record = new \stdClass();
            $record->metakey = $key;
            $record->metavalue = $value;
            $record->timemodified = time();
            $DB->insert_record('local_lmslabshelp_meta', $record);
        }
    }

    /**
     * Seed fallback content.
     */
    public static function seed_fallback_content(): void {
        $versioninfo = self::get_moodle_version_info();
        $sections = self::get_fallback_content($versioninfo);
        self::save_content($sections, 'fallback');
        self::set_meta('moodle_version', $versioninfo['major']);
    }

    /**
     * Get fallback content.
     *
     * @param array $versioninfo
     * @return array
     */
    private static function get_fallback_content(array $versioninfo = []): array {
        $docsbase = $versioninfo['docs_base'] ?? 'https://docs.moodle.org/405/en/';

        $sections = [];

        $sections[] = self::get_started_section($docsbase);
        $sections[] = self::get_manage_course_section($docsbase);
        $sections[] = self::get_activities_section($docsbase);
        $sections[] = self::get_whats_new_section($docsbase, $versioninfo);
        $sections[] = self::get_manage_site_section($docsbase);
        $sections[] = self::get_moodle_app_section($docsbase);

        return $sections;
    }

    /**
     * Get started section.
     *
     * @param string $docsbase
     * @return array
     */
    private static function get_started_section(string $docsbase): array {
        return [
            'sectionkey' => 'get_started',
            'heading' => 'Get started',
            'description' => 'Quick guides to help you get up and running with Moodle.',
            'icon' => 'rocket',
            'tasks' => [
                [
                    'taskkey' => 'features',
                    'title' => 'Browse features',
                    'description' => 'Explore all the features Moodle has to offer.',
                    'moodlepath' => '/my/',
                    'docsurl' => $docsbase . 'Features',
                    'icon' => 'list',
                ],
                [
                    'taskkey' => 'teacher_guide',
                    'title' => 'Teacher quick guide',
                    'description' => 'Essential guide for teachers to start using Moodle effectively.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Teacher_quick_guide',
                    'icon' => 'graduation-cap',
                ],
                [
                    'taskkey' => 'admin_guide',
                    'title' => 'Admin quick guide',
                    'description' => 'Essential guide for administrators to set up and manage Moodle.',
                    'moodlepath' => '/admin/search.php',
                    'docsurl' => $docsbase . 'Admin_quick_guide',
                    'icon' => 'cogs',
                ],
                [
                    'taskkey' => 'installation_guide',
                    'title' => 'Installation quick guide',
                    'description' => 'Quick reference for installing Moodle on your server.',
                    'moodlepath' => '/admin/index.php',
                    'docsurl' => $docsbase . 'Installation_quick_guide',
                    'icon' => 'download',
                ],
                [
                    'taskkey' => 'student_guide',
                    'title' => 'Student quick guide',
                    'description' => 'Essential guide for students learning how to use Moodle.',
                    'moodlepath' => '/my/',
                    'docsurl' => $docsbase . 'Student_quick_guide',
                    'icon' => 'user',
                ],
                [
                    'taskkey' => 'more_guides',
                    'title' => 'More quick guides',
                    'description' => 'Browse all available quick start guides.',
                    'moodlepath' => '/my/',
                    'docsurl' => $docsbase . 'Category:Quick_guide',
                    'icon' => 'book',
                ],
            ],
        ];
    }

    /**
     * Get manage course section.
     *
     * @param string $docsbase
     * @return array
     */
    private static function get_manage_course_section(string $docsbase): array {
        return [
            'sectionkey' => 'manage_course',
            'heading' => 'Manage your course',
            'description' => 'Set up and manage your course content and students.',
            'icon' => 'book',
            'tasks' => [
                [
                    'taskkey' => 'setup_course',
                    'title' => 'Set up your course',
                    'description' => 'Configure your course homepage, format, and basic settings.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Course_homepage',
                    'icon' => 'sliders',
                ],
                [
                    'taskkey' => 'add_students',
                    'title' => 'Add students',
                    'description' => 'Enrol students into your course using various methods.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Add_students',
                    'icon' => 'user-plus',
                ],
                [
                    'taskkey' => 'track_progress',
                    'title' => 'Track progress',
                    'description' => 'Monitor student progress and completion through your course.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Tracking_progress',
                    'icon' => 'bar-chart',
                ],
                [
                    'taskkey' => 'upload_files',
                    'title' => 'Upload files',
                    'description' => 'Add files, documents, and resources to your course.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Working_with_files',
                    'icon' => 'upload',
                ],
                [
                    'taskkey' => 'more_teachers',
                    'title' => 'More for teachers',
                    'description' => 'Complete guide to managing a Moodle course.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Managing_a_Moodle_course',
                    'icon' => 'book',
                ],
            ],
        ];
    }

    /**
     * Get activities section.
     *
     * @param string $docsbase
     * @return array
     */
    private static function get_activities_section(string $docsbase): array {
        return [
            'sectionkey' => 'add_activities',
            'heading' => 'Add activities',
            'description' => 'Create interactive activities for your students.',
            'icon' => 'puzzle-piece',
            'tasks' => [
                [
                    'taskkey' => 'assignment',
                    'title' => 'Use assignments to assess',
                    'description' => 'Create assignments for students to submit work for grading.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Assignment_activity',
                    'icon' => 'file-text',
                ],
                [
                    'taskkey' => 'forum',
                    'title' => 'Discuss in forums',
                    'description' => 'Set up forums for class discussions and collaboration.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Forum_activity',
                    'icon' => 'comments',
                ],
                [
                    'taskkey' => 'quiz',
                    'title' => 'Test students with a quiz',
                    'description' => 'Create quizzes with various question types for assessment.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Quiz_activity',
                    'icon' => 'question-circle',
                ],
                [
                    'taskkey' => 'workshop',
                    'title' => 'Peer-assess with a workshop',
                    'description' => 'Set up peer assessment activities where students review each other.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Workshop_activity',
                    'icon' => 'users',
                ],
                [
                    'taskkey' => 'lesson',
                    'title' => 'Create interactive lessons',
                    'description' => 'Build branching lessons with conditional content.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Lesson_activity',
                    'icon' => 'map-signs',
                ],
                [
                    'taskkey' => 'choice',
                    'title' => 'Create a choice/poll',
                    'description' => 'Let students vote or make choices from options.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Choice_activity',
                    'icon' => 'check-square',
                ],
                [
                    'taskkey' => 'database',
                    'title' => 'Build a database activity',
                    'description' => 'Create collaborative databases for student entries.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Database_activity',
                    'icon' => 'database',
                ],
                [
                    'taskkey' => 'wiki',
                    'title' => 'Create a wiki',
                    'description' => 'Set up collaborative wikis for group work.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Wiki_activity',
                    'icon' => 'wikipedia-w',
                ],
                [
                    'taskkey' => 'glossary',
                    'title' => 'Build a glossary',
                    'description' => 'Create a glossary of terms for your course.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Glossary_activity',
                    'icon' => 'list-alt',
                ],
                [
                    'taskkey' => 'more_activities',
                    'title' => 'More activities',
                    'description' => 'Browse all available activity types in Moodle.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Activities',
                    'icon' => 'th-large',
                ],
            ],
        ];
    }

    /**
     * Get whats new section.
     *
     * @param string $docsbase
     * @param array $versioninfo
     * @return array
     */
    private static function get_whats_new_section(string $docsbase, array $versioninfo): array {
        $tasks = [
            [
                'taskkey' => 'new_features',
                'title' => 'New features in ' . ($versioninfo['major'] ?? '4.5'),
                'description' => 'Discover what\'s new in this version of Moodle.',
                'moodlepath' => '/admin/index.php',
                'docsurl' => $docsbase . 'New_features',
                'icon' => 'gift',
            ],
            [
                'taskkey' => 'new_teachers',
                'title' => 'New for teachers',
                'description' => 'What\'s new for teachers in this Moodle version.',
                'moodlepath' => '/my/courses.php',
                'docsurl' => $docsbase . 'New_for_teachers',
                'icon' => 'graduation-cap',
            ],
            [
                'taskkey' => 'new_admins',
                'title' => 'New for administrators',
                'description' => 'What\'s new for site administrators in this version.',
                'moodlepath' => '/admin/index.php',
                'docsurl' => $docsbase . 'New_for_administrators',
                'icon' => 'cogs',
            ],
            [
                'taskkey' => 'new_students',
                'title' => 'New for students',
                'description' => 'What\'s new for students in this Moodle version.',
                'moodlepath' => '/my/',
                'docsurl' => $docsbase . 'New_for_students',
                'icon' => 'user',
            ],
        ];

        return [
            'sectionkey' => 'whats_new',
            'heading' => 'What\'s new',
            'description' => 'Discover the latest features in your Moodle version.',
            'icon' => 'star',
            'tasks' => $tasks,
        ];
    }

    /**
     * Get manage site section.
     *
     * @param string $docsbase
     * @return array
     */
    private static function get_manage_site_section(string $docsbase): array {
        return [
            'sectionkey' => 'manage_site',
            'heading' => 'Manage your site',
            'description' => 'Administer your Moodle site settings and configuration.',
            'icon' => 'cog',
            'tasks' => [
                [
                    'taskkey' => 'add_users',
                    'title' => 'Add users',
                    'description' => 'Create and manage user accounts on your site.',
                    'moodlepath' => '/admin/user.php',
                    'docsurl' => $docsbase . 'Add_users',
                    'icon' => 'user-plus',
                ],
                [
                    'taskkey' => 'add_courses',
                    'title' => 'Add courses',
                    'description' => 'Create new courses on your Moodle site.',
                    'moodlepath' => '/course/edit.php',
                    'docsurl' => $docsbase . 'Adding_a_new_course',
                    'icon' => 'plus-circle',
                ],
                [
                    'taskkey' => 'appearance',
                    'title' => 'Change the look and feel',
                    'description' => 'Customise your site theme, branding, and appearance.',
                    'moodlepath' => '/admin/settings.php?section=themesettings',
                    'docsurl' => $docsbase . 'Site_appearance',
                    'icon' => 'paint-brush',
                ],
                [
                    'taskkey' => 'install_plugins',
                    'title' => 'Install plugins',
                    'description' => 'Add new functionality with plugins from the Moodle plugins directory.',
                    'moodlepath' => '/admin/tool/installaddon/index.php',
                    'docsurl' => $docsbase . 'Installing_plugins',
                    'icon' => 'plug',
                ],
                [
                    'taskkey' => 'backup_restore',
                    'title' => 'Backup and restore',
                    'description' => 'Create backups of courses and restore them when needed.',
                    'moodlepath' => '/admin/settings.php?section=backupsettings',
                    'docsurl' => $docsbase . 'Course_backup',
                    'icon' => 'cloud-download',
                ],
                [
                    'taskkey' => 'security',
                    'title' => 'Site security',
                    'description' => 'Configure security settings and policies for your site.',
                    'moodlepath' => '/admin/settings.php?section=sitepolicies',
                    'docsurl' => $docsbase . 'Security',
                    'icon' => 'shield',
                ],
                [
                    'taskkey' => 'more_admins',
                    'title' => 'More for administrators',
                    'description' => 'Complete guide to managing a Moodle site.',
                    'moodlepath' => '/admin/index.php',
                    'docsurl' => $docsbase . 'Managing_a_Moodle_site',
                    'icon' => 'book',
                ],
            ],
        ];
    }

    /**
     * Get moodle app section.
     *
     * @param string $docsbase
     * @return array
     */
    private static function get_moodle_app_section(string $docsbase): array {
        return [
            'sectionkey' => 'moodle_app',
            'heading' => 'Moodle app',
            'description' => 'Learn about the Moodle mobile app for students and teachers.',
            'icon' => 'mobile',
            'tasks' => [
                [
                    'taskkey' => 'app_features',
                    'title' => 'View app features',
                    'description' => 'Explore the features available in the Moodle mobile app.',
                    'moodlepath' => '/my/',
                    'docsurl' => $docsbase . 'Moodle_app_features',
                    'icon' => 'list',
                ],
                [
                    'taskkey' => 'app_notifications',
                    'title' => 'Keep up-to-date with notifications',
                    'description' => 'Configure push notifications for the Moodle app.',
                    'moodlepath' => '/message/notificationpreferences.php',
                    'docsurl' => $docsbase . 'Moodle_app_notifications',
                    'icon' => 'bell',
                ],
                [
                    'taskkey' => 'mobile_courses',
                    'title' => 'Create mobile-friendly courses',
                    'description' => 'Design courses that work well on mobile devices.',
                    'moodlepath' => '/my/courses.php',
                    'docsurl' => $docsbase . 'Creating_Moodle-app-friendly_courses',
                    'icon' => 'tablet',
                ],
                [
                    'taskkey' => 'app_additional',
                    'title' => 'Add more app features',
                    'description' => 'Enable additional features for the Moodle app.',
                    'moodlepath' => '/admin/settings.php?section=mobilesettings',
                    'docsurl' => $docsbase . 'Moodle_app_additional_features',
                    'icon' => 'plus',
                ],
                [
                    'taskkey' => 'more_app',
                    'title' => 'More about the Moodle app',
                    'description' => 'Complete guide to the Moodle mobile app.',
                    'moodlepath' => '/my/',
                    'docsurl' => $docsbase . 'Moodle_app',
                    'icon' => 'book',
                ],
            ],
        ];
    }
}
