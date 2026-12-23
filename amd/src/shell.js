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
 * Panels of the navigation.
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
    // The button at the top on small screens. In Boost, it opens a drawer with the main menu.
    menu: '.navbar [data-toggler="drawers"][data-target="theme_boost-drawers-primary"]',
    newTab: '#kenda-panel-more [data-kenda-newtab]',
    header: '.primary-navigation a[href]',
};

let siteContextId = 0;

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
 * Lets the space bar press links that act as buttons.
 *
 * @param {KeyboardEvent} event The event.
 */
const handleKey = (event) => {
    if (event.key === ' ' && event.target.matches(`a${SELECTORS.opener}[role="button"]`)) {
        event.preventDefault();
        open(event.target);
    }
};

/**
 * Lets the menu button at the top open the panel with all entries. If this fails, it opens the drawer of Boost.
 */
const setupMenuButton = () => {
    const button = document.querySelector(SELECTORS.menu);
    if (!button) {
        return;
    }
    ['data-toggler', 'data-action', 'data-target'].forEach((name) => button.removeAttribute(name));
    button.dataset.kendaPanel = 'more';
    button.setAttribute('aria-haspopup', 'dialog');
    // The entries at the side need a large window, whatever the version of Boost thinks is large.
    button.classList.remove('d-md-none');
    button.classList.add('d-lg-none');
};

/**
 * Opens links of the menu at the top in a new tab, if they are meant to. Not every version of Moodle has a way to say so.
 *
 * @param {MouseEvent} event The event.
 */
const prepareLink = (event) => {
    const link = event.target.closest(SELECTORS.header);
    const isNewTab = ({dataset}) => new URL(dataset.kendaNewtab).href === link.href;
    if (link && [...document.querySelectorAll(SELECTORS.newTab)].some(isNewTab)) {
        link.target = '_blank';
        link.rel = 'noopener';
    }
};

/**
 * Starts the module.
 *
 * @param {Number} contextId The context of the site.
 */
export const init = (contextId) => {
    siteContextId = contextId;
    setupMenuButton();
    document.addEventListener('click', prepareLink, true);
    document.addEventListener('click', handleClick);
    document.addEventListener('keydown', handleKey);
    document.addEventListener('input', (event) => {
        if (event.target.matches(SELECTORS.filter)) {
            filter(event.target);
        }
    });
};
