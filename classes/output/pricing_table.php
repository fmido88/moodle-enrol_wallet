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

use context_course;
use core\output\named_templatable;
use core\output\renderable;
use core\output\renderer_base;
use core_payment\helper as payment_helper;
use enrol_wallet\local\config;
use enrol_wallet\local\coupons\coupons;
use enrol_wallet\local\urls\actions;
use enrol_wallet\local\urls\pages;
use enrol_wallet\local\utils\payment;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\payment\item as payment_item;
use enrol_wallet\payment\service_provider;
use enrol_wallet_plugin;
use moodle_url;

/**
 * Responsive pricing cards table comparing enabled wallet enrolment instances in a course.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pricing_table implements named_templatable, renderable {
    /**
     * Default accent color when none is configured.
     * @var string
     */
    public const DEFAULT_COLOR = '#0d6efd';

    /**
     * Built-in accent color presets mapped to language string keys.
     * @var array<string, string>
     */
    public const COLOR_PRESETS = [
        '' => 'color_default',
        '#0d6efd' => 'color_primary',
        '#198754' => 'color_success',
        '#6f42c1' => 'color_purple',
        '#fd7e14' => 'color_orange',
        '#0dcaf0' => 'color_cyan',
        '#212529' => 'color_dark',
    ];

    /**
     * Wallet enrolment plugin instance.
     * @var enrol_wallet_plugin
     */
    protected enrol_wallet_plugin $plugin;

    /**
     * Course ID.
     * @var int
     */
    protected int $courseid;

    /**
     * Constructor.
     *
     * @param enrol_wallet_plugin $plugin   Wallet enrolment plugin instance.
     * @param int                 $courseid Course ID.
     */
    public function __construct(enrol_wallet_plugin $plugin, int $courseid) {
        $this->plugin = $plugin;
        $this->courseid = $courseid;
    }

    /**
     * Return translated accent color options for the instance edit form.
     *
     * @return array<string, string>
     */
    public static function get_color_options(): array {
        $options = [];
        foreach (self::COLOR_PRESETS as $hex => $strkey) {
            $options[$hex] = get_string($strkey, 'enrol_wallet');
        }
        return $options;
    }

    /**
     * Validate and normalize a hex color string.
     *
     * @param  string|null $color    Raw color value.
     * @param  string      $fallback Fallback color if invalid or empty.
     * @return string
     */
    public static function sanitize_color(?string $color, string $fallback = self::DEFAULT_COLOR): string {
        $color = trim((string)$color);
        if (preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color) === 1) {
            return $color;
        }
        return $fallback;
    }

    /**
     * Format an enrolment period duration in seconds for display on a pricing card.
     *
     * @param  int    $enrolperiod Duration in seconds (0 means lifetime).
     * @return string
     */
    public static function format_duration(int $enrolperiod): string {
        if ($enrolperiod <= 0) {
            return get_string('period_lifetime', 'enrol_wallet');
        }

        $days = (int)round($enrolperiod / DAYSECS);
        if ($days <= 0) {
            return get_string('period_days', 'enrol_wallet', 1);
        }

        if ($days % 365 === 0) {
            $years = (int)($days / 365);
            return ($years === 1)
                ? get_string('period_year', 'enrol_wallet')
                : get_string('period_years', 'enrol_wallet', $years);
        }

        if ($days % 30 === 0) {
            $months = (int)($days / 30);
            return ($months === 1)
                ? get_string('period_month', 'enrol_wallet')
                : get_string('period_months', 'enrol_wallet', $months);
        }

        return get_string('period_days', 'enrol_wallet', $days);
    }

    /**
     * Format the plan features text or HTML for a pricing card.
     *
     * @param  string         $rawfeatures   Raw features string (HTML or newline-separated plain text).
     * @param  context_course $coursecontext Course context for format_text().
     * @return array{features: array<int, array{text: string, is_disabled: bool}>, features_html: string}
     */
    public static function format_features(string $rawfeatures, context_course $coursecontext): array {
        $rawfeatures = trim($rawfeatures);
        $features = [];
        $featureshtml = '';

        if ($rawfeatures === '') {
            $defaulttext = get_string('defaultfeature_access', 'enrol_wallet');
            return [
                'features' => [
                    [
                        'text' => $defaulttext,
                        'is_disabled' => false,
                    ],
                ],
                'features_html' => '<ul class="wallet-features-list"><li class="is-enabled">'
                    . s($defaulttext) . '</li></ul>',
            ];
        }

        if (preg_match('/<[a-z][\s\S]*>/i', $rawfeatures) === 1) {
            return [
                'features' => [],
                'features_html' => format_text($rawfeatures, FORMAT_HTML, ['context' => $coursecontext]),
            ];
        }

        $lines = preg_split('/\r\n|\r|\n/', $rawfeatures) ?: [];
        $listitems = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $isdisabled = false;
            if (str_starts_with($line, '-') || str_starts_with($line, 'x ') || str_starts_with($line, 'X ')) {
                $isdisabled = true;
                $line = ltrim(substr($line, 1));
            }
            $escaped = s($line);
            $features[] = [
                'text' => $escaped,
                'is_disabled' => $isdisabled,
            ];
            $class = $isdisabled ? 'is-disabled' : 'is-enabled';
            $content = $isdisabled ? '<del>' . $escaped . '</del>' : $escaped;
            $listitems[] = '<li class="' . $class . '">' . $content . '</li>';
        }

        if (!empty($listitems)) {
            $featureshtml = '<ul class="wallet-features-list">' . implode('', $listitems) . '</ul>';
        }

        return [
            'features' => $features,
            'features_html' => $featureshtml,
        ];
    }

    /**
     * Format a price without unnecessary decimals.
     *
     * @param  float      $amount Price amount.
     * @return int|string
     */
    protected static function format_price(float $amount): int|string {
        return ((int)$amount == $amount) ? (int)$amount : number_format($amount, 2);
    }

    #[\Override()]
    public function export_for_template(renderer_base $output): array {
        global $DB, $USER;

        $instances = $DB->get_records(
            'enrol',
            [
                'courseid' => $this->courseid,
                'enrol' => 'wallet',
                'status' => ENROL_INSTANCE_ENABLED,
            ],
            'sortorder ASC, id ASC'
        );

        if (empty($instances)) {
            return [
                'hascards' => false,
                'hastitle' => false,
                'cards' => [],
            ];
        }

        $config = config::make();
        $course = get_course($this->courseid);
        $coursecontext = context_course::instance($this->courseid);
        $coursename = format_string($course->fullname, true, ['context' => $coursecontext]);

        $firsthelper = $this->plugin->get_helper(reset($instances), $USER->id);
        $balancehelper = new balance(0, $firsthelper->get_course_category());
        $userbalance = (float)$balancehelper->get_valid_balance();
        $currency = $config->currency ?? '';

        // Batch-fetch current user's enrolments for all displayed instances in a single query.
        $enrolledids = [];
        if (!empty($USER->id) && isloggedin() && !isguestuser()) {
            [$insql, $inparams] = $DB->get_in_or_equal(array_keys($instances), SQL_PARAMS_NAMED, 'enrol');
            $inparams['userid'] = $USER->id;
            $ids = $DB->get_fieldset_select(
                'user_enrolments',
                'enrolid',
                "userid = :userid AND enrolid $insql",
                $inparams
            );
            $enrolledids = array_flip($ids);
        }

        $count = count($instances);
        $colclass = match (true) {
            $count === 1 => 'col-12 col-md-8 col-lg-6',
            $count === 2 => 'col-12 col-md-6 col-lg-5',
            $count === 3 => 'col-12 col-md-6 col-lg-4',
            default => 'col-12 col-md-6 col-lg-3',
        };

        $defaultcolor = self::sanitize_color($config->pricingtabledefaultcolor ?? '', self::DEFAULT_COLOR);
        $topupurl = payment::is_topup_available() ? (pages::WALLET->url()->out(false) . '#linktopup') : '';
        $couponsenabled = coupons::is_enabled();
        $couponactionurl = actions::APPLY_COUPON->url()->out(false);
        $enrolpageurl = (new moodle_url('/enrol/index.php', ['id' => $this->courseid]))->out_as_local_url(false);
        $courseurl = (new moodle_url('/course/view.php', ['id' => $this->courseid]))->out(false);
        $sesskey = sesskey();
        $mostpopular = get_string('mostpopular', 'enrol_wallet');

        $cards = [];
        foreach ($instances as $inst) {
            $helper = $this->plugin->get_helper($inst, $USER->id);
            $costafter = (float)$helper->get_cost_after_discount();
            $costbefore = (float)$helper->cost;
            $enrolstatus = $this->plugin->can_self_enrol($helper);

            $featuresdata = self::format_features((string)($helper->customtext4 ?? ''), $coursecontext);
            $rawcolor = trim((string)($helper->customchar1 ?? ''));
            $badge = trim((string)($helper->customchar2 ?? ''));
            $accentcolor = self::sanitize_color($rawcolor, $defaultcolor);
            $isfeatured = ($badge !== '' || $rawcolor !== '');
            $isenrolled = isset($enrolledids[$helper->id]);

            $canenrolbalance = ($enrolstatus === true && !$isenrolled);
            $candirectpay = false;
            $paymentitemid = 0;
            $paymentcost = '';
            $paymentsuccessurl = '';
            $paymentdescription = '';

            if (
                !$isenrolled
                && ($enrolstatus === enrol_wallet_plugin::INSUFFICIENT_BALANCE
                    || $enrolstatus === enrol_wallet_plugin::INSUFFICIENT_BALANCE_DISCOUNTED)
                && !empty($helper->customint1)
                && !empty($helper->currency)
            ) {
                $costtopay = $costafter;
                if ($currency === $helper->currency && $userbalance > 0) {
                    $costtopay = max(0.0, $costafter - $userbalance);
                }
                if ($costtopay >= 0.01) {
                    $paymentitem = payment_item::create_item($costtopay, $helper->currency, $USER->id, $helper->id);
                    $candirectpay = true;
                    $paymentitemid = $paymentitem->get('id');
                    $paymentcost = payment_helper::get_cost_as_string($costtopay, $helper->currency);
                    $paymentsuccessurl = service_provider::get_success_url('wallet', $helper->id)->out(false);
                    $paymentdescription = get_string('purchasedescription', 'enrol_wallet', $coursename);
                }
            }

            $restrictionmsg = '';
            if (!$isenrolled && !$canenrolbalance && !$candirectpay && is_string($enrolstatus)) {
                $restrictionmsg = $enrolstatus;
            }

            $confirmpage = pages::CONFIRM_ENROL->url([
                'id' => $this->courseid,
                'instance' => $helper->id,
            ])->out(false);

            $cards[] = [
                'instanceid' => $helper->id,
                'courseid' => $this->courseid,
                'name' => $this->plugin->get_instance_name($helper),
                'cost' => self::format_price($costafter),
                'cost_before' => self::format_price($costbefore),
                'has_discount' => ($costafter < $costbefore),
                'currency' => $helper->currency ?: $currency,
                'duration' => self::format_duration((int)($helper->enrolperiod ?? 0)),
                'features' => $featuresdata['features'],
                'features_html' => $featuresdata['features_html'],
                'badge' => $badge,
                'accentcolor' => $accentcolor,
                'is_featured' => $isfeatured,
                'featured_header' => ($badge !== '') ? $badge : $mostpopular,
                'colclass' => $colclass,
                'is_enrolled' => $isenrolled,
                'courseurl' => $courseurl,
                'can_enrol_balance' => $canenrolbalance,
                'confirmpage' => $confirmpage,
                'sesskey' => $sesskey,
                'can_direct_pay' => $candirectpay,
                'payment_itemid' => $paymentitemid,
                'payment_cost' => $paymentcost,
                'payment_successurl' => $paymentsuccessurl,
                'payment_description' => $paymentdescription,
                'restriction_msg' => $restrictionmsg,
                'coupons_enabled' => $couponsenabled,
                'coupon_action_url' => $couponactionurl,
                'enrol_page_url' => $enrolpageurl,
                'show_topup_link' => ($topupurl !== ''),
                'topupurl' => $topupurl,
            ];
        }

        $title = trim((string)($config->pricingtabletitle ?? ''));
        if ($title === '') {
            $title = get_string('defaultpricingtabletitle', 'enrol_wallet');
        }
        $subtitle = trim((string)($config->pricingtablesubtitle ?? ''));
        $showbalance = !empty($config->showwalletbalance) && isloggedin() && !isguestuser();

        return [
            'hascards' => true,
            'hastitle' => ($title !== '' || $showbalance),
            'title' => $title,
            'subtitle' => $subtitle,
            'showbalance' => $showbalance,
            'userbalance' => self::format_price($userbalance),
            'currency' => $currency,
            'topupurl' => $topupurl,
            'cards' => $cards,
        ];
    }

    #[\Override()]
    public function get_template_name(renderer_base $renderer): string {
        return 'enrol_wallet/pricing_table';
    }
}
