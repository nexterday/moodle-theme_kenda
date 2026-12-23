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

use context_system;
use core\context;
use moodle_page;
use PHPUnit\Framework\Attributes\CoversClass;
use stdClass;
use theme_kenda\hook\build_shell;
use theme_kenda\local\shell_config;

/**
 * Tests for what the theme adds to discussions.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(mod_forum_renderer::class)]
final class forum_studio_test extends \advanced_testcase {
    /** @var stdClass The course. */
    private stdClass $course;

    /** @var stdClass The forum. */
    private stdClass $forum;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('theme', 'kenda');
        $this->course = $this->getDataGenerator()->create_course();
        $this->forum = $this->getDataGenerator()->create_module('forum', ['course' => $this->course->id]);
    }

    /**
     * Creates a post as the forum hands it to the template.
     *
     * @param stdClass|null $author The author, null if the post is deleted.
     * @param stdClass[] $replies The replies.
     * @return stdClass
     */
    private function create_post(?stdClass $author, array $replies = []): stdClass {
        return (object) [
            'id' => 1,
            'subject' => 'Cells',
            'timecreated' => 1000000000,
            'isdeleted' => !$author,
            'author' => (object) ['id' => $author?->id, 'fullname' => 'Someone'],
            'html' => ['authorsubheading' => $author ? "by {$author->username}" : null],
            'capabilities' => ['view' => true],
            'urls' => [],
            'replies' => $replies,
            'hasreplies' => (bool) $replies,
        ];
    }

    /**
     * Renders posts.
     *
     * @param stdClass[] $posts The posts.
     * @param string $template The template.
     * @param context|null $context The context of the page, null for the forum.
     * @return string
     */
    private function render(array $posts, string $template = 'forum_discussion_nested_posts', ?context $context = null): string {
        global $PAGE;

        $page = new moodle_page();
        $page->set_url('/mod/forum/discuss.php');
        if ($context) {
            $page->set_context($context);
        } else {
            $page->set_cm(get_fast_modinfo($this->course)->get_cm($this->forum->cmid));
        }
        $PAGE = $page;
        $renderer = $page->get_renderer('mod_forum', null, RENDERER_TARGET_GENERAL);
        $this->assertInstanceOf(mod_forum_renderer::class, $renderer);
        return $renderer->render_from_template("mod_forum/{$template}", ['posts' => $posts]);
    }

    /**
     * Teachers are marked in all replies, whatever their role is called. Students are not.
     */
    public function test_teachers_are_marked(): void {
        $generator = $this->getDataGenerator();
        $student = $generator->create_and_enrol($this->course, 'student');
        $tutor = $generator->create_and_enrol($this->course, 'teacher');
        $roleid = $generator->create_role(['shortname' => 'mentor']);
        assign_capability('moodle/grade:viewall', CAP_ALLOW, $roleid, context_system::instance());
        $mentor = $generator->create_and_enrol($this->course, 'mentor');

        $html = $this->render([$this->create_post($student, [
            $this->create_post($tutor, [$this->create_post($student), $this->create_post(null)]),
            $this->create_post($mentor),
        ])]);

        $this->assertSame(2, substr_count($html, 'kenda-forum-teacher'));
        foreach ([$tutor, $mentor] as $teacher) {
            $this->assertMatchesRegularExpression("/by {$teacher->username} <span class=\"kenda-forum-teacher\"/", $html);
        }
    }

    /**
     * The mark has the word that the navigation of the page uses.
     */
    public function test_word_for_teachers(): void {
        $this->setAdminUser();
        $this->redirectHook(build_shell::class, fn(build_shell $hook) => $hook->set_config(
            new shell_config(items: $hook->get_config()->items, terms: ['teacher' => 'Coach &amp; guide']),
        ));
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');

        $html = $this->render([$this->create_post($teacher)]);
        $this->assertStringContainsString('<span class="kenda-forum-teacher">Coach &amp; guide</span>', $html);
    }

    /**
     * A person who teaches another course is a student here.
     */
    public function test_teacher_of_another_course(): void {
        $person = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->getDataGenerator()->create_and_enrol($this->getDataGenerator()->create_course(), 'editingteacher');
        $other = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($person->id, $other->id, 'editingteacher');

        $this->assertStringNotContainsString('kenda-', $this->render([$this->create_post($person)]));
    }

    /**
     * Other templates, pages outside a forum and sites that switched it off stay as they are.
     */
    public function test_pages_without(): void {
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $html = $this->render([$this->create_post($teacher)], 'forum_discussion_nested_posts', context_system::instance());
        $this->assertStringNotContainsString('kenda-', $html);

        set_config('studio_forum', '0', 'theme_kenda');
        $this->assertStringNotContainsString('kenda-', $this->render([$this->create_post($teacher)]));
    }
}
