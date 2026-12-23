<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace theme_kenda\local;

/**
 * Decides which activities have the button for the focus view. The view never opens by itself.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class stage_modes {
    /** @var string There is no such view. Activities without this mode have the button. */
    public const OFF = 'off';

    /**
     * Tells whether an activity has the button.
     *
     * @param string $module Name of the activity module, without "mod_".
     * @return bool
     */
    public static function has_button(string $module): bool {
        return (self::get_settings()[$module] ?? '') !== self::OFF;
    }

    /**
     * Returns the modes that were chosen in the settings of the theme.
     *
     * @return string[] Modes by module, only for modules without the button.
     */
    public static function get_settings(): array {
        return self::clean(json_decode((string) get_config('theme_kenda', 'stagemodes'), true));
    }

    /**
     * Keeps only what is a mode of an activity module.
     *
     * @param mixed $modes Modes by module.
     * @return string[]
     */
    public static function clean(mixed $modes): array {
        if (!is_array($modes)) {
            return [];
        }
        return array_filter(
            $modes,
            fn($mode, $module) => $mode === self::OFF && preg_match('/^[a-z][a-z0-9]*$/D', (string) $module),
            ARRAY_FILTER_USE_BOTH,
        );
    }
}
