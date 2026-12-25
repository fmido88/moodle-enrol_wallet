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

use core_course_category;
use core_user;
use enrol_wallet\local\config;
use enrol_wallet\local\discounts\discount_rules;
use enrol_wallet\local\discounts\offers;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;
use html_writer;
use moodle_url;
use single_button;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->libdir . '/tablelib.php');
require_once($CFG->libdir . '/formslib.php');

/**
 * Class pages.
 *
 * @package    enrol_wallet
 * @copyright  2024 2024, Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pages {
    /**
     * Return a confirmation message for charging another user wallet.
     * @param  array|stdClass $data      the submitted data.
     * @param  moodle_url     $returnurl
     * @param  moodle_url     $pageurl
     * @return string
     */
    public static function get_charger_confirm($data, $returnurl, $pageurl = null) {
        global $OUTPUT;

        if (!has_capability('enrol/wallet:creditdebit', \context_system::instance())) {
            return '';
        }

        $data = (array)$data;

        if (empty($pageurl)) {
            $pageurl = new moodle_url(qualified_me());
        }

        $confirmurl = new moodle_url($pageurl, $data);
        $confirmurl->param('confirm', true);
        $confirmurl->param('return', $returnurl->out_as_local_url());
        $confirmbutton = new single_button($confirmurl, get_string('confirm'), 'post');
        $cancelbutton = new single_button($returnurl, get_string('cancel'), 'post');

        return $OUTPUT->confirm(self::get_charger_message($data), $confirmbutton, $cancelbutton);
    }

    /**
     * What will happen to the wallet of the user, to be read before the confirmation.
     * @param  array  $data the submitted data.
     * @return string
     */
    public static function get_charger_message(array $data): string {
        global $OUTPUT;

        if (!empty($data['category'])) {
            $category = core_course_category::get($data['category'], IGNORE_MISSING, true);
        } else {
            $category = null;
        }

        $balance = new balance($data['userlist'], $category ?? 0);
        $userbalance = $balance->get_valid_balance();

        $user = core_user::get_user($data['userlist']);
        $name = html_writer::link(new moodle_url('/user/view.php', ['id' => $user->id]), fullname($user), ['target' => '_blank']);

        $a = [
            'name'    => $name,
            'amount'  => $data['value'],
            'balance' => $userbalance,
        ];
        $a['category'] = !(empty($category)) ? $category->get_nested_name(false) : get_string('site');

        $negativewarn = false;

        switch ($data['op']) {
            case 'debit':
                $a['after'] = ($userbalance - $data['value']);

                if ($a['after'] < 0) {
                    $negativewarn = true;
                }
                $msg = get_string('confirm_debit', 'enrol_wallet', $a);
                break;

            case 'credit':
                $msg = get_string('confirm_credit', 'enrol_wallet', $a);
                [$extra, $condition] = discount_rules::get_the_rest($data['value'], $data['category']);

                if (!empty($extra)) {
                    $msg .= '<br>' . get_string('confirm_additional_credit', 'enrol_wallet', format_float($extra, 2));
                }
                break;

            case 'reset':
                $msg = get_string('confirm_reset', 'enrol_wallet', $a);
                break;

            default:
                $msg = '';
        }

        if ($negativewarn) {
            $warning = get_string('confirm_negative', 'enrol_wallet');
            $msg .= $OUTPUT->notification($warning, 'error', false);
        }

        if (!empty($data['reason'])) {
            $msg .= html_writer::empty_tag('br');
            $msg .= get_string('transactionreason', 'enrol_wallet') . ': ' . s($data['reason']);
        }

        return $msg;
    }

    /**
     * Out the content of transfer page.
     * @param  moodle_url|string $url The return page url usually current page url.
     * @return void
     */
    public static function process_transfer_page($url) {
        if (!(bool)config::make()->transfer_enabled) {
            return;
        }

        $mform = new \enrol_wallet\form\transfer_form();

        if ($data = $mform->get_data()) {
            $catid = $data->category ?? 0;
            $op = new balance_op(0, $catid);

            $msg = $op->transfer_to_other($data, $mform);

            $type = $op->is_transferred() ? 'success' : 'error';
            // All done.
            redirect($url, $msg, null, $type);
        } else {
            $mform->display();
        }
    }

    /**
     * Return the content of offers page.
     * @return string
     */
    public static function get_offers_content() {
        global $OUTPUT;

        $free = [];
        $withoffers = [];

        foreach (offers::get_courses_with_offers() as $course) {
            $category = core_course_category::get($course->category, IGNORE_MISSING);
            $image = \core_course\external\course_summary_exporter::get_course_image($course);
            $card = [
                'id'          => $course->id,
                'name'        => format_string($course->fullname, true, ['context' => \context_course::instance($course->id)]),
                'url'         => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
                'image'       => $image ?: $OUTPUT->get_generated_image_for_id($course->id),
                'category'    => $category ? $category->get_formatted_name() : '',
                'maxdiscount' => $course->maxdiscount > 0 ? format_float($course->maxdiscount, 2, true, true) : '',
                'offers'      => array_values(array_filter($course->offers)),
            ];

            if ($course->free) {
                $free[] = $card;
            } else {
                $withoffers[] = $card;
            }
        }

        $out = '';

        $rules = discount_rules::get_the_discount_line(-1);

        if (!empty($rules)) {
            $out .= $OUTPUT->heading(get_string('topupoffers', 'enrol_wallet'));
            $out .= $OUTPUT->box(get_string('topupoffers_desc', 'enrol_wallet'));
            $out .= $rules;
            $out .= '<hr/>';
        }

        $config = config::make();

        if (!empty($config->cashback)) {
            $cashbackvalue = (float)$config->cashbackpercent;

            if ($cashbackvalue > 0 && $cashbackvalue <= 100) {
                $out .= $OUTPUT->heading(get_string('cashback', 'enrol_wallet'));
                $out .= $OUTPUT->box(get_string('cashback_desc', 'enrol_wallet', $cashbackvalue));
                $out .= '<hr/>';
            }
        }

        if (!empty($config->referral_enabled) && (float)$config->referral_amount > 0) {
            $out .= $OUTPUT->render_from_template('enrol_wallet/referral_banner', [
                'amount' => helper::money((float)$config->referral_amount),
                'url'    => \enrol_wallet\local\urls\pages::REFERRAL->out(),
            ]);
        }

        if (!empty($free)) {
            $out .= $OUTPUT->heading(get_string('freecourses', 'enrol_wallet'));
            $out .= $OUTPUT->render_from_template('enrol_wallet/offers-courses', ['courses' => $free]);
            $out .= '<hr/>';
        }

        if (!empty($withoffers)) {
            $out .= $OUTPUT->heading(get_string('courseswithdiscounts', 'enrol_wallet'));
            $out .= $OUTPUT->render_from_template('enrol_wallet/offers-courses', ['courses' => $withoffers]);
            $out .= '<hr/>';
        }

        return $out;
    }
}
