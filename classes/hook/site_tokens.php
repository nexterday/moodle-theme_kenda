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

use theme_kenda\local\tokens;

/**
 * Asks other plugins for the design tokens of the site before the stylesheet is compiled.
 *
 * Settings of the theme that are filled in still win over the result. A plugin that changes its answer has to call
 * theme_reset_all_caches(), because the stylesheet is cached.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows a plugin to provide the colours and corners of the Kenda theme for the whole site.')]
#[\core\attribute\tags('theme')]
final class site_tokens {
    /**
     * Creates the hook.
     *
     * @param tokens $tokens The tokens to use, at first the defaults of the theme.
     */
    public function __construct(
        /** @var tokens The tokens to use. */
        private tokens $tokens = new tokens(),
    ) {
    }

    /**
     * Returns the tokens to use.
     *
     * @return tokens
     */
    public function get_tokens(): tokens {
        return $this->tokens;
    }

    /**
     * Replaces the tokens.
     *
     * @param tokens $tokens The new tokens.
     */
    public function set_tokens(tokens $tokens): void {
        $this->tokens = $tokens;
    }
}
