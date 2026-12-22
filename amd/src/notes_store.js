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
 * Keeps notes in the database of the browser. Nothing is sent anywhere.
 *
 * @module     theme_kenda/notes_store
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const DATABASE = 'theme_kenda';
const STORE = 'notes';

let database = null;

/**
 * Waits for a request to the database.
 *
 * @param {IDBRequest} request The request.
 * @returns {Promise}
 */
const wait = (request) => new Promise((resolve, reject) => {
    request.onsuccess = () => resolve(request.result);
    request.onerror = () => reject(request.error);
});

/**
 * Waits until a change is written.
 *
 * @param {Function} change Gets the store and returns a request.
 * @returns {Promise} The result of the request.
 */
const write = (change) => new Promise((resolve, reject) => {
    const transaction = database.transaction(STORE, 'readwrite');
    const request = change(transaction.objectStore(STORE));
    transaction.oncomplete = () => resolve(request.result);
    transaction.onabort = () => reject(transaction.error);
});

/**
 * Opens the database. Fails if the browser does not allow it.
 *
 * @param {String} site Address of the site. Sites in folders of one server share their databases.
 */
export const open = async(site) => {
    const request = indexedDB.open(`${DATABASE}:${site}`, 1);
    request.onupgradeneeded = () => {
        const store = request.result.createObjectStore(STORE, {keyPath: 'id', autoIncrement: true});
        store.createIndex('course', ['userid', 'courseid']);
    };
    database = await wait(request);
    // Another tab may need a newer version one day.
    database.onversionchange = () => database.close();
};

/**
 * Returns the notes that a person took in a course.
 *
 * @param {Number} userid The person.
 * @param {Number} courseid The course.
 * @returns {Promise<Object[]>} The oldest first.
 */
export const getNotes = (userid, courseid) => wait(
    database.transaction(STORE).objectStore(STORE).index('course').getAll([userid, courseid])
);

/**
 * Saves a note.
 *
 * @param {Object} note The note. One that was removed keeps its id.
 * @returns {Promise<Number>} The id.
 */
export const saveNote = (note) => write((store) => store.put(note));

/**
 * Removes a note.
 *
 * @param {Number} id The note.
 * @returns {Promise}
 */
export const removeNote = (id) => write((store) => store.delete(id));
