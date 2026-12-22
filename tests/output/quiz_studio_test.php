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

use context_module;
use mod_quiz\output\view_page;
use mod_quiz\quiz_settings;
use moodle_page;
use PHPUnit\Framework\Attributes\CoversClass;
use stdClass;
use theme_kenda\local\shortcuts;
use theme_kenda\local\studios;

/**
 * Tests for what the theme adds to quizzes.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(mod_quiz_renderer::class)]
#[CoversClass(quiz_brief::class)]
#[CoversClass(keys::class)]
#[CoversClass(shortcuts::class)]
#[CoversClass(studios::class)]
final class quiz_studio_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('theme', 'kenda');
    }

    /**
     * Creates a quiz with a question and a text.
     *
     * @param array $settings Settings of the quiz.
     * @return stdClass
     */
    private function create_quiz(array $settings = []): stdClass {
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->create_module('quiz', $settings + ['course' => $course->id, 'timelimit' => 0]);
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category(['contextid' => context_module::instance($quiz->cmid)->id]);
        foreach (['truefalse', 'description'] as $type) {
            quiz_add_quiz_question($generator->create_question($type, null, ['category' => $category->id])->id, $quiz);
        }
        quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
        return $quiz;
    }

    /**
     * Returns the renderer for a page of the quiz.
     *
     * @param stdClass $quiz The quiz.
     * @param string $layout The layout of the page.
     * @return mod_quiz_renderer
     */
    private function get_renderer(stdClass $quiz, string $layout = 'incourse'): mod_quiz_renderer {
        $page = new moodle_page();
        $page->set_url('/mod/quiz/view.php', ['id' => $quiz->cmid]);
        $page->set_cm(get_coursemodule_from_id('quiz', $quiz->cmid));
        $page->set_pagelayout($layout);
        $renderer = $page->get_renderer('mod_quiz', null, RENDERER_TARGET_GENERAL);
        $this->assertInstanceOf(mod_quiz_renderer::class, $renderer);
        return $renderer;
    }

    /**
     * Returns the facts by their label.
     *
     * @param quiz_brief $brief The overview.
     * @return array
     */
    private function get_facts(quiz_brief $brief): array {
        global $PAGE;
        return array_column($brief->export_for_template($PAGE->get_renderer('core'))['facts'], 'value', 'label');
    }

    /**
     * The overview has the questions, the time and the attempts. Messages of access rules are kept.
     */
    public function test_brief(): void {
        $quiz = $this->create_quiz(['timelimit' => 1800, 'attempts' => 3]);
        $context = context_module::instance($quiz->cmid);
        $time = get_string('quiztimelimit', 'quizaccess_timelimit', format_time(1800));

        $brief = new quiz_brief($quiz, $context, [$time, 'From a plugin'], 1);
        $this->assertEquals(['Questions' => 1, 'Time' => '30 mins', 'Attempts' => '1 of 3 used'], $this->get_facts($brief));
        $this->assertSame(['From a plugin'], $brief->get_messages());
    }

    /**
     * People without a time limit do not read about one, and unlimited attempts are not a number.
     */
    public function test_brief_without_limits(): void {
        $quiz = $this->create_quiz(['timelimit' => 1800, 'attempts' => 0]);
        $brief = new quiz_brief($quiz, context_module::instance($quiz->cmid), ['From a plugin', null], null);

        $this->assertEquals(['Questions' => 1], $this->get_facts($brief));
        $this->assertSame(['From a plugin', null], $brief->get_messages());
    }

    /**
     * The start page shows the overview, unless it is switched off.
     */
    public function test_start_page(): void {
        $quiz = $this->create_quiz(['attempts' => 2]);
        $context = context_module::instance($quiz->cmid);
        $view = new view_page();
        $view->numattempts = 1;
        $view->infomessages = ['From a plugin'];
        $view->attempts = [];
        $view->attemptslist = new \mod_quiz\output\list_of_attempts(time());
        $view->preventmessages = [];
        $view->quizhasquestions = true;
        $arguments = [get_course($quiz->course), $quiz, get_coursemodule_from_id('quiz', $quiz->cmid), $context, $view];

        $html = $this->get_renderer($quiz)->view_page(...$arguments);
        $this->assertStringContainsString('kenda-brief', $html);
        $this->assertStringContainsString('1 of 2 used', $html);
        $this->assertSame(1, substr_count($html, 'From a plugin'));

        set_config('studios', 'assign,forum', 'theme_kenda');
        $html = $this->get_renderer($quiz)->view_page(...$arguments);
        $this->assertStringNotContainsString('kenda-', $html);
        $this->assertStringContainsString('From a plugin', $html);
    }

    /**
     * If something fails, the quiz shows what it shows without Kenda.
     */
    public function test_start_page_after_failure(): void {
        $quiz = $this->create_quiz();
        $renderer = $this->get_renderer($quiz);
        // The overview only works with the context of an activity.
        $html = $renderer->view_information(
            $quiz,
            get_coursemodule_from_id('quiz', $quiz->cmid),
            \context_course::instance($quiz->course),
            ['From a plugin'],
        );

        $this->assertDebuggingCalled();
        $this->assertStringContainsString('From a plugin', $html);
        $this->assertStringNotContainsString('kenda-', $html);
    }

    /**
     * Attempts have the list of keys. Exams do not, and sequential quizzes have no keys that leave the page.
     */
    public function test_attempt(): void {
        $cases = [
            ['free', 'incourse', true, true],
            ['sequential', 'incourse', true, false],
            ['free', 'secure', false, false],
        ];
        foreach ($cases as [$navigation, $layout, $haskeys, $turnpages]) {
            $quiz = $this->create_quiz(['navmethod' => $navigation]);
            $student = $this->getDataGenerator()->create_and_enrol(get_course($quiz->course));
            $this->setUser($student);
            $quizobj = quiz_settings::create($quiz->id, $student->id);
            $attempt = quiz_prepare_and_start_new_attempt($quizobj, 1, null);
            $attemptobj = \mod_quiz\quiz_attempt::create($attempt->id);

            $slots = $attemptobj->get_slots(0);
            $html = $this->get_renderer($quiz, $layout)->attempt_form($attemptobj, 0, $slots, $attempt->id, -1);
            $this->assertStringContainsString('id="responseform"', $html);
            $this->assertSame($haskeys, str_contains($html, 'data-action="kenda-keys-toggle"'), $layout);
            $this->assertSame($turnpages, str_contains($html, get_string('keysprevious', 'theme_kenda')), $navigation);
            $this->assertStringNotContainsString(' checked>', strstr($html, 'kenda-keys-toggle') ?: '');
        }
    }

    /**
     * The keys are off until the person switches them on.
     */
    public function test_shortcuts(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertFalse(shortcuts::are_on());
        set_user_preference(shortcuts::PREFERENCE, 1);
        $this->assertTrue(shortcuts::are_on());
    }

    /**
     * Everything is on by default, and all of it can be switched off.
     */
    public function test_setting(): void {
        unset_config('studios', 'theme_kenda');
        $this->assertTrue(studios::is_enabled(studios::QUIZ));
        set_config('studios', 'quiz', 'theme_kenda');
        $this->assertTrue(studios::is_enabled(studios::QUIZ));
        $this->assertFalse(studios::is_enabled(studios::FORUM));
        set_config('studios', '', 'theme_kenda');
        $this->assertFalse(studios::is_enabled(studios::QUIZ));
    }
}
