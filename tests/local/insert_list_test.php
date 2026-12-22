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

use context_course;
use core_external\external_api;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the list of what can be added to a course.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(insert_list::class)]
#[CoversFunction('theme_kenda_output_fragment_insert')]
final class insert_list_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * What the course uses already comes first, and nothing is listed twice.
     */
    public function test_groups(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $generator->create_module('quiz', ['course' => $course->id]);
        $generator->create_module('page', ['course' => $course->id]);
        $generator->create_module('page', ['course' => $course->id]);
        $this->setUser($generator->create_and_enrol($course, 'editingteacher'));

        [$suggested, $all] = (new insert_list($course))->get_groups();
        $this->assertSame(['Page', 'Quiz'], array_column($suggested['items'], 'label'));
        $names = array_column($all['items'], 'label');
        $this->assertContains('Assignment', $names);
        $this->assertNotContains('Quiz', $names);
        $this->assertStringContainsString('add=page', $suggested['items'][0]['url']);
        $this->assertStringContainsString('<img', $suggested['items'][0]['icon']);
    }

    /**
     * An empty course has no suggestions, and people only see what they may add.
     */
    public function test_access(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $context = context_course::instance($course->id);
        $roleid = $this->get_role_id('editingteacher');
        assign_capability('mod/quiz:addinstance', CAP_PROHIBIT, $roleid, $context);
        $this->setUser($teacher);
        $groups = (new insert_list($course))->get_groups();
        $this->assertCount(1, $groups);
        $this->assertNotContains('Quiz', array_column($groups[0]['items'], 'label'));

        $this->setUser($generator->create_and_enrol($course, 'teacher'));
        $this->assertSame([], (new insert_list($course))->get_groups());
    }

    /**
     * Returns the id of a role.
     *
     * @param string $name Its short name.
     * @return int
     */
    private function get_role_id(string $name): int {
        global $DB;
        return (int) $DB->get_field('role', 'id', ['shortname' => $name]);
    }

    /**
     * Who gets the list from the web service.
     *
     * @return array[]
     */
    public static function access_provider(): array {
        return [
            'editing teacher' => ['editingteacher', ''],
            'non-editing teacher' => ['teacher', 'nopermissions'],
            'student' => ['student', 'nopermissions'],
        ];
    }

    /**
     * The page gets the list from the web service, which refuses people who may not add anything.
     *
     * @param string $role Short name of the role.
     * @param string $error Code of the expected error, empty for none.
     */
    #[DataProvider('access_provider')]
    public function test_fragment(string $role, string $error): void {
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, $role));
        $_POST['sesskey'] = sesskey();
        $result = external_api::call_external_function('core_get_fragment', [
            'component' => 'theme_kenda',
            'callback' => 'insert',
            'contextid' => context_course::instance($course->id)->id,
            'args' => [],
        ]);
        if ($error) {
            $this->assertSame($error, $result['exception']->errorcode);
        } else {
            $this->assertFalse($result['error'], $result['exception']->message ?? '');
            $this->assertStringContainsString('add=quiz', $result['data']['html']);
        }
    }
}
