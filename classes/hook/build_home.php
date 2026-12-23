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

/**
 * Asks for the top of the dashboard in the spaces for teaching and administration.
 *
 * The space for learning has the next step of the theme. Without an answer, the dashboard only has its blocks.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows a plugin to add an overview to the dashboard of people who teach or manage')]
#[\core\attribute\tags('theme', 'dashboard')]
final class build_home {
    /** @var string What to show. */
    private string $html = '';

    /**
     * Creates the hook.
     *
     * @param moodle_page $page The dashboard.
     * @param string $space The space, teaching or admin.
     */
    public function __construct(
        /** @var moodle_page The dashboard. */
        public readonly moodle_page $page,
        /** @var string The space, teaching or admin. */
        public readonly string $space,
    ) {
    }

    /**
     * Returns what to show.
     *
     * @return string HTML.
     */
    public function get_html(): string {
        return $this->html;
    }

    /**
     * Adds something below what is there already.
     *
     * @param string $html HTML.
     */
    public function add_html(string $html): void {
        $this->html .= $html;
    }
}
