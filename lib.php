<?php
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
 * Callbacks of the Kenda theme.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\di;
use core\hook\manager;
use theme_kenda\hook\site_tokens;
use theme_kenda\local\tokens;

/**
 * Returns the main SCSS: Boost as it is, followed by the Kenda rules.
 *
 * The Kenda rules live in cascade layers. Rules outside of a layer always win over them, so neither Boost nor the
 * stylesheet of a plugin can be overridden by accident.
 *
 * @param theme_config $theme The theme that is being compiled.
 * @return string
 */
function theme_kenda_get_main_scss_content($theme) {
    global $CFG;

    require_once($CFG->dirroot . '/theme/boost/lib.php');

    $scss = theme_boost_get_main_scss_content($theme);
    foreach (['tokens', 'exam'] as $file) {
        $scss .= "\n" . file_get_contents(__DIR__ . "/scss/{$file}.scss");
    }

    return $scss;
}

/**
 * Returns the SCSS variables that depend on the theme settings.
 *
 * Boost adds its own part first, with the brand colour and the initial SCSS of the administrator. Everything here is a
 * default, so those keep the last word. Other plugins can provide values for settings that are empty.
 *
 * @param theme_config $theme The theme that is being compiled.
 * @return string
 */
function theme_kenda_get_pre_scss($theme) {
    $hook = new site_tokens();
    di::get(manager::class)->dispatch($hook);

    return tokens::from_settings($theme->settings, $hook->get_tokens())->get_scss();
}

/**
 * Serves the images uploaded in the theme settings.
 *
 * @param stdClass $course The course.
 * @param stdClass|null $cm The course module.
 * @param context $context The context.
 * @param string $filearea The file area.
 * @param array $args The remaining parts of the path.
 * @param bool $forcedownload Whether to force a download.
 * @param array $options Options for sending the file.
 */
function theme_kenda_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel != CONTEXT_SYSTEM || !in_array($filearea, ['backgroundimage', 'loginbackgroundimage'], true)) {
        send_file_not_found();
    }

    // The images are part of the public pages, so browsers and proxies may keep them.
    $options += ['cacheability' => 'public'];
    theme_config::load('kenda')->setting_file_serve($filearea, $args, $forcedownload, $options);
}
