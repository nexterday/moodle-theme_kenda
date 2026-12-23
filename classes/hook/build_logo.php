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

use core\url;
use moodle_page;

/**
 * Asks for the logo of a page, such as the one of a faculty.
 *
 * Without an answer, the page has the logo that is chosen in Moodle under Appearance > Logos.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows a plugin to provide the logo in the bar at the top and on the login page')]
#[\core\attribute\tags('theme')]
final class build_logo {
    /** @var url|null The image. */
    private ?url $url = null;

    /**
     * Creates the hook.
     *
     * @param moodle_page $page The page.
     */
    public function __construct(
        /** @var moodle_page The page. */
        public readonly moodle_page $page,
    ) {
    }

    /**
     * Returns the address of the logo.
     *
     * @return url|null Null for the logo of Moodle.
     */
    public function get_url(): ?url {
        return $this->url;
    }

    /**
     * Sets the address of the logo.
     *
     * @param url|null $url The image, null for the logo of Moodle.
     */
    public function set_url(?url $url): void {
        $this->url = $url;
    }
}
