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

namespace enrol_wallet\local\entities;

use enrol_wallet\local\config;
use enrol_wallet\local\coupons\areas\enrol as areaenrol;
use enrol_wallet\local\coupons\coupons;
use enrol_wallet\local\coupons\generator;
use enrol_wallet\local\coupons\types\base as type_base;
use enrol_wallet\local\coupons\types\category;
use enrol_wallet\local\coupons\types\enrol;
use enrol_wallet\local\coupons\types\fixed;
use enrol_wallet\local\coupons\types\fixeddis;
use enrol_wallet\local\coupons\types\percent;
use enrol_wallet\local\utils\timedate;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/enrol/wallet/lib.php');

use enrol_wallet_plugin;

/**
 * Tests for Wallet enrolment.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2024 2024, Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversDefaultClass \enrol_wallet\local\entities\instance
 */
final class instance_test extends \advanced_testcase {
    /**
     * Testing get cost after discount.
     *
     * @covers ::get_cost_after_discount
     */
    public function test_get_cost_after_discount(): void {
        global $DB;
        self::resetAfterTest(true);

        $walletplugin = new enrol_wallet_plugin();
        // Check that cost after discount return the original cost.
        $user1 = $this->getDataGenerator()->create_user();
        $course1 = $this->getDataGenerator()->create_course();

        $instance1 = $DB->get_record('enrol', ['courseid' => $course1->id, 'enrol' => 'wallet'], '*', MUST_EXIST);
        $instance1->customint6 = 1;
        $instance1->cost = 200;
        $DB->update_record('enrol', $instance1);
        $walletplugin->update_status($instance1, ENROL_INSTANCE_ENABLED);

        $costafter = $walletplugin->get_cost_after_discount($user1->id, $instance1);
        $this->assertEquals($costafter, $instance1->cost);
        // Check the discounts according to user profile field.
        // Create a custom profile field.
        $fielddata = (object)[
            'name'      => 'discount',
            'shortname' => 'discount',
            'datatype'  => 'text',
        ];
        $fieldid = $DB->insert_record('user_info_field', $fielddata, true);

        $config = config::make();
        $config->discount_field = $fieldid;
        $op = new balance_op($user1->id);
        $op->credit(150);
        $userfielddata = (object)[
            'userid'  => $user1->id,
            'fieldid' => $fieldid,
            'data'    => 'free',
        ];
        $userdataid = $DB->insert_record('user_info_data', $userfielddata);
        $costafter = $walletplugin->get_cost_after_discount($user1->id, $instance1, true);
        $this->assertEquals(0, $costafter);

        $dataupdate = (object)[
            'id'   => $userdataid,
            'data' => '20% discount',
        ];
        $DB->update_record('user_info_data', $dataupdate);
        $costafter = $walletplugin->get_cost_after_discount($user1->id, $instance1, true);
        $this->assertEquals(200 * 80 / 100, $costafter);

        // Check coupon discounts.
        $user2 = $this->getDataGenerator()->create_user();
        $op = new balance_op($user2->id);
        $op->credit(150);

        // Create percent discount coupon.
        type_base::enable_all_types();
        generator::create_coupon_record(code: 'test1', type: 'percent', value: 50, maxusage: 1);
        generator::create_coupon_record(
            code: 'test2',
            type: fixeddis::get_type(),
            value: 50,
            maxusage: 1
        );
        generator::create_coupon_record(
            code: 'test3',
            type: fixeddis::get_type(),
            value: 150,
            maxusage: 1
        );
        generator::create_coupon_record(
            code: 'test4',
            type: fixeddis::get_type(),
            value: 200,
            maxusage: 1
        );
        generator::create_coupon_record(
            code: 'test5',
            type: fixeddis::get_type(),
            value: 250,
            maxusage: 1
        );

        coupons::set_session_coupon('test1');
        $this->assertEquals('test1', coupons::check_discount_coupon());
        $costafter = $walletplugin->get_cost_after_discount($user2->id, $instance1, true);
        $this->assertEquals(100, $costafter);

        $coupons = new coupons('test2', $user2->id);
        $coupons->apply_coupon(areaenrol::AREA, $instance1->id);
        $this->assertEquals('test2', coupons::check_discount_coupon());
        $costafter = $walletplugin->get_cost_after_discount($user2->id, $instance1, true);
        $this->assertEquals(150, $costafter);

        $coupons = new coupons('test3', $user2->id);
        $coupons->apply_coupon(areaenrol::AREA, $instance1->id);
        $this->assertEquals('test3', coupons::check_discount_coupon());
        $costafter = $walletplugin->get_cost_after_discount($user2->id, $instance1, true);
        $this->assertEquals(50, $costafter);

        $coupons = new coupons('test4', $user2->id);
        $coupons->apply_coupon(areaenrol::AREA, $instance1->id);
        $this->assertEquals('test4', coupons::check_discount_coupon());
        $costafter = $walletplugin->get_cost_after_discount($user2->id, $instance1, true);
        $this->assertEquals(0, $costafter);

        $coupons = new coupons('test5', $user2->id);
        $coupons->apply_coupon(areaenrol::AREA, $instance1->id);
        $this->assertEquals('test5', coupons::check_discount_coupon());
        $costafter = $walletplugin->get_cost_after_discount($user2->id, $instance1, true);
        $this->assertEquals(0, $costafter);

        $config->coupons = percent::TYPE;
        coupons::set_session_coupon('test1');
        $costafter = $walletplugin->get_cost_after_discount($user2->id, $instance1, true);
        $this->assertEquals(100, $costafter);

        coupons::set_session_coupon('test2');
        $costafter = $walletplugin->get_cost_after_discount($user2->id, $instance1, true);
        $this->assertEquals(200, $costafter);

        $config->coupons = fixeddis::TYPE;
        coupons::set_session_coupon('test1');
        $costafter = $walletplugin->get_cost_after_discount($user2->id, $instance1, true);
        $this->assertEquals(200, $costafter);

        coupons::set_session_coupon('test2');
        $costafter = $walletplugin->get_cost_after_discount($user2->id, $instance1, true);
        $this->assertEquals(150, $costafter);

        $config->coupons = fixed::TYPE . ',' . enrol::TYPE;
        $costafter = $walletplugin->get_cost_after_discount($user2->id, $instance1, true);
        $this->assertEquals(200, $costafter);

        $config->coupons = '';
        $costafter = $walletplugin->get_cost_after_discount($user2->id, $instance1, true);
        $this->assertEquals(200, $costafter);
        coupons::unset_session_coupon();

        // Create a fixed & category coupons and check that there is no discount.
        type_base::enable_all_types();
        generator::create_coupon_record(code: 'test6', type: 'fixed', value: 50, maxusage: 1);
        generator::create_coupon_record(code: 'test7', type: 'category', value: 50, category: $course1->category, maxusage: 1);

        coupons::set_session_coupon('test6');
        $costafter = $walletplugin->get_cost_after_discount($user2->id, $instance1, true);
        $this->assertEquals(200, $costafter);

        coupons::set_session_coupon('test7');
        $costafter = $walletplugin->get_cost_after_discount($user2->id, $instance1, true);
        $this->assertEquals(200, $costafter);
        coupons::unset_session_coupon();
    }

    /**
     * Testing has_discount and get_rounded_discount for no-cost instances (null discount path).
     * @covers ::has_discount
     * @covers ::get_rounded_discount
     */
    public function test_has_discount_no_cost(): void {
        global $DB;
        self::resetAfterTest(true);

        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();

        $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'wallet'], '*', MUST_EXIST);
        $instance->cost = -1; // Invalid cost should set nocost and return null.
        $DB->update_record('enrol', $instance);

        $inst = new instance($instance, $user->id);
        $this->assertFalse($inst->has_discount());
        $this->assertSame(0, $inst->get_rounded_discount());
    }

    /**
     * A course with two wallet instances, 100 and 70, both open to a user with enough balance.
     * @return array [user, course, the instance of 100, the instance of 70]
     */
    private function create_two_instances_course(): array {
        global $DB;
        $wallet = enrol_wallet_plugin::get_plugin();
        $user = $this->getDataGenerator()->create_user();
        (new balance_op($user->id))->credit(500);
        $course = $this->getDataGenerator()->create_course();

        $first = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'wallet'], '*', MUST_EXIST);
        $first->cost = 100;
        $first->customint6 = 1;
        $DB->update_record('enrol', $first);
        $wallet->update_status($first, ENROL_INSTANCE_ENABLED);
        $secondid = $wallet->add_instance($course, ['cost' => 70, 'customint6' => 1, 'status' => ENROL_INSTANCE_ENABLED]);

        $this->setUser($user);
        return [$user, $course, $DB->get_record('enrol', ['id' => $first->id]), $DB->get_record('enrol', ['id' => $secondid])];
    }

    /**
     * The cheaper of two instances open to the user is a discount, in percent of the dearer one.
     * @covers ::has_discount
     * @covers ::get_rounded_discount
     * @covers ::get_the_cheapest_instance_id
     */
    public function test_discount_between_instances(): void {
        $this->resetAfterTest();
        [$user, , $first, $second] = $this->create_two_instances_course();

        $dear = new instance($first, $user->id);
        $cheap = new instance($second, $user->id);
        $this->assertFalse($dear->has_discount());
        $this->assertSame(0, $dear->get_rounded_discount());
        $this->assertTrue($cheap->has_discount());
        $this->assertSame(30, $cheap->get_rounded_discount(), '30 off 100, not 30 off 70.');
        $this->assertEquals($second->id, $dear->get_the_cheapest_instance_id());
    }

    /**
     * The enrolment is checked per instance: once enrolled in one, it leaves the list, the others stay open.
     * @covers ::has_discount
     * @covers ::get_rounded_discount
     * @covers ::get_the_cheapest_instance_id
     */
    public function test_discount_when_enrolled_already(): void {
        $this->resetAfterTest();
        [$user, , $first, $second] = $this->create_two_instances_course();
        $this->assertTrue(enrol_wallet_plugin::get_plugin()->enrol_self($second, $user));

        $cheap = new instance($second, $user->id);
        $this->assertSame([(int)$first->id => 100.0], $cheap->get_all_costs());
        $this->assertTrue($cheap->has_discount(), 'Still cheaper than the open instance.');
        $this->assertSame(30, $cheap->get_rounded_discount());
        $this->assertEquals($first->id, $cheap->get_the_cheapest_instance_id());

        // Enrolled in both: nothing is open, no failure and no discount.
        $this->assertTrue(enrol_wallet_plugin::get_plugin()->enrol_self($first, $user));
        $dear = new instance($first, $user->id);
        $this->assertSame([], $dear->get_all_costs());
        $this->assertFalse($dear->has_discount());
        $this->assertSame(0, $dear->get_rounded_discount());
        $this->assertNull($dear->get_the_cheapest_instance_id());
    }

    /**
     * A free course has no discount.
     * @covers ::has_discount
     * @covers ::get_rounded_discount
     */
    public function test_free_course_has_no_discount(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'wallet'], '*', MUST_EXIST);
        $instance->cost = 0;
        $instance->customint6 = 1;
        $DB->update_record('enrol', $instance);
        $this->setUser($user);

        $free = new instance($instance, $user->id);
        $this->assertFalse($free->has_discount());
        $this->assertSame(0, $free->get_rounded_discount());
    }

    /**
     * Testing discounts after first and second repurchase.
     * @covers ::get_cost_after_discount
     */
    public function test_repurchase_discount_and_function(): void {
        global $DB;
        $this->resetAfterTest();
        $wallet = enrol_wallet_plugin::get_plugin();
        $config = config::make();
        // Now lets check the discount for repurchace.
        $course2 = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course2->id);

        $instance = $DB->get_record('enrol', ['courseid' => $course2->id, 'enrol' => 'wallet'], '*', MUST_EXIST);
        $instance->customint6 = 1;
        $instance->cost = 100;
        $instance->enrolperiod = DAYSECS;
        $DB->update_record('enrol', $instance);
        $wallet->update_status($instance, ENROL_INSTANCE_ENABLED);

        $user = $this->getDataGenerator()->create_user();
        $op = new balance_op($user->id);
        $op->credit(450);

        $wallet->enrol_self($instance, $user);
        $record = $DB->get_record('user_enrolments', ['enrolid' => $instance->id, 'userid' => $user->id]);
        $record->timemodified = timedate::time() - 10 * DAYSECS;
        $record->timecreated = timedate::time() - 10 * DAYSECS;
        $DB->update_record('user_enrolments', $record);

        $op = new balance_op($user->id);
        $this->assertTrue(is_enrolled($context, $user));
        $this->assertEquals(350, $op->get_total_balance());

        $now = timedate::time();
        // The enrolment expired.
        $wallet->update_user_enrol($instance, $user->id, ENROL_USER_ACTIVE, $now - 5 * DAYSECS, $now - 3 * DAYSECS);
        $DB->update_record('user_enrolments', (object)['id' => $record->id, 'timemodified' => $now - 5 * DAYSECS]);

        $this->assertFalse(is_enrolled($context, $user, '', true));
        // Check the cost again.
        $inst = new instance($instance, $user->id);
        $this->setUser($user);
        $this->assertNotTrue($wallet->can_self_enrol($instance));
        $this->assertEquals(100, $inst->get_cost_after_discount());

        // Enable the repurchase.
        $config->repurchase = 1;
        $wallet = new enrol_wallet_plugin();
        $this->assertTrue($wallet->can_self_enrol($instance));
        $this->assertEquals(100, $inst->get_cost_after_discount());

        // Set first discount.
        $config->repurchase_firstdis = 40;
        $inst->mark_as_dirty();
        $this->assertTrue($wallet->can_self_enrol($instance));
        $this->assertEquals(60, $inst->get_cost_after_discount());

        // Make sure it is not affected by second discount option.
        $config->repurchase_seconddis = 60;
        $wallet = new enrol_wallet_plugin();

        $this->assertEquals(60, $inst->get_cost_after_discount());
        $op = new balance_op($user->id);
        $this->assertTrue(is_enrolled($context, $user));
        $this->assertEquals(350, $op->get_total_balance());
        // Enrol the user.
        $wallet->enrol_self($instance, $user);
        $this->assertTrue(is_enrolled($context, $user, '', true));
        $balance = balance::create_from_instance($instance, $user->id);
        $this->assertEquals(290, $balance->get_valid_balance());

        $now = timedate::time();
        // Expire the user enrolment.
        $wallet->update_user_enrol($instance, $user->id, ENROL_USER_ACTIVE, $now - 2 * DAYSECS, $now - 2 * HOURSECS);
        $record = $DB->get_record('user_enrolments', ['enrolid' => $instance->id, 'userid' => $user->id]);
        $DB->update_record('user_enrolments', (object)['id' => $record->id, 'timemodified' => $now - 2 * DAYSECS]);

        $this->assertFalse(is_enrolled($context, $user, '', true));
        $inst->mark_as_dirty();
        $this->assertEquals(40, $inst->get_cost_after_discount());
    }
}
