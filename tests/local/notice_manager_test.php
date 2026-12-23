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
use theme_kenda\event\notice_deleted;
use theme_kenda\event\notice_event;
use theme_kenda\event\notice_saved;
use theme_kenda\form\notice_form;
use theme_kenda\output\notice_list;

/**
 * Tests for the notices of the site.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(notice::class)]
#[CoversClass(notice_manager::class)]
#[CoversClass(notice_list::class)]
#[CoversClass(notice_form::class)]
#[CoversClass(notice_event::class)]
#[CoversClass(notice_saved::class)]
#[CoversClass(notice_deleted::class)]
final class notice_manager_test extends \advanced_testcase {
    /** @var int The time in these tests. */
    private const NOW = 1766000000;

    /** @var notice_manager The manager. */
    private notice_manager $manager;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen(self::NOW);
        $this->manager = new notice_manager();
        $this->setUser($this->getDataGenerator()->create_user());
    }

    /**
     * Returns the messages that the current person sees.
     *
     * @return string[]
     */
    private function get_messages(): array {
        return array_map(fn(notice $notice) => $notice->message, $this->manager->get_shown());
    }

    /**
     * Notices start and end at their time.
     */
    public function test_time(): void {
        $this->manager->save(new notice(0, 'Always'));
        $this->manager->save(new notice(0, 'Later', timestart: self::NOW + 100));
        $this->manager->save(new notice(0, 'Now', timestart: self::NOW, timeend: self::NOW + 200));
        $this->manager->save(new notice(0, 'Over', timeend: self::NOW));
        $this->assertSame(['Now', 'Always'], $this->get_messages());

        // Without a change, so that this also is right with what is cached.
        $this->mock_clock_with_frozen(self::NOW + 100);
        $this->assertSame(['Later', 'Now', 'Always'], $this->get_messages());
        $this->mock_clock_with_frozen(self::NOW + 200);
        $this->assertSame(['Later', 'Always'], $this->get_messages());
        $this->assertCount(4, $this->manager->get_all());
    }

    /**
     * Important ones come first, and there are never more than three.
     */
    public function test_order(): void {
        $this->manager->save(new notice(0, 'Repair', level: notice::WARNING, timestart: 1));
        foreach (['One', 'Two', 'Three'] as $message) {
            $this->manager->save(new notice(0, $message, timestart: 5));
        }
        $this->assertSame(['Repair', 'Three', 'Two'], $this->get_messages());
    }

    /**
     * A closed notice stays away for this person, until somebody changes it.
     */
    public function test_close(): void {
        $id = $this->manager->save(new notice(0, 'Hello'));
        $other = $this->manager->save(new notice(0, 'Other'));
        $this->manager->close($id);
        $this->manager->close($id);
        $this->manager->close(12345);
        $this->assertSame(['Other'], $this->get_messages());

        $this->manager->save(new notice($id, 'Hello again'));
        $this->assertSame(['Other', 'Hello again'], $this->get_messages());

        // Only what is still there is remembered.
        $this->manager->close($id);
        $this->manager->delete($id);
        $this->manager->close($other);
        $this->assertSame("{$other}." . self::NOW, get_user_preferences(notice_manager::PREFERENCE));

        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame(['Other'], $this->get_messages());
    }

    /**
     * Visitors and guests only see what is for them, and can close it without an account.
     */
    public function test_visitors(): void {
        $this->manager->save(new notice(0, 'Internal'));
        $id = $this->manager->save(new notice(0, 'Public', visitors: true));
        $this->assertSame(['Public', 'Internal'], $this->get_messages());

        foreach ([null, guest_user()] as $user) {
            $this->setUser($user);
            $this->assertSame(['Public'], $this->get_messages());
            $this->manager->close($id);
            $this->assertSame([], $this->get_messages());
        }
        $this->assertNull(get_user_preferences(notice_manager::PREFERENCE, null, guest_user()));
    }

    /**
     * A notice is text, also if it looks like HTML, and what is logged has no message.
     */
    public function test_output_and_events(): void {
        $sink = $this->redirectEvents();
        $id = $this->manager->save(new notice(0, 'Say "hi" & go', '/my/', notice::WARNING));
        $this->manager->delete($id);
        $events = $sink->get_events();
        $this->assertSame([notice_saved::class, notice_deleted::class], array_map(get_class(...), $events));
        foreach ($events as $event) {
            $this->assertEquals($id, $event->objectid);
            $this->assertNull($event->other);
            $this->assertNotSame('', $event::get_name());
            $this->assertStringContainsString((string) $id, $event->get_description());
            $this->assertNotNull($event->get_url());
        }

        $data = (new notice(1, 'Say "hi" & <b>go</b>', '/my/', notice::WARNING))->export();
        $this->assertSame('Say "hi" &amp; go', $data['message']);
        $this->assertSame('Say "hi" & go', $data['text']);
        $this->assertSame('https://www.example.com/moodle/my/', $data['url']);
        $this->assertTrue($data['warning']);
    }

    /**
     * The page for administrators says which ones are shown.
     */
    public function test_list(): void {
        global $PAGE;

        $list = new notice_list([
            new notice(3, 'Later', timestart: self::NOW + 1),
            new notice(2, 'Now', visitors: true),
            new notice(1, 'Over', timeend: self::NOW - 1),
        ], false);
        $data = $list->export_for_template($PAGE->get_renderer('core'));
        $this->assertSame(['Planned', 'Shown now', 'Over'], array_column($data['notices'], 'state'));
        $this->assertSame([false, true, false], array_column($data['notices'], 'current'));
        $this->assertTrue($data['disabled']);
        $this->assertStringContainsString('id=3', $data['notices'][0]['editurl']);
    }

    /**
     * The form refuses what would not work.
     */
    public function test_form(): void {
        $send = function (array $data): notice_form {
            notice_form::mock_submit($data + [
                'message' => 'Hello', 'level' => 'info', 'url' => '', 'visitors' => 0, 'timestart' => 0, 'timeend' => 0,
            ]);
            return new notice_form();
        };
        $date = fn(int $time) => array_combine(
            ['day', 'month', 'year', 'hour', 'minute', 'enabled'],
            [...array_map(intval(...), explode(' ', userdate($time, '%d %m %Y %H %M', 99, false, false))), 1],
        );

        $notice = $send(['message' => ' Hello ', 'url' => 'https://example.com/a', 'visitors' => 1])->get_notice(7);
        $this->assertEquals(new notice(7, 'Hello', 'https://example.com/a', visitors: true), $notice);
        $this->assertNull($send(['message' => '<p> </p>'])->get_notice(0));
        $this->assertNull($send(['message' => str_repeat('a', 501)])->get_notice(0));
        $this->assertNull($send(['url' => 'javascript:alert(1)'])->get_notice(0));
        $this->assertSame(notice::INFO, $send(['level' => 'loud'])->get_notice(0)->level);
        $wrong = ['timestart' => $date(self::NOW + DAYSECS), 'timeend' => $date(self::NOW)];
        $this->assertNull($send($wrong)->get_notice(0));
        $right = $send(['timestart' => $date(self::NOW), 'timeend' => $date(self::NOW + DAYSECS)])->get_notice(0);
        $this->assertSame(DAYSECS, $right->timeend - $right->timestart);
    }
}
