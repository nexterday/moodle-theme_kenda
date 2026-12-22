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

    /**
     * Creates a page with two headings and enough text to scroll.
     *
     * @Given a page to read :name exists in course :course
     * @param string $name Name of the activity.
     * @param string $course Short name of the course.
     */
    public function a_page_to_read_exists_in_course(string $name, string $course): void {
        global $DB;

        $text = '<p>' . str_repeat('Every cell has a job to do. ', 14) . '</p>';
        testing_util::get_data_generator()->create_module('page', [
            'course' => $DB->get_field('course', 'id', ['shortname' => $course], MUST_EXIST),
            'name' => $name,
            'content' => '<h3>Overview</h3>' . str_repeat($text, 3) . '<h3>Walls</h3>' . str_repeat($text, 4),
            'contentformat' => FORMAT_HTML,
        ]);
    }

    /**
     * Checks that a link to a heading does not hide it behind the bar.
     *
     * @Then the heading :text should be right below the reader
     * @param string $text The heading.
     */
    public function the_heading_should_be_right_below_the_reader(string $text): void {
        $text = json_encode($text);
        $this->spin(function () use ($text): bool {
            $distance = $this->evaluate_script(
                "[...document.querySelectorAll('[role=main] h3')].find((heading) => heading.textContent === {$text})"
                    . ".getBoundingClientRect().top - document.querySelector('.kenda-reader').getBoundingClientRect().bottom",
            );
            if ($distance < 0 || $distance > 60) {
                throw new ExpectationException("The distance is {$distance} pixels.", $this->getSession());
            }
            return true;
        });
    }

    /**
     * Checks that people can read while they write.
     *
     * @Then the notes should not cover the text
     */
    public function the_notes_should_not_cover_the_text(): void {
        $covered = $this->evaluate_script(
            "document.querySelector('[role=main] p').getBoundingClientRect().right"
                . " - document.querySelector('.kenda-notes').getBoundingClientRect().left",
        );
        if ($covered > 0) {
            throw new ExpectationException("The notes cover {$covered} pixels of the text.", $this->getSession());
        }
    }

    /**
     * Checks that the browser got the file of a font.
     *
     * @Then the font :name should be loaded
     * @param string $name The name of the font.
     */
    public function the_font_should_be_loaded(string $name): void {
        $name = json_encode($name);
        $this->spin(function () use ($name): bool {
            $loaded = $this->evaluate_script(
                "[...document.fonts].some((font) => font.family.replace(/[\"']/g, '') === {$name} && font.status === 'loaded')",
            );
            if (!$loaded) {
                throw new ExpectationException("The font {$name} is not loaded.", $this->getSession());
            }
            return true;
        });
    }

    /**
     * Replaces the voices of the browser, which has none in tests.
     *
     * @Given /^this device has a voice (?P<kind>of its own|from a service only)$/
     * @param string $kind Whether the voice works without a service.
     */
    public function this_device_has_a_voice(string $kind): void {
        $local = json_encode($kind === 'of its own');
        $this->execute_script(<<<JS
            (() => {
                const synthesis = window.speechSynthesis;
                window.SpeechSynthesisUtterance = class extends EventTarget {
                    constructor(text) {
                        super();
                        this.text = text;
                    }
                };
                synthesis.getVoices = () => [{lang: 'en-GB', localService: {$local}, default: true}];
                synthesis.speak = () => null;
                synthesis.dispatchEvent(new Event('voiceschanged'));
            })();
            JS);
    }

    /**
     * Presses an arrow key while nothing on the page has the focus.
     *
     * @When I press the arrow key :direction on the page
     * @param string $direction left or right.
     */
    public function i_press_the_arrow_key_on_the_page(string $direction): void {
        $this->execute_script('document.activeElement.blur();');
        $key = $direction === 'left' ? behat_keys::ARROW_LEFT : behat_keys::ARROW_RIGHT;
        behat_base::type_keys($this->getSession(), [$key]);
        $this->wait_for_pending_js();
    }

    /**
     * Checks that two elements share a row and do not overlap.
     *
     * @Then the :first element should be next to :second
     * @param string $first CSS selector of the element that comes first.
     * @param string $second CSS selector of the other element.
     */
    public function the_element_should_be_next_to(string $first, string $second): void {
        [$first, $second] = [json_encode($first), json_encode($second)];
        $isnext = $this->evaluate_script(<<<JS
            return (() => {
                const [a, b] = [{$first}, {$second}].map((selector) => document.querySelector(selector).getBoundingClientRect());
                return Math.abs(a.top - b.top) < 1 && a.right <= b.left;
            })();
            JS);
        if (!$isnext) {
            throw new ExpectationException('The elements are not next to each other', $this->getSession());
        }
    }

    /**
     * Lets every change of the course page fail from now on.
     *
     * @Given the site refuses changes on the course page
     */
    public function the_site_refuses_changes_on_the_course_page(): void {
        $this->execute_script(<<<'JS'
            // Older versions of Moodle ask with jQuery, newer ones without it.
            const change = (url) => String(url).includes('core_courseformat_update_course')
                ? M.cfg.wwwroot + '/theme/kenda/pix/screenshot.png' : url;
            const original = window.fetch;
            window.fetch = (request, options) => original.call(window, change(request), options);
            require(['jquery'], ($) => $.ajaxPrefilter((options) => {
                options.url = change(options.url);
            }));
        JS);
        $this->wait_for_pending_js();
    }

    /**
     * Presses a command of an activity and looks at the page before the site can answer.
     *
     * @When hiding the activity :name shows before the site has answered
     * @param string $name Name of the activity.
     */
    public function hiding_the_activity_shows_at_once(string $name): void {
        $name = json_encode($name);
        $this->wait_for_pending_js();
        $shown = $this->evaluate_script(<<<JS
            return (() => {
                const activity = [...document.querySelectorAll('.course-content [data-for="cmitem"]')]
                    .find((item) => item.textContent.includes({$name}));
                activity.querySelector('[data-action="cmHide"]').click();
                return activity.querySelector('.activity-item').classList.contains('hiddenactivity');
            })();
        JS);
        if (!$shown) {
            throw new ExpectationException('The page waits for the site', $this->getSession());
        }
        $this->wait_for_pending_js();
    }

    /**
     * Checks the order of the activities of a section.
     *
     * @Then the activities of section :number should be :names
     * @param int $number Number of the section.
     * @param string $names The names, separated by a comma.
     */
    public function the_activities_of_section_should_be(int $number, string $names): void {
        $this->spin(function () use ($number, $names): bool {
            $found = $this->evaluate_script(<<<JS
                return [...document.querySelectorAll('.course-content [data-for="section"][data-number="{$number}"] .activityname')]
                    .map((name) => (name.querySelector('.instancename')?.firstChild ?? name).textContent.trim()).join(', ');
            JS);
            if ($found !== $names) {
                throw new ExpectationException("The activities are: {$found}", $this->getSession());
            }
            return true;
        });
    }
}
