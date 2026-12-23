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
 * Closes a notice for the current person. Visitors who have not signed in can do it as well, for their session.
 *
 * @package    theme_kenda
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\url;
use theme_kenda\local\notice_manager;

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Notices can be on the login page, and nothing here needs an account.
require_once(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$returnurl = optional_param('returnurl', '/', PARAM_LOCALURL);
$quiet = optional_param('quiet', 0, PARAM_BOOL);

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/theme/kenda/closenotice.php');
require_sesskey();

(new notice_manager())->close($id);
if ($quiet) {
    // The script has taken the notice off the page already.
    http_response_code(204);
    exit;
}
redirect(new url($returnurl ?: '/'));
