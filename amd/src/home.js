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
 * Loads the lists at the top of the dashboard, and saves the goal for the week.
 *
 * @module     theme_kenda/home
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Fragment from 'core/fragment';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {setUserPreference} from 'core_user/repository';

const SELECTOR = '[data-region="kenda-home-lists"]';
const GOAL = '[data-action="kenda-goal"]';

/**
 * Loads the lists.
 *
 * @param {HTMLElement} region Where they go. It says which component has them.
 */
const load = async(region) => {
    const {component, fragment, contextid, args} = region.dataset;
    region.innerHTML = await Promise.resolve(Fragment.loadFragment(component, fragment, contextid, JSON.parse(args || '{}')));
};

/**
 * Saves the goal and shows what is done of it.
 *
 * @param {HTMLElement} region The lists.
 * @param {HTMLSelectElement} field The goal.
 */
const saveGoal = async(region, field) => {
    const pending = new Pending('theme_kenda/home:goal');
    try {
        await setUserPreference(field.name, field.value);
        await load(region);
        const newField = region.querySelector(GOAL);
        if (newField) {
            newField.focus();
        }
    } catch (error) {
        Notification.exception(error);
    }
    pending.resolve();
};

/**
 * Starts the module. If it fails, the links that are there from the start stay.
 */
export const init = async() => {
    const region = document.querySelector(SELECTOR);
    const pending = new Pending('theme_kenda/home');
    region.addEventListener('change', (e) => {
        const field = e.target.closest(GOAL);
        if (field) {
            saveGoal(region, field);
        }
    });
    try {
        await load(region);
    } catch (error) {
        window.console.warn(error);
    }
    pending.resolve();
};
