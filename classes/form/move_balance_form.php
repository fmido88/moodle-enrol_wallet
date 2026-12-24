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

use enrol_wallet\local\config;
use enrol_wallet\local\utils\catoptions;
use enrol_wallet\local\wallet\balance_op;
use html_table;
use html_writer;

defined('MOODLE_INTERNAL') || die();
require_once("{$CFG->libdir}/formslib.php");

/**
 * Move money between the balances of one user.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class move_balance_form extends \moodleform {
    /**
     * The balances of the user, read once.
     * @var array|null
     */
    private ?array $buckets = null;

    /**
     * The balances of the user by category id, 0 is the main one.
     * @return array[] each has refundable, nonrefundable and free
     */
    private function get_buckets(): array {
        if ($this->buckets === null) {
            $details = (new balance_op((int)$this->_customdata['userid']))->get_balance_details();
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

        $mform->addElement('hidden', 'userid', $this->_customdata['userid']);
        $mform->setType('userid', PARAM_INT);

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

        $this->add_action_buttons(true, get_string('move'));
    }

    #[\Override()]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if ((int)$data['from'] === (int)$data['to'] && $data['type'] === balance_op::MOVE_KEEP) {
            $errors['to'] = get_string('move_sameplace', 'enrol_wallet');
        }

        if (trim($data['reason']) === '') {
            $errors['reason'] = get_string('required');
        }

        $amount = unformat_float($data['amount'], true);
        $movable = (new balance_op((int)$this->_customdata['userid']))->get_movable((int)$data['from'], $data['type']);

        if (!is_numeric($amount) || round($amount, balance_op::DECIMALS) <= 0) {
            $errors['amount'] = get_string('charger_novalue', 'enrol_wallet');
        } else if ($amount > $movable) {
            $errors['amount'] = get_string('move_toomuch', 'enrol_wallet', format_float($movable, 2));
        }

        return $errors;
    }
}
