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
 * Credit or debit the same amount for many users, with a preview before anything is done.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use enrol_wallet\form\bulk_balance_form;
use enrol_wallet\local\config;
use enrol_wallet\local\urls\manage;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;
use enrol_wallet\local\wallet\bulk_op;

require_once('../../../config.php');

$preview = optional_param('preview', '', PARAM_ALPHANUM);
$confirm = optional_param('confirm', '', PARAM_ALPHANUM);

require_login(null, false);

$context = context_system::instance();
$title = get_string('bulkbalance', 'enrol_wallet');
$url = manage::BULK_BALANCE->url();

$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_url($url);
$PAGE->set_title($title);
$PAGE->set_heading($title);

require_capability('enrol/wallet:creditdebit', $context);

if ((int)config::make()->walletsource !== balance::MOODLE) {
    throw new moodle_exception('move_invalid', 'enrol_wallet', manage::DASHBOARD->url());
}

// The prepared request waits in the session, so what is confirmed is exactly what was previewed.
if ($confirm !== '' && data_submitted()) {
    require_sesskey();

    $request = $SESSION->enrol_wallet_bulkbalance ?? null;

    if (!$request || $request['token'] !== $confirm) {
        $message = get_string('bulkbalance_expired', 'enrol_wallet');
        redirect($url, $message, null, \core\output\notification::NOTIFY_WARNING);
    }

    // Removed before running: a second click, a reload or the back button must not charge again.
    unset($SESSION->enrol_wallet_bulkbalance);
    // Do not stop in the middle if the browser gives up.
    ignore_user_abort(true);

    $operation = new bulk_op($request['operation'], $request['amount'], $request['category'], $request['reason']);
    $result = $operation->run($request['userids']);
    $result['skipped'] += $request['skipped'];
    $result['names'] = $request['names'];
    $result['operation'] = $request['operation'];
    $SESSION->enrol_wallet_bulkbalance_result = $result;

    redirect($url);
}

$form = new bulk_balance_form($url);

if ($form->is_cancelled()) {
    redirect($url);
}

if ($data = $form->get_data()) {
    $amount = unformat_float($data->amount);
    $category = (int)($data->category ?? 0);
    $operation = new bulk_op($data->operation, $amount, $category, $data->reason);
    $userids = bulk_op::resolve_users((array)($data->users ?? []), (int)($data->cohort ?? 0));
    $rows = $operation->preview($userids);

    $token = random_string(32);
    $changed = array_filter($rows['users'], fn ($row) => $row['skip'] === null);
    $skipped = array_filter($rows['users'], fn ($row) => $row['skip'] !== null);

    $SESSION->enrol_wallet_bulkbalance = [
        'token'     => $token,
        'operation' => $data->operation,
        'amount'    => (float)$amount,
        'category'  => $category,
        'reason'    => $data->reason,
        'userids'   => array_keys($changed),
        'skipped'   => array_map(fn ($row) => $row['skip'], $skipped),
        'names'     => array_map(fn ($row) => $row['name'], $rows['users']),
        'preview'   => $rows,
    ];

    redirect(new moodle_url($url, ['preview' => $token]));
}

// The third decimal is shown only when there is one, so the amounts are exactly what will be saved.
$format = fn (float $value) => format_float($value, round($value, 2) == round($value, balance_op::DECIMALS) ? 2 : 3);
// A number that keeps its sign on the correct side in right to left languages.
$number = fn (float $value) => html_writer::span($format($value), '', ['dir' => 'ltr']);
$table = function (array $head, array $data): string {
    $table = new html_table();
    $table->head = $head;
    $table->data = $data;

    return html_writer::div(html_writer::table($table), 'table-responsive');
};

echo $OUTPUT->header();

if ($preview !== '') {
    $request = $SESSION->enrol_wallet_bulkbalance ?? null;

    if (!$request || $request['token'] !== $preview) {
        echo $OUTPUT->notification(get_string('bulkbalance_expired', 'enrol_wallet'), 'warning', false);
        echo html_writer::link($url, get_string('back'));
        echo $OUTPUT->footer();
        die;
    }

    $rows = $request['preview'];
    $credit = $request['operation'] === bulk_op::CREDIT;

    echo $OUTPUT->heading(get_string('bulkbalance_preview', 'enrol_wallet'), 3);

    $summary = [
        get_string('chargingoperation', 'enrol_wallet') => get_string($request['operation'], 'enrol_wallet'),
        get_string('bulkbalance_amount', 'enrol_wallet') => $number($request['amount']),
    ];

    if (config::make()->catbalance) {
        $summary[get_string('category')] = balance_op::get_bucket_name($request['category']);
    }
    $summary[get_string('move_reason', 'enrol_wallet')] = s($request['reason']);
    $summary[get_string('bulkbalance_changed', 'enrol_wallet')] = $rows['changed'];
    $summary[get_string('bulkbalance_skipped', 'enrol_wallet')] = $rows['skipped'];
    $totalstring = $credit ? 'bulkbalance_totalcredit' : 'bulkbalance_totaldebit';
    $summary[get_string($totalstring, 'enrol_wallet')] = $number($rows['total']);

    // The extra money is the same for all users. It is also here because the notes of the table are out of a phone screen.
    if ($extra = max(array_column($rows['users'], 'extra') ?: [0])) {
        $summary[get_string('bulkbalance_note', 'enrol_wallet')] =
            get_string('bulkbalance_extraeach', 'enrol_wallet', $format($extra));
    }

    foreach ($summary as $label => $value) {
        echo html_writer::div(html_writer::tag('strong', $label . ': ') . $value);
    }

    $data = [];
    foreach ($rows['users'] as $row) {
        $note = $row['skip'] ?? '';

        if ($row['extra'] > 0) {
            $note = get_string('bulkbalance_extra', 'enrol_wallet', $format($row['extra']));
        }
        $data[] = [
            s($row['name']),
            $row['before'] === null ? '-' : $number($row['before']),
            $row['after'] === null ? '-' : $number($row['after']),
            s($note),
        ];
    }
    echo $table([
        get_string('user'),
        get_string('bulkbalance_before', 'enrol_wallet'),
        get_string('bulkbalance_after', 'enrol_wallet'),
        get_string('bulkbalance_note', 'enrol_wallet'),
    ], $data);

    if ($rows['changed']) {
        $button = new single_button(
            new moodle_url($url, ['confirm' => $preview]),
            get_string('confirm'),
            'post',
            single_button::BUTTON_PRIMARY
        );
        echo $OUTPUT->confirm(get_string('bulkbalance_confirm', 'enrol_wallet', $rows['changed']), $button, $url);
    } else {
        echo $OUTPUT->notification(get_string('bulkbalance_nochange', 'enrol_wallet'), 'info', false);
        echo html_writer::link($url, get_string('back'));
    }

    echo $OUTPUT->footer();
    die;
}

$result = $SESSION->enrol_wallet_bulkbalance_result ?? null;

// Shown once, on the first page that comes after the run, also after a double click.
if ($result) {
    unset($SESSION->enrol_wallet_bulkbalance_result);

    $string = $result['operation'] === bulk_op::CREDIT ? 'bulkbalance_donecredit' : 'bulkbalance_donedebit';
    $message = get_string($string, 'enrol_wallet', [
        'count' => count($result['done']),
        'total' => $format($result['total']),
    ]);
    echo $OUTPUT->notification($message, $result['done'] ? 'success' : 'warning', false);

    foreach (['failed', 'skipped'] as $kind) {
        if (empty($result[$kind])) {
            continue;
        }
        $data = [];
        foreach ($result[$kind] as $userid => $reason) {
            $data[] = [s($result['names'][$userid] ?? "#$userid"), s($reason)];
        }
        echo $OUTPUT->heading(get_string("bulkbalance_$kind", 'enrol_wallet') . ' (' . count($data) . ')', 3);
        echo $table([get_string('user'), get_string('bulkbalance_note', 'enrol_wallet')], $data);
    }
}

echo html_writer::tag('p', get_string('bulkbalance_intro', 'enrol_wallet', bulk_op::MAX_USERS));
$form->display();

echo $OUTPUT->footer();
