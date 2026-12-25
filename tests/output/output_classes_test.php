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

/**
 * Output classes tests.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2024 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_wallet\output;

use enrol_wallet\local\config;
use enrol_wallet\local\urls\pages;
use enrol_wallet\local\utils\testing;
use enrol_wallet\local\wallet\balance_op;

// Todo: we must make sure that each renderable object
// is actually renderable.
/**
 * Output classes tests.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2024 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class output_classes_test extends \advanced_testcase {
    /**
     * Test static_renderer class.
     * @covers \enrol_wallet\output\static_renderer
     */
    public function test_static_renderer(): void {
        $this->resetAfterTest();

        // Test charger_form method.
        $form = static_renderer::charger_form();
        $this->assertIsString($form);

        // Test coupons_urls method.
        $urls = static_renderer::coupons_urls();
        $this->assertIsString($urls);
    }

    /**
     * Test wallet_tabs class.
     * @covers \enrol_wallet\output\wallet_tabs
     */
    public function test_wallet_tabs(): void {
        $this->resetAfterTest();

        $this->setAdminUser();
        config::make()->referral_enabled = 1;
        $renderer = helper::get_wallet_renderer();
        $user = $this->getDataGenerator()->create_user();
        (new balance_op($user->id))->credit(20);
        pages::WALLET->set_page_url_to_me();

        // Only the open tab has content, and an unknown one is the first.
        foreach (['overview', 'transactions', 'offers', 'referral', 'manage', 'other'] as $name) {
            $tabs = new wallet_tabs($name, $user->id);
            $data = $tabs->export_for_template($renderer);
            $this->assertSame($name === 'other' ? 'overview' : $name, $tabs->get_active());
            $this->assertCount(5, $data['tabs']);
            $this->assertCount(1, array_filter(array_column($data['tabs'], 'active')));
            $this->assertNotEmpty($data['content']);
            $this->assertStringContainsString($data['content'], $renderer->render_from_template('enrol_wallet/wallet_tabs', $data));

            if ($name === 'manage') {
                $this->assertStringContainsString(fullname($user), $data['content']);
                $this->assertStringContainsString('data-userid="' . $user->id . '"', $data['content']);
            }

            if ($name === 'transactions') {
                // Not the transactions of the others.
                $this->assertStringNotContainsString(fullname($user), $data['content']);
            }
        }

        // A student can't open the tab of the managers, not even by its url.
        $this->setUser($user);
        $tabs = new wallet_tabs('manage', $user->id);
        $this->assertSame('overview', $tabs->get_active());
        $this->assertCount(4, $tabs->export_for_template($renderer)['tabs']);
    }

    /**
     * Test payment_info class.
     * @covers \enrol_wallet\output\payment_info
     */
    public function test_payment_info(): void {
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();

        // Get the wallet instance.
        $instance = testing::get_generator()->create_instance($course->id, false, 100);

        $paymentinfo = new payment_info($instance);

        // Check that the class was instantiated.
        $this->assertInstanceOf(payment_info::class, $paymentinfo);

        // Test export_for_template method.
        $renderer = helper::get_wallet_renderer();
        $data = $paymentinfo->export_for_template($renderer);
        $this->assertIsArray($data);
        // Todo: Assert the data returned from the export
        // and the rendered html.
    }

    /**
     * Test discount_line class.
     * @covers \enrol_wallet\output\discount_line
     */
    public function test_discount_line(): void {
        $this->resetAfterTest();

        // Todo: Add some conditional discounts site and category level
        // assert that these data existed in export_for_template and
        // in the rendered string using the wallet renderer.
        $discountline = new discount_line();

        // Check that the class was instantiated.
        $this->assertInstanceOf(discount_line::class, $discountline);

        // Test export_for_template method.
        $renderer = helper::get_wallet_renderer();
        $data = $discountline->export_for_template($renderer);
        $this->assertIsArray($data);
    }

    /**
     * Test bundles class.
     * @covers \enrol_wallet\output\bundles
     */
    public function test_bundles(): void {
        $this->resetAfterTest();

        $bundles = new bundles();

        // Check that the class was instantiated.
        $this->assertInstanceOf(bundles::class, $bundles);

        // Test export_for_template method.
        $renderer = helper::get_wallet_renderer();
        $data = $bundles->export_for_template($renderer);
        $this->assertIsArray($data);
        $this->assertFalse($data['hasbundles']);

        // What the user receives, pays and saves. Only a user can see the category.
        $this->setUser($this->getDataGenerator()->create_user());
        $config = config::make();
        $config->conditionaldiscount_apply = 1;
        $config->currency = 'EGP';
        $category = $this->getDataGenerator()->create_category(['name' => 'Physics & Maths']);
        $generator = $this->getDataGenerator()->get_plugin_generator('enrol_wallet');
        $generator->create_discount_rule([
            'cond' => 200, 'percent' => 20, 'bundle' => 200, 'bundledesc' => 'For 4 courses', 'descformat' => FORMAT_HTML,
        ]);
        $generator->create_discount_rule([
            'cond' => 100, 'percent' => 10, 'bundle' => 100, 'category' => $category->id,
        ]);
        $data = $bundles->export_for_template($renderer);
        $this->assertCount(2, $data['bundles']);
        $this->assertSame(['100.00 EGP', '200.00 EGP'], array_column($data['bundles'], 'receive'));
        $bundle = $data['bundles'][1];
        $this->assertSame(['160.00 EGP', '40.00 EGP', '20'], [$bundle['pay'], $bundle['save'], $bundle['discount']]);
        $html = $renderer->render($bundles);
        $this->assertStringContainsString('For 4 courses', $html);
        $this->assertStringContainsString('Physics &amp; Maths', $html);
        $this->assertStringContainsString('name="sesskey"', $html);
    }

    /**
     * The tabs that are loaded without a new page: the same content, and the same checks.
     * @covers ::enrol_wallet_output_fragment_wallet_tab
     * @covers ::enrol_wallet_output_fragment_summary_tab
     * @covers \enrol_wallet\output\summary
     */
    public function test_tab_fragments(): void {
        global $CFG;
        require_once("$CFG->dirroot/enrol/wallet/lib.php");
        $this->resetAfterTest();
        config::make()->referral_enabled = 1;
        config::make()->referral_amount = 20;
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Managed', 'lastname' => 'Student']);
        (new balance_op($user->id))->credit(20);

        $this->setAdminUser();
        $html = enrol_wallet_output_fragment_wallet_tab(['tab' => 'manage', 'userid' => (string)$user->id]);
        $this->assertStringContainsString('Managed Student', $html);
        $html = enrol_wallet_output_fragment_wallet_tab(['tab' => 'referral']);
        $this->assertStringContainsString('enrol-wallet-referral', $html);

        // The table is the same as in the page, and an unknown one is the first.
        $html = enrol_wallet_output_fragment_summary_tab(['table' => 'sources']);
        $this->assertStringContainsString(get_string('summary_tab_sources', 'enrol_wallet'), $html);
        $this->assertStringContainsString('20.00', $html);
        $html = enrol_wallet_output_fragment_summary_tab(['table' => 'other']);
        $this->assertStringContainsString(get_string('summary_tab_months', 'enrol_wallet'), $html);
        // The start is after the end.
        $html = enrol_wallet_output_fragment_summary_tab(['start' => '2000000', 'end' => '1000000']);
        $this->assertStringNotContainsString('<table', $html);

        // A student gets the first tab in place of the one of the managers, and no summary.
        $this->setUser($user);
        $html = enrol_wallet_output_fragment_wallet_tab(['tab' => 'manage']);
        $this->assertStringContainsString(get_string('wallet_latest', 'enrol_wallet'), $html);
        $this->expectException(\required_capability_exception::class);
        enrol_wallet_output_fragment_summary_tab([]);
    }

    /**
     * Test helper class.
     * @covers \enrol_wallet\output\helper
     */
    public function test_helper(): void {
        $this->resetAfterTest();

        // Test get_wallet_renderer method.
        $renderer = helper::get_wallet_renderer();
        $this->assertInstanceOf(\plugin_renderer_base::class, $renderer);
        $this->assertInstanceOf(renderer::class, $renderer);

        // Test get_course_renderer method.
        $courserenderer = helper::get_course_renderer();
        $this->assertInstanceOf(\core_course_renderer::class, $courserenderer);
    }
}
