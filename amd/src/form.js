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
 * Long forms for settings start with the sections that matter: the ones that Moodle keeps closed are behind one button.
 *
 * They stay in the form, so their values are saved as always.
 *
 * @module     theme_kenda/form
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {eventTypes} from 'core_form/events';
import Pending from 'core/pending';
import {getStrings} from 'core/str';

const SELECTORS = {
    form: 'form.mform[id^="mform"]',
    section: ':scope > fieldset:has(> .fcontainer.collapseable)',
    container: ':scope > .fcontainer',
    // Never out of sight: what has to be filled in, and what is wrong.
    important: '.is-invalid, [aria-required="true"], [required]',
    mistake: '.form-control-feedback',
    title: 'h3',
    all: '.collapseexpand',
    toggle: '.fheader',
};

const CLASS = 'kenda-form-later';

// A button for fewer sections would not make the form shorter.
const MIN_SECTIONS = 3;

/**
 * Puts the sections that are closed behind a button.
 *
 * @param {HTMLFormElement} form The form.
 */
const shorten = async(form) => {
    const sections = [...form.querySelectorAll(SELECTORS.section)].filter((section) => section.getClientRects().length
        && !section.querySelector(SELECTORS.container).classList.contains('show')
        && !section.querySelector(SELECTORS.important)
        && ![...section.querySelectorAll(SELECTORS.mistake)].some((mistake) => mistake.textContent.trim())
        && !(window.location.hash && section.querySelector(`[id="${CSS.escape(window.location.hash.slice(1))}"]`)));
    if (sections.length < MIN_SECTIONS) {
        return;
    }
    const [more] = await getStrings([{key: 'formmore', component: 'theme_kenda', param: sections.length}]);

    const row = document.createElement('div');
    const button = document.createElement('button');
    const names = document.createElement('p');
    row.className = 'kenda-form-more';
    button.type = 'button';
    button.className = 'btn btn-outline-secondary';
    button.textContent = more;
    names.className = 'kenda-form-names';
    names.id = `${form.id}-kenda-names`;
    names.textContent = sections.map((section) => section.querySelector(SELECTORS.title)?.textContent.trim())
        .filter((name) => name).join(', ');
    button.setAttribute('aria-describedby', names.id);
    row.append(button, names);
    sections[0].before(row);
    sections.forEach((section) => section.classList.add(CLASS));

    const reveal = () => {
        sections.forEach((section) => section.classList.remove(CLASS));
        row.remove();
    };
    button.addEventListener('click', () => {
        reveal();
        sections[0].querySelector(SELECTORS.toggle)?.focus();
    });
    form.querySelector(SELECTORS.all)?.addEventListener('click', reveal);
    // Other scripts may open a section, and the browser or Moodle may find a mistake in one.
    form.addEventListener('show.bs.collapse', (event) => {
        if (sections.some((section) => section.contains(event.target))) {
            reveal();
        }
    });
    form.addEventListener('invalid', reveal, true);
    form.addEventListener(eventTypes.formFieldValidationFailed, reveal);
};

/**
 * Starts the module.
 */
export const init = async() => {
    const pending = new Pending('theme_kenda/form:init');
    try {
        await Promise.all([...document.querySelectorAll(SELECTORS.form)].map(shorten));
    } catch (error) {
        // The form is complete without this.
        window.console.warn(error);
    }
    pending.resolve();
};
