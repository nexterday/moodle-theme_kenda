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
 * Configuration of the Kenda theme, a child of Boost.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$THEME->name = 'kenda';
$THEME->parents = ['boost'];
$THEME->sheets = [];
$THEME->editor_sheets = [];
$THEME->usefallback = true;
$THEME->scss = function ($theme) {
    return theme_kenda_get_main_scss_content($theme);
};
$THEME->prescsscallback = 'theme_kenda_get_pre_scss';
$THEME->rendererfactory = 'theme_overridden_renderer_factory';
$THEME->enable_dock = false;
$THEME->yuicssmodules = [];
$THEME->requiredblocks = '';
$THEME->addblockposition = BLOCK_ADDBLOCK_POSITION_FLATNAV;
$THEME->haseditswitch = true;
$THEME->usescourseindex = true;
$THEME->activityheaderconfig = ['notitle' => true];

// Layouts that are not listed here (popup, frametop, embedded, maintenance, print and redirect) come from Boost.
$THEME->layouts = [
    // Backwards compatible layout without blocks.
    'base' => [
        'file' => 'workspace.php',
        'regions' => [],
    ],
    // Standard layout with blocks.
    'standard' => [
        'file' => 'workspace.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
    ],
    // Main course page.
    'course' => [
        'file' => 'workspace.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
        'options' => ['langmenu' => true],
    ],
    // Course category page.
    'coursecategory' => [
        'file' => 'workspace.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
    ],
    // Pages inside a course, the default for activities.
    'incourse' => [
        'file' => 'workspace.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
    ],
    // Site home.
    'frontpage' => [
        'file' => 'workspace.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
        'options' => ['nonavbar' => true],
    ],
    // Site administration.
    'admin' => [
        'file' => 'workspace.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
    ],
    // My courses.
    'mycourses' => [
        'file' => 'workspace.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
        'options' => ['nonavbar' => true],
    ],
    // Dashboard.
    'mydashboard' => [
        'file' => 'workspace.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
        'options' => ['nonavbar' => true, 'langmenu' => true],
    ],
    // Public profile.
    'mypublic' => [
        'file' => 'workspace.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
    ],
    // Reports.
    'report' => [
        'file' => 'workspace.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
    ],
    // Everything before somebody is signed in.
    'login' => [
        'file' => 'login.php',
        'regions' => [],
        'options' => ['langmenu' => true],
    ],
    // Quizzes in Safe Exam Browser or in a full-screen window. Core puts the quiz navigation, including "Finish attempt",
    // into the first block region, so the region must stay.
    'secure' => [
        'file' => 'exam.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
        'options' => [
            'activityheader' => ['notitle' => false],
        ],
    ],
];
