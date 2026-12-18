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
 * Language strings for LMS Labs Help Assistant.
 *
 * @package    local_lmslabshelp
 * @copyright  2025 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['ai_response'] = 'AI answer';
$string['answer_language'] = 'Answer language';
$string['apiheading'] = 'LMS Labs Connection';
$string['apiheading_desc'] = 'LMS Labs Help Assistant answers questions with LMS Labs AI. Enter the Site ID and API key from your LMS Labs account. See the <a href="https://lms-labs.com/docs/ai-support" target="_blank" rel="noopener">documentation</a> for how to set it up.';
$string['apikey'] = 'API Key';
$string['apikey_desc'] = 'The API key from your LMS Labs account.';
$string['ask_button'] = 'Ask AI';
$string['ask_desc'] = 'Ask any question about Moodle. You get step-by-step instructions with links to your site.';
$string['ask_heading'] = 'Ask AI for help';
$string['card_api_1'] = 'The Site ID and API key connect this site to LMS Labs AI. An administrator enters them once in Site administration > Plugins > Local plugins > LMS Labs Help Assistant, or in LMS Labs Central Config.';
$string['card_api_2'] = 'If you are not an administrator, ask yours to set this up.';
$string['card_api_title'] = 'LMS Labs connection';
$string['card_credits_1'] = 'Each AI question uses one of the site\'s LMS Labs credits. Other LMS Labs AI plugins use credits too, for example to grade an essay or create content.';
$string['card_credits_2'] = 'Site managers can see the balance on this page. Administrators can limit how many questions each person asks per day.';
$string['card_credits_title'] = 'Credits';
$string['card_install_1'] = 'Go to Site administration > Plugins > Install plugins.';
$string['card_install_2'] = 'Choose the plugin from the Moodle plugins directory, or upload its ZIP file, and follow the steps.';
$string['card_install_3'] = 'Open the plugin\'s settings and enter your LMS Labs Site ID and API key.';
$string['card_install_title'] = 'Installing LMS Labs plugins';
$string['centralconfig_fallback'] = 'Used only when Central Config has no value.';
$string['centralconfig_installed'] = 'LMS Labs Central Config is installed, so the Site ID and API key set there are used. <a href="{$a}">Open Central Config</a>';
$string['configure'] = 'Configure';
$string['credit_per_question'] = '1 credit per question';
$string['credits_available'] = 'Available credits';
$string['credits_unavailable'] = 'Could not read the credit balance.';
$string['credits_used'] = '$0.10 charged';
$string['daily'] = 'Daily';
$string['daily_limit_info'] = 'Up to {$a} questions per person per day';
$string['daily_limit_reached'] = 'You have asked {$a} questions in the last 24 hours, which is this site\'s limit. Please try again later.';
$string['dailylimit'] = 'Questions per person per day';
$string['dailylimit_desc'] = 'The most AI questions one person can ask in 24 hours. Each question uses one of the site\'s credits. Enter 0 for no limit.';
$string['documentation'] = 'Documentation';
$string['footer_version'] = 'LMS Labs Help Assistant {$a}';
$string['getting_started'] = 'Getting started';
$string['goto_backup'] = 'Go to Backup';
$string['goto_badge'] = 'Go to Badges';
$string['goto_calendar'] = 'Go to Calendar';
$string['goto_categor'] = 'Go to Categories';
$string['goto_cohort'] = 'Go to Cohorts';
$string['goto_competenc'] = 'Go to Competencies';
$string['goto_course'] = 'Go to Courses';
$string['goto_dashboard'] = 'Go to Dashboard';
$string['goto_enrol'] = 'Go to Enrolments';
$string['goto_file'] = 'Go to Files';
$string['goto_grade'] = 'Go to Grades';
$string['goto_message'] = 'Go to Messages';
$string['goto_notif'] = 'Go to Notifications';
$string['goto_plugin'] = 'Go to Plugins';
$string['goto_preference'] = 'Go to Preferences';
$string['goto_profile'] = 'Go to Profile';
$string['goto_question'] = 'Go to Questions';
$string['goto_report'] = 'Go to Reports';
$string['goto_restore'] = 'Go to Restore';
$string['goto_role'] = 'Go to Roles';
$string['goto_setting'] = 'Go to Settings';
$string['goto_siteadmin'] = 'Go to Site administration';
$string['goto_users'] = 'Go to Users';
$string['installed_plugins'] = 'LMS Labs plugins on this site';
$string['invalid_credentials'] = 'The Site ID or API key was not accepted. Please check the plugin settings.';
$string['invalid_response'] = 'The AI service sent an answer that could not be read. Please try again.';
$string['lang_en_au'] = 'English (Australia)';
$string['lang_en_ca'] = 'English (Canada)';
$string['lang_en_gb'] = 'English (United Kingdom)';
$string['lang_en_ie'] = 'English (Ireland)';
$string['lang_en_nz'] = 'English (New Zealand)';
$string['lang_en_us'] = 'English (United States)';
$string['lang_en_za'] = 'English (South Africa)';
$string['lmslabshelp:manage'] = 'Manage LMS Labs Help Assistant and see the credit balance';
$string['lmslabshelp:regenerate'] = 'Regenerate support content';
$string['lmslabshelp:view'] = 'Ask LMS Labs Help Assistant questions (uses the site\'s credits)';
$string['manual'] = 'Manual only';
$string['mic_denied'] = 'Microphone access was blocked. Please allow it in your browser to speak your question.';
$string['monthly'] = 'Monthly';
$string['moodle_docs_button'] = 'Moodle Docs';
$string['moodle_version'] = 'Your Moodle Version';
$string['network_error'] = 'Could not reach the AI service. Please try again.';
$string['new_features'] = 'New Features';
$string['no_credits'] = 'The site has no LMS Labs credits left. Please tell your site administrator.';
$string['not_configured'] = 'The Site ID and API key are not set up yet.';
$string['open_settings'] = 'Open Settings';
$string['page_intro'] = 'Ask questions about Moodle and get step-by-step answers with links to the right pages on your site.';
$string['permission_denied_text'] = 'Your role on this site does not let you do this. Please ask your administrator.';
$string['permission_required'] = 'Permission required';
$string['plugin'] = 'Plugin';
$string['plugin_not_found'] = 'That plugin is not installed on this site.';
$string['plugin_type'] = 'Type';
$string['plugininfo_about'] = 'About {$a}';
$string['plugininfo_apikey'] = 'Check that the LMS Labs Site ID and API key are entered in the plugin settings.';
$string['plugininfo_directory'] = 'For help, see the plugin\'s page in the Moodle plugins directory.';
$string['plugininfo_docs'] = 'Read the <a href="{$a->docsurl}" target="_blank" rel="noopener">documentation</a> for setup steps.';
$string['plugininfo_heading'] = 'Getting started with {$a}';
$string['plugininfo_settings'] = 'Open the <a href="{$a->settingsurl}">plugin settings</a>.';
$string['plugininfo_type'] = 'Type: {$a}';
$string['plugininfo_version'] = 'Version: {$a}';
$string['pluginname'] = 'LMS Labs Help Assistant';
$string['privacy:metadata:credits'] = 'A log of the credits each user spent on AI help.';
$string['privacy:metadata:credits:credits'] = 'How many credits were used.';
$string['privacy:metadata:credits:moodlepath'] = 'The page the help was for.';
$string['privacy:metadata:credits:taskkey'] = 'The help topic.';
$string['privacy:metadata:credits:timecreated'] = 'When the credits were used.';
$string['privacy:metadata:credits:userid'] = 'The user who asked for help.';
$string['privacy:metadata:lmslabs'] = 'Questions are answered by the LMS Labs AI service (lms-labs.com), which also keeps the site\'s credit balance.';
$string['privacy:metadata:lmslabs:query'] = 'The question the user typed or spoke.';
$string['privacy:metadata:lmslabs:role'] = 'The user\'s role, so the answer fits what they can do.';
$string['privacy:metadata:lmslabs:userid'] = 'The user\'s ID on this site, to record who used the credits.';
$string['question_placeholder'] = 'e.g. How do I create a cohort?';
$string['question_required'] = 'Please type a question.';
$string['question_too_long'] = 'Please keep your question under {$a} characters.';
$string['quick_overview'] = 'Quick overview';
$string['refresh_frequency'] = 'Content Refresh Frequency';
$string['role_admin'] = 'Administrator';
$string['role_guest'] = 'Guest';
$string['role_manager'] = 'Manager';
$string['role_student'] = 'Student';
$string['role_teacher'] = 'Teacher';
$string['role_user'] = 'User';
$string['search_failed'] = 'The question could not be answered. Please try again.';
$string['settings'] = 'Settings';
$string['siteid'] = 'Site ID';
$string['siteid_desc'] = 'The Site ID from your LMS Labs account.';
$string['step_number'] = 'Step {$a}';
$string['task_refresh_content'] = 'Refresh Moodle Support content';
$string['thinking'] = 'Thinking...';
$string['tips'] = 'Tips';
$string['unlimited'] = 'Unlimited';
$string['use_fallback'] = 'Use Fallback Content';
$string['version'] = 'Version';
$string['view_docs'] = 'View documentation';
$string['voice_button'] = 'Speak your question';
$string['weekly'] = 'Weekly';
