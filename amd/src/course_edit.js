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
 * Changes on the course page show at once and can be undone.
 *
 * Moodle still makes every change. Its functions run first, and the page shows the result without waiting for the answer. If
 * the site does not accept a change, the page goes back to how it was, and says so.
 *
 * @module     theme_kenda/course_edit
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getCurrentCourseEditor} from 'core_courseformat/courseeditor';
import Pending from 'core/pending';
import {getString} from 'core/str';
import {add as addToast} from 'core/toast';

const SELECTORS = {
    message: '[data-region="kenda-undo"]',
    undo: '[data-action="kenda-undo"]',
    toast: '.toast',
    close: '[data-bs-dismiss="toast"]',
    completion: '[data-region="kenda-bulk-completion"]',
    bulk: '[data-for="bulkactions"]',
    tools: '.kenda-tools',
    activity: '.course-content [data-for="cmitem"][data-id]',
    section: '.course-content [data-for="section"][data-id]',
    card: '.activity-item',
};

const CLASSES = {
    hiddenActivity: 'hiddenactivity',
    hiddenSection: 'hidden',
    indented: 'indented',
};

// How long the way back is offered, in milliseconds. It stays longer while somebody points at it or has the focus in it.
const TIME_TO_UNDO = 20000;

let editor = null;
let undo = null;
let isUndoing = false;
// Counts the messages, so that an older one does not appear after a newer one.
let latest = 0;

/**
 * Tells whether a list has an id. Some ids are numbers, others are texts.
 *
 * @param {Array} list The ids.
 * @param {String|Number} id The id.
 * @returns {Boolean}
 */
const has = (list, id) => list.some((other) => String(other) === String(id));

/**
 * Returns the parts of the page for some ids.
 *
 * @param {String} selector What to look for.
 * @param {Array} ids The ids.
 * @returns {HTMLElement[]}
 */
const getElements = (selector, ids) => [...document.querySelectorAll(selector)].filter(({dataset}) => has(ids, dataset.id));

/**
 * Returns the text of a name that is HTML.
 *
 * @param {String} html The name.
 * @returns {String}
 */
const getText = (html) => new DOMParser().parseFromString(html ?? '', 'text/html').body.textContent.trim();

/**
 * Changes the state of the course on this page only.
 *
 * @param {Function} change What to do.
 */
const changeState = (change) => {
    editor.stateManager.setReadOnly(false);
    try {
        change(editor.state);
    } finally {
        editor.stateManager.setReadOnly(true);
    }
};

/**
 * Puts lists of activities into their sections.
 *
 * @param {Map} lists The ids by the section.
 */
const setLists = (lists) => {
    const isLonger = ([id, list]) => list.length > editor.state.section.get(id).cmlist.length;
    // Moodle empties a section on the page without looking where its activities go. So they have to be elsewhere by then.
    const ordered = [...lists].sort((first, second) => isLonger(second) - isLonger(first));
    ordered.forEach(([id, list]) => changeState((state) => {
        state.section.get(id).cmlist = list;
    }));
};

/**
 * Remembers where activities are, and how they are shown.
 *
 * @param {Array} ids The activities.
 * @returns {Object[]} In the order of the course.
 */
const readActivities = (ids) => [...editor.state.section.values()].flatMap((section) => section.cmlist
    .map((id, index) => ({cm: editor.state.cm.get(id), next: section.cmlist[index + 1]}))
    .filter(({cm}) => cm && has(ids, cm.id))
    .map(({cm, next}) => ({
        id: cm.id, name: cm.name, visible: cm.visible, stealth: cm.stealth, indent: cm.indent, section: section.id, next,
    })));

/**
 * Remembers where sections are, and how they are shown.
 *
 * @param {Array} ids The sections.
 * @returns {Object[]} In the order of the course.
 */
const readSections = (ids) => {
    const list = editor.state.course.sectionlist;
    const listed = list.filter((id) => has(ids, id));
    const getPrevious = (id) => list[list.findIndex((other) => String(other) === String(id)) - 1];
    return [...listed, ...ids.filter((id) => !has(listed, id))]
        .map((id) => ({section: editor.state.section.get(id), previous: getPrevious(id)}))
        .filter(({section}) => section)
        .map(({section, previous}) => ({id: section.id, name: section.title, visible: section.visible, previous}));
};

/**
 * Shows or hides something at once.
 *
 * @param {String} selector What it is on the page.
 * @param {String} inner The part that has the class, empty for all of it.
 * @param {String} name The class.
 * @param {Array} ids The ids.
 * @param {Boolean} isOn Whether to have the class.
 * @returns {Function} Puts it back.
 */
const setClass = (selector, inner, name, ids, isOn) => {
    const changed = getElements(selector, ids)
        .map((element) => inner ? element.querySelector(inner) : element)
        .filter((element) => element && element.classList.contains(name) !== isOn);
    changed.forEach((element) => element.classList.toggle(name, isOn));
    return () => changed.forEach((element) => element.classList.toggle(name, !isOn));
};

/**
 * Moves activities at once.
 *
 * @param {Object[]} before The activities as they were.
 * @param {String|Number|undefined} targetSectionId The section to move to.
 * @param {String|Number|undefined} targetCmId The activity to move in front of. It counts more than the section.
 * @returns {Function} Moves them back.
 */
const moveActivities = (before, targetSectionId, targetCmId) => {
    const ids = before.map(({id}) => id);
    const sections = [...editor.state.section.values()];
    const target = targetCmId
        ? sections.find((section) => has(section.cmlist, targetCmId))
        : sections.find((section) => String(section.id) === String(targetSectionId));
    if (!target || (targetCmId && has(ids, targetCmId))) {
        return () => null;
    }
    const affected = sections.filter((section) => section === target || section.cmlist.some((id) => has(ids, id)));
    const old = new Map(affected.map((section) => [section.id, [...section.cmlist]]));
    const lists = new Map(affected.map((section) => [section.id, section.cmlist.filter((id) => !has(ids, id))]));
    const list = lists.get(target.id);
    const index = targetCmId ? list.findIndex((id) => String(id) === String(targetCmId)) : list.length;
    list.splice(index, 0, ...ids);
    setLists(lists);
    return () => setLists(old);
};

/**
 * Moves sections at once.
 *
 * @param {Object[]} before The sections as they were.
 * @param {String|Number} targetId The section to move behind.
 * @returns {Function} Moves them back.
 */
const moveSections = (before, targetId) => {
    const ids = before.map(({id}) => id);
    const old = [...editor.state.course.sectionlist];
    if (has(ids, targetId) || !has(old, targetId)) {
        return () => null;
    }
    const list = old.filter((id) => !has(ids, id));
    list.splice(list.findIndex((id) => String(id) === String(targetId)) + 1, 0, ...old.filter((id) => has(ids, id)));
    const setList = (value) => changeState((state) => {
        state.course.sectionlist = value;
    });
    setList(list);
    return () => setList(old);
};

/**
 * Asks Moodle to show things the way they were.
 *
 * @param {Object[]} before The things as they were.
 * @param {Object} names The change for each of the three ways: show, hide and stealth.
 */
const restoreVisibility = async(before, names) => {
    const groups = {show: [], hide: [], stealth: []};
    before.forEach(({id, visible, stealth}) => {
        const shown = visible ? 'show' : 'hide';
        groups[stealth ? 'stealth' : shown].push(id);
    });
    for (const [name, ids] of Object.entries(groups).filter(([, list]) => list.length)) {
        await editor.dispatch(names[name], ids);
    }
};

const ACTIVITY_NAMES = {show: 'cmShow', hide: 'cmHide', stealth: 'cmStealth'};
const SECTION_NAMES = {show: 'sectionShow', hide: 'sectionHide', stealth: 'sectionShow'};

/**
 * Describes a change of how activities are shown.
 *
 * @param {Boolean} isHidden Whether they look hidden after it.
 * @param {String} text Name of the string.
 * @returns {Object}
 */
const showActivities = (isHidden, text) => ({
    text,
    selector: SELECTORS.activity,
    read: readActivities,
    show: (before) => setClass(
        SELECTORS.activity, SELECTORS.card, CLASSES.hiddenActivity, before.map(({id}) => id), isHidden,
    ),
    undo: (before) => restoreVisibility(before, ACTIVITY_NAMES),
});

/**
 * Describes a change of how sections are shown.
 *
 * @param {Boolean} isHidden Whether they look hidden after it.
 * @param {String} text Name of the string.
 * @returns {Object}
 */
const showSections = (isHidden, text) => ({
    text,
    selector: SELECTORS.section,
    read: readSections,
    show: (before) => setClass(SELECTORS.section, '', CLASSES.hiddenSection, before.map(({id}) => id), isHidden),
    undo: (before) => restoreVisibility(before, SECTION_NAMES),
});

/**
 * Describes a change of the indentation.
 *
 * @param {Boolean} isIndented Whether they are indented after it.
 * @returns {Object}
 */
const indentActivities = (isIndented) => ({
    text: 'undoindent',
    selector: SELECTORS.activity,
    read: (ids) => readActivities(ids).filter(({indent}) => (Number(indent) > 0) !== isIndented),
    show: (before) => setClass(SELECTORS.activity, '', CLASSES.indented, before.map(({id}) => id), isIndented),
    undo: (before) => editor.dispatch(isIndented ? 'cmMoveLeft' : 'cmMoveRight', before.map(({id}) => id)),
});

const CHANGES = {
    cmShow: showActivities(false, 'undoshow'),
    cmHide: showActivities(true, 'undohide'),
    cmStealth: showActivities(true, 'undostealth'),
    cmMoveRight: indentActivities(true),
    cmMoveLeft: indentActivities(false),
    sectionShow: showSections(false, 'undoshow'),
    sectionHide: showSections(true, 'undohide'),
    cmMove: {
        text: 'undomove',
        selector: SELECTORS.activity,
        read: readActivities,
        show: moveActivities,
        undo: async(before) => {
            // From the last one on, so that the next one is always in its old place already.
            for (const {id, section, next} of [...before].reverse()) {
                await editor.dispatch('cmMove', [id], section, next);
            }
        },
    },
    sectionMoveAfter: {
        text: 'undomove',
        selector: SELECTORS.section,
        read: readSections,
        show: moveSections,
        undo: async(before) => {
            for (const {id, previous} of before) {
                await editor.dispatch('sectionMoveAfter', [id], previous);
            }
        },
    },
};

// After these, what was remembered may not be there any more.
const OTHERS = ['cmDelete', 'sectionDelete', 'cmDuplicate', 'addSection', 'newModule'];

/**
 * Returns the notifications with the last change.
 *
 * @returns {HTMLElement[]}
 */
const getToasts = () => [...document.querySelectorAll(SELECTORS.message)].map((message) => message.closest(SELECTORS.toast));

/**
 * Closes the notification with the last change.
 */
const closeMessage = () => {
    latest++;
    undo = null;
    getToasts().forEach((toast) => toast.querySelector(SELECTORS.close).click());
};

/**
 * Gives something the focus after the button that had it is gone.
 *
 * @param {HTMLElement|null|undefined} element The element.
 */
const focus = (element) => {
    const target = element ?? document.querySelector(SELECTORS.tools);
    if (target && !target.matches('a[href], button, [tabindex]')) {
        target.tabIndex = -1;
    }
    target?.focus();
};

/**
 * Says what happened, in a notification of Moodle.
 *
 * @param {String} text The text.
 * @param {Function|null} action What the button does, null if nothing can be undone. Returns what was changed on the page.
 */
const showMessage = async(text, action) => {
    closeMessage();
    const number = latest;
    const [label, note] = action ? await Promise.all([getString('undo', 'theme_kenda'), getString('undonote', 'theme_kenda')]) : [];
    if (number !== latest) {
        return;
    }
    undo = action;
    const message = document.createElement('span');
    message.dataset.region = 'kenda-undo';
    message.textContent = text;
    if (action) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-secondary btn-sm ms-2';
        button.dataset.action = 'kenda-undo';
        button.textContent = label;
        const hint = document.createElement('small');
        hint.className = 'd-block';
        hint.textContent = note;
        message.append(button, hint);
    }
    await addToast(message.outerHTML, {
        type: action ? 'info' : 'danger',
        autohide: !!action,
        delay: TIME_TO_UNDO,
        closeButton: true,
    });
};

/**
 * Offers to undo a change.
 *
 * @param {Object} change The change.
 * @param {Object[]} before The things as they were.
 */
const offerUndo = async(change, before) => {
    const name = before.length === 1
        ? getText(before[0].name)
        : await getString('undoitems', 'theme_kenda', before.length);
    await showMessage(await getString(change.text, 'theme_kenda', name), async() => {
        await change.undo(before);
        return getElements(change.selector, [before[0].id])[0];
    });
};

/**
 * Undoes the last change.
 */
const undoLast = () => {
    const action = undo;
    if (!action) {
        return;
    }
    const pending = new Pending('theme_kenda/course_edit:undo');
    const hadFocus = getToasts().some((toast) => toast.contains(document.activeElement));
    closeMessage();
    isUndoing = true;
    (async() => {
        try {
            const element = await action();
            if (hadFocus) {
                focus(element);
            }
        } finally {
            isUndoing = false;
            pending.resolve();
        }
    })();
};

/**
 * Makes a change of Moodle show at once.
 *
 * @param {Function} original The function of Moodle.
 * @param {Object} change The change.
 * @returns {Function}
 */
const wrap = (original, change) => async(stateManager, ids, ...targets) => {
    const mutations = editor.mutations;
    const before = change.read([...ids]);
    // The function of Moodle reads the old state before it waits for the site.
    const saved = original.apply(mutations, [stateManager, ids, ...targets]);
    let revert = () => null;
    try {
        revert = change.show(before, ...targets);
    } catch (error) {
        // Then the change shows when the site has answered.
        window.console.warn(error);
    }
    try {
        await saved;
    } catch (error) {
        window.console.warn(error);
        revert();
        mutations.unlockAll(stateManager);
        const text = await getString('undofailed', 'theme_kenda');
        await showMessage([text, error.message].filter((part) => part).join(' '), null);
        return;
    }
    if (before.length && !isUndoing) {
        await offerUndo(change, before);
    }
};

/**
 * Adds the way to the completion of several activities to the bar of Moodle, which shows it for activities only.
 *
 * @param {String} url The page for it.
 */
const addCompletion = (url) => {
    const template = document.querySelector(SELECTORS.completion);
    const list = document.querySelector(SELECTORS.bulk);
    if (!template || !list || !url) {
        return;
    }
    list.append(template.content.cloneNode(true));
    list.lastElementChild.querySelector('button').addEventListener('click', () => {
        const target = new URL(url);
        const {selectedType, selection} = editor.state.bulk;
        if (selectedType === 'cm' && selection.length) {
            selection.forEach((id) => target.searchParams.append('cmid[]', id));
            window.location.assign(target.href);
        }
    });
};

/**
 * Starts the module.
 *
 * @param {String} completionUrl The page for the completion of several activities, empty if the course does not track it.
 */
export const init = async(completionUrl) => {
    const pending = new Pending('theme_kenda/course_edit:init');
    editor = getCurrentCourseEditor();
    await editor.getInitialStatePromise();

    const wrapped = {};
    Object.entries(CHANGES).filter(([name]) => editor.mutations[name]).forEach(([name, change]) => {
        wrapped[name] = wrap(editor.mutations[name], change);
    });
    OTHERS.filter((name) => editor.mutations[name]).forEach((name) => {
        const original = editor.mutations[name];
        wrapped[name] = (...args) => {
            closeMessage();
            return original.apply(editor.mutations, args);
        };
    });
    editor.addMutations(wrapped);

    document.addEventListener('click', (event) => {
        if (event.target.closest(SELECTORS.undo)) {
            undoLast();
        }
    });
    addCompletion(completionUrl);
    pending.resolve();
};
