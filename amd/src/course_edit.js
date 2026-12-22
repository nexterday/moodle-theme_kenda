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
import {addKeys} from 'theme_kenda/keys';

const SELECTORS = {
    bar: '[data-region="kenda-undo"]',
    text: '[data-region="kenda-undo-text"]',
    undo: '[data-action="kenda-undo"]',
    close: '[data-action="kenda-undo-close"]',
    completion: '[data-region="kenda-bulk-completion"]',
    bulk: '[data-for="bulkactions"]',
    bulkOn: '[data-for="enableBulk"]',
    content: '.course-content',
    tools: '.kenda-tools',
    activity: '.course-content [data-for="cmitem"][data-id]',
    section: '.course-content [data-for="section"][data-id]',
    card: '.activity-item',
    settings: 'a.editing_update',
    select: '[data-action="toggleSelectionCm"]',
    chosen: '.kenda-chosen',
};

const CLASSES = {
    hiddenActivity: 'hiddenactivity',
    hiddenSection: 'hidden',
    indented: 'indented',
    chosen: 'kenda-chosen',
};

let editor = null;
let bar = null;
let undo = null;
let isUndoing = false;
let chosenId = null;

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
 * Hides the bar with the last change.
 */
const closeBar = () => {
    bar.hidden = true;
    undo = null;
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
 * Says what happened.
 *
 * @param {String} text The text.
 * @param {Function|null} action What the button does, null if nothing can be undone. Returns what was changed on the page.
 */
const showBar = (text, action) => {
    undo = action;
    bar.hidden = false;
    bar.querySelector(SELECTORS.undo).hidden = !action;
    // The region has to be there before its text changes. Otherwise screen readers do not read it.
    bar.querySelector(SELECTORS.text).textContent = text;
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
    showBar(await getString(change.text, 'theme_kenda', name), async() => {
        await change.undo(before);
        return getElements(change.selector, [before[0].id])[0];
    });
};

/**
 * Undoes the last change.
 *
 * @returns {Boolean} Whether there was one.
 */
const undoLast = () => {
    const action = undo;
    if (!action) {
        return false;
    }
    const pending = new Pending('theme_kenda/course_edit:undo');
    const hadFocus = bar.contains(document.activeElement);
    closeBar();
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
    return true;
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
        showBar([text, error.message].filter((part) => part).join(' '), null);
        return;
    }
    if (before.length && !isUndoing) {
        await offerUndo(change, before);
    }
};

/**
 * Presses something on the page.
 *
 * @param {HTMLElement|null|undefined} element The element.
 * @returns {Boolean} Whether there was something to press.
 */
const press = (element) => {
    element?.click();
    return !!element;
};

/**
 * Returns the activity that was chosen with the keyboard, or that has the focus.
 *
 * @returns {HTMLElement|undefined}
 */
const getChosen = () => document.activeElement.closest(SELECTORS.activity) ?? getElements(SELECTORS.activity, [chosenId])[0];

/**
 * Marks an activity and gives it the focus.
 *
 * @param {HTMLElement} activity The activity.
 */
const choose = (activity) => {
    document.querySelectorAll(SELECTORS.chosen).forEach((other) => other.classList.remove(CLASSES.chosen));
    chosenId = activity.dataset.id;
    activity.classList.add(CLASSES.chosen);
    activity.tabIndex = -1;
    activity.focus();
};

/**
 * Goes to another activity.
 *
 * @param {Number} step 1 for the next one, -1 for the previous one.
 * @returns {Boolean}
 */
const go = (step) => {
    const activities = [...document.querySelectorAll(SELECTORS.activity)].filter((item) => item.getClientRects().length);
    const index = activities.indexOf(getChosen());
    const next = activities[index < 0 ? 0 : index + step];
    if (next) {
        choose(next);
    }
    return !!next;
};

/**
 * Presses a command in the menu of the chosen activity. The menu only has what the person may do.
 *
 * @param {String} name The command.
 * @returns {Boolean}
 */
const command = (name) => {
    const activity = getChosen();
    if (activity) {
        chosenId = activity.dataset.id;
    }
    return press(activity?.querySelector(`[data-action="${name}"]`));
};

/**
 * Hides the chosen activity, or shows it.
 *
 * @returns {Boolean}
 */
const toggleVisibility = () => {
    const activity = getChosen();
    const cm = activity && [...editor.state.cm.values()].find(({id}) => String(id) === activity.dataset.id);
    return !!cm && command(cm.visible && !cm.stealth ? 'cmHide' : 'cmShow');
};

/**
 * Selects the chosen activity for a change of several ones.
 *
 * @returns {Boolean}
 */
const toggleSelection = () => {
    const activity = getChosen();
    const box = activity?.querySelector(SELECTORS.select);
    if (!box) {
        return false;
    }
    chosenId = activity.dataset.id;
    if (!editor.state.bulk?.enabled) {
        press(document.querySelector(SELECTORS.bulkOn));
    }
    return press(box);
};

/**
 * Keeps the mark when Moodle draws the chosen activity again.
 */
const keepChosen = () => {
    if (chosenId === null || document.querySelector(SELECTORS.chosen)) {
        return;
    }
    const activity = getElements(SELECTORS.activity, [chosenId])[0];
    if (!activity) {
        return;
    }
    activity.classList.add(CLASSES.chosen);
    activity.tabIndex = -1;
    if (document.activeElement === document.body) {
        activity.focus({preventScroll: true});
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
    bar = document.querySelector(SELECTORS.bar);
    editor = getCurrentCourseEditor();
    await editor.getInitialStatePromise();

    const wrapped = {};
    Object.entries(CHANGES).filter(([name]) => editor.mutations[name]).forEach(([name, change]) => {
        wrapped[name] = wrap(editor.mutations[name], change);
    });
    OTHERS.filter((name) => editor.mutations[name]).forEach((name) => {
        const original = editor.mutations[name];
        wrapped[name] = (...args) => {
            closeBar();
            return original.apply(editor.mutations, args);
        };
    });
    editor.addMutations(wrapped);

    bar.querySelector(SELECTORS.undo).addEventListener('click', undoLast);
    bar.querySelector(SELECTORS.close).addEventListener('click', () => {
        closeBar();
        focus(null);
    });
    addCompletion(completionUrl);
    addKeys('course', {
        j: () => go(1),
        k: () => go(-1),
        e: () => press(getChosen()?.querySelector(SELECTORS.settings)),
        h: toggleVisibility,
        m: () => command('moveCm'),
        d: () => command('cmDuplicate'),
        x: toggleSelection,
        z: undoLast,
    });
    const content = document.querySelector(SELECTORS.content);
    if (content) {
        new MutationObserver(keepChosen).observe(content, {childList: true, subtree: true});
    }
    pending.resolve();
};
