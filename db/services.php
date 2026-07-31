<?php
defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_moodlesupport_consume_credit' => [
        'classname' => 'local_moodlesupport\external\consume_credit',
        'methodname' => 'execute',
        'description' => 'Consume a credit when clicking a support task link',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/moodlesupport:view',
    ],
    'local_moodlesupport_get_credits' => [
        'classname' => 'local_moodlesupport\external\get_credits',
        'methodname' => 'execute',
        'description' => 'Get current credit balance from EssayGraderAI',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/moodlesupport:view',
    ],
    'local_moodlesupport_get_plugin_info' => [
        'classname' => 'local_moodlesupport\external\get_plugin_info',
        'methodname' => 'execute',
        'description' => 'Get AI-generated info and instructions for a plugin',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/moodlesupport:view',
    ],
    'local_moodlesupport_ai_search' => [
        'classname' => 'local_moodlesupport\external\ai_search',
        'methodname' => 'execute',
        'description' => 'AI-powered search for Moodle help with site-specific URLs',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/moodlesupport:view',
    ],
];

$services = [
    'AI Moodle Support' => [
        'functions' => [
            'local_moodlesupport_consume_credit',
            'local_moodlesupport_get_credits',
            'local_moodlesupport_get_plugin_info',
            'local_moodlesupport_ai_search',
        ],
        'restrictedusers' => 0,
        'enabled' => 1,
        'shortname' => 'moodlesupport',
    ],
];
