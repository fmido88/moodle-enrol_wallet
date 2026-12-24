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
 * Move money between the balances of one user: main and categories, refundable and non refundable.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use enrol_wallet\form\move_balance_form;
use enrol_wallet\local\config;
use enrol_wallet\local\urls\manage;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;

require_once('../../../config.php');

$userid = optional_param('userid', 0, PARAM_INT);

require_login(null, false);

$context = context_system::instance();
$title = get_string('movebalance', 'enrol_wallet');
$url = manage::MOVE_BALANCE->url();

$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_url($url, $userid ? ['userid' => $userid] : []);
$PAGE->set_title($title);
$PAGE->set_heading($title);

require_capability('enrol/wallet:creditdebit', $context);

if ((int)config::make()->walletsource !== balance::MOODLE) {
    throw new moodle_exception('move_invalid', 'enrol_wallet', manage::DASHBOARD->url());
}

$user = $userid ? core_user::get_user($userid, '*', MUST_EXIST) : null;

if ($user) {
    core_user::require_active_user($user);
    $form = new move_balance_form($url, ['userid' => $user->id]);
    $form->set_data([
        'from'   => optional_param('from', 0, PARAM_INT),
        'to'     => optional_param('to', 0, PARAM_INT),
        'type'   => optional_param('type', balance_op::MOVE_KEEP, PARAM_ALPHA),
        'amount' => optional_param('amount', '', PARAM_LOCALISEDFLOAT),
    ]);

    if ($form->is_cancelled()) {
        redirect($url);
    }

    if ($data = $form->get_data()) {
        $data->amount = unformat_float($data->amount);
        (new balance_op($user->id))->move($data->from, $data->to, $data->amount, $data->reason, $data->type);

        $back = new moodle_url($url, [
            'userid' => $user->id,
            'from'   => $data->to,
            'to'     => $data->from,
            'amount' => $data->amount,
            'type'   => match ($data->type) {
                balance_op::MOVE_TO_REFUNDABLE    => balance_op::MOVE_TO_NONREFUNDABLE,
                balance_op::MOVE_TO_NONREFUNDABLE => balance_op::MOVE_TO_REFUNDABLE,
                default                           => balance_op::MOVE_KEEP,
            },
        ]);
        $message = get_string('move_done', 'enrol_wallet', [
            'amount' => format_float($data->amount, 2),
            'from'   => balance_op::get_bucket_name($data->from),
            'to'     => balance_op::get_bucket_name($data->to),
            'user'   => fullname($user),
        ]);
        $message .= ' ' . html_writer::link($back, get_string('move_back', 'enrol_wallet'));
        redirect(new moodle_url($url, ['userid' => $user->id]), $message, null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

echo $OUTPUT->header();

if (!$user) {
    echo html_writer::tag('p', get_string('move_selectuser', 'enrol_wallet'));
}

// The form of the user stays on the page, to go to the next one.
$chooser = new \enrol_wallet\form\select_user_form($url, null, 'get');
$chooser->set_data(['userid' => $userid ?: null]);
$chooser->display();

if ($user) {
    echo $OUTPUT->heading(fullname($user), 3);
    echo $form->get_balances_table();

    if ($form->has_balance()) {
        $form->display();
    } else {
        echo $OUTPUT->notification(get_string('move_nothing', 'enrol_wallet'), 'info', false);
    }
}

echo $OUTPUT->footer();
