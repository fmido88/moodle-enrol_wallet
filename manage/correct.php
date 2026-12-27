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
 * Undo a manual credit or debit, or clear the debt of a user.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\output\notification;
use enrol_wallet\form\correct_form;
use enrol_wallet\form\select_user_form;
use enrol_wallet\local\config;
use enrol_wallet\local\urls\manage;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;
use enrol_wallet\output\management_page;

require_once('../../../config.php');

$id = optional_param('id', 0, PARAM_INT);
$userid = optional_param('userid', 0, PARAM_INT);

require_login(null, false);

$context = context_system::instance();
$record = $id ? $DB->get_record('enrol_wallet_transactions', ['id' => $id], '*', MUST_EXIST) : null;
$userid = $record ? (int)$record->userid : $userid;
$title = get_string('correct', 'enrol_wallet');
$pageurl = manage::CORRECT->url();
$userurl = new moodle_url($pageurl, $userid ? ['userid' => $userid] : []);

$page = management_page::setup(manage::CORRECT, $title, $record ? ['id' => $id] : ($userid ? ['userid' => $userid] : []));

require_all_capabilities(['enrol/wallet:creditdebit', 'enrol/wallet:transaction'], $context);

if ((int)config::make()->walletsource !== balance::MOODLE) {
    throw new moodle_exception('move_invalid', 'enrol_wallet', manage::DASHBOARD->url());
}

$user = $userid ? core_user::get_user($userid, '*', MUST_EXIST) : null;
$form = null;

if ($user) {
    // Not deleted: a suspended user still has a wallet to correct.
    core_user::require_active_user($user);
    $form = new correct_form($pageurl->out(false), $record ? ['id' => $id] : ['userid' => $user->id]);

    if ($form->is_cancelled()) {
        redirect($record ? $userurl : $pageurl);
    }

    if ($data = $form->get_data()) {
        try {
            $message = $form->process($data->reason);
        } catch (moodle_exception $e) {
            // The money was spent, or another manager was faster.
            redirect($PAGE->url, $e->getMessage(), null, notification::NOTIFY_ERROR);
        }

        redirect($userurl, $message, null, notification::NOTIFY_SUCCESS);
    }
}

echo $page->header();

$chooser = new select_user_form($pageurl, null, 'get');
$chooser->set_data(['userid' => $userid ?: null]);
$chooser->display();

if ($user) {
    echo $OUTPUT->heading(fullname($user), 3);

    echo $form->get_details();

    if (!$form->get_problem()) {
        $form->display();
    } else if ($record) {
        echo html_writer::link($userurl, get_string('back'));
    }

    if (!$record) {
        echo $OUTPUT->heading(get_string('undo_last', 'enrol_wallet'), 4);
        $rows = $DB->get_records_select(
            'enrol_wallet_transactions',
            'userid = :userid AND opby = :opby AND amount > 0',
            ['userid' => $user->id, 'opby' => balance_op::USER],
            'id DESC',
            '*',
            0,
            20
        );
        $table = new html_table();
        $table->head = [get_string('time'), get_string('category'), get_string('amount', 'enrol_wallet'),
            get_string('description'), get_string('action')];

        foreach ($rows as $row) {
            $rowinfo = balance_op::get_undo_info($row);
            $action = $rowinfo['problem']
                ? get_string($rowinfo['problem'] . '_short', 'enrol_wallet')
                : html_writer::link(
                    new moodle_url($pageurl, ['id' => $row->id]),
                    get_string('undo', 'enrol_wallet'),
                    ['data-walletform' => 'correct', 'data-id' => $row->id]
                );
            $table->data[] = [
                userdate($row->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
                balance_op::get_bucket_name((int)$row->category),
                html_writer::tag('bdi', ($row->type === 'debit' ? '-' : '+') . format_float($row->amount, 2), ['dir' => 'ltr']),
                s($row->descripe),
                $action,
            ];
        }

        echo $rows
            ? html_writer::div(html_writer::table($table), 'table-responsive')
            : $OUTPUT->notification(get_string('undo_none', 'enrol_wallet'), 'info', false);
    }
}

echo $OUTPUT->footer();
