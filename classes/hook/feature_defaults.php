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

namespace theme_kenda\hook;

use theme_kenda\local\features;

/**
 * Asks other plugins which features of the theme are on, as long as nobody decided it on the page with the features.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows a plugin to choose which features of the Kenda theme are on if the site has not decided it.')]
#[\core\attribute\tags('theme')]
final class feature_defaults {
    /** @var bool[] The features, all of them. */
    private array $defaults = features::DEFAULTS;

    /**
     * Returns the features with their defaults.
     *
     * @return bool[] By the names in features::DEFAULTS.
     */
    public function get_defaults(): array {
        return $this->defaults;
    }

    /**
     * Changes defaults. Names that are not known are left out.
     *
     * @param bool[] $defaults By the names in features::DEFAULTS. What is missing stays as it is.
     */
    public function set_defaults(array $defaults): void {
        $known = array_intersect_key($defaults, features::DEFAULTS);
        $this->defaults = array_merge($this->defaults, array_map(fn($value) => (bool) $value, $known));
    }
}
