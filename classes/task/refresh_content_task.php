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

namespace local_moodlesupport\task;

/**
 * Refresh content task.
 *
 * @package    local_moodlesupport
 */
class refresh_content_task extends \core\task\scheduled_task {
    /**
     * Get name.
     */
    public function get_name() {
        return get_string('task_refresh_content', 'local_moodlesupport');
    }

    /**
     * Execute.
     */
    public function execute() {
        $frequency = get_config('local_moodlesupport', 'refresh_frequency');

        if ($frequency === 'manual') {
            mtrace('Moodle Support: Content refresh set to manual, skipping.');
            return;
        }

        $lastgenerated = \local_moodlesupport\content_manager::get_last_generated();

        if ($lastgenerated) {
            $dayselapsed = (time() - $lastgenerated) / DAYSECS;

            $shouldrefresh = false;
            switch ($frequency) {
                case 'daily':
                    $shouldrefresh = $dayselapsed >= 1;
                    break;
                case 'weekly':
                    $shouldrefresh = $dayselapsed >= 7;
                    break;
                case 'monthly':
                    $shouldrefresh = $dayselapsed >= 30;
                    break;
            }

            if (!$shouldrefresh) {
                mtrace('Moodle Support: Content is still fresh, skipping refresh.');
                return;
            }
        }

        mtrace('Moodle Support: Refreshing content from AI...');

        $success = \local_moodlesupport\content_manager::regenerate_from_ai();

        if ($success) {
            mtrace('Moodle Support: Content refreshed successfully.');
        } else {
            mtrace('Moodle Support: Failed to refresh content. API may be unavailable.');

            if (get_config('local_moodlesupport', 'use_fallback')) {
                if (!\local_moodlesupport\content_manager::get_last_generated()) {
                    mtrace('Moodle Support: Seeding fallback content.');
                    \local_moodlesupport\content_manager::seed_fallback_content();
                }
            }
        }
    }
}
