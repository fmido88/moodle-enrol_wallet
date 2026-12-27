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
 * Credit, debit or reset the wallet of a user in a popup.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_wallet\form;

use context;
use core\context\system;
use core_form\dynamic_form;
use enrol_wallet\local\urls\manage;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\output\pages;
use moodle_url;

/**
 * The popup of the charger form. The first submission returns what will happen, only the second one changes the balance.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class charge_popup extends dynamic_form {
    #[\Override()]
    protected function definition() {
        $mform = $this->_form;
        charger_form::add_fields($mform, (string)$mform->getAttribute('id'), $this->_customdata, true);

        // Set by the script when the manager confirms.
        $mform->addElement('hidden', 'confirmtoken', '');
        $mform->setType('confirmtoken', PARAM_ALPHANUM);
    }

    #[\Override()]
    public function render() {
        $html = parent::render();
        charger_form::add_scripts((string)$this->_form->getAttribute('id'), $this->_form->elementExists('discount_rule_1'));

        return $html;
    }

    #[\Override()]
    public function validation($data, $files) {
        return charger_form::check_operation($data) + parent::validation($data, $files);
    }

    #[\Override()]
    protected function get_context_for_dynamic_submission(): context {
        return system::instance();
    }

    #[\Override()]
    protected function check_access_for_dynamic_submission(): void {
        require_capability('enrol/wallet:creditdebit', $this->get_context_for_dynamic_submission());
    }

    #[\Override()]
    public function set_data_for_dynamic_submission(): void {
        if ($userid = $this->optional_param('userid', 0, PARAM_INT)) {
            $this->set_data(['userlist' => $userid]);
        }
    }

    #[\Override()]
    protected function get_page_url_for_dynamic_submission(): moodle_url {
        return manage::CHARGE->url();
    }

    /**
     * The token of exactly this operation on the balance as it is now.
     * After a change of the form or the balance, also by the same operation, the manager has to confirm again.
     *
     * @param  array  $data
     * @return string
     */
    protected function get_token(array $data): string {
        $values = [
            sesskey(),
            $data['op'],
            (float)($data['value'] ?? 0),
            (int)$data['userlist'],
            (int)($data['category'] ?? 0),
            !empty($data['neg']),
            $data['reason'],
            (new balance($data['userlist'], $data['category'] ?? 0))->get_total_balance(),
        ];

        return hash('sha256', json_encode($values));
    }

    #[\Override()]
    public function process_dynamic_submission() {
        $data = (array)$this->get_data();
        $data += ['value' => 0, 'category' => 0, 'neg' => false];
        $token = $this->get_token($data);

        if (!hash_equals($token, $data['confirmtoken'])) {
            return ['confirm' => pages::get_charger_message($data), 'token' => $token];
        }

        if (!(new charger_form())->process_form_submission($data)) {
            // This manager may not see the balance of others, so there is no message with it.
            \core\notification::success(get_string('changessaved'));
        }

        return ['done' => true];
    }
}
