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

namespace theme_kenda\output;

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use theme_kenda\local\shortcuts;

/**
 * The list of keys for a page, with the switch that turns them on.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class keys implements renderable, templatable {
    /** @var string Keys for the attempt of a quiz. */
    public const QUIZ = 'quiz';

    /** @var string Keys for grading an assignment. */
    public const GRADER = 'grader';

    /** @var string Keys for the chapters of a book. */
    public const BOOK = 'book';

    /** @var string Keys for building a course. */
    public const COURSE = 'course';

    /**
     * Creates the list.
     *
     * @param string $page QUIZ, GRADER, BOOK or COURSE.
     * @param bool $turnpages Whether there are keys for the previous and the next page of a quiz, or for adding to a course.
     */
    public function __construct(
        /** @var string QUIZ, GRADER, BOOK or COURSE. */
        private readonly string $page,
        /** @var bool Whether there are keys for the pages of a quiz, or for adding to a course. */
        private readonly bool $turnpages = true,
    ) {
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $pages = $this->turnpages ? ['N' => 'keysnext', 'P' => 'keysprevious'] : [];
        $keys = match ($this->page) {
            self::QUIZ => ['1 – 9' => 'keysanswer', 'F' => 'keysflag'] + $pages,
            self::GRADER => [
                '1 – 9' => 'keyslevel',
                'J' => 'keysnextperson',
                'K' => 'keyspreviousperson',
                'Ctrl + Enter' => 'keyssave',
            ],
            // The arrows point to where the pages of a book are in this language.
            self::BOOK => right_to_left()
                ? ['←' => 'keysnextchapter', '→' => 'keyspreviouschapter']
                : ['→' => 'keysnextchapter', '←' => 'keyspreviouschapter'],
            self::COURSE => ($this->turnpages ? ['/' => 'keysadd'] : []) + [
                'J' => 'keysnextitem',
                'K' => 'keyspreviousitem',
                'E' => 'keysedit',
                'H' => 'keyshide',
                'M' => 'keysmove',
                'D' => 'keysduplicate',
                'X' => 'keysselect',
                'Z' => 'keysundo',
            ],
        };
        return [
            'page' => $this->page,
            'turnpages' => $this->turnpages,
            'on' => shortcuts::are_on(),
            'keys' => array_map(
                fn(string $key, string $string) => ['key' => $key, 'what' => get_string($string, 'theme_kenda')],
                array_keys($keys),
                $keys,
            ),
        ];
    }
}
