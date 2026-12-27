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

use core\context\system;
use core\output\html_writer;
use enrol_wallet\form\charger_form;
use enrol_wallet\local\config;
use enrol_wallet\local\urls\manage;
use enrol_wallet\local\urls\reports;
use enrol_wallet\local\wallet\balance;

/**
 * Render parts statically.
 *
 * @package    enrol_wallet
 * @copyright  2025 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class static_renderer {
    /**
     * Display the form for charging other users.
     * @return string|void
     */
    public static function charger_form() {
        if (!has_capability('enrol/wallet:creditdebit', system::instance())) {
            return '';
        }

        $action = manage::CHARGE->url(['return' => qualified_me()]);
        $mform = new charger_form($action, null, 'get');
        $result = optional_param('result', '', PARAM_RAW);

        $output = format_text($result);
        $output .= $mform->render();

        return $output;
    }

    /**
     * Coupons urls.
     * @param  bool                                    $array if set to true will return array of urls with labels.
     * @return array{label: string, url: url[]}|string
     */
    public static function coupons_urls($array = false) {
        if (config::make()->walletsource != balance::MOODLE) {
            return $array ? [] : '';
        }

        if (!isloggedin() || isguestuser()) {
            return $array ? [] : '';
        }

        $context = system::instance();
        $canviewcoupons = has_capability('enrol/wallet:viewcoupon', $context);
        $cangeneratecoupon = has_capability('enrol/wallet:createcoupon', $context);
        $caneditcoupon = has_capability('enrol/wallet:editcoupon', $context);
        $out = [];

        // Check if the user can view and generate coupons.
        if ($canviewcoupons) {
            $out[] = [
                'url'   => reports::COUPONS->out(),
                'label' => get_string('coupon_table', 'enrol_wallet'),
            ];

            $out[] = [
                'url'   => reports::COUPONS_USAGE->out(),
                'label' => get_string('coupon_usage', 'enrol_wallet'),
            ];

            if ($cangeneratecoupon) {
                $out[] = [
                    'url'   => manage::GENERATE_COUPON->out(),
                    'label' => get_string('coupon_generation', 'enrol_wallet'),
                ];
            }

            if ($cangeneratecoupon && $caneditcoupon) {
                $out[] = [
                    'url'   => manage::UPLOAD_COUPONS->out(),
                    'label' => get_string('upload_coupons', 'enrol_wallet'),
                ];
            }
        }

        if ($array) {
            return $out;
        }

        $out = array_map(function ($entry) {
            return html_writer::link($entry['url'], $entry['label']);
        }, $out);

        return implode('<br>', $out);
    }
}
