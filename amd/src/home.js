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
 * Loads dates, courses and feedback for the top of the dashboard.
 *
 * @module     theme_kenda/home
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Fragment from 'core/fragment';
import Pending from 'core/pending';

const SELECTOR = '[data-region="kenda-home-lists"]';

/**
 * Starts the module. If it fails, the links to the calendar and the courses stay.
 */
export const init = async() => {
    const region = document.querySelector(SELECTOR);
    const pending = new Pending('theme_kenda/home');
    try {
        region.innerHTML = await Promise.resolve(Fragment.loadFragment('theme_kenda', 'home', region.dataset.contextid, {}));
    } catch (error) {
        window.console.warn(error);
    }
    pending.resolve();
};
