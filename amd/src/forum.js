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
 * Discussions of a forum: replies can be folded, and a quick reply stays in view while reading.
 *
 * The form for the reply stays where the forum has it in the page. Only a class places it at the bottom of the window.
 *
 * @module     theme_kenda/forum
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from 'core/pending';
import {getString, getStrings} from 'core/str';

const SELECTORS = {
    post: 'article[data-region="post"]',
    content: '[data-content="forum-post"]',
    replies: '[data-region="replies-container"]',
    reply: 'a[data-action="collapsible-link"]',
    form: '[data-content="inpage-reply-content"]',
    subject: '[data-region-content="forum-post-core-subject"]',
    replyTo: '.kenda-forum-replyto',
};

const CLASSES = {
    dock: 'kenda-forum-dock',
    page: 'kenda-forum-replying',
    replyTo: 'kenda-forum-replyto',
    toggle: 'kenda-forum-toggle',
};

const HEIGHT = '--kenda-forum-dock-height';

let dock = null;
let replyingTo = null;
let observer = null;

/**
 * Makes room at the end of the page for the form, as long as it is open.
 */
const updateRoom = () => {
    const height = dock?.offsetHeight ?? 0;
    document.body.classList.toggle(CLASSES.page, height > 0);
    document.body.style.setProperty(HEIGHT, `${height}px`);
};

/**
 * Places a form at the bottom of the window. There is only one at a time; others go back to their post.
 *
 * @param {HTMLElement} form The form.
 */
const placeForm = async(form) => {
    if (dock !== form) {
        observer.disconnect();
        dock?.classList.remove(CLASSES.dock);
        dock = form;
        dock.classList.add(CLASSES.dock);
        observer.observe(dock);
    }
    updateRoom();

    if (!form.querySelector(SELECTORS.replyTo)) {
        const title = document.createElement('p');
        title.className = CLASSES.replyTo;
        form.prepend(title);
        const post = form.closest(SELECTORS.content);
        const label = post.dataset.postLabel ?? post.getAttribute('aria-label')
            ?? post.querySelector(SELECTORS.subject)?.textContent.trim() ?? '';
        title.textContent = await getString('forumreplyto', 'theme_kenda', label);
    }
};

/**
 * Waits for the form that the forum opens after a click on "Reply".
 */
const setupReplies = () => {
    observer = new ResizeObserver(updateRoom);
    document.addEventListener('click', (event) => {
        const link = event.target.closest(SELECTORS.reply);
        if (link) {
            replyingTo = link.closest(SELECTORS.content);
        }
    }, true);
    // The forum puts the focus into the form as soon as it is there.
    document.addEventListener('focusin', (event) => {
        const form = event.target.closest(SELECTORS.form);
        if (form && replyingTo?.contains(form)) {
            replyingTo = null;
            placeForm(form).catch((error) => window.console.warn(error));
        }
    });
};

/**
 * Adds a button to every reply that has replies itself.
 */
const setupFolding = async() => {
    const threads = [...document.querySelectorAll(`${SELECTORS.post} ${SELECTORS.post} > ${SELECTORS.replies}`)]
        .map((replies) => ({replies, count: replies.querySelectorAll(SELECTORS.post).length}))
        .filter(({count}) => count);
    if (!threads.length) {
        return;
    }
    const strings = await getStrings(threads.flatMap(({count}) => ['forumhide', 'forumshow'].map(
        (key) => ({key: count === 1 ? `${key}one` : key, component: 'theme_kenda', param: count})
    )));
    threads.forEach(({replies}, index) => {
        const [hide, show] = strings.slice(index * 2, index * 2 + 2);
        const button = document.createElement('button');
        button.type = 'button';
        button.className = `btn btn-link btn-sm ${CLASSES.toggle}`;
        button.textContent = hide;
        button.setAttribute('aria-expanded', 'true');
        button.addEventListener('click', () => {
            replies.hidden = !replies.hidden;
            button.textContent = replies.hidden ? show : hide;
            button.setAttribute('aria-expanded', String(!replies.hidden));
        });
        replies.before(button);
    });
};

/**
 * Starts the module.
 */
export const init = async() => {
    const pending = new Pending('theme_kenda/forum');
    setupReplies();
    try {
        await setupFolding();
    } catch (error) {
        window.console.warn(error);
    }
    pending.resolve();
};
