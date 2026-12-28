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
use enrol_wallet\local\entities\instance;
use enrol_wallet\local\wallet\balance_op;
use enrol_wallet_plugin;

/**
 * Tests of the responsive pricing cards table.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\output\pricing_table
 */
final class pricing_table_test extends \advanced_testcase {
    /**
     * New pricing table is off by default and hide_due_cheaper_instance keeps existing behavior.
     */
    public function test_defaults_preserve_existing_behavior(): void {
        global $DB;
        $this->resetAfterTest();
        enrol_wallet_plugin::reset_pricing_table_cache();

        $plugin = new enrol_wallet_plugin();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        (new balance_op($student->id))->credit(500);

        $instance1 = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'wallet'], '*', MUST_EXIST);
        $instance1->customint6 = 1;
        $instance1->cost = 200;
        $DB->update_record('enrol', $instance1);
        $plugin->update_status($instance1, ENROL_INSTANCE_ENABLED);

        $instance2id = $plugin->add_default_instance($course);
        $instance2 = $plugin->get_instance_by_id($instance2id);
        $plugin->update_instance($instance2, (object)['cost' => 100]);

        $this->setUser($student);

        // Existing behavior: expensive instance is hidden by default when hidecheaperinstances is unset.
        $this->assertTrue($plugin->hide_due_cheaper_instance($instance1));
        $this->assertFalse($plugin->hide_due_cheaper_instance($instance2->get_instance()));

        // Pricing table markup is not rendered when enablepricingtable is unset (off by default).
        $output = $plugin->enrol_page_hook($instance1);
        $this->assertStringNotContainsString('wallet-pricing-wrapper', $output);

        // When hidecheaperinstances is explicitly disabled, both instances stay visible.
        config::make()->hidecheaperinstances = 0;
        $this->assertFalse($plugin->hide_due_cheaper_instance($instance1));
    }

    /**
     * Instance card metadata fields round-trip cleanly through add_instance, update_instance, and helper.
     */
    public function test_instance_card_fields_roundtrip(): void {
        $this->resetAfterTest();

        $plugin = new enrol_wallet_plugin();
        $course = $this->getDataGenerator()->create_course();

        $id = $plugin->add_instance($course, [
            'name' => 'Pro Plan',
            'cost' => 150,
            'status' => ENROL_INSTANCE_ENABLED,
            'customint6' => 1,
            'customchar1' => '#6f42c1',
            'customchar2' => 'Most Popular',
            'customtext4_editor' => [
                'text' => '<ul><li>Feature A</li></ul>',
                'format' => FORMAT_HTML,
            ],
        ]);

        $helper = new instance($id);
        $this->assertSame('#6f42c1', $helper->cardcolor);
        $this->assertSame('Most Popular', $helper->cardbadge);
        $this->assertSame('<ul><li>Feature A</li></ul>', $helper->cardfeatures);
        $this->assertSame('<ul><li>Feature A</li></ul>', $helper->customtext4_editor['text']);

        $plugin->update_instance($helper->get_instance(), (object)[
            'customchar1' => '#198754',
            'customchar2' => 'Best Value',
            'customtext4_editor' => [
                'text' => "Line 1\n- Disabled line",
                'format' => FORMAT_HTML,
            ],
        ]);

        instance::reset_static_cache();
        $updated = new instance($id);
        $this->assertSame('#198754', $updated->cardcolor);
        $this->assertSame('Best Value', $updated->cardbadge);
        $this->assertSame("Line 1\n- Disabled line", $updated->cardfeatures);
    }

    /**
     * Multiple enabled plans export properly with features, durations, featured state, and enrolment status.
     */
    public function test_export_for_template_multiple_plans(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();

        config::make()->currency = 'EGP';
        $plugin = new enrol_wallet_plugin();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        (new balance_op($student->id))->credit(300);

        // Disable the default instance created with the course.
        $default = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'wallet'], '*', MUST_EXIST);
        $plugin->update_status($default, ENROL_INSTANCE_DISABLED);

        $plan1id = $plugin->add_instance($course, [
            'name' => 'Basic Plan',
            'cost' => 100,
            'currency' => 'EGP',
            'status' => ENROL_INSTANCE_ENABLED,
            'customint6' => 1,
            'enrolperiod' => 30 * DAYSECS,
            'customchar1' => '',
            'customchar2' => '',
            'customtext4' => "Full access\n- No certificate",
        ]);
        $plan2id = $plugin->add_instance($course, [
            'name' => 'Pro Plan',
            'cost' => 200,
            'currency' => 'EGP',
            'status' => ENROL_INSTANCE_ENABLED,
            'customint6' => 1,
            'enrolperiod' => 0,
            'customchar1' => '#6f42c1',
            'customchar2' => 'Best Value',
            'customtext4' => '<ul><li>Everything included</li></ul>',
        ]);

        $this->setUser($student);
        $renderer = $PAGE->get_renderer('core');
        $table = new pricing_table($plugin, (int)$course->id);
        $data = $table->export_for_template($renderer);

        $this->assertSame('enrol_wallet/pricing_table', $table->get_template_name($renderer));
        $this->assertTrue($data['hascards']);
        $this->assertCount(2, $data['cards']);
        $this->assertSame('col-12 col-md-6 col-lg-5', $data['cards'][0]['colclass']);

        // Basic plan checks.
        $basic = $data['cards'][0];
        $this->assertSame($plan1id, (int)$basic['instanceid']);
        $this->assertFalse($basic['is_featured']);
        $this->assertSame(get_string('period_month', 'enrol_wallet'), $basic['duration']);
        $this->assertStringContainsString('is-enabled', $basic['features_html']);
        $this->assertStringContainsString('is-disabled', $basic['features_html']);
        $this->assertTrue($basic['can_enrol_balance']);
        $this->assertFalse($basic['is_enrolled']);

        // Pro plan checks.
        $pro = $data['cards'][1];
        $this->assertSame($plan2id, (int)$pro['instanceid']);
        $this->assertTrue($pro['is_featured']);
        $this->assertSame('Best Value', $pro['badge']);
        $this->assertSame('#6f42c1', $pro['accentcolor']);
        $this->assertSame(get_string('period_lifetime', 'enrol_wallet'), $pro['duration']);
        $this->assertStringContainsString('Everything included', $pro['features_html']);

        // After enrolling in Basic plan, only Basic reports is_enrolled = true.
        $plugin->enrol_user($plugin->get_instance_by_id($plan1id)->get_instance(), $student->id);
        $after = (new pricing_table($plugin, (int)$course->id))->export_for_template($renderer);
        $this->assertTrue($after['cards'][0]['is_enrolled']);
        $this->assertFalse($after['cards'][1]['is_enrolled']);
    }

    /**
     * Color sanitizer only allows valid 3-digit or 6-digit hex strings.
     */
    public function test_sanitize_color(): void {
        $this->assertSame('#0d6efd', pricing_table::sanitize_color('#0d6efd'));
        $this->assertSame('#fff', pricing_table::sanitize_color(' #fff '));
        $this->assertSame(pricing_table::DEFAULT_COLOR, pricing_table::sanitize_color('red; background:url(x)'));
        $this->assertSame('#198754', pricing_table::sanitize_color('', '#198754'));
    }

    /**
     * When enabled, enrol_page_hook renders pricing cards once per course per page.
     */
    public function test_enrol_page_hook_renders_once_per_course(): void {
        global $DB;
        $this->resetAfterTest();
        enrol_wallet_plugin::reset_pricing_table_cache();

        config::make()->enablepricingtable = 1;
        config::make()->currency = 'EGP';

        $plugin = new enrol_wallet_plugin();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        (new balance_op($student->id))->credit(500);

        $instance1 = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'wallet'], '*', MUST_EXIST);
        $instance1->name = 'Monthly Plan';
        $instance1->cost = 100;
        $instance1->customint6 = 1;
        $DB->update_record('enrol', $instance1);
        $plugin->update_status($instance1, ENROL_INSTANCE_ENABLED);

        $instance2id = $plugin->add_instance($course, [
            'name' => 'Yearly Plan',
            'cost' => 900,
            'status' => ENROL_INSTANCE_ENABLED,
            'customint6' => 1,
        ]);
        $instance2 = $plugin->get_instance_by_id($instance2id)->get_instance();

        $this->setUser($student);
        $first = $plugin->enrol_page_hook($instance1);
        $second = $plugin->enrol_page_hook($instance2);

        $this->assertStringContainsString('wallet-pricing-wrapper', $first);
        $this->assertStringContainsString('Monthly Plan', $first);
        $this->assertStringContainsString('Yearly Plan', $first);
        $this->assertSame('', $second);
    }
}
