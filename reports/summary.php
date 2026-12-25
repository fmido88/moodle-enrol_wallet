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
 * Wallet summary: the money by month, source and course and the used coupons in a period, and what the site owes now.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use enrol_wallet\form\summary_form;
use enrol_wallet\local\urls\reports;
use enrol_wallet\output\management_page;
use enrol_wallet\output\summary;

require_once('../../../config.php');

$start = optional_param('start', 0, PARAM_INT);
$end = optional_param('end', 0, PARAM_INT);
$table = optional_param('table', '', PARAM_ALPHA);
$dataformat = optional_param('dataformat', '', PARAM_ALPHA);

require_login(null, false);

$page = management_page::setup(reports::SUMMARY, get_string('summary_report', 'enrol_wallet'));

require_capability('enrol/wallet:transaction', context_system::instance());

$form = new summary_form(reports::SUMMARY->url(), ['table' => $table], 'get');
$valid = true;

if ($data = $form->get_data()) {
    [$start, $end] = [$data->datefrom, $data->dateto];
} else if ($form->is_submitted()) {
    // The form shows its errors.
    $valid = false;
}

$summary = new summary($table, $start, $end);

if ($dataformat && $valid && !$summary->get_error()) {
    $summary->download($dataformat);
    die;
}

if (!$form->is_submitted()) {
    [$start, $end] = $summary->get_range();
    $form->set_data(['datefrom' => $start, 'dateto' => $end]);
}

echo $page->header();

$form->display();

if ($valid) {
    echo $OUTPUT->render_from_template('enrol_wallet/ajax_tabs', $summary->export_for_template($OUTPUT));
}

echo $OUTPUT->footer();
