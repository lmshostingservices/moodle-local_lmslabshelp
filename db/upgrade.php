<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_local_moodlesupport_upgrade($oldversion) {
    if ($oldversion < 2026072300) {
        upgrade_plugin_savepoint(true, 2026072300, 'local', 'moodlesupport');
    }
    return true;
}
