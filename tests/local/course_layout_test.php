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

use backup;
use backup_controller;
use PHPUnit\Framework\Attributes\CoversClass;
use restore_controller;
use restore_dbops;
use theme_kenda\hook_callbacks;

/**
 * Tests for the layout that a course chooses.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(course_layout::class)]
#[CoversClass(hook_callbacks::class)]
final class course_layout_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * The course decides first, then the setting of the site, then the preset.
     */
    public function test_order(): void {
        $id = (int) $this->getDataGenerator()->create_course()->id;
        $this->assertSame(course_layout::PLAIN, course_layout::get($id, ''));
        $this->assertSame(course_layout::BOARD, course_layout::get($id, course_layout::BOARD));
        $this->assertSame(course_layout::PLAIN, course_layout::get($id, 'unknown'));

        set_config('courselayout', course_layout::PLAYLIST, 'theme_kenda');
        $this->assertSame(course_layout::PLAYLIST, course_layout::get($id, course_layout::BOARD));

        course_layout::set_choice($id, course_layout::SYLLABUS);
        course_layout::set_choice($id, course_layout::PLAIN);
        $this->assertSame(course_layout::PLAIN, course_layout::get($id, course_layout::BOARD));

        course_layout::set_choice($id, 'unknown');
        $this->assertSame('', course_layout::get_choice($id));
        $this->assertSame(course_layout::ALL, array_keys(course_layout::get_names()));
    }

    /**
     * Returns the form with the settings of a course.
     *
     * @param \stdClass $course The course.
     * @return \course_edit_form
     */
    private function get_form(\stdClass $course): \course_edit_form {
        global $CFG, $PAGE;

        require_once("{$CFG->dirroot}/course/edit_form.php");
        require_once("{$CFG->dirroot}/course/lib.php");
        $PAGE = new \moodle_page();
        $PAGE->set_url('/course/edit.php', ['id' => $course->id]);
        $PAGE->set_course($course);
        return new \course_edit_form(null, [
            'course' => $course,
            'category' => \core_course_category::get($course->category),
            'editoroptions' => ['context' => \context_course::instance($course->id), 'maxfiles' => 0, 'subdirs' => 0],
            'returnto' => 0,
            'returnurl' => new \moodle_url('/course/view.php', ['id' => $course->id]),
        ]);
    }

    /**
     * The settings of a course have the choice while the course is shown in Kenda.
     */
    public function test_form(): void {
        $course = $this->getDataGenerator()->create_course();
        course_layout::set_choice((int) $course->id, course_layout::BOARD);

        set_config('theme', 'kenda');
        $html = $this->get_form($course)->render();
        $this->assertStringContainsString('name="' . hook_callbacks::FIELD . '"', $html);
        $this->assertMatchesRegularExpression('/<option value="kanban_sprint"\s+selected/', $html);

        set_config('theme', 'boost');
        $this->assertStringNotContainsString(hook_callbacks::FIELD, $this->get_form($course)->render());
    }

    /**
     * The choice is saved with the settings, stays if it is not part of them, and goes with the course.
     */
    public function test_saving(): void {
        global $CFG, $DB;

        require_once("{$CFG->dirroot}/course/lib.php");
        $course = $this->getDataGenerator()->create_course();
        update_course((object) ['id' => $course->id, hook_callbacks::FIELD => course_layout::PLAYLIST]);
        $this->assertSame(course_layout::PLAYLIST, course_layout::get_choice((int) $course->id));

        update_course((object) ['id' => $course->id, 'fullname' => 'Another name']);
        $this->assertSame(course_layout::PLAYLIST, course_layout::get_choice((int) $course->id));

        delete_course($course, false);
        $this->assertFalse($DB->record_exists('theme_kenda_courses', []));
    }

    /**
     * Copies the content of a course into another one.
     *
     * @param int $courseid The course to copy.
     * @param int $target One of the constants of backup.
     * @param int $targetid The course to restore into, 0 for a new one.
     * @param bool $overwrite Whether the settings of the course are replaced.
     * @return int The course with the copy.
     */
    private function copy(int $courseid, int $target, int $targetid = 0, bool $overwrite = false): int {
        global $CFG, $USER;

        require_once("{$CFG->dirroot}/backup/util/includes/backup_includes.php");
        require_once("{$CFG->dirroot}/backup/util/includes/restore_includes.php");
        // The files of a backup would need to be unpacked again.
        $CFG->backup_file_logger_level = backup::LOG_NONE;
        $backup = new backup_controller(
            backup::TYPE_1COURSE,
            $courseid,
            backup::FORMAT_MOODLE,
            backup::INTERACTIVE_NO,
            backup::MODE_IMPORT,
            $USER->id,
        );
        $backupid = $backup->get_backupid();
        $backup->execute_plan();
        $backup->destroy();

        $targetid = $targetid ?: restore_dbops::create_new_course('Copy', 'COPY', 1);
        $restore = new restore_controller(
            $backupid,
            $targetid,
            backup::INTERACTIVE_NO,
            backup::MODE_GENERAL,
            $USER->id,
            $target,
        );
        $restore->execute_precheck();
        if ($overwrite) {
            $restore->get_plan()->get_setting('overwrite_conf')->set_value(true);
        }
        $restore->execute_plan();
        $restore->destroy();
        return $targetid;
    }

    /**
     * A copy of a course has the same layout. Adding the content to another course does not change that one.
     */
    public function test_backup(): void {
        $source = (int) $this->getDataGenerator()->create_course()->id;
        $other = (int) $this->getDataGenerator()->create_course()->id;
        course_layout::set_choice($source, course_layout::BOARD);

        $copy = $this->copy($source, backup::TARGET_NEW_COURSE);
        $this->assertSame(course_layout::BOARD, course_layout::get_choice($copy));

        $this->copy($source, backup::TARGET_EXISTING_ADDING, $other);
        $this->assertSame('', course_layout::get_choice($other));

        $this->copy($source, backup::TARGET_EXISTING_ADDING, $other, true);
        $this->assertSame(course_layout::BOARD, course_layout::get_choice($other));
    }
}
