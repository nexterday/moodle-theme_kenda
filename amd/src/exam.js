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
 * Tools on the page around an exam: remaining time, size of the text, flagged questions and larger work areas.
 *
 * Only classes and attributes change. Questions never move to another place in the page: answers could get lost, and a tool
 * in a frame would load again. If something here fails, the quiz works as usual.
 *
 * @module     theme_kenda/exam
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from 'core/pending';
import {getString} from 'core/str';
import {setUserPreference} from 'core_user/repository';

const SELECTORS = {
    status: '[data-region="kenda-exam-status"]',
    flags: '[data-region="kenda-exam-flags"]',
    panel: '#kenda-exam-questions',
    panelButton: '[data-action="kenda-exam-questions"]',
    questionLink: 'a.qnbutton',
    flagged: '.qnbutton.flagged',
    textStep: '[data-kenda-textstep]',
    calm: '.kenda-exam-calm',
    timer: '#quiz-timer-wrapper',
    timeLeft: '#quiz-time-left',
    question: '.que',
    info: '.info',
    // Questions where images are dragged are not here. Their pictures have a fixed size, so they gain nothing.
    tool: 'canvas, svg, iframe, object, embed',
    // Text editors have frames, and formulas can be drawings.
    noTool: '.tox, .editor_atto, .editor_tiny, mjx-container, .MathJax',
    expandTemplate: '#kenda-exam-expand',
    expand: '[data-action="kenda-exam-expand"]',
    expandLabel: '[data-region="label"]',
};

const CLASSES = {
    page: 'kenda-exam-large',
    question: 'kenda-exam-expanded',
};

const TEXT_PREFERENCE = 'theme_kenda_examtext';

// From how many seconds on the time counts as short.
const TIME_SOON = 600;
const TIME_LAST = 120;

// How high something has to be to count as a tool, in pixels.
const MIN_HEIGHT = 150;

let expanded = null;
let scrollPosition = 0;

/**
 * Tells people with a screen reader about a change.
 *
 * @param {String} key Name of the string.
 * @param {Number} value The value in it.
 */
const announce = async(key, value) => {
    const pending = new Pending(`theme_kenda/exam:${key}`);
    try {
        document.querySelector(SELECTORS.status).textContent = await getString(key, 'theme_kenda', value);
    } catch (error) {
        window.console.warn(error);
    }
    pending.resolve();
};

/**
 * Returns the remaining time that the quiz shows.
 *
 * @returns {Number|null} Seconds, or null if there is no limit.
 */
const getSecondsLeft = () => {
    const parts = document.querySelector(SELECTORS.timeLeft)?.textContent.match(/(\d+):(\d\d):(\d\d)/);
    return parts ? parts[1] * 3600 + parts[2] * 60 + Number(parts[3]) : null;
};

/**
 * Follows the remaining time.
 */
const watchTime = () => {
    const timer = document.querySelector(SELECTORS.timer);
    if (!timer || !timer.closest(SELECTORS.calm)) {
        return;
    }
    let before = null;
    const update = () => {
        const seconds = getSecondsLeft();
        if (seconds === null) {
            return;
        }
        let level = 'enough';
        if (seconds < TIME_SOON) {
            level = seconds < TIME_LAST ? 'last' : 'soon';
        }
        if (level === before) {
            return;
        }
        timer.dataset.kendaTime = level;
        // Who has hidden the time does not want to hear about it, and nobody needs to hear it again on every page.
        if (before && level !== 'enough' && !document.querySelector(SELECTORS.timeLeft).hidden) {
            announce('examtimeleft', Math.ceil(seconds / 60));
        }
        before = level;
    };
    update();
    setInterval(update, 1000);
};

/**
 * Shows how many questions are flagged on the button for the quiz navigation.
 */
const watchFlags = () => {
    const panel = document.querySelector(SELECTORS.panel);
    const badge = document.querySelector(SELECTORS.flags);
    if (!panel || !badge) {
        return;
    }
    let before = 0;
    const update = async() => {
        const count = panel.querySelectorAll(SELECTORS.flagged).length;
        if (count === before) {
            return;
        }
        before = count;
        const text = await getString('examflagged', 'theme_kenda', count);
        // The number can have changed in the meantime.
        if (count === before) {
            badge.textContent = text;
            badge.hidden = !count;
        }
    };
    new MutationObserver(update).observe(panel, {subtree: true, attributes: true, attributeFilter: ['class']});
    update();
};

/**
 * Turns the blocks with the quiz navigation into a panel that the button opens.
 *
 * Without this script they are below the questions. Browsers that do not know popovers keep them there.
 */
const setupPanel = () => {
    const panel = document.querySelector(SELECTORS.panel);
    if (!panel) {
        return;
    }
    const button = document.querySelector(SELECTORS.panelButton);
    if (!panel.hidePopover) {
        button.addEventListener('click', () => panel.scrollIntoView());
        return;
    }
    panel.popover = 'auto';
    button.setAttribute('popovertarget', panel.id);
    panel.addEventListener('click', (event) => {
        if (event.target.closest(SELECTORS.questionLink)) {
            collapse();
            panel.hidePopover();
        }
    });
};

/**
 * Lets people change the size of the text.
 *
 * @param {Number[]} sizes The sizes in percent.
 */
const setupTextSize = (sizes) => {
    const root = document.documentElement;
    const buttons = [...document.querySelectorAll(SELECTORS.textStep)];
    const getTarget = (button) => sizes[sizes.indexOf(Number(root.dataset.kendaText)) + Number(button.dataset.kendaTextstep)];
    const update = () => buttons.forEach((button) => button.setAttribute('aria-disabled', !getTarget(button)));

    buttons.forEach((button) => button.addEventListener('click', async() => {
        const size = getTarget(button);
        if (!size) {
            return;
        }
        root.dataset.kendaText = size;
        update();
        // Questions with drag and drop put their parts in place again.
        window.dispatchEvent(new Event('resize'));
        announce('examtextsize', size);
        const pending = new Pending('theme_kenda/exam:textsize');
        try {
            await setUserPreference(TEXT_PREFERENCE, size);
        } catch (error) {
            // The size counts for this page. That is no reason to interrupt an exam.
            window.console.warn(error);
        }
        pending.resolve();
    }));
    update();
};

/**
 * Tells whether a question has a drawing area or another tool that is worth more room.
 *
 * @param {HTMLElement} question The question.
 * @returns {Boolean}
 */
const hasTool = (question) => [...question.querySelectorAll(SELECTORS.tool)].some(
    (element) => element.getBoundingClientRect().height >= MIN_HEIGHT && !element.closest(SELECTORS.noTool)
);

/**
 * Changes the text of a button for the work area.
 *
 * @param {HTMLElement} question The question.
 */
const swapLabel = (question) => {
    const label = question.querySelector(`${SELECTORS.expand} ${SELECTORS.expandLabel}`);
    [label.textContent, label.dataset.collapse] = [label.dataset.collapse, label.textContent];
};

/**
 * Gives the open question its normal size again.
 */
const collapse = () => {
    if (!expanded) {
        return;
    }
    const question = expanded;
    expanded = null;
    question.classList.remove(CLASSES.question);
    document.body.classList.remove(CLASSES.page);
    swapLabel(question);
    window.scrollTo({top: scrollPosition, behavior: 'instant'});
    window.dispatchEvent(new Event('resize'));
};

/**
 * Lets a question fill the window.
 *
 * @param {HTMLElement} question The question.
 */
const expand = (question) => {
    scrollPosition = window.scrollY;
    expanded = question;
    question.classList.add(CLASSES.question);
    document.body.classList.add(CLASSES.page);
    swapLabel(question);
    window.dispatchEvent(new Event('resize'));
};

/**
 * Adds a button to every question with a tool, as soon as the tool has its size.
 */
const setupWorkAreas = () => {
    const template = document.querySelector(SELECTORS.expandTemplate);
    if (!template) {
        return;
    }
    const observer = new ResizeObserver((entries) => entries.forEach(({target}) => {
        const info = target.querySelector(SELECTORS.info);
        if (info && hasTool(target)) {
            observer.unobserve(target);
            info.append(template.content.cloneNode(true));
        }
    }));
    document.querySelectorAll(SELECTORS.question).forEach((question) => observer.observe(question));

    document.addEventListener('click', (event) => {
        const question = event.target.closest(SELECTORS.expand)?.closest(SELECTORS.question);
        if (!question) {
            return;
        }
        if (question === expanded) {
            collapse();
        } else {
            expand(question);
        }
    });
    // Nobody should type into a question that is covered.
    document.addEventListener('focusin', (event) => {
        const question = event.target.closest(SELECTORS.question);
        if (expanded && question && question !== expanded) {
            collapse();
            event.target.scrollIntoView({block: 'center'});
        }
    });
};

/**
 * Starts the module.
 *
 * @param {Number[]} sizes The sizes of the text in percent.
 */
export const init = (sizes) => {
    setupTextSize(sizes);
    setupPanel();
    watchFlags();
    watchTime();
    setupWorkAreas();
};
