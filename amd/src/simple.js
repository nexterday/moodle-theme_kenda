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
 * Simple view: size of the text, help, and the rest of the dashboard.
 *
 * @module     theme_kenda/simple
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';
import Pending from 'core/pending';
import {getString} from 'core/str';
import {setUserPreference} from 'core_user/repository';

const SELECTORS = {
    sizes: '[data-region="kenda-sizes"]',
    help: '[data-region="kenda-help"]',
    helpStatus: '[data-region="kenda-help-status"]',
    showAll: '[data-action="kenda-show-all"]',
};

const TEXT_PREFERENCE = 'theme_kenda_examtext';
const CLASS_ALL = 'kenda-simple-all';

/**
 * Changes the size of the text and remembers it.
 *
 * @param {String} size Percent.
 */
const changeSize = async(size) => {
    document.documentElement.dataset.kendaText = size;
    const pending = new Pending('theme_kenda/simple:size');
    try {
        await setUserPreference(TEXT_PREFERENCE, size);
    } catch (error) {
        window.console.warn(error);
    }
    pending.resolve();
};

/**
 * Sends the message to the teacher.
 *
 * @param {HTMLFormElement} form The form.
 */
const sendHelp = async(form) => {
    const status = form.querySelector(SELECTORS.helpStatus);
    const text = form.elements.text.value.trim();
    if (!text) {
        status.textContent = await getString('helpempty', 'theme_kenda');
        form.elements.text.focus();
        return;
    }
    const pending = new Pending('theme_kenda/simple:help');
    const button = form.querySelector('[type="submit"]');
    button.disabled = true;
    try {
        const [message] = await Promise.resolve(fetchMany([{
            methodname: 'core_message_send_instant_messages',
            args: {messages: [{
                touserid: Number(form.elements.to.value),
                text: `${text}\n\n${form.dataset.title}\n${form.dataset.address}`,
                textformat: 2,
            }]},
        }])[0]);
        if (message.msgid < 0) {
            throw new Error(message.errormessage);
        }
        form.elements.text.value = '';
        status.textContent = await getString('helpsent', 'theme_kenda');
    } catch (error) {
        window.console.warn(error);
        status.textContent = await getString('helpfailed', 'theme_kenda');
    }
    button.disabled = false;
    pending.resolve();
};

/**
 * Starts the module.
 */
export const init = () => {
    document.querySelector(SELECTORS.sizes).addEventListener('change', (event) => changeSize(event.target.value));
    document.addEventListener('click', (event) => {
        const all = event.target.closest(SELECTORS.showAll);
        if (all) {
            document.body.classList.add(CLASS_ALL);
            all.hidden = true;
        }
    });
    document.addEventListener('submit', (event) => {
        if (event.target.matches(SELECTORS.help)) {
            event.preventDefault();
            sendHelp(event.target);
        }
    });
    document.querySelectorAll(SELECTORS.showAll).forEach((button) => {
        button.hidden = false;
    });
};
