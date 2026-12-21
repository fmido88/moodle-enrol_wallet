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

namespace enrol_wallet\local\coupons;

use context_course;
use enrol_wallet\local\config;
use enrol_wallet\local\coupons\areas\cm as area_cm;
use enrol_wallet\local\coupons\areas\enrol as area_enrol;
use enrol_wallet\local\coupons\areas\section as area_section;
use enrol_wallet\local\coupons\areas\topup as area_topup;
use enrol_wallet\local\coupons\types\base as type_base;
use enrol_wallet\local\coupons\types\category;
use enrol_wallet\local\coupons\types\enrol;
use enrol_wallet\local\coupons\types\fixed;
use enrol_wallet\local\coupons\types\fixeddis;
use enrol_wallet\local\coupons\types\percent;
use enrol_wallet\local\entities\instance;
use enrol_wallet\local\utils\timedate;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;
use enrol_wallet_plugin;

/**
 * Tests for coupons operations.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2024 2024, Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversDefaultClass \enrol_wallet\local\coupons\coupons
 * @covers     \enrol_wallet\local\coupons\coupons
 */
final class coupons_test extends \advanced_testcase {
    /**
     * Category 1.
     * @var object
     */
    private $cat1;

    /**
     * Category 2.
     * @var object
     */
    private $cat2;

    /**
     * Category 3.
     * @var object
     */
    private $cat3;

    /**
     * Category 4.
     * @var object
     */
    private $cat4;

    /**
     * Course 1.
     * @var \stdClass
     */
    private $c1;

    /**
     * Course 1.
     * @var \stdClass
     */
    private $c2;

    /**
     * Course 2.
     * @var \stdClass
     */
    private $c3;

    /**
     * Course 4.
     * @var \stdClass
     */
    private $c4;

    /**
     * Course 5.
     * @var \stdClass
     */
    private $c5;

    /**
     * Course 6.
     * @var \stdClass
     */
    private $c6;

    /**
     * Course 7.
     * @var \stdClass
     */
    private $c7;

    /**
     * User 1.
     * @var \stdClass
     */
    private $u1;

    /**
     * User 2.
     * @var \stdClass
     */
    private $u2;

    /**
     * User 3.
     * @var \stdClass
     */
    private $u3;

    /**
     * User 4.
     * @var \stdClass
     */
    private $u4;

    /**
     * User 4.
     * @var \stdClass
     */
    private $u5;

    /**
     * User 6.
     * @var \stdClass
     */
    private $u6;

    /**
     * Enrol wallet instance 1.
     * @var \stdClass
     */
    private $inst1;

    /**
     * Enrol wallet instance 2.
     * @var \stdClass
     */
    private $inst2;

    /**
     * Enrol wallet instance 3.
     * @var \stdClass
     */
    private $inst3;

    /**
     * Enrol wallet instance 4.
     * @var \stdClass
     */
    private $inst4;

    /**
     * Enrol wallet instance 5.
     * @var \stdClass
     */
    private $inst5;

    /**
     * Enrol wallet instance 6.
     * @var \stdClass
     */
    private $inst6;

    /**
     * Enrol wallet instance 7.
     * @var \stdClass
     */
    private $inst7;

    /**
     * Course section 1.
     * @var \stdClass
     */
    private $sec1;

    /**
     * Course section 2.
     * @var \stdClass
     */
    private $sec2;

    /**
     * Course section 3.
     * @var \stdClass
     */
    private $sec3;

    /**
     * Course module 1.
     * @var \stdClass
     */
    private $cm1;

    /**
     * Course module 2.
     * @var \stdClass
     */
    private $cm2;

    /**
     * Course module 3.
     * @var \stdClass
     */
    private $cm3;

    /**
     * Course module 4.
     * @var \stdClass
     */
    private $cm4;

    /**
     * Course module 5.
     * @var \stdClass
     */
    private $cm5;

    /**
     * Data Generator.
     * @var \testing_data_generator
     */
    private $gen;

    /**
     * Plugin.
     * @var enrol_wallet_plugin
     */
    private $wallet;

    /**
     * Test if a certain type of coupons are enabled.
     * @covers ::is_enabled_type
     */
    public function test_is_enabled_type(): void {
        $this->setUser($this->u2);
        $coupons = new coupons('fixed1');
        $this->assertFalse($coupons->is_enabled_type(), config::get('coupons'));

        $this->set_config(percent::TYPE);
        $coupons = new coupons('fixed1');
        $this->assertFalse($coupons->is_enabled_type());

        $this->set_config(type_base::NOCOUPONS);
        $coupons = new coupons('fixed1');
        $this->assertFalse($coupons->is_enabled_type());

        $this->set_config([percent::TYPE, enrol::TYPE, category::TYPE]);
        $coupons = new coupons('fixed1');
        $this->assertFalse($coupons->is_enabled_type());

        $this->set_config([percent::TYPE, type_base::enable_all_types(false)]);
        $coupons = new coupons('fixed1');
        $this->assertTrue($coupons->is_enabled_type());

        $this->set_config([category::TYPE, percent::TYPE]);
        $coupons = new coupons('fixed1');
        $this->assertFalse($coupons->is_enabled_type());

        $this->set_config(fixed::TYPE);
        $coupons = new coupons('fixed1');
        $this->assertTrue($coupons->is_enabled_type());

        type_base::enable_all_types();
        $coupons = new coupons('fixed1');
        $this->assertTrue($coupons->is_enabled_type());

        $this->set_config([fixed::TYPE, category::TYPE]);
        $coupons = new coupons('fixed1');
        $this->assertTrue($coupons->is_enabled_type());
    }

    /**
     * Test if coupons are enabled in this site.
     * @covers ::is_enabled
     */
    public function test_is_enabled(): void {
        $this->assertFalse(coupons::is_enabled());
        $this->set_config(percent::TYPE);
        $this->assertTrue(coupons::is_enabled());
        $this->set_config(type_base::NOCOUPONS);
        $this->assertFalse(coupons::is_enabled());
        type_base::enable_all_types();
        $this->assertTrue(coupons::is_enabled());
        $this->set_config([fixed::TYPE, category::TYPE]);
        $this->assertTrue(coupons::is_enabled());
        $this->set_config([]);
        $this->assertFalse(coupons::is_enabled());
        $this->set_config(null);
        $this->assertFalse(coupons::is_enabled());
    }

    /**
     * Test validation for fixed coupons.
     * @covers ::validate_coupon
     */
    public function test_validate_fixed_coupon(): void {
        type_base::enable_all_types();
        // Not logged in.
        $coupons = new coupons('fixed1');
        $this->assertNotTrue($coupons->validate_coupon(area_topup::AREA));

        $this->setUser($this->u1);
        // Logged in valid coupon.
        // Valid in any area.
        $coupons = new coupons('fixed1');
        $this->assertTrue($coupons->validate_coupon(area_topup::AREA));
        $coupons = new coupons('fixed1');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));
        $coupons = new coupons('fixed1');
        $this->assertTrue($coupons->validate_coupon(area_cm::AREA, $this->cm1->id));
        $coupons = new coupons('fixed1');
        $this->assertTrue($coupons->validate_coupon(area_section::AREA, $this->sec1->id));

        // Test exceeding max usage.
        $coupons = new coupons('fixed2');
        $this->assertTrue($coupons->validate_coupon(area_topup::AREA));
        $coupons->mark_coupon_used();
        $this->setUser($this->u2);
        $coupons = new coupons('fixed2');
        $this->assertTrue($coupons->validate_coupon(area_topup::AREA));
        $coupons->mark_coupon_used();
        $coupons = new coupons('fixed2');
        $this->assertNotTrue($coupons->validate_coupon(area_topup::AREA));
        $this->setUser($this->u3);
        $coupons = new coupons('fixed2');
        $this->assertNotTrue($coupons->validate_coupon(area_topup::AREA));
        $this->setUser($this->u1);
        $coupons = new coupons('fixed2');
        $this->assertNotTrue($coupons->validate_coupon(area_topup::AREA));

        // Exceeding max usage per user.
        $coupons = new coupons('fixed3');
        $this->assertTrue($coupons->validate_coupon(area_topup::AREA));
        $coupons->mark_coupon_used();
        $coupons = new coupons('fixed3');
        $this->assertTrue($coupons->validate_coupon(area_topup::AREA));
        $coupons->mark_coupon_used();
        $coupons = new coupons('fixed3');
        $this->assertNotTrue($coupons->validate_coupon(area_topup::AREA));

        $this->setUser($this->u2);
        $coupons = new coupons('fixed3');
        $this->assertTrue($coupons->validate_coupon(area_topup::AREA));
        $coupons->mark_coupon_used();
        $coupons = new coupons('fixed3');
        $this->assertTrue($coupons->validate_coupon(area_topup::AREA));
        $coupons->mark_coupon_used();
        $coupons = new coupons('fixed3');
        $this->assertNotTrue($coupons->validate_coupon(area_topup::AREA));

        $this->setUser($this->u3);
        $coupons = new coupons('fixed3');
        $this->assertTrue($coupons->validate_coupon(area_topup::AREA));
        $coupons->mark_coupon_used();
        $coupons = new coupons('fixed3');
        $this->assertNotTrue($coupons->validate_coupon(area_topup::AREA));

        // Not available yet coupon.
        $coupons = new coupons('fixed4');
        $this->assertNotTrue($coupons->validate_coupon(area_topup::AREA));
        // Expired coupon.
        $coupons = new coupons('fixed5');
        $this->assertNotTrue($coupons->validate_coupon(area_topup::AREA));
    }

    /**
     * Test validation for enrol coupons.
     * @covers ::validate_coupon
     */
    public function test_validate_enrol_coupon(): void {
        $this->setUser($this->u1);
        $this->set_config([enrol::TYPE]);
        $coupons = new coupons('enrol1');
        $validation = $coupons->validate_coupon(area_enrol::AREA, $this->inst1->id);
        $this->assertTrue($validation);

        $coupons = new coupons('enrol1');
        $validation = $coupons->validate_coupon(area_enrol::AREA, $this->inst5->id);
        $this->assertNotTrue($validation, $validation);

        $coupons = new coupons('enrol3');
        $validation = $coupons->validate_coupon(area_enrol::AREA, $this->inst5->id);
        $this->assertTrue($validation);

        $coupons = new coupons('enrol1');
        $validation = $coupons->validate_coupon(area_enrol::AREA, $this->inst7->id);
        $this->assertTrue($validation);

        // Invalid areas.
        $coupons = new coupons('enrol1');
        $validation = $coupons->validate_coupon(area_cm::AREA, $this->cm1->id);
        $this->assertNotTrue($validation, $validation);

        $coupons = new coupons('enrol1');
        $validation = $coupons->validate_coupon(area_section::AREA, $this->sec1->id);
        $this->assertNotTrue($validation, $validation);

        $coupons = new coupons('enrol1');
        $validation = $coupons->validate_coupon(area_topup::AREA);
        $this->assertNotTrue($validation, $validation);

        // Invalid record.
        $coupons = new coupons('enrol4');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));

        // Exceeds max usage.
        $coupons = new coupons('enrol5');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));
        $this->assertEquals(0, $coupons->coupon->get_total_use());
        $this->assertEquals(0, $coupons->coupon->get_user_use());
        $coupons->mark_coupon_used();
        $this->assertEquals(1, $coupons->coupon->get_total_use());
        $this->assertEquals(1, $coupons->coupon->get_user_use());
        $coupons = new coupons('enrol5');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));
        $coupons->mark_coupon_used();
        $this->assertEquals(2, $coupons->coupon->get_total_use());
        $this->assertEquals(2, $coupons->coupon->get_user_use());
        $coupons = new coupons('enrol5');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));

        // Exceed max usage per user.
        $coupons = new coupons('enrol6');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));
        $this->assertEquals(0, $coupons->coupon->get_total_use());
        $this->assertEquals(0, $coupons->coupon->get_user_use());
        $coupons->mark_coupon_used();
        $this->assertEquals(1, $coupons->coupon->get_total_use());
        $this->assertEquals(1, $coupons->coupon->get_user_use());
        $coupons = new coupons('enrol6');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst3->id));
        $coupons->mark_coupon_used();
        $this->assertEquals(2, $coupons->coupon->get_total_use());
        $this->assertEquals(2, $coupons->coupon->get_user_use());
        $coupons = new coupons('enrol6');
        $validation = $coupons->validate_coupon(area_enrol::AREA, $this->inst4->id);
        $this->assertNotTrue($validation);
        $coupons = new coupons('enrol6');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));

        $this->setUser($this->u2);

        $coupons = new coupons('enrol6');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));
        $this->assertEquals(2, $coupons->coupon->get_total_use());
        $this->assertEquals(0, $coupons->coupon->get_user_use());
        $coupons->mark_coupon_used();
        $coupons = new coupons('enrol6');
        $this->assertEquals(3, $coupons->coupon->get_total_use());
        $this->assertEquals(1, $coupons->coupon->get_user_use());
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst3->id));
        $coupons->mark_coupon_used();
        $coupons = new coupons('enrol6');
        $this->assertEquals(4, $coupons->coupon->get_total_use());
        $this->assertEquals(2, $coupons->coupon->get_user_use());
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst4->id));
        $coupons = new coupons('enrol6');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));

        $this->setUser($this->u3);

        $coupons = new coupons('enrol6');
        $this->assertEquals(4, $coupons->coupon->get_total_use());
        $this->assertEquals(0, $coupons->coupon->get_user_use());
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));
        $coupons->mark_coupon_used();
        $coupons = new coupons('enrol6');
        $this->assertEquals(5, $coupons->coupon->get_total_use());
        $this->assertEquals(1, $coupons->coupon->get_user_use());
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst3->id));
        $coupons = new coupons('enrol6');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst4->id));
        $coupons = new coupons('enrol6');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));

        // Not available yet.
        $coupons = new coupons('enrol7');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));
        // Expired.
        $coupons = new coupons('enrol8');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));
    }

    /**
     * Validation for discount coupons.
     * @covers ::validate_coupon
     */
    public function test_validate_discount_coupon(): void {
        $this->set_config(percent::TYPE);
        $coupons = new coupons('percent1');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));
        $this->setUser($this->u1);
        $coupons = new coupons('percent1');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));
        $coupons = new coupons('percent1');
        $this->assertTrue($coupons->validate_coupon(area_cm::AREA, $this->cm1->id));
        $coupons = new coupons('percent1');
        $this->assertTrue($coupons->validate_coupon(area_section::AREA, $this->sec1->id));
        $coupons = new coupons('percent1');
        $this->assertNotTrue($coupons->validate_coupon(area_topup::AREA));

        $coupons = new coupons('percent3');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));
        $coupons = new coupons('percent4');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));

        // Expired.
        $coupons = new coupons('percent5');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));
        $this->assertEquals(0, $coupons->coupon->get_total_use());
        $this->assertEquals(0, $coupons->coupon->get_user_use());
        $coupons->mark_coupon_used();
        $this->assertEquals(1, $coupons->coupon->get_total_use());
        $this->assertEquals(1, $coupons->coupon->get_user_use());
        $coupons = new coupons('percent5');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));
        $coupons->mark_coupon_used();
        $this->assertEquals(2, $coupons->coupon->get_total_use());
        $this->assertEquals(2, $coupons->coupon->get_user_use());
        $coupons = new coupons('percent5');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));

        // Exceed max usage per user.
        $coupons = new coupons('percent6');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));
        $this->assertEquals(0, $coupons->coupon->get_total_use());
        $this->assertEquals(0, $coupons->coupon->get_user_use());
        $coupons->mark_coupon_used();
        $this->assertEquals(1, $coupons->coupon->get_total_use());
        $this->assertEquals(1, $coupons->coupon->get_user_use());
        $coupons = new coupons('percent6');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst3->id));
        $coupons->mark_coupon_used();
        $this->assertEquals(2, $coupons->coupon->get_total_use());
        $this->assertEquals(2, $coupons->coupon->get_user_use());
        $coupons = new coupons('percent6');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst4->id));
        $coupons = new coupons('percent6');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));

        $this->setUser($this->u2);

        $balanceop = new balance_op($this->u2->id);
        $balanceop->credit(100);

        $coupons = new coupons('percent6'); // 50% .
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));
        $this->assertEquals(2, $coupons->coupon->get_total_use());
        $this->assertEquals(0, $coupons->coupon->get_user_use());

        // Check if discount coupons marked as used when the user get enrolled.
        $coupons->apply_coupon(area_enrol::AREA, $this->inst2->id);
        $wallet = new enrol_wallet_plugin();
        $instance = new instance($this->inst2);
        $this->assertEquals(10, $instance->get_cost_after_discount());

        $wallet->enrol_self($this->inst2, $this->u2);
        $balance = new balance();
        $this->assertEquals(90, $balance->get_total_balance());

        $coupons = new coupons('percent6');
        $this->assertEquals(3, $coupons->coupon->get_total_use());
        $this->assertEquals(1, $coupons->coupon->get_user_use());
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst3->id));
        $this->assertTrue(is_enrolled(context_course::instance($this->inst2->courseid)));

        $coupons->mark_coupon_used();
        $coupons = new coupons('percent6');
        $this->assertEquals(4, $coupons->coupon->get_total_use());
        $this->assertEquals(2, $coupons->coupon->get_user_use());
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst4->id));
        $coupons = new coupons('percent6');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));

        $this->setUser($this->u3);

        $coupons = new coupons('percent6');
        $this->assertEquals(4, $coupons->coupon->get_total_use());
        $this->assertEquals(0, $coupons->coupon->get_user_use());
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));
        $coupons->mark_coupon_used();
        $coupons = new coupons('percent6');
        $this->assertEquals(5, $coupons->coupon->get_total_use());
        $this->assertEquals(1, $coupons->coupon->get_user_use());
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst3->id));
        $coupons = new coupons('percent6');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst4->id));
        $coupons = new coupons('percent6');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));

        // No available yet coupon.
        $coupons = new coupons('percent7');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));

        // Expired coupon.
        $coupons = new coupons('percent8');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));

        // Restricted by a category.
        $coupons = new coupons('percent9');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));

        $coupons = new coupons('percent9');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst4->id));
    }

    /**
     * Validation for fixed discount coupons.
     * @covers ::validate_coupon
     */
    public function test_validate_fixed_discount_coupon(): void {
        $this->set_config(fixeddis::TYPE);
        $coupons = new coupons('fixeddiscount1');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));
        $this->setUser($this->u1);
        $coupons = new coupons('fixeddiscount1');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));
        $coupons = new coupons('fixeddiscount1');
        $this->assertTrue($coupons->validate_coupon(area_cm::AREA, $this->cm1->id));
        $coupons = new coupons('fixeddiscount1');
        $this->assertTrue($coupons->validate_coupon(area_section::AREA, $this->sec1->id));
        $coupons = new coupons('fixeddiscount1');
        $this->assertNotTrue($coupons->validate_coupon(area_topup::AREA));

        $coupons = new coupons('fixeddiscount2');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));
        $coupons->mark_coupon_used();
        $this->setUser($this->u2);
        $coupons = new coupons('fixeddiscount2');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));
        $coupons->mark_coupon_used();
        $coupons = new coupons('fixeddiscount2');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));

        $coupons = new coupons('fixeddiscount3');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));
        $coupons->mark_coupon_used();

        $coupons = new coupons('fixeddiscount3');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));
        $coupons->mark_coupon_used();

        $coupons = new coupons('fixeddiscount3');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst3->id));
        $coupons = new coupons('fixeddiscount3');
        $this->assertNotTrue($coupons->validate_coupon(area_cm::AREA, $this->cm1->id));

        $this->setUser($this->u1);
        $coupons = new coupons('fixeddiscount3');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));
        $coupons->mark_coupon_used();

        $coupons = new coupons('fixeddiscount3');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));
        $coupons->mark_coupon_used();

        $coupons = new coupons('fixeddiscount3');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst3->id));
        $coupons = new coupons('fixeddiscount3');
        $this->assertNotTrue($coupons->validate_coupon(area_cm::AREA, $this->cm1->id));

        $this->setUser($this->u3);
        $coupons = new coupons('fixeddiscount3');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));
        $coupons->mark_coupon_used();

        $coupons = new coupons('fixeddiscount3');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst2->id));
        $this->assertEquals(5, $coupons->coupon->get_total_use());
        $this->assertEquals(1, $coupons->coupon->get_user_use());

        $coupons = new coupons('fixeddiscount4');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst3->id));

        $this->setUser($this->u5);
        $coupons = new coupons('fixeddiscount5');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst3->id));
        $this->assertNotTrue($coupons->validate_coupon(area_cm::AREA, $this->cm3->id));

        $coupons = new coupons('fixeddiscount6');
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst1->id));
        $this->assertNotTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst4->id));
        $this->assertEquals(get_course($this->inst7->courseid)->category, $this->cat4->id);
        $coupons = new coupons('fixeddiscount6');
        $this->assertTrue($coupons->validate_coupon(area_enrol::AREA, $this->inst7->id));
    }

    /**
     * Validate category coupons.
     * @covers ::validate_coupons
     */
    public function test_validate_category_coupon(): void {
        $this->set_config(category::TYPE);
        // Not logged in.
        $coupons = new coupons('category1');
        $validation = $coupons->validate_coupon(area_enrol::AREA, $this->inst1->id);
        $this->assertNotTrue($validation);

        // Logged in used in the same category (valid).
        $this->setUser($this->u1->id);
        $coupons = new coupons('category1');
        $validation = $coupons->validate_coupon(area_enrol::AREA, $this->inst1->id);
        $this->assertTrue($validation);

        // Used in a child category (valid).
        $coupons = new coupons('category1');
        $validation = $coupons->validate_coupon(area_enrol::AREA, $this->inst7->id);
        $this->assertTrue($validation);

        // Used in parent category (not valid).
        $coupons = new coupons('category2');
        $validation = $coupons->validate_coupon(area_enrol::AREA, $this->inst1->id);
        $this->assertNotTrue($validation);

        // Used in the same category (valid).
        $coupons = new coupons('category2');
        $validation = $coupons->validate_coupon(area_enrol::AREA, $this->inst7->id);
        $this->assertTrue($validation);

        // Valid for other areas.
        $coupons = new coupons('category1');
        $validation = $coupons->validate_coupon(area_topup::AREA);
        $this->assertTrue($validation);

        $coupons = new coupons('category1');
        $validation = $coupons->validate_coupon(area_section::AREA, $this->sec1->id);
        $this->assertTrue($validation);

        $coupons = new coupons('category1');
        $validation = $coupons->validate_coupon(area_cm::AREA, $this->cm1->id);
        $this->assertTrue($validation);

        // Different category sections and cms.
        $coupons = new coupons('category1');
        $validation = $coupons->validate_coupon(area_section::AREA, $this->sec3->id);
        $this->assertNotTrue($validation);

        $coupons = new coupons('category1');
        $validation = $coupons->validate_coupon(area_cm::AREA, $this->cm3->id);
        $this->assertNotTrue($validation);

        // Invalid record.
        $coupons = new coupons('category3');
        $validation = $coupons->validate_coupon(area_enrol::AREA, $this->inst7->id);
        $this->assertNotTrue($validation);

        config::make()->catbalance = 0;

        $coupons = new coupons('category1');
        $validation = $coupons->validate_coupon(area_topup::AREA);
        $this->assertNotTrue($validation);

        $coupons = new coupons('category2');
        $validation = $coupons->validate_coupon(area_enrol::AREA, $this->inst7->id);
        $this->assertTrue($validation);
    }

    /**
     * Test applying fixed coupon.
     * @covers ::apply_coupon
     */
    public function test_apply_fixed_coupon(): void {
        $this->set_config(fixed::TYPE);
        $coupons = new coupons('fixed1', $this->u1->id);
        $coupons->apply_coupon();
        $coupons = new coupons('fixed1', $this->u1->id);
        $this->assertEquals(1, $coupons->coupon->get_total_use());
        $balance = new balance($this->u1->id);
        $this->assertEquals(50, $balance->get_main_balance());
        $this->assertEquals(50, $balance->get_main_nonrefundable());

        $this->setUser($this->u2);
        $coupons = new coupons('fixed1');
        $coupons->apply_coupon();
        $this->assertEquals(2, $coupons->coupon->get_total_use());
        $this->assertEquals(1, $coupons->coupon->get_user_use());
        $coupons = new coupons('fixed1', $this->u1->id);
        $this->assertEquals(2, $coupons->coupon->get_total_use());
        $this->assertEquals(1, $coupons->coupon->get_user_use());

        $balance = new balance();
        $this->assertEquals(50, $balance->get_main_balance());
        $this->assertEquals(50, $balance->get_main_nonrefundable());
        $balance = new balance($this->u2->id);
        $this->assertEquals(50, $balance->get_main_balance());
        $this->assertEquals(50, $balance->get_main_nonrefundable());

        // Lets try to apply a non valid coupon.
        $this->setUser($this->u3);
        $coupons = new coupons('fixed4');
        $coupons->apply_coupon();
        $balance = new balance();
        $this->assertEquals(0, $balance->get_total_balance());

        // Enrol area, sufficient value, credit then enrol.
        $this->setUser($this->u4);
        $coupons = new coupons('fixed1');
        $coupons->apply_coupon(area_enrol::AREA, $this->inst1->id);
        $balance = balance::create_from_instance($this->inst1);

        $this->assertTrue(is_enrolled(\context_course::instance($this->c1->id), $this->u4));
        $this->assertEquals(40, $balance->get_valid_balance());
        $this->assertEquals(40, $balance->get_valid_nonrefundable());
        $this->assertEquals(40, $balance->get_main_balance());

        // Enrol area, Insufficient value, credit only.
        $this->setUser($this->u5);
        $coupons = new coupons('fixed1');
        $coupons->apply_coupon(area_enrol::AREA, $this->inst7->id);
        $balance = balance::create_from_instance($this->inst7->id);
        $this->assertEquals(50, $balance->get_valid_balance());
        $this->assertEquals(50, $balance->get_valid_nonrefundable());
        $this->assertEquals(50, $balance->get_main_balance());
        $this->assertFalse(is_enrolled(\context_course::instance($this->c7->id), $this->u5));

        // User with partial credit.
        $this->setUser($this->u6);
        $coupons = new coupons('fixed1');
        $op = new balance_op($this->u6->id);
        $op->credit(40);
        $coupons->apply_coupon(area_enrol::AREA, $this->inst6->id);
        $balance = balance::create_from_instance($this->inst6->id);
        $this->assertEquals(30, $balance->get_valid_balance());
        $this->assertEquals(30, $balance->get_valid_nonrefundable());
        $this->assertEquals(30, $balance->get_main_balance());
        $this->assertTrue(is_enrolled(\context_course::instance($this->c6->id), $this->u6));
    }

    /**
     * Test applying category coupon.
     * @covers ::apply_coupon
     */
    public function test_apply_category_coupon(): void {
        $this->set_config(category::TYPE);

        $this->setUser($this->u1);
        $coupons = new coupons('category1');
        $coupons->apply_coupon(area_topup::AREA);

        $balance = new balance($this->u1->id, $this->cat1->id);
        $this->assertEquals(0, $balance->get_main_balance());
        $this->assertEquals(100, $balance->get_valid_balance());
        $this->assertEquals(100, $balance->get_valid_nonrefundable());
        $balance = new balance($this->u1->id, $this->cat2->id);
        $this->assertEquals(100, $balance->get_total_balance());
        $this->assertEquals(0, $balance->get_main_balance());
        $this->assertEquals(0, $balance->get_valid_balance());

        $this->setUser($this->u2);
        $coupons = new coupons('category1');
        $coupons->apply_coupon(area_enrol::AREA, $this->inst1->id);
        $balance = new balance($this->u2->id, $this->cat1->id);
        $this->assertTrue(is_enrolled(context_course::instance($this->c1->id), $this->u2));
        $this->assertEquals(0, $balance->get_main_balance());
        $this->assertEquals(90, $balance->get_total_balance());
        $this->assertEquals(90, $balance->get_valid_balance());
        $this->assertEquals(90, $balance->get_valid_nonrefundable());

        $this->setUser($this->u3);
        $coupons = new coupons('category1');
        $coupons->apply_coupon(area_enrol::AREA, $this->inst4->id);
        $this->assertFalse(is_enrolled(context_course::instance($this->c4->id), $this->u3));
        $balance = new balance($this->u3->id, $this->cat1->id);
        $this->assertEquals(0, $balance->get_total_balance());
        $this->assertEquals(0, $balance->get_main_balance());
        $this->assertEquals(0, $balance->get_valid_balance());
    }

    /**
     * The credit of a category coupon belongs to the category of the coupon, not to the child category of the course.
     * A balance of category A is spendable in A and all its children, a balance of the child only in the child.
     * Reported by the plugin owner: the credit was recorded for the child category.
     */
    public function test_category_coupon_credit_goes_to_the_coupon_category_from_a_child_course(): void {
        global $DB;
        $this->set_config(category::TYPE);
        $this->setUser($this->u4);

        // The course 7 is in category 4, which is a child of category 1 (the category of the coupon).
        $coupons = new coupons('category1');
        $coupons->apply_coupon(area_enrol::AREA, $this->inst7->id);

        $this->assertTrue(is_enrolled(context_course::instance($this->c7->id), $this->u4));

        $sql = "SELECT COALESCE(SUM(nonrefundable), 0) FROM {enrol_wallet_balance} WHERE userid = :u AND catid = :c";
        $this->assertEquals(30, $DB->get_field_sql($sql, ['u' => $this->u4->id, 'c' => $this->cat1->id]));
        $this->assertEquals(0, $DB->get_field_sql($sql, ['u' => $this->u4->id, 'c' => $this->cat4->id]));
    }

    /**
     * The same for the activity area, which also must build the balance from the activity, not from an enrol instance id.
     */
    public function test_category_coupon_credit_goes_to_the_coupon_category_in_the_cm_area(): void {
        global $DB;
        $this->set_config(category::TYPE);
        $this->setUser($this->u5);

        $coupons = new coupons('category1');
        $coupons->apply_coupon(area_cm::AREA, $this->cm1->id);

        $sql = "SELECT COALESCE(SUM(nonrefundable), 0) FROM {enrol_wallet_balance} WHERE userid = :u AND catid = :c";
        $this->assertEquals(100, $DB->get_field_sql($sql, ['u' => $this->u5->id, 'c' => $this->cat1->id]));
    }

    /**
     * A fixed coupon credits the MAIN balance even when the page is a course page.
     * The balance constructor falls back to the global $COURSE category, which must not leak into this.
     */
    public function test_fixed_coupon_credits_the_main_balance_on_a_course_page(): void {
        global $DB, $COURSE;
        type_base::enable_all_types();
        $this->setUser($this->u6);
        $COURSE = get_course($this->c1->id);

        $coupons = new coupons('fixed1');
        $coupons->apply_coupon(area_enrol::AREA, $this->inst1->id);

        $this->assertEquals(0, $DB->count_records_select('enrol_wallet_balance', 'userid = ? AND catid <> 0', [$this->u6->id]));
    }

    /**
     * Test applying enrol coupons.
     * @covers ::apply_coupon
     */
    public function test_apply_enrol_coupon(): void {
        $this->set_config(enrol::TYPE);
        $this->setUser($this->u1);
        $coupons = new coupons('enrol1');
        $coupons->apply_coupon(area_enrol::AREA, $this->inst1->id);
        $this->assertTrue(is_enrolled(context_course::instance($this->c1->id), $this->u1));
        $this->assertFalse(is_enrolled(context_course::instance($this->c7->id), $this->u1));
        $balance = new balance($this->u1->id);
        $this->assertEquals(0, $balance->get_total_balance());

        $this->setUser($this->u2);
        $coupons = new coupons('enrol1');
        $coupons->apply_coupon(area_enrol::AREA, $this->inst7->id);
        $this->assertTrue(is_enrolled(context_course::instance($this->c7->id), $this->u2));
        $this->assertFalse(is_enrolled(context_course::instance($this->c1->id), $this->u2));
        $balance = new balance($this->u1->id);
        $this->assertEquals(0, $balance->get_total_balance());

        $this->setUser($this->u3);
        $coupons = new coupons('enrol1');
        $coupons->apply_coupon(area_enrol::AREA, $this->inst3->id);
        $this->assertFalse(is_enrolled(context_course::instance($this->c3->id), $this->u3));
        $this->assertFalse(is_enrolled(context_course::instance($this->c1->id), $this->u3));
        $this->assertFalse(is_enrolled(context_course::instance($this->c7->id), $this->u3));
        $balance = new balance($this->u1->id);
        $this->assertEquals(0, $balance->get_total_balance());
    }

    /**
     * Generate a number of coupons of different data, types and restrictions
     * to be tested.
     */
    protected function setUp(): void {
        global $DB;

        parent::setUp();

        $this->resetAfterTest();
        $this->gen = $this->getDataGenerator();
        $this->wallet = new enrol_wallet_plugin();

        // Create users.
        for ($i = 1; $i <= 6; $i++) {
            $var = 'u' . $i;
            $this->$var = $this->gen->create_user();
        }

        // Create Categoies.
        for ($i = 1; $i <= 4; $i++) {
            $var = 'cat' . $i;
            $record = [];

            if ($i == 4) {
                $record['parent'] = $this->cat1->id;
            }
            $this->$var = $this->gen->create_category($record);
        }

        // Create courses.
        for ($i = 1; $i <= 7; $i++) {
            $record = new \stdClass();
            $var = 'c' . $i;

            $record->category = match ($i) {
                1, 2 => $this->cat1->id,
                3, 4 => $this->cat2->id,
                5, 6 => $this->cat3->id,
                7    => $this->cat4->id,
            };

            $this->$var = $this->gen->create_course($record);

            // Update the enrolment instances for each course.
            $instance = $DB->get_record('enrol', ['courseid' => $this->$var->id, 'enrol' => 'wallet'], '*', MUST_EXIST);

            $instance->status = ENROL_INSTANCE_ENABLED;
            $instance->customint6 = 1;
            $instance->cost = 10 * $i;
            $instance->enrolperiod = DAYSECS;
            $DB->update_record('enrol', $instance);
            $this->wallet->update_status($instance, ENROL_INSTANCE_ENABLED);
            $inst = 'inst' . $i;
            $this->$inst = $instance;

            if ($i <= 3) {
                $record = new \stdClass();
                $record->section = 1;
                $record->course = $this->$var->id;
                $sec = 'sec' . $i;
                $this->$sec = $this->gen->create_course_section($record);
            }

            if ($i <= 5) {
                $record = new \stdClass();
                $record->section = $this->$sec->id ?? null;
                $record->course = $this->$var->id;
                $cm = 'cm' . $i;

                $page = $this->gen->create_module('page', $record);

                $this->$cm = $DB->get_record('course_modules', ['id' => $page->cmid], '*', MUST_EXIST);
            }
        }

        // Created coupons in the database.
        $now = timedate::time();
        $expired = $now - 2 * DAYSECS;
        $notav = $now + 2 * DAYSECS;
        // Fixed coupons.
        generator::create_coupon_record(
            code: 'fixed1',
            type: fixed::get_type(),
            value: 50
        );
        generator::create_coupon_record(
            code: 'fixed2',
            type: fixed::get_type(),
            value: 100,
            maxusage: 2
        );
        generator::create_coupon_record(
            code: 'fixed3',
            type: fixed::get_type(),
            value: 70,
            maxusage: 5,
            maxperuser: 2
        );
        generator::create_coupon_record(
            code: 'fixed4',
            type: fixed::get_type(),
            value: 70,
            validfrom: $notav
        );
        generator::create_coupon_record(
            code: 'fixed5',
            type: fixed::get_type(),
            value: 50,
            validto: $expired
        );

        // Discount coupons.
        generator::create_coupon_record(
            code: 'percent1',
            type: percent::get_type(),
            value: 20
        );
        generator::create_coupon_record(
            code: 'percent2',
            type: percent::get_type(),
            value: 50
        );
        generator::create_coupon_record(
            code: 'percent3',
            type: percent::get_type(),
            value: 100
        );
        generator::create_coupon_record(
            code: 'percent4',
            type: percent::get_type(),
            value: 150
        ); // Invalid value.
        generator::create_coupon_record(
            code: 'percent5',
            type: percent::get_type(),
            value: 50,
            maxusage: 2
        );
        generator::create_coupon_record(
            code: 'percent6',
            type: percent::get_type(),
            value: 50,
            maxusage: 5,
            maxperuser: 2
        );
        generator::create_coupon_record(
            code: 'percent7',
            type: percent::get_type(),
            value: 50,
            validfrom: $notav
        );
        generator::create_coupon_record(
            code: 'percent8',
            type: percent::get_type(),
            value: 50,
            validto: $expired
        );
        generator::create_coupon_record(
            code: 'percent9',
            type: percent::get_type(),
            value: 50,
            category: $this->cat1->id
        );
        generator::create_coupon_record(
            code: 'percent10',
            type: percent::get_type(),
            value: 50,
            category: $this->cat2->id
        );

        // Enrol coupons.
        generator::create_coupon_record(
            code: 'enrol1',
            type: enrol::get_type(),
            courses: [$this->c1->id, $this->c7->id]
        );
        generator::create_coupon_record(
            code: 'enrol2',
            type: enrol::get_type(),
            courses: [$this->c2->id, $this->c3->id, $this->c4->id]
        );
        generator::create_coupon_record(
            code: 'enrol3',
            type: enrol::get_type(),
            courses: [$this->c5->id]
        );
        generator::create_coupon_record(
            code: 'enrol4',
            type: enrol::get_type()
        );
        generator::create_coupon_record(
            code: 'enrol5',
            type: enrol::get_type(),
            courses: [$this->c2->id, $this->c3->id, $this->c4->id],
            maxusage: 2
        );
        generator::create_coupon_record(
            code: 'enrol6',
            type: enrol::get_type(),
            courses: [$this->c2->id, $this->c3->id, $this->c4->id],
            maxusage: 5,
            maxperuser: 2
        );
        generator::create_coupon_record(
            code: 'enrol7',
            type: enrol::get_type(),
            courses: [$this->c2->id, $this->c3->id, $this->c4->id],
            validfrom: $notav
        );
        generator::create_coupon_record(
            code: 'enrol8',
            type: enrol::get_type(),
            courses: [$this->c2->id, $this->c3->id, $this->c4->id],
            validto: $expired
        );

        // Category coupons.
        generator::create_coupon_record(
            code: 'category1',
            type: category::get_type(),
            value: 100,
            category: $this->cat1->id
        );
        generator::create_coupon_record(
            code: 'category2',
            type: category::get_type(),
            value: 70,
            category: $this->cat4->id
        ); // Shouldn't be valid in its parent.
        generator::create_coupon_record(
            code: 'category3',
            type: category::get_type(),
            value: 50
        ); // Invalid record.
        generator::create_coupon_record(
            code: 'category4',
            type: category::get_type(),
            value: 50,
            category: $this->cat3->id,
            maxusage: 2
        );
        generator::create_coupon_record(
            code: 'category5',
            type: category::get_type(),
            value: 100,
            category: $this->cat3->id,
            maxusage: 5,
            maxperuser: 2
        );
        generator::create_coupon_record(
            code: 'category6',
            type: category::get_type(),
            value: 70,
            category: $this->cat3->id,
            validfrom: $notav
        );
        generator::create_coupon_record(
            code: 'category7',
            type: category::get_type(),
            value: 50,
            category: $this->cat3->id,
            validto: $expired
        );

        $fixeddiscount = fixeddis::get_type();
        // Fixed discount value coupons.
        generator::create_coupon_record(
            code: 'fixeddiscount1',
            type: $fixeddiscount,
            value: 50
        );
        generator::create_coupon_record(
            code: 'fixeddiscount2',
            type: $fixeddiscount,
            value: 100,
            maxusage: 2
        );
        generator::create_coupon_record(
            code: 'fixeddiscount3',
            type: $fixeddiscount,
            value: 70,
            maxusage: 5,
            maxperuser: 2
        );
        generator::create_coupon_record(
            code: 'fixeddiscount4',
            type: $fixeddiscount,
            value: 70,
            validfrom: $notav
        );
        generator::create_coupon_record(
            code: 'fixeddiscount5',
            type: $fixeddiscount,
            value: 50,
            validto: $expired
        );
        // For certain category.
        generator::create_coupon_record(
            code: 'fixeddiscount6',
            type: $fixeddiscount,
            value: 50,
            category: $this->cat4->id
        );
        // For certain course.
        generator::create_coupon_record(
            code: 'fixeddiscount7',
            type: $fixeddiscount,
            value: 50,
            courses: [$this->c1->id]
        );
        // High value.
        generator::create_coupon_record(
            code: 'fixeddiscount8',
            type: $fixeddiscount,
            value: 200
        );
    }

    /**
     * We will use this frequently, so we can shorten the arguments.
     * @param int|array|null $value
     */
    private function set_config($value): void {
        if (\is_array($value)) {
            $value = implode(',', $value);
        }

        config::make()->coupons = $value;
    }
}
