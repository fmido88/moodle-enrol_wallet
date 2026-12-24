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
use enrol_wallet\local\discounts\offers\offers_set;
use enrol_wallet\local\referral\code;
use enrol_wallet\local\referral\hold;
use enrol_wallet\local\utils\mobile as helper;
use enrol_wallet\local\wallet\balance_op;

/**
 * Tests of the wallet pages in the Moodle app.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\output\mobile
 * @covers     \enrol_wallet\local\utils\mobile
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_wallet\output\mobile::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_wallet\local\utils\mobile::class)]
final class mobile_test extends \advanced_testcase {
    /**
     * Prepare the wallet settings.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        config::make()->currency = 'EGP';
    }

    /**
     * Get the html of the wallet page.
     *
     * @param  array  $args
     * @return string
     */
    private function get_wallet_page(array $args = []): string {
        return mobile::mobile_wallet($args)['templates'][0]['html'];
    }

    /**
     * The page shows the wallet of the current user, whatever the app sends.
     */
    public function test_wallet_shows_own_data_only(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('enrol_wallet');
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $generator->create_wallet_balance(['userid' => $user->id, 'balance' => 150, 'nonrefundable' => 30]);
        $generator->create_wallet_balance(['userid' => $other->id, 'balance' => 912]);

        $this->setUser($user);
        $html = $this->get_wallet_page(['userid' => $other->id]);

        $this->assertStringContainsString('150.00 EGP', $html);
        $this->assertStringContainsString('+120.00 EGP', $html);
        $this->assertStringContainsString('+30.00 EGP', $html);
        $this->assertStringNotContainsString('912', $html);
    }

    /**
     * The balance of each category has its own line.
     */
    public function test_wallet_category_balance(): void {
        $category = $this->getDataGenerator()->create_category(['name' => 'Science {{danger}}']);
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('enrol_wallet')->create_wallet_balance([
            'userid'     => $user->id,
            'balance'    => 45,
            'categoryid' => $category->id,
        ]);

        $this->setUser($user);
        $data = mobile::get_balance_data();

        $this->assertTrue($data['hascategories']);
        $this->assertSame('45.00 EGP', $data['categories'][0]['total']);
        // The app compiles the page as a template, so a name must not bring its own expressions.
        $this->assertSame('Science danger', $data['categories'][0]['name']);
        $this->assertStringNotContainsString('{{', $this->get_wallet_page());
    }

    /**
     * The app compiles the page as a template where "@" starts a block, so an email address must be escaped.
     */
    public function test_wallet_email_in_description(): void {
        $user = $this->getDataGenerator()->create_user();
        (new balance_op($user->id))->credit(10, balance_op::OTHER, 0, 'Sent by someone@example.com');

        $this->setUser($user);
        $html = $this->get_wallet_page();

        $this->assertStringNotContainsString('@', $html);
        $this->assertStringContainsString('someone&#64;example.com', $html);
    }

    /**
     * The transactions are in pages, the newest first.
     */
    public function test_wallet_transactions_pages(): void {
        $user = $this->getDataGenerator()->create_user();

        for ($i = 1; $i <= mobile::PERPAGE + 1; $i++) {
            (new balance_op($user->id))->credit($i, balance_op::OTHER, 0, "Credit number $i.");
        }

        $this->setUser($user);
        $first = $this->get_wallet_page();
        $this->assertStringContainsString('Credit number 21.', $first);
        $this->assertStringNotContainsString('Credit number 1.', $first);
        $this->assertStringContainsString('{page: 1 }', $first);
        // The sign of an amount stays before the number in a right to left language.
        $this->assertStringContainsString('<bdi dir="ltr">+21.00 EGP</bdi>', $first);

        $second = $this->get_wallet_page(['page' => 1]);
        $this->assertStringContainsString('Credit number 1.', $second);
        $this->assertStringNotContainsString('Credit number 21.', $second);
        $this->assertStringContainsString('{page: 0 }', $second);
        $this->assertStringNotContainsString('{page: 2 }', $second);
    }

    /**
     * The offers page has the courses that the user can see, and the discounts on topping up only with the website link.
     */
    public function test_offers(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $getpage = fn($page = 0) => mobile::mobile_offers(['page' => $page])['templates'][0]['html'];
        $this->assertStringContainsString(get_string('mobile_nooffers', 'enrol_wallet'), $getpage());

        $wallet = \enrol_wallet_plugin::get_plugin();
        $add = function (string $name, array $fields, int $visible = 1) use ($wallet, $DB): void {
            $course = $this->getDataGenerator()->create_course(['fullname' => $name, 'visible' => $visible]);
            $id = $DB->get_field('enrol', 'id', ['courseid' => $course->id, 'enrol' => 'wallet'])
                ?: $wallet->add_instance($course);
            $DB->update_record('enrol', (object)($fields + ['id' => $id, 'status' => ENROL_INSTANCE_ENABLED]));
        };
        $offer = ['type' => 'time', 'discount' => 20, 'from' => time() - DAYSECS, 'to' => time() + DAYSECS];
        $add('Discounted {{course}}', ['cost' => 50, 'customtext3' => json_encode([1 => $offer])]);
        $add('Hidden course', ['cost' => 0], 0);
        $add('Normal course', ['cost' => 50]);

        for ($i = 1; $i <= mobile::PERPAGE; $i++) {
            $add("Free course number $i.", ['cost' => 0]);
        }

        config::make()->cashback = 1;
        config::make()->cashbackpercent = 5;
        config::make()->conditionaldiscount_apply = 1;
        $DB->insert_record('enrol_wallet_cond_discount', (object)[
            'cond' => 400, 'percent' => 25, 'category' => 0, 'timefrom' => 0, 'timeto' => 0, 'usermodified' => 2,
            'timecreated' => time(), 'timemodified' => time(),
        ]);

        $html = $getpage() . $getpage(1);
        $this->assertStringContainsString('Discounted course', $html);
        $this->assertStringContainsString(get_string('offers_upto', 'enrol_wallet', '20'), $html);
        $this->assertSame(mobile::PERPAGE, substr_count($html, 'Free course number '));
        $this->assertStringNotContainsString('Hidden course', $html);
        $this->assertStringNotContainsString('Normal course', $html);
        $this->assertSame(1, substr_count($html, get_string('cashback_desc', 'enrol_wallet', '5')));
        $this->assertStringNotContainsString('400 EGP', $html);

        config::make()->mobile_weblink = 1;
        $html = $getpage();
        $this->assertStringContainsString('400 EGP', $html);
        $this->assertStringContainsString('300 EGP', $html);

        // A course that the user is already in has no price or discount.
        $enrolled = '>' . get_string('mobile_enrolled', 'enrol_wallet') . '<';
        $this->assertStringNotContainsString($enrolled, $html);
        $courseid = $DB->get_field('course', 'id', ['fullname' => 'Discounted {{course}}'], MUST_EXIST);
        $this->getDataGenerator()->enrol_user($user->id, $courseid);
        $html = $getpage() . $getpage(1);
        $this->assertSame(1, substr_count($html, $enrolled));
        $this->assertStringNotContainsString(get_string('offers_upto', 'enrol_wallet', '20'), $html);
    }

    /**
     * The conditions of a set of offers are a readable sentence for each case.
     */
    public function test_offers_set_wording(): void {
        $course = $this->getDataGenerator()->create_course();
        $time = ['type' => 'time', 'from' => time() - DAYSECS, 'to' => time() + DAYSECS];
        $set = static fn(string $op, array ...$sub): array => ['type' => 'set', 'op' => $op, 'sub' => $sub];
        $describe = static function (array $offer) use ($course): string {
            $offer = json_decode(json_encode($offer + ['discount' => 20]));
            $html = helper::clean_list((new offers_set($offer, $course->id))->get_description());

            return preg_replace('/ ?if you purchase[^<]*/', 'TIME', $html);
        };

        $two = '<ul><li>TIME</li><li>TIME</li></ul>';
        $this->assertSame("20% DISCOUNT with all of these conditions:$two", $describe($set('AND', $time, $time)));
        $this->assertSame("20% DISCOUNT with any of these conditions:$two", $describe($set('OR', $time, $time)));

        // One condition needs no list, at any level.
        $this->assertSame('20% DISCOUNTTIME', $describe($set('AND', $time)));
        $this->assertSame('20% DISCOUNTTIME', $describe($set('AND', $set('OR', $time))));
        $nested = $set('AND', $set('AND', $set('OR', $set('AND', $time, $time), $set('AND', $time))));
        $this->assertSame(
            "20% DISCOUNT with any of these conditions:<ul><li>All of these conditions:$two</li><li>TIME</li></ul>",
            $describe($nested)
        );
    }

    /**
     * Only well closed lists stay in the texts of the app.
     */
    public function test_clean_list(): void {
        $html = '<b>a</b> &lt;b&gt;<ul class="x"><li onclick="y">c<br>{{d}}</li></ul>';
        $this->assertSame('a &lt;b&gt;<ul><li>c d</li></ul>', helper::clean_list($html));
        $this->assertSame('a b', helper::clean_list('a</li> <ul>b'));
        $this->assertSame('a b', helper::clean_list('<ul><li>a </ul></li>b'));
        $this->assertSame('', helper::clean_list(null));
    }

    /**
     * Guests have no wallet in the app.
     */
    public function test_guest(): void {
        $this->setGuestUser();
        $this->assertSame(['disabled' => true], mobile::mobile_init_wallet());

        $this->expectException(\moodle_exception::class);
        mobile::mobile_wallet();
    }

    /**
     * The link to the site is displayed only when the setting allows it.
     */
    public function test_website_link(): void {
        $this->setUser($this->getDataGenerator()->create_user());

        $this->assertStringNotContainsString('wallet.php', $this->get_wallet_page());

        config::make()->mobile_weblink = 1;
        $this->assertStringContainsString('/enrol/wallet/wallet.php', $this->get_wallet_page());
    }

    /**
     * How the app enrols follows the settings, and everything is off by default.
     */
    public function test_enrolment_handler(): void {
        global $CFG;

        $getaddons = static function () use ($CFG): array {
            $addons = [];
            require($CFG->dirroot . '/enrol/wallet/db/mobile.php');

            return $addons['enrol_wallet']['handlers'];
        };

        $this->assertNull(helper::get_enrolment_action());
        $this->assertArrayNotHasKey('enrol', $getaddons());
        $this->assertArrayHasKey('wallet', $getaddons());

        config::make()->mobile_weblink = 1;
        $this->assertSame('browser', $getaddons()['enrol']['enrolmentAction']);
        $this->assertArrayNotHasKey('method', $getaddons()['enrol']);

        config::make()->mobile_spend = 1;
        $this->assertSame('self', $getaddons()['enrol']['enrolmentAction']);
        $this->assertSame('mobile_enrol', $getaddons()['enrol']['method']);
    }

    /**
     * The methods of the app return what the app service accepts.
     */
    public function test_app_service(): void {
        global $CFG;
        require_once($CFG->dirroot . '/webservice/tests/helpers.php');

        $this->setUser($this->getDataGenerator()->create_user());

        foreach (['mobile_init_wallet', 'mobile_wallet', 'mobile_offers', 'mobile_enrol'] as $method) {
            $result = \tool_mobile\external::get_content('enrol_wallet', $method, [['name' => 'userid', 'value' => 1]]);
            $result = \core_external\external_api::clean_returnvalue(\tool_mobile\external::get_content_returns(), $result);
            $this->assertArrayHasKey('templates', $result);
        }

        $this->assertStringContainsString('const WALLET_STRINGS = {', $result['javascript']);
        $this->assertStringContainsString('enrol_wallet_mobile_enrol', $result['javascript']);
        $this->assertStringNotContainsString('[[mobile_', $result['javascript']);
    }

    /**
     * The referral page is there only if it is enabled, and shows only the referrals of the current user.
     */
    public function test_referral(): void {
        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $friend = $generator->create_user(['firstname' => 'Invited', 'lastname' => 'Friend']);
        $other = $generator->create_user(['firstname' => 'Someone', 'lastname' => 'Else']);
        $this->setUser($user);
        $config = config::make();
        $config->referral_enabled = 0;
        $config->referral_amount = 20;
        $config->referral_max = 2;
        $hasbutton = fn() => str_contains(mobile::mobile_wallet()['templates'][0]['html'], 'method="mobile_referral"');
        $this->assertFalse($hasbutton());

        $config->referral_enabled = 1;
        $this->assertTrue($hasbutton());

        $record = code::get_code_record($user->id);
        $hold = fn($referrer, $referred) => (new hold(0, (object)[
            'referrer' => $referrer->id, 'referred' => $referred->username, 'amount' => 20,
        ]))->create();
        $hold($user, $friend);
        $hold($friend, $other);

        $page = mobile::mobile_referral();
        $html = $page['templates'][0]['html'];
        $this->assertStringContainsString($record->code, $html);
        $this->assertStringContainsString('Invited Friend', $html);
        $this->assertStringNotContainsString('Someone Else', $html);
        $this->assertStringContainsString(get_string('referral_hold', 'enrol_wallet'), $html);
        $this->assertStringContainsString(get_string('mobile_referralremain', 'enrol_wallet', 2), $html);
        $this->assertStringContainsString('refcode%3D' . $record->code, $html);
        $this->assertStringContainsString('walletCopyReferral', $page['javascript']);

        // The invited user sees the gift that waits.
        $this->setUser($friend);
        $gift = get_string('mobile_referralgift', 'enrol_wallet', '20.00 EGP');
        $this->assertStringContainsString($gift, mobile::mobile_referral()['templates'][0]['html']);

        // No sharing after the limit.
        $this->setUser($user);
        $record->usetimes = 2;
        $record->update();
        $html = mobile::mobile_referral()['templates'][0]['html'];
        $this->assertStringNotContainsString('walletCopyReferral', $html);
        $this->assertStringContainsString(get_string('mobile_referralfull', 'enrol_wallet'), $html);

        $config->referral_enabled = 0;
        $this->expectException(\moodle_exception::class);
        mobile::mobile_referral();
    }
}
