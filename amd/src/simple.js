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
 * Simple view: size of the text, listening, help, and the rest of the dashboard.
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
import {getBlocks} from 'theme_kenda/reader_text';
import {createUtterance, getLanguage, getVoices, isSupported} from 'theme_kenda/voices';

const SELECTORS = {
    sizes: '[data-region="kenda-sizes"]',
    listen: '[data-action="kenda-listen"]',
    listenLabel: '.kenda-item-label',
    // Pages and books have a button of their own, which also shows the paragraph.
    readerListen: '[data-action="kenda-reader-listen"]',
    home: '[data-region="kenda-home"]',
    main: '[role="main"]',
    help: '[data-region="kenda-help"]',
    helpStatus: '[data-region="kenda-help-status"]',
    showAll: '[data-action="kenda-show-all"]',
};

const TEXT_PREFERENCE = 'theme_kenda_examtext';
const CLASS_ALL = 'kenda-simple-all';

// Counts the starts, so that a text that was stopped does not go on.
let speech = 0;
let speaking = false;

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
 * Shows whether the page is read aloud.
 *
 * @param {Boolean} active Whether it is.
 */
const showSpeaking = async(active) => {
    speaking = active;
    const label = await getString(active ? 'readaloudstop' : 'readaloud', 'theme_kenda');
    document.querySelectorAll(SELECTORS.listen).forEach((button) => {
        button.setAttribute('aria-pressed', String(active));
        button.querySelector(SELECTORS.listenLabel).textContent = label;
    });
};

/**
 * Stops reading aloud.
 */
const stop = () => {
    speech++;
    window.speechSynthesis.cancel();
    showSpeaking(false);
};

/**
 * Reads texts aloud, one after the other.
 *
 * @param {Array} blocks Objects with element and text.
 * @param {Number} id Which start this belongs to.
 */
const speak = (blocks, id) => {
    if (id !== speech) {
        return;
    }
    const [block, ...rest] = blocks;
    if (!block) {
        stop();
        return;
    }
    const utterance = createUtterance(block.element, block.text);
    if (!utterance) {
        speak(rest, id);
        return;
    }
    utterance.addEventListener('end', () => speak(rest, id));
    utterance.addEventListener('error', () => {
        if (id === speech) {
            stop();
        }
    });
    window.speechSynthesis.speak(utterance);
};

/**
 * Starts or stops reading the page aloud.
 */
const toggleListening = () => {
    const reader = document.querySelector(SELECTORS.readerListen);
    if (reader && !reader.hidden) {
        reader.click();
        return;
    }
    if (speaking) {
        stop();
        return;
    }
    const roots = [...document.querySelectorAll(`${SELECTORS.home}, ${SELECTORS.main}`)];
    speech++;
    showSpeaking(true);
    speak(roots.flatMap((root) => getBlocks(root)), speech);
};

/**
 * Offers to listen, if this device has a voice for the page.
 */
const setupListening = () => {
    if (!isSupported()) {
        return;
    }
    const update = () => {
        const silent = !getVoices(getLanguage(document.body)).length;
        document.querySelectorAll(SELECTORS.listen).forEach((button) => {
            button.hidden = silent;
        });
    };
    // Some browsers load their voices late, and some keep talking when the page is gone.
    window.speechSynthesis.addEventListener?.('voiceschanged', update);
    window.addEventListener('pagehide', () => window.speechSynthesis.cancel());
    update();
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
        if (event.target.closest(SELECTORS.listen)) {
            toggleListening();
        }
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
    setupListening();
};
