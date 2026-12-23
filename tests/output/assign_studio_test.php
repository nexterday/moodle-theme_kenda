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

use mod_assign\output\assign_submission_status;
use moodle_page;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/assign/locallib.php');
require_once($CFG->dirroot . '/mod/assign/tests/generator.php');

/**
 * Tests for what the theme adds to assignments.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(mod_assign_renderer::class)]
#[CoversClass(assign_steps::class)]
#[CoversClass(assign_checklist::class)]
final class assign_studio_test extends \advanced_testcase {
    use \mod_assign_test_generator;

    /** @var stdClass The course. */
    private stdClass $course;

    /** @var stdClass A student. */
    private stdClass $student;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('theme', 'kenda');
        $this->course = $this->getDataGenerator()->create_course();
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($this->student);
    }

    /**
     * Returns the renderer for a page of the assignment.
     *
     * @param \assign $assign The assignment.
     * @return mod_assign_renderer
     */
    private function get_renderer(\assign $assign): mod_assign_renderer {
        $page = new moodle_page();
        $page->set_url('/mod/assign/view.php', ['id' => $assign->get_course_module()->id]);
        $page->set_cm($assign->get_course_module());
        $renderer = $page->get_renderer('mod_assign', null, RENDERER_TARGET_GENERAL);
        $this->assertInstanceOf(mod_assign_renderer::class, $renderer);
        return $renderer;
    }

    /**
     * Returns the status of the submission of the student.
     *
     * @param \assign $assign The assignment.
     * @return assign_submission_status
     */
    private function get_status(\assign $assign): assign_submission_status {
        global $PAGE;
        // The assignment looks at the address of the global page.
        $PAGE->set_url('/mod/assign/view.php', ['id' => $assign->get_course_module()->id]);
        return $assign->get_assign_submission_status_renderable($this->student, true);
    }

    /**
     * Data for test_steps.
     *
     * @return array[]
     */
    public static function steps_provider(): array {
        $all = ['work', 'submit', 'marking', 'feedback'];
        return [
            'Nothing yet' => ['new', 'notgraded', true, false, true, $all, 0],
            'Draft without a button' => ['draft', 'notgraded', true, false, true, $all, 0],
            'Draft with a button' => ['draft', 'notgraded', true, true, true, $all, 1],
            'Handed in' => ['submitted', 'notgraded', true, false, true, $all, 2],
            'In marking' => ['submitted', 'inmarking', true, false, true, $all, 2],
            'Graded' => ['submitted', 'graded', true, false, true, $all, 4],
            'Released' => ['submitted', 'released', true, false, true, $all, 4],
            'Another attempt' => ['reopened', 'notgraded', true, false, true, $all, 0],
            'Without a grade' => ['submitted', 'notgraded', true, false, false, ['work', 'submit'], 2],
            'Graded without work' => ['new', 'graded', true, false, true, [], 0],
            'Elsewhere' => ['new', 'notgraded', false, false, true, ['work', 'marking', 'feedback'], 0],
            'Elsewhere, in review' => ['new', 'inreview', false, false, true, ['work', 'marking', 'feedback'], 1],
            'Elsewhere, graded' => ['new', 'graded', false, false, true, ['work', 'marking', 'feedback'], 3],
        ];
    }

    /**
     * The steps follow the submission and the grading.
     *
     * @param string $submission Status of the submission.
     * @param string $grading Status of the grading.
     * @param bool $enabled Whether work is handed in here.
     * @param bool $cansubmit Whether there is a button to hand in the draft.
     * @param bool $hasgrade Whether there is a grade.
     * @param string[] $steps The steps.
     * @param int $current The current one.
     */
    #[DataProvider('steps_provider')]
    public function test_steps(
        string $submission,
        string $grading,
        bool $enabled,
        bool $cansubmit,
        bool $hasgrade,
        array $steps,
        int $current,
    ): void {
        $status = $this->get_status($this->create_instance($this->course));
        $status->submission = (object) ['status' => $submission];
        $status->gradingstatus = $grading;
        $status->submissionsenabled = $enabled;
        $status->cansubmit = $cansubmit;

        $this->assertSame([$steps, $current], (new assign_steps($status, $hasgrade))->get_steps());
    }

    /**
     * In a group, the submission of the group counts.
     */
    public function test_steps_of_a_group(): void {
        $status = $this->get_status($this->create_instance($this->course));
        $status->submissionsenabled = true;
        $status->teamsubmissionenabled = true;
        $status->submission = (object) ['status' => 'new'];
        $status->teamsubmission = (object) ['status' => 'submitted'];

        $this->assertSame(2, (new assign_steps($status, true))->get_steps()[1]);
    }

    /**
     * Students see the steps above their status. Graders do not, and nobody does if it is switched off.
     */
    public function test_status_output(): void {
        $assign = $this->create_instance($this->course, ['assignsubmission_onlinetext_enabled' => 1]);
        $status = $this->get_status($assign);

        $html = $this->get_renderer($assign)->render($status);
        $this->assertStringContainsString('aria-current="step"', $html);
        $this->assertStringContainsString('submissionstatustable', $html);

        $status->view = assign_submission_status::GRADER_VIEW;
        $this->assertStringNotContainsString('kenda-', $this->get_renderer($assign)->render($status));

        $status->view = assign_submission_status::STUDENT_VIEW;
        set_config('studio_assign', '0', 'theme_kenda');
        $this->assertStringNotContainsString('kenda-', $this->get_renderer($assign)->render($status));
    }

    /**
     * An assignment without a grade ends when it is handed in.
     */
    public function test_status_output_without_grade(): void {
        $assign = $this->create_instance($this->course, ['assignsubmission_onlinetext_enabled' => 1, 'grade' => 0]);
        $html = $this->get_renderer($assign)->render($this->get_status($assign));

        $this->assertStringContainsString(get_string('step_submit', 'theme_kenda'), $html);
        $this->assertStringNotContainsString(get_string('step_marking', 'theme_kenda'), $html);
    }

    /**
     * Returns the criteria that a student gets to check.
     *
     * @param \assign $assign The assignment.
     * @return array[]
     */
    private function get_criteria(\assign $assign): array {
        global $PAGE;
        $checklist = assign_checklist::create($assign->get_context());
        return $checklist->export_for_template($PAGE->get_renderer('core'))['criteria'];
    }

    /**
     * Sets an option of the grading form.
     *
     * @param \assign $assign The assignment.
     * @param array $options The options.
     */
    private function set_options(\assign $assign, array $options): void {
        global $DB;
        $area = $DB->get_field('grading_areas', 'id', ['contextid' => $assign->get_context()->id]);
        $DB->set_field('grading_definitions', 'options', json_encode($options), ['areaid' => $area]);
    }

    /**
     * A rubric becomes a list to check, but only if students may see it before grading.
     */
    public function test_rubric(): void {
        $assign = $this->create_instance($this->course);
        $this->assertNull(assign_checklist::create($assign->get_context()));

        $this->setAdminUser();
        $this->getDataGenerator()->get_plugin_generator('gradingform_rubric')
            ->get_test_rubric($assign->get_context(), 'mod_assign', 'submissions');
        $this->setUser($this->student);

        $this->set_options($assign, ['alwaysshowdefinition' => 1]);
        $criteria = $this->get_criteria($assign);
        $this->assertSame(['Spelling is important', 'Pictures'], array_column($criteria, 'name'));
        $this->assertSame('No mistakes', $criteria[0]['hint']);

        $this->set_options($assign, ['alwaysshowdefinition' => 0]);
        $this->assertSame([], $this->get_criteria($assign));
    }

    /**
     * A marking guide becomes a list as well, without the notes for graders.
     */
    public function test_guide(): void {
        $assign = $this->create_instance($this->course);
        $this->setAdminUser();
        $this->getDataGenerator()->get_plugin_generator('gradingform_guide')
            ->get_test_guide($assign->get_context(), 'mod_assign', 'submissions');
        $this->setUser($this->student);
        $this->set_options($assign, ['alwaysshowdefinition' => 1]);

        $criteria = $this->get_criteria($assign);
        $this->assertSame(['Spelling mistakes', 'Pictures'], array_column($criteria, 'name'));
        $this->assertSame('Full marks will be given for no spelling mistakes.', $criteria[0]['hint']);
        $this->assertStringNotContainsString('Deduct', json_encode($criteria));
    }

    /**
     * Forms other than the one for the submission stay as they are.
     */
    public function test_other_forms(): void {
        $assign = $this->create_instance($this->course);
        $form = $this->createStub(\moodleform::class);
        $html = $this->get_renderer($assign)->render(new \assign_form('quickgradingform', $form));
        $this->assertStringNotContainsString('kenda-', $html);
    }
}
