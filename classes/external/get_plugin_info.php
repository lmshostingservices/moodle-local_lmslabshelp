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

namespace local_lmslabshelp\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_lmslabshelp\local\access;
use local_lmslabshelp\plugin_detector;

/**
 * Get plugin info.
 *
 * @package    local_lmslabshelp
 */
class get_plugin_info extends external_api {
    /**
     * Execute parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'component' => new external_value(PARAM_COMPONENT, 'Plugin component name'),
        ]);
    }

    /**
     * Execute.
     *
     * @param string $component
     * @return array
     */
    public static function execute(string $component): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'component' => $component,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        access::require_use();

        $plugin = plugin_detector::get_plugin_info_for_ai($params['component']);

        if (!$plugin) {
            return [
                'success' => false,
                'message' => get_string('plugin_not_found', 'local_lmslabshelp'),
                'plugin_name' => '',
                'plugin_type' => '',
                'version' => '',
                'description' => '',
                'settings_url' => '',
                'docs_url' => '',
                'is_essaygrader' => false,
                'instructions' => '',
            ];
        }

        $instructions = '';

        if ($plugin['is_essaygrader']) {
            $instructions = self::get_essaygrader_instructions($plugin);
        } else {
            $apikey = get_config('local_lmslabshelp', 'essaygrader_api_key');
            $siteurl = $CFG->wwwroot;

            if ($apikey) {
                $instructions = self::fetch_ai_instructions($plugin, $apikey, $siteurl);
            } else {
                $instructions = self::get_fallback_instructions($plugin);
            }
        }

        return [
            'success' => true,
            'message' => '',
            'plugin_name' => $plugin['name'],
            'plugin_type' => $plugin['type_name'],
            'version' => $plugin['version'],
            'description' => $plugin['description'],
            'settings_url' => $plugin['settings_url'],
            'docs_url' => $plugin['docs_url'],
            'is_essaygrader' => $plugin['is_essaygrader'],
            'instructions' => $instructions,
        ];
    }

    /**
     * Execute returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether the request succeeded'),
            'message' => new external_value(PARAM_TEXT, 'Status message'),
            'plugin_name' => new external_value(PARAM_TEXT, 'Plugin display name'),
            'plugin_type' => new external_value(PARAM_TEXT, 'Plugin type'),
            'version' => new external_value(PARAM_TEXT, 'Plugin version'),
            'description' => new external_value(PARAM_TEXT, 'Plugin description'),
            'settings_url' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW web service return description, not input.
                'Settings page URL'
            ),
            'docs_url' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW web service return description, not input.
                'Documentation URL'
            ),
            'is_essaygrader' => new external_value(PARAM_BOOL, 'Is AI Essay Grader plugin'),
            'instructions' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW web service return description, not input.
                'Usage instructions'
            ),
        ]);
    }

    /**
     * Getting-started steps for an LMS Labs plugin.
     *
     * @param array $plugin Plugin details from plugin_detector.
     * @return string HTML
     */
    private static function get_essaygrader_instructions(array $plugin): string {
        $a = (object) [
            'name' => s($plugin['name']),
            'docsurl' => s($plugin['docs_url']),
            'settingsurl' => s($plugin['settings_url']),
        ];
        return \html_writer::div(
            \html_writer::tag('h4', get_string('plugininfo_heading', 'local_lmslabshelp', $a->name)) .
            \html_writer::alist([
                get_string('plugininfo_docs', 'local_lmslabshelp', $a),
                get_string('plugininfo_settings', 'local_lmslabshelp', $a),
                get_string('plugininfo_apikey', 'local_lmslabshelp'),
            ], null, 'ol'),
            'moodlesupport-plugin-instructions'
        );
    }

    /**
     * Fetch ai instructions.
     *
     * @param array $plugin
     * @param string $apikey
     * @param string $siteurl
     * @return string
     */
    private static function fetch_ai_instructions(array $plugin, string $apikey, string $siteurl): string {
        $endpoint = 'https://lms-labs.com/api/moodle/plugin-info';

        $data = [
            'apiKey' => $apikey,
            'siteUrl' => $siteurl,
            'pluginComponent' => $plugin['component'],
            'pluginName' => $plugin['name'],
            'pluginType' => $plugin['type_name'],
            'pluginVersion' => $plugin['version'],
        ];

        $curl = new \curl();
        $curl->setopt(['CURLOPT_TIMEOUT' => 30]);
        $curl->setHeader(['Content-Type: application/json']);
        $response = $curl->post($endpoint, json_encode($data));
        $httpcode = $curl->info['http_code'];

        if ($httpcode === 200 && $response) {
            $result = json_decode($response, true);
            if (isset($result['instructions'])) {
                return format_text((string) $result['instructions'], FORMAT_HTML, ['context' => \context_system::instance()]);
            }
        }

        return self::get_fallback_instructions($plugin);
    }

    /**
     * General notes for any other plugin.
     *
     * @param array $plugin Plugin details from plugin_detector.
     * @return string HTML
     */
    private static function get_fallback_instructions(array $plugin): string {
        $a = (object) [
            'name' => s($plugin['name']),
            'type' => s($plugin['type_name']),
            'version' => s($plugin['version']),
            'settingsurl' => s($plugin['settings_url']),
        ];
        return \html_writer::div(
            \html_writer::tag('h4', get_string('plugininfo_about', 'local_lmslabshelp', $a->name)) .
            \html_writer::tag('p', get_string('plugininfo_type', 'local_lmslabshelp', $a->type)) .
            \html_writer::tag('p', get_string('plugininfo_version', 'local_lmslabshelp', $a->version)) .
            \html_writer::alist([
                get_string('plugininfo_settings', 'local_lmslabshelp', $a),
                get_string('plugininfo_directory', 'local_lmslabshelp'),
            ]),
            'moodlesupport-plugin-instructions'
        );
    }
}
