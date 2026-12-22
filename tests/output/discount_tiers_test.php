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

namespace enrol_wallet\output;

use enrol_wallet\local\config;

/**
 * Tests of the discount tier cards.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\output\discount_tiers
 */
final class discount_tiers_test extends \advanced_testcase {
    /**
     * Nothing to show when the conditional discount is off or there are no rules.
     */
    public function test_nothing_without_rules(): void {
        global $PAGE;
        $this->resetAfterTest();
        $renderer = $PAGE->get_renderer('core');

        $data = (new discount_tiers(-1))->export_for_template($renderer);
        $this->assertFalse($data['hastiers']);
    }

    /**
     * The tiers are sorted by what the user receives, say what he pays and saves, and mark the best one.
     */
    public function test_tiers_show_receive_pay_and_save(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        config::make()->conditionaldiscount_apply = 1;
        config::make()->currency = 'EGP';

        foreach ([[250, 30], [100, 20]] as [$cond, $percent]) {
            $DB->insert_record('enrol_wallet_cond_discount', (object)[
                'cond' => $cond, 'percent' => $percent, 'category' => 0, 'timefrom' => 0, 'timeto' => 0, 'bundle' => null,
                'usermodified' => 0, 'timecreated' => time(), 'timemodified' => time(),
            ]);
        }

        $data = (new discount_tiers(0))->export_for_template($PAGE->get_renderer('core'));

        $this->assertTrue($data['hastiers']);
        $this->assertCount(1, $data['groups']);
        $tiers = $data['groups'][0]['tiers'];
        $this->assertCount(2, $tiers);

        $this->assertStringContainsString('100', $tiers[0]['receive']);
        $this->assertStringContainsString('80', $tiers[0]['pay']);
        $this->assertStringContainsString('20', $tiers[0]['save']);
        $this->assertFalse($tiers[0]['isbest']);

        $this->assertStringContainsString('250', $tiers[1]['receive']);
        $this->assertStringContainsString('175', $tiers[1]['pay']);
        $this->assertTrue($tiers[1]['isbest']);

        // The script cdiscount.js finds the groups by these to hide the other categories.
        $html = \enrol_wallet\local\discounts\discount_rules::get_the_discount_line(0);
        $this->assertStringContainsString('enrol-wallet-discounts-container', $html);
        $this->assertStringContainsString('data-catid="0"', $html);

        // A rule of 100% is never applied.
        $DB->set_field('enrol_wallet_cond_discount', 'percent', 100, ['cond' => 250]);
        $data = (new discount_tiers(0))->export_for_template($PAGE->get_renderer('core'));
        $this->assertCount(1, $data['groups'][0]['tiers']);
        $this->assertEquals(20, \enrol_wallet\local\discounts\discount_rules::get_applied_discount(300, 0));

        $this->assertSame('enrol_wallet/discount-tiers', (new discount_tiers(0))->get_template_name($PAGE->get_renderer('core')));
    }
}
