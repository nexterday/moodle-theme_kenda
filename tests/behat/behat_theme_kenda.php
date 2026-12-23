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
     * Puts a note into the browser, as version 0.10 of the theme did.
     *
     * @Given this browser has the note :text of :username from an earlier version
     * @param string $text The note.
     * @param string $username The person.
     */
    public function this_browser_has_the_note(string $text, string $username): void {
        global $CFG;

        $site = json_encode("theme_kenda:{$CFG->wwwroot}");
        $note = json_encode([
            'userid' => (int) \core_user::get_user_by_username($username, 'id', null, MUST_EXIST)->id,
            'courseid' => 2,
            'cmid' => 3,
            'course' => 'Biology',
            'activity' => 'Cells',
            'section' => 'Walls',
            'time' => 1766000000000,
            'text' => $text,
        ]);
        $this->execute_script(<<<JS
            const request = indexedDB.open({$site}, 1);
            request.onupgradeneeded = () => {
                const store = request.result.createObjectStore('notes', {keyPath: 'id', autoIncrement: true});
                store.createIndex('course', ['userid', 'courseid']);
            };
            request.onsuccess = () => {
                const transaction = request.result.transaction('notes', 'readwrite');
                transaction.objectStore('notes').add({$note});
                transaction.oncomplete = () => {
                    request.result.close();
                    window.kendaNote = true;
                };
            };
            JS);
        $this->spin(function (): bool {
            if (!$this->evaluate_script('window.kendaNote === true')) {
                throw new ExpectationException('The note is not saved.', $this->getSession());
            }
            return true;
        });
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
     * Checks that nothing stays at the bottom of the window, where it could cover the buttons of forms and of plugins.
     *
     * @Then Kenda should have nothing at the bottom of the window
     */
    public function kenda_should_have_nothing_at_the_bottom(): void {
        $found = $this->evaluate_script(<<<'JS'
            [...document.querySelectorAll('[class*="kenda-"]:not(html):not(body)')].filter((element) => {
                const style = getComputedStyle(element);
                const box = element.getBoundingClientRect();
                return ['fixed', 'sticky'].includes(style.position) && box.height > 0 && box.height < innerHeight / 2
                    && box.bottom > innerHeight - 100;
            }).map((element) => element.className).join(', ')
            JS);
        if ($found) {
            throw new ExpectationException("These are at the bottom: {$found}", $this->getSession());
        }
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

    /**
     * Checks that nothing covers an element that lies over the page, and that all of it is in the window.
     *
     * @Then :selector should be the top element in its corners
     * @param string $selector CSS selector of the element.
     */
    public function should_be_the_top_element(string $selector): void {
        $name = json_encode($selector);
        $this->spin(function () use ($name, $selector): bool {
            $problem = $this->evaluate_script(<<<JS
                return (() => {
                    const element = document.querySelector({$name});
                    const box = element.getBoundingClientRect();
                    if (box.left < -1 || box.top < -1 || box.right > innerWidth + 1 || box.bottom > innerHeight + 1) {
                        return 'is not completely in the window: ' + JSON.stringify(box);
                    }
                    const points = [[box.left + 12, box.top + 12], [box.right - 12, box.top + 12],
                        [box.left + 12, box.bottom - 12], [box.right - 12, box.bottom - 12]];
                    const covers = points.map(([x, y]) => document.elementFromPoint(x, y)).filter((top) => !element.contains(top));
                    return covers.map((top) => 'is covered by ' + (top?.outerHTML ?? 'nothing').slice(0, 200)).join(', ');
                })();
                JS);
            if ($problem) {
                throw new ExpectationException("{$selector} {$problem}", $this->getSession());
            }
            return true;
        });
    }
}
