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

use enrol_wallet\local\coupons\types\base as type_base;

/**
 * Tests giving a coupon use back, and building coupon types from records.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\local\coupons\coupons
 */
final class coupons_release_test extends \advanced_testcase {
    /**
     * Create a fixed coupon used twice by the same user in area 22 for two different orders.
     *
     * @return array [user, couponid]
     */
    private function setup_used_coupon(): array {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $couponid = $DB->insert_record('enrol_wallet_coupons', (object)[
            'code' => 'REL1', 'type' => 'fixed', 'value' => 10, 'maxusage' => 5, 'maxperuser' => 5, 'usetimes' => 2,
            'validfrom' => 0, 'validto' => 0, 'timecreated' => time(), 'lastuse' => time(),
        ]);
        foreach ([101, 102] as $order) {
            $DB->insert_record('enrol_wallet_coupons_usage', (object)[
                'code' => 'REL1', 'type' => 'fixed', 'value' => 10, 'userid' => $user->id,
                'area' => 22, 'instanceid' => $order, 'timeused' => time(),
            ]);
        }
        return [$user, $couponid];
    }

    /**
     * Releasing removes one usage row, lowers the counter and triggers the event.
     */
    public function test_release_usage_gives_one_use_back(): void {
        global $DB;
        [$user, $couponid] = $this->setup_used_coupon();
        $sink = $this->redirectEvents();

        $this->assertTrue(coupons::release_usage('REL1', $user->id, 22, 101));

        $this->assertFalse($DB->record_exists('enrol_wallet_coupons_usage', ['code' => 'REL1', 'instanceid' => 101]));
        $this->assertTrue($DB->record_exists('enrol_wallet_coupons_usage', ['code' => 'REL1', 'instanceid' => 102]));
        $this->assertEquals(1, $DB->get_field('enrol_wallet_coupons', 'usetimes', ['id' => $couponid]));

        $events = array_filter($sink->get_events(), fn ($e) => $e instanceof \enrol_wallet\event\coupon_released);
        $this->assertCount(1, $events);
        $sink->close();
    }

    /**
     * Nothing matched: false, and nothing changes.
     */
    public function test_release_usage_without_match_returns_false(): void {
        global $DB;
        [$user, $couponid] = $this->setup_used_coupon();

        $this->assertFalse(coupons::release_usage('REL1', $user->id, 22, 999));
        $this->assertFalse(coupons::release_usage('REL1', $user->id + 1, 22, 101));
        $this->assertFalse(coupons::release_usage('REL1', $user->id, 21, 101));
        $this->assertEquals(2, $DB->count_records('enrol_wallet_coupons_usage', ['code' => 'REL1']));
        $this->assertEquals(2, $DB->get_field('enrol_wallet_coupons', 'usetimes', ['id' => $couponid]));
    }

    /**
     * The counter never goes below zero, and releasing twice only works once per usage row.
     */
    public function test_release_usage_counter_never_negative_and_is_not_repeatable(): void {
        global $DB;
        [$user, $couponid] = $this->setup_used_coupon();
        $DB->set_field('enrol_wallet_coupons', 'usetimes', 0, ['id' => $couponid]);

        $this->assertTrue(coupons::release_usage('REL1', $user->id, 22, 101));
        $this->assertEquals(0, $DB->get_field('enrol_wallet_coupons', 'usetimes', ['id' => $couponid]));
        $this->assertFalse(coupons::release_usage('REL1', $user->id, 22, 101));
    }

    /**
     * An area refusing the coupon type must leave the coupon not valid, not only with an error message.
     * Found by block_shop: validate_coupon() returned the error but is_valid() stayed true.
     */
    public function test_area_refusing_the_type_makes_the_coupon_invalid(): void {
        global $DB;
        $this->resetAfterTest();
        type_base::enable_all_types();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $DB->insert_record('enrol_wallet_coupons', (object)[
            'code' => 'PCT20', 'type' => 'percent', 'value' => 20, 'maxusage' => 5, 'maxperuser' => 5, 'usetimes' => 0,
            'validfrom' => 0, 'validto' => 0, 'timecreated' => time(), 'lastuse' => 0,
        ]);

        $coupon = new coupons('PCT20', $user->id);
        // Percent coupons are discount coupons, the top up area refuses them.
        $result = $coupon->validate_coupon(areas\topup::AREA);

        $this->assertIsString($result);
        $this->assertTrue($coupon->has_error());
        $this->assertFalse($coupon->is_valid(), 'A coupon with an error must not be valid.');
    }

    /**
     * A record of a known type builds its class, an unknown type is an error.
     */
    public function test_type_make_resolves_known_and_rejects_unknown(): void {
        $record = (object)['code' => 'X', 'type' => 'fixed', 'value' => 5, 'courses' => ''];
        $this->assertInstanceOf(types\fixed::class, type_base::make($record));

        $this->expectException(\coding_exception::class);
        type_base::make((object)['code' => 'X', 'type' => 'nosuchtype', 'value' => 5, 'courses' => '']);
    }
}
