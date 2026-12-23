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
 * Closes the notices of the site without loading the page again, so that nothing typed in a form is lost.
 *
 * @module     theme_kenda/notices
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from 'core/pending';

const SELECTORS = {
    notice: '[data-region="kenda-notice"]',
    main: '#region-main, [role="main"]',
};

/**
 * Takes a notice off the page and tells the site. If that fails, the notice is there again on the next page.
 *
 * @param {HTMLFormElement} form The notice.
 */
const close = async(form) => {
    const pending = new Pending('theme_kenda/notices');
    const data = new FormData(form);
    data.append('quiet', '1');
    const next = form.nextElementSibling || form.previousElementSibling;
    // The button is gone, so the focus needs a new place.
    const target = next ? next.querySelector('button') : document.querySelector(SELECTORS.main);
    form.remove();
    if (target) {
        if (!next && !target.hasAttribute('tabindex')) {
            target.setAttribute('tabindex', '-1');
        }
        target.focus({preventScroll: true});
    }
    try {
        await fetch(form.action, {method: 'POST', body: data});
    } catch (error) {
        window.console.warn(error);
    }
    pending.resolve();
};

/**
 * Starts the module.
 */
export const init = () => {
    document.addEventListener('submit', (event) => {
        if (event.target.matches(SELECTORS.notice)) {
            event.preventDefault();
            close(event.target);
        }
    });
};
