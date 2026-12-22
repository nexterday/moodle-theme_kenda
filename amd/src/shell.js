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
 * Panels and keyboard shortcuts of the navigation.
 *
 * Every panel is opened by a link or button with data-kenda-panel. The links also work without this module.
 *
 * @module     theme_kenda/shell
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Fragment from 'core/fragment';
import Pending from 'core/pending';
import Templates from 'core/templates';

const SELECTORS = {
    opener: '[data-kenda-panel]',
    panel: '.kenda-panel',
    content: '[data-region="kenda-panel-content"]',
    course: '[data-region="kenda-course"]',
    nothing: '[data-region="kenda-nothing"]',
    filter: '[data-action="kenda-filter"]',
    space: '[data-kenda-key]',
    // Keys belong to the element that has the focus here.
    typing: 'input, textarea, select, [contenteditable]:not([contenteditable="false"]), canvas, video, audio, '
        + '[role="application"], [role="textbox"], [role="combobox"], [role="listbox"], [role="menu"], [role="slider"]',
};

let siteContextId = 0;

/**
 * Tells whether a key belongs to the element that has the focus, or to a window in front of the page.
 *
 * @param {KeyboardEvent} event The event.
 * @returns {Boolean}
 */
export const isTaken = (event) => event.defaultPrevented || !!event.target.closest?.(SELECTORS.typing)
    || !!document.querySelector('.modal.show');

/**
 * Loads the content of a panel. If that fails, the link is followed instead.
 *
 * @param {HTMLDialogElement} panel The panel.
 * @param {HTMLElement} opener The link that opened it.
 * @param {String} name courses, help or peek.
 */
const load = async(panel, opener, name) => {
    const content = panel.querySelector(SELECTORS.content);
    const contextId = opener.dataset.contextid || siteContextId;
    const args = {
        courses: {teaching: panel.dataset.teaching, peek: panel.dataset.peek},
        help: {title: opener.dataset.title, address: opener.dataset.address},
        peek: {cmid: opener.dataset.cmid || 0},
    }[name];
    const key = `${contextId}-${args.cmid || 0}`;
    if (panel.dataset.loaded === key) {
        return;
    }

    const pending = new Pending('theme_kenda/shell:load');
    panel.dataset.loaded = key;
    try {
        const {html: loading} = await Templates.renderForPromise('core/loading', {});
        content.innerHTML = loading;
        const html = await Promise.resolve(Fragment.loadFragment('theme_kenda', name, contextId, args));
        // Another course may have been opened in the meantime.
        if (panel.dataset.loaded === key) {
            content.innerHTML = html;
        }
    } catch (error) {
        delete panel.dataset.loaded;
        window.location.assign(opener.href || opener.dataset.address);
    }
    pending.resolve();
};

/**
 * Opens a panel. Only one is open at a time.
 *
 * @param {HTMLElement} opener The link or button.
 */
const open = (opener) => {
    const name = opener.dataset.kendaPanel;
    const panel = document.getElementById(`kenda-panel-${name}`);
    document.querySelectorAll(`${SELECTORS.panel}[open]`).forEach((other) => other.close());
    panel.showModal();
    panel.dispatchEvent(new CustomEvent('theme_kenda/shell:opened'));
    if (panel.querySelector(SELECTORS.content)) {
        load(panel, opener, name);
    }
};

/**
 * Shows only the courses that contain the text.
 *
 * @param {HTMLInputElement} field The search field.
 */
const filter = (field) => {
    const panel = field.closest(SELECTORS.panel);
    const text = field.value.trim().toLocaleLowerCase();
    let found = 0;
    panel.querySelectorAll(SELECTORS.course).forEach((course) => {
        course.hidden = !course.textContent.toLocaleLowerCase().includes(text);
        found += course.hidden ? 0 : 1;
    });
    panel.querySelector(SELECTORS.nothing).hidden = found > 0;
};

/**
 * Handles clicks.
 *
 * @param {MouseEvent} event The event.
 */
const handleClick = (event) => {
    // A click on the panel itself, and not on something in it, is one on the backdrop.
    if (event.target.matches(SELECTORS.panel)) {
        event.target.close();
        return;
    }

    const opener = event.target.closest(SELECTORS.opener);
    // Leave it to the browser to open links in a new tab or window.
    if (!opener || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
        return;
    }
    event.preventDefault();
    open(opener);
};

/**
 * Handles the keyboard: Alt and a number switch the space, the space bar presses links that act as buttons.
 *
 * @param {KeyboardEvent} event The event.
 */
const handleKey = (event) => {
    if (event.key === ' ' && event.target.matches(`a${SELECTORS.opener}[role="button"]`)) {
        event.preventDefault();
        open(event.target);
        return;
    }

    const digit = (event.code || '').match(/^Digit([1-9])$/);
    if (!digit || !event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
        return;
    }
    // In the focus view, a key must not lead away from the work in a tool.
    if (isTaken(event) || document.body.classList.contains('kenda-stage')) {
        return;
    }
    const button = document.querySelector(`${SELECTORS.space}[data-kenda-key="${digit[1]}"]`);
    if (button) {
        event.preventDefault();
        button.form.requestSubmit(button);
    }
};

/**
 * Starts the module.
 *
 * @param {Number} contextId The context of the site.
 */
export const init = (contextId) => {
    siteContextId = contextId;
    document.addEventListener('click', handleClick);
    document.addEventListener('keydown', handleKey);
    document.addEventListener('input', (event) => {
        if (event.target.matches(SELECTORS.filter)) {
            filter(event.target);
        }
    });
};
