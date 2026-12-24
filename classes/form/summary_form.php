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
 * The period of the wallet summary.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_wallet\form;

use enrol_wallet\local\reports\ledger;
use enrol_wallet\local\utils\timedate;

defined('MOODLE_INTERNAL') || die();
require_once("{$CFG->libdir}/formslib.php");

/**
 * The period of the wallet summary.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class summary_form extends \moodleform {
    #[\Override()]
    public function definition() {
        $mform = $this->_form;
        // The open tab stays open with the new period.
        $mform->addElement('hidden', 'table', $this->_customdata['table'] ?? '');
        $mform->setType('table', PARAM_ALPHA);
        $years = ['startyear' => 2010, 'stopyear' => (int)userdate(timedate::time(), '%Y')];
        $mform->addElement('date_selector', 'datefrom', get_string('datefrom', 'enrol_wallet'), $years);
        $mform->addElement('date_selector', 'dateto', get_string('dateto', 'enrol_wallet'), $years);
        $this->add_action_buttons(false, get_string('show'));
        $mform->disable_form_change_checker();
    }

    #[\Override()]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if ($error = ledger::check_range($data['datefrom'], $data['dateto'])) {
            $errors['dateto'] = $error;
        }

        return $errors;
    }
}
