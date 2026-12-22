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
 * Voices that read text aloud on this device.
 *
 * @module     theme_kenda/voices
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Tells whether the browser can read aloud.
 *
 * @returns {Boolean}
 */
export const isSupported = () => !!window.speechSynthesis && !!window.SpeechSynthesisUtterance;

/**
 * Returns the voices on this device that speak a language. Others would send the text to a service.
 *
 * @param {String} language The language.
 * @returns {SpeechSynthesisVoice[]}
 */
export const getVoices = (language) => window.speechSynthesis.getVoices().filter((voice) => voice.localService
    && voice.lang.toLowerCase().split(/[-_]/)[0] === language.toLowerCase().split(/[-_]/)[0]);

/**
 * Returns the language of an element.
 *
 * @param {HTMLElement} element The element.
 * @returns {String}
 */
export const getLanguage = (element) => element.closest('[lang]')?.lang || 'en';

/**
 * Prepares a text for reading aloud.
 *
 * @param {HTMLElement} element The element that the text is from.
 * @param {String} text The text.
 * @returns {SpeechSynthesisUtterance|null} Null if this device does not speak the language.
 */
export const createUtterance = (element, text) => {
    const utterance = new SpeechSynthesisUtterance(text.replace(/\s+/g, ' ').trim());
    utterance.lang = getLanguage(element);
    const voices = getVoices(utterance.lang);
    if (!voices.length) {
        return null;
    }
    utterance.voice = voices.find((voice) => voice.default) ?? voices[0];
    return utterance;
};
