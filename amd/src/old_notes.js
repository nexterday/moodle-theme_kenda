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
 * Lets people save the notes that earlier versions of the theme kept in this browser, and delete them after that.
 *
 * @module     theme_kenda/old_notes
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {deleteCancelPromise} from 'core/notification';
import Pending from 'core/pending';
import {getString} from 'core/str';
import {getNotes, removeNotes} from 'theme_kenda/notes_store';

const SELECTORS = {
    box: '[data-region="kenda-old-notes"]',
    save: '[data-action="kenda-old-notes-save"]',
    remove: '[data-action="kenda-old-notes-delete"]',
    status: '[data-region="kenda-old-notes-status"]',
};

const FILE = 'notes.md';

/**
 * Returns the line above a note: when it was taken, and the part of the text that it is about.
 *
 * @param {Object} note The note.
 * @returns {String}
 */
const getHeading = (note) => {
    const time = new Date(note.time).toLocaleString(
        document.documentElement.lang || undefined,
        {dateStyle: 'medium', timeStyle: 'short'},
    );
    return [time, note.section].filter(Boolean).join(' · ');
};

/**
 * Puts things that belong together next to each other.
 *
 * @param {Object[]} notes The notes.
 * @param {String} key Name of the id that they have in common.
 * @returns {Array[]}
 */
const group = (notes, key) => {
    const groups = new Map();
    notes.forEach((note) => groups.set(note[key], [...groups.get(note[key]) ?? [], note]));
    return [...groups.values()];
};

/**
 * Returns the notes as Markdown, by course and activity. Names can have changed, so the last one counts.
 *
 * @param {Object[]} notes The notes.
 * @returns {String}
 */
const getText = (notes) => group(notes, 'courseid').flatMap((course) => [
    `# ${course[course.length - 1].course}`,
    ...group(course, 'cmid').flatMap((activity) => [
        `## ${activity[activity.length - 1].activity}`,
        ...activity.flatMap((note) => [`**${getHeading(note)}**`, note.text]),
    ]),
]).join('\n\n');

/**
 * Saves the notes as a file.
 *
 * @param {Object[]} notes The notes.
 */
const saveFile = (notes) => {
    const link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob([`${getText(notes)}\n`], {type: 'text/markdown'}));
    link.download = FILE;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 10000);
};

/**
 * Asks, and then deletes the notes.
 *
 * @param {HTMLElement} box The message with the buttons.
 * @param {Object[]} notes The notes.
 */
const remove = async(box, notes) => {
    try {
        await deleteCancelPromise(
            getString('oldnotesdelete', 'theme_kenda'),
            getString('oldnotesconfirm', 'theme_kenda', notes.length),
            getString('delete', 'core'),
        );
    } catch {
        // The person wants to keep them.
        return;
    }
    const pending = new Pending('theme_kenda/old_notes:remove');
    try {
        await removeNotes(box.dataset.site, notes);
        box.hidden = true;
    } catch (error) {
        window.console.warn(error);
        box.querySelector(SELECTORS.status).textContent = await getString('oldnotesfailed', 'theme_kenda');
    }
    pending.resolve();
};

/**
 * Starts the module. The message only shows if there are notes of this person in this browser.
 */
export const init = async() => {
    const pending = new Pending('theme_kenda/old_notes');
    const box = document.querySelector(SELECTORS.box);
    try {
        const notes = await getNotes(box.dataset.site, Number(box.dataset.userid));
        if (notes.length) {
            box.querySelector(SELECTORS.save).addEventListener('click', () => {
                saveFile(notes);
                // Nobody should delete them before there is a file.
                box.querySelector(SELECTORS.remove).hidden = false;
            });
            box.querySelector(SELECTORS.remove).addEventListener('click', () => remove(box, notes));
            box.hidden = false;
        }
    } catch (error) {
        // Without a database, there are no notes.
        window.console.warn(error);
    }
    pending.resolve();
};
