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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;

/**
 * Behat steps for the Kenda theme.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_theme_kenda extends behat_base {
    /**
     * Leaves a mark in the page that a frame shows. It is gone as soon as the frame loads something.
     *
     * @Given I mark the content of the :selector frame
     * @param string $selector CSS selector of the frame.
     */
    public function i_mark_the_content_of_the_frame(string $selector): void {
        $selector = json_encode($selector);
        $this->spin(function () use ($selector): bool {
            $ready = $this->evaluate_script(
                "(() => { const frame = document.querySelector({$selector}); const inside = frame && frame.contentDocument;"
                    . " return !!inside && inside.readyState === 'complete' && inside.location.href !== 'about:blank'; })()",
            );
            if (!$ready) {
                throw new ExpectationException('The frame is not ready.', $this->getSession());
            }
            return true;
        });
        $this->execute_script("document.querySelector({$selector}).contentWindow.kendaMark = 1;");
    }

    /**
     * Checks that a frame still shows the page that was marked.
     *
     * @Then the :selector frame should not have been loaded again
     * @param string $selector CSS selector of the frame.
     */
    public function the_frame_should_not_have_been_loaded_again(string $selector): void {
        $selector = json_encode($selector);
        if (!$this->evaluate_script("document.querySelector({$selector}).contentWindow.kendaMark === 1")) {
            throw new ExpectationException('The frame was loaded again.', $this->getSession());
        }
    }

    /**
     * Checks that nothing around the content of the page changes the coordinates in it.
     *
     * @Then the content of the page should have its own coordinates
     */
    public function the_content_of_the_page_should_have_its_own_coordinates(): void {
        $found = $this->evaluate_script(<<<'JS'
            (() => {
                const found = [];
                for (let element = document.querySelector('#region-main'); element; element = element.parentElement) {
                    const style = getComputedStyle(element);
                    ['transform', 'translate', 'rotate', 'scale', 'filter', 'backdropFilter', 'perspective'].forEach((name) => {
                        if (style[name] && style[name] !== 'none') {
                            found.push(`${element.tagName}#${element.id} ${name}: ${style[name]}`);
                        }
                    });
                    if (style.zoom && !['1', 'normal'].includes(style.zoom)) {
                        found.push(`${element.tagName}#${element.id} zoom: ${style.zoom}`);
                    }
                }
                return found.join(', ');
            })()
            JS);
        if ($found) {
            throw new ExpectationException("Something changes the coordinates: {$found}", $this->getSession());
        }
    }

    /**
     * Changes the time that is left in the attempt, as the quiz does when a teacher extends it.
     *
     * @When the quiz has :seconds seconds left
     * @param int $seconds The time.
     */
    public function the_quiz_has_seconds_left(int $seconds): void {
        $this->execute_script("M.mod_quiz.timer.updateEndTime({$seconds});");
    }

    /**
     * Presses a key while no field has the focus, or while the element that has it does not take text.
     *
     * @When I press the key :key on the page
     * @param string $key The character.
     */
    public function i_press_the_key_on_the_page(string $key): void {
        $this->execute_script(
            "if (document.activeElement.closest('[data-region=\"kenda-keys\"]')) { document.activeElement.blur(); }",
        );
        behat_base::type_keys($this->getSession(), [$key]);
        $this->wait_for_pending_js();
    }

    /**
     * Checks which answer of the only question on the page is chosen.
     *
     * @Then answer :number of the question should be chosen
     * @param int $number The place of the answer, 0 if none is chosen.
     */
    public function answer_of_the_question_should_be_chosen(int $number): void {
        $found = (int) $this->evaluate_script(
            "[...document.querySelectorAll('.que .answer input[type=radio]')].findIndex((input) => input.checked) + 1",
        );
        if ($found !== $number) {
            throw new ExpectationException("Answer {$found} is chosen.", $this->getSession());
        }
    }
}
