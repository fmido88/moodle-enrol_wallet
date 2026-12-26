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
use enrol_wallet\local\wallet\balance;

/**
 * Tests that a coupon cannot be used more times than its limit when requests overlap.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\local\coupons\coupons
 */
final class coupons_atomic_test extends \advanced_testcase {
    /**
     * Create a fixed coupon.
     *
     * @param  int $maxusage
     * @return void
     */
    private function create_coupon(int $maxusage): void {
        global $DB;
        type_base::enable_all_types();
        $DB->insert_record('enrol_wallet_coupons', (object)[
            'code' => 'FX1', 'type' => 'fixed', 'value' => 10, 'maxusage' => $maxusage, 'maxperuser' => 0, 'usetimes' => 0,
            'validfrom' => 0, 'validto' => 0, 'timecreated' => time(), 'lastuse' => 0,
        ]);
    }

    /**
     * Two requests validated before either one applies: only one may use a coupon with one use left.
     */
    public function test_last_use_goes_to_one_request_only(): void {
        global $DB;
        $this->resetAfterTest();
        // The test needs a real rollback, the reset by rollback of the test would hide it.
        $this->preventResetByRollback();
        $this->create_coupon(1);
        $first = $this->getDataGenerator()->create_user();
        $second = $this->getDataGenerator()->create_user();

        $this->setUser($first);
        $one = new coupons('FX1', $first->id);
        $one->validate_coupon(areas\topup::AREA);
        $this->setUser($second);
        $two = new coupons('FX1', $second->id);
        $two->validate_coupon(areas\topup::AREA);
        $this->assertTrue($one->is_valid());
        $this->assertTrue($two->is_valid());

        $this->setUser($first);
        $one->apply_coupon(areas\topup::AREA);
        $this->setUser($second);
        $two->apply_coupon(areas\topup::AREA);

        $this->assertEquals(10.0, (new balance($first->id))->get_main_balance());
        $this->assertEquals(0.0, (new balance($second->id))->get_main_balance(), 'The refused request must not be credited.');
        $this->assertEquals(1, $DB->count_records('enrol_wallet_coupons_usage', ['code' => 'FX1']));
        $this->assertEquals(1, $DB->get_field('enrol_wallet_coupons', 'usetimes', ['code' => 'FX1']));
        $this->assertFalse($two->is_valid());
        $this->assertDebuggingNotCalled();
        $this->assertNotEmpty(\core\notification::fetch());
    }

    /**
     * Requests inside the limit count every use (no lost update on the counter).
     */
    public function test_counter_counts_every_use(): void {
        global $DB;
        $this->resetAfterTest();
        $this->create_coupon(5);
        $users = [$this->getDataGenerator()->create_user(), $this->getDataGenerator()->create_user()];

        $objects = [];
        foreach ($users as $user) {
            $this->setUser($user);
            $objects[$user->id] = new coupons('FX1', $user->id);
            $objects[$user->id]->validate_coupon(areas\topup::AREA);
        }

        foreach ($users as $user) {
            $this->setUser($user);
            $objects[$user->id]->apply_coupon(areas\topup::AREA);
        }

        $this->assertEquals(2, $DB->get_field('enrol_wallet_coupons', 'usetimes', ['code' => 'FX1']));
        $this->assertEquals(2, $DB->count_records('enrol_wallet_coupons_usage', ['code' => 'FX1']));
    }

    /**
     * After too many codes that do not exist the user waits, even for a right code, then the count goes with the window.
     */
    public function test_wrong_codes_are_throttled(): void {
        $this->resetAfterTest();
        $this->create_coupon(5);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        for ($i = 1; $i <= coupons::MAX_FAILED_ATTEMPTS; $i++) {
            $coupon = new coupons('NOSUCH' . $i, $user->id);
            $this->assertIsString($coupon->validate_coupon(areas\topup::AREA));
        }
        $this->assertTrue(coupons::is_throttled($user->id));

        $right = new coupons('FX1', $user->id);
        $this->assertSame(get_string('coupon_throttled', 'enrol_wallet'), $right->validate_coupon(areas\topup::AREA));
        $this->assertFalse($right->is_valid());

        // Another user is not affected.
        $other = $this->getDataGenerator()->create_user();
        $this->assertFalse(coupons::is_throttled($other->id));

        // The window ended.
        $expired = coupons::MAX_FAILED_ATTEMPTS . ':' . (time() - coupons::THROTTLE_WINDOW - 5);
        set_user_preference('enrol_wallet_couponfails', $expired, $user->id);
        $this->assertFalse(coupons::is_throttled($user->id));
    }

    /**
     * Codes written in groups (for easy reading and printing) find the coupon, a code saved with separators is found as typed.
     */
    public function test_codes_written_in_groups_are_resolved(): void {
        global $DB;
        $this->resetAfterTest();
        $this->create_coupon(5);
        $DB->insert_record('enrol_wallet_coupons', (object)[
            'code' => 'AB-12', 'type' => 'fixed', 'value' => 5, 'maxusage' => 5, 'maxperuser' => 0, 'usetimes' => 0,
            'validfrom' => 0, 'validto' => 0, 'timecreated' => time(), 'lastuse' => 0,
        ]);

        $this->assertSame('FX1', coupons::resolve_code('FX-1'));
        $this->assertSame('FX1', coupons::resolve_code(' F_X 1 '));
        $this->assertSame('FX1', coupons::resolve_code('FX1'));
        $this->assertSame('AB-12', coupons::resolve_code('AB-12'));
        $this->assertSame('', coupons::resolve_code('   '));
    }

    /**
     * Codes typed with Arabic or Persian digits find the coupon.
     */
    public function test_codes_with_arabic_digits_are_resolved(): void {
        $this->resetAfterTest();
        $this->create_coupon(5);

        $this->assertSame('FX1', coupons::resolve_code("FX\u{0661}"));
        $this->assertSame('FX1', coupons::resolve_code("FX-\u{06F1}"));

        // All the digits, Arabic then Persian.
        $arabic = "\u{0660}\u{0661}\u{0662}\u{0663}\u{0664}\u{0665}\u{0666}\u{0667}\u{0668}\u{0669}";
        $persian = "\u{06F0}\u{06F1}\u{06F2}\u{06F3}\u{06F4}\u{06F5}\u{06F6}\u{06F7}\u{06F8}\u{06F9}";
        $this->assertSame('0123456789', coupons::clean_code($arabic));
        $this->assertSame('0123456789', coupons::clean_code($persian));
        $this->assertSame('AB-12_c', coupons::clean_code('AB-12_c'));
        $this->assertSame('scriptx', coupons::clean_code('<script>x'));
        $this->assertSame('', coupons::clean_code("\u{0634}\u{0644}"));
    }

    /**
     * A code that does not exist gives the reason, also after the area is set.
     */
    public function test_code_not_found_gives_the_reason(): void {
        $this->resetAfterTest();
        $this->create_coupon(5);
        $this->setUser($this->getDataGenerator()->create_user());

        $coupon = new coupons('NOSUCHCODE');
        $expected = get_string('coupon_notexist', 'enrol_wallet');
        $this->assertSame($expected, $coupon->validate_coupon(coupons::AREA_TOPUP));
        $this->assertSame($expected, $coupon->get_error());
        $this->assertFalse($coupon->is_valid());
    }
}
