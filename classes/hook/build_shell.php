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

use moodle_page;
use theme_kenda\local\shell_config;

/**
 * Asks for the navigation around a page.
 *
 * The theme starts with its own navigation. A plugin can replace it, or add to it, with set_config().
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows a plugin to change the navigation that the Kenda theme shows around a page.')]
#[\core\attribute\tags('theme', 'navigation')]
final class build_shell {
    /**
     * Creates the hook.
     *
     * @param moodle_page $page The page that is shown.
     * @param shell_config $config The navigation to use, at first the one of the theme.
     */
    public function __construct(
        /** @var moodle_page The page that is shown. */
        public readonly moodle_page $page,
        /** @var shell_config The navigation to use. */
        private shell_config $config,
    ) {
    }

    /**
     * Returns the navigation to use.
     *
     * @return shell_config
     */
    public function get_config(): shell_config {
        return $this->config;
    }

    /**
     * Replaces the navigation.
     *
     * @param shell_config $config The new navigation.
     */
    public function set_config(shell_config $config): void {
        $this->config = $config;
    }
}
