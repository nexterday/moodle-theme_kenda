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
 * Notes beside something to read. They stay in this browser, and can be saved as a file or printed.
 *
 * @module     theme_kenda/notes
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from 'core/pending';
import {getString} from 'core/str';
import {getNotes, open, removeNote, saveNote} from 'theme_kenda/notes_store';

const SELECTORS = {
    panel: '[data-region="kenda-notes"]',
    toggle: '[data-action="kenda-notes-toggle"]',
    label: '[data-region="kenda-notes-label"]',
    form: '[data-region="kenda-notes-form"]',
    status: '[data-region="kenda-notes-status"]',
    none: '[data-region="kenda-notes-none"]',
    list: '[data-region="kenda-notes-list"]',
    tools: '[data-region="kenda-notes-tools"]',
    undo: '[data-action="kenda-notes-undo"]',
    section: '[data-region="kenda-reader-outline"] [aria-current]',
    content: '.main-inner',
};

const CLASS_OPEN = 'kenda-notes-open';
const ROOM = '--kenda-notes-room';
// Distance between the text and the panel, or the edge of the content, in pixels.
const GAP = 8;

let panel = null;
let toggle = null;
let field = null;
let place = null;
let draftKey = '';
let removed = null;

/**
 * Returns when a note was taken, in the language of the page.
 *
 * @param {Object} note The note.
 * @returns {String}
 */
const getTime = (note) => new Date(note.time).toLocaleString(
    document.documentElement.lang || undefined,
    {dateStyle: 'medium', timeStyle: 'short'},
);

/**
 * Creates an element with a text.
 *
 * @param {String} tag The tag.
 * @param {String} text The text.
 * @param {String} className The class.
 * @returns {HTMLElement}
 */
const create = (tag, text, className = '') => {
    const element = document.createElement(tag);
    element.textContent = text;
    element.className = className;
    return element;
};

/**
 * Keeps what is in the field while the person goes to another page in this tab.
 *
 * @param {String} text The text.
 */
const keepDraft = (text) => {
    try {
        if (text) {
            sessionStorage.setItem(draftKey, text);
        } else {
            sessionStorage.removeItem(draftKey);
        }
    } catch (error) {
        window.console.warn(error);
    }
};

/**
 * Tells the person what happened.
 *
 * @param {String} key The string.
 * @param {Boolean} canUndo Whether to offer the way back.
 */
const report = async(key, canUndo = false) => {
    panel.querySelector(SELECTORS.undo).hidden = !canUndo;
    panel.querySelector(SELECTORS.status).textContent = await getString(key, 'theme_kenda');
};

/**
 * Creates the entry of a note.
 *
 * @param {Object} note The note.
 * @returns {Promise<HTMLElement>}
 */
const createItem = async(note) => {
    const time = getTime(note);
    const item = create('li', '', 'kenda-notes-item');
    const about = create('div', '', 'kenda-notes-about');
    about.append(create('span', [time, note.section].filter(Boolean).join(' · ')));
    const button = create('button', '×', 'kenda-reader-button');
    button.type = 'button';
    button.dataset.noteid = note.id;
    button.setAttribute('aria-label', await getString('notesdelete', 'theme_kenda', time));
    about.append(button);
    item.append(about, create('p', note.text, 'kenda-notes-text'));
    return item;
};

/**
 * Shows the notes of this activity, the newest first.
 */
const showNotes = async() => {
    const all = await getNotes(place.userid, place.courseid);
    const notes = all.filter((note) => note.cmid === place.cmid).reverse();
    const items = await Promise.all(notes.map(createItem));
    panel.querySelector(SELECTORS.list).replaceChildren(...items);
    panel.querySelector(SELECTORS.none).hidden = notes.length > 0;
    panel.querySelector(SELECTORS.tools).hidden = !all.length;
    toggle.querySelector(SELECTORS.label).textContent = notes.length
        ? await getString('notescount', 'theme_kenda', notes.length)
        : await getString('notes', 'theme_kenda');
};

/**
 * Saves what is in the field.
 */
const addNote = async() => {
    const text = field.value.trim();
    if (!text) {
        field.focus();
        return;
    }
    const section = document.querySelector(SELECTORS.section)?.textContent || panel.dataset.section;
    const {userid, courseid, cmid} = place;
    await saveNote({
        userid, courseid, cmid, section, text,
        course: panel.dataset.course,
        activity: panel.dataset.activity,
        time: Date.now(),
    });
    field.value = '';
    keepDraft('');
    await showNotes();
    await report('noteskept');
    field.focus();
};

/**
 * Removes a note, with a way back.
 *
 * @param {Number} id The note.
 */
const deleteNote = async(id) => {
    const notes = await getNotes(place.userid, place.courseid);
    removed = notes.find((note) => note.id === id) ?? null;
    await removeNote(id);
    await showNotes();
    await report('notesdeleted', !!removed);
    panel.querySelector(SELECTORS.undo).focus();
};

/**
 * Brings back the note that was removed last.
 */
const undo = async() => {
    if (removed) {
        await saveNote(removed);
        removed = null;
    }
    await showNotes();
    await report('noteskept');
    field.focus();
};

/**
 * Returns the notes of the course by activity.
 *
 * @returns {Promise<Object[]>} The name of each activity and its notes.
 */
const getByActivity = async() => {
    const groups = new Map();
    (await getNotes(place.userid, place.courseid)).forEach((note) => {
        groups.set(note.cmid, [...groups.get(note.cmid) ?? [], note]);
    });
    // Activities can have the same name, or a new one.
    return [...groups.values()].map((notes) => ({name: notes[notes.length - 1].activity, notes}));
};

/**
 * Saves the notes of the course as a Markdown file.
 */
const saveFile = async() => {
    const lines = [`# ${panel.dataset.course}`];
    (await getByActivity()).forEach(({name, notes}) => {
        lines.push(`## ${name}`);
        notes.forEach((note) => {
            lines.push(`**${[getTime(note), note.section].filter(Boolean).join(' · ')}**`, note.text);
        });
    });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob([`${lines.join('\n\n')}\n`], {type: 'text/markdown'}));
    link.download = `${panel.dataset.course.replace(/[^\p{L}\p{N}]+/gu, '-').replace(/^-|-$/g, '') || 'notes'}.md`;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 10000);
};

/**
 * Prints the notes of the course from a page of their own.
 */
const print = async() => {
    const groups = await getByActivity();
    const frame = document.createElement('iframe');
    frame.className = 'visually-hidden';
    frame.setAttribute('aria-hidden', 'true');
    frame.tabIndex = -1;
    document.body.append(frame);
    const page = frame.contentDocument;
    page.documentElement.lang = document.documentElement.lang;
    page.documentElement.dir = document.documentElement.dir;
    page.title = panel.dataset.course;
    page.body.append(create('h1', panel.dataset.course));
    groups.forEach(({name, notes}) => {
        page.body.append(create('h2', name));
        notes.forEach((note) => {
            const text = create('p', note.text);
            text.style.whiteSpace = 'pre-wrap';
            page.body.append(create('h3', [getTime(note), note.section].filter(Boolean).join(' · ')), text);
        });
    });
    frame.contentWindow.addEventListener('afterprint', () => frame.remove());
    frame.contentWindow.print();
};

/**
 * Lets the text end where the panel begins. In a wide window, the panel is beside the content anyway.
 */
const makeRoom = () => {
    const content = document.querySelector(SELECTORS.content);
    if (!content || panel.hidden) {
        return;
    }
    const inner = content.getBoundingClientRect();
    const outer = panel.getBoundingClientRect();
    const covered = document.documentElement.dir === 'rtl' ? outer.right - inner.left : inner.right - outer.left;
    document.body.style.setProperty(ROOM, `${Math.max(0, covered) + GAP}px`);
};

/**
 * Opens or closes the panel.
 *
 * @param {Boolean} isOpen Whether to open it.
 */
const show = (isOpen) => {
    panel.hidden = !isOpen;
    document.body.classList.toggle(CLASS_OPEN, isOpen);
    makeRoom();
    toggle.setAttribute('aria-expanded', String(isOpen));
    (isOpen ? field : toggle).focus();
};

/**
 * Runs something that needs the database.
 *
 * @param {Function} action The action.
 */
const run = async(action) => {
    const pending = new Pending('theme_kenda/notes');
    try {
        await action();
    } catch (error) {
        window.console.warn(error);
        await report('notesfailed');
    }
    pending.resolve();
};

const ACTIONS = {
    'kenda-notes-close': () => show(false),
    'kenda-notes-undo': () => run(undo),
    'kenda-notes-save': () => run(saveFile),
    'kenda-notes-print': () => run(print),
};

/**
 * Starts the module. Without a database in the browser, there are no notes.
 */
export const init = async() => {
    const pending = new Pending('theme_kenda/notes:init');
    panel = document.querySelector(SELECTORS.panel);
    toggle = document.querySelector(SELECTORS.toggle);
    field = panel.querySelector('textarea');
    place = {
        userid: Number(panel.dataset.userid),
        courseid: Number(panel.dataset.courseid),
        cmid: Number(panel.dataset.cmid),
    };
    draftKey = `theme_kenda/note/${panel.dataset.site}/${place.userid}/${place.cmid}`;
    try {
        await open(panel.dataset.site);
        await showNotes();
        field.value = sessionStorage.getItem(draftKey) ?? '';
    } catch (error) {
        window.console.warn(error);
        pending.resolve();
        return;
    }

    toggle.addEventListener('click', () => show(panel.hidden));
    window.addEventListener('resize', makeRoom);
    field.addEventListener('input', () => keepDraft(field.value));
    panel.querySelector(SELECTORS.form).addEventListener('submit', (event) => {
        event.preventDefault();
        run(addNote);
    });
    panel.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        if (button?.dataset.noteid) {
            run(() => deleteNote(Number(button.dataset.noteid)));
        } else {
            ACTIONS[button?.dataset.action]?.();
        }
    });
    panel.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            show(false);
        }
    });
    toggle.hidden = false;
    pending.resolve();
};
