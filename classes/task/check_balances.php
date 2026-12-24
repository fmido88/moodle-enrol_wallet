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
 * Check the balances task.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_wallet\task;

use enrol_wallet\local\config;
use enrol_wallet\local\reports\ledger;
use enrol_wallet\local\wallet\balance;

/**
 * Count the balances that do not match their transactions, for the alert on the dashboard. It changes no balance.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class check_balances extends \core\task\scheduled_task {
    #[\Override()]
    public function get_name() {
        return get_string('checkbalancestask', 'enrol_wallet');
    }

    #[\Override()]
    public function execute() {
        if ((int)config::make()->walletsource !== balance::MOODLE) {
            mtrace('The balances are not in Moodle.');

            return;
        }

        $count = ledger::count_mismatches();
        ledger::save_mismatches($count);
        mtrace("Balances that do not match their transactions: $count");
    }
}
