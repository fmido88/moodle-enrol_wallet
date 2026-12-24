<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * The wallet dashboard: the figures of all wallets and the links to every management page.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use enrol_wallet\local\urls\manage;
use enrol_wallet\output\dashboard;

require_once('../../../config.php');

require_login(null, false);

$context = context_system::instance();
$title = get_string('dashboard', 'enrol_wallet');

$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
manage::DASHBOARD->set_page_url_to_me();
$PAGE->set_title($title);
$PAGE->set_heading($title);

dashboard::require_access();

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('enrol_wallet/dashboard', (new dashboard())->export_for_template($OUTPUT));
echo $OUTPUT->footer();
