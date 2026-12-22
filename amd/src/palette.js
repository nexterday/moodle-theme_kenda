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
 * The search of the navigation.
 *
 * It finds what is on the page right away, such as entries of the navigation, tabs and the menu of the person, and asks the
 * site for courses, activities and pages of the administration.
 *
 * @module     theme_kenda/palette
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Fragment from 'core/fragment';
import Pending from 'core/pending';
import {getStrings} from 'core/str';
import Templates from 'core/templates';
import {isTaken} from 'theme_kenda/shell';

const SELECTORS = {
    panel: '#kenda-panel-palette',
    field: '#kenda-palette-field',
    here: '[data-region="kenda-palette-here"]',
    found: '[data-region="kenda-palette-found"]',
    status: '[data-region="kenda-palette-status"]',
    key: '[data-region="kenda-palette-key"]',
    opener: '[data-kenda-panel="palette"]',
    option: '.kenda-palette-option',
    selected: '.kenda-palette-option[aria-selected="true"]',
    // The bar at the bottom and the panel "More" have everything between them, on every size of the window.
    navigation: '.kenda-bar .kenda-item:not([data-kenda-panel="more"]), #kenda-panel-more .kenda-item:not([aria-current="true"])',
    tabs: '.secondary-navigation a[href]',
    account: '[data-region="usermenu"] a.dropdown-item[href]',
    label: '.kenda-item-label',
    icon: '.kenda-item-icon',
};

const STRINGS = [
    'palettego', 'palettepage', 'paletteaccount', 'palettecount', 'palettenothing', 'palettefailed',
];

// Shortest text for the site, and how long to wait for the next letter in milliseconds.
const MIN_LENGTH = 2;
const DELAY = 250;

let panel = null;
let field = null;
let siteContextId = 0;
let entries = [];
let latest = 0;

/**
 * Returns a text as HTML.
 *
 * @param {String} text The text.
 * @returns {String}
 */
const escape = (text) => {
    const element = document.createElement('div');
    element.textContent = text;
    return element.innerHTML;
};

/**
 * Lists links and buttons of the page. The same link is only listed once.
 *
 * @param {String} selector Where to look.
 * @param {String} group Name of the string for the group.
 * @returns {Object[]}
 */
const collect = (selector, group) => [...document.querySelectorAll(selector)]
    .filter((element) => !element.closest('[hidden]') && !(element.getAttribute('href') ?? '').startsWith('#'))
    .map((element) => {
        const label = element.querySelector(SELECTORS.label);
        const text = (label ?? element).textContent.trim().replace(/\s+/g, ' ');
        return {
            element,
            group,
            text,
            label: label ? label.innerHTML : escape(text),
            icon: element.querySelector(SELECTORS.icon)?.innerHTML ?? '',
            url: element.href ?? '',
        };
    })
    .filter((entry) => entry.text !== '');

/**
 * Reads the page. Plugins and other scripts may have changed it since the last time.
 */
const readPage = () => {
    const seen = new Set();
    entries = [
        ...collect(SELECTORS.navigation, 'palettego'),
        ...collect(SELECTORS.tabs, 'palettepage'),
        ...collect(SELECTORS.account, 'paletteaccount'),
    ].filter(({text, url}) => {
        const key = `${text} ${url}`;
        return !seen.has(key) && seen.add(key);
    });
};

/**
 * Returns the entries of the page that contain all words, by group. Without words, only the navigation is listed.
 *
 * @param {String} query The text.
 * @param {Object} strings The strings by name.
 * @returns {Object[]}
 */
const findHere = (query, strings) => {
    const words = query.toLocaleLowerCase().split(/\s+/).filter((word) => word !== '');
    return ['palettego', 'palettepage', 'paletteaccount'].map((group) => ({
        label: strings[group],
        items: entries
            // The number starts with 1, because templates skip 0.
            .map((entry, index) => ({...entry, entry: index + 1}))
            .filter((entry) => entry.group === group && (words.length > 0 || group === 'palettego'))
            .filter((entry) => words.every((word) => entry.text.toLocaleLowerCase().includes(word)))
            .map(({label, icon, url, entry}) => ({label, icon, url, entry})),
    })).filter((group) => group.items.length > 0);
};

/**
 * Selects a result. The focus stays in the field.
 *
 * @param {HTMLElement|undefined} option The result.
 */
const select = (option) => {
    panel.querySelectorAll(SELECTORS.selected).forEach((other) => other.setAttribute('aria-selected', 'false'));
    if (option) {
        option.setAttribute('aria-selected', 'true');
        field.setAttribute('aria-activedescendant', option.id);
        option.scrollIntoView({block: 'nearest'});
    } else {
        field.removeAttribute('aria-activedescendant');
    }
};

/**
 * Prepares the results after a part of them has changed. The first one is selected if there is no other.
 */
const updateOptions = () => {
    const options = [...panel.querySelectorAll(SELECTORS.option)];
    options.forEach((option, index) => {
        option.id = `kenda-palette-option-${index}`;
        option.setAttribute('role', 'option');
    });
    // The others have to say that they are not selected.
    const selected = panel.querySelector(SELECTORS.selected) ?? options[0];
    options.forEach((option) => option.setAttribute('aria-selected', 'false'));
    select(selected);
};

/**
 * Asks the site, unless the person goes on typing.
 *
 * @param {String} query The text.
 * @param {Number} number Number of the search.
 * @returns {Promise<Boolean>} Whether this is still what the person looks for.
 */
const findOnSite = async(query, number) => {
    await new Promise((resolve) => setTimeout(resolve, DELAY));
    if (number !== latest) {
        return false;
    }
    const args = {query, courseid: panel.dataset.courseid};
    const html = await Promise.resolve(Fragment.loadFragment('theme_kenda', 'palette', siteContextId, args));
    if (number !== latest) {
        return false;
    }
    panel.querySelector(SELECTORS.found).innerHTML = html;
    updateOptions();
    return true;
};

/**
 * Searches for the text in the field.
 */
const search = async() => {
    const number = ++latest;
    const query = field.value.trim();
    const status = panel.querySelector(SELECTORS.status);
    const pending = new Pending('theme_kenda/palette:search');
    let strings = {};
    try {
        const texts = await getStrings(STRINGS.map((key) => ({key, component: 'theme_kenda', param: '{count}'})));
        strings = Object.fromEntries(STRINGS.map((key, index) => [key, texts[index]]));
        const {html} = await Templates.renderForPromise('theme_kenda/palette_results', {groups: findHere(query, strings)});
        let isCurrent = number === latest;
        if (isCurrent) {
            // Results for another text must not be opened by mistake.
            panel.querySelector(SELECTORS.found).innerHTML = '';
            panel.querySelector(SELECTORS.here).innerHTML = html;
            updateOptions();
            if (panel.dataset.search === '1' && query.length >= MIN_LENGTH) {
                isCurrent = await findOnSite(query, number);
            }
        }
        if (isCurrent) {
            const count = panel.querySelectorAll(SELECTORS.option).length;
            status.textContent = count ? strings.palettecount.replace('{count}', count) : strings.palettenothing;
        }
    } catch (error) {
        if (number === latest) {
            status.textContent = strings.palettefailed ?? '';
        }
    }
    pending.resolve();
};

/**
 * Handles the keyboard in the field.
 *
 * @param {KeyboardEvent} event The event.
 */
const handleFieldKey = (event) => {
    if (event.isComposing || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
        return;
    }
    const options = [...panel.querySelectorAll(SELECTORS.option)];
    const index = options.findIndex((option) => option.matches(SELECTORS.selected));
    if (event.key === 'ArrowDown') {
        select(options[(index + 1) % options.length]);
    } else if (event.key === 'ArrowUp') {
        select(options[(Math.max(index, 0) - 1 + options.length) % options.length]);
    } else if (event.key === 'Enter') {
        options[index]?.click();
    } else {
        return;
    }
    event.preventDefault();
};

/**
 * Handles a click on a result.
 *
 * @param {MouseEvent} event The event.
 */
const handleClick = (event) => {
    const option = event.target.closest(SELECTORS.option);
    if (!option) {
        return;
    }
    const element = entries[option.dataset.kendaEntry - 1]?.element;
    const isLink = !!element?.href && !element.dataset.kendaPanel;
    if (element && !isLink) {
        // A button, or a link that opens a panel.
        event.preventDefault();
        panel.close();
        element.click();
    } else if (!event.ctrlKey && !event.metaKey && !event.shiftKey) {
        panel.close();
    }
};

/**
 * Tells whether the keys are Ctrl and K, or Cmd and K. On keyboards without Latin letters, the place of the key counts.
 *
 * @param {KeyboardEvent} event The event.
 * @returns {Boolean}
 */
const isShortcut = (event) => {
    const key = (event.key ?? '').toLowerCase();
    const isK = key === 'k' || (event.code === 'KeyK' && !/^[a-z]$/.test(key));
    return isK && event.ctrlKey !== event.metaKey && !event.altKey && !event.shiftKey;
};

/**
 * Opens or closes the search with the keyboard.
 *
 * @param {KeyboardEvent} event The event.
 */
const handleShortcut = (event) => {
    if (!isShortcut(event)) {
        return;
    }
    if (panel.open) {
        event.preventDefault();
        panel.close();
    } else if (!isTaken(event)) {
        event.preventDefault();
        document.querySelector(SELECTORS.opener)?.click();
    }
};

/**
 * Starts the module.
 *
 * @param {Number} contextId The context of the site.
 */
export const init = (contextId) => {
    siteContextId = contextId;
    panel = document.querySelector(SELECTORS.panel);
    field = panel.querySelector(SELECTORS.field);

    panel.addEventListener('theme_kenda/shell:opened', () => {
        field.value = '';
        field.focus();
        readPage();
        search();
    });
    panel.addEventListener('close', () => {
        // Whatever is still on its way is not needed any more.
        latest++;
    });
    panel.addEventListener('click', handleClick);
    field.addEventListener('input', search);
    field.addEventListener('keydown', handleFieldKey);
    document.addEventListener('keydown', handleShortcut);

    document.querySelectorAll(SELECTORS.key).forEach((key) => {
        key.textContent = /Mac|iPhone|iPad/.test(navigator.platform) ? '\u2318 K' : 'Ctrl K';
        key.hidden = false;
    });
};
