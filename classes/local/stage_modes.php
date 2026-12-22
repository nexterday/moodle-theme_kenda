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
 * Decides which activities open in the focus view.
 *
 * The settings of the theme come first, then what a plugin says in the navigation, for example with a preset.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class stage_modes {
    /** @var string The view opens by itself if there is a large tool on the page. */
    public const AUTO = 'auto';

    /** @var string The view always opens by itself. */
    public const ALWAYS = 'always';

    /** @var string There is a button to open the view. */
    public const BUTTON = 'button';

    /** @var string There is no such view. */
    public const OFF = 'off';

    /** @var string[] All modes. */
    public const ALL = [self::AUTO, self::ALWAYS, self::BUTTON, self::OFF];

    /** @var string[] Activities that show a tool from elsewhere, unless a plugin or a setting says otherwise. */
    public const DEFAULTS = ['h5pactivity' => self::AUTO, 'lti' => self::AUTO, 'scorm' => self::AUTO];

    /**
     * Returns the mode of an activity.
     *
     * @param string $module Name of the activity module, without "mod_".
     * @param string[] $base Modes by module that count if there is no setting.
     * @return string
     */
    public static function get(string $module, array $base = self::DEFAULTS): string {
        $mode = self::get_settings()[$module] ?? $base[$module] ?? self::BUTTON;
        return in_array($mode, self::ALL, true) ? $mode : self::BUTTON;
    }

    /**
     * Returns the modes that were chosen in the settings of the theme.
     *
     * @return string[] Modes by module, only for modules that do not follow the default.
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
            fn($mode, $module) => in_array($mode, self::ALL, true) && preg_match('/^[a-z][a-z0-9]*$/D', (string) $module),
            ARRAY_FILTER_USE_BOTH,
        );
    }
}
