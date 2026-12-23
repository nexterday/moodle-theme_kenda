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
 * The notes that earlier versions of the theme kept in the database of the browser. Nothing is sent anywhere.
 *
 * @module     theme_kenda/notes_store
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const DATABASE = 'theme_kenda';
const STORE = 'notes';
const INDEX = 'course';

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
 * Opens the database of a site. It is not created if it is not there.
 *
 * @param {String} site Address of the site. Sites in folders of one server share their databases.
 * @returns {Promise<IDBDatabase|null>} Null if there is none.
 */
const open = async(site) => {
    const request = indexedDB.open(`${DATABASE}:${site}`);
    let isNew = false;
    request.onupgradeneeded = () => {
        isNew = true;
        request.transaction.abort();
    };
    try {
        return await wait(request);
    } catch (error) {
        if (isNew) {
            return null;
        }
        throw error;
    }
};

/**
 * Returns all notes that a person took on a site.
 *
 * @param {String} site Address of the site.
 * @param {Number} userid The person.
 * @returns {Promise<Object[]>} By course, the oldest first.
 */
export const getNotes = async(site, userid) => {
    const database = await open(site);
    if (!database) {
        return [];
    }
    try {
        // Lists are greater than any number.
        const range = IDBKeyRange.bound([userid], [userid, []]);
        return await wait(database.transaction(STORE).objectStore(STORE).index(INDEX).getAll(range));
    } finally {
        database.close();
    }
};

/**
 * Deletes notes.
 *
 * @param {String} site Address of the site.
 * @param {Object[]} notes The notes.
 */
export const removeNotes = async(site, notes) => {
    const database = await open(site);
    try {
        const transaction = database.transaction(STORE, 'readwrite');
        notes.forEach(({id}) => transaction.objectStore(STORE).delete(id));
        await new Promise((resolve, reject) => {
            transaction.oncomplete = resolve;
            transaction.onabort = () => reject(transaction.error);
        });
    } finally {
        database.close();
    }
};
