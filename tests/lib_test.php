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

use context_course;
use enrol_wallet\local\config;
use moodle_url;
use settings_navigation;

/**
 * Tests for Wallet enrolment.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class lib_test extends \advanced_testcase {
    /**
     * Test callback.
     *
     * @covers ::enrol_wallet_myprofile_navigation
     */
    public function test_enrol_wallet_myprofile_navigation(): void {
        global $CFG;
        require_once("{$CFG->dirroot}/user/profile/lib.php");
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $tree = \core_user\output\myprofile\manager::build_tree($user, true);
        // For now no errors thrown.
    }

    /**
     * Test callback.
     *
     * @covers ::enrol_wallet_extend_navigation_frontpage
     * @return void
     */
    public function test_enrol_wallet_extend_navigation_frontpage(): void {
        global $PAGE, $SITE;
        $this->resetAfterTest();
        config::make()->frontpageoffers = true;

        $this->setAdminUser();

        $PAGE->set_context(context_course::instance(SITEID));
        $PAGE->set_course($SITE);
        $PAGE->set_url(new moodle_url('/'));

        $nav = (new settings_navigation($PAGE));
        $nav->initialise();
        $node = $nav->find('extrawallet', null);
        $this->assertNotEmpty($node !== false);

        $node = $nav->find('enrol-wallet-offers', null);
        $this->assertNotEmpty($node);
    }

    /**
     * Deleting a user keeps the wallet transactions and the coupon usage (accounting records),
     * and removes the payment items and the referral code.
     * @covers ::enrol_wallet_pre_user_delete
     */
    public function test_pre_user_delete_keeps_transactions(): void {
        global $DB;
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->setAdminUser();

        $op = new \enrol_wallet\local\wallet\balance_op($user->id);
        $op->credit(80, $op::OTHER, 0, 'Coupon top up');
        $op = new \enrol_wallet\local\wallet\balance_op($user->id);
        $op->debit(50, $op::USER, 0, 'Enrolment');
        (new \enrol_wallet\local\wallet\balance_op($other->id))->credit(30);

        $DB->insert_record('enrol_wallet_coupons_usage', (object)[
            'code' => 'COUPON80', 'type' => 'fixed', 'value' => 80, 'userid' => $user->id,
            'area' => 0, 'instanceid' => 0, 'timeused' => time(),
        ]);
        $DB->insert_record('enrol_wallet_items', (object)[
            'cost' => 100, 'currency' => 'EGP', 'userid' => $user->id, 'instanceid' => 0, 'timecreated' => time(),
        ]);
        $DB->insert_record('enrol_wallet_referral', (object)[
            'userid' => $user->id, 'code' => 'REFCODE', 'usetimes' => 0, 'timecreated' => time(),
        ]);

        $transactions = $DB->get_records('enrol_wallet_transactions', ['userid' => $user->id], 'id ASC');
        $this->assertCount(2, $transactions);

        delete_user($user);

        // The accounting records stay as they were.
        $this->assertEquals(
            $transactions,
            $DB->get_records('enrol_wallet_transactions', ['userid' => $user->id], 'id ASC')
        );
        $this->assertTrue($DB->record_exists('enrol_wallet_coupons_usage', ['userid' => $user->id]));
        $this->assertTrue($DB->record_exists('enrol_wallet_transactions', ['userid' => $other->id]));

        // Data that only served the user is removed.
        $this->assertFalse($DB->record_exists('enrol_wallet_items', ['userid' => $user->id]));
        $this->assertFalse($DB->record_exists('enrol_wallet_referral', ['userid' => $user->id]));
    }
}
