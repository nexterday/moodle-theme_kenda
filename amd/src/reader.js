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
 * The bar above pages and books: outline, reading time, the look of the text, one paragraph at a time, and listening.
 *
 * The text itself is not changed, except that headings without an id get one, so that the outline can link to them.
 *
 * @module     theme_kenda/reader
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from 'core/pending';
import {getString} from 'core/str';
import {setUserPreference} from 'core_user/repository';
import {countWords, getBlocks, getHeadings, getRoot} from 'theme_kenda/reader_text';

const SELECTORS = {
    bar: '[data-region="kenda-reader"]',
    menu: '[data-region="kenda-reader-menu"]',
    outline: '[data-region="kenda-reader-outline"]',
    outlineMenu: '[data-part="outline"]',
    current: '[aria-current]',
    time: '[data-region="kenda-reader-time"]',
    comfort: '[data-region="kenda-reader-comfort"]',
    focus: '[data-short="focus"]',
    frame: '[data-region="kenda-reader-frame"]',
    listen: '[data-action="kenda-reader-listen"]',
    listenLabel: '[data-region="kenda-reader-listen-label"]',
};

const CLASSES = {
    fading: 'kenda-reader-fading',
    link: 'kenda-reader-link',
    sub: 'kenda-reader-sub',
};

const WORDS_PER_MINUTE = 220;
// Shorter texts do not need a hint.
const MIN_WORDS = 50;
const MIN_HEADINGS = 2;
const MAX_HEADINGS = 100;
// Distance between the frame and its paragraph in pixels.
const MARGIN = 6;

let root = null;
let bar = null;
let frame = null;
let headings = [];
let blocks = [];
// The paragraph that is read aloud, and the one that the person chose.
let spoken = null;
let chosen = null;
let speech = 0;

/**
 * Fills the outline.
 */
const setupOutline = () => {
    const found = getHeadings(root).slice(0, MAX_HEADINGS);
    if (found.length < MIN_HEADINGS) {
        return;
    }
    const getLevel = (heading) => Number(heading.tagName[1]);
    const top = Math.min(...found.map(getLevel));
    const list = bar.querySelector(SELECTORS.outline);
    headings = found.map((heading, index) => {
        heading.id = heading.id || `kenda-heading-${index + 1}`;
        const link = document.createElement('a');
        link.className = CLASSES.link;
        link.href = `#${encodeURIComponent(heading.id)}`;
        link.textContent = heading.textContent.trim();
        const item = document.createElement('li');
        item.classList.toggle(CLASSES.sub, getLevel(heading) > top);
        item.append(link);
        list.append(item);
        return {heading, link};
    });
    list.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
            list.closest(SELECTORS.menu).open = false;
        }
    });
    bar.querySelector(SELECTORS.outlineMenu).hidden = false;
};

/**
 * Marks the part of the text that is at the top of the window.
 */
const updateOutline = () => {
    const edge = bar.getBoundingClientRect().bottom + 24;
    const current = headings.filter(({heading}) => heading.getBoundingClientRect().top <= edge).pop();
    headings.forEach((entry) => {
        if (entry === current) {
            entry.link.setAttribute('aria-current', 'true');
        } else {
            entry.link.removeAttribute('aria-current');
        }
    });
};

/**
 * Shows how long the text takes.
 */
const showTime = async() => {
    const text = getBlocks(root).map((block) => block.text).join('\n');
    const words = countWords(text, document.documentElement.lang);
    if (words < MIN_WORDS) {
        return;
    }
    const minutes = Math.max(1, Math.round(words / WORDS_PER_MINUTE));
    bar.querySelector(SELECTORS.time).textContent = minutes === 1
        ? await getString('readminute', 'theme_kenda')
        : await getString('readminutes', 'theme_kenda', minutes);
};

/**
 * Tells whether the person wants one paragraph at a time.
 *
 * @returns {Boolean}
 */
const isFocused = () => bar.querySelector(SELECTORS.focus).checked;

/**
 * Returns the paragraph that belongs to how far the page is scrolled: the first one at the start, the last one at the end.
 *
 * @returns {HTMLElement|null}
 */
const getScrolledBlock = () => {
    const edge = bar.getBoundingClientRect().bottom;
    const area = root.getBoundingClientRect();
    const room = window.innerHeight - edge;
    const way = area.height - room;
    const share = way > 0 ? Math.min(1, Math.max(0, (edge - area.top) / way)) : 0;
    const line = Math.max(edge, area.top) + share * (Math.min(window.innerHeight, area.bottom) - Math.max(edge, area.top));
    let best = null;
    let distance = Infinity;
    blocks.forEach(({element}) => {
        const {top, bottom} = element.getBoundingClientRect();
        const away = Math.max(top - line, line - bottom, 0);
        if (away < distance) {
            best = element;
            distance = away;
        }
    });
    return best;
};

/**
 * Puts the frame around the paragraph that is read.
 */
const updateFrame = () => {
    const element = spoken ?? (isFocused() ? chosen ?? getScrolledBlock() : null);
    frame.hidden = !element;
    if (!element) {
        return;
    }
    frame.classList.toggle(CLASSES.fading, isFocused());
    const {top, left, width, height} = element.getBoundingClientRect();
    // Physical sides, because the numbers come from the window.
    frame.style.top = `${top - MARGIN}px`;
    frame.style.left = `${left - MARGIN}px`;
    frame.style.width = `${width + 2 * MARGIN}px`;
    frame.style.height = `${height + 2 * MARGIN}px`;
};

/**
 * Reacts to everything that moves the text, once for each picture on the screen.
 */
const setupMoves = () => {
    let waiting = false;
    const update = () => {
        if (!waiting) {
            waiting = true;
            requestAnimationFrame(() => {
                waiting = false;
                updateOutline();
                updateFrame();
            });
        }
    };
    // The page can scroll in an element of the theme.
    document.addEventListener('scroll', (event) => {
        if (event.target.contains(root)) {
            chosen = null;
            update();
        }
    }, {capture: true, passive: true});
    window.addEventListener('resize', update);
    // Pictures that load, and larger text.
    new ResizeObserver(update).observe(root);
    root.addEventListener('click', (event) => {
        if (isFocused()) {
            chosen = blocks.find(({element}) => element.contains(event.target))?.element ?? null;
            update();
        }
    });
};

/**
 * Changes the look of the text and remembers it.
 *
 * @param {HTMLInputElement} input What was chosen.
 */
const changeComfort = async(input) => {
    const value = input.type === 'checkbox' ? Number(input.checked) : input.value;
    const prefix = `kenda-reading-${input.dataset.short}-`;
    document.body.classList.remove(...[...document.body.classList].filter((name) => name.startsWith(prefix)));
    document.body.classList.add(`${prefix}${value}`);
    blocks = getBlocks(root);
    chosen = null;
    updateFrame();

    const pending = new Pending('theme_kenda/reader:comfort');
    try {
        await setUserPreference(input.name, String(value));
    } catch (error) {
        // Guests have no preferences. The choice counts for this page.
        window.console.warn(error);
    }
    pending.resolve();
};

/**
 * Returns the voices on this device that speak the language of the text. Others would send the text to a service.
 *
 * @param {String} language The language.
 * @returns {SpeechSynthesisVoice[]}
 */
const getVoices = (language) => window.speechSynthesis.getVoices().filter((voice) => voice.localService
    && voice.lang.toLowerCase().split(/[-_]/)[0] === language.toLowerCase().split(/[-_]/)[0]);

/**
 * Returns the language of an element.
 *
 * @param {HTMLElement} element The element.
 * @returns {String}
 */
const getLanguage = (element) => element.closest('[lang]')?.lang || 'en';

/**
 * Shows whether the text is read aloud.
 *
 * @param {Boolean} active Whether it is.
 */
const showListening = async(active) => {
    const button = bar.querySelector(SELECTORS.listen);
    button.setAttribute('aria-pressed', String(active));
    button.querySelector(SELECTORS.listenLabel).textContent
        = await getString(active ? 'readaloudstop' : 'readaloud', 'theme_kenda');
};

/**
 * Stops reading aloud.
 */
const stopListening = () => {
    speech++;
    spoken = null;
    window.speechSynthesis.cancel();
    updateFrame();
    showListening(false);
};

/**
 * Reads a paragraph aloud, then the ones after it.
 *
 * @param {Number} index The paragraph.
 * @param {Number} id Which start of reading this belongs to.
 */
const speak = (index, id) => {
    if (id !== speech) {
        return;
    }
    if (index >= blocks.length) {
        stopListening();
        return;
    }
    const {element, text} = blocks[index];
    const utterance = new SpeechSynthesisUtterance(text.replace(/\s+/g, ' ').trim());
    utterance.lang = getLanguage(element);
    const voices = getVoices(utterance.lang);
    if (!voices.length) {
        // A quotation in a language that this device does not speak.
        speak(index + 1, id);
        return;
    }
    utterance.voice = voices.find((voice) => voice.default) ?? voices[0];
    utterance.addEventListener('end', () => speak(index + 1, id));
    utterance.addEventListener('error', () => {
        if (id === speech) {
            stopListening();
        }
    });

    spoken = element;
    const {top, bottom} = element.getBoundingClientRect();
    if (top < bar.getBoundingClientRect().bottom || bottom > window.innerHeight) {
        element.scrollIntoView({block: 'center'});
    }
    updateFrame();
    window.speechSynthesis.speak(utterance);
};

/**
 * Starts to read aloud at the first paragraph that is in view.
 */
const startListening = () => {
    blocks = getBlocks(root);
    const edge = bar.getBoundingClientRect().bottom;
    const start = blocks.findIndex(({element}) => element.getBoundingClientRect().top >= edge);
    speech++;
    window.speechSynthesis.cancel();
    showListening(true);
    speak(Math.max(0, start), speech);
};

/**
 * Offers to listen, if this device has a voice for the text.
 */
const setupListening = () => {
    if (!window.speechSynthesis || !window.SpeechSynthesisUtterance) {
        return;
    }
    const button = bar.querySelector(SELECTORS.listen);
    const update = () => {
        button.hidden = !getVoices(getLanguage(root)).length || !blocks.length;
    };
    button.addEventListener('click', () => {
        if (spoken) {
            stopListening();
        } else {
            startListening();
        }
    });
    // Some browsers load their voices late, and some keep talking when the page is gone.
    window.speechSynthesis.addEventListener?.('voiceschanged', update);
    window.addEventListener('pagehide', () => window.speechSynthesis.cancel());
    update();
};

/**
 * Closes the panels of the bar when the person goes on.
 */
const setupMenus = () => {
    const menus = [...bar.querySelectorAll(SELECTORS.menu)];
    document.addEventListener('click', (event) => menus.forEach((menu) => {
        if (menu.open && !menu.contains(event.target)) {
            menu.open = false;
        }
    }));
    bar.addEventListener('keydown', (event) => {
        const menu = event.target.closest(SELECTORS.menu);
        if (event.key === 'Escape' && menu?.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
    bar.addEventListener('focusin', (event) => menus.forEach((menu) => {
        if (menu.open && !menu.contains(event.target)) {
            menu.open = false;
        }
    }));
};

/**
 * Starts the module.
 */
export const init = async() => {
    bar = document.querySelector(SELECTORS.bar);
    frame = document.querySelector(SELECTORS.frame);
    root = getRoot();
    setupMenus();
    if (!root) {
        return;
    }
    const pending = new Pending('theme_kenda/reader');
    blocks = getBlocks(root);
    setupOutline();
    setupMoves();
    setupListening();
    bar.querySelector(SELECTORS.comfort).addEventListener('change', (event) => changeComfort(event.target));
    updateOutline();
    updateFrame();
    try {
        await showTime();
    } catch (error) {
        window.console.warn(error);
    }
    pending.resolve();
};
