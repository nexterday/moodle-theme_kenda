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
use theme_kenda\local\insert_list;
use theme_kenda\local\palette_search;
use theme_kenda\local\reading_comfort;
use theme_kenda\local\shell_config;
use theme_kenda\local\text_size;
use theme_kenda\local\tokens;
use theme_kenda\local\weekly_goal;
use theme_kenda\output\course_drawer;
use theme_kenda\output\help;
use theme_kenda\output\home_lists;
use theme_kenda\output\peek;

/**
 * Returns the main SCSS: Boost as it is, followed by the Kenda rules.
 *
 * Every Kenda rule needs a class of Kenda, so the content of a page and the elements of plugins stay as they are.
 *
 * @param theme_config $theme The theme that is being compiled.
 * @return string
 */
function theme_kenda_get_main_scss_content($theme) {
    global $CFG;

    require_once($CFG->dirroot . '/theme/boost/lib.php');

    $scss = theme_boost_get_main_scss_content($theme);
    $files = [
        'tokens', 'shell', 'palette', 'stage', 'exam', 'studios', 'reader', 'path', 'home', 'simple', 'course', 'additions',
        'front',
    ];
    foreach ($files as $file) {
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

    // Boost keeps this distance between the edge of the window and its drawers. The rail needs some of it.
    return tokens::from_settings($theme->settings, $hook->get_tokens())->get_scss()
        . "\$drawer-edge-gap: calc(var(--mds-spacing-lg, 1.25rem) + var(--kenda-rail-space, 0px)) !default;\n";
}

/**
 * Returns the checks for the status report of the site.
 *
 * @return \core\check\check[]
 */
function theme_kenda_status_checks(): array {
    return [new \theme_kenda\check\companion(), new \theme_kenda\check\raw_scss()];
}

/**
 * Returns the preferences that people can change from the browser.
 *
 * @return array[]
 */
function theme_kenda_user_preferences(): array {
    return [
        text_size::PREFERENCE => [
            'type' => PARAM_INT,
            'null' => NULL_NOT_ALLOWED,
            'default' => text_size::SIZES[0],
            'choices' => text_size::SIZES,
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
        weekly_goal::PREFERENCE => [
            'type' => PARAM_INT,
            'null' => NULL_NOT_ALLOWED,
            'default' => 0,
            'choices' => weekly_goal::CHOICES,
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
        ...reading_comfort::get_definitions(),
    ];
}

/**
 * Returns the list of courses for the panel of the navigation.
 *
 * @param array $args teaching and peek, 1 or 0 each.
 * @return string HTML.
 */
function theme_kenda_output_fragment_courses(array $args): string {
    global $OUTPUT;

    $drawer = new course_drawer(!empty($args['teaching']), !empty($args['peek']));
    return $OUTPUT->render_from_template('theme_kenda/course_drawer', $drawer->export_for_template($OUTPUT));
}

/**
 * Returns a look into a course for the panel of the navigation.
 *
 * The web service has already checked that the person may enter the course.
 *
 * @param array $args context, the one of a course, and cmid, the activity that is open.
 * @return string HTML.
 */
function theme_kenda_output_fragment_peek(array $args): string {
    global $OUTPUT;

    $context = $args['context'];
    if (!$context instanceof context_course) {
        throw new invalid_parameter_exception('Only courses can be shown');
    }
    $peek = new peek(get_course($context->instanceid), clean_param($args['cmid'] ?? 0, PARAM_INT));
    return $OUTPUT->render_from_template('theme_kenda/peek', $peek->export_for_template($OUTPUT));
}

/**
 * Returns dates, courses, feedback and the goal for the week for the top of the dashboard.
 *
 * @param array $args cards, the names of what to show, separated by commas. Everything if it is left out.
 * @return string HTML.
 */
function theme_kenda_output_fragment_home(array $args): string {
    global $PAGE;

    $output = $PAGE->get_renderer('core');
    $cards = isset($args['cards']) ? explode(',', clean_param($args['cards'], PARAM_TEXT)) : shell_config::CARDS;
    return $output->render_from_template('theme_kenda/home_lists', (new home_lists($cards))->export_for_template($output));
}

/**
 * Returns the ways to get help with a page.
 *
 * The web service has already checked that the person may enter the course.
 *
 * @param array $args context, the one of a course or of the site, and title and address of the page.
 * @return string HTML.
 */
function theme_kenda_output_fragment_help(array $args): string {
    global $CFG, $PAGE;

    if (!isloggedin() || isguestuser()) {
        throw new require_login_exception('Guests cannot write to teachers');
    }
    $context = $args['context'];
    $course = $context instanceof context_course ? get_course($context->instanceid) : help::find_course();
    $address = clean_param($args['address'] ?? '', PARAM_LOCALURL) ?: $CFG->wwwroot;
    $help = new help($course, clean_param($args['title'] ?? '', PARAM_TEXT), $address);
    $output = $PAGE->get_renderer('core');
    return $output->render_from_template('theme_kenda/help', $help->export_for_template($output));
}

/**
 * Returns what the search of the navigation finds.
 *
 * @param array $args query, the text, courseid, the course that is open, and cmid, the activity that is open.
 * @return string HTML.
 */
function theme_kenda_output_fragment_palette(array $args): string {
    global $OUTPUT;

    $search = new palette_search(
        clean_param($args['query'] ?? '', PARAM_RAW_TRIMMED),
        clean_param($args['courseid'] ?? 0, PARAM_INT),
        clean_param($args['cmid'] ?? 0, PARAM_INT),
    );
    $groups = $search->get_groups();
    foreach ($groups as &$group) {
        foreach ($group['items'] as &$item) {
            $item['icon'] = $OUTPUT->pix_icon($item['icon'], '');
        }
    }
    return $OUTPUT->render_from_template('theme_kenda/palette_results', ['groups' => $groups]);
}

/**
 * Returns what the person can add to a course.
 *
 * The web service has already checked that the person may enter the course.
 *
 * @param array $args context, the one of a course.
 * @return string HTML.
 */
function theme_kenda_output_fragment_insert(array $args): string {
    global $OUTPUT;

    $context = $args['context'];
    if (!$context instanceof context_course) {
        throw new invalid_parameter_exception('Only courses have activities');
    }
    require_capability('moodle/course:manageactivities', $context);
    $list = new insert_list(get_course($context->instanceid));
    return $OUTPUT->render_from_template('theme_kenda/palette_results', ['groups' => $list->get_groups()]);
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
