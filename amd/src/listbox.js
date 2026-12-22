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
 * A field with a list of results: the arrows choose one while the focus stays in the field.
 *
 * @module     theme_kenda/listbox
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SELECTORS = {
    option: '.kenda-palette-option',
    selected: '.kenda-palette-option[aria-selected="true"]',
};

/**
 * Returns the results that can be seen.
 *
 * @param {HTMLElement} panel The window with the field and the results.
 * @returns {HTMLElement[]}
 */
export const getOptions = (panel) => [...panel.querySelectorAll(SELECTORS.option)].filter((option) => !option.closest('[hidden]'));

/**
 * Selects a result.
 *
 * @param {HTMLElement} panel The window with the field and the results.
 * @param {HTMLElement} field The field.
 * @param {HTMLElement|undefined} option The result.
 */
const select = (panel, field, option) => {
    panel.querySelectorAll(SELECTORS.selected).forEach((other) => other.setAttribute('aria-selected', 'false'));
    if (option) {
        option.setAttribute('aria-selected', 'true');
        field.setAttribute('aria-activedescendant', option.id);
        option.scrollIntoView({block: 'nearest'});
    } else {
        field.removeAttribute('aria-activedescendant');
    }
};

/**
 * Prepares the results after a part of them has changed.
 *
 * @param {HTMLElement} panel The window with the field and the results.
 * @param {HTMLElement} field The field.
 * @param {HTMLElement} [preferred] The one to select. Without it, the selection stays, or goes to the first one.
 */
export const updateOptions = (panel, field, preferred) => {
    const options = getOptions(panel);
    options.forEach((option, index) => {
        option.id = `${panel.id}-option-${index}`;
        option.setAttribute('role', 'option');
    });
    const selected = preferred ?? options.find((option) => option.matches(SELECTORS.selected)) ?? options[0];
    // The others have to say that they are not selected.
    options.forEach((option) => option.setAttribute('aria-selected', 'false'));
    select(panel, field, selected);
};

/**
 * Handles the keyboard in the field.
 *
 * @param {HTMLElement} panel The window with the field and the results.
 * @param {HTMLElement} field The field.
 * @param {KeyboardEvent} event The event.
 */
export const handleFieldKey = (panel, field, event) => {
    if (event.isComposing || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
        return;
    }
    const options = getOptions(panel);
    const index = options.findIndex((option) => option.matches(SELECTORS.selected));
    if (event.key === 'ArrowDown') {
        select(panel, field, options[(index + 1) % options.length]);
    } else if (event.key === 'ArrowUp') {
        select(panel, field, options[(Math.max(index, 0) - 1 + options.length) % options.length]);
    } else if (event.key === 'Enter') {
        options[index]?.click();
    } else {
        return;
    }
    event.preventDefault();
};
