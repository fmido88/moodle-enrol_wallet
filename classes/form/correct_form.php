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
 * Form to correct the wallet of one user: undo a manual transaction or clear a debt.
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
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;
use html_table;
use html_writer;
use moodle_exception;
use moodle_url;
use stdClass;

/**
 * What will be corrected and the reason, on its page or in a popup.
 * The custom data, or the parameters of the popup: id (the transaction to undo) or userid (the user with a debt).
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class correct_form extends dynamic_form {
    /**
     * The transaction to undo, null to clear a debt.
     * @var stdClass|null
     */
    private ?stdClass $record = null;

    /**
     * The user whose wallet is corrected.
     * @var int
     */
    private int $userid = 0;

    /**
     * Read the transaction or the user once.
     * @return void
     */
    private function load(): void {
        global $DB;

        if ($this->userid) {
            return;
        }

        $id = (int)($this->_customdata['id'] ?? $this->optional_param('id', 0, PARAM_INT));

        if ($id) {
            $this->record = $DB->get_record('enrol_wallet_transactions', ['id' => $id], '*', MUST_EXIST);
            $this->userid = (int)$this->record->userid;
        } else {
            $this->userid = (int)($this->_customdata['userid'] ?? $this->optional_param('userid', 0, PARAM_INT));
        }
    }

    /**
     * Why nothing can be corrected.
     * @return string|null null if it can be.
     */
    public function get_problem(): ?string {
        $this->load();

        if ($this->record) {
            $problem = balance_op::get_undo_info($this->record)['problem'];

            return $problem ? get_string($problem, 'enrol_wallet') : null;
        }

        return (new balance_op($this->userid))->get_debt() > 0 ? null : get_string('cleardebt_nodebt', 'enrol_wallet');
    }

    /**
     * What will be corrected.
     * @return string html
     */
    public function get_details(): string {
        global $OUTPUT;

        $problem = $this->get_problem();
        $output = '';

        if ($record = $this->record) {
            $info = balance_op::get_undo_info($record);
            $sign = $record->type === 'debit' ? '-' : '+';
            $amount = fn (string $value): string => html_writer::tag('bdi', $value, ['dir' => 'ltr']);
            $table = new html_table();
            $table->data = [
                [get_string('undo_number', 'enrol_wallet'), $record->id],
                [get_string('time'), userdate($record->timecreated)],
                [get_string('category'), balance_op::get_bucket_name((int)$record->category)],
                [get_string('amount', 'enrol_wallet'), $amount($sign . format_float($record->amount, 2))],
                [get_string('description'), s($record->descripe)],
            ];

            if ($info['extra'] > 0) {
                $table->data[] = [
                    get_string('source_conditionaldiscount', 'enrol_wallet'),
                    $amount('+' . format_float($info['extra'], 2)),
                ];
            }

            $output .= html_writer::div(html_writer::table($table), 'table-responsive');
            $explain = $record->type === 'debit' ? 'undo_debit' : 'undo_credit';
            $explain = get_string($explain, 'enrol_wallet', format_float($info['amount'], 2));
        } else {
            $debt = (new balance_op($this->userid))->get_debt();
            $explain = get_string('cleardebt_explain', 'enrol_wallet', format_float($debt, 2));
        }

        return $output . ($problem
            ? $OUTPUT->notification($problem, 'info', false)
            : html_writer::tag('p', $explain));
    }

    #[\Override()]
    protected function definition() {
        $mform = $this->_form;
        $this->load();
        $popup = empty($this->_customdata);

        $mform->addElement('hidden', $this->record ? 'id' : 'userid', $this->record->id ?? $this->userid);
        $mform->setType($this->record ? 'id' : 'userid', PARAM_INT);

        if ($popup) {
            $user = core_user::get_user($this->userid, '*', MUST_EXIST);
            $mform->addElement('html', html_writer::tag('h5', s(fullname($user))) . $this->get_details());
        }

        if ($this->get_problem()) {
            return;
        }

        $mform->addElement('text', 'reason', get_string('move_reason', 'enrol_wallet'), ['size' => 50, 'maxlength' => 500]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addRule('reason', null, 'required', null, 'client');
        $mform->addHelpButton('reason', 'move_reason', 'enrol_wallet');

        if (!$popup) {
            $this->add_action_buttons(true, get_string($this->record ? 'undo' : 'cleardebt', 'enrol_wallet'));
        }
    }

    #[\Override()]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if ($problem = $this->get_problem()) {
            $errors[$this->record ? 'id' : 'userid'] = $problem;
        } else if (trim($data['reason'] ?? '') === '') {
            $errors['reason'] = get_string('required');
        }

        return $errors;
    }

    /**
     * Correct the wallet.
     *
     * @param  string           $reason
     * @throws moodle_exception if the money was spent, or another manager was faster.
     * @return string           the message for the manager.
     */
    public function process(string $reason): string {
        $wallet = new balance_op($this->userid);

        if ($this->record) {
            $wallet->undo((int)$this->record->id, trim($reason));

            return get_string('undo_done', 'enrol_wallet', $this->record->id);
        }

        $debt = $wallet->get_debt();
        $wallet->clear_debt(trim($reason));

        return get_string('cleardebt_done', 'enrol_wallet', format_float($debt, 2));
    }

    #[\Override()]
    protected function get_context_for_dynamic_submission(): context {
        return system::instance();
    }

    #[\Override()]
    protected function check_access_for_dynamic_submission(): void {
        $capabilities = ['enrol/wallet:creditdebit', 'enrol/wallet:transaction'];
        require_all_capabilities($capabilities, $this->get_context_for_dynamic_submission());

        if ((int)config::make()->walletsource !== balance::MOODLE) {
            throw new moodle_exception('move_invalid', 'enrol_wallet');
        }

        $this->load();
        // Not deleted: a suspended user still has a wallet to correct.
        core_user::require_active_user(core_user::get_user($this->userid, '*', MUST_EXIST));
    }

    #[\Override()]
    public function set_data_for_dynamic_submission(): void {
        // Nothing to load, the reason starts empty.
    }

    #[\Override()]
    protected function get_page_url_for_dynamic_submission(): moodle_url {
        $this->load();

        return manage::CORRECT->url($this->record ? ['id' => $this->record->id] : ['userid' => $this->userid]);
    }

    #[\Override()]
    public function process_dynamic_submission() {
        try {
            \core\notification::add($this->process($this->get_data()->reason), notification::NOTIFY_SUCCESS);
        } catch (moodle_exception $e) {
            \core\notification::add($e->getMessage(), notification::NOTIFY_ERROR);
        }

        return ['done' => true];
    }
}
