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

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use mod_assign\output\assign_submission_status;

/**
 * The way of an assignment from the first draft to the feedback, for the person who hands it in.
 *
 * It only knows what the table with the status of the submission shows as well.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assign_steps implements renderable, templatable {
    /** @var string[] States of the marking workflow in which somebody is at work. */
    private const MARKING = [
        ASSIGN_MARKING_WORKFLOW_STATE_INMARKING,
        ASSIGN_MARKING_WORKFLOW_STATE_READYFORREVIEW,
        ASSIGN_MARKING_WORKFLOW_STATE_INREVIEW,
        ASSIGN_MARKING_WORKFLOW_STATE_READYFORRELEASE,
    ];

    /**
     * Creates the steps.
     *
     * @param assign_submission_status $status The status of the submission.
     * @param bool $hasgrade Whether the assignment is graded at all.
     */
    public function __construct(
        /** @var assign_submission_status The status of the submission. */
        private readonly assign_submission_status $status,
        /** @var bool Whether the assignment is graded at all. */
        private readonly bool $hasgrade,
    ) {
    }

    /**
     * Returns the names of the steps, and the one the person is at.
     *
     * @return array The names, and an index in them. The index is the number of steps if all are done.
     */
    public function get_steps(): array {
        $submission = $this->status->teamsubmissionenabled ? $this->status->teamsubmission : $this->status->submission;
        $state = $submission->status ?? ASSIGN_SUBMISSION_STATUS_NEW;
        $issubmitted = $state === ASSIGN_SUBMISSION_STATUS_SUBMITTED;
        $isgraded = in_array(
            $this->status->gradingstatus,
            [ASSIGN_GRADING_STATUS_GRADED, ASSIGN_MARKING_WORKFLOW_STATE_RELEASED],
            true,
        );

        // Work that is not handed in here, such as a talk.
        if (!$this->status->submissionsenabled) {
            $steps = $this->hasgrade ? ['work', 'marking', 'feedback'] : [];
            $current = in_array($this->status->gradingstatus, self::MARKING, true) ? 1 : 0;
            return [$steps, $isgraded ? count($steps) : $current];
        }
        // A grade without a submission does not fit into the steps.
        if ($isgraded && !$issubmitted) {
            return [[], 0];
        }

        $steps = $this->hasgrade ? ['work', 'submit', 'marking', 'feedback'] : ['work', 'submit'];
        if ($issubmitted) {
            return [$steps, $isgraded ? count($steps) : 2];
        }
        // A draft that still has to be handed in with a button.
        return [$steps, $state === ASSIGN_SUBMISSION_STATUS_DRAFT && $this->status->cansubmit ? 1 : 0];
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        [$steps, $current] = $this->get_steps();
        return [
            'hassteps' => (bool) $steps,
            'steps' => array_map(fn(int $index, string $step) => [
                'number' => $index + 1,
                'label' => get_string("step_{$step}", 'theme_kenda'),
                'done' => $index < $current,
                'current' => $index === $current,
            ], array_keys($steps), $steps),
        ];
    }
}
