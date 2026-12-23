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

use core\clock;
use core\di;
use core_date;
use DateTimeImmutable;

/**
 * The number of steps that a person wants to do in a week.
 *
 * Only the person sees it. Nothing is lost if a week goes differently, and earlier weeks are not kept.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class weekly_goal {
    /** @var string User preference with the goal. */
    public const PREFERENCE = 'theme_kenda_goal';

    /** @var int[] Steps to choose from, 0 for no goal. */
    public const CHOICES = [0, 3, 5, 10, 20];

    /**
     * Tells whether the site offers goals.
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        // Before the setting is saved for the first time, it is on.
        return get_config('theme_kenda', 'weeklygoal') !== '0';
    }

    /**
     * Returns the goal of the current person.
     *
     * @return int Number of steps, 0 if there is no goal.
     */
    public static function get(): int {
        $goal = (int) get_user_preferences(self::PREFERENCE, 0);
        return in_array($goal, self::CHOICES, true) ? $goal : 0;
    }

    /**
     * Returns the name of a choice.
     *
     * @param int $goal Number of steps.
     * @return string
     */
    public static function get_label(int $goal): string {
        return $goal ? get_string('goalsteps', 'theme_kenda', $goal) : get_string('goalnone', 'theme_kenda');
    }

    /**
     * Counts the steps that the current person has done since the week began.
     *
     * @return int
     */
    public static function count_steps(): int {
        global $CFG, $DB, $USER;

        require_once("{$CFG->libdir}/completionlib.php");
        return $DB->count_records_select(
            'course_modules_completion',
            'userid = :userid AND completionstate IN (:complete, :pass) AND timemodified >= :since',
            [
                'userid' => $USER->id,
                'complete' => COMPLETION_COMPLETE,
                'pass' => COMPLETION_COMPLETE_PASS,
                'since' => self::get_week_start(),
            ],
        );
    }

    /**
     * Returns when the week began for the current person.
     *
     * @return int
     */
    public static function get_week_start(): int {
        global $CFG;

        require_once("{$CFG->dirroot}/calendar/lib.php");
        $today = (new DateTimeImmutable('@' . di::get(clock::class)->time()))
            ->setTimezone(core_date::get_user_timezone_object())
            ->setTime(0, 0);
        $days = ((int) $today->format('w') - (int) calendar_get_starting_weekday() + 7) % 7;
        return $today->modify("-{$days} days")->getTimestamp();
    }
}
