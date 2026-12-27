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
 * Form to move money between the balances of one user.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_wallet\form;

use context;
use core\context\system;
use core\output\notification;
use core_form\dynamic_form;
use core_user;
use enrol_wallet\local\config;
use enrol_wallet\local\urls\manage;
use enrol_wallet\local\utils\catoptions;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;
use html_table;
use html_writer;
use moodle_exception;
use moodle_url;

/**
 * Move money between the balances of one user, on its page or in a popup.
 * The user is in the custom data (userid), or a parameter of the popup.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class move_balance_form extends dynamic_form {
    /**
     * The balances of the user, read once.
     * @var array|null
     */
    private ?array $buckets = null;

    /**
     * The user whose money is moved.
     * @return int
     */
    private function get_userid(): int {
        return (int)($this->_customdata['userid'] ?? $this->optional_param('userid', 0, PARAM_INT));
    }

    /**
     * Is the form in a popup, which has its own buttons?
     * @return bool
     */
    private function is_popup(): bool {
        return !isset($this->_customdata['userid']);
    }

    /**
     * The balances of the user by category id, 0 is the main one.
     * @return array[] each has refundable, nonrefundable and free
     */
    private function get_buckets(): array {
        if ($this->buckets === null) {
            $details = (new balance_op($this->get_userid()))->get_balance_details();
            $this->buckets = [0 => [$details->refundable, $details->nonrefundable, $details->freegift]];

            foreach ($details->catbalance as $catid => $cat) {
                $this->buckets[(int)$catid] = [$cat->refundable, $cat->nonrefundable, $cat->free];
            }
        }

        return $this->buckets;
    }

    /**
     * Is there money to move?
     * @return bool
     */
    public function has_balance(): bool {
        return (bool)array_filter($this->get_buckets(), fn ($bucket) => $bucket[0] + $bucket[1] > 0);
    }

    /**
     * The table of the balances now.
     * @return string
     */
    public function get_balances_table(): string {
        $table = new html_table();
        $table->head = [get_string('category'), get_string('move_refundable', 'enrol_wallet'),
            get_string('move_nonrefundable', 'enrol_wallet'), get_string('total')];

        foreach ($this->get_buckets() as $catid => [$refundable, $nonrefundable, $free]) {
            $gift = $free > 0 ? ' (' . format_float($free, 2) . ' ' . get_string('move_gift', 'enrol_wallet') . ')' : '';
            $table->data[] = [
                balance_op::get_bucket_name($catid),
                format_float($refundable, 2),
                format_float($nonrefundable, 2) . $gift,
                format_float($refundable + $nonrefundable, 2),
            ];
        }

        return html_writer::div(html_writer::table($table), 'table-responsive');
    }

    #[\Override()]
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'userid', $this->get_userid());
        $mform->setType('userid', PARAM_INT);

        if ($this->is_popup()) {
            $user = core_user::get_user($this->get_userid(), '*', MUST_EXIST);
            $mform->addElement('html', html_writer::tag('h5', s(fullname($user))) . $this->get_balances_table());
        }

        if (!$this->has_balance()) {
            $mform->addElement('static', 'nothing', '', get_string('move_nothing', 'enrol_wallet'));

            return;
        }

        $from = [];
        foreach ($this->get_buckets() as $catid => [$refundable, $nonrefundable]) {
            if ($refundable + $nonrefundable > 0) {
                $from[$catid] = balance_op::get_bucket_name($catid) . ': ' . format_float($refundable + $nonrefundable, 2);
            }
        }
        $mform->addElement('select', 'from', get_string('move_from', 'enrol_wallet'), $from);

        $to = [0 => balance_op::get_bucket_name(0)];
        if (config::make()->catbalance) {
            $to += catoptions::get_all_categories_options();
            $to[0] = balance_op::get_bucket_name(0);
        }
        $mform->addElement('autocomplete', 'to', get_string('move_to', 'enrol_wallet'), $to);

        $types = [balance_op::MOVE_KEEP, balance_op::MOVE_TO_NONREFUNDABLE];
        if (config::make()->enablerefund) {
            $types[] = balance_op::MOVE_TO_REFUNDABLE;
        }
        $names = array_map(fn ($type) => get_string("move_type_$type", 'enrol_wallet'), $types);
        $mform->addElement('select', 'type', get_string('move_type', 'enrol_wallet'), array_combine($types, $names));

        $mform->addElement('text', 'amount', get_string('move_amount', 'enrol_wallet'), ['inputmode' => 'decimal']);
        $mform->setType('amount', PARAM_LOCALISEDFLOAT);
        $mform->addRule('amount', null, 'required', null, 'client');

        $mform->addElement('text', 'reason', get_string('move_reason', 'enrol_wallet'), ['size' => 50, 'maxlength' => 500]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addRule('reason', null, 'required', null, 'client');
        $mform->addHelpButton('reason', 'move_reason', 'enrol_wallet');

        if (!$this->is_popup()) {
            $this->add_action_buttons(true, get_string('move'));
        }
    }

    #[\Override()]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if (!$this->has_balance()) {
            return ['nothing' => get_string('move_nothing', 'enrol_wallet')];
        }

        if ((int)$data['from'] === (int)$data['to'] && $data['type'] === balance_op::MOVE_KEEP) {
            $errors['to'] = get_string('move_sameplace', 'enrol_wallet');
        }

        if (trim($data['reason']) === '') {
            $errors['reason'] = get_string('required');
        }

        $amount = unformat_float($data['amount'], true);
        $movable = (new balance_op($this->get_userid()))->get_movable((int)$data['from'], $data['type']);

        if (!is_numeric($amount) || round($amount, balance_op::DECIMALS) <= 0) {
            $errors['amount'] = get_string('charger_novalue', 'enrol_wallet');
        } else if ($amount > $movable) {
            $errors['amount'] = get_string('move_toomuch', 'enrol_wallet', format_float($movable, 2));
        }

        return $errors;
    }

    /**
     * Move the money.
     *
     * @param  \stdClass $data the submitted data.
     * @return string    the message for the manager, with a link to move it back.
     */
    public function process(\stdClass $data): string {
        $user = core_user::get_user($this->get_userid(), '*', MUST_EXIST);
        $amount = unformat_float($data->amount);
        (new balance_op($user->id))->move($data->from, $data->to, $amount, $data->reason, $data->type);

        $back = manage::MOVE_BALANCE->url([
            'userid' => $user->id,
            'from'   => $data->to,
            'to'     => $data->from,
            'amount' => $amount,
            'type'   => match ($data->type) {
                balance_op::MOVE_TO_REFUNDABLE    => balance_op::MOVE_TO_NONREFUNDABLE,
                balance_op::MOVE_TO_NONREFUNDABLE => balance_op::MOVE_TO_REFUNDABLE,
                default                           => balance_op::MOVE_KEEP,
            },
        ]);
        $message = get_string('move_done', 'enrol_wallet', [
            'amount' => format_float($amount, 2),
            'from'   => balance_op::get_bucket_name($data->from),
            'to'     => balance_op::get_bucket_name($data->to),
            'user'   => s(fullname($user)),
        ]);

        return $message . ' ' . html_writer::link($back, get_string('move_back', 'enrol_wallet'));
    }

    #[\Override()]
    protected function get_context_for_dynamic_submission(): context {
        return system::instance();
    }

    #[\Override()]
    protected function check_access_for_dynamic_submission(): void {
        require_capability('enrol/wallet:creditdebit', $this->get_context_for_dynamic_submission());

        if ((int)config::make()->walletsource !== balance::MOODLE) {
            throw new moodle_exception('move_invalid', 'enrol_wallet');
        }

        core_user::require_active_user(core_user::get_user($this->get_userid(), '*', MUST_EXIST));
    }

    #[\Override()]
    public function set_data_for_dynamic_submission(): void {
        // Nothing to load, the fields start empty.
    }

    #[\Override()]
    protected function get_page_url_for_dynamic_submission(): moodle_url {
        return manage::MOVE_BALANCE->url(['userid' => $this->get_userid()]);
    }

    #[\Override()]
    public function process_dynamic_submission() {
        \core\notification::add($this->process($this->get_data()), notification::NOTIFY_SUCCESS);

        return ['done' => true];
    }
}
