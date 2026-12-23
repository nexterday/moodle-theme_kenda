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

use core\hook\navigation\primary_extend;
use core\url;
use moodle_page;
use PHPUnit\Framework\Attributes\CoversClass;
use stdClass;
use theme_kenda\hook\build_shell;
use theme_kenda\local\reading_comfort;

/**
 * Tests for the reader.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(reader::class)]
#[CoversClass(book_chapters::class)]
#[CoversClass(core_renderer::class)]
#[CoversClass(reading_comfort::class)]
final class reader_test extends \advanced_testcase {
    /** @var stdClass The course. */
    private stdClass $course;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('theme', 'kenda');
        $this->redirectHook(build_shell::class, fn() => null);
        $this->redirectHook(primary_extend::class, fn() => null);
        $this->course = $this->getDataGenerator()->create_course(['fullname' => 'Cells & more']);
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
    }

    /**
     * Prepares the page of an activity.
     *
     * @param stdClass $record The activity.
     * @param string $module Name of the activity module.
     * @param int $chapterid The chapter of a book.
     * @return moodle_page
     */
    private function create_page(stdClass $record, string $module, int $chapterid = 0): moodle_page {
        global $PAGE;

        $page = new moodle_page();
        $params = ['id' => $record->cmid] + ($chapterid ? ['chapterid' => $chapterid] : []);
        $page->set_url(new url("/mod/{$module}/view.php", $params));
        $page->set_cm(get_fast_modinfo($this->course)->get_cm($record->cmid));
        $page->set_pagelayout('incourse');
        $page->set_pagetype("mod-{$module}-view");
        $PAGE = $page;
        return $page;
    }

    /**
     * Creates an activity and its page.
     *
     * @param string $module Name of the activity module.
     * @return moodle_page
     */
    private function create_activity(string $module): moodle_page {
        $record = $this->getDataGenerator()->create_module($module, ['course' => $this->course->id, 'name' => 'Walls & doors']);
        return $this->create_page($record, $module);
    }

    /**
     * Creates a book: a chapter with a part, a hidden chapter with a part, and a last chapter.
     *
     * @return array The book and the ids of its chapters.
     */
    private function create_book(): array {
        $book = $this->getDataGenerator()->create_module('book', ['course' => $this->course->id, 'numbering' => 1]);
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_book');
        $ids = [];
        $chapters = [['One & only', 0, 0], ['Part', 1, 0], ['Secret', 0, 1], ['Secret part', 1, 1], ['Last', 0, 0]];
        foreach ($chapters as $index => [$title, $sub, $hidden]) {
            $ids[] = (int) $generator->create_chapter([
                'bookid' => $book->id,
                'title' => $title,
                'subchapter' => $sub,
                'hidden' => $hidden,
                'pagenum' => $index + 1,
            ])->id;
        }
        return [$book, $ids];
    }

    /**
     * Only the first pages of activities with text have the bar.
     */
    public function test_pages(): void {
        $this->assertNotNull(reader::create($this->create_activity('page')));
        $this->assertNull(reader::create($this->create_activity('url')));
        $this->assertNull(reader::create($this->create_activity('forum')));

        $page = $this->create_activity('page');
        $page->set_pagetype('mod-page-other');
        $this->assertNull(reader::create($page));
        $page = $this->create_activity('page');
        $page->set_pagelayout('popup');
        $this->assertNull(reader::create($page));
    }

    /**
     * The setting switches the reader off.
     */
    public function test_setting(): void {
        set_config('studio_reader', '0', 'theme_kenda');
        $this->assertNull(reader::create($this->create_activity('page')));
        set_config('studio_reader', '1', 'theme_kenda');
        $this->assertNotNull(reader::create($this->create_activity('page')));
    }

    /**
     * Nobody edits a page and reads it at the same time.
     */
    public function test_editing(): void {
        global $USER;

        $this->setAdminUser();
        $page = $this->create_activity('page');
        $this->assertNotNull(reader::create($page));
        $USER->editing = 1;
        $this->assertNull(reader::create($page));
    }

    /**
     * People can save notes from an earlier version, whether the reader is on or not. Guests share one account, and an
     * administrator who looks at the site as somebody else is not that person.
     */
    public function test_old_notes(): void {
        set_config('studio_reader', '0', 'theme_kenda');
        $has = fn(string $module) => str_contains(
            $this->get_kenda($this->create_activity($module))->course_content_header(),
            'data-region="kenda-old-notes"',
        );
        $this->assertTrue($has('page'));
        $this->assertTrue($has('url'));
        $this->assertFalse($has('forum'));

        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setGuestUser();
        $this->assertFalse($has('page'));
        $this->setAdminUser();
        $this->assertTrue($has('page'));
        \core\session\manager::loginas($student->id, \context_system::instance());
        $this->assertFalse($has('page'));
    }

    /**
     * The look that a person chose is on the body, and values that do not exist are ignored.
     */
    public function test_comfort(): void {
        set_user_preference(reading_comfort::FONT, 'serif');
        set_user_preference(reading_comfort::SIZE, '999');
        $page = $this->create_activity('page');
        $attributes = $this->get_kenda($page)->body_attributes();
        foreach (['kenda-reading', 'kenda-reading-font-serif', 'kenda-reading-size-100', 'kenda-reading-lines-150'] as $class) {
            $this->assertMatchesRegularExpression("/[\" ]{$class}[\" ]/", $attributes);
        }

        $groups = reader::create($page)->export_for_template($this->get_output())['comfort'];
        $this->assertSame([false, true, false], array_column($groups[0]['choices'], 'checked'));
        $this->assertStringNotContainsString(
            'kenda-reading',
            $this->get_kenda($this->create_activity('forum'))->body_attributes(),
        );
    }

    /**
     * People can change their own preferences from the browser, with the values that exist.
     */
    public function test_preferences(): void {
        $definitions = theme_kenda_user_preferences();
        foreach (reading_comfort::CHOICES as $preference => $choices) {
            $this->assertSame($choices, $definitions[$preference]['choices']);
            foreach ($choices as $choice) {
                $this->assertSame($choice, clean_param($choice, $definitions[$preference]['type']));
                $this->assertNotEmpty(reading_comfort::get_label($preference, $choice));
            }
        }
    }

    /**
     * Students read past hidden chapters and do not learn about them.
     */
    public function test_chapters_for_students(): void {
        [$book, $ids] = $this->create_book();

        $data = reader::create($this->create_page($book, 'book', $ids[1]))->export_end($this->get_output());
        $this->assertSame(['1. One &amp; only', '1.1. Part', '2. Last'], $this->get_titles($data));
        $this->assertSame('Chapter 2 of 3', $data['place']);
        $this->assertSame('1. One &amp; only', $data['previous']['title']);
        $this->assertStringContainsString("chapterid={$ids[4]}", $data['next']['url']);

        $data = reader::create($this->create_page($book, 'book', $ids[4]))->export_end($this->get_output());
        $this->assertNull($data['next']);
        $this->assertNull(book_chapters::create($this->create_page($book, 'book', $ids[2])));
        $this->assertNull(book_chapters::create($this->create_page($book, 'book')));
    }

    /**
     * People who may see hidden chapters get all of them, with a mark.
     */
    public function test_chapters_for_teachers(): void {
        [$book, $ids] = $this->create_book();
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));

        $data = reader::create($this->create_page($book, 'book', $ids[2]))->export_end($this->get_output());
        $this->assertCount(5, $data['items']);
        $this->assertSame([false, false, true, true, false], array_column($data['items'], 'hidden'));
        $this->assertSame('Chapter 3 of 5', $data['place']);
    }

    /**
     * A part whose main chapter is hidden still has a title.
     */
    public function test_part_of_a_hidden_chapter(): void {
        global $DB;

        [$book, $ids] = $this->create_book();
        $DB->set_field('book_chapters', 'hidden', 0, ['id' => $ids[3]]);
        $chapters = book_chapters::create($this->create_page($book, 'book', $ids[4]));
        // The book hides the parts of hidden chapters, or shows them without the number of the chapter.
        foreach ($this->get_titles($chapters->export_for_template($this->get_output())) as $title) {
            $this->assertNotEmpty($title);
            $this->assertStringNotContainsString('x', $title);
        }
    }

    /**
     * The page has the bar before and the way to the next chapter after the content.
     */
    public function test_rendering(): void {
        [$book, $ids] = $this->create_book();
        $output = $this->get_kenda($this->create_page($book, 'book', $ids[0]));
        $this->assertStringContainsString('data-region="kenda-reader"', $output->course_content_header());
        $end = $output->activity_navigation();
        $this->assertSame(1, substr_count($end, 'kenda-chapter-link"'));
        $this->assertStringContainsString('1.1. Part', $end);

        $output = $this->get_kenda($this->create_activity('page'));
        $this->assertStringNotContainsString('kenda-chapter-end', $output->activity_navigation());
    }

    /**
     * If the reader fails, the page is shown without it.
     */
    public function test_failure(): void {
        [$book, $ids] = $this->create_book();
        $page = $this->create_page($book, 'book', $ids[0]);
        $output = new class ($page, RENDERER_TARGET_GENERAL) extends core_renderer {
            #[\Override]
            public function render_from_template($templatename, $context) {
                if ($templatename === 'theme_kenda/reader') {
                    throw new \coding_exception("No {$templatename} today");
                }
                return parent::render_from_template($templatename, $context);
            }
        };
        $this->assertStringNotContainsString('kenda-reader', $output->course_content_header());
        $this->assertDebuggingCalled();
        $this->assertStringNotContainsString('kenda-chapter-end', $output->activity_navigation());
        $this->assertDebuggingNotCalled();
    }

    /**
     * Returns a renderer.
     *
     * @return \renderer_base
     */
    private function get_output(): \renderer_base {
        global $PAGE;
        return $PAGE->get_renderer('core');
    }

    /**
     * Returns the renderer of the theme for a page.
     *
     * @param moodle_page $page The page.
     * @return core_renderer
     */
    private function get_kenda(moodle_page $page): core_renderer {
        return new core_renderer($page, RENDERER_TARGET_GENERAL);
    }

    /**
     * Returns the titles of the chapters.
     *
     * @param array $data Data for a template.
     * @return string[]
     */
    private function get_titles(array $data): array {
        return array_column($data['items'], 'title');
    }
}
