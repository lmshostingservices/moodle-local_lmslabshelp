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

namespace local_lmslabshelp\local;

/**
 * Languages an AI answer can be written in.
 *
 * @package    local_lmslabshelp
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class languages {
    /** @var string[] Regional English variants, each with its own language string. */
    const ENGLISH_VARIANTS = ['en-AU', 'en-US', 'en-GB', 'en-NZ', 'en-CA', 'en-ZA', 'en-IE'];

    /** @var string[] Other answer languages (ISO 639-1 codes). */
    const CODES = [
        'es', 'fr', 'de', 'it', 'pt', 'ru', 'zh', 'ja', 'ko', 'ar', 'hi', 'bn', 'vi', 'th', 'id', 'ms', 'tl',
        'tr', 'pl', 'uk', 'nl', 'sv', 'da', 'no', 'fi', 'cs', 'sk', 'hu', 'ro', 'bg', 'el', 'he', 'fa', 'ur',
        'ta', 'te', 'mr', 'gu', 'kn', 'ml', 'pa', 'sw', 'am', 'ne', 'si', 'my', 'km', 'lo', 'mn',
    ];

    /**
     * Every allowed language code.
     *
     * @return string[]
     */
    public static function all_codes(): array {
        return array_merge(['en'], self::ENGLISH_VARIANTS, self::CODES);
    }

    /**
     * Whether a code is an allowed answer language.
     *
     * @param string $code Language code.
     * @return bool
     */
    public static function is_valid(string $code): bool {
        return in_array($code, self::all_codes(), true);
    }

    /**
     * Options for the language menu, with names in the user's language.
     *
     * @param string $selected The code to mark as selected.
     * @return array[] Each with code, name and selected.
     */
    public static function get_options(string $selected = 'en'): array {
        $names = get_string_manager()->get_list_of_languages();
        $options = [];
        foreach (self::all_codes() as $code) {
            if ($code === 'en') {
                $name = $names['en'] ?? 'English';
            } else if (in_array($code, self::ENGLISH_VARIANTS, true)) {
                $name = get_string('lang_' . strtolower(str_replace('-', '_', $code)), 'local_lmslabshelp');
            } else {
                $name = $names[$code] ?? $code;
            }
            $options[] = ['code' => $code, 'name' => $name, 'selected' => $code === $selected];
        }
        return $options;
    }
}
