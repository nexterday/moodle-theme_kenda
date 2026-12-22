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
 * Says so when a step is done since the last visit. The browser only remembers it until its tab is closed.
 *
 * @module     theme_kenda/progress
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from 'core/pending';
import {getString} from 'core/str';

const SELECTOR = '[data-region="kenda-progress"]';
const PREFIX = 'theme_kenda_progress_';
const CLASS_NEW = 'kenda-progress-new';

/**
 * Returns what was done before, and remembers what is done now.
 *
 * @param {String} key The person and the course.
 * @param {Object} now Numbers of steps and units.
 * @returns {Object|null}
 */
const swap = (key, now) => {
    try {
        const before = JSON.parse(window.sessionStorage.getItem(PREFIX + key));
        window.sessionStorage.setItem(PREFIX + key, JSON.stringify(now));
        return before;
    } catch (error) {
        // Without storage, there is nothing to compare with.
        return null;
    }
};

/**
 * Starts the module.
 */
export const init = async() => {
    const region = document.querySelector(SELECTOR);
    const now = {done: Number(region.dataset.done), units: Number(region.dataset.units)};
    const before = swap(region.dataset.key, now);
    if (!before || now.done <= before.done) {
        return;
    }
    const pending = new Pending('theme_kenda/progress');
    try {
        region.textContent = await getString(now.units > before.units ? 'progressunit' : 'progressstep', 'theme_kenda');
        region.classList.add(CLASS_NEW);
    } catch (error) {
        window.console.warn(error);
    }
    pending.resolve();
};
