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
use theme_kenda\local\exam_config;

/**
 * Asks what the page around an exam offers.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows a plugin to change what the Kenda theme offers on the page around an exam.')]
#[\core\attribute\tags('theme', 'quiz')]
final class build_exam {
    /**
     * Creates the hook.
     *
     * @param moodle_page $page The page of the exam.
     * @param exam_config $config The options to use, at first the ones of the theme.
     */
    public function __construct(
        /** @var moodle_page The page of the exam. */
        public readonly moodle_page $page,
        /** @var exam_config The options to use. */
        private exam_config $config = new exam_config(),
    ) {
    }

    /**
     * Returns the options to use.
     *
     * @return exam_config
     */
    public function get_config(): exam_config {
        return $this->config;
    }

    /**
     * Replaces the options.
     *
     * @param exam_config $config The new options.
     */
    public function set_config(exam_config $config): void {
        $this->config = $config;
    }
}
