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
 * The window for adding something to a course: one looks for it by name, and chooses the place.
 *
 * @module     theme_kenda/insert
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getCurrentCourseEditor} from 'core_courseformat/courseeditor';
import Fragment from 'core/fragment';
import Pending from 'core/pending';
import {getStrings} from 'core/str';
import Templates from 'core/templates';
import {getOptions, handleFieldKey, updateOptions} from 'theme_kenda/listbox';
import {isTaken} from 'theme_kenda/shell';

const SELECTORS = {
    panel: '#kenda-panel-insert',
    opener: '[data-kenda-panel="insert"]',
    field: '#kenda-insert-field',
    place: '#kenda-insert-place',
    list: '[data-region="kenda-insert-list"]',
    structure: '[data-region="kenda-insert-structure"]',
    status: '[data-region="kenda-insert-status"]',
    toggle: '[data-action="kenda-keys-toggle"]',
    option: '.kenda-palette-option',
    label: '.kenda-item-label',
    group: '[role="group"]',
    content: '.course-content',
    section: '[data-for="section"][data-id]',
    activity: '[data-for="cmitem"][data-id]',
    quick: '[data-action="newModule"][data-modname]',
};

const STRINGS = ['insertafter', 'insertsection', 'insertstructure', 'insertnewsection', 'palettecount', 'palettenothing',
    'palettefailed'];
const HASH = '#kenda-add';
const SUBSECTION = 'subsection';

let panel = null;
let field = null;
let place = null;
let editor = null;
let strings = {};
let isLoaded = false;
// What the person used last in the content of the course. The place starts there.
let touched = null;

/**
 * Returns the text of a name that is HTML.
 *
 * @param {String} html The name.
 * @returns {String}
 */
const getText = (html) => new DOMParser().parseFromString(html ?? '', 'text/html').body.textContent.trim();

/**
 * Returns the sections in their order, each one followed by the subsections in it.
 *
 * @returns {Object[]}
 */
const getSections = () => {
    const state = editor.state;
    const all = [...state.section.values()];
    const main = state.course.sectionlist.map((id) => state.section.get(id)).filter((section) => section);
    const others = all.filter((section) => !main.some((other) => String(other.id) === String(section.id)));
    return [...main, ...others];
};

/**
 * Returns the section and the activity that the person used last, or the first section that can be seen.
 *
 * @returns {{sectionId: String, cmId: String}}
 */
const getStart = () => {
    const isThere = touched?.isConnected;
    const activity = isThere ? touched.closest(SELECTORS.activity) : null;
    const section = (isThere ? touched.closest(SELECTORS.section) : null)
        ?? [...document.querySelectorAll(`${SELECTORS.content} ${SELECTORS.section}`)]
            .find((element) => element.getBoundingClientRect().bottom > window.innerHeight / 4);
    return {sectionId: section?.dataset.id ?? '', cmId: activity?.dataset.id ?? ''};
};

/**
 * Fills the list of places: the end of every section, and after every activity.
 */
const fillPlaces = () => {
    const start = getStart();
    const groups = getSections().map((section) => {
        const title = getText(section.title);
        const group = document.createElement('optgroup');
        const end = new Option(strings.insertsection.replace('{name}', title), `section-${section.id}`);
        end.selected = String(section.id) === start.sectionId;
        const activities = section.cmlist
            .map((id) => editor.state.cm.get(id))
            .filter((cm) => cm)
            .map((cm) => new Option(strings.insertafter.replace('{name}', getText(cm.name)), `cm-${cm.id}`));
        group.label = title;
        group.append(...activities, end);
        return group;
    });
    place.replaceChildren(...groups);
    if (start.cmId) {
        const option = [...place.options].find(({value}) => value === `cm-${start.cmId}`);
        if (option) {
            option.selected = true;
        }
    }
};

/**
 * Returns the place that is chosen.
 *
 * @returns {{section: Object, before: (String|Number)}} The section, and the activity after the place, 0 for the end.
 */
const getPlace = () => {
    const [type, id] = place.value.split('-');
    const sections = getSections();
    if (type === 'section') {
        return {section: sections.find((section) => String(section.id) === id), before: 0};
    }
    const section = sections.find(({cmlist}) => cmlist.some((other) => String(other) === id));
    const index = section.cmlist.findIndex((other) => String(other) === id);
    return {section, before: section.cmlist[index + 1] ?? 0};
};

/**
 * Returns the name of the module that a link adds.
 *
 * @param {HTMLElement} option The link.
 * @returns {String}
 */
const getModule = (option) => option.href ? new URL(option.href).searchParams.get('add') ?? '' : '';

/**
 * Shows only what fits to the text and to the place.
 */
const filter = () => {
    // The key that opens the window may also arrive in the field.
    const words = field.value.replace(/^\s*\//, '').trim().toLocaleLowerCase().split(/\s+/).filter((word) => word !== '');
    const isInSubsection = !!getPlace().section?.component;
    const getName = (option) => option.querySelector(SELECTORS.label).textContent.trim().toLocaleLowerCase();
    panel.querySelectorAll(SELECTORS.option).forEach((option) => {
        const name = getName(option);
        // Subsections and sections cannot be in a subsection.
        const isPossible = !isInSubsection || (!option.dataset.kendaEntry && getModule(option) !== SUBSECTION);
        option.hidden = !isPossible || !words.every((word) => name.includes(word));
    });
    panel.querySelectorAll(SELECTORS.group).forEach((group) => {
        group.hidden = !group.querySelector(`${SELECTORS.option}:not([hidden])`);
    });
    const options = getOptions(panel);
    const best = words.length ? options.find((option) => getName(option).startsWith(words[0])) : null;
    updateOptions(panel, field, best ?? options[0]);
    panel.querySelector(SELECTORS.status).textContent = options.length
        ? strings.palettecount.replace('{count}', options.length)
        : strings.palettenothing;
};

/**
 * Loads the list. It stays the same as long as the page is open.
 */
const load = async() => {
    if (isLoaded) {
        return;
    }
    const contextId = panel.dataset.contextid;
    const html = await Promise.resolve(Fragment.loadFragment('theme_kenda', 'insert', contextId, {}));
    const groups = [{
        label: strings.insertstructure,
        items: [{label: strings.insertnewsection, hint: '', icon: '', url: '#', entry: 'section'}],
    }];
    const {html: structure} = await Templates.renderForPromise('theme_kenda/palette_results', {groups});
    panel.querySelector(SELECTORS.list).innerHTML = html;
    panel.querySelector(SELECTORS.structure).innerHTML = structure;
    isLoaded = true;
};

/**
 * Prepares the window after it was opened.
 */
const start = async() => {
    const pending = new Pending('theme_kenda/insert:open');
    const status = panel.querySelector(SELECTORS.status);
    field.value = '';
    field.focus();
    status.textContent = '';
    try {
        const params = {name: '{name}', count: '{count}'};
        const requests = STRINGS.map((key) => ({
            key,
            component: 'theme_kenda',
            param: key === 'palettecount' ? params.count : params.name,
        }));
        const texts = await getStrings(requests);
        strings = Object.fromEntries(STRINGS.map((key, index) => [key, texts[index]]));
        await editor.getInitialStatePromise();
        fillPlaces();
        await load();
        filter();
    } catch (error) {
        status.textContent = strings.palettefailed ?? '';
    }
    pending.resolve();
};

/**
 * Handles a click on something that can be added.
 *
 * @param {MouseEvent} event The event.
 */
const handleClick = (event) => {
    const option = event.target.closest(SELECTORS.option);
    if (!option) {
        return;
    }
    const {section, before} = getPlace();
    if (option.dataset.kendaEntry) {
        event.preventDefault();
        panel.close();
        editor.dispatch('addSection', section.id);
        return;
    }
    const name = getModule(option);
    const isQuick = [...document.querySelectorAll(SELECTORS.quick)].some((link) => link.dataset.modname === name);
    if (name && isQuick) {
        // Moodle adds these without a form.
        event.preventDefault();
        panel.close();
        editor.dispatch('newModule', name, section.id, before || undefined);
        return;
    }
    const url = new URL(option.href);
    url.searchParams.set('section', section.number);
    url.searchParams.set('sectionid', section.id);
    url.searchParams.set('beforemod', before);
    option.href = url.href;
};

/**
 * Opens the window with the key /. It always works in the content of the course, and elsewhere if shortcuts are on.
 *
 * @param {KeyboardEvent} event The event.
 */
const handleKey = (event) => {
    if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey || event.isComposing || isTaken(event)) {
        return;
    }
    const isAllowed = document.querySelector(SELECTORS.toggle)?.checked || !!event.target.closest(SELECTORS.content);
    if (isAllowed && !document.querySelector('dialog[open]')) {
        event.preventDefault();
        document.querySelector(SELECTORS.opener).click();
    }
};

/**
 * Remembers what the person uses in the content of the course.
 *
 * @param {Event} event The event.
 */
const remember = (event) => {
    if (event.target.closest?.(SELECTORS.content)) {
        touched = event.target;
    }
};

/**
 * Starts the module.
 */
export const init = () => {
    panel = document.querySelector(SELECTORS.panel);
    field = panel.querySelector(SELECTORS.field);
    place = panel.querySelector(SELECTORS.place);
    editor = getCurrentCourseEditor();

    // A click between the activities of a section gives it the focus, so that the key works there.
    document.querySelectorAll(`${SELECTORS.content} ${SELECTORS.section}:not([tabindex])`).forEach((section) => {
        section.tabIndex = -1;
    });
    panel.addEventListener('theme_kenda/shell:opened', start);
    panel.addEventListener('click', handleClick);
    field.addEventListener('input', () => {
        if (isLoaded) {
            filter();
        }
    });
    field.addEventListener('keydown', (event) => handleFieldKey(panel, field, event));
    place.addEventListener('change', filter);
    document.addEventListener('pointerdown', remember);
    document.addEventListener('focusin', remember);
    document.addEventListener('keydown', handleKey);

    if (window.location.hash === HASH) {
        window.history.replaceState(null, '', window.location.pathname + window.location.search);
        document.querySelector(SELECTORS.opener).click();
    }
};
