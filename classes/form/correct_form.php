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
 * Form to confirm a correction on the wallet of one user.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_wallet\form;

defined('MOODLE_INTERNAL') || die();
require_once("{$CFG->libdir}/formslib.php");

/**
 * Only the reason and a button. Custom data: hidden (the parameters of the page) and button (its label).
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class correct_form extends \moodleform {
    #[\Override()]
    public function definition() {
        $mform = $this->_form;

        foreach ($this->_customdata['hidden'] as $name => $value) {
            $mform->addElement('hidden', $name, $value);
            $mform->setType($name, PARAM_INT);
        }

        $mform->addElement('text', 'reason', get_string('move_reason', 'enrol_wallet'), ['size' => 50, 'maxlength' => 500]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addRule('reason', null, 'required', null, 'client');
        $mform->addHelpButton('reason', 'move_reason', 'enrol_wallet');

        $this->add_action_buttons(true, $this->_customdata['button']);
    }

    #[\Override()]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if (trim($data['reason']) === '') {
            $errors['reason'] = get_string('required');
        }

        return $errors;
    }
}
