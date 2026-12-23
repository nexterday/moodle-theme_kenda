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

namespace theme_kenda\form;

use theme_kenda\local\notice;
use theme_kenda\local\site_link;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form for a notice of the site.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class notice_form extends \moodleform {
    /** @var int Largest length of the message. */
    private const MAX_LENGTH = 500;

    /** @var int Largest length of the address. */
    private const MAX_LENGTH_URL = 255;

    /**
     * Adds the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('textarea', 'message', get_string('noticemessage', 'theme_kenda'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('message', PARAM_TEXT);
        $mform->addRule('message', get_string('required'), 'required', null, 'client');
        $mform->addRule('message', get_string('maximumchars', '', self::MAX_LENGTH), 'maxlength', self::MAX_LENGTH, 'client');

        $levels = [];
        foreach (notice::LEVELS as $level) {
            $levels[$level] = get_string("noticelevel_{$level}", 'theme_kenda');
        }
        $mform->addElement('select', 'level', get_string('noticelevel', 'theme_kenda'), $levels);

        $mform->addElement('date_time_selector', 'timestart', get_string('noticestart', 'theme_kenda'), ['optional' => true]);
        $mform->addElement('date_time_selector', 'timeend', get_string('noticeend', 'theme_kenda'), ['optional' => true]);

        $mform->addElement('text', 'url', get_string('noticeurl', 'theme_kenda'), ['size' => 60]);
        $mform->setType('url', PARAM_RAW_TRIMMED);
        $mform->addRule('url', get_string('maximumchars', '', self::MAX_LENGTH_URL), 'maxlength', self::MAX_LENGTH_URL, 'client');

        $mform->addElement(
            'advcheckbox',
            'visitors',
            get_string('noticevisitors', 'theme_kenda'),
            get_string('noticevisitors_desc', 'theme_kenda'),
        );

        $this->add_action_buttons();
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (trim(clean_param($data['message'], PARAM_TEXT)) === '') {
            $errors['message'] = get_string('required');
        }
        if ($data['url'] !== '' && !site_link::is_address($data['url'])) {
            $errors['url'] = get_string('noticeurlwrong', 'theme_kenda');
        }
        if ($data['timeend'] && $data['timeend'] <= max($data['timestart'], 1)) {
            $errors['timeend'] = get_string('noticeendwrong', 'theme_kenda');
        }
        return $errors;
    }

    /**
     * Fills in a notice.
     *
     * @param notice $notice The notice.
     */
    public function set_notice(notice $notice): void {
        $this->set_data((array) $notice);
    }

    /**
     * Returns the notice that was sent.
     *
     * @param int $id Id of the notice, 0 for a new one.
     * @return notice|null Null if nothing was sent, or if something in it is wrong.
     */
    public function get_notice(int $id): ?notice {
        $data = $this->get_data();
        return $data ? new notice(
            $id,
            trim($data->message),
            $data->url,
            // An unknown value is not in the data.
            $data->level ?? notice::INFO,
            (bool) $data->visitors,
            (int) $data->timestart,
            (int) $data->timeend,
        ) : null;
    }
}
