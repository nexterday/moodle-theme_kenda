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
 * The notices of the site: write, change and delete them.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\output\notification;
use core\url;
use theme_kenda\form\notice_form;
use theme_kenda\local\features;
use theme_kenda\local\notice_manager;
use theme_kenda\output\notice_list;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

$listurl = new url('/theme/kenda/notices.php');
$url = $action === '' ? $listurl : new url($listurl, ['action' => $action, 'id' => $id]);
admin_externalpage_setup('theme_kenda_notices', '', null, $url);

$manager = new notice_manager();

if ($action === 'delete') {
    $notice = $manager->get($id);
    if (optional_param('confirm', 0, PARAM_BOOL)) {
        require_sesskey();
        $manager->delete($id);
        redirect($listurl, get_string('noticedeleted', 'theme_kenda'), null, notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('noticedeleteconfirm', 'theme_kenda', $notice->export()['message']),
        new url($url, ['confirm' => 1]),
        $listurl,
    );
    echo $OUTPUT->footer();
    exit;
}

if ($action === 'edit') {
    $form = new notice_form($url->out(false));
    if ($form->is_cancelled()) {
        redirect($listurl);
    }
    $notice = $form->get_notice($id);
    if ($notice) {
        $manager->save($notice);
        redirect($listurl, get_string('noticesaved', 'theme_kenda'), null, notification::NOTIFY_SUCCESS);
    }
    if ($id && !$form->is_submitted()) {
        $form->set_notice($manager->get($id));
    }
    $title = get_string($id ? 'noticeedit' : 'noticeadd', 'theme_kenda');
    $PAGE->navbar->add($title);
    echo $OUTPUT->header();
    echo $OUTPUT->heading($title);
    echo $OUTPUT->notification(get_string('noticewarning', 'theme_kenda'), notification::NOTIFY_WARNING, false);
    $form->display();
    echo $OUTPUT->footer();
    exit;
}

$list = new notice_list($manager->get_all(), features::is_enabled('notices'));
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('notices', 'theme_kenda'));
echo $OUTPUT->render_from_template('theme_kenda/notice_list', $list->export_for_template($OUTPUT));
echo $OUTPUT->footer();
