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
use enrol_wallet\local\urls\pages;
use enrol_wallet\local\utils\mobile as helper;
use enrol_wallet\local\wallet\balance;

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
        ];
        $script = $data['cancoupon']
            ? self::get_script('wallet', ['couponapply', 'couponcode', 'couponerror', 'couponuse'])
            : '';

        return helper::page($OUTPUT->render_from_template('enrol_wallet/mobile_wallet', $data), $script);
    }

    /**
     * The script that enrols from the course page of the app.
     *
     * @param  array $args arguments from the app
     * @return array
     */
    public static function mobile_enrol(array $args = []): array {
        return helper::page('', self::get_script('enrol', [
            'couponapply', 'couponplaceholder', 'enrolfor', 'enrolfree', 'enroltitle', 'error', 'price', 'topupsite',
            'yourbalance',
        ]));
    }

    /**
     * A script of the app with its strings and the common functions.
     *
     * @param  string   $file  name of the file in the directory "mobile"
     * @param  string[] $names the strings of the script, without "mobile_"
     * @return string
     */
    private static function get_script(string $file, array $names): string {
        global $CFG;

        $strings = ['cancel' => get_string('cancel')];

        foreach ($names as $name) {
            // The script replaces the marker with the value.
            $strings[$name] = get_string('mobile_' . $name, 'enrol_wallet', '%a%');
        }

        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
        $directory = $CFG->dirroot . '/enrol/wallet/mobile';

        return 'const WALLET_STRINGS = ' . json_encode($strings, $flags) . ";\n"
            . file_get_contents("$directory/common.js") . "\n" . file_get_contents("$directory/$file.js");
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
