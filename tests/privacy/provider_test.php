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

namespace theme_kenda\privacy;

use context_system;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;
use PHPUnit\Framework\Attributes\CoversClass;
use theme_kenda\local\notice_manager;
use theme_kenda\local\reading_comfort;
use theme_kenda\local\spaces;
use theme_kenda\local\text_size;
use theme_kenda\local\weekly_goal;

/**
 * Tests for the privacy provider.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * The preferences are described.
     */
    public function test_metadata(): void {
        $items = provider::get_metadata(new collection('theme_kenda'))->get_collection();
        $names = array_map(fn($item) => $item->get_name(), $items);
        $this->assertSame([
            spaces::PREFERENCE,
            text_size::PREFERENCE,
            weekly_goal::PREFERENCE,
            notice_manager::PREFERENCE,
            ...array_keys(reading_comfort::CHOICES),
            'browser',
        ], $names);
    }

    /**
     * The choices are exported, if there are any.
     */
    public function test_export(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        provider::export_user_preferences((int) $user->id);
        $this->assertFalse(writer::with_context(context_system::instance())->has_any_data());

        set_user_preference(spaces::PREFERENCE, 'teaching', $user);
        provider::export_user_preferences((int) $user->id);
        $data = writer::with_context(context_system::instance())->get_user_preferences('theme_kenda');
        $this->assertSame('Teaching', $data->{spaces::PREFERENCE}->value);
        $this->assertObjectNotHasProperty(text_size::PREFERENCE, $data);

        set_user_preference(text_size::PREFERENCE, 125, $user);
        provider::export_user_preferences((int) $user->id);
        $data = writer::with_context(context_system::instance())->get_user_preferences('theme_kenda');
        $this->assertSame('125%', $data->{text_size::PREFERENCE}->value);
        $this->assertObjectNotHasProperty(reading_comfort::FONT, $data);

        set_user_preference(reading_comfort::FONT, 'serif', $user);
        set_user_preference(reading_comfort::LINES, '200', $user);
        provider::export_user_preferences((int) $user->id);
        $data = writer::with_context(context_system::instance())->get_user_preferences('theme_kenda');
        $this->assertSame('Like in a book', $data->{reading_comfort::FONT}->value);
        $this->assertSame('Most', $data->{reading_comfort::LINES}->value);
        $this->assertObjectNotHasProperty(weekly_goal::PREFERENCE, $data);

        set_user_preference(weekly_goal::PREFERENCE, 5, $user);
        provider::export_user_preferences((int) $user->id);
        $data = writer::with_context(context_system::instance())->get_user_preferences('theme_kenda');
        $this->assertSame('5 steps', $data->{weekly_goal::PREFERENCE}->value);
        $this->assertObjectNotHasProperty(notice_manager::PREFERENCE, $data);

        set_user_preference(notice_manager::PREFERENCE, '3.1766000000', $user);
        provider::export_user_preferences((int) $user->id);
        $data = writer::with_context(context_system::instance())->get_user_preferences('theme_kenda');
        $this->assertSame('3.1766000000', $data->{notice_manager::PREFERENCE}->value);
    }
}
