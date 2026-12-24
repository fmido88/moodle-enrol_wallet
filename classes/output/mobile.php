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

use core\exception\moodle_exception;
use core_course_category;
use core_user;
use enrol_wallet\local\config;
use enrol_wallet\local\discounts\offers;
use enrol_wallet\local\referral\code;
use enrol_wallet\local\referral\hold;
use enrol_wallet\local\urls\pages;
use enrol_wallet\local\utils\mobile as helper;
use enrol_wallet\local\utils\mobile_transfer as transfer;
use enrol_wallet\local\wallet\balance;
use moodle_url;

/**
 * The pages of the wallet in the Moodle app. They only ever show the wallet of the current user.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile {
    /**
     * Transactions in one page.
     * @var int
     */
    public const PERPAGE = 20;

    /**
     * Init of the main menu entry: not for guests.
     *
     * @param  array $args arguments from the app
     * @return array
     */
    public static function mobile_init_wallet(array $args = []): array {
        return isloggedin() && !isguestuser() ? [] : ['disabled' => true];
    }

    /**
     * The wallet page: the balance and the transactions.
     *
     * @param  array $args arguments from the app: page (of the transactions, from 0)
     * @return array
     */
    public static function mobile_wallet(array $args = []): array {
        global $OUTPUT;

        if (!isloggedin() || isguestuser()) {
            throw new moodle_exception('noguest');
        }

        $page = max(0, (int)($args['page'] ?? 0));
        [$transactions, $hasolder] = self::get_transactions($page);

        $data = self::get_balance_data() + [
            'firstpage'       => $page === 0,
            'transactions'    => $transactions,
            'hastransactions' => !empty($transactions),
            'hasolder'        => $hasolder,
            'hasnewer'        => $page > 0,
            'olderpage'       => $page + 1,
            'newerpage'       => $page - 1,
            'cancoupon'       => $page === 0 && helper::can_use_coupons(),
            'hasoffers'       => $page === 0,
            'cantransfer'     => $page === 0 && transfer::is_allowed(),
            'canrefer'        => $page === 0 && self::can_refer(),
        ];
        $files = ['/enrol/wallet/mobile/refresh.js'];
        $names = [];

        if ($data['cancoupon']) {
            $files[] = '/enrol/wallet/mobile/wallet.js';
            $names = ['couponapply', 'couponcode', 'couponerror', 'couponuse'];
        }
        $script = helper::get_script($files, $names);

        return helper::page($OUTPUT->render_from_template('enrol_wallet/mobile_wallet', $data), $script);
    }

    /**
     * The page that sends balance to another user.
     *
     * @param  array $args arguments from the app
     * @return array
     */
    public static function mobile_transfer(array $args = []): array {
        global $OUTPUT;

        if (!transfer::is_allowed()) {
            throw new moodle_exception('transfer_notenabled', 'enrol_wallet');
        }

        $balance = new balance();
        $balances = [[
            'id'     => 0,
            'name'   => get_string('mobile_mainbalance', 'enrol_wallet'),
            'amount' => helper::format_amount((float)$balance->get_main_balance()),
        ]];

        foreach ($balance->catenabled ? $balance->get_balance_details()->catbalance ?? [] : [] as $id => $unused) {
            if ($category = core_course_category::get($id, IGNORE_MISSING, true)) {
                $balances[] = [
                    'id'     => (int)$id,
                    'name'   => helper::clean_text($category->get_nested_name(false)),
                    'amount' => helper::format_amount((float)$balance->get_cat_balance($id)),
                ];
            }
        }

        $config = config::make();
        $receivers = transfer::get_receivers();
        $fee = $receivers === null ? (float)$config->transferpercent : 0;
        $feename = $config->transferfee_from === 'receiver' ? 'mobile_transferfeereceiver' : 'mobile_transferfeesender';
        $minimum = (float)$config->mintransfer;
        $data = [
            'balances'      => $balances,
            'hascategories' => \count($balances) > 1,
            'hasreceivers'  => $receivers !== null,
            'receivers'     => array_map(
                fn($email, $name) => ['email' => $email, 'name' => helper::clean_text($name)],
                array_keys($receivers ?? []),
                $receivers ?? []
            ),
            'fee'           => $fee > 0 ? get_string($feename, 'enrol_wallet', $fee) : '',
            'minimum'       => $minimum > 0 ? get_string('mintransfer', 'enrol_wallet', helper::format_amount($minimum)) : '',
        ];
        $script = helper::get_script(['/enrol/wallet/mobile/transfer.js'], [
            'transfercredit', 'transferdebit', 'transferempty', 'transfererror', 'transfernoanswer',
            'transfersend',
        ], ['transfertitle' => get_string('transferpage', 'enrol_wallet')]);
        $page = helper::page($OUTPUT->render_from_template('enrol_wallet/mobile_transfer', $data), $script);
        $page['otherdata'] = ['email' => '', 'amount' => '', 'category' => '0'];

        return $page;
    }

    /**
     * Can the current user invite others? Not for parents, as on the website.
     * @return bool
     */
    protected static function can_refer(): bool {
        global $CFG, $USER;
        $config = config::make();

        if (!isloggedin() || isguestuser() || empty($config->referral_enabled) || (float)$config->referral_amount <= 0) {
            return false;
        }

        if (!file_exists("$CFG->dirroot/auth/parent/auth.php")) {
            return true;
        }

        require_once("$CFG->dirroot/auth/parent/auth.php");

        return !(new \auth_plugin_parent())->is_parent($USER);
    }

    /**
     * The referral page: the code of the user and the users who signed up with it.
     *
     * @param  array $args arguments from the app
     * @return array
     */
    public static function mobile_referral(array $args = []): array {
        global $OUTPUT, $SITE, $USER;

        if (!self::can_refer()) {
            throw new moodle_exception('referral_not_enabled', 'enrol_wallet');
        }

        $config = config::make();
        $record = code::get_code_record();
        $amount = helper::format_amount((float)$config->referral_amount);
        $maximum = (int)$config->referral_max;
        $remain = max(0, $maximum - $record->usetimes);
        $url = (new moodle_url('/login/signup.php', ['refcode' => $record->code]))->out(false);
        $message = get_string('mobile_referralmessage', 'enrol_wallet', [
            'site'   => helper::clean_text(format_string($SITE->fullname)),
            'amount' => $amount,
            'url'    => $url,
        ]);
        $gift = hold::get_by_referred($USER->username);
        $referrals = [];

        foreach (hold::get_records(['referrer' => $USER->id], 'id', 'DESC', 0, self::PERPAGE) as $hold) {
            $referred = core_user::get_user_by_username($hold->referred);
            $referrals[] = [
                'name'     => helper::clean_text($referred ? fullname($referred) : get_string('unknownuser')),
                'amount'   => helper::format_amount((float)$hold->amount),
                'time'     => userdate($hold->timecreated, get_string('strftimedate', 'langconfig')),
                'released' => (bool)$hold->released,
            ];
        }

        $data = [
            'info'         => get_string('mobile_referralinfo', 'enrol_wallet', $amount),
            'code'         => $record->code,
            'canshare'     => !$maximum || $remain > 0,
            'remain'       => $maximum && $remain ? get_string('mobile_referralremain', 'enrol_wallet', $remain) : '',
            'whatsappurl'  => 'https://wa.me/?text=' . rawurlencode($message),
            'gift'         => $gift && !$gift->released ? get_string(
                'mobile_referralgift',
                'enrol_wallet',
                helper::format_amount((float)$gift->amount)
            ) : '',
            'referrals'    => $referrals,
            'hasreferrals' => !empty($referrals),
        ];
        $script = helper::get_script(
            ['/enrol/wallet/mobile/referral.js'],
            [],
            ['referralcode' => $record->code, 'referralurl' => $url]
        );

        return helper::page($OUTPUT->render_from_template('enrol_wallet/mobile_referral', $data), $script);
    }

    /**
     * The offers page: the cashback, the discounts on topping up, and the free and discounted courses.
     *
     * @param  array $args arguments from the app: page (of the courses, from 0)
     * @return array
     */
    public static function mobile_offers(array $args = []): array {
        global $OUTPUT;

        if (!isloggedin() || isguestuser()) {
            throw new moodle_exception('noguest');
        }

        $page = max(0, (int)($args['page'] ?? 0));
        $courses = array_values(array_filter(
            offers::get_courses_with_offers(),
            fn($course) => core_course_category::can_view_course_info($course)
        ));
        $cashback = empty(config::make()->cashback) ? 0 : (float)config::make()->cashbackpercent;
        $data = [
            'cashback'  => $page === 0 && $cashback > 0 && $cashback <= 100 ? format_float($cashback, 2, true, true) : '',
            // The price of the balance is about buying it, which the app may not mention without the website link.
            'tiers'     => $page === 0 && helper::can_link_website() ? self::get_topup_tiers() : [],
            'courses'   => array_map(
                [self::class, 'export_offer_course'],
                \array_slice($courses, $page * self::PERPAGE, self::PERPAGE)
            ),
            'hasnext'   => \count($courses) > ($page + 1) * self::PERPAGE,
            'nextpage'  => $page + 1,
            'hasprev'   => $page > 0,
            'prevpage'  => $page - 1,
        ];
        $data['hastiers'] = !empty($data['tiers']);
        $data['hascourses'] = !empty($data['courses']);
        $data['nothing'] = !$data['cashback'] && !$data['hastiers'] && !$data['hascourses'];

        $script = helper::get_script(['/enrol/wallet/mobile/refresh.js'], []);

        return helper::page($OUTPUT->render_from_template('enrol_wallet/mobile_offers', $data), $script);
    }

    /**
     * A course with its offers for the template.
     *
     * @param  \stdClass $course from offers::get_courses_with_offers()
     * @return array
     */
    protected static function export_offer_course(\stdClass $course): array {
        $category = core_course_category::get($course->category, IGNORE_MISSING);
        $context = \core\context\course::instance($course->id);
        $name = format_string($course->fullname, true, ['context' => $context]);

        return [
            'name'        => helper::clean_text($name),
            'url'         => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'category'    => $category ? helper::clean_text($category->get_formatted_name()) : '',
            'enrolled'    => is_enrolled($context, null, '', true),
            'free'        => (bool)$course->free,
            'maxdiscount' => $course->maxdiscount > 0 ? format_float($course->maxdiscount, 2, true, true) : '',
            'offers'      => array_values(array_filter(array_map([helper::class, 'clean_list'], $course->descriptions))),
        ];
    }

    /**
     * The discounts on topping up, in one list.
     *
     * @return array
     */
    protected static function get_topup_tiers(): array {
        global $OUTPUT;

        $tiers = [];

        foreach ((new discount_tiers(-1))->export_for_template($OUTPUT)['groups'] as $group) {
            foreach ($group['tiers'] as $tier) {
                $tiers[] = [
                    'place'   => empty($group['catid']) ? '' : helper::clean_text($group['heading']),
                    'receive' => helper::clean_text($tier['receive']),
                    'pay'     => helper::clean_text($tier['pay']),
                    'percent' => $tier['percent'],
                ];
            }
        }

        return $tiers;
    }

    /**
     * The script that enrols from the course page of the app.
     *
     * @param  array $args arguments from the app
     * @return array
     */
    public static function mobile_enrol(array $args = []): array {
        return helper::page('', helper::get_script(
            ['/enrol/wallet/mobile/enrol.js'],
            ['couponapply', 'couponplaceholder', 'error', 'price', 'topupsite', 'yourbalance'],
            [
                'title'   => get_string('mobile_enroltitle', 'enrol_wallet'),
                'pay'     => get_string('mobile_enrolfor', 'enrol_wallet', '%a%'),
                'payfree' => get_string('mobile_enrolfree', 'enrol_wallet'),
            ]
        ));
    }

    /**
     * The balance of the current user for the templates of the app. Used by block_wallet too.
     *
     * @return array
     */
    public static function get_balance_data(): array {
        $helper = new balance();
        $categories = [];

        foreach ($helper->get_balance_details()->catbalance as $id => $details) {
            $category = core_course_category::get($id, IGNORE_MISSING, true);
            $categories[] = [
                'name'  => helper::clean_text($category ? $category->get_nested_name(false) : get_string('unknowncategory')),
                'total' => helper::format_amount((float)$details->balance),
            ];
        }

        return [
            'total'         => helper::format_amount($helper->get_total_balance()),
            'main'          => helper::format_amount($helper->get_main_balance()),
            'refundable'    => helper::format_amount($helper->get_total_refundable()),
            'nonrefundable' => helper::format_amount($helper->get_total_nonrefundable()),
            'hascategories' => !empty($categories),
            'categories'    => $categories,
            'topupurl'      => helper::can_link_website() ? pages::WALLET->url()->out(false) : '',
        ];
    }

    /**
     * One page of the transactions of the current user, the newest first.
     *
     * @param  int   $page
     * @return array the transactions, and if there are older ones
     */
    protected static function get_transactions(int $page): array {
        global $DB, $USER;

        $records = $DB->get_records(
            'enrol_wallet_transactions',
            ['userid' => $USER->id],
            'id DESC',
            'id, type, amount, balance, descripe, timecreated',
            $page * self::PERPAGE,
            self::PERPAGE + 1
        );
        $transactions = [];

        foreach (\array_slice($records, 0, self::PERPAGE) as $record) {
            $credit = $record->type === 'credit';
            $transactions[] = [
                'credit'      => $credit,
                'type'        => get_string($credit ? 'credit' : 'debit', 'enrol_wallet'),
                'amount'      => ($credit ? '+' : '-') . helper::format_amount(abs((float)$record->amount)),
                'balance'     => helper::format_amount((float)$record->balance),
                'description' => helper::clean_text($record->descripe),
                'time'        => userdate($record->timecreated, get_string('strftimedatetimeshort', 'core_langconfig')),
            ];
        }

        return [$transactions, \count($records) > self::PERPAGE];
    }
}
