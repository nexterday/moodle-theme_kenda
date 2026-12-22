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
 * Activities and pages that Kenda shows in a clearer way.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class studios {
    /** @var string Quizzes outside exams. */
    public const QUIZ = 'quiz';

    /** @var string Assignments, with the page for grading. */
    public const ASSIGN = 'assign';

    /** @var string Discussions of forums. */
    public const FORUM = 'forum';

    /** @var string Pages, books, files and links. */
    public const READER = 'reader';

    /** @var string Building a course: adding from the keyboard, changes that show at once, undo. */
    public const COURSE = 'course';

    /** @var string Settings of activities and courses: the rest of a long form behind a button. */
    public const FORM = 'form';

    /** @var string[] All of them. */
    public const ALL = [self::QUIZ, self::ASSIGN, self::FORUM, self::READER, self::COURSE, self::FORM];

    /**
     * Tells whether an activity or a page gets the additions of Kenda.
     *
     * @param string $studio One of the constants.
     * @return bool
     */
    public static function is_enabled(string $studio): bool {
        $setting = get_config('theme_kenda', 'studios');
        // Before the setting is saved for the first time, everything is on.
        return $setting === false || in_array($studio, explode(',', $setting), true);
    }
}
