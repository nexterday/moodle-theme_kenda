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
 * Keys for the attempt of a quiz, for grading and for books.
 *
 * They press the buttons that are on the page, so nothing works differently.
 *
 * @module     theme_kenda/keys
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from 'core/pending';
import {setUserPreference} from 'core_user/repository';

const SELECTORS = {
    keys: '[data-region="kenda-keys"]',
    toggle: '[data-action="kenda-keys-toggle"]',
    // Where keys have a meaning already, or belong to a tool.
    busy: 'textarea, select, [contenteditable]:not([contenteditable="false"]), canvas, svg, iframe, object, embed, video, audio,'
        + ' [role="application"], [role="textbox"], [role="combobox"], [role="listbox"], [role="menu"], [role="slider"]',
    input: 'input:not([type="radio"], [type="checkbox"], [type="button"], [type="submit"])',
    dialog: 'dialog[open], .modal.show, .moodle-dialogue-base:not(.moodle-dialogue-hidden) .moodle-dialogue-focused',
    question: '.que',
    choices: '.answer input:is([type="radio"], [type="checkbox"])',
    flag: '.questionflag.editable',
    nextPage: '#mod_quiz-next-nav',
    previousPage: '#mod_quiz-prev-nav',
    actions: '[data-region="grade-actions"]',
    nextPerson: '[data-action="next-user"]',
    previousPerson: '[data-action="previous-user"]',
    save: '[data-region="grading-actions-form"]:not(.hide) [name="saveandshownext"]',
    criterion: '.gradingform_rubric .criterion',
    level: '.level[role="radio"]',
    // Arrows change what is chosen in these, or move the cursor.
    arrows: 'input, [role="tab"], [role="radio"], [role="treeitem"], [role="menuitem"], [role="separator"]',
    nextChapter: '[data-action="kenda-chapter-next"]',
    previousChapter: '[data-action="kenda-chapter-previous"]',
};

const PREFERENCE = 'theme_kenda_shortcuts';

/**
 * Presses something on the page.
 *
 * @param {HTMLElement|null} element The element.
 * @returns {Boolean} Whether there was something to press.
 */
const press = (element) => {
    if (!element || element.disabled) {
        return false;
    }
    element.click();
    return true;
};

/**
 * Returns the question that the person is in, or the only one on the page.
 *
 * @returns {HTMLElement|null}
 */
const getQuestion = () => {
    const questions = document.querySelectorAll(SELECTORS.question);
    return document.activeElement.closest(SELECTORS.question) ?? (questions.length === 1 ? questions[0] : null);
};

/**
 * Chooses an answer of a question that is a single list of choices.
 *
 * @param {Number} number The place in the list, from 1 on.
 * @returns {Boolean}
 */
const chooseAnswer = (number) => {
    const question = getQuestion();
    if (!question) {
        return false;
    }
    const choices = [...question.querySelectorAll(SELECTORS.choices)].filter((choice) => choice.getClientRects().length);
    const radios = choices.filter((choice) => choice.type === 'radio');
    const isList = !radios.length || (radios.length === choices.length && new Set(radios.map((radio) => radio.name)).size === 1);
    const choice = choices[number - 1];
    if (!isList || !press(choice)) {
        return false;
    }
    choice.focus();
    return true;
};

/**
 * Chooses a level in the row of the rubric that the person is in, or in the first one without a level. Then goes to the next row.
 *
 * @param {Number} number The place in the row, from 1 on.
 * @returns {Boolean}
 */
const chooseLevel = (number) => {
    const isChosen = (level) => level.getAttribute('aria-checked') === 'true';
    const getLevels = (row) => [...row.querySelectorAll(SELECTORS.level)];
    const rows = [...document.querySelectorAll(SELECTORS.criterion)].filter((row) => getLevels(row).length);
    const row = document.activeElement.closest(SELECTORS.criterion) ?? rows.find((other) => !getLevels(other).some(isChosen));
    const level = row && getLevels(row)[number - 1];
    if (!level) {
        return false;
    }
    // A click on the level that is chosen would take it away.
    if (!isChosen(level)) {
        level.click();
    }
    const next = rows[rows.indexOf(row) + 1];
    (next ? getLevels(next)[0] : level).focus();
    return true;
};

/**
 * Flags the question that the person is in, or takes the flag away.
 *
 * @returns {Boolean}
 */
const flagQuestion = () => {
    const question = getQuestion();
    return !!question && press(question.querySelector(SELECTORS.flag));
};

/**
 * Goes to a chapter of a book.
 *
 * @param {Boolean} isRight Whether the arrow to the right was pressed. In some languages, that is the way back.
 * @returns {Boolean}
 */
const turnPage = (isRight) => {
    if (document.activeElement.closest(SELECTORS.arrows)) {
        return false;
    }
    const isNext = isRight !== (document.documentElement.dir === 'rtl');
    return press(document.querySelector(isNext ? SELECTORS.nextChapter : SELECTORS.previousChapter));
};

const PAGES = {
    quiz: {
        choose: chooseAnswer,
        f: flagQuestion,
        n: () => press(document.querySelector(SELECTORS.nextPage)),
        p: () => press(document.querySelector(SELECTORS.previousPage)),
    },
    grader: {
        choose: chooseLevel,
        j: () => press(document.querySelector(SELECTORS.nextPerson)),
        k: () => press(document.querySelector(SELECTORS.previousPerson)),
    },
    book: {
        arrowright: () => turnPage(true),
        arrowleft: () => turnPage(false),
    },
    // The scripts of the course page add theirs.
    course: {},
};

/**
 * Adds keys to a page.
 *
 * @param {String} page The page.
 * @param {Object} actions What the keys do. Each function returns whether it did something.
 */
export const addKeys = (page, actions) => {
    Object.assign(PAGES[page], actions);
};

/**
 * Tells whether a key belongs to what has the focus.
 *
 * @returns {Boolean}
 */
const isBusy = () => {
    const element = document.activeElement;
    return element.matches(SELECTORS.input) || !!element.closest(`${SELECTORS.busy}, ${SELECTORS.keys}`);
};

/**
 * Handles a key.
 *
 * @param {KeyboardEvent} event The event.
 * @param {String} page quiz, grader, book or course.
 * @param {Object} actions What the keys do.
 */
const handleKey = (event, page, actions) => {
    if (event.defaultPrevented || event.isComposing || event.repeat || document.querySelector(SELECTORS.dialog)) {
        return;
    }
    let done = false;
    if (event.key === 'Enter' && (event.ctrlKey || event.metaKey) && page === 'grader') {
        // Works while writing feedback, too.
        done = press(document.querySelector(SELECTORS.save));
    } else if (!event.ctrlKey && !event.metaKey && !event.altKey && !isBusy()) {
        const action = actions[event.key.toLowerCase()];
        if (/^[1-9]$/.test(event.key)) {
            done = !!actions.choose?.(Number(event.key));
        } else if (action && (event.key.length === 1 || !event.shiftKey)) {
            done = action();
        }
    }
    if (done) {
        event.preventDefault();
    }
};

/**
 * Starts the module.
 *
 * @param {String} page quiz, grader, book or course.
 * @param {Boolean} turnPages Whether there are keys for the pages of a quiz.
 */
export const init = (page, turnPages) => {
    const keys = document.querySelector(SELECTORS.keys);
    const toggle = keys.querySelector(SELECTORS.toggle);
    const actions = PAGES[page];
    if (!turnPages) {
        delete actions.n;
        delete actions.p;
    }

    // The page for grading fills the window, so the list goes to its row of buttons.
    const row = document.querySelector(SELECTORS.actions);
    if (page === 'grader' && row) {
        row.append(keys);
    }

    toggle.addEventListener('change', async() => {
        const pending = new Pending('theme_kenda/keys:toggle');
        try {
            await setUserPreference(PREFERENCE, toggle.checked ? 1 : 0);
        } catch (error) {
            // The choice counts for this page.
            window.console.warn(error);
        }
        pending.resolve();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && keys.open && keys.contains(document.activeElement)) {
            keys.open = false;
            keys.querySelector('summary').focus();
        } else if (toggle.checked) {
            handleKey(event, page, actions);
        }
    });
};
