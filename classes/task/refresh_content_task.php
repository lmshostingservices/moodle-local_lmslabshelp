<?php
namespace local_moodlesupport\task;

defined('MOODLE_INTERNAL') || die();

class refresh_content_task extends \core\task\scheduled_task {
    
    public function get_name() {
        return get_string('task_refresh_content', 'local_moodlesupport');
    }
    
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
