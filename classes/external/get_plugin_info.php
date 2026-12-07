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

namespace local_moodlesupport\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;

/**
 * Get plugin info.
 *
 * @package    local_moodlesupport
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

        $params = self::validate_parameters(self::execute_parameters(), [
            'component' => $component,
        ]);

        require_once($CFG->dirroot . '/local/moodlesupport/classes/plugin_detector.php');

        $plugin = \local_moodlesupport\plugin_detector::get_plugin_info_for_ai($params['component']);

        if (!$plugin) {
            return [
                'success' => false,
                'message' => 'Plugin not found',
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

        // SESSION LOCK: Release before the external AI instructions HTTP call.
        \core\session\manager::write_close();

        if ($plugin['is_essaygrader']) {
            $instructions = self::get_essaygrader_instructions($plugin);
        } else {
            $apikey = get_config('local_moodlesupport', 'essaygrader_api_key');
            $siteurl = $CFG->wwwroot;

            if ($apikey) {
                $instructions = self::fetch_ai_instructions($plugin, $apikey, $siteurl);
            } else {
                $instructions = self::get_fallback_instructions($plugin);
            }
        }

        return [
            'success' => true,
            'message' => 'Plugin info retrieved',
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
            'is_essaygrader' => new external_value(PARAM_BOOL, 'Is Essay Grader AI plugin'),
            'instructions' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW web service return description, not input.
                'Usage instructions'
            ),
        ]);
    }

    /**
     * Get essaygrader instructions.
     *
     * @param array $plugin
     * @return string
     */
    private static function get_essaygrader_instructions(array $plugin): string {
        $name = $plugin['name'];
        $settingsurl = $plugin['settings_url'];
        $docsurl = $plugin['docs_url'];

        return "
<div class='moodlesupport-plugin-instructions'>
    <h4>Getting Started with {$name}</h4>
    <ol>
        <li>Visit the <a href='{$docsurl}' target='_blank'>official documentation</a> for complete setup instructions.</li>
        <li>Configure plugin settings in <a href='{$settingsurl}'>Site Administration</a>.</li>
        <li>Ensure your Essay Grader AI API key is configured in the plugin settings.</li>
        <li>Check that you have sufficient credits at <a href='https://lms-labs.com/pricing' target='_blank'>lms-labs.com</a>.</li>
    </ol>
    <p><strong>Need help?</strong> Contact support at
    <a href='mailto:support@lmshostingservices.com'>support@lmshostingservices.com</a></p>
</div>";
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
                return $result['instructions'];
            }
        }

        return self::get_fallback_instructions($plugin);
    }

    /**
     * Get fallback instructions.
     *
     * @param array $plugin
     * @return string
     */
    private static function get_fallback_instructions(array $plugin): string {
        $name = $plugin['name'];
        $type = $plugin['type_name'];
        $settingsurl = $plugin['settings_url'];

        return "
<div class='moodlesupport-plugin-instructions'>
    <h4>About {$name}</h4>
    <p><strong>Type:</strong> {$type}</p>
    <p><strong>Version:</strong> {$plugin['version']}</p>
    <p>This is a third-party plugin. For documentation and support:</p>
    <ul>
        <li>Check the <a href='{$settingsurl}'>plugin settings page</a></li>
        <li>Visit <a href='https://moodle.org/plugins/' target='_blank'>Moodle Plugins Directory</a></li>
        <li>Search for '{$name}' in your Moodle admin search</li>
    </ul>
</div>";
    }
}
