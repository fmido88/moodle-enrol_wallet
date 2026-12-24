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
 * Balance check: the users whose transactions do not give their stored balance. It changes nothing.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use enrol_wallet\local\config;
use enrol_wallet\local\reports\ledger;
use enrol_wallet\local\urls\manage;
use enrol_wallet\local\urls\reports;
use enrol_wallet\local\wallet\balance;

require_once('../../../config.php');

$page = optional_param('page', 0, PARAM_INT);
$dataformat = optional_param('dataformat', '', PARAM_ALPHA);
$perpage = 50;

require_login(null, false);

$context = context_system::instance();
$title = get_string('reconciliation_report', 'enrol_wallet');
$url = reports::RECONCILIATION->url();

$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_url($url, $page ? ['page' => $page] : []);
$PAGE->set_title($title);
$PAGE->set_heading($title);

require_capability('enrol/wallet:viewotherbalance', $context);
require_capability('enrol/wallet:transaction', $context);

if ((int)config::make()->walletsource !== balance::MOODLE) {
    throw new moodle_exception('reconciliation_moodleonly', 'enrol_wallet', manage::DASHBOARD->url());
}

$columns = [
    'user'       => get_string('user'),
    'ledger'     => get_string('reconciliation_ledger', 'enrol_wallet'),
    'stored'     => get_string('reconciliation_stored', 'enrol_wallet'),
    'difference' => get_string('reconciliation_difference', 'enrol_wallet'),
];

if ($dataformat) {
    \core\dataformat::download_data(
        'wallet_balance_check',
        $dataformat,
        $columns,
        ledger::get_mismatches(),
        fn (stdClass $record, bool $supportshtml): array => [
            'user'       => $supportshtml ? s(fullname($record)) : fullname($record),
            'ledger'     => (float)$record->ledger,
            'stored'     => (float)$record->storedbalance,
            'difference' => (float)$record->difference,
        ]
    );
    die;
}

echo $OUTPUT->header();

echo html_writer::tag('p', get_string('reconciliation_desc', 'enrol_wallet'));

$count = ledger::count_mismatches();

if (!$count) {
    echo $OUTPUT->notification(get_string('reconciliation_none', 'enrol_wallet'), 'success', false);
} else {
    $table = new html_table();
    $table->head = array_values($columns);

    foreach (ledger::get_mismatches($page * $perpage, $perpage) as $record) {
        $link = html_writer::link(reports::TRANSACTIONS->url(['userid' => $record->id]), s(fullname($record)));
        $table->data[] = [
            $link,
            format_float($record->ledger, 2),
            format_float($record->storedbalance, 2),
            format_float($record->difference, 2),
        ];
    }

    echo html_writer::div(html_writer::table($table), 'table-responsive');
    echo $OUTPUT->paging_bar($count, $page, $perpage, $url);
    echo $OUTPUT->download_dataformat_selector(
        get_string('summary_download', 'enrol_wallet'),
        $url->out_omit_querystring(),
        'dataformat'
    );
}

echo $OUTPUT->footer();
