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

use mod_quiz\output\view_page;
use theme_kenda\local\studios;

/**
 * Renderer of quizzes. It adds to what the quiz shows, and leaves questions as they are.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_quiz_renderer extends \mod_quiz\output\renderer {
    use enhancement;

    /** @var view_page|null What the start page of the quiz knows about the person. */
    private ?view_page $view = null;

    #[\Override]
    public function view_page($course, $quiz, $cm, $context, $viewobj) {
        $this->view = $viewobj;
        return parent::view_page($course, $quiz, $cm, $context, $viewobj);
    }

    #[\Override]
    public function view_information($quiz, $cm, $context, $messages, bool $quizhasquestions = false) {
        $original = fn(array $messages) => parent::view_information($quiz, $cm, $context, $messages, $quizhasquestions);
        return $this->enhance(studios::QUIZ, function () use ($quiz, $context, $messages, $original): string {
            $used = $this->view ? (int) $this->view->numattempts : null;
            $brief = new quiz_brief($quiz, $context, $messages, $used);
            $data = $brief->export_for_template($this);
            if (!$data['hasfacts']) {
                return $original($messages);
            }
            return $this->render_from_template(
                'theme_kenda/quiz_brief',
                $data + ['details' => $original($brief->get_messages())],
            );
        }, fn() => $original($messages));
    }

    #[\Override]
    public function attempt_form($attemptobj, $page, $slots, $id, $nextpage) {
        $html = parent::attempt_form($attemptobj, $page, $slots, $id, $nextpage);
        // Exams have their own page, and no keys that could change an answer by accident.
        if ($this->page->pagelayout === 'secure') {
            return $html;
        }
        return $this->enhance(studios::QUIZ, function () use ($attemptobj, $html): string {
            // There is no way back in a sequential quiz, so a single key must not leave the page.
            $keys = new keys(keys::QUIZ, $attemptobj->get_quiz()->navmethod === QUIZ_NAVMETHOD_FREE);
            return \core\output\html_writer::div($html, 'kenda-attempt')
                . $this->render_from_template('theme_kenda/keys', $keys->export_for_template($this));
        }, fn() => $html);
    }
}
