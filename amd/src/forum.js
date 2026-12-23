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
 * Discussions of a forum: replies can be folded.
 *
 * @module     theme_kenda/forum
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from 'core/pending';
import {getStrings} from 'core/str';

const SELECTORS = {
    post: 'article[data-region="post"]',
    replies: '[data-region="replies-container"]',
};

const CLASS_TOGGLE = 'kenda-forum-toggle';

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
        button.className = `btn btn-link btn-sm ${CLASS_TOGGLE}`;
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
    try {
        await setupFolding();
    } catch (error) {
        window.console.warn(error);
    }
    pending.resolve();
};
