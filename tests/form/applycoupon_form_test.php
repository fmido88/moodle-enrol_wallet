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
 * Apply coupon form tests with actual form submission and validation.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2024 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_wallet\form;

use context_course;
use enrol_wallet\local\config;
use enrol_wallet\local\coupons\generator;
use enrol_wallet\local\coupons\types\category;
use enrol_wallet\local\coupons\types\enrol;
use enrol_wallet\local\coupons\types\fixed;
use enrol_wallet\local\coupons\types\percent;
use enrol_wallet\local\utils\testing;
use enrol_wallet\local\wallet\balance;
use moodle_url;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/enrol/wallet/lib.php');
require_once($CFG->dirroot . '/enrol/wallet/tests/generator/lib.php');

/**
 * Apply coupon form tests with actual form submission and validation.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2024 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversDefaultClass \enrol_wallet\form\applycoupon
 */
final class applycoupon_form_test extends \advanced_testcase {
    /**
     * Test form definition creates valid form structure.
     * @covers ::definition
     */
    public function test_form_definition(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        // Create a course and instance.
        $course = $this->getDataGenerator()->create_course();
        $instance = testing::get_generator()->create_instance($course->id);

        // Create custom data for the form.
        $customdata = [
            'instance' => (object)[
                'id'       => $instance->id,
                'courseid' => $course->id,
            ],
            'url' => '/enrol/index.php?id=' . $course->id,
        ];

        // Create the form.
        $form = new applycoupon_form(null, $customdata);

        // If we get here, the form was defined successfully.
        $this->assertInstanceOf(applycoupon_form::class, $form);
    }

    /**
     * Test form validation with valid fixed coupon.
     * @covers ::validation
     */
    public function test_validation_valid_fixed_coupon(): void {
        global $DB;
        $this->resetAfterTest();

        // Enable all coupon types.
        config::make()->coupons = implode(',', [
            fixed::TYPE,
            percent::TYPE,
            enrol::TYPE,
            category::TYPE,
        ]);

        // Create a user.
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        // Create a fixed coupon.
        $couponcode = 'TESTFIXED123';
        generator::create_coupon_record(
            code: $couponcode,
            type: 'fixed',
            value: 50,
            maxusage: 10
        );

        // Create a course and instance.
        $course = $this->getDataGenerator()->create_course();
        $instance = testing::get_generator()->create_instance($course->id);

        // Create the form.
        $customdata = [
            'instance' => (object)[
                'id'       => $instance->id,
                'courseid' => $course->id,
            ],
        ];
        $form = new applycoupon_form(null, $customdata);

        // Mock form submission data.
        $data = [
            'coupon'     => $couponcode,
            'instanceid' => $instance->id,
            'courseid'   => $course->id,
        ];

        // Validate the data.
        $errors = $form->validation($data, []);

        // Should have no errors.
        $this->assertEmpty($errors);
    }

    /**
     * Test form validation with valid percent coupon.
     * @covers ::validation
     */
    public function test_validation_valid_percent_coupon(): void {
        global $DB;
        $this->resetAfterTest();

        // Enable all coupon types.
        config::make()->coupons = implode(',', [
            fixed::TYPE,
            percent::TYPE,
            enrol::TYPE,
            category::TYPE,
        ]);

        // Create a user.
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        // Create a percent coupon.
        $couponcode = 'TESTPERCENT20';
        generator::create_coupon_record(
            code: $couponcode,
            type: 'percent',
            value: 20,
            maxusage: 10
        );

        // Create a course and instance.
        $course = $this->getDataGenerator()->create_course();
        $instance = testing::get_generator()->create_instance($course->id);

        // Create the form.
        $customdata = [
            'instance' => (object)[
                'id'       => $instance->id,
                'courseid' => $course->id,
            ],
        ];
        $form = new applycoupon_form(null, $customdata);

        // Mock form submission data.
        $data = [
            'coupon'     => $couponcode,
            'instanceid' => $instance->id,
            'courseid'   => $course->id,
        ];

        // Validate the data.
        $errors = $form->validation($data, []);

        // Should have no errors.
        $this->assertEmpty($errors);
    }

    /**
     * Test form validation with invalid coupon.
     * @covers ::validation
     */
    public function test_validation_invalid_coupon(): void {
        $this->resetAfterTest();

        // Create a user.
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        // Create a course and instance.
        $course = $this->getDataGenerator()->create_course();
        $instance = testing::get_generator()->create_instance($course->id);

        // Create the form.
        $customdata = [
            'instance' => (object)[
                'id'       => $instance->id,
                'courseid' => $course->id,
            ],
        ];
        $form = new applycoupon_form(null, $customdata);

        // Mock form submission data with non-existent coupon.
        $data = [
            'coupon'     => 'INVALIDCODE',
            'instanceid' => $instance->id,
            'courseid'   => $course->id,
        ];

        // Validate the data.
        $errors = $form->validation($data, []);

        // Should have error.
        $this->assertNotEmpty($errors);
        $this->assertArrayHasKey('applycoupon', $errors);
    }

    /**
     * Test form validation with expired coupon.
     * @covers ::validation
     */
    public function test_validation_expired_coupon(): void {
        global $DB;
        $this->resetAfterTest();

        // Enable all coupon types.
        config::make()->coupons = implode(',', [
            fixed::TYPE,
            percent::TYPE,
            enrol::TYPE,
            category::TYPE,
        ]);

        // Create a user.
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        // Create an expired coupon.
        $couponcode = 'EXPIRED123';
        $expiredtime = time() - DAYSECS;
        generator::create_coupon_record(
            code: $couponcode,
            type: 'fixed',
            value: 50,
            maxusage: 10,
            validto: $expiredtime
        );

        // Create a course and instance.
        $course = $this->getDataGenerator()->create_course();
        $instance = testing::get_generator()->create_instance($course->id);

        // Create the form.
        $customdata = [
            'instance' => (object)[
                'id'       => $instance->id,
                'courseid' => $course->id,
            ],
        ];
        $form = new applycoupon_form(null, $customdata);

        // Mock form submission data.
        $data = [
            'coupon'     => $couponcode,
            'instanceid' => $instance->id,
            'courseid'   => $course->id,
        ];

        // Validate the data.
        $errors = $form->validation($data, []);

        // Should have error for expired coupon.
        $this->assertNotEmpty($errors);
    }

    /**
     * Test form validation with max usage exceeded coupon.
     * @covers ::validation
     */
    public function test_validation_max_usage_exceeded(): void {
        global $DB;
        $this->resetAfterTest();

        // Enable all coupon types.
        config::make()->coupons = implode(',', [
            fixed::TYPE,
            percent::TYPE,
            enrol::TYPE,
            category::TYPE,
        ]);

        // Create a user.
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        // Create a coupon with max usage 1.
        $couponcode = 'MAXUSE1';
        generator::create_coupon_record(
            code: $couponcode,
            type: 'fixed',
            value: 50,
            maxusage: 1
        );

        // Mark the coupon as used once.
        $DB->insert_record('enrol_wallet_coupons_usage', [
            'code'        => $couponcode,
            'userid'      => $user->id,
            'timecreated' => time(),
        ]);

        // Create a course and instance.
        $course = $this->getDataGenerator()->create_course();
        $instance = testing::get_generator()->create_instance($course->id);

        // Create the form.
        $customdata = [
            'instance' => (object)[
                'id'       => $instance->id,
                'courseid' => $course->id,
            ],
        ];
        $form = new applycoupon_form(null, $customdata);

        // Mock form submission data.
        $formdata = [
            'coupon'     => $couponcode,
            'instanceid' => $instance->id,
            'courseid'   => $course->id,
        ];

        // Validate the data.
        $errors = $form->validation($formdata, []);

        // Should have error for max usage exceeded.
        $this->assertNotEmpty($errors);
    }

    /**
     * Test form validation for course module area.
     * @covers ::validation
     */
    public function test_validation_cm_area(): void {
        global $DB;
        $this->resetAfterTest();

        // Enable all coupon types.
        config::make()->coupons = implode(',', [
            fixed::TYPE,
            percent::TYPE,
            enrol::TYPE,
            category::TYPE,
        ]);

        // Create a user.
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        // Create a fixed coupon.
        $couponcode = 'TESTCM123';
        generator::create_coupon_record(
            code: $couponcode,
            type: 'fixed',
            value: 50,
            maxusage: 10
        );

        // Create a course and module.
        $course = $this->getDataGenerator()->create_course();
        $module = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);
        $cm = get_coursemodule_from_instance('assign', $module->id, $course->id);

        // Create the form with cmid.
        $customdata = [
            'instance' => (object)[
                'cmid'     => $cm->id,
                'courseid' => $course->id,
            ],
        ];
        $form = new applycoupon_form(null, $customdata);

        // Mock form submission data.
        $formdata = [
            'coupon'   => $couponcode,
            'cmid'     => $cm->id,
            'courseid' => $course->id,
        ];

        // Validate the data.
        $errors = $form->validation($formdata, []);

        // Should have no errors.
        $this->assertEmpty($errors);
    }

    /**
     * Test form validation for section area.
     * @covers ::validation
     */
    public function test_validation_section_area(): void {
        global $DB;
        $this->resetAfterTest();

        // Enable all coupon types.
        config::make()->coupons = implode(',', [
            fixed::TYPE,
            percent::TYPE,
            enrol::TYPE,
            category::TYPE,
        ]);

        // Create a user.
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        // Create a fixed coupon.
        $couponcode = 'TESTSECTION123';
        generator::create_coupon_record(
            code: $couponcode,
            type: 'fixed',
            value: 50,
            maxusage: 10
        );

        // Create a course.
        $course = $this->getDataGenerator()->create_course();
        $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 0]);

        // Create the form with sectionid.
        $customdata = [
            'instance' => (object)[
                'sectionid' => $section->id,
                'courseid'  => $course->id,
            ],
        ];
        $form = new applycoupon_form(null, $customdata);

        // Mock form submission data.
        $formdata = [
            'coupon'    => $couponcode,
            'sectionid' => $section->id,
            'courseid'  => $course->id,
        ];

        // Validate the data.
        $errors = $form->validation($formdata, []);

        // Should have no errors.
        $this->assertEmpty($errors);
    }

    /**
     * Test form validation for topup area (no instance).
     * @covers ::validation
     */
    public function test_validation_topup_area(): void {
        global $DB;
        $this->resetAfterTest();

        // Enable all coupon types.
        config::make()->coupons = implode(',', [
            fixed::TYPE,
            percent::TYPE,
            enrol::TYPE,
            category::TYPE,
        ]);

        // Create a user.
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        // Create a fixed coupon.
        $couponcode = 'TESTTOPUP123';
        generator::create_coupon_record(
            code: $couponcode,
            type: 'fixed',
            value: 50,
            maxusage: 10
        );

        // Create the form without instance (topup).
        $customdata = [
            'instance' => (object)[
                'courseid' => SITEID,
            ],
        ];
        $form = new applycoupon_form(null, $customdata);

        // Mock form submission data.
        $formdata = [
            'coupon' => $couponcode,
        ];

        // Validate the data.
        $errors = $form->validation($formdata, []);

        // Should have no errors.
        $this->assertEmpty($errors);
    }

    /**
     * Test process_coupon_data with fixed coupon.
     * @covers ::process_coupon_data
     */
    public function test_process_fixed_coupon(): void {
        global $DB;
        $this->resetAfterTest();

        // Enable all coupon types.
        config::make()->coupons = implode(',', [
            fixed::TYPE,
            percent::TYPE,
            enrol::TYPE,
            category::TYPE,
        ]);

        // Create a user.
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        // Create a fixed coupon.
        $couponcode = 'FIXED50';
        generator::create_coupon_record(
            code: $couponcode,
            type: 'fixed',
            value: 50,
            maxusage: 10
        );

        // Create a course and instance.
        $course = $this->getDataGenerator()->create_course();
        $instance = testing::get_generator()->create_instance($course->id);

        // Create the form.
        $customdata = [
            'instance' => (object)[
                'id'       => $instance->id,
                'courseid' => $course->id,
            ],
        ];
        $form = new applycoupon_form(null, $customdata);

        // Set up form data.
        $data = (object)[
            'coupon'     => $couponcode,
            'instanceid' => $instance->id,
            'courseid'   => $course->id,
            'cancel'     => false,
        ];

        // Process the coupon data.
        $result = $form->process_coupon_data($data);

        // Should return a URL for redirect.
        $this->assertInstanceOf(\core\url::class, $result);
    }

    /**
     * Test process_coupon_data with cancel.
     * @covers ::process_coupon_data
     */
    public function test_process_cancel(): void {
        $this->resetAfterTest();

        // Create a user.
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        // Create a course and instance.
        $course = $this->getDataGenerator()->create_course();
        $instance = testing::get_generator()->create_instance($course->id);

        // Create the form.
        $customdata = [
            'instance' => (object)[
                'id'       => $instance->id,
                'courseid' => $course->id,
            ],
            'url' => '/enrol/index.php?id=' . $course->id,
        ];
        $form = new applycoupon_form(null, $customdata);

        // Set up form data with cancel.
        $data = (object)[
            'coupon'     => 'SOMECODE',
            'instanceid' => $instance->id,
            'courseid'   => $course->id,
            'cancel'     => true,
        ];

        // Process the coupon data.
        try {
            $form->process_coupon_data($data);
            // Redirection Exception.
            $this->assertTrue(false); // Should not reach.
        } catch (\moodle_exception $e) {
            // Expected redirect exception.
            $this->assertStringContainsStringIgnoringCase('Redirect', $e->getMessage());
        }
    }

    /**
     * Test process_coupon_data with empty coupon.
     * @covers ::process_coupon_data
     */
    public function test_process_empty_coupon(): void {
        $this->resetAfterTest();

        // Create a user.
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        // Create a course and instance.
        $course = $this->getDataGenerator()->create_course();
        $instance = testing::get_generator()->create_instance($course->id);

        // Create the form.
        $customdata = [
            'instance' => (object)[
                'id'       => $instance->id,
                'courseid' => $course->id,
            ],
        ];
        $form = new applycoupon_form(null, $customdata);

        // Set up form data with empty coupon.
        $formdata = (object)[
            'coupon'     => '',
            'instanceid' => $instance->id,
            'courseid'   => $course->id,
            'cancel'     => false,
            'url'        => '/enrol/index.php?id=' . $course->id . '&error=old',
        ];

        // Process the coupon data.
        $result = $form->process_coupon_data($formdata);

        // Back to the same page with a message.
        $this->assertInstanceOf(moodle_url::class, $result);
        $this->assertSame('/enrol/index.php?id=' . $course->id, $result->out_as_local_url(false));
        $this->assert_only_notification(get_string('coupon_empty', 'enrol_wallet'));
    }

    /**
     * Test get_form_identifier with instance id.
     * @covers ::get_form_identifier
     */
    public function test_get_form_identifier_with_instance(): void {
        $this->resetAfterTest();

        // Create a course and instance.
        $course = $this->getDataGenerator()->create_course();
        $instance = testing::get_generator()->create_instance($course->id);

        // Create the form.
        $customdata = [
            'instance' => (object)[
                'id'       => $instance->id,
                'courseid' => $course->id,
            ],
        ];
        $form = new applycoupon_form(null, $customdata);

        // The form should be created successfully with unique identifier.
        $this->assertInstanceOf(applycoupon_form::class, $form);
    }

    /**
     * Test get_form_identifier with cmid.
     * @covers ::get_form_identifier
     */
    public function test_get_form_identifier_with_cmid(): void {
        $this->resetAfterTest();

        // Create a course and module.
        $course = $this->getDataGenerator()->create_course();
        $module = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);
        $cm = get_coursemodule_from_instance('assign', $module->id, $course->id);

        // Create the form.
        $customdata = [
            'instance' => (object)[
                'cmid'     => $cm->id,
                'courseid' => $course->id,
            ],
        ];
        $form = new applycoupon_form(null, $customdata);

        // The form should be created successfully with unique identifier.
        $this->assertInstanceOf(applycoupon_form::class, $form);
    }

    /**
     * Test get_form_identifier with sectionid.
     * @covers ::get_form_identifier
     */
    public function test_get_form_identifier_with_sectionid(): void {
        global $DB;
        $this->resetAfterTest();

        // Create a course.
        $course = $this->getDataGenerator()->create_course();
        $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 0]);

        // Create the form.
        $customdata = [
            'instance' => (object)[
                'sectionid' => $section->id,
                'courseid'  => $course->id,
            ],
        ];
        $form = new applycoupon_form(null, $customdata);

        // The form should be created successfully with unique identifier.
        $this->assertInstanceOf(applycoupon_form::class, $form);
    }

    /**
     * Test the submission through action page.
     * @covers ::process_coupon_data
     * @covers ::validation
     * @return void
     */
    public function test_coupon_action_page(): void {
        global $CFG, $PAGE;
        $this->resetAfterTest();
        config::make()->coupons = implode(',', [
            fixed::TYPE,
            category::TYPE,
        ]);
        // Create a user.
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        // Create a course and instance.
        $course = $this->getDataGenerator()->create_course();
        $instance = testing::get_generator()->create_instance($course->id, false, 30);

        $_POST['instanceid'] = $instance->id;
        $_POST['courseid'] = $instance->courseid;
        $_POST['submitcoupon'] = true;
        $_POST['sesskey'] = sesskey();

        $couponcode = 'TeStingCode251';
        $record = generator::create_coupon_record(
            code: $couponcode,
            type: 'fixed',
            value: 50.0,
            maxusage: 10
        );

        $_POST['coupon'] = $couponcode;
        $redirect = null;
        include("{$CFG->dirroot}/enrol/wallet/actions/coupon_action.php");

        $this->assertInstanceOf(moodle_url::class, $redirect);
        $this->assertEmpty($redirect->param('error'), $redirect->param('error') ?? '');
        $this->assertTrue(is_enrolled(context_course::instance($course->id), $user));

        $ba = new balance();
        $this->assertEquals(20, $ba->get_total_balance());
    }

    /**
     * Top up with a fixed coupon from the wallet page: the form sends no enrolment instance.
     * @covers ::process_coupon_data
     */
    public function test_coupon_action_page_topup_fixed(): void {
        $this->resetAfterTest();
        config::make()->coupons = implode(',', [fixed::TYPE, category::TYPE]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        generator::create_coupon_record(code: 'TOPUPFIXED', type: 'fixed', value: 40.0, maxusage: 10);

        $redirect = $this->submit_topup_coupon('TOPUPFIXED');

        $this->assertEmpty($redirect->param('error'), $redirect->param('error') ?? '');
        $this->assertEquals(40, (new balance($user->id))->get_main_balance());
    }

    /**
     * Top up with a category coupon from the wallet page: the value goes to the balance of the category.
     * @covers ::process_coupon_data
     */
    public function test_coupon_action_page_topup_category(): void {
        $this->resetAfterTest();
        config::make()->coupons = implode(',', [fixed::TYPE, category::TYPE]);
        config::make()->catbalance = 1;
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $cat = $this->getDataGenerator()->create_category();
        generator::create_coupon_record(code: 'TOPUPCAT', type: 'category', value: 30.0, maxusage: 10, category: $cat->id);

        $redirect = $this->submit_topup_coupon('TOPUPCAT');

        $this->assertEmpty($redirect->param('error'), $redirect->param('error') ?? '');
        $balance = new balance($user->id, $cat->id);
        $this->assertEquals(30, $balance->get_cat_balance($cat->id));
        $this->assertEquals(0, $balance->get_main_balance());
    }

    /**
     * A request without the session key of the user, like a link from another site, applies nothing.
     * @covers ::process_coupon_data
     */
    public function test_coupon_action_page_needs_sesskey(): void {
        $this->resetAfterTest();
        config::make()->coupons = implode(',', [fixed::TYPE, category::TYPE]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        generator::create_coupon_record(code: 'TOPUPFIXED', type: 'fixed', value: 40.0, maxusage: 10);

        try {
            $this->submit_topup_coupon('TOPUPFIXED', 'wrongkey');
            $this->fail('The coupon was applied with a wrong session key.');
        } catch (\moodle_exception $e) {
            $this->assertSame('invalidsesskey', $e->errorcode);
        } finally {
            $_POST = [];
        }

        $this->assertEquals(0, (new balance($user->id))->get_main_balance());
    }

    /**
     * An empty code, or one with nothing that can be in a code, returns to the page of the form with a message.
     * @covers ::process_coupon_data
     */
    public function test_coupon_action_page_empty_code(): void {
        $this->resetAfterTest();
        config::make()->coupons = implode(',', [fixed::TYPE, category::TYPE]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        foreach (['', '   ', '--', "\u{0634}\u{0644}"] as $code) {
            $redirect = $this->submit_topup_coupon($code);
            $this->assertSame('/enrol/wallet/wallet.php', $redirect->out_as_local_url(false));
            $this->assert_only_notification(get_string('coupon_empty', 'enrol_wallet'));
        }
        // It is not a wrong try.
        $this->assertNull(get_user_preferences('enrol_wallet_couponfails', null, $user->id));
    }

    /**
     * A code typed with Arabic or Persian digits is accepted.
     * @covers ::process_coupon_data
     */
    public function test_coupon_action_page_arabic_digits(): void {
        $this->resetAfterTest();
        config::make()->coupons = implode(',', [fixed::TYPE, category::TYPE]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        generator::create_coupon_record(code: '1234', type: 'fixed', value: 40.0, maxusage: 10);
        generator::create_coupon_record(code: 'AB56', type: 'fixed', value: 5.0, maxusage: 10);

        $redirect = $this->submit_topup_coupon("\u{0661}\u{0662}\u{0663}\u{0664}");
        $this->assertEmpty($redirect->param('error'), $redirect->param('error') ?? '');
        $redirect = $this->submit_topup_coupon("AB\u{06F5}\u{06F6}");
        $this->assertEmpty($redirect->param('error'), $redirect->param('error') ?? '');

        $this->assertEquals(45, (new balance($user->id))->get_main_balance());
    }

    /**
     * The message of a code that does not exist has the reason.
     * @covers ::process_coupon_data
     */
    public function test_coupon_action_page_wrong_code(): void {
        $this->resetAfterTest();
        config::make()->coupons = implode(',', [fixed::TYPE, category::TYPE]);
        $this->setUser($this->getDataGenerator()->create_user());

        $this->submit_topup_coupon('NOSUCHCODE');

        $reason = get_string('coupon_notexist', 'enrol_wallet');
        $this->assert_only_notification(get_string('coupon_applyerror', 'enrol_wallet', $reason));
    }

    /**
     * Check that one message is waiting for the user, and remove it.
     * @param string $expected
     */
    protected function assert_only_notification(string $expected): void {
        $messages = array_map(static fn($notification) => $notification->get_message(), \core\notification::fetch());
        $this->assertSame([$expected], $messages);
    }

    /**
     * Submit a coupon through the action page the way the top up form of the wallet page does.
     * @param string $code
     * @param string|null $sesskey null for the session key of the current user
     * @return moodle_url the address the page redirects to
     */
    protected function submit_topup_coupon(string $code, ?string $sesskey = null): moodle_url {
        global $CFG, $PAGE;
        $_POST = [
            'coupon'       => $code,
            'submitcoupon' => 1,
            'url'          => '/enrol/wallet/wallet.php',
            'sesskey'      => $sesskey ?? sesskey(),
        ];
        $redirect = null;
        include("{$CFG->dirroot}/enrol/wallet/actions/coupon_action.php");
        $_POST = [];
        $this->assertInstanceOf(moodle_url::class, $redirect);
        return $redirect;
    }
}
