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
 * Form to credit or debit many users at once.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_wallet\form;

use enrol_wallet\local\config;
use enrol_wallet\local\utils\catoptions;
use enrol_wallet\local\utils\form;
use enrol_wallet\local\wallet\balance_op;
use enrol_wallet\local\wallet\bulk_op;

defined('MOODLE_INTERNAL') || die();
require_once("{$CFG->libdir}/formslib.php");

/**
 * Credit or debit many users at once.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bulk_balance_form extends \moodleform {
    /**
     * The categories to choose from, 0 is the main balance.
     * @return string[]
     */
    private function get_categories(): array {
        $options = [0 => balance_op::get_bucket_name(0)] + catoptions::get_all_categories_options();
        $options[0] = balance_op::get_bucket_name(0);

        return $options;
    }

    #[\Override()]
    public function definition() {
        $mform = $this->_form;

        $operations = [
            bulk_op::CREDIT => get_string('credit', 'enrol_wallet'),
            bulk_op::DEBIT  => get_string('debit', 'enrol_wallet'),
        ];
        $mform->addElement('select', 'operation', get_string('chargingoperation', 'enrol_wallet'), $operations);

        form::add_user_auto_complete_selection($mform, 'users', get_string('selectusers', 'enrol_manual'), null, true);

        $cohorts = [];
        foreach (bulk_op::get_visible_cohorts() as $id => $cohort) {
            $context = \context::instance_by_id($cohort->contextid);
            $cohorts[$id] = format_string($cohort->name, true, ['context' => $context]);
        }

        if ($cohorts) {
            $options = [0 => get_string('none')] + $cohorts;
            $mform->addElement('autocomplete', 'cohort', get_string('cohort', 'cohort'), $options);
        }

        if (config::make()->catbalance) {
            $mform->addElement('autocomplete', 'category', get_string('category'), $this->get_categories());
        }

        $mform->addElement('text', 'amount', get_string('bulkbalance_amount', 'enrol_wallet'), ['inputmode' => 'decimal']);
        $mform->setType('amount', PARAM_LOCALISEDFLOAT);
        $mform->addRule('amount', null, 'required', null, 'client');

        $mform->addElement('text', 'reason', get_string('move_reason', 'enrol_wallet'), ['size' => 50, 'maxlength' => 500]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addRule('reason', null, 'required', null, 'client');
        $mform->addHelpButton('reason', 'bulkbalance_reason', 'enrol_wallet');

        $this->add_action_buttons(true, get_string('bulkbalance_preview', 'enrol_wallet'));
    }

    #[\Override()]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if (!\in_array($data['operation'] ?? '', [bulk_op::CREDIT, bulk_op::DEBIT], true)) {
            $errors['operation'] = get_string('charger_invalid_operation', 'enrol_wallet');
        }

        $userids = array_filter(array_map('intval', (array)($data['users'] ?? [])));
        $cohortid = (int)($data['cohort'] ?? 0);

        if (!$userids && !$cohortid) {
            $errors['users'] = get_string('bulkbalance_nousers', 'enrol_wallet');
        } else {
            try {
                if (!bulk_op::resolve_users($userids, $cohortid)) {
                    $errors['users'] = get_string('bulkbalance_nousers', 'enrol_wallet');
                }
            } catch (\moodle_exception $e) {
                $field = $e->errorcode === 'bulkbalance_invalidcohort' ? 'cohort' : 'users';
                $errors[$field] = get_string($e->errorcode, 'enrol_wallet', $e->a);
            }
        }

        if (config::make()->catbalance && !\array_key_exists((int)($data['category'] ?? 0), $this->get_categories())) {
            $errors['category'] = get_string('bulkbalance_invalidcategory', 'enrol_wallet');
        }

        $amount = unformat_float($data['amount'] ?? '', true);

        if (!is_numeric($amount) || round($amount, balance_op::DECIMALS) <= 0) {
            $errors['amount'] = get_string('charger_novalue', 'enrol_wallet');
        }

        if (trim($data['reason'] ?? '') === '') {
            $errors['reason'] = get_string('required');
        }

        return $errors;
    }
}
