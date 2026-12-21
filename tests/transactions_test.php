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
 * Wallet enrolment tests.
 *
 * @package    enrol_wallet
 * @copyright  2023 Mo Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_wallet;

use enrol_wallet\local\config;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/enrol/wallet/lib.php');

/**
 * Wallet enrolment tests.
 *
 * @package    enrol_wallet
 * @copyright  2023 Mo Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversDefaultClass \enrol_wallet\transactions
 */
final class transactions_test extends \advanced_testcase {
    /**
     * The transactions class.
     * @var \enrol_wallet\transactions
     */
    private $transactions;

    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);

        $this->transactions = new \enrol_wallet\transactions();
    }

    /**
     * Get the wallet transaction event among the events: the order of the events depends on when the
     * database transaction of the operation ends, so the tests must not rely on it.
     *
     * @param  \core\event\base[] $events
     * @return \core\event\base
     */
    private function get_transaction_event(array $events): \core\event\base {
        foreach ($events as $event) {
            if ($event instanceof \enrol_wallet\event\transactions_triggered) {
                return $event;
            }
        }
        $this->fail('The transaction event was not triggered.');
    }

    /**
     * Testing the functionalities of adding and deducting credits
     * from user's wallet.
     *
     * @covers ::payment_topup
     * @covers ::debit
     * @covers ::get_user_balance
     * @return void
     */
    public function test_credit_debit(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();

        $this->assertTrue(enrol_is_enabled('wallet'));
        $plugin = enrol_get_plugin('wallet');
        $config = config::make();

        $this->assertInstanceOf('enrol_wallet_plugin', $plugin);

        $user = $this->getDataGenerator()->create_user(['firstname' => 'Mo', 'lastname' => 'Farouk']);

        $balance = $this->transactions->get_user_balance($user->id);
        $this->assertEquals(0, $balance);

        $sink = $this->redirectEvents();
        $this->transactions->payment_topup(250, $user->id);
        $events = $sink->get_events();
        $sink->clear();

        $balance = $this->transactions->get_user_balance($user->id);
        $norefund = $this->transactions->get_nonrefund_balance($user->id);
        $this->assertEquals(250, $balance);
        $this->assertEquals(0, $norefund);
        // Two events: transaction_triggered and notification_sent.
        $this->assertEquals(2, count($events));
        $event = $this->get_transaction_event($events);
        $this->assertEquals(250, $event->other['amount']);
        $this->assertEquals('credit', $event->other['type']);

        $this->transactions->debit($user->id, 50);
        $events = $sink->get_events();
        $sink->close();

        $this->assertEquals(2, count($events));
        $event = $this->get_transaction_event($events);
        $this->assertEquals(50, $event->other['amount']);
        $this->assertEquals('debit', $event->other['type']);

        $count = $DB->count_records('enrol_wallet_transactions', ['userid' => $user->id]);
        $this->assertEquals(2, $count);

        $balance = $this->transactions->get_user_balance($user->id);
        $this->assertEquals(200, $balance);

        try {
            $this->transactions->debit($user->id, 250);
        } catch (\moodle_exception $e) {
            $msg = $e->getMessage();
        }
        $balance = $this->transactions->get_user_balance($user->id);
        $this->assertEquals(200, $balance, $msg);
        // Check that the value is nonrefundable.
        $user2 = $this->getDataGenerator()->create_user();
        $this->transactions->payment_topup(50, $user2->id, '', '', false);
        $balance = $this->transactions->get_user_balance($user2->id);
        $norefund = $this->transactions->get_nonrefund_balance($user2->id);
        $this->assertEquals(50, $balance);
        $this->assertEquals(50, $norefund);

        // Check disable refund will make all values nonrefundable.
        $config->enablerefund = 0;
        $user3 = $this->getDataGenerator()->create_user();
        $this->transactions->payment_topup(100, $user3->id);
        $balance = $this->transactions->get_user_balance($user3->id);
        $norefund = $this->transactions->get_nonrefund_balance($user3->id);
        $this->assertEquals(100, $balance);
        $this->assertEquals(100, $norefund);

        // Testing that debit process will deduct from the refundable credit first.
        $config->enablerefund = 1;
        $user4 = $this->getDataGenerator()->create_user();
        $this->transactions->payment_topup(100, $user4->id);
        $this->transactions->payment_topup(100, $user4->id, '', '', false);
        $balance = $this->transactions->get_user_balance($user4->id);
        $norefund = $this->transactions->get_nonrefund_balance($user4->id);
        $this->assertEquals(200, $balance);
        $this->assertEquals(100, $norefund);

        $this->transactions->debit($user4->id, 50);
        $balance = $this->transactions->get_user_balance($user4->id);
        $norefund = $this->transactions->get_nonrefund_balance($user4->id);
        $this->assertEquals(150, $balance);
        $this->assertEquals(100, $norefund);

        $this->transactions->debit($user4->id, 100);
        $balance = $this->transactions->get_user_balance($user4->id);
        $norefund = $this->transactions->get_nonrefund_balance($user4->id);
        $this->assertEquals(50, $balance);
        $this->assertEquals(50, $norefund);
    }
}
