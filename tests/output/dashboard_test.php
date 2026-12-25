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
use enrol_wallet\local\urls\manage;
use enrol_wallet\local\urls\reports;
use enrol_wallet\local\wallet\balance_op;
use enrol_wallet\task\check_balances;

/**
 * Tests of the wallet dashboard and its place in the site administration.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\output\dashboard
 * @covers     \enrol_wallet\local\utils\settings
 * @covers     \enrol_wallet\output\management_page
 * @covers     \enrol_wallet\task\check_balances
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_wallet\output\dashboard::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_wallet\local\utils\settings::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(management_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(check_balances::class)]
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
        $this->assertCount(0, $data['cards']);
        $this->assertFalse($data['cancharge']);
        $this->assertFalse($data['hasactivity']);
        $this->assertCount(1, $data['groups']);
        $this->assertCount(2, $data['groups'][0]['links']);

        // The pages of the enrolments need the right to manage them on the front page too.
        $names = fn (): array => array_merge(...array_map(
            fn ($group) => array_column($group['links'], 'key'),
            array_values(dashboard::get_groups())
        ));
        assign_capability('enrol/wallet:bulkedit', CAP_ALLOW, $roleid, \context_system::instance());
        $this->assertNotContains('bulkeditor', $names());
        assign_capability('enrol/wallet:manage', CAP_ALLOW, $roleid, \context_system::instance());
        $this->assertContains('bulkeditor', $names());

        $this->setAdminUser();
        $data = (new dashboard())->export_for_template($PAGE->get_renderer('core'));
        $this->assertCount(4, $data['cards']);
        $this->assertCount(5, $data['groups']);
        $this->assertTrue($data['cancharge']);
        $this->assertStringContainsString('chart', $data['chart']);

        // Each link has its explanation.
        foreach ($data['groups'] as $group) {
            foreach ($group['links'] as $link) {
                $this->assertTrue(get_string_manager()->string_exists($link['key'] . '_help', 'enrol_wallet'), $link['key']);
                $this->assertNotEmpty($link['help']);
            }
        }
    }

    /**
     * The alerts are there only when there is something to do, and the change is counted from the 30 days before.
     */
    public function test_alerts_and_cards(): void {
        global $DB, $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        config::make()->walletsource = 1;
        $renderer = $PAGE->get_renderer('core');
        $user = $this->getDataGenerator()->create_user();
        $op = new balance_op($user->id);
        $op->credit(50);
        $DB->set_field('enrol_wallet_transactions', 'timecreated', time() - 40 * DAYSECS);
        $op->credit(75, balance_op::OTHER, 0, 'Maths & <b>physics</b>');

        $data = (new dashboard())->export_for_template($renderer);
        $this->assertFalse($data['hasalerts']);
        $this->assertStringContainsString('+50%', $data['cards'][2]['note']);
        // Nothing was taken before, so there is nothing to compare with.
        $this->assertSame('', $data['cards'][3]['note']);
        $this->assertCount(2, $data['latest']);
        $this->assertStringStartsWith('+75', $data['latest'][0]['amount']);
        $html = $renderer->render_from_template('enrol_wallet/dashboard', $data);
        $this->assertStringContainsString('Maths &amp; physics', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);

        $generator = $this->getDataGenerator()->get_plugin_generator('enrol_wallet');
        $coupons = [
            // Expires soon, expires later, is used up, never expires.
            ['code' => 'SOON', 'validto' => time() + 2 * DAYSECS, 'maxusage' => 1, 'usetimes' => 0],
            ['code' => 'LATER', 'validto' => time() + 20 * DAYSECS, 'maxusage' => 1, 'usetimes' => 0],
            ['code' => 'USED', 'validto' => time() + 2 * DAYSECS, 'maxusage' => 1, 'usetimes' => 1],
            ['code' => 'ALWAYS', 'validto' => 0, 'maxusage' => 1, 'usetimes' => 0],
        ];
        foreach ($coupons as $coupon) {
            $DB->insert_record('enrol_wallet_coupons', $coupon + ['type' => 'fixed', 'value' => 5, 'timecreated' => time()]);
        }
        $this->assertSame(1, dashboard::get_expiring_coupons());

        // A changed balance is found by the nightly task.
        $DB->set_field('enrol_wallet_balance', 'refundable', -10, ['userid' => $user->id]);
        $this->expectOutputRegex('/: 1/');
        (new check_balances())->execute();
        $data = (new dashboard())->export_for_template($renderer);
        $this->assertCount(3, $data['alerts']);
    }

    /**
     * Every management page has its name in the breadcrumbs, its explanation and the buttons of its group.
     */
    public function test_management_page(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        config::make()->walletsource = 1;

        $page = management_page::setup(manage::CHARGE, 'Charge');
        $data = $page->export_for_template($PAGE->get_renderer('core'));
        $this->assertSame('Charge', $PAGE->heading);
        $this->assertCount(4, $data['tools']);
        $this->assertSame([true], array_values(array_filter(array_column($data['tools'], 'current'))));
        $this->assertNotEmpty($data['intro']);
        $names = array_map(fn ($node) => $node->text, $PAGE->navbar->get_items());
        $this->assertContains(get_string('dashboard', 'enrol_wallet'), $names);
        $this->assertContains('Charge', $names);

        // A student opens the page of the transactions too, without any tool.
        $this->setUser($this->getDataGenerator()->create_user());
        $PAGE = new \moodle_page();
        $page = management_page::setup(reports::TRANSACTIONS, 'Transactions');
        $data = $page->export_for_template($PAGE->get_renderer('core'));
        $this->assertSame([], $data['tools']);
        $this->assertSame('', $data['intro']);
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

            // The dashboard is next to the settings of the plugin.
            $names = array_map(fn ($page) => $page->name, $root->locate('enrolments')->children);
            $this->assertContains('enrol_wallet_dashboard', $names);
            $this->assertFalse($root->locate('enrol_wallet_dashboard')->is_hidden());
            $this->assertTrue($root->locate('enrol_wallet_settings')->is_hidden());
        }
    }
}
