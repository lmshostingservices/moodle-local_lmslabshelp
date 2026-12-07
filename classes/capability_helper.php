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
 * Capability helper.
 *
 * @package    local_moodlesupport
 */
class capability_helper {
    /**
     * Get user role type.
     *
     * @return string
     */
    public static function get_user_role_type(): string {
        global $USER;

        $systemcontext = \context_system::instance();

        if (is_siteadmin($USER->id)) {
            return 'admin';
        }

        if (has_capability('moodle/course:create', $systemcontext)) {
            return 'manager';
        }

        $courses = enrol_get_users_courses($USER->id, true);
        foreach ($courses as $course) {
            $coursecontext = \context_course::instance($course->id);
            if (has_capability('moodle/course:update', $coursecontext)) {
                return 'teacher';
            }
            if (has_capability('mod/assign:grade', $coursecontext)) {
                return 'teacher';
            }
        }

        if (!empty($courses)) {
            return 'student';
        }

        return 'guest';
    }

    /**
     * Get task capability map.
     *
     * @return array
     */
    public static function get_task_capability_map(): array {
        return [
            // Admin-only tasks (site config).
            'admin_guide' => 'moodle/site:config',
            'installation_guide' => 'moodle/site:config',
            'add_users' => 'moodle/user:create',
            'add_courses' => 'moodle/course:create',
            'appearance' => 'moodle/site:config',
            'install_plugins' => 'moodle/site:config',
            'backup_restore' => 'moodle/site:config',
            'security' => 'moodle/site:config',
            'more_admins' => 'moodle/site:config',
            'new_admins' => 'moodle/site:config',
            'create_course' => 'moodle/course:create',
            'manage_courses' => 'moodle/category:manage',
            'course_defaults' => 'moodle/site:config',
            'upload_courses' => 'moodle/course:create',
            'add_user' => 'moodle/user:create',
            'upload_users' => 'moodle/user:create',
            'user_profile_fields' => 'moodle/site:config',
            'create_cohort' => 'moodle/cohort:manage',
            'upload_cohort' => 'moodle/cohort:manage',
            'cohort_sync' => 'moodle/cohort:manage',
            'define_roles' => 'moodle/role:manage',
            'assign_roles' => 'moodle/role:assign',
            'themes' => 'moodle/site:config',
            'navigation' => 'moodle/site:config',
            'site_policies' => 'moodle/site:config',
            'auth_settings' => 'moodle/site:config',
            'plugins_overview' => 'moodle/site:config',
            'install_plugin' => 'moodle/site:config',
            'backup_settings' => 'moodle/site:config',
            'automated_backup' => 'moodle/site:config',
            'ai_settings' => 'moodle/site:config',
            'ai_text_generation' => 'moodle/site:config',
            'ai_image_generation' => 'moodle/site:config',
            'mobile_admin' => 'moodle/site:config',

            // Teacher/Manager tasks (course management).
            'teacher_guide' => 'moodle/course:update',
            'setup_course' => 'moodle/course:update',
            'add_students' => 'enrol/manual:enrol',
            'track_progress' => 'moodle/course:viewparticipants',
            'upload_files' => 'moodle/course:managefiles',
            'more_teachers' => 'moodle/course:update',
            'new_teachers' => 'moodle/course:update',
            'assignment' => 'mod/assign:addinstance',
            'forum' => 'mod/forum:addinstance',
            'quiz' => 'mod/quiz:addinstance',
            'workshop' => 'mod/workshop:addinstance',
            'lesson' => 'mod/lesson:addinstance',
            'choice' => 'mod/choice:addinstance',
            'database' => 'mod/data:addinstance',
            'wiki' => 'mod/wiki:addinstance',
            'glossary' => 'mod/glossary:addinstance',
            'more_activities' => 'moodle/course:manageactivities',
            'manual_enrol' => 'enrol/manual:enrol',
            'self_enrolment' => 'enrol/self:config',
            'cohort_enrol' => 'moodle/cohort:manage',
            'guest_access' => 'enrol/guest:config',
            'gradebook_setup' => 'moodle/grade:manage',
            'grade_letters' => 'moodle/grade:manage',
            'grade_scales' => 'moodle/grade:manage',
            'view_logs' => 'report/log:view',
            'completion_report' => 'report/completion:view',
            'activity_report' => 'report/outline:view',
            'add_quiz' => 'mod/quiz:addinstance',
            'add_assignment' => 'mod/assign:addinstance',
            'add_forum' => 'mod/forum:addinstance',
            'add_resource' => 'mod/resource:addinstance',
            'course_backup' => 'moodle/backup:backupcourse',
            'restore_course' => 'moodle/restore:restorecourse',
            'edit_course' => 'moodle/course:update',
            'add_activity' => 'moodle/course:manageactivities',
            'grade_students' => 'mod/assign:grade',
            'view_reports' => 'moodle/course:viewparticipants',
            'mobile_courses' => 'moodle/course:update',

            // Anyone can view these (null = no capability check).
            'features' => null,
            'student_guide' => null,
            'new_students' => null,
            'new_features' => null,
            'more_guides' => null,
            'app_features' => null,
            'app_notifications' => null,
            'browse_users' => null,
            'view_course' => null,
            'submit_assignment' => null,
            'take_quiz' => null,
            'view_grades' => null,
            'update_profile' => null,
            'view_calendar' => null,
            'forum_post' => null,
            'message_users' => null,
        ];
    }

    /**
     * Can user do task.
     *
     * @param string $taskkey
     * @param \context|null $context
     * @return bool
     */
    public static function can_user_do_task(string $taskkey, ?\context $context = null): bool {
        global $USER;

        $capmap = self::get_task_capability_map();

        // If task is not in the map, deny by default (strict filtering).
        if (!isset($capmap[$taskkey])) {
            return false;
        }

        $capability = $capmap[$taskkey];

        // Null means anyone can access this task.
        if ($capability === null) {
            return true;
        }

        if ($context === null) {
            $context = \context_system::instance();
        }

        // For course-level capabilities, check if user has it in ANY enrolled course.
        $courselevelcaps = [
            'moodle/course:update', 'moodle/course:manageactivities', 'moodle/course:managefiles',
            'moodle/course:viewparticipants', 'enrol/manual:enrol', 'mod/assign:grade',
            'mod/assign:addinstance', 'mod/quiz:addinstance', 'mod/forum:addinstance',
            'mod/workshop:addinstance', 'mod/lesson:addinstance', 'mod/choice:addinstance',
            'mod/data:addinstance', 'mod/wiki:addinstance', 'mod/glossary:addinstance',
            'mod/resource:addinstance', 'moodle/grade:manage', 'report/log:view',
            'report/completion:view', 'report/outline:view', 'moodle/backup:backupcourse',
            'moodle/restore:restorecourse',
        ];

        // First check system context.
        if (has_capability($capability, $context)) {
            return true;
        }

        // For course-level capabilities, check enrolled courses.
        if (in_array($capability, $courselevelcaps)) {
            $courses = enrol_get_users_courses($USER->id, true);
            foreach ($courses as $course) {
                $coursecontext = \context_course::instance($course->id);
                if (has_capability($capability, $coursecontext)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Filter tasks by permission.
     *
     * @param array $tasks
     * @param \context|null $context
     * @return array
     */
    public static function filter_tasks_by_permission(array $tasks, ?\context $context = null): array {
        $filtered = [];

        foreach ($tasks as $task) {
            $taskkey = is_object($task) ? $task->taskkey : ($task['taskkey'] ?? '');
            if (self::can_user_do_task($taskkey, $context)) {
                $filtered[] = $task;
            }
        }

        return $filtered;
    }

    /**
     * Get role display name.
     *
     * @param string $roletype
     * @return string
     */
    public static function get_role_display_name(string $roletype): string {
        $names = [
            'admin' => 'Site Administrator',
            'manager' => 'Manager',
            'teacher' => 'Teacher',
            'student' => 'Student',
            'guest' => 'Guest',
        ];
        return $names[$roletype] ?? 'User';
    }
}
