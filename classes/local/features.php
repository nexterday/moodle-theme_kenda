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

use core\di;
use core\hook\manager;
use theme_kenda\hook\feature_defaults;

/**
 * Everything that Kenda adds and that a site can switch off, in one list.
 *
 * A feature is on or off because the site says so, or else because a plugin such as local_kenda has a preset for it, or else as
 * in the list here. So a new site works without anybody opening the page with the features.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class features {
    /** @var bool[] The features, and whether they are on at first. Each is a setting of the theme. */
    public const DEFAULTS = [
        'home' => true,
        'weeklygoal' => true,
        'celebrate' => true,
        'whatsnew' => true,
        'simpleview' => false,
        'pictures' => false,
        'coursecheck' => true,
        'studentview' => true,
        'studio_course' => true,
        'studio_form' => true,
        'studio_quiz' => true,
        'studio_assign' => true,
        'studio_forum' => true,
        'studio_reader' => true,
        'notices' => true,
        'signin' => true,
        'signinpage' => true,
        'frontpage' => true,
        'footer' => true,
    ];

    /** @var string[][] The features by who notices them. */
    public const GROUPS = [
        'learning' => ['home', 'weeklygoal', 'celebrate', 'whatsnew', 'simpleview', 'pictures'],
        'teaching' => ['coursecheck', 'studentview', 'studio_course', 'studio_form'],
        'activities' => ['studio_quiz', 'studio_assign', 'studio_forum', 'studio_reader'],
        'site' => ['notices', 'frontpage', 'signinpage', 'signin', 'footer'],
    ];

    /**
     * Tells whether a feature is on.
     *
     * @param string $name One of the names in DEFAULTS.
     * @return bool
     */
    public static function is_enabled(string $name): bool {
        $choice = self::get_choice($name);
        return $choice === '' ? self::get_defaults()[$name] : $choice === '1';
    }

    /**
     * Returns what the site decided about a feature.
     *
     * @param string $name One of the names in DEFAULTS.
     * @return string 1 for on, 0 for off, empty if nobody decided it.
     */
    public static function get_choice(string $name): string {
        $value = (string) get_config('theme_kenda', $name);
        return in_array($value, ['0', '1'], true) ? $value : '';
    }

    /**
     * Returns the setting for a feature. What is as in the preset is not a decision, so that it follows the preset later.
     *
     * @param string $name One of the names in DEFAULTS.
     * @param bool $enabled Whether it is to be on.
     * @param bool[]|null $defaults What to compare with, null for the defaults of the site.
     * @return string
     */
    public static function encode(string $name, bool $enabled, ?array $defaults = null): string {
        $defaults ??= self::get_defaults();
        return $enabled === $defaults[$name] ? '' : (string) (int) $enabled;
    }

    /**
     * Returns whether the features are on if the site has not decided it.
     *
     * @return bool[]
     */
    public static function get_defaults(): array {
        if (during_initial_install()) {
            return self::DEFAULTS;
        }
        try {
            $hook = new feature_defaults();
            di::get(manager::class)->dispatch($hook);
            return $hook->get_defaults();
        } catch (\Throwable $e) {
            debugging("The features of a preset are not known: {$e->getMessage()}", DEBUG_DEVELOPER, $e->getTrace());
            return self::DEFAULTS;
        }
    }

    /**
     * Returns the page with the features.
     *
     * @return \core\url
     */
    public static function get_url(): \core\url {
        return new \core\url('/admin/settings.php', ['section' => 'themesettingkenda', 'activetab' => 'theme_kenda_features']);
    }
}
