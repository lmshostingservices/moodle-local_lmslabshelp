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
 * Language strings for AI Moodle Support.
 *
 * @package    local_moodlesupport
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'AI Moodle Support';
$string['moodlesupport:view'] = 'View AI Moodle Support';
$string['moodlesupport:manage'] = 'Manage AI Moodle Support';
$string['moodlesupport:regenerate'] = 'Regenerate support content';

// Admin menu and settings.
$string['settings'] = 'Settings';
$string['support_dashboard'] = 'Support Dashboard';

// API Settings.
$string['apiheading'] = 'Essay Grader AI Connection';
$string['apiheading_desc'] = 'Connect to lms-labs.com to enable AI-powered Moodle support. Purchase credits at <a href="https://lms-labs.com/pricing" target="_blank">lms-labs.com</a>.';
$string['siteid'] = 'Site ID';
$string['siteid_desc'] = 'Your Moodle site domain (e.g., moodle.yourschool.edu.au). This is used to identify your site for credit tracking.';
$string['apikey'] = 'API Key';
$string['apikey_desc'] = 'Your API key from lms-labs.com. Your key is emailed to you after purchasing credits.';
$string['not_configured'] = 'Plugin not configured. Please enter your Site ID and API Key in the plugin settings.';

// Content settings.
$string['content_heading'] = 'Content Settings';
$string['content_heading_desc'] = 'Configure how AI support content is generated and refreshed.';
$string['refresh_frequency'] = 'Content Refresh Frequency';
$string['refresh_frequency_desc'] = 'How often to automatically refresh support content. This uses credits when refreshing.';
$string['daily'] = 'Daily';
$string['weekly'] = 'Weekly';
$string['monthly'] = 'Monthly';
$string['manual'] = 'Manual only';

$string['use_fallback'] = 'Use Fallback Content';
$string['use_fallback_desc'] = 'If enabled, built-in support content will be displayed when AI generation is unavailable or when credits are exhausted.';

// Page strings.
$string['pagetitle'] = 'AI Moodle Support';
$string['pagesubtitle'] = 'AI-powered help for students, teachers, and administrators';

// Credit system.
$string['credit_cost'] = '$0.10 per click';
$string['credits_used'] = '$0.10 charged';
$string['no_credits'] = 'Insufficient credits. Please purchase more credits at lms-labs.com.';
$string['credit_consumed'] = '$0.10 charged for accessing this feature';
$string['credits_available'] = 'Credits available';
$string['credit_cost_info'] = '$0.10 per support link';
$string['purchase_credits'] = 'Purchase Credits';

// Version info.
$string['docs_version'] = 'Docs version';
$string['official_docs'] = 'Official Moodle Docs';

// Section names.
$string['section_courses'] = 'Courses';
$string['section_users'] = 'Users';
$string['section_enrolments'] = 'Enrolment Methods';
$string['section_cohorts'] = 'Cohorts';
$string['section_grades'] = 'Grades';
$string['section_reports'] = 'Reports';
$string['section_backup'] = 'Backup & Restore';
$string['section_roles'] = 'Roles & Permissions';
$string['section_activities'] = 'Activities & Resources';
$string['section_appearance'] = 'Appearance';
$string['section_security'] = 'Security';
$string['section_plugins'] = 'Plugins';

// Regenerate.
$string['regenerate'] = 'Regenerate Content';
$string['regenerate_confirm'] = 'Are you sure you want to regenerate all support content? This will use credits from your lms-labs.com account.';
$string['regenerating'] = 'Regenerating content...';
$string['regenerate_success'] = 'Support content has been successfully regenerated.';
$string['regenerate_error'] = 'An error occurred while regenerating content. Please check your Site ID and API Key in the settings.';

// Status.
$string['lastgenerated'] = 'Content last updated: {$a}';
$string['never_generated'] = 'Content has not been generated yet.';
$string['using_fallback'] = 'Displaying built-in support content.';

// Navigation.
$string['jumpto'] = 'Jump to section';
$string['gotofeature'] = 'Open this feature';
$string['learnmore'] = 'Learn more in Moodle Docs';

// Task.
$string['task_refresh_content'] = 'Refresh Moodle Support content';

// Privacy.
$string['privacy:metadata'] = 'The Moodle Support plugin does not store any personal data.';

// Version detection.
$string['moodle_version'] = 'Your Moodle Version';
$string['moodle_version_detected'] = 'Detected: {$a}';
$string['content_for_version'] = 'Content optimised for {$a}';
$string['version_mismatch'] = 'Content was generated for a different Moodle version. Click Regenerate to update.';
$string['moodle5_badge'] = 'Moodle 5';
$string['moodle45_badge'] = 'Moodle 4.5';
$string['new_features'] = 'New Features';
$string['ai_powered'] = 'AI Powered';

// Roles.
$string['role_admin'] = 'Site Administrator';
$string['role_manager'] = 'Manager';
$string['role_teacher'] = 'Teacher';
$string['role_student'] = 'Student';
$string['role_guest'] = 'Guest';
$string['showing_for_role'] = 'Showing tasks for: {$a}';
$string['filtered_by_permissions'] = 'Only showing tasks you have permission to do';

// Plugins section.
$string['plugins_section_title'] = 'Installed Plugins';
$string['plugins_section_desc'] = 'Non-core plugins installed on your Moodle site';
$string['essaygrader_plugins'] = 'Essay Grader AI Plugins';
$string['thirdparty_plugins'] = 'Third-Party Plugins';
$string['plugin_version'] = 'Version';
$string['plugin_type'] = 'Type';
$string['view_docs'] = 'View Documentation';
$string['open_settings'] = 'Open Settings';
$string['get_ai_help'] = 'Get AI Help';
$string['no_plugins_found'] = 'No additional plugins installed';
$string['loading_plugin_info'] = 'Loading plugin information...';

// CB Plugins section.
$string['cbplugins_title'] = 'CB Plugins';
$string['cbplugins_desc'] = 'Premium Moodle plugins from cbplugins.com - interactive content, quiz question types, and admin tools.';
$string['cbplugins_installed'] = 'Installed CB Plugins';
$string['cbplugins_available'] = 'Available Plugins';
$string['cbplugins_browse'] = 'Browse All CB Plugins';
$string['view_product'] = 'View Product';

// AI Search feature.
$string['search_placeholder'] = 'Ask any Moodle question...';
$string['search_button'] = 'Search';
$string['search_title'] = 'AI Help Search';
$string['search_desc'] = 'Ask any question about Moodle and get step-by-step instructions with direct links to your site.';
$string['search_loading'] = 'Searching...';
$string['search_error'] = 'Unable to complete search. Please try again.';
$string['search_no_credits'] = 'Insufficient credits. Please purchase more credits to use AI search.';

// Quick links.
$string['quicklinks'] = 'Quick Links';
$string['grader_activity_report'] = 'AI Essay Grader Activity Report';
$string['grader_report_desc'] = 'Track grader approval statistics, export reports, and schedule automated email summaries.';
$string['view_report_now'] = 'View Activity Report';
$string['quick_access'] = 'Quick Access';
$string['grader_settings'] = 'AI Essay Grader Settings';
$string['grader_settings_desc'] = 'Configure Site ID, API key, and grading preferences.';
$string['dashboard_block'] = 'Dashboard Block';
$string['dashboard_block_desc'] = 'See ungraded essays at a glance on your dashboard.';
$string['configure'] = 'Configure';
