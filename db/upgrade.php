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
 * Upgrade script for AI Moodle Support.
 *
 * @package    local_moodlesupport
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

function xmldb_local_moodlesupport_upgrade($oldversion) {
    global $DB;
    
    // Force reseed content on upgrade to ensure icons are populated
    if ($oldversion < 2025120913) {
        // Clear existing content and reseed with updated fallback content
        require_once(__DIR__ . '/../classes/content_manager.php');
        
        // Check if we have any content
        $sectioncount = $DB->count_records('local_moodlesupport_sections');
        
        // If no content or upgrading from old version, reseed
        if ($sectioncount == 0) {
            \local_moodlesupport\content_manager::seed_fallback_content();
        } else {
            // Check if tasks have icons - if not, reseed
            $taskswithouticons = $DB->count_records_sql(
                "SELECT COUNT(*) FROM {local_moodlesupport_tasks} WHERE icon IS NULL OR icon = ''"
            );
            
            if ($taskswithouticons > 0) {
                // Clear and reseed to get icons
                \local_moodlesupport\content_manager::clear_content();
                \local_moodlesupport\content_manager::seed_fallback_content();
            }
        }
        
        upgrade_plugin_savepoint(true, 2025120913, 'local', 'moodlesupport');
    }

    // v1.66.1: SYNC FIX — version.php was bumped to 202603020501 through several releases
    //   without a corresponding upgrade.php savepoint being added. Added retroactively
    //   to bring the DB version in sync with version.php. No DB schema changes.
    if ($oldversion < 202603020501) {
        upgrade_plugin_savepoint(true, 202603020501, 'local', 'moodlesupport');
    }

    // v1.66.2: FORMAT FIX — numeric version corrected from 12-digit (202603020501) to
    //   13-digit YYYYMMDD00XXX format (2026041000167). No DB schema changes.
    if ($oldversion < 2026041000167) {
        upgrade_plugin_savepoint(true, 2026041000167, 'local', 'moodlesupport');
    }

    // v1.66.3: ZIP FIX — Rebuilt ZIP with correct local_moodlesupport/ wrapper folder.
    //   Previous ZIP was missing the wrapping directory causing Moodle to reject
    //   the install with "version.php not found after extraction". No code changes.
    //   No DB schema changes. version.php → 2026041100168.
    if ($oldversion < 2026041100168) {
        upgrade_plugin_savepoint(true, 2026041100168, 'local', 'moodlesupport');
    }

    // v1.66.5: FIX-CURL-BATCH — All raw curl_init() calls in external service files replaced
    //   with Moodle \curl wrapper + write_close() before HTTP calls. No DB schema changes.
    if ($oldversion < 2026051200170) {
        upgrade_plugin_savepoint(true, 2026051200170, 'local', 'moodlesupport');
    }

    // v1.66.6: FIX-SEARCH: Catch \Throwable instead of \Exception in ajax.php so PHP 7+
    //   Error types are caught and returned as JSON. Inline Moodle version detection from
    //   $CFG->release. CURLOPT_HTTPHEADER via setopt() for reliable JSON Content-Type.
    //   Guard json_encode() failure. No DB schema changes.
    if ($oldversion < 2026060500171) {
        upgrade_plugin_savepoint(true, 2026060500171, 'local', 'moodlesupport');
    }

    // v1.66.7: FIX-CURL-CLASS — Added require_once($CFG->libdir.'/filelib.php') to
    //   classes/external/ai_search.php and classes/openai/client.php so Moodle \curl
    //   class is always available. Fixes "Class curl not found" on AI Support Ask AI block.
    //   No DB schema changes.
    if ($oldversion < 2026060500172) {
        upgrade_plugin_savepoint(true, 2026060500172, 'local', 'moodlesupport');
    }

    if ($oldversion < 2026072300214) {
        // FIX-API-DOMAIN: Updated all API endpoint URLs from lms-labs.com to lms-labs.com.
        // lms-labs.com has no DNS resolution from Moodle server side; lms-labs.com is the
        // correct working domain. All ajax.php, api_client, unlock_verifier, lib.php calls updated.
        if (function_exists('opcache_invalidate')) {
            $_pluginDir = realpath(__DIR__ . '/..');
            foreach (['version.php', 'db/upgrade.php'] as $_f) {
                $_full = $_pluginDir . '/' . $_f;
                if (file_exists($_full)) {
                    opcache_invalidate($_full, true);
                }
            }
        } elseif (function_exists('opcache_reset')) {
            opcache_reset();
        }
        upgrade_plugin_savepoint(true, 2026072300214, 'local', 'moodlesupport');
    }

    if ($oldversion < 2026072300215) {
        // FIX-API-DOMAIN: Reverted API endpoint to lms-labs.com (correct domain).
        // lms-labs.com was the original single-plugin domain; lms-labs.com is correct.
        if (function_exists('opcache_invalidate')) {
            $_pluginDir = realpath(__DIR__ . '/..');
            foreach (['version.php', 'db/upgrade.php'] as $_f) {
                $_full = $_pluginDir . '/' . $_f;
                if (file_exists($_full)) { opcache_invalidate($_full, true); }
            }
        } elseif (function_exists('opcache_reset')) { opcache_reset(); }
        upgrade_plugin_savepoint(true, 2026072300215, 'local', 'moodlesupport');
    }

    if ($oldversion < 2026072300216) {
        // FIX-DOMAIN: CSS/template references updated from old brand to lms-labs.com.
        if (function_exists('opcache_invalidate')) {
            $_pluginDir = realpath(__DIR__ . '/..');
            foreach (['version.php', 'db/upgrade.php'] as $_f) {
                $_full = $_pluginDir . '/' . $_f;
                if (file_exists($_full)) { opcache_invalidate($_full, true); }
            }
        } elseif (function_exists('opcache_reset')) { opcache_reset(); }
        upgrade_plugin_savepoint(true, 2026072300216, 'local', 'moodlesupport');
    }

    if ($oldversion < 2026072300217) {
        // Domain update: lms-labs.com → lms-labs.com
        if (function_exists('opcache_invalidate')) {
            $_pluginDir = realpath(__DIR__ . '/..');
            foreach (['version.php', 'lib.php', 'db/upgrade.php'] as $_f) {
                $_full = $_pluginDir . '/' . $_f;
                if (file_exists($_full)) { opcache_invalidate($_full, true); }
            }
        } elseif (function_exists('opcache_reset')) { opcache_reset(); }
        upgrade_plugin_savepoint(true, 2026072300217, 'local', 'moodlesupport');
    }

    if ($oldversion < 2026072300218) {
        // CSS/template domain update: lms-labs.com → lms-labs.com
        if (function_exists('opcache_invalidate')) {
            $_pluginDir = realpath(__DIR__ . '/..');
            foreach (['version.php', 'db/upgrade.php'] as $_f) {
                if (file_exists($_pluginDir . '/' . $_f)) opcache_invalidate($_pluginDir . '/' . $_f, true);
            }
        } elseif (function_exists('opcache_reset')) { opcache_reset(); }
        upgrade_plugin_savepoint(true, 2026072300218, 'local', 'moodlesupport');
    }

    return true;
}