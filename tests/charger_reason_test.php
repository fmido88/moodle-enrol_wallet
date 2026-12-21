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

namespace enrol_wallet;

use enrol_wallet\form\charger_form;
use enrol_wallet\local\wallet\balance_op;

/**
 * The reason typed in the credit and debit form must reach the ledger.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\form\charger_form
 */
final class charger_reason_test extends \advanced_testcase {
    /**
     * The request data of the form carries the reason (it was dropped by the page before).
     */
    public function test_request_data_has_the_reason(): void {
        $this->resetAfterTest();
        $_POST = ['op' => 'credit', 'value' => '12.5', 'userlist' => '5', 'reason' => 'Cash payment, receipt 77', 'submit' => '1'];

        $data = charger_form::get_request_data();

        $this->assertSame('Cash payment, receipt 77', $data['reason']);
        $this->assertSame('credit', $data['op']);
        $this->assertEquals(12.5, $data['value']);
    }

    /**
     * A credit and a debit with a reason keep the reason in the transaction description.
     */
    public function test_reason_is_kept_in_the_transaction_description(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/enrol/wallet/manage/charger.php');
        $user = $this->getDataGenerator()->create_user();

        $form = new charger_form();
        $form->process_form_submission((object)[
            'op' => 'credit', 'value' => 40, 'category' => 0, 'userlist' => $user->id, 'neg' => false,
            'reason' => 'Cash payment, receipt 77', 'submit' => 1,
        ]);
        $form->process_form_submission((object)[
            'op' => 'debit', 'value' => 10, 'category' => 0, 'userlist' => $user->id, 'neg' => false,
            'reason' => 'Wrong payment', 'submit' => 1,
        ]);

        $rows = $DB->get_records('enrol_wallet_transactions', ['userid' => $user->id], 'id ASC');
        $descriptions = array_column($rows, 'descripe');
        $this->assertCount(2, $descriptions);
        $this->assertStringContainsString('Cash payment, receipt 77', array_shift($descriptions));
        $this->assertStringContainsString('Wrong payment', array_shift($descriptions));
        $this->assertEquals(30.0, (new \enrol_wallet\local\wallet\balance($user->id))->get_main_balance());
    }
}
