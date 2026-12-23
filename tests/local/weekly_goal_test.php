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

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the goal for the week.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(weekly_goal::class)]
final class weekly_goal_test extends \advanced_testcase {
    /**
     * Times and the start of the week that they are in.
     *
     * @return array[]
     */
    public static function week_provider(): array {
        return [
            'week from Monday' => ['2027-01-14 15:00', 1, '2027-01-11 00:00'],
            'Sunday is its last day' => ['2027-01-17 23:59', 1, '2027-01-11 00:00'],
            'Monday is its first day' => ['2027-01-11 00:00', 1, '2027-01-11 00:00'],
            'week from Sunday' => ['2027-01-14 15:00', 0, '2027-01-10 00:00'],
            'week from Saturday' => ['2027-01-14 15:00', 6, '2027-01-09 00:00'],
            'change of the clock' => ['2027-03-31 12:00', 0, '2027-03-28 00:00'],
        ];
    }

    /**
     * The week begins on the day that the site has chosen, at midnight where the person lives.
     *
     * @param string $now The time now.
     * @param int $firstday The first day of the week, 0 is Sunday.
     * @param string $expected When the week began.
     */
    #[DataProvider('week_provider')]
    public function test_week_start(string $now, int $firstday, string $expected): void {
        $this->resetAfterTest();
        $zone = new \DateTimeZone('Europe/Zurich');
        $this->setUser($this->getDataGenerator()->create_user(['timezone' => 'Europe/Zurich']));
        set_config('calendar_startwday', $firstday);
        $this->mock_clock_with_frozen((new \DateTimeImmutable($now, $zone))->getTimestamp());

        $this->assertSame((new \DateTimeImmutable($expected, $zone))->getTimestamp(), weekly_goal::get_week_start());
    }

    /**
     * Only own steps that were done this week count, and only choices that exist.
     */
    public function test_steps_and_goal(): void {
        global $DB;

        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $start = weekly_goal::get_week_start();
        $rows = [[$user->id, 1, $start], [$user->id, 2, $start + 1], [$user->id, 3, $start + 1], [$user->id, 0, $start + 1],
            [$user->id, 1, $start - 1], [$user->id + 1, 1, $start + 1]];
        foreach ($rows as $index => [$userid, $state, $time]) {
            $DB->insert_record('course_modules_completion', [
                'coursemoduleid' => $index + 1,
                'userid' => $userid,
                'completionstate' => $state,
                'timemodified' => $time,
            ]);
        }
        $this->assertSame(2, weekly_goal::count_steps());

        $this->assertSame(0, weekly_goal::get());
        set_user_preference(weekly_goal::PREFERENCE, 5);
        $this->assertSame(5, weekly_goal::get());
        set_user_preference(weekly_goal::PREFERENCE, 4);
        $this->assertSame(0, weekly_goal::get());
    }
}
