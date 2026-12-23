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
use core\clock;
use core\di;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use mod_quiz\question\bank\qbank_helper;
use question_bank;
use stdClass;

/**
 * What to expect from a quiz: how many questions, how much time and how many attempts.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quiz_brief implements renderable, templatable {
    /** @var string|null What the quiz itself says about the time limit, null if there is none for this person. */
    private readonly ?string $timemessage;

    /**
     * Creates the overview.
     *
     * @param stdClass $quiz The quiz, with the overrides of the person.
     * @param context_module $context The context of the quiz.
     * @param array $messages What the quiz and its access rules tell the person.
     * @param int|null $used How many attempts the person has started, null if that is not known.
     */
    public function __construct(
        /** @var stdClass The quiz, with the overrides of the person. */
        private readonly stdClass $quiz,
        /** @var context_module The context of the quiz. */
        private readonly context_module $context,
        /** @var array What the quiz and its access rules tell the person. */
        private readonly array $messages,
        /** @var int|null How many attempts the person has started, null if that is not known. */
        private readonly ?int $used,
    ) {
        // The access rule knows for whom the limit counts, so its message decides.
        $message = $quiz->timelimit
            ? get_string('quiztimelimit', 'quizaccess_timelimit', format_time($quiz->timelimit))
            : null;
        $this->timemessage = in_array($message, $messages, true) ? $message : null;
    }

    /**
     * Returns the messages that the overview does not already contain. Those of plugins are always among them.
     *
     * @return array
     */
    public function get_messages(): array {
        return array_values(array_filter($this->messages, fn($message) => $message !== $this->timemessage || $message === null));
    }

    /**
     * Returns the data for the template.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $facts = [];
        if ($this->shows_questions() && ($count = $this->count_questions())) {
            $facts[] = ['label' => get_string('questions', 'quiz'), 'value' => $count];
        }
        if ($this->timemessage !== null) {
            $facts[] = ['label' => get_string('brieftime', 'theme_kenda'), 'value' => format_time($this->quiz->timelimit)];
        }
        if ($allowed = (int) $this->quiz->attempts) {
            $facts[] = [
                'label' => get_string('attempts', 'quiz'),
                'value' => $this->used === null
                    ? $allowed
                    : get_string('briefattempts', 'theme_kenda', ['used' => $this->used, 'allowed' => $allowed]),
            ];
        }
        return ['facts' => $facts, 'hasfacts' => (bool) $facts];
    }

    /**
     * Tells whether the person may know the number of questions: when the quiz is open for them, or if they prepare it.
     *
     * @return bool
     */
    private function shows_questions(): bool {
        if (has_capability('mod/quiz:preview', $this->context)) {
            return true;
        }
        return $this->used !== null && (int) $this->quiz->timeopen <= di::get(clock::class)->time();
    }

    /**
     * Counts the questions, without texts between them.
     *
     * @return int
     */
    private function count_questions(): int {
        global $CFG;

        require_once($CFG->libdir . '/questionlib.php');
        $slots = qbank_helper::get_question_structure((int) $this->quiz->id, $this->context);
        return count(array_filter($slots, fn(stdClass $slot) => !question_bank::is_qtype_installed($slot->qtype)
            || question_bank::get_qtype($slot->qtype)->is_real_question_type()));
    }
}
