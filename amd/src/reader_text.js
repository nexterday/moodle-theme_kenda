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
 * Finds the text of a page. Only reads the page, and changes nothing.
 *
 * @module     theme_kenda/reader_text
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SELECTORS = {
    // The page of an activity has its content in a box, and in that a wrapper for text that is too wide.
    box: '[role="main"] .generalbox',
    wrapper: ':scope > .no-overflow',
    // Not meant to be read, or tools.
    skip: 'script, style, noscript, template, textarea, select, button, svg, math, mjx-container, .MathJax, .MathJax_Preview,'
        + ' [aria-hidden="true"], .visually-hidden, .sr-only, .accesshide',
    headings: 'h1, h2, h3, h4, h5, h6',
};

/**
 * Returns the element with the text that an author wrote.
 *
 * @returns {HTMLElement|null}
 */
export const getRoot = () => {
    const box = document.querySelector(SELECTORS.box);
    return box?.querySelector(SELECTORS.wrapper) ?? box;
};

/**
 * Tells whether an element takes up room.
 *
 * @param {HTMLElement} element The element.
 * @returns {Boolean}
 */
const isVisible = (element) => element.getClientRects().length > 0;

/**
 * Returns the paragraphs, headings, list items and so on, with their text.
 *
 * @param {HTMLElement} root Where to look.
 * @returns {Array} Objects with element and text, in the order of the page.
 */
export const getBlocks = (root) => {
    const blocks = [];
    const known = new Map();
    const getBlock = (element) => {
        if (!known.has(element)) {
            const isInline = element !== root && /^(inline|contents|ruby)/.test(getComputedStyle(element).display);
            known.set(element, isInline ? getBlock(element.parentElement) : element);
        }
        return known.get(element);
    };
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) {
        const parent = walker.currentNode.parentElement;
        if (!walker.currentNode.data.trim() || parent.closest(SELECTORS.skip) || !isVisible(parent)) {
            continue;
        }
        const element = getBlock(parent);
        const last = blocks[blocks.length - 1];
        if (last?.element === element) {
            last.text += walker.currentNode.data;
        } else {
            blocks.push({element, text: walker.currentNode.data});
        }
    }
    return blocks;
};

/**
 * Returns the headings that have a text.
 *
 * @param {HTMLElement} root Where to look.
 * @returns {HTMLElement[]}
 */
export const getHeadings = (root) => [...root.querySelectorAll(SELECTORS.headings)]
    .filter((heading) => heading.textContent.trim() && isVisible(heading) && !heading.closest(SELECTORS.skip));

/**
 * Counts words, in languages without spaces between them too.
 *
 * @param {String} text The text.
 * @param {String} language Its language.
 * @returns {Number}
 */
export const countWords = (text, language) => {
    if (window.Intl?.Segmenter) {
        const segmenter = new Intl.Segmenter(language || undefined, {granularity: 'word'});
        return [...segmenter.segment(text)].filter((segment) => segment.isWordLike).length;
    }
    return text.split(/\s+/).filter(Boolean).length;
};
