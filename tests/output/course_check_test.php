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

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use theme_kenda\local\check\completion_check;
use theme_kenda\local\check\course_facts;
use theme_kenda\local\check\dates_check;
use theme_kenda\local\check\finding;
use theme_kenda\local\check\hidden_check;
use theme_kenda\local\check\images_check;
use theme_kenda\local\check\sections_check;

/**
 * Tests for the check of a course.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(course_check::class)]
#[CoversClass(course_facts::class)]
#[CoversClass(finding::class)]
#[CoversClass(dates_check::class)]
#[CoversClass(sections_check::class)]
#[CoversClass(hidden_check::class)]
#[CoversClass(completion_check::class)]
#[CoversClass(images_check::class)]
final class course_check_test extends \advanced_testcase {
    /** @var string A picture without a description. */
    private const IMAGE = '<p>Look: <img src="a.png"></p>';

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Checks a course.
     *
     * @param stdClass $course The course.
     * @return array By the name of the check: the names of what was found.
     */
    private function check(stdClass $course): array {
        return array_map(fn(array $check) => array_column($check['findings'], 'name'), $this->export($course));
    }

    /**
     * Returns what the page shows.
     *
     * @param stdClass $course The course.
     * @return array[] By the name of the check.
     */
    private function export(stdClass $course): array {
        global $PAGE;

        $data = (new course_check(new course_facts(get_course($course->id))))->export_for_template($PAGE->get_renderer('core'));
        return array_column($data['checks'], null, 'id');
    }

    /**
     * A course without problems has none.
     */
    public function test_nothing(): void {
        global $PAGE;

        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1, 'numsections' => 1, 'summary' => 'Hello']);
        $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'section' => 1, 'completion' => 1]);
        $data = (new course_check(new course_facts($course)))->export_for_template($PAGE->get_renderer('core'));
        $this->assertSame('Nothing found', $data['result']);
        $this->assertSame([0, 0, 0, 0, 0], array_column($data['checks'], 'count'));
    }

    /**
     * Dates before the start, and a course that is over.
     */
    public function test_dates(): void {
        $generator = $this->getDataGenerator();
        $start = time() - 60 * DAYSECS;
        $course = $generator->create_course(['startdate' => $start, 'enddate' => time() - DAYSECS, 'fullname' => 'Biology']);
        $generator->create_module('assign', ['course' => $course->id, 'name' => 'Early', 'duedate' => $start - DAYSECS]);
        $generator->create_module('assign', ['course' => $course->id, 'name' => 'Fine', 'duedate' => $start + DAYSECS]);
        $this->assertSame(['Biology', 'Early'], $this->check($course)['dates']);

        update_course((object) ['id' => $course->id, 'visible' => 0]);
        $this->assertSame(['Early'], $this->check($course)['dates']);
    }

    /**
     * Sections without content, and what is hidden.
     */
    public function test_sections_and_hidden(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        set_config('allowstealth', 1);
        $course = $generator->create_course(['numsections' => 4]);
        foreach (['Empty', 'Words', 'Closed', 'Full'] as $index => $name) {
            $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => $index + 1]);
            course_update_section($course, $section, ['name' => $name, 'summary' => $name === 'Words' ? 'Read this.' : '<p></p>']);
        }
        $generator->create_module('page', ['course' => $course->id, 'section' => 3, 'name' => 'Inside']);
        $closed = get_fast_modinfo($course)->get_section_info(3);
        \core_courseformat\formatactions::section($course)->update($closed, ['visible' => 0]);
        $generator->create_module('page', ['course' => $course->id, 'section' => 4, 'name' => 'Draft', 'visible' => 0]);
        $generator->create_module('page', [
            'course' => $course->id, 'section' => 4, 'name' => 'Link only', 'visibleoncoursepage' => 0,
        ]);
        $generator->create_module('page', ['course' => $course->id, 'section' => 4, 'name' => 'Shown']);

        $found = $this->check($course);
        $this->assertSame(['Empty'], $found['sections']);
        $this->assertSame(['Closed', 'Draft', 'Link only'], $found['hidden']);
    }

    /**
     * Activities without a rule, but not texts on the course page.
     */
    public function test_completion(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 1]);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'With', 'completion' => 1]);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Without']);
        $generator->create_module('label', ['course' => $course->id]);
        $this->assertSame(['Without'], $this->check($course)['completion']);

        update_course((object) ['id' => $course->id, 'enablecompletion' => 0]);
        $this->assertSame([$course->fullname], $this->check($course)['completion']);
        set_config('enablecompletion', 0);
        $this->assertSame([], $this->check($course)['completion']);
    }

    /**
     * Pictures in all places that are examined, with links to where the text can be changed.
     */
    public function test_images(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['fullname' => 'Biology', 'summary' => self::IMAGE]);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Page', 'content' => self::IMAGE . self::IMAGE]);
        $generator->create_module('forum', ['course' => $course->id, 'name' => 'Forum', 'intro' => self::IMAGE]);
        $good = '<img src="a.png" alt="A cell">';
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Good', 'content' => $good]);
        $book = $generator->create_module('book', ['course' => $course->id, 'name' => 'Book']);
        $chapter = $generator->get_plugin_generator('mod_book')->create_chapter([
            'bookid' => $book->id, 'title' => 'Walls', 'content' => self::IMAGE,
        ]);

        $findings = array_column($this->export($course)['images']['findings'], null, 'name');
        $this->assertEqualsCanonicalizing(['Biology', 'Page', 'Forum', 'Book'], array_keys($findings));
        $this->assertSame('2 pictures have no description.', $findings['Page']['detail']);
        $this->assertSame('Chapter "Walls": 1 picture has no description.', $findings['Book']['detail']);
        $this->assertStringContainsString("/mod/book/edit.php?cmid={$book->cmid}&id={$chapter->id}", $findings['Book']['url']);
        $this->assertStringContainsString('/course/modedit.php?update=', $findings['Page']['url']);
    }

    /**
     * What counts as a description.
     *
     * @param string $html The text.
     * @param int $expected Number of pictures without one.
     */
    #[DataProvider('images_provider')]
    public function test_count_missing(string $html, int $expected): void {
        $this->assertSame($expected, images_check::count_missing($html));
    }

    /**
     * Texts with pictures.
     *
     * @return array[]
     */
    public static function images_provider(): array {
        return [
            'no picture' => ['Hello', 0],
            'nothing' => ['<img src="a.png">', 1],
            'words' => ['<IMG src="a.png" alt="Größe">', 0],
            'decoration' => ['<img src="a.png" alt="">', 0],
            'decoration by role' => ['<img src="a.png" role="presentation">', 0],
            'label' => ['<img src="a.png" aria-label="A cell">', 0],
            'empty label' => ['<img src="a.png" aria-label=" ">', 1],
            'broken text' => ['<p><b><img src="a.png"></p></i><div', 1],
            'in a comment' => ['<!-- <img src="a.png"> -->', 0],
        ];
    }

    /**
     * Links are only there for what the person may change, and long lists are cut.
     */
    public function test_links_and_limit(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['numsections' => course_check::LIMIT + 1]);
        $data = $this->export($course)['sections'];
        $this->assertSame([51, 50, 1], [$data['count'], count($data['findings']), $data['more']]);
        $this->assertStringContainsString('/course/editsection.php', $data['findings'][0]['url']);

        $this->setUser($generator->create_and_enrol($course, 'teacher'));
        $this->assertSame('', $this->export($course)['sections']['findings'][0]['url']);
    }
}
