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


namespace enrol_wallet\external;

use core_external\external_api;
use enrol_wallet\local\config;
use enrol_wallet\local\wallet\balance_op;

/**
 * Tests of the tabs that are loaded without a new page.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\external\get_tab
 * @covers     \enrol_wallet\output\summary
 */
final class get_tab_test extends \advanced_testcase {
    /**
     * Get a tab, as the browser does.
     *
     * @param  string $page
     * @param  array  $params
     * @return array
     */
    protected function get_tab(string $page, array $params = []): array {
        global $PAGE;
        // Each request has its own page.
        $PAGE = new \moodle_page();

        $list = [];

        foreach ($params as $name => $value) {
            $list[] = ['name' => $name, 'value' => (string)$value];
        }

        return external_api::clean_returnvalue(get_tab::execute_returns(), get_tab::execute($page, $list));
    }

    /**
     * Create a user with 20 in the wallet.
     * @return \stdClass
     */
    protected function create_wallet_user(): \stdClass {
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Managed', 'lastname' => 'Student']);
        (new balance_op($user->id))->credit(20);

        return $user;
    }

    /**
     * The tabs of the wallet page, and the same checks as in the page.
     */
    public function test_wallet(): void {
        $this->resetAfterTest();
        config::make()->referral_enabled = 1;
        config::make()->referral_amount = 20;
        $user = $this->create_wallet_user();

        $this->setAdminUser();
        $tab = $this->get_tab('wallet', ['tab' => 'manage', 'userid' => $user->id]);
        $this->assertStringContainsString('Managed Student', $tab['html']);
        $this->assertStringContainsString('<script', $tab['javascript']);
        $this->assertStringContainsString('enrol-wallet-referral', $this->get_tab('wallet', ['tab' => 'referral'])['html']);

        // A student gets the first tab in place of the one of the managers.
        $this->setUser($user);
        $tab = $this->get_tab('wallet', ['tab' => 'manage']);
        $this->assertStringContainsString(get_string('wallet_latest', 'enrol_wallet'), $tab['html']);
    }

    /**
     * The tables of the summary, only for who can see all transactions.
     */
    public function test_summary(): void {
        $this->resetAfterTest();
        $user = $this->create_wallet_user();

        // The table is the same as in the page, and an unknown one is the first.
        $this->setAdminUser();
        $html = $this->get_tab('summary', ['table' => 'sources'])['html'];
        $this->assertStringContainsString(get_string('summary_tab_sources', 'enrol_wallet'), $html);
        $this->assertStringContainsString('20.00', $html);
        $html = $this->get_tab('summary', ['table' => 'other'])['html'];
        $this->assertStringContainsString(get_string('summary_tab_months', 'enrol_wallet'), $html);
        // The start is after the end.
        $html = $this->get_tab('summary', ['start' => 2000000, 'end' => 1000000])['html'];
        $this->assertStringNotContainsString('<table', $html);

        $this->setUser($user);
        $this->expectException(\required_capability_exception::class);
        $this->get_tab('summary');
    }

    /**
     * Another page has no tabs.
     */
    public function test_unknown_page(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->expectException(\invalid_parameter_exception::class);
        $this->get_tab('other');
    }
}
