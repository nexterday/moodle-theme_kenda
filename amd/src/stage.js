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

/**
 * The focus view of an activity.
 *
 * It only opens with its button. Only classes change, and nothing moves to another place in the page: a frame that moves
 * would load its content again.
 *
 * @module     theme_kenda/stage
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SELECTORS = {
    enter: '[data-action="kenda-stage-enter"]',
    leave: '[data-action="kenda-stage-leave"]',
    region: '#region-main',
    page: '#page',
    courseIndex: '.drawer-left.show:not(.drawer-primary)',
    tool: 'iframe, object, embed, canvas',
    // The text editors have frames as well.
    editor: '.tox, .editor_atto, .editor_tiny',
};

const CLASSES = {
    stage: 'kenda-stage',
    // Classes of Boost, for a narrow page and for the room next to the course index.
    narrow: 'limitedwidth',
    courseIndex: 'show-drawer-left',
};

// How large something has to be to count as a tool: pixels, and share of the content.
const MIN_HEIGHT = 200;
const MIN_WIDTH = 0.5;

let wasNarrow = false;

/**
 * Tells whether the view is open.
 *
 * @returns {Boolean}
 */
const isOpen = () => document.body.classList.contains(CLASSES.stage);

/**
 * Tells whether there is a large tool in the content.
 *
 * @returns {Boolean}
 */
const hasTool = () => {
    const region = document.querySelector(SELECTORS.region);
    return [...region.querySelectorAll(SELECTORS.tool)].some((element) => {
        const {width, height} = element.getBoundingClientRect();
        return height >= MIN_HEIGHT && width >= region.clientWidth * MIN_WIDTH && !element.closest(SELECTORS.editor);
    });
};

/**
 * Lets Boost lay out the page as it does without a course index and, for a tool, without a limit for the width.
 */
const makeRoom = () => {
    document.querySelector(SELECTORS.page)?.classList.remove(CLASSES.courseIndex);
    if (hasTool()) {
        document.body.classList.remove(CLASSES.narrow);
    }
    // Many tools only look at their size when the window changes.
    window.dispatchEvent(new Event('resize'));
};

/**
 * Opens the view.
 */
const enter = () => {
    if (!isOpen()) {
        wasNarrow = document.body.classList.contains(CLASSES.narrow);
        document.body.classList.add(CLASSES.stage);
    }
    makeRoom();
};

/**
 * Closes the view. The page is as it was before.
 */
const leave = () => {
    document.body.classList.remove(CLASSES.stage);
    document.body.classList.toggle(CLASSES.narrow, wasNarrow);
    if (document.querySelector(SELECTORS.courseIndex)) {
        document.querySelector(SELECTORS.page)?.classList.add(CLASSES.courseIndex);
    }
    window.dispatchEvent(new Event('resize'));
};

/**
 * Handles clicks on the buttons that open and close the view.
 *
 * @param {MouseEvent} event The event.
 */
const handleClick = (event) => {
    if (event.target.closest(SELECTORS.enter)) {
        enter();
        document.querySelector(SELECTORS.leave).focus();
    } else if (event.target.closest(SELECTORS.leave)) {
        leave();
        document.querySelector(SELECTORS.enter)?.focus();
    }
};

/**
 * Starts the module.
 */
export const init = () => {
    document.addEventListener('click', handleClick);
};
