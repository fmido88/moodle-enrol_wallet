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
use enrol_wallet\local\wallet\balance_op;

/**
 * Tests of the wallet dashboard and its place in the site administration.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\output\dashboard
 * @covers     \enrol_wallet\local\utils\settings
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_wallet\output\dashboard::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_wallet\local\utils\settings::class)]
final class dashboard_test extends \advanced_testcase {
    /**
     * The figures follow the balances and the transactions. A debt is not taken from the money of the others.
     */
    public function test_figures(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $first = $this->getDataGenerator()->create_user();
        $second = $this->getDataGenerator()->create_user();
        $debtor = $this->getDataGenerator()->create_user();

        (new balance_op($first->id))->credit(100);
        (new balance_op($first->id))->credit(30, balance_op::OTHER, 0, '', false);
        (new balance_op($second->id))->credit(50);
        (new balance_op($second->id))->debit(20);
        (new balance_op($debtor->id))->credit(5);
        $DB->set_field('enrol_wallet_balance', 'refundable', -15, ['userid' => $debtor->id]);

        $figures = dashboard::get_balance_figures();
        $this->assertEquals(160, $figures['total']);
        $this->assertEquals(130, $figures['refundable']);
        $this->assertEquals(15, $figures['debt']);
        $this->assertSame(2, $figures['users']);

        $figures = dashboard::get_activity_figures();
        $this->assertEquals(185, $figures['credit']);
        $this->assertEquals(20, $figures['debit']);
        $this->assertEquals(5, $figures['number']);

        // Old transactions are not recent activity, but the balance stays.
        $DB->set_field('enrol_wallet_transactions', 'timecreated', time() - 40 * DAYSECS);
        $this->assertEquals(0, dashboard::get_activity_figures()['credit']);
        $this->assertEquals(160, dashboard::get_balance_figures()['total']);
    }

    /**
     * Each user sees only the parts that the capabilities allow.
     */
    public function test_access(): void {
        global $PAGE;

        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->assertFalse(dashboard::can_access());

        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('enrol/wallet:viewcoupon', CAP_ALLOW, $roleid, \context_system::instance());
        role_assign($roleid, $user->id, \context_system::instance());
        $this->assertTrue(dashboard::can_access());

        $data = (new dashboard())->export_for_template($PAGE->get_renderer('core'));
        $this->assertCount(1, $data['cards']);
        $this->assertCount(1, $data['groups']);
        $this->assertCount(2, $data['groups'][0]['links']);

        $this->setAdminUser();
        $data = (new dashboard())->export_for_template($PAGE->get_renderer('core'));
        $this->assertCount(8, $data['cards']);
        $this->assertCount(4, $data['groups']);
    }

    /**
     * A user without any capability is refused.
     */
    public function test_require_access(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(\required_capability_exception::class);
        dashboard::require_access();
    }

    /**
     * The settings and the dashboard are in the administration menu, which Moodle builds without the full tree.
     */
    public function test_administration_menu(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');

        $this->resetAfterTest();
        $this->setAdminUser();
        config::make()->walletsource = 1;

        foreach ([false, true] as $fulltree) {
            $root = admin_get_root(true, $fulltree);
            $this->assertNotNull($root->locate('enrolsettingswallet'));

            $visible = array_filter($root->locate('enrol_wallet_settings')->children, fn ($page) => !$page->is_hidden());
            $this->assertSame(['enrol_wallet_dashboard'], array_values(array_map(fn ($page) => $page->name, $visible)));
        }
    }
}
