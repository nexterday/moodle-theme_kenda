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
 * Settings of the Kenda theme.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use theme_kenda\local\course_layout;
use theme_kenda\local\features;
use theme_kenda\local\setting_feature;
use theme_kenda\local\setting_links;
use theme_kenda\local\setting_scss;
use theme_kenda\local\setting_stage_modes;
use theme_kenda\local\sign_in;
use theme_kenda\local\simple_view;
use theme_kenda\local\small_blocks;
use theme_kenda\local\tokens;
use theme_kenda\output\warning;

$ADMIN->add('appearance', new admin_externalpage(
    'theme_kenda_notices',
    new lang_string('noticespage', 'theme_kenda'),
    new \core\url('/theme/kenda/notices.php'),
));

// The names of settings that Boost has as well are the same, because the SCSS callbacks of Boost read them from here.
if ($ADMIN->fulltree) {
    $settings = new theme_boost_admin_settingspage_tabs('themesettingkenda', get_string('configtitle', 'theme_kenda'));

    $page = new admin_settingpage('theme_kenda_general', get_string('generalsettings', 'theme_kenda'));

    // This looks at the value that is in use, so the warning stays until another colour is chosen.
    $warncolour = function (string $name, bool $istext): string {
        $advice = tokens::get_advice((string) get_config('theme_kenda', $name), $istext);
        return $advice === '' ? '' : warning::render(warning::WARNING, $advice, $name);
    };

    // Boost has no dark mode before Moodle 5.3.
    if ((int) $CFG->branch < 503) {
        $page->add(new admin_setting_heading(
            'theme_kenda/darkmode',
            '',
            warning::render(warning::NOTE, get_string('darkmodenote', 'theme_kenda'), 'darkmode'),
        ));
    }

    $setting = new admin_setting_configcolourpicker(
        'theme_kenda/brandcolor',
        get_string('brandcolor', 'theme_kenda'),
        get_string('brandcolor_desc', 'theme_kenda') . $warncolour('brandcolor', true),
        '',
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $setting = new admin_setting_configcolourpicker(
        'theme_kenda/accentcolor',
        get_string('accentcolor', 'theme_kenda'),
        get_string('accentcolor_desc', 'theme_kenda') . $warncolour('accentcolor', false),
        '',
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $choices = ['' => get_string('radiusdefault', 'theme_kenda')];
    foreach (tokens::RADIUS_CHOICES as $radius) {
        $choices[$radius] = $radius
            ? get_string('radiuspixels', 'theme_kenda', $radius)
            : get_string('radiussquare', 'theme_kenda');
    }
    $setting = new admin_setting_configselect(
        'theme_kenda/radius',
        get_string('radius', 'theme_kenda'),
        get_string('radius_desc', 'theme_kenda'),
        '',
        $choices,
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $choices = ['' => get_string('fontdefault', 'theme_kenda')];
    foreach (array_keys(tokens::FONTS) as $font) {
        $choices[$font] = get_string("font_{$font}", 'theme_kenda');
    }
    $setting = new admin_setting_configselect(
        'theme_kenda/font',
        get_string('font', 'theme_kenda'),
        get_string('font_desc', 'theme_kenda'),
        '',
        $choices,
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    foreach (['backgroundimage', 'loginbackgroundimage'] as $name) {
        $setting = new admin_setting_configstoredfile(
            "theme_kenda/{$name}",
            get_string($name, 'theme_kenda'),
            get_string("{$name}_desc", 'theme_kenda'),
            $name,
            0,
            ['maxfiles' => 1, 'accepted_types' => ['web_image']],
        );
        $setting->set_updatedcallback('theme_reset_all_caches');
        $page->add($setting);
    }

    $page->add(new admin_setting_configtext(
        'theme_kenda/unaddableblocks',
        get_string('unaddableblocks', 'theme_kenda'),
        get_string('unaddableblocks_desc', 'theme_kenda'),
        'navigation,settings,course_list',
        PARAM_TEXT,
    ));

    $settings->add($page);

    $page = new admin_settingpage('theme_kenda_features', get_string('features', 'theme_kenda'));
    $page->add(new admin_setting_heading(
        'theme_kenda/features',
        '',
        get_string('features_desc', 'theme_kenda')
            . warning::render(warning::WARNING, get_string('settingslive', 'theme_kenda'), 'live')
            . warning::render(warning::NOTE, get_string('examnote', 'theme_kenda'), 'exam')
            . (simple_view::is_site_default()
                ? warning::render(warning::WARNING, get_string('simpleviewwarning', 'theme_kenda'), 'simpleview') : ''),
    ));
    foreach (features::GROUPS as $group => $names) {
        $page->add(new admin_setting_heading("theme_kenda/features_{$group}", get_string("features_{$group}", 'theme_kenda'), ''));
        foreach ($names as $name) {
            $page->add(new setting_feature($name));
        }
    }
    $settings->add($page);

    $page = new admin_settingpage('theme_kenda_learning', get_string('learningsettings', 'theme_kenda'));
    $page->add(new admin_setting_configselect(
        'theme_kenda/courselayout',
        get_string('courselayout', 'theme_kenda'),
        get_string('courselayout_desc', 'theme_kenda'),
        '',
        ['' => get_string('courselayoutdefault', 'theme_kenda')] + course_layout::get_names(),
    ));
    $page->add(new admin_setting_configtextarea(
        'theme_kenda/smallblocks',
        get_string('smallblocks', 'theme_kenda'),
        get_string('smallblocks_desc', 'theme_kenda'),
        small_blocks::DEFAULTS,
        PARAM_TEXT,
        60,
        4,
    ));
    $settings->add($page);

    $page = new admin_settingpage('theme_kenda_stage', get_string('stage', 'theme_kenda'));
    $page->add(new setting_stage_modes());
    $settings->add($page);

    $page = new admin_settingpage('theme_kenda_signin', get_string('signinsettings', 'theme_kenda'));
    $page->add(new admin_setting_configselect(
        'theme_kenda/' . sign_in::SETTING,
        get_string('signinmain', 'theme_kenda'),
        get_string('signinmain_desc', 'theme_kenda'),
        '',
        sign_in::get_choices(...),
    ));
    $page->add(new setting_links(
        'theme_kenda/footerlinks',
        get_string('footerlinks', 'theme_kenda'),
        get_string('footerlinks_desc', 'theme_kenda'),
        '',
        PARAM_RAW_TRIMMED,
        60,
        4,
    ));
    $settings->add($page);

    $page = new admin_settingpage('theme_kenda_advanced', get_string('advancedsettings', 'theme_kenda'));

    foreach (['scsspre' => 'rawscsspre', 'scss' => 'rawscss'] as $name => $string) {
        $setting = new setting_scss(
            "theme_kenda/{$name}",
            get_string($string, 'theme_kenda'),
            get_string("{$string}_desc", 'theme_kenda'),
            '',
            PARAM_RAW,
        );
        $setting->set_updatedcallback('theme_reset_all_caches');
        $page->add($setting);
    }

    $settings->add($page);
}
