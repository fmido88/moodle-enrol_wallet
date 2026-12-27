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
 * Tests for referral program functionality.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2024 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_wallet;

use enrol_wallet\local\config;
use enrol_wallet\local\referral\code;
use enrol_wallet\local\referral\hold;
use enrol_wallet\local\utils\timedate;
use enrol_wallet\output\helper;
use enrol_wallet\output\referral_page;

/**
 * Tests for referral program.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2024 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversDefaultClass \enrol_wallet\observer
 */
final class referral_test extends \advanced_testcase {
    // Test for release referral gift is already existed in observer_test.

    /**
     * Test referral code generation and validation.
     * @covers \enrol_wallet\local\referral\code::get_code_record()
     * @covers \enrol_wallet\output\referral_page
     */
    public function test_generate_referral_code(): void {
        global $DB;
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();

        $this->assertSame(get_string('referral_not_enabled', 'enrol_wallet'), referral_page::get_blocked_reason($user));
        $this->assertFalse($DB->record_exists(code::TABLE, ['userid' => $user->id]));

        $this->enable_referral();

        $this->assertSame('', referral_page::get_blocked_reason($user));
        $this->assertNotSame('', referral_page::get_blocked_reason(guest_user()));

        $output = $this->render_page($user);

        $this->assertStringContainsString(get_string('noreferraldata', 'enrol_wallet'), $output);
        $this->assertTrue($DB->record_exists(code::TABLE, ['userid' => $user->id]));

        $codes[] = code::get_code_record($user->id)->code;

        // The email link has the site name and the sign up link, not the placeholders.
        $this->assertSame(1, preg_match('/href="(mailto:[^"]+)/', $output, $matches));
        $mail = rawurldecode(html_entity_decode($matches[1], ENT_QUOTES));
        $this->assertStringNotContainsString('{$a', $mail);
        $this->assertStringContainsString(format_string(get_site()->fullname), $mail);
        $this->assertStringContainsString('refcode=' . $codes[0], $mail);

        for ($i = 0; $i < 1000; $i++) {
            // Test that there is a unique code for each user.
            $user = $this->getDataGenerator()->create_user();
            $code = code::get_code_record($user->id)->code;
            $this->assertFalse(\in_array($code, $codes));
            $codes[] = $code;
        }
    }

    /**
     * Render the referral page of a user.
     * @param  \stdClass $user
     * @param  int       $page the page of the list of friends.
     * @return string
     */
    protected function render_page(\stdClass $user, int $page = 0): string {
        $url = \enrol_wallet\local\urls\pages::REFERRAL->url();

        return helper::get_wallet_renderer()->render(new referral_page($user, $url, $page));
    }

    /**
     * The invited friends, the gifts and the limit in the referral page.
     * @covers \enrol_wallet\output\referral_page
     */
    public function test_referral_page(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        $PAGE->set_url('/');
        $this->enable_referral(3);
        config::make()->currency = 'EGP';

        $generator = $this->getDataGenerator();
        $user = $generator->create_user(['firstname' => 'Host', 'lastname' => 'User']);
        $friend = $generator->create_user(['firstname' => 'First', 'lastname' => 'Friend']);
        $this->setUser($user);

        $invite = fn (string $username) => (new hold(0, (object)[
            'referrer' => $user->id, 'referred' => $username, 'amount' => 50,
        ]))->create();
        $gift = $invite($friend->username);
        $invite('deleteduser');

        $export = fn (\stdClass $user, int $page = 0): array => (new referral_page(
            $user,
            \enrol_wallet\local\urls\pages::REFERRAL->url(),
            $page
        ))->export_for_template(helper::get_wallet_renderer());

        // Nothing is received yet, so there is no date of the gift.
        $data = $export($user);
        $this->assertSame([get_string('unknownuser'), 'First Friend'], array_column($data['friends'], 'name'));
        $this->assertSame(['', ''], array_column($data['friends'], 'received'));
        $this->assertEquals([2, '0.00 EGP', '100.00 EGP', 3], array_column($data['cards'], 'value'));
        $this->assertTrue($data['canshare']);
        $this->assertSame('', $data['gift']);
        $this->assertSame('', $data['pagingbar']);
        $this->assertSame([], $data['problems']);

        // The friend sees the waiting gift only until it is received.
        $waiting = get_string('referral_holdgift', 'enrol_wallet', ['name' => 'Host User', 'amount' => '50.00 EGP']);
        $this->assertSame($waiting, $export($friend)['gift']);
        $gift->released = true;
        $gift->update();
        $this->assertSame('', $export($friend)['gift']);
        $data = $export($user);
        $this->assertNotSame('', $data['friends'][1]['received']);
        $this->assertEquals([2, '50.00 EGP', '50.00 EGP', 3], array_column($data['cards'], 'value'));

        // The limit is reached.
        $DB->set_field(code::TABLE, 'usetimes', 3, ['userid' => $user->id]);
        $this->assertFalse($export($user)['canshare']);
        $output = $this->render_page($user);
        $this->assertStringContainsString(get_string('mobile_referralfull', 'enrol_wallet'), $output);
        $this->assertStringNotContainsString('mailto:', $output);

        // The list has pages.
        for ($i = 0; $i < referral_page::PERPAGE; $i++) {
            $invite("friend$i");
        }
        $this->assertCount(referral_page::PERPAGE, $export($user)['friends']);
        $this->assertCount(2, $export($user, 1)['friends']);
        $this->assertStringContainsString(referral_page::PAGEPARAM . '=1', $this->render_page($user));

        // Without a gift there is nothing to share, and those who can fix it are told.
        config::make()->referral_amount = 0;
        $data = $export($user);
        $this->assertFalse($data['canshare']);
        $this->assertSame([], $data['problems']);
        $this->setAdminUser();
        set_config('registerauth', '');
        $this->assertCount(2, $export($user)['problems']);
    }

    /**
     * Test user deletion cleans up referral data.
     * @covers ::pre_user_delete
     */
    public function test_user_delete_cleans_referral(): void {
        global $DB;
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();

        // Create referral record.
        $record = [
            'userid'      => $user->id,
            'code'        => 'TESTCODE',
            'usetimes'    => 0,
            'timecreated' => timedate::time(),
        ];
        $DB->insert_record('enrol_wallet_referral', $record);

        // Create hold gift.
        $hold = [
            'referrer'    => $user->id,
            'referred'    => 'someuser',
            'amount'      => 50,
            'timecreated' => timedate::time(),
            'released'    => 0,
        ];
        $DB->insert_record('enrol_wallet_hold_gift', $hold);

        // Verify records exist.
        $this->assertTrue($DB->record_exists('enrol_wallet_referral', ['userid' => $user->id]));
        $this->assertTrue($DB->record_exists('enrol_wallet_hold_gift', ['referrer' => $user->id]));

        // Delete user - this should trigger enrol_wallet_pre_user_delete.
        delete_user($user);

        // Verify referral record is deleted.
        $this->assertFalse($DB->record_exists('enrol_wallet_referral', ['userid' => $user->id]));
    }

    /**
     * Helper function to enable referral.
     * @param  int   $maxusage
     * @param  float $amount
     * @param  array $plugins
     * @param  bool  $enable
     * @return void
     */
    protected function enable_referral(
        int $maxusage = 2,
        float $amount = 50,
        array $plugins = ['wallet'],
        bool $enable = true
    ) {
        $config = config::make();

        $config->referral_enabled = $enable;
        $config->referral_amount = $amount;
        $config->referral_max = $maxusage;
        $config->referral_plugins = implode(',', $plugins);
    }
}
