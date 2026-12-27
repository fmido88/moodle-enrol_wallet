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

use enrol_wallet\local\config;
use enrol_wallet\local\discounts\discount\repurchase;
use enrol_wallet\local\discounts\offers\offers_set;
use enrol_wallet\local\entities\instance;
use enrol_wallet\local\restriction\overrides;
use enrol_wallet\local\utils\testing;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/enrol/wallet/lib.php');
require_once($CFG->dirroot . '/enrol/wallet/locallib.php');

/**
 * Characterization tests of the defects found in the 2026-12-21 review (see the enrol_wallet plan).
 *
 * Each test asserts what the code does TODAY, so the suite stays green and the cause of each defect is proven.
 * The phase that fixes a defect flips the assertions of its test to the correct behaviour (and renames the test).
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\local\wallet\balance_op
 */
final class known_defects_test extends \advanced_testcase {
    /**
     * Create a wallet instance, with the given cost, in a new course.
     *
     * @param  float     $cost
     * @return \stdClass the enrol record.
     */
    private function create_wallet_instance(float $cost): \stdClass {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $record = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'wallet'], '*', MUST_EXIST);
        $record->customint6 = 1;
        $record->cost = $cost;
        $DB->update_record('enrol', $record);
        \enrol_wallet_plugin::get_plugin()->update_status($record, ENROL_INSTANCE_ENABLED);

        return $DB->get_record('enrol', ['id' => $record->id], '*', MUST_EXIST);
    }

    /**
     * Phase 1 (fixed): two balance objects loaded before each other's debit cannot both spend the same money.
     *
     */
    public function test_stale_balance_object_cannot_overdraw(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $user = $this->getDataGenerator()->create_user();
        (new balance_op($user->id))->credit(100, balance_op::OTHER, 0, 'seed');

        // Two requests that loaded the balance at the same time (a double click, two tabs).
        $first = new balance_op($user->id);
        $second = new balance_op($user->id);

        $this->assertTrue($first->debit(80, balance_op::OTHER, 0, 'first'));

        // Only 20 is left: the second object reloads the balance under the lock, so it refuses.
        try {
            $second->debit(80, balance_op::OTHER, 0, 'second');
            $this->fail('The second debit must be refused.');
        } catch (\enrol_wallet\exception\negative_balance $e) {
            $this->assertInstanceOf(\enrol_wallet\exception\negative_balance::class, $e);
        }

        $this->assertEquals(20.0, (new balance($user->id))->get_main_balance());
        $this->assertCount(1, $DB->get_records('enrol_wallet_transactions', ['userid' => $user->id, 'type' => 'debit']));

        // The stale object is usable again: it sees the real balance.
        $this->assertTrue($second->debit(20, balance_op::OTHER, 0, 'rest'));
        $this->assertEquals(0.0, (new balance($user->id))->get_main_balance());
    }

    /**
     * Phase 3: the override lookup cannot run, and the writer and the reader use different rule keys.
     *
     */
    public function test_known_defect_override_lookup_fails_and_keys_differ(): void {
        global $DB;
        $this->resetAfterTest();

        $instance = testing::get_generator()->create_instance();
        $user = $this->getDataGenerator()->create_user();
        $this->assertTrue(overrides::override_instance($instance->id, $user->id));

        $json = $DB->get_field('enrol_wallet_overrides', 'rules', ['userid' => $user->id, 'thingid' => $instance->id]);
        $rules = json_decode($json, true);
        // The writer stores the key 'restriction', while is_instance_overridden() looks for 'restrictions'.
        $this->assertArrayHasKey('restriction', $rules);
        $this->assertArrayNotHasKey('restrictions', $rules);

        // The SQL uses :enrol but the parameter is named 'thing'.
        $failed = false;

        try {
            overrides::get_instance_overridden_rules($instance->id, $user->id);
        } catch (\Throwable $e) {
            $failed = true;
        }
        $this->assertTrue($failed, 'The lookup is expected to fail today.');
    }

    /**
     * Phase 4: a permanent enrolment (no end date) is not reported as "already enrolled" when repurchase is enabled.
     *
     */
    public function test_known_defect_permanent_enrolment_can_be_bought_again(): void {
        $this->resetAfterTest();
        $plugin = \enrol_wallet_plugin::get_plugin();
        $instance = $this->create_wallet_instance(100);
        config::make()->repurchase = 1;
        $alreadyenrolled = get_string('alreadyenroled', 'enrol_wallet');

        // Enrolment with an end date in the future: refused, as expected.
        $timed = $this->getDataGenerator()->create_user();
        $plugin->enrol_user($instance, $timed->id, null, 0, time() + DAYSECS);
        $this->setUser($timed);
        $this->assertSame($alreadyenrolled, $plugin->can_self_enrol($instance));

        // Permanent enrolment: today it is not refused (it should be).
        $permanent = $this->getDataGenerator()->create_user();
        $plugin->enrol_user($instance, $permanent->id, null, 0, 0);
        $this->setUser($permanent);
        $this->assertNotSame($alreadyenrolled, $plugin->can_self_enrol($instance));
    }

    /**
     * Phase 4: a free course shows a 100% discount badge, and the price in the icon is rounded up.
     *
     */
    public function test_known_defect_info_icons_free_badge_and_rounded_price(): void {
        $this->resetAfterTest();
        $plugin = \enrol_wallet_plugin::get_plugin();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        // A course that was always free: there is no discount, yet the badge says 100%.
        $free = $this->create_wallet_instance(0);
        $attributes = $plugin->get_info_icons([$free])[0]->attributes;
        $this->assertSame('FREE', $attributes['data-cost']);
        $this->assertSame(100, $attributes['data-discount']);

        // The cost 99.5 is shown as 100 (the student has no balance, but the cost is shown for a top up).
        $priced = $this->create_wallet_instance(99.5);
        $attributes = $plugin->get_info_icons([$priced])[0]->attributes;
        $this->assertSame(100, $attributes['data-cost']);
    }

    /**
     * Phase 3: a sub offer of an unknown type is dropped silently, which leaves an AND set that is always valid.
     *
     */
    public function test_known_defect_unknown_suboffer_makes_and_set_always_valid(): void {
        $this->resetAfterTest();

        $offer = (object)[
            'type'     => 'set',
            'op'       => offers_set::OP_AND,
            'discount' => 15.0,
            'sub'      => [(object)['type' => 'nosuchoffertype', 'discount' => 0]],
        ];
        $set = new offers_set($offer, 1, 2);

        // Correct behaviour: an offer that cannot be evaluated must not be granted.
        $this->assertTrue($set->validate_offer());
    }

    /**
     * Phase 2: gifts count as the credit transactions that make a user eligible to borrow.
     *
     */
    public function test_known_defect_gifts_make_a_user_eligible_to_borrow(): void {
        $this->resetAfterTest();

        $config = config::make();
        $config->borrowenable = 1;
        $config->borrowtrans = 2;
        $config->borrowperiod = 30 * DAYSECS;
        $user = $this->getDataGenerator()->create_user(['firstaccess' => time() - 100 * DAYSECS]);

        $this->assertFalse(enrol_wallet_is_borrow_eligible($user->id));

        $op = new balance_op($user->id);
        $op->credit(5, balance_op::C_ACCOUNT_GIFT, 0, '', false);
        $op->credit(5, balance_op::C_ACCOUNT_GIFT, 0, '', false);

        // Two small gifts, no money paid: eligible today.
        $this->assertTrue(enrol_wallet_is_borrow_eligible($user->id));
    }

    /**
     * Phase 2: the borrow eligibility check fails for the current user (the "$userid ==" typo leaves it null).
     *
     */
    public function test_known_defect_borrow_eligibility_without_user_id_crashes(): void {
        $this->resetAfterTest();

        $config = config::make();
        $config->borrowenable = 1;
        $config->borrowtrans = 1;
        $config->borrowperiod = 30 * DAYSECS;
        $user = $this->getDataGenerator()->create_user(['firstaccess' => time() - 100 * DAYSECS]);
        $this->setUser($user);

        $this->expectException(\TypeError::class);
        enrol_wallet_is_borrow_eligible();
    }

    /**
     * Phase 4: the repurchase tier is guessed from timestamps, so a later edit of the row bumps it with no purchase.
     *
     */
    public function test_known_defect_repurchase_tier_changes_without_a_purchase(): void {
        global $DB;
        $this->resetAfterTest();

        $now = time();
        $record = $this->create_wallet_instance(120);
        $user = $this->getDataGenerator()->create_user();

        $row = (object)[
            'enrolid'      => $record->id,
            'userid'       => $user->id,
            'modifierid'   => $user->id,
            'timestart'    => $now - 400000,
            'timecreated'  => $now - 400000,
            'timeend'      => $now - 100000,
            'timemodified' => $now - 400000,
            'status'       => 0,
        ];
        $row->id = $DB->insert_record('user_enrolments', $row);

        $config = config::make();
        $config->repurchase = 1;
        $config->repurchase_firstdis = 25;
        $config->repurchase_seconddis = 50;

        $entity = new instance($record, $user->id);
        $this->assertSame(25.0, (new repurchase($entity, 120.0))->get_percentage_discount());

        // The user touches the enrolment (no new purchase): the second tier applies.
        $DB->set_field('user_enrolments', 'timemodified', $now, ['id' => $row->id]);
        $this->assertSame(50.0, (new repurchase($entity, 120.0))->get_percentage_discount());
    }
}
