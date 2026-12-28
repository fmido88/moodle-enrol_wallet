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

use core\lock\lock_config;
use enrol_wallet\deleteselectedusers_operation;
use enrol_wallet\editselectedusers_operation;
use enrol_wallet\event\enrolpage_viewed;
use enrol_wallet\form\applycoupon_form;
use enrol_wallet\form\empty_form;
use enrol_wallet\form\enrol_form;
use enrol_wallet\form\insuf_form;
use enrol_wallet\form\topup_form;
use enrol_wallet\local\config;
use enrol_wallet\local\coupons\coupons;
use enrol_wallet\local\coupons\types\base as type_base;
use enrol_wallet\local\discounts\offers;
use enrol_wallet\local\entities\instance;
use enrol_wallet\local\restriction\cohorts;
use enrol_wallet\local\restriction\courses;
use enrol_wallet\local\restriction\frontend;
use enrol_wallet\local\restriction\info;
use enrol_wallet\local\urls\actions;
use enrol_wallet\local\urls\pages;
use enrol_wallet\local\utils\mobile;
use enrol_wallet\local\utils\options;
use enrol_wallet\local\utils\payment;
use enrol_wallet\local\utils\timedate;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;
use enrol_wallet\output\payment_info;

/**
 * wallet enrolment plugin implementation.
 *
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @package enrol_wallet
 * @copyright 2025 Mohammad Farouk <phun.for.physics@gmail.com>
 */
class enrol_wallet_plugin extends enrol_plugin {
    /**
     * If the user has insufficient balance.
     */
    public const INSUFFICIENT_BALANCE = 2;

    /**
     * If the user has insufficient balance even after discount.
     */
    public const INSUFFICIENT_BALANCE_DISCOUNTED = 3;

    /**
     * lasternoller.
     * @var stdClass
     */
    protected $lasternoller = null;

    /**
     * lasternollerinstanceid.
     * @var int
     */
    protected $lasternollerinstanceid = 0;

    /**
     * The cost after discounts.
     * @var float[]
     */
    protected $costafter = [];

    /**
     * instance Class.
     * @var instance
     */
    protected $instance;

    /**
     * Creating new enrol_wallet_plugin, passing the instance object or id
     * will calculate the cost after discount and caches it.
     *
     * @param \stdClass $instance
     */
    public function __construct($instance = null) {
        if (!empty($instance)) {
            $this->instance = new instance($instance);
            $this->costafter[$instance->id] = $this->instance->get_cost_after_discount();
        }
    }

    #[\Override]
    public function get_config($name, $default = null) {
        return config::get($name) ?? $default;
    }

    #[\Override]
    public function set_config($name, $value) {
        return config::set($name, $value);
    }

    /**
     * Return instance of this class.
     * @return enrol_wallet_plugin
     */
    public static function get_plugin(): static {
        return enrol_get_plugin('wallet');
    }

    /**
     * Returns optional enrolment information icons.
     *
     * This is used in course list for quick overview of enrolment options.
     *
     * We are not using single instance parameter because sometimes
     * we might want to prevent icon repetition when multiple instances
     * of one type exist. One instance may also produce several icons.
     *
     * @param  array $instances all enrol instances of this type in one course
     * @return array of pix_icon
     */
    public function get_info_icons(array $instances) {
        $icons = [];

        foreach ($instances as $instance) {
            $instance = new instance($instance);
            $cost = $instance->get_cost_after_discount();
            $enrolstat = $this->can_self_enrol($instance);
            $canenrol = (true === $enrolstat);
            $insuf = (self::INSUFFICIENT_BALANCE == $enrolstat || self::INSUFFICIENT_BALANCE_DISCOUNTED == $enrolstat);
            $discount = 0;

            if (is_numeric($instance->cost) && !empty($instance->cost)) {
                $discount = (int)(($instance->cost - $cost) / $instance->cost * 100);
            }

            if (!$canenrol && !$insuf) {
                $cost = null;
            } else if ($canenrol && is_numeric($cost) && floatval($cost) === 0.0) {
                $discount = 100;
                $cost = 'FREE';
            }

            $attributes = [
                'class'            => 'wallet-icon',
                'data-instance-id' => $instance->id,
                'data-cost'        => is_numeric($cost) ? (int)ceil($cost) : $cost,
                'data-selector'    => 'enrol_wallet_icon',
                'data-discount'    => $discount,
                'title'            => get_string('pluginname', 'enrol_wallet') . " ($cost)",
            ];

            $icons[] = new pix_icon('wallet', $attributes['title'], 'enrol_wallet', $attributes);
        }

        if (!empty($icons)) {
            return $icons;
        }

        return [new pix_icon('wallet', get_string('pluginname', 'enrol_wallet'), 'enrol_wallet')];
    }

    /**
     * Returns localized name of enrol instance.
     *
     * @param  stdClass $instance (null is accepted too)
     * @return string
     */
    public function get_instance_name($instance) {
        global $DB;

        $instance = $this->get_helper($instance);

        if (empty($instance->name)) {
            if (!empty($instance->roleid) && $role = $DB->get_record('role', ['id' => $instance->roleid])) {
                $role = ' (' . role_get_name($role, context_course::instance($instance->courseid, IGNORE_MISSING)) . ')';
            } else {
                $role = '';
            }

            $enrol = $this->get_name();
            $name = get_string('pluginname', 'enrol_' . $enrol) . $role;

            if (isset($instance->cost) && is_numeric($instance->cost) && $instance->cost >= 0) {
                $cost = $instance->cost;
                $currency = $instance->currency ?? config::make()->currency ?? '';
                $name .= "- {$cost} {$currency}";
            }

            return $name;
        }

        return format_string($instance->name);
    }

    /**
     * Does this plugin assign protected roles are can they be manually removed?
     * @return bool - false means anybody may tweak roles, it does not use itemid and component when assigning roles
     */
    public function roles_protected() {
        return false;
    }

    /**
     * Does this plugin allow manual unenrolment of all users?
     * All plugins allowing this must implement 'enrol/xxx:unenrol' capability.
     *
     * @param  stdClass $instance course enrol instance
     * @return bool     - true means user with 'enrol/xxx:unenrol' may unenrol others freely, false means nobody may touch
     *                  user_enrollments
     */
    public function allow_unenrol(stdClass $instance) {
        return true;
    }

    /**
     * Return unenrol link to unenrol user from the current course.
     * Null if unenrol self is not allowed or the user doesn't has the capability to unenrol.
     * @param  stdClass        $instance
     * @return moodle_url|null
     */
    public function get_unenrolself_link($instance) {
        global $USER, $DB;
        $config = config::make();
        $instance = $this->get_helper($instance);
        // Check if unenrol self is enabled in the settings.
        $enabled = $config->unenrolselfenabled;

        if (!$enabled) {
            return null;
        }

        // Check main security in the main function.
        $return = parent::get_unenrolself_link($instance);

        if (empty($return)) {
            return null;
        }

        $parentreturn = $return;

        // Check the periods conditions.
        $before = $config->unenrollimitbefor;
        $after = $config->unenrollimitafter;

        $enrolrecord = $DB->get_record('user_enrolments', ['enrolid' => $instance->id, 'userid' => $USER->id]);

        $enrolstart = $enrolrecord->timestart;
        $enrolend = $enrolrecord->timeend;
        $now = timedate::time();

        // Cannot unenrol self after this period from enrol start date.
        if (!empty($after) && $now > $after + $enrolstart) {
            // Make sure this is not interfere with the second condition.
            if (!empty($before) && !empty($enrolend) && $now > $enrolend - $before) {
                $return = $parentreturn;
            } else {
                $return = null;
            }
        }

        // Cannot unenrol self before this period from the enrol end date.
        if (!empty($before) && !empty($enrolend) && $now < $enrolend - $before) {
            // Make sure this is not interfere with the first condition.
            if (!empty($after) && $now < $after + $enrolstart) {
                $return = $parentreturn;
            } else {
                $return = null;
            }
        }

        return $return;
    }

    /**
     * Unenrol user from the course if enrolled using wallet enrolment.
     * using this to refund the users balance again.
     * @param  stdClass $instance
     * @param  int      $userid
     * @return void
     */
    public function unenrol_user(stdClass $instance, $userid) {
        global $DB;

        $config = config::make();
        $instance = $this->get_helper($instance);
        // Check if refund upon unenrolment is enabled.
        $enabled = $config->unenrolrefund;

        if (empty($enabled)) {
            return parent::unenrol_user($instance, $userid);
        }

        $enrolrecord = $DB->get_record('user_enrolments', ['enrolid' => $instance->id, 'userid' => $userid]);
        $enrolstart = $enrolrecord->timestart;
        $enrolend = $enrolrecord->timeend;
        $refundperiod = $config->unenrolrefundperiod;
        $now = timedate::time();

        if (
            (!empty($enrolend) && $now > $enrolend) // The enrolmet already ended.
            || ($now > $enrolstart && !empty($refundperiod) && ($now - $enrolstart) > $refundperiod) // Passed the period.
        ) {
            // Condition for refunding aren't met.
            return parent::unenrol_user($instance, $userid);
        }

        $rawcost = $this->get_cost_after_discount($userid, $instance);
        // Check for refunding fee.
        $fee = intval($config->unenrolrefundfee);
        $cost = $rawcost - ($rawcost * $fee / 100);

        // Check for previously used coupon.
        $coupons = $DB->get_records('enrol_wallet_coupons_usage', ['userid' => $userid, 'instanceid' => $instance->id]);
        $credit = $cost;

        if (!empty($coupons)) {
            foreach ($coupons as $coupon) {
                $coupon = type_base::make($coupon);
                // What the user paid from the refundable cost, after the value of the coupon.
                $credit = $coupon->get_discounted_value($credit);
            }
        }

        if ($credit <= 0) {
            return parent::unenrol_user($instance, $userid);
        }

        if ($credit > $cost) {
            // Shouldn't happen.
            $credit = $cost;
        }

        // Credit the user.
        $a = [
            'fee'        => $cost - $credit,
            'credit'     => $credit,
            'coursename' => get_course($instance->courseid)->fullname,
        ];
        $desc = get_string('refunduponunenrol_desc', 'enrol_wallet', $a);
        $op = new balance_op($userid);

        // Given back as it was paid (refundable, non refundable, gift); a payment without that record, as a gift.
        $debitid = (int)$DB->get_field_sql(
            "SELECT MAX(id) FROM {enrol_wallet_transactions}
                                             WHERE userid = :userid AND type = 'debit' AND opby = :opby AND thingid = :instanceid",
            ['userid' => $userid, 'opby' => balance_op::D_ENROL_INSTANCE, 'instanceid' => $instance->id]
        );
        $restored = $debitid ? $op->restore($credit, balance_op::C_UNENROL, $instance->id, $debitid, $desc) : null;
        if ($restored === null) {
            $op->credit($credit, balance_op::C_UNENROL, $instance->id, $desc, false, false);
        }

        return parent::unenrol_user($instance, $userid);
    }

    /**
     * Does this plugin allow manual changes in user_enrollments table?
     *
     * All plugins allowing this must implement 'enrol/xxx:manage' capability
     *
     * @param  stdClass $instance course enrol instance
     * @return bool     - true means it is possible to change enrol period and status in user_enrolments table
     */
    public function allow_manage(stdClass $instance) {
        return true;
    }

    /**
     * Does this plugin support some way to user to self enrol?
     *
     * @param  stdClass $instance course enrol instance
     * @return bool     - true means show "Enrol me in this course" link in course UI
     */
    public function show_enrolme_link(stdClass $instance) {
        if (true !== $this->can_self_enrol($instance, false)) {
            return false;
        }

        return true;
    }

    /**
     * Return true if we can add a new instance to this course.
     *
     * @param  int  $courseid
     * @return bool
     */
    public function can_add_instance($courseid) {
        global $DB;
        $context = context_course::instance($courseid, MUST_EXIST);

        if (!has_capability('moodle/course:enrolconfig', $context) || !has_capability('enrol/wallet:config', $context)) {
            return false;
        }

        // Check the number of allowed instances.
        $count = $DB->count_records('enrol', ['courseid' => $courseid, 'enrol' => 'wallet']);

        if ($multiple = config::make()->allowmultipleinstances) {
            if (empty($multiple)) {
                return true;
            }

            if ($count >= $multiple) {
                return false;
            }
        }

        return true;
    }

    /**
     * Self enrol user to course.
     *
     * Requests of the same user for the same instance run one after the other, and one that finds the user already enrolled
     * does nothing: a double tap, or a request repeated on a slow network, is charged once.
     *
     * @param  stdClass      $instance enrolment instance
     * @param  stdClass|null $user     User to enrol and deduct fees from
     * @param  bool          $charge   Charge the user to enrol (only false in case of enrol coupons)
     * @return bool|array    true if enrolled else error code and message
     */
    public function enrol_self(stdClass $instance, $user = null, $charge = true) {
        global $USER;

        if (empty($user)) {
            $user = $USER;
        }

        $lock = lock_config::get_lock_factory('enrol_wallet')->get_lock("enrol_{$instance->id}_{$user->id}", 30);

        if (!$lock) {
            throw new moodle_exception('locktimeout');
        }

        try {
            if ($this->has_running_enrolment((int)$instance->id, (int)$user->id)) {
                return false;
            }

            return $this->charge_and_enrol($instance, $user, $charge);
        } finally {
            $lock->release();
        }
    }

    /**
     * Does the user have an active enrolment in this instance that has not ended? There is nothing to buy then.
     *
     * @param  int  $instanceid
     * @param  int  $userid
     * @return bool
     */
    public function has_running_enrolment(int $instanceid, int $userid): bool {
        global $DB;

        $ue = $DB->get_record('user_enrolments', ['enrolid' => $instanceid, 'userid' => $userid], 'id, status, timeend');

        return $ue && $ue->status == ENROL_USER_ACTIVE && (empty($ue->timeend) || $ue->timeend > timedate::time());
    }

    /**
     * Charge the user and enrol them. Must be called from enrol_self() only, which holds the lock.
     *
     * @param  stdClass   $instance enrolment instance
     * @param  stdClass   $user     User to enrol and deduct fees from
     * @param  bool       $charge   Charge the user to enrol
     * @return bool|array true if enrolled else error code and message
     */
    private function charge_and_enrol(stdClass $instance, stdClass $user, bool $charge) {
        global $CFG, $DB;
        require_once("$CFG->dirroot/enrol/wallet/locallib.php");

        // Get the name of the course.
        $instance = $this->get_helper($instance, $user->id);
        $op = new balance_op($user->id, $instance->get_course_category());
        // Get the final cost after discount (if there is no discount it return the full cost).
        $costafter = $instance->get_cost_after_discount();

        if (null === $costafter) {
            return false;
        }

        $charge = $charge && ($costafter >= 0.01);

        // A balance kept in WordPress is out of the database transaction below: what was taken there is given back.
        $source = config::make()->walletsource;
        $wordpress = $charge && !\in_array($source, [null, false], true) && (int)$source === balance::WP;
        $balancebefore = $wordpress ? $op->get_main_balance() : 0;

        $timestart = timedate::time();
        $timeend = ($instance->enrolperiod) ? $timestart + $instance->enrolperiod : 0;

        // The charge and the enrolment are done together or not at all. A failure in any of them, or in the code observing
        // them (an \Error too), cancels both: the student is never charged without being enrolled, nor enrolled for free.
        $transaction = $DB->start_delegated_transaction();
        try {
            if ($charge) {
                $canborrow = enrol_wallet_is_borrow_eligible($user->id);

                // Deduct fees from user's account.
                if (!$op->debit($costafter, balance_op::D_ENROL_INSTANCE, $instance->id, '', $canborrow)) {
                    $op->fallback(new moodle_exception('cannotdeductbalance', 'enrol_wallet'));
                }
            }

            $conditions = [
                'userid'    => $user->id,
                'enrolid'   => $instance->id,
                'timestart' => $timestart,
                'timeend'   => $timeend,
                'status'    => ENROL_USER_ACTIVE,
            ];

            // Some times the user is not enrolled at the first attempt: a few more attempts, never an endless loop.
            $attempts = 0;
            do {
                if (++$attempts > 3) {
                    throw new moodle_exception('enrolfailed', 'enrol_wallet');
                }
                $this->enrol_user($instance, $user->id, $instance->roleid, $timestart, $timeend, null, true);
            } while (!$DB->record_exists('user_enrolments', $conditions));

            // The last use of a coupon may be taken by another student now: then nothing is charged at the lower price.
            $instance->use_discount_coupon();

            $transaction->allow_commit();
        } catch (\Throwable $e) {
            try {
                $transaction->rollback($e);
            } catch (\Throwable $rethrown) {
                // The rollback throws the error again: it is thrown below, after the refund.
                unset($rethrown);
            }

            if ($wordpress) {
                $this->refund_wordpress_debit($user->id, $balancebefore, $costafter, $instance->id);
            }

            throw $e;
        }

        \core\notification::success(get_string('youenrolledincourse', 'enrol'));

        // Tell the discounts that the purchase is done. The coupon is already used.
        $instance->post_purchase($costafter);

        $instance->reset_static_cache();

        // Unset the session coupon to make sure not used again.
        // This is a double check, already included in mark_coupon_used().
        coupons::unset_session_coupon();

        // Now apply the cashback if enabled.
        $cashbackenabled = config::make()->cashback;

        if ($cashbackenabled) {
            $op->apply_cashback();
        }

        // Send welcome message.
        if ($instance->customint4 != ENROL_DO_NOT_SEND_EMAIL) {
            $this->email_welcome_message($instance, $user);
        }

        return true;
    }

    /**
     * Give back a debit of a failed enrolment from a balance kept in WordPress.
     *
     * Only what was really taken, read from the balance itself: the debit may have failed before, or after, reaching it.
     *
     * @param int   $userid
     * @param float $balancebefore the balance before the enrolment
     * @param float $cost          the cost of the enrolment, the most that can be given back
     * @param int   $instanceid
     */
    private function refund_wordpress_debit(int $userid, float $balancebefore, float $cost, int $instanceid): void {
        $op = new balance_op($userid);
        $taken = round(min($cost, $balancebefore - $op->get_main_balance()), 2);
        if ($taken >= 0.01) {
            $op->credit($taken, balance_op::C_ROLLBACK, $instanceid, 'Refund due to error', false, false);
        }
    }

    /**
     * Check for other enrol_wallet instances, return true if there is a cheaper one.
     *
     * @param  stdClass $thisinstance the id of this instances.
     * @return bool
     */
    public function hide_due_cheaper_instance(stdClass $thisinstance): bool {
        global $DB, $USER;

        if (empty(config::make()->hidecheaperinstances)) {
            return false;
        }

        $thisinstance = $this->get_helper($thisinstance);
        $courseid = $thisinstance->courseid;

        // Check the status of this instance.
        $thisid = $thisinstance->id;
        $thiscost = $this->get_cost_after_discount($USER->id, $thisinstance, true);
        $thisenrolstat = $this->can_self_enrol($thisinstance);
        $thiscanenrol = (true === $thisenrolstat);
        $thisinsuf = (self::INSUFFICIENT_BALANCE == $thisenrolstat || self::INSUFFICIENT_BALANCE_DISCOUNTED == $thisenrolstat);

        // Get the other instances.
        $instances = $DB->get_records('enrol', ['courseid' => $courseid, 'enrol' => 'wallet'], 'cost ASC');

        // No need to check if there is only one instance.
        if (count($instances) < 2) {
            return false;
        }

        // Check the status of other instance.
        $hide = false;

        foreach ($instances as $instance) {
            // Don't compare the instance with itself.
            if ($thisid == $instance->id) {
                continue;
            }

            $wallet = self::get_plugin();
            $instance = new instance($instance, $USER->id);
            $instance->mark_as_dirty();
            $othercost = $instance->get_cost_after_discount(true);
            $enrolstat = $wallet->can_self_enrol($instance);
            $canenrol = (true === $enrolstat);
            $insuf = (self::INSUFFICIENT_BALANCE == $enrolstat || self::INSUFFICIENT_BALANCE_DISCOUNTED == $enrolstat);

            // Hide if can enrol in other and is cheaper or cannot enrol in this one.
            if ($canenrol && ($othercost < $thiscost || !$thiscanenrol)) {
                $hide = true;
                break;
            }

            // Both insuficient but there is a cheaper one.
            if ($insuf && $thisinsuf && $othercost < $thiscost) {
                $otherinsuf = true;
            }
        }

        // Cannot enrol in any but there is other cheaper with insufficient balance.
        if (!$hide && !empty($otherinsuf) && !$thiscanenrol) {
            $hide = true;
        }

        return $hide;
    }

    /**
     * Check if there is restriction according to other courses enrolment.
     * Return false if not restricted and string with required courses names in case if restricted.
     * @param  stdClass     $instance
     * @return false|string
     */
    public function is_course_enrolment_restriction(stdClass $instance): false|string {
        return courses::is_restricted($instance);
    }

    /**
     * Creates course enrol form, checks if form submitted
     * and enrols user if necessary. It can also redirect.
     *
     * @param  stdClass $instance
     * @return string   html text, usually a form in a text box
     */
    public function enrol_page_hook(stdClass $instance) {
        global $OUTPUT, $USER, $CFG;
        require_once("$CFG->dirroot/enrol/wallet/locallib.php");
        $instance = $this->get_helper($instance);

        // If modern pricing table is enabled, render all wallet instances together in a clean responsive grid.
        $enablepricingtable = config::make()->enablepricingtable ?? 1;
        if (!empty($enablepricingtable)) {
            static $renderedcourses = [];
            if (!empty($renderedcourses[$instance->courseid])) {
                return '';
            }
            $renderedcourses[$instance->courseid] = true;

            $pricingtable = $this->render_pricing_table($instance);
            if (!empty($pricingtable)) {
                return $OUTPUT->box($pricingtable, 'generalbox wallet-pricing-box border-0 bg-transparent p-0 shadow-none');
            }
        }

        // Hide this instance in case of existance of another avaliable one with lower cost.
        if ($this->hide_due_cheaper_instance($instance)) {
            return '';
        }

        // Todo: Auto enrol and redirect to course page in case of future
        // packages and subscriptions.
        enrolpage_viewed::create_and_trigger($instance);

        $couponsetting = config::make()->coupons;
        $costafter = $instance->get_cost_after_discount();
        $costbefore = $instance->cost;

        $enrolstatus = $this->can_self_enrol($instance);

        $output = '';

        if (coupons::is_enabled()) {
            $formdata = new stdClass();
            $formdata->header = $this->get_instance_name($instance);
            $formdata->instance = $instance;
            $formdata->url = (new \moodle_url('/enrol/index.php', ['id' => $instance->courseid]))->out();
            $couponaction = actions::APPLY_COUPON->url();
            $couponform = new applycoupon_form($couponaction, $formdata);

            if ($submitteddata = $couponform->get_data()) {
                $couponform->process_coupon_data($submitteddata);
            }
        }

        if (true === $enrolstatus) {
            $confirmpage = pages::CONFIRM_ENROL->url();
            // This user can self enrol using this instance.
            $form = new enrol_form($confirmpage, $instance);
            $instanceid = optional_param('instance', 0, PARAM_INT);

            if ((int)$instance->id === $instanceid) {
                // If form validates user can purchase enrolment with wallet balance.
                $data = $form->get_data();

                if (!empty($data) && $data->instance == $instance->id) {
                    $this->enrol_self($instance, $USER);

                    return '';
                }
            }

            ob_start();
            $form->display();
            $output .= ob_get_clean();

            // Now prepare the coupon form.
            // Check the coupons settings first.
            if (coupons::is_enabled() && $costafter != 0) {
                ob_start();
                $couponform->display();
                $output .= ob_get_clean();
            }
        } else if (
            self::INSUFFICIENT_BALANCE == $enrolstatus
            || self::INSUFFICIENT_BALANCE_DISCOUNTED == $enrolstatus
        ) {
            $balancehelper = new balance(0, $instance->get_course_category());
            $balance = $balancehelper->get_valid_balance();
            // This user has insufficient wallet balance to be directly enrolled.
            // So we will show him several ways for payments or recharge his wallet.
            $data = new stdClass();
            $data->header = $this->get_instance_name($instance);
            $data->instance = $instance;
            $a = [
                'cost_before'  => $costbefore,
                'cost_after'   => $costafter,
                'user_balance' => $balance,
                'currency'     => $instance->currency,
            ];

            if ($enrolstatus == self::INSUFFICIENT_BALANCE) {
                $data->info = get_string('insufficient_balance', 'enrol_wallet', $a);
            } else {
                $data->info = get_string('insufficient_balance_discount', 'enrol_wallet', $a);
            }

            $form = new insuf_form(null, $data);
            ob_start();
            $form->display();
            $output .= ob_get_clean();

            // Now prepare the coupon form.
            if (coupons::is_enabled()) {
                ob_start();
                $couponform->display();
                $output .= ob_get_clean();
            }

            // If the payment enbled in this instance, display the payment button.
            if (!empty($instance->customint1) && !empty($instance->currency)) {
                $output .= self::show_payment_info($instance);
            }

            // If payment is enabled in general, adding topup option.
            if (payment::is_topup_available()) {
                $topupurl = pages::TOPUP->url();
                $topupform = new topup_form($topupurl, $data);

                ob_start();
                $topupform->display();
                $output .= ob_get_clean();
            }
        } else {
            // This user cannot enrol using this instance. Using an empty form to keep
            // the UI consistent with other enrolment plugins that returns a form.
            $data = new stdClass();
            $data->header = $this->get_instance_name($instance);
            $data->info = $enrolstatus;
            $data->instance = $instance;

            // The can_self_enrol call returns a button to the login page if the user is a
            // guest or not logged in, setting the login url to the form if that is the case.
            $url = (isguestuser() || !isloggedin()) ? get_login_url() : null;
            $form = new empty_form($url, $data);

            ob_start();
            $form->display();
            $output .= ob_get_clean();
        }
        $offers = new offers($instance);
        $output .= $offers->format_offers_descriptions();

        return $OUTPUT->box($output);
    }

    /**
     * Render the modern pricing table comparing all available wallet instances in the course.
     *
     * @param stdClass $firstinstance
     * @return string HTML
     */
    public function render_pricing_table(stdClass $firstinstance): string {
        global $DB, $USER, $OUTPUT, $CFG;
        require_once("$CFG->dirroot/enrol/wallet/locallib.php");

        $firsthelper = $this->get_helper($firstinstance);
        $courseid = $firsthelper->courseid;
        $instances = $DB->get_records('enrol', ['courseid' => $courseid, 'enrol' => 'wallet', 'status' => ENROL_INSTANCE_ENABLED], 'sortorder ASC, id ASC');

        if (empty($instances)) {
            return '';
        }

        $config = config::make();
        $coursecontext = \context_course::instance($courseid);

        // Regional filtering & country detection (single source of truth shared with can_self_enrol).
        $resolved = \enrol_wallet\local\utils\geo::resolve_course_region($instances, $coursecontext);
        $displayinstances = $resolved['displayinstances'];
        $availableregions = $resolved['availableregions'];
        $activeregion = $resolved['activeregion'];

        // Build region switcher items only if user has permission and multiple regions exist.
        $regionswitcher = [];
        $hasregionswitcher = false;
        $isadminpreview = false;

        $canviewswitcher = \enrol_wallet\local\utils\geo::can_view_switcher($coursecontext);
        $ismanager = \enrol_wallet\local\utils\geo::is_manager($coursecontext);

        if ($canviewswitcher && count($availableregions) > 1) {
            $hasregionswitcher = true;
            $isadminpreview = $ismanager;
            global $PAGE;
            foreach ($availableregions as $r) {
                try {
                    $switchurl = new \moodle_url($PAGE->url);
                    $switchurl->param('wallet_region', $r);
                } catch (\Exception $e) {
                    $switchurl = new \moodle_url('/enrol/index.php', ['id' => $courseid, 'wallet_region' => $r]);
                }
                $regionswitcher[] = [
                    'region' => $r,
                    'label' => \enrol_wallet\local\utils\geo::get_region_label($r),
                    'is_active' => ($r === $activeregion),
                    'switch_url' => $switchurl->out(false),
                ];
            }
        }

        $balancehelper = new \enrol_wallet\local\wallet\balance(0, $firsthelper->get_course_category());
        $userbalance = $balancehelper->get_valid_balance();
        $currency = $config->currency ?? 'EGP';

        $cards = [];
        $count = count($displayinstances);
        $colclass = match (true) {
            $count === 1 => 'col-12 col-md-8 col-lg-6',
            $count === 2 => 'col-12 col-md-6 col-lg-5',
            $count === 3 => 'col-12 col-md-6 col-lg-4',
            default => 'col-12 col-md-6 col-lg-3',
        };

        $defaultcolor = trim($config->pricingtabledefaultcolor ?? '');
        if (preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $defaultcolor) !== 1) {
            $defaultcolor = '#0d6efd';
        }

        // Pre-fetch course and current user's enrolments in bulk (zero N+1 queries).
        $course = get_course($courseid);
        $coursename = format_string($course->fullname, true, ['context' => $coursecontext]);
        $enrolledids = [];
        if (!empty($displayinstances) && !empty($USER->id) && isloggedin() && !isguestuser()) {
            $displayids = array_map(fn($i) => (int)$i->id, $displayinstances);
            [$insql, $inparams] = $DB->get_in_or_equal($displayids, SQL_PARAMS_NAMED, 'enrol');
            $inparams['userid'] = $USER->id;
            $enrolledids = array_flip($DB->get_fieldset_select(
                'user_enrolments',
                'enrolid',
                "userid = :userid AND enrolid $insql",
                $inparams
            ));
        }

        foreach ($displayinstances as $inst) {
            $helper = $this->get_helper($inst, $USER->id);
            $costafter = $helper->get_cost_after_discount();
            $costbefore = $helper->cost;
            $enrolstatus = $this->can_self_enrol($helper);

            // Duration text.
            $duration = '';
            if (!empty($helper->enrolperiod)) {
                $days = (int)round($helper->enrolperiod / DAYSECS);
                if ($days % 365 === 0) {
                    $years = (int)($days / 365);
                    $duration = ($years === 1) ? get_string('period_year', 'enrol_wallet') : get_string('period_years', 'enrol_wallet', $years);
                } else if ($days % 30 === 0) {
                    $months = (int)($days / 30);
                    $duration = ($months === 1) ? get_string('period_month', 'enrol_wallet') : get_string('period_months', 'enrol_wallet', $months);
                } else {
                    $duration = get_string('period_days', 'enrol_wallet', $days);
                }
            } else {
                $duration = get_string('period_lifetime', 'enrol_wallet');
            }

            // Features list & Rich text formatting.
            $features = [];
            $featureshtml = '';
            $rawfeatures = trim($helper->customtext4 ?? '');

            if (!empty($rawfeatures)) {
                // If it already contains HTML tags (like <p>, <ul>, <li>, <div>, <br>), format it directly with Moodle filters.
                if (preg_match('/<[a-z][\s\S]*>/i', $rawfeatures)) {
                    $featureshtml = format_text($rawfeatures, FORMAT_HTML, ['context' => $coursecontext]);
                } else {
                    // Plain text: convert line-by-line into structured HTML list.
                    $lines = preg_split('/\r\n|\r|\n/', $rawfeatures);
                    $listitems = [];
                    foreach ($lines as $line) {
                        $line = trim($line);
                        if (empty($line)) {
                            continue;
                        }
                        $isdisabled = false;
                        if (str_starts_with($line, '-') || str_starts_with($line, 'x ') || str_starts_with($line, 'X ')) {
                            $isdisabled = true;
                            $line = ltrim(substr($line, 1));
                        }
                        $features[] = [
                            'text' => s($line),
                            'is_disabled' => $isdisabled,
                        ];
                        $class = $isdisabled ? 'is-disabled' : 'is-enabled';
                        $content = $isdisabled ? '<del>' . s($line) . '</del>' : s($line);
                        $listitems[] = '<li class="' . $class . '">' . $content . '</li>';
                    }
                    if (!empty($listitems)) {
                        $featureshtml = '<ul class="wallet-features-list">' . implode('', $listitems) . '</ul>';
                    }
                }
            } else {
                $features[] = [
                    'text' => get_string('defaultfeature_access', 'enrol_wallet'),
                    'is_disabled' => false,
                ];
                $featureshtml = '<ul class="wallet-features-list"><li class="is-enabled">' . s(get_string('defaultfeature_access', 'enrol_wallet')) . '</li></ul>';
            }

            // Badge & Color.
            $meta = \enrol_wallet\local\utils\geo::unpack_card_meta($helper->customchar1 ?? '');
            $badge = trim($helper->customchar2 ?? '');
            $rawcolor = trim($meta['color'] ?? '');
            $accentcolor = (preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $rawcolor) === 1)
                ? $rawcolor
                : $defaultcolor;
            $cardregion = $meta['region'] ?? \enrol_wallet\local\utils\geo::REGION_GLOBAL;

            $isfeatured = !empty($badge) || !empty($rawcolor);

            // Enrolment & payment status (looked up from pre-fetched map).
            $isenrolled = isset($enrolledids[$helper->id]);

            $canenrolbalance = ($enrolstatus === true && !$isenrolled);
            $candirectpay = false;
            $paymentitemid = 0;
            $paymentcost = '';
            $paymentsuccessurl = '';
            $paymentdescription = '';

            if (!$isenrolled && ($enrolstatus === self::INSUFFICIENT_BALANCE || $enrolstatus === self::INSUFFICIENT_BALANCE_DISCOUNTED)) {
                if (!empty($helper->customint1) && !empty($helper->currency)) {
                    $costtopay = $costafter;
                    if ($currency === $helper->currency && $userbalance > 0) {
                        $costtopay = max(0, $costafter - $userbalance);
                    }
                    if ($costtopay >= 0.01) {
                        $paymentitem = \enrol_wallet\payment\item::create_item($costtopay, $helper->currency, $USER->id, $helper->id);
                        $candirectpay = true;
                        $paymentitemid = $paymentitem->get('id');
                        $paymentcost = \core_payment\helper::get_cost_as_string($costtopay, $helper->currency);
                        $paymentsuccessurl = \enrol_wallet\payment\service_provider::get_success_url('wallet', $helper->id)->out(false);
                        $paymentdescription = get_string('purchasedescription', 'enrol_wallet', $coursename);
                    }
                }
            }

            $restrictionmsg = '';
            if (!$isenrolled && !$canenrolbalance && !$candirectpay) {
                if (is_string($enrolstatus)) {
                    $restrictionmsg = $enrolstatus;
                }
            }

            $cards[] = [
                'instanceid' => $helper->id,
                'courseid' => $courseid,
                'region' => $cardregion,
                'name' => $this->get_instance_name($helper),
                'cost' => ((int)$costafter == $costafter) ? (int)$costafter : number_format($costafter, 2),
                'cost_before' => ((int)$costbefore == $costbefore) ? (int)$costbefore : number_format($costbefore, 2),
                'has_discount' => ($costafter < $costbefore),
                'currency' => $helper->currency ?: $currency,
                'duration' => $duration,
                'features' => $features,
                'features_html' => $featureshtml,
                'badge' => $badge,
                'accentcolor' => $accentcolor,
                'is_featured' => $isfeatured,
                'featured_header' => !empty($badge) ? $badge : get_string('mostpopular', 'enrol_wallet'),
                'colclass' => $colclass,
                'is_enrolled' => $isenrolled,
                'courseurl' => (new \moodle_url('/course/view.php', ['id' => $courseid]))->out(false),
                'can_enrol_balance' => $canenrolbalance,
                'confirmpage' => (\enrol_wallet\local\urls\pages::CONFIRM_ENROL->url(['id' => $courseid, 'instance' => $helper->id]))->out(false),
                'sesskey' => sesskey(),
                'can_direct_pay' => $candirectpay,
                'payment_itemid' => $paymentitemid,
                'payment_cost' => $paymentcost,
                'payment_successurl' => $paymentsuccessurl,
                'payment_description' => $paymentdescription,
                'restriction_msg' => $restrictionmsg,
                'coupons_enabled' => \enrol_wallet\local\coupons\coupons::is_enabled(),
                'coupon_action_url' => \enrol_wallet\local\urls\actions::APPLY_COUPON->url()->out(false),
                'enrol_page_url' => (new \moodle_url('/enrol/index.php', ['id' => $courseid]))->out_as_local_url(false),
                'show_topup_link' => \enrol_wallet\local\utils\payment::is_topup_available(),
                'topupurl' => \enrol_wallet\local\urls\pages::WALLET_TOPUP->url()->out(false),
            ];
        }

        $title = trim($config->pricingtabletitle ?? '');
        if (empty($title)) {
            $title = get_string('defaultpricingtabletitle', 'enrol_wallet');
        }
        $subtitle = trim($config->pricingtablesubtitle ?? '');
        $showbalance = !empty($config->showwalletbalance);

        $templatecontext = [
            'hastitle' => !empty($title) || $showbalance || $hasregionswitcher,
            'title' => $title,
            'subtitle' => $subtitle,
            'showbalance' => $showbalance,
            'userbalance' => ((int)$userbalance == $userbalance) ? (int)$userbalance : number_format($userbalance, 2),
            'currency' => $currency,
            'topupurl' => \enrol_wallet\local\utils\payment::is_topup_available() ? \enrol_wallet\local\urls\pages::WALLET_TOPUP->url()->out(false) : '',
            'has_region_switcher' => $hasregionswitcher,
            'is_admin_preview' => $isadminpreview,
            'region_switcher' => $regionswitcher,
            'active_region_label' => \enrol_wallet\local\utils\geo::get_region_label($activeregion),
            'cards' => $cards,
        ];

        return $OUTPUT->render_from_template('enrol_wallet/pricing_table', $templatecontext);
    }

    /**
     * Checks if user can self enrol.
     *
     * @param  stdClass    $instance           enrolment instance
     * @param  bool        $checkuserenrolment if true will check if user enrolment is inactive.
     *                                         used by navigation to improve performance.
     * @return bool|string true if successful, else error message or false.
     */
    public function can_self_enrol(stdClass $instance, $checkuserenrolment = true) {
        global $CFG, $DB, $OUTPUT, $USER;
        $repurchase = config::make()->repurchase;
        $instance = $this->get_helper($instance);

        if (isguestuser() || !isloggedin()) {
            // Can not enrol guest or unauthenticated user.
            $costafter = $instance->get_cost_after_discount();
            $costbefore = $instance->cost;
            $currency = $instance->currency ?? config::make()->currency ?? '';
            $coststr = get_string('credit_cost', 'enrol_wallet');
            $costinfo = '';
            if (isset($costbefore) && is_numeric($costbefore) && $costbefore >= 0) {
                if ($costbefore != $costafter) {
                    $costinfo = \html_writer::div("<strong>$coststr:</strong> <del>{$costbefore} {$currency}</del> <strong>{$costafter} {$currency}</strong>", 'mb-2');
                } else {
                    $costinfo = \html_writer::div("<strong>$coststr:</strong> <strong>{$costbefore} {$currency}</strong>", 'mb-2');
                }
            }

            return $costinfo . \html_writer::div(get_string('noguestaccess', 'enrol'), 'mb-2') . $OUTPUT->continue_button(get_login_url());
        }

        // Check if user has the capability to enrol in this context.
        if (!has_capability('enrol/wallet:enrolself', context_course::instance($instance->courseid))) {
            return get_string('canntenrol', 'enrol_wallet');
        }

        // Check if user is a parent only if auth wallet exists.
        if (file_exists($CFG->dirroot . '/auth/parent/lib.php')) {
            require_once($CFG->dirroot . '/auth/parent/lib.php');

            if (auth_parent_is_parent($USER)) {
                return get_string('canntenrol', 'enrol_wallet');
            }
        }

        // Enforce regional pricing eligibility during self-enrolment and confirmation (not just visually).
        $config = config::make();
        $enablegeopricing = !isset($config->enablegeopricing) || !empty($config->enablegeopricing);
        if ($enablegeopricing && ($checkuserenrolment === false || !empty($instance->customchar1))) {
            $courseinstances = $DB->get_records(
                'enrol',
                ['courseid' => $instance->courseid, 'enrol' => 'wallet', 'status' => ENROL_INSTANCE_ENABLED],
                'sortorder ASC, id ASC'
            );
            $coursecontext = context_course::instance($instance->courseid);
            if (
                !empty($courseinstances)
                && !\enrol_wallet\local\utils\geo::is_instance_allowed_for_user($instance, $courseinstances, $coursecontext)
            ) {
                return get_string('regionnotallowed', 'enrol_wallet');
            }
        }

        $now = timedate::time();

        if ($checkuserenrolment) {
            // Check if user is already enroled.
            if ($ue = $DB->get_record('user_enrolments', ['userid' => $USER->id, 'enrolid' => $instance->id])) {
                // Check if repurchase enabled, the enrolment already endded and the user isn't suspended.
                if (!$repurchase || (!empty($ue->timeend) && $ue->timeend > $now) || $ue->status == ENROL_USER_SUSPENDED) {
                    return get_string('alreadyenroled', 'enrol_wallet');
                }
            }
        }

        $return = [];

        // Disabled instance.
        if ($instance->status != ENROL_INSTANCE_ENABLED) {
            $return[] = get_string('canntenrol', 'enrol_wallet');
        }

        // Cannot enrol early.
        if ($instance->enrolstartdate != 0 && $instance->enrolstartdate > $now) {
            $return[] = get_string('canntenrolearly', 'enrol_wallet', userdate($instance->enrolstartdate));
        }

        // Cannot enrol late.
        if ($instance->enrolenddate != 0 && $instance->enrolenddate < $now) {
            $return[] = get_string('canntenrollate', 'enrol_wallet', userdate($instance->enrolenddate));
        }

        // New enrols not allowed.
        if (!$instance->customint6) {
            $return[] = get_string('canntenrol', 'enrol_wallet');
        }

        // Max enrolments reached.
        if ($instance->customint3 > 0) {
            // Max enrol limit specified.
            $count = $DB->count_records('user_enrolments', ['enrolid' => $instance->id]);

            if ($count >= $instance->customint3) {
                // Bad luck, no more self enrolments here.
                $return[] = get_string('maxenrolledreached', 'enrol_wallet');
            }
        }

        // Check the restrictions upon other courses enrollment.
        if ($coursesnames = courses::is_restricted($instance)) {
            $a = [
                'courses' => $coursesnames,
                'number'  => $instance->customint7,
            ];
            $return[] = get_string('othercourserestriction', 'enrol_wallet', $a);
        }

        // Check the cohorts restrictions.
        if ($cohortsrequired = cohorts::is_restricted($instance)) {
            $return[] = $cohortsrequired;
        }

        if (!empty(config::make()->restrictionenabled) && !empty($instance->customtext2)) {
            $info = new info($instance);

            if (!$info->is_available($reasons, true, $USER->id)) {
                $return[] = $reasons;
            }
        }

        // All restrictions checked.
        if (!empty($return)) {
            // Display them all.
            return implode('<br> &' . ' ', $return);
        }

        // Non valid cost.
        if (!isset($instance->cost) || !is_numeric($instance->cost) || $instance->cost < 0) {
            return get_string('nocost', 'enrol_wallet');
        }

        // Insufficient balance.
        $costafter = $instance->get_cost_after_discount();

        // Check if the discount gives acceptable cost.
        if (!is_numeric($costafter) || $costafter < 0) {
            return get_string('nocost', 'enrol_wallet');
        }

        require_once("{$CFG->dirroot}/enrol/wallet/locallib.php");

        $this->costafter[$instance->id] = $costafter;

        $balancehelper = new balance(0, $instance->get_course_category());

        $costbefore = $instance->cost;
        $balance = $balancehelper->get_valid_balance();
        $canborrow = enrol_wallet_is_borrow_eligible($USER->id);

        if ($balance < $costafter && !$canborrow) {
            if ($costbefore == $costafter) {
                return self::INSUFFICIENT_BALANCE;
            }

            return self::INSUFFICIENT_BALANCE_DISCOUNTED;
        }

        return true;
    }

    /**
     * Get the instance class.
     * @param  \stdClass|int $instance
     * @param  int           $userid
     * @return instance
     */
    protected function get_helper(int|stdClass $instance, int $userid = 0): stdClass {
        global $USER;

        if (empty($userid)) {
            $userid = $USER->id;
        }

        if (is_number($instance)) {
            $instanceid = $instance;
        } else if (!empty($instance->id)) {
            $instanceid = $instance->id;
        } else {
            return $instance;
        }

        if (
            empty($this->instance)
            || ($this->instance->id != $instanceid)
            || $userid != $this->instance->get_userid()
        ) {
            if ($instance instanceof instance && $userid == $instance->get_userid()) {
                $this->instance = $instance;

                return $instance;
            }

            $this->instance = new instance($instance, $userid);
        }

        return $this->instance;
    }

    /**
     * Return information for enrolment instance containing list of parameters required
     * for enrolment, name of enrolment plugin etc.
     *
     * @param  stdClass $instance enrolment instance
     * @return stdClass instance info.
     */
    public function get_enrol_info(stdClass $instance) {
        global $USER;

        $instanceinfo = new stdClass();
        $instanceinfo->id = $instance->id;
        $instanceinfo->courseid = $instance->courseid;
        $instanceinfo->type = $this->get_name();
        $instanceinfo->name = $this->get_instance_name($instance);
        $instanceinfo->status = $this->can_self_enrol($instance);

        // The Moodle app hides a method without a true status. When only the balance is missing, the app must offer the
        // enrolment to show the price and what is missing. The balance is checked again before the user pays.
        if (mobile::can_spend() && mobile::is_low_balance($instanceinfo->status)) {
            $instanceinfo->status = true;
        }
        $instanceinfo->cost = $this->get_cost_after_discount($USER->id, $instance);

        return $instanceinfo;
    }

    /**
     * Add new instance of enrol plugin with default settings.
     * @param  stdClass $course
     * @return int      id of new instance
     */
    public function add_default_instance($course) {
        $fields = $this->get_instance_defaults();

        return $this->add_instance($course, $fields);
    }

    /**
     * Send welcome email to specified user.
     *
     * @param  stdClass $instance
     * @param  stdClass $user     user record
     * @return void
     */
    protected function email_welcome_message($instance, $user) {
        global $CFG, $DB;

        $instance = $this->get_helper($instance, $user->id);

        $course = $DB->get_record('course', ['id' => $instance->courseid], '*', MUST_EXIST);
        $context = context_course::instance($course->id);

        $a = new stdClass();
        $a->coursename = format_string($course->fullname, true, ['context' => $context]);
        $a->profileurl = "$CFG->wwwroot/user/view.php?id=$user->id&course=$course->id";

        if ($instance->customtext1 !== null && trim($instance->customtext1) !== '') {
            $message = $instance->customtext1;
            $key = ['{$a->coursename}', '{$a->profileurl}', '{$a->fullname}', '{$a->email}'];
            $value = [$a->coursename, $a->profileurl, fullname($user), $user->email];
            $message = str_replace($key, $value, $message);

            if (strpos($message, '<') === false) {
                // Plain text only.
                $messagetext = $message;
                $messagehtml = text_to_html($messagetext, null, false, true);
            } else {
                // This is most probably the tag/newline soup known as FORMAT_MOODLE.
                $options = new \stdClass();
                $options->context = $context;
                $options->para = false;
                $options->newlines = true;
                $options->filter = true;

                $messagehtml = format_text($message, FORMAT_MOODLE, $options);
                $messagetext = html_to_text($messagehtml);
            }
        } else {
            $messagetext = get_string('welcometocoursetext', 'enrol_wallet', $a);
            $messagehtml = text_to_html($messagetext, null, false, true);
        }

        $subject = get_string('welcometocourse', 'enrol_wallet', format_string($course->fullname, true, ['context' => $context]));

        $sendoption = $instance->customint4;
        $contact = $this->get_welcome_email_contact($sendoption, $context);

        // Directly emailing welcome message rather than using messaging.
        email_to_user($user, $contact, $subject, $messagetext, $messagehtml);
    }

    /**
     * Sync all meta course links.
     *
     * Unenrols users that have exceeded the "longtimenosee" value set on wallet enrolment instances.
     *
     * @param  progress_trace $trace
     * @param  int            $courseid one course, empty mean all
     * @return int            0 means ok, 1 means error, 2 means plugin disabled
     */
    public function sync(progress_trace $trace, $courseid = null) {
        global $DB;

        if (!enrol_is_enabled('wallet')) {
            $trace->finished();

            return 2;
        }

        // Unfortunately this may take a long time, execution can be interrupted safely here.
        core_php_time_limit::raise();
        raise_memory_limit(MEMORY_HUGE);

        $trace->output('Verifying wallet enrolments...');

        $params = ['now' => timedate::time(), 'useractive' => ENROL_USER_ACTIVE, 'courselevel' => CONTEXT_COURSE];
        $coursesql = '';

        if ($courseid) {
            $coursesql = 'AND e.courseid = :courseid';
            $params['courseid'] = $courseid;
        }

        // Note: the logic of wallet enrolment guarantees that user logged in at least once (=== u.lastaccess set)
        // and that user accessed course at least once too (=== user_lastaccess record exists).

        // First deal with users that did not log in for a really long time - they do not have user_lastaccess records.
        $sql = "SELECT e.*, ue.userid
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON (e.id = ue.enrolid AND e.enrol = 'wallet' AND e.customint2 > 0)
                  JOIN {user} u ON u.id = ue.userid
                 WHERE :now - u.lastaccess > e.customint2
                       $coursesql";
        $rs = $DB->get_recordset_sql($sql, $params);

        foreach ($rs as $instance) {
            $userid = $instance->userid;
            unset($instance->userid);
            $this->unenrol_user($instance, $userid);
            $days = $instance->customint2 / DAYSECS;
            $msg = "unenrolling user $userid from course $instance->courseid as they have did not log in for at least $days days";
            $trace->output($msg, 1);
        }

        $rs->close();

        // Now unenrol from course user did not visit for a long time.
        $sql = "SELECT e.*, ue.userid
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON (e.id = ue.enrolid AND e.enrol = 'wallet' AND e.customint2 > 0)
                  JOIN {user_lastaccess} ul ON (ul.userid = ue.userid AND ul.courseid = e.courseid)
                 WHERE :now - ul.timeaccess > e.customint2
                       $coursesql";
        $rs = $DB->get_recordset_sql($sql, $params);

        foreach ($rs as $instance) {
            $userid = $instance->userid;
            unset($instance->userid);
            $this->unenrol_user($instance, $userid);
            $days = $instance->customint2 / DAYSECS;
            $msg = 'unenrolling user ' . $userid . ' from course ' . $instance->courseid .
            ' as they have did not access course for at least ' . $days . ' days';
            $trace->output($msg, 1);
        }

        $rs->close();

        $trace->output('...user wallet enrolment updates finished.');
        $trace->finished();

        $this->process_expirations($trace, $courseid);

        return 0;
    }

    /**
     * Returns the user who is responsible for wallet enrolments in given instance.
     *
     * Usually it is the first editing teacher - the person with "highest authority"
     * as defined by sort_by_roleassignment_authority() having 'enrol/wallet:manage'
     * capability.
     *
     * @param  int      $instanceid enrolment instance id
     * @return stdClass user record
     */
    protected function get_enroller($instanceid) {
        global $DB;

        if ($this->lasternollerinstanceid == $instanceid && $this->lasternoller) {
            return $this->lasternoller;
        }

        $instance = $this->get_instance_by_id($instanceid);
        $context = context_course::instance($instance->courseid);

        if ($users = get_enrolled_users($context, 'enrol/wallet:manage')) {
            $users = sort_by_roleassignment_authority($users, $context);
            $this->lasternoller = reset($users);
            unset($users);
        } else {
            $this->lasternoller = parent::get_enroller($instanceid);
        }

        $this->lasternollerinstanceid = $instanceid;

        return $this->lasternoller;
    }

    /**
     * Restore instance and map settings.
     *
     * @param restore_enrolments_structure_step $step
     * @param stdClass                          $data
     * @param stdClass                          $course
     * @param int                               $oldid
     */
    public function restore_instance(restore_enrolments_structure_step $step, stdClass $data, $course, $oldid) {
        global $DB;

        if ($step->get_task()->get_target() == backup::TARGET_NEW_COURSE) {
            $merge = false;
        } else {
            $merge = [
                'courseid' => $data->courseid,
                'enrol'    => $this->get_name(),
                'status'   => $data->status,
                'roleid'   => $data->roleid,
            ];
        }

        if ($merge && $instances = $DB->get_records('enrol', $merge, 'id')) {
            $instance = reset($instances);
            $instanceid = $instance->id;
        } else {
            if (!empty($data->customint5)) {
                if (!$step->get_task()->is_samesite()) {
                    // Use some id that can not exist in order to prevent wallet enrolment,
                    // because we do not know what cohort it is in this site.
                    $data->customint5 = -1;
                }
            }
            $instanceid = $this->add_instance($course, (array)$data);
            // Todo: Remove offers and restrictions related to other courses if not the same site.
        }

        $step->set_mapping('enrol', $oldid, $instanceid);
    }

    /**
     * Restore user enrolment.
     *
     * @param restore_enrolments_structure_step $step
     * @param stdClass                          $data
     * @param stdClass                          $instance
     * @param int                               $userid
     * @param int                               $oldinstancestatus
     */
    public function restore_user_enrolment(restore_enrolments_structure_step $step, $data, $instance, $userid, $oldinstancestatus) {
        $this->enrol_user($instance, $userid, null, $data->timestart, $data->timeend, $data->status);
    }

    /**
     * Restore role assignment.
     *
     * @param stdClass $instance
     * @param int      $roleid
     * @param int      $userid
     * @param int      $contextid
     */
    public function restore_role_assignment($instance, $roleid, $userid, $contextid) {
        // This is necessary only because we may migrate other types to this instance,
        // we do not use component in wallet enrol.
        role_assign($roleid, $userid, $contextid);
    }

    /**
     * Is it possible to delete enrol instance via standard UI?
     *
     * @param  stdClass $instance
     * @return bool
     */
    public function can_delete_instance($instance) {
        return $this->can_hide_show_instance($instance);
    }

    /**
     * Is it possible to hide/show enrol instance via standard UI?
     *
     * @param  stdClass          $instance
     * @throws \coding_exception
     * @return bool
     */
    public function can_hide_show_instance($instance) {
        $context = context_course::instance($instance->courseid);

        return has_capability('enrol/wallet:config', $context);
    }

    /**
     * The wallet enrollment plugin has several bulk operations that can be performed.
     * @param  course_enrolment_manager $manager
     * @return array
     */
    public function get_bulk_operations(course_enrolment_manager $manager) {
        $context = $manager->get_context();
        $bulkoperations = [];

        if (has_capability('enrol/wallet:manage', $context)) {
            $bulkoperations['editselectedusers'] = new editselectedusers_operation($manager, $this);
        }

        if (has_capability('enrol/wallet:unenrol', $context)) {
            $bulkoperations['deleteselectedusers'] = new deleteselectedusers_operation($manager, $this);
        }

        return $bulkoperations;
    }

    /**
     * Add elements to the edit instance form.
     *
     * @param ?stdClass       $instance
     * @param MoodleQuickForm $mform
     * @param context         $context
     */
    public function edit_instance_form($instance, \MoodleQuickForm $mform, $context) {
        // Merge these two settings to one value for the single selection element.
        $instance = $this->get_helper($instance);

        if ($instance->notifyall && $instance->expirynotify) {
            $instance->expirynotify = 2;
        }
        unset($instance->notifyall);

        if (!empty($instance->customtext2)) {
            $instance->availabilityconditionsjson = $instance->customtext2;
        }
        // Instance name.
        $nameattribs = ['size' => '20', 'maxlength' => '255'];
        $mform->addElement('text', 'name', get_string('custominstancename', 'enrol'), $nameattribs);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'server');

        // Cost.
        $mform->addElement('text', 'cost', get_string('credit_cost', 'enrol_wallet'));
        $mform->setType('cost', PARAM_INT);
        $mform->addHelpButton('cost', 'credit_cost', 'enrol_wallet');
        $mform->addRule('cost', get_string('invalidvalue', 'enrol_wallet'), 'required', null, 'client');
        $mform->addRule('cost', get_string('invalidvalue', 'enrol_wallet'), 'numeric', null, 'client');

        // Plan Details / Features list (Rich Text Editor).
        $editoroptions = [
            'subdirs' => 0,
            'maxbytes' => 0,
            'maxfiles' => 0,
            'changeformat' => 0,
            'context' => $context,
            'noclean' => false,
            'trusttext' => false,
        ];
        if (!isset($instance->customtext4_editor)) {
            $instance->customtext4_editor = [
                'text' => $instance->customtext4 ?? '',
                'format' => FORMAT_HTML,
            ];
        }
        $mform->addElement('editor', 'customtext4_editor', get_string('cardfeatures', 'enrol_wallet'), ['rows' => 6], $editoroptions);
        $mform->setType('customtext4_editor', PARAM_RAW);
        $mform->addHelpButton('customtext4_editor', 'cardfeatures', 'enrol_wallet');

        // Payment account.
        if (class_exists('\core_payment\account')) {
            $accounts = \core_payment\helper::get_payment_accounts_menu($context);
        } else {
            $accounts = false;
        }

        if ($accounts) {
            $accounts = ((count($accounts) > 1) ? ['' => ''] : []) + $accounts;
            $mform->addElement('select', 'customint1', get_string('paymentaccount', 'payment'), $accounts);
            $mform->addHelpButton('customint1', 'paymentaccount', 'enrol_wallet');
        } else {
            $mform->addElement(
                'static',
                'customint1_text',
                get_string('paymentaccount', 'payment'),
                html_writer::span(get_string('noaccountsavilable', 'payment'), 'alert alert-warning')
            );
            $mform->addElement('hidden', 'customint1');
            $mform->setType('customint1', PARAM_INT);
            $mform->setConstant('customint1', 0);
        }

        // Currency.
        $supportedcurrencies = options::get_possible_currencies($instance->customint1);
        $mform->addElement('select', 'currency', get_string('currency', 'enrol_wallet'), $supportedcurrencies);
        $mform->addHelpButton('currency', 'currency', 'enrol_wallet');

        // Instance status (Enabled or Disabled).
        $options = options::get_status_options();
        $mform->addElement('select', 'status', get_string('status', 'enrol_wallet'), $options);
        $mform->addHelpButton('status', 'status', 'enrol_wallet');

        // New enrolments option.
        $options = options::get_newenrols_options();
        $mform->addElement('select', 'customint6', get_string('newenrols', 'enrol_wallet'), $options);
        $mform->addHelpButton('customint6', 'newenrols', 'enrol_wallet');
        $mform->disabledIf('customint6', 'status', 'eq', ENROL_INSTANCE_DISABLED);

        // Role.
        $roles = options::extend_assignable_roles($context, $instance->roleid);
        $mform->addElement('select', 'roleid', get_string('role', 'enrol_wallet'), $roles);

        // Enrol period.
        $options = ['optional' => true, 'defaultunit' => 86400];
        $mform->addElement('duration', 'enrolperiod', get_string('enrolperiod', 'enrol_wallet'), $options);
        $mform->addHelpButton('enrolperiod', 'enrolperiod', 'enrol_wallet');

        // Expiry notification.
        $options = options::get_expirynotify_options();
        $mform->addElement('select', 'expirynotify', get_string('expirynotify', 'core_enrol'), $options);
        $mform->addHelpButton('expirynotify', 'expirynotify', 'core_enrol');

        // Expiry notification notify threshold.
        $options = ['optional' => false, 'defaultunit' => 86400];
        $mform->addElement('duration', 'expirythreshold', get_string('expirythreshold', 'core_enrol'), $options);
        $mform->addHelpButton('expirythreshold', 'expirythreshold', 'core_enrol');
        $mform->disabledIf('expirythreshold', 'expirynotify', 'eq', 0);

        // Todo: Change the behaviour of startdate and enddate to be the enrollment start and end.
        // Enrol start date.
        $options = ['optional' => true];
        $mform->addElement('date_time_selector', 'enrolstartdate', get_string('enrolstartdate', 'enrol_wallet'), $options);
        $mform->setDefault('enrolstartdate', 0);
        $mform->addHelpButton('enrolstartdate', 'enrolstartdate', 'enrol_wallet');

        // Enrol end date.
        $options = ['optional' => true];
        $mform->addElement('date_time_selector', 'enrolenddate', get_string('enrolenddate', 'enrol_wallet'), $options);
        $mform->setDefault('enrolenddate', 0);
        $mform->addHelpButton('enrolenddate', 'enrolenddate', 'enrol_wallet');

        // Unenrol inactive users.
        $options = options::get_longtimenosee_options();
        $mform->addElement('select', 'customint2', get_string('longtimenosee', 'enrol_wallet'), $options);
        $mform->addHelpButton('customint2', 'longtimenosee', 'enrol_wallet');

        // Maximun number of enrolled users.
        $mform->addElement('text', 'customint3', get_string('maxenrolled', 'enrol_wallet'));
        $mform->addHelpButton('customint3', 'maxenrolled', 'enrol_wallet');
        $mform->setType('customint3', PARAM_INT);
        $mform->addRule('customint3', get_string('invalidvalue', 'enrol_wallet'), 'numeric', null, 'client');

        // Send welcone email option.
        $options = options::get_send_welcome_email_option();
        $mform->addElement('select', 'customint4', get_string('sendcoursewelcomemessage', 'enrol_wallet'), $options);
        $mform->addHelpButton('customint4', 'sendcoursewelcomemessage', 'enrol_wallet');

        // Welcone email content.
        $options = ['cols' => '60', 'rows' => '8'];
        $mform->addElement('textarea', 'customtext1', get_string('customwelcomemessage', 'enrol_wallet'), $options);
        $mform->addHelpButton('customtext1', 'customwelcomemessage', 'enrol_wallet');

        // Adding the awarding program options for this course.
        if (config::make()->awardssite) {
            // Enable or disable awards.
            $mform->addElement('advcheckbox', 'customint8', get_string('awards', 'enrol_wallet'), '', [], [false, true]);
            $mform->setDefault('customint8', false);
            $mform->addHelpButton('customint8', 'awards', 'enrol_wallet');
            // Getting award condition.
            $mform->addElement('float', 'customdec1', get_string('awardcreteria', 'enrol_wallet'));
            $mform->disabledIf('customdec1', 'customint8', 'notchecked');
            $mform->addHelpButton('customdec1', 'awardcreteria', 'enrol_wallet');
            // Award value per each grage.
            $mform->addElement('float', 'customdec2', get_string('awardvalue', 'enrol_wallet'));
            $mform->disabledIf('customdec2', 'customint8', 'notchecked');
            $mform->addHelpButton('customdec2', 'awardvalue', 'enrol_wallet');
        }

        if (enrol_accessing_via_instance($instance)) {
            $warntext = get_string('instanceeditselfwarningtext', 'core_enrol');
            $mform->addElement('static', 'selfwarn', get_string('instanceeditselfwarning', 'core_enrol'), $warntext);
        }

        // Pricing Card Appearance & Features (for pricing table).
        $mform->addElement('header', 'pricing_card_header', get_string('pricingcardsettings', 'enrol_wallet'));

        // Target Region / Country.
        $cardmeta = \enrol_wallet\local\utils\geo::unpack_card_meta($instance->customchar1 ?? '');
        $instance->targetregion = $cardmeta['region'];
        $instance->cardcolor = $cardmeta['color'];

        $regionoptions = \enrol_wallet\local\utils\geo::get_region_options();
        $mform->addElement('select', 'targetregion', get_string('targetregion', 'enrol_wallet'), $regionoptions);
        $mform->setDefault('targetregion', $cardmeta['region']);
        $mform->addHelpButton('targetregion', 'targetregion', 'enrol_wallet');

        // Badge / Ribbon text (optional, e.g. "Most Popular" or "Best Value").
        $mform->addElement('text', 'customchar2', get_string('cardbadge', 'enrol_wallet'));
        $mform->setType('customchar2', PARAM_TEXT);
        $mform->addHelpButton('customchar2', 'cardbadge', 'enrol_wallet');

        // Card Accent Color / Theme.
        $coloroptions = [
            '' => get_string('color_default', 'enrol_wallet'),
            '#0d6efd' => get_string('color_primary', 'enrol_wallet'),
            '#198754' => get_string('color_success', 'enrol_wallet'),
            '#6f42c1' => get_string('color_purple', 'enrol_wallet'),
            '#fd7e14' => get_string('color_orange', 'enrol_wallet'),
            '#0dcaf0' => get_string('color_cyan', 'enrol_wallet'),
            '#212529' => get_string('color_dark', 'enrol_wallet'),
        ];
        $mform->addElement('select', 'cardcolor', get_string('cardcolor', 'enrol_wallet'), $coloroptions);
        $mform->setDefault('cardcolor', $cardmeta['color']);
        $mform->addHelpButton('cardcolor', 'cardcolor', 'enrol_wallet');

        $this->include_availability($instance, $mform, $context);

        // Cohort restriction.
        cohorts::add_to_edit_form($mform, $instance, $context);

        // Course restriction.
        courses::add_to_edit_form($mform, $instance);

        $offers = new offers($instance);
        $offers->get_form_offers_elements($mform);
    }

    /**
     * Include availability restrictions options to the instance edit form.
     *
     * @param stdClass         $instance
     * @param \MoodleQuickForm $mform
     * @param context          $context
     */
    protected function include_availability($instance, $mform, $context) {
        global $CFG, $OUTPUT;
        $config = config::make();

        if (empty($config->restrictionenabled) || empty($config->availability_plugins)) {
            return;
        }

        if (!$course = self::get_course_by_instance_id($instance->id ?? 0)) {
            $courseid = optional_param('courseid', null, PARAM_INT);

            if (!empty($courseid) && $courseid != SITEID) {
                $course = get_course($courseid);
            }
        }

        if (empty($course)) {
            return;
        }

        $courses = [$course->id => $course];

        if (!empty($instance->customchar3)) {
            $coursesids = explode(',', $instance->customchar3);

            foreach ($coursesids as $cid) {
                $courses[$cid] = get_course($cid);
            }
        }

        $mform->addElement(
            'header',
            'availabilityconditions',
            get_string('restrictaccess', 'availability')
        );
        $mform->setExpanded('availabilityconditions', true);

        $mform->addElement(
            'static',
            'availabilitynotice',
            get_string('notice'),
            get_string('availability_form_desc', 'enrol_wallet')
        );

        // Availability field. This is just a textarea; the user interface
        // interaction is all implemented in JavaScript. The field is named
        // availabilityconditionsjson for consistency with moodleform_mod.
        $json = $mform->addElement(
            'textarea',
            'availabilityconditionsjson',
            get_string('accessrestrictions', 'availability')
        );

        // Version 403.
        if ($CFG->version >= 2023100900) {
            $json->updateAttributes(['class' => 'd-none']);
            // Availability loading indicator.
            $loadingcontainer = $OUTPUT->container(
                $OUTPUT->render_from_template('core/loading', []),
                'd-flex justify-content-center py-5 icon-size-5',
                'availabilityconditions-loading'
            );
            $mform->addElement('html', $loadingcontainer);
        }

        frontend::include_availability_javascript($course, $courses);
    }

    /**
     * Adds enrol instance UI to course edit form.
     *
     * @param  object          $instance enrol instance or null if does not exist yet
     * @param  MoodleQuickForm $mform
     * @param  object          $data
     * @param  object          $context  context of existing course or parent category if course does not exist
     * @return void
     */
    public function course_edit_form($instance, MoodleQuickForm $mform, $data, $context) {
        global $DB;

        $courseid = $data->id ?? optional_param('id', null, PARAM_INT);

        // If the course not created yet, we cannot display the form as it needs the course id.
        if ($context instanceof \context_coursecat) {
            if (empty($courseid) || $courseid == SITEID) {
                $mform->addElement('header', 'enrol_wallet', 'Enrol Wallet Availabe after creation of the course');
                $mform->addElement('static', 'warn', '', 'The course not created yet.');

                return;
            }
        }

        if (empty($courseid) || $courseid == SITEID) {
            return;
        }

        $count = $DB->count_records('enrol', ['courseid' => $courseid, 'enrol' => 'wallet']);

        // In case of many wallet enrolment instances it will be a mess if we try to edit from here.
        if ($count > 1) {
            return;
        }

        // In case there is no wallet enrol instance in this course (This part of the code never reached).
        // I leave this part of the code in case if the core code in /course/edit.php changed.
        if (empty($count) || empty($instance)) {
            $wallet = optional_param('wallet', false, PARAM_BOOL);

            if (!$wallet) {
                $mform->addElement('header', 'enrol_wallet', 'Enrol Wallet Availabe after creation of the course');
                unset($data->id, $data->summary_editor);

                $params = ['id' => $courseid, 'wallet' => true, 'sesskey' => sesskey()] + (array)$data;
                $url = (new \moodle_url('/course/edit.php', $params))->out(false);
                $mform->addElement('button', 'wallet', 'insert wallet enrolment instance', [
                    'onclick' => "createWallet('$url')",
                ]);

                $code = <<<'JS'
                    function createWallet(url) {
                        window.location.href = url;
                    }
                JS;
                $mform->addElement('html', "<script>$code</script>");

                return;
            }
            $course = get_course($courseid);
            $instanceid = $this->add_default_instance($course);
            $instance = $this->get_instance_by_id($instanceid);
        }

        $mform->addElement('header', 'enrol_wallet', $this->get_instance_name($instance));
        $this->edit_instance_form($instance, $mform, $context);

        $data->instanceid = $instance->id;
        unset($instance->id);

        $mform->addElement('hidden', 'instanceid');
        $mform->setType('instanceid', PARAM_INT);

        $mform->setDefaults((array)$instance + ['instanceid' => $data->instanceid]);
    }

    /**
     * Called after updating/inserting course.
     *
     * @param  bool   $inserted true if course just inserted
     * @param  object $course
     * @param  object $data     form data
     * @return void
     */
    public function course_updated($inserted, $course, $data) {
        global $DB;

        if (isset($data->instanceid)) {
            $instance = $this->get_instance_by_id($data->instanceid);
        } else {
            $instances = $DB->get_records('enrol', ['courseid' => $course->id, 'enrol' => 'wallet']);
            $instance = array_pop($instances);

            if (empty($instances) || count($instances) > 1) {
                return parent::course_updated($inserted, $course, $data);
            }
        }

        $this->update_instance($instance, $data);
        parent::course_updated($inserted, $course, $data);
    }

    /**
     * Validates course edit form data.
     *
     * @param  object $instance enrol instance or null if does not exist yet
     * @param  array  $data
     * @param  object $context  context of existing course or parent category if course does not exist
     * @return array  errors array
     */
    public function course_edit_validation($instance, $data, $context) {
        global $DB;
        $instances = $DB->get_records('enrol', ['courseid' => $data['id'], 'enrol' => 'wallet']);

        if (empty($instances) || count($instances) > 1) {
            return [];
        }

        $submitted = fullclone($data);

        if (empty($instance)) {
            if (isset($data['instanceid'])) {
                $instance = $this->get_instance_by_id($data['instanceid']);
            } else if (!empty($data['id'])) {
                $instance = array_pop($instances);
            }
        }

        if (!empty($instance)) {
            $submitted['id'] = $instance->id;

            return $this->edit_instance_validation($submitted, [], $instance, $context);
        }

        return [];
    }

    /**
     * Perform custom validation of the data used to edit the instance.
     *
     * @param  array   $data     array of ("fieldname"=>value) of submitted data
     * @param  array   $files    array of uploaded files "element_name"=>tmp_file_path
     * @param  object  $instance The instance loaded from the DB
     * @param  context $context  The context of the instance we are editing
     * @return array   of "element_name"=>"error_description" if there are errors,
     *                 or an empty array if everything is OK.
     */
    public function edit_instance_validation($data, $files, $instance, $context) {
        $errors = [];

        $instance = $this->get_helper($instance);

        if ($data['status'] == ENROL_INSTANCE_ENABLED) {
            if (!empty($data['enrolenddate']) && $data['enrolenddate'] < $data['enrolstartdate']) {
                $errors['enrolenddate'] = get_string('enrolenddaterror', 'enrol_wallet');
            }
        }

        if ($data['expirynotify'] > 0 && $data['expirythreshold'] < 86400) {
            $errors['expirythreshold'] = get_string('errorthresholdlow', 'core_enrol');
        }

        // Now these ones are checked by quickforms, but we may be called by the upload enrolments tool, or a webservive.
        if (core_text::strlen($data['name']) > 255) {
            $errors['name'] = get_string('err_maxlength', 'form', 255);
        }

        $context = context_course::instance($instance->courseid);

        $validstatus = array_keys(options::get_status_options());
        $validnewenrols = array_keys(options::get_newenrols_options());
        $validroles = array_keys(options::extend_assignable_roles($context, $instance->roleid));
        $validexpirynotify = array_keys(options::get_expirynotify_options());
        $validlongtimenosee = array_keys(options::get_longtimenosee_options());
        $validswep = array_keys(options::get_send_welcome_email_option());
        $cohorts = options::get_cohorts_options($instance, $context);
        $validcohorts = array_keys($cohorts);
        $validcurrencies = array_keys(options::get_possible_currencies($instance->customint1));
        $tovalidate = [
            'enrolstartdate' => PARAM_INT,
            'enrolenddate'   => PARAM_INT,
            'name'           => PARAM_TEXT,
            'currency'       => $validcurrencies,
            'cost'           => PARAM_FLOAT,
            'customint2'     => $validlongtimenosee,
            'customint3'     => PARAM_INT,
            'customint4'     => $validswep,
            'customint6'     => $validnewenrols,
            'customint7'     => PARAM_INT,
            'status'         => $validstatus,
            'enrolperiod'    => PARAM_INT,
            'expirynotify'   => $validexpirynotify,
            'roleid'         => $validroles,
        ];

        $tovalidate['customint5'] = (count($cohorts) > 0) ? $validcohorts : 0;

        if ($data['expirynotify'] != 0) {
            $tovalidate['expirythreshold'] = PARAM_INT;
        }

        if (config::make()->awardssite) {
            $tovalidate['customint8'] = PARAM_BOOL;

            if (!empty($data['customint8'])) {
                $tovalidate['customdec1'] = PARAM_FLOAT;
                $tovalidate['customdec2'] = PARAM_FLOAT;
            }
        }

        if (isset($data['targetregion'])) {
            $tovalidate['targetregion'] = PARAM_ALPHANUMEXT;
        }
        if (isset($data['cardcolor'])) {
            $tovalidate['cardcolor'] = PARAM_TEXT;
        }
        if (isset($data['customchar1'])) {
            $tovalidate['customchar1'] = PARAM_TEXT;
        }
        if (isset($data['customchar2'])) {
            $tovalidate['customchar2'] = PARAM_TEXT;
        }
        if (isset($data['customtext4'])) {
            $tovalidate['customtext4'] = PARAM_RAW;
        }

        $typeerrors = $this->validate_param_types($data, $tovalidate);

        $offerserrors = offers::validate($data);

        $errors = array_merge($errors, $typeerrors, $offerserrors);

        if (!empty($data['availabilityconditionsjson'])) {
            \core_availability\frontend::report_validation_errors($data, $errors);
        }

        return $errors;
    }

    /**
     * Returns defaults for new instances.
     * @return array
     */
    public function get_instance_defaults() {
        $config = config::make();
        $expirynotify = $config->expirynotify;

        if ($expirynotify == 2) {
            $expirynotify = 1;
            $notifyall = 1;
        } else {
            $notifyall = 0;
        }

        $fields = [
            'status'          => $config->status,
            'roleid'          => $config->roleid,
            'enrolperiod'     => $config->enrolperiod,
            'expirynotify'    => $expirynotify,
            'notifyall'       => $notifyall,
            'expirythreshold' => $config->expirythreshold,
            'currency'        => $config->currency,
            'customint1'      => $config->paymentaccount,
            'customint2'      => $config->longtimenosee,
            'customint3'      => $config->maxenrolled,
            'customint4'      => $config->sendcoursewelcomemessage,
            'customint5'      => 0,
            'customint6'      => $config->newenrols,
            'customint7'      => 0,
            'customchar1'     => \enrol_wallet\local\utils\geo::pack_card_meta(\enrol_wallet\local\utils\geo::REGION_GLOBAL, ''),
            'customchar2'     => '',
            'customtext2'     => '',
            'customtext4'     => '',
        ];

        if ($config->awardssite) {
            $awards = $config->awards;
            $fields['customint8'] = !empty($awards) ? $awards : 0;

            if (!empty($awards)) {
                $fields['customdec1'] = $config->awardcreteria;
                $fields['customdec2'] = $config->awardvalue;
            } else {
                $fields['customdec1'] = 0;
                $fields['customdec2'] = 0;
            }
        }

        return $fields;
    }

    /**
     * We are a good plugin and don't invent our own UI/validation code path.
     *
     * @return bool
     */
    public function use_standard_editing_ui() {
        return true;
    }

    /**
     * Add new instance of enrol plugin.
     * @param  object     $course
     * @param  array|null $fields instance fields
     * @return int        id of new instance, null if can not be created
     */
    public function add_instance($course, $fields = null) {
        instance::reset_static_cache();
        offers::parse_data($fields);

        // In the form we are representing 2 db columns with one field.
        if (!empty($fields) && !empty($fields['expirynotify'])) {
            if ($fields['expirynotify'] == 2) {
                $fields['expirynotify'] = 1;
                $fields['notifyall'] = 1;
            } else {
                $fields['notifyall'] = 0;
            }
        }

        if (!empty($fields['availabilityconditionsjson'])) {
            $fields['customtext2'] = $fields['availabilityconditionsjson'];
        }

        if (is_array($fields)) {
            if (isset($fields['customtext4_editor'])) {
                $fields['customtext4'] = is_array($fields['customtext4_editor']) ? ($fields['customtext4_editor']['text'] ?? '') : (string)$fields['customtext4_editor'];
            }
            if (isset($fields['targetregion']) || isset($fields['cardcolor'])) {
                $region = $fields['targetregion'] ?? \enrol_wallet\local\utils\geo::REGION_GLOBAL;
                $color = $fields['cardcolor'] ?? '';
                $fields['customchar1'] = \enrol_wallet\local\utils\geo::pack_card_meta($region, $color);
            }
        } else if (is_object($fields)) {
            if (isset($fields->customtext4_editor)) {
                $fields->customtext4 = is_array($fields->customtext4_editor) ? ($fields->customtext4_editor['text'] ?? '') : (string)$fields->customtext4_editor;
            }
            if (isset($fields->targetregion) || isset($fields->cardcolor)) {
                $region = $fields->targetregion ?? \enrol_wallet\local\utils\geo::REGION_GLOBAL;
                $color = $fields->cardcolor ?? '';
                $fields->customchar1 = \enrol_wallet\local\utils\geo::pack_card_meta($region, $color);
            }
        }

        return parent::add_instance($course, $fields);
    }

    /**
     * Update instance of enrol plugin.
     * @param stdClass $instance
     * @param stdClass $data     modified instance fields
     */
    public function update_instance($instance, $data) {
        instance::reset_static_cache();
        offers::parse_data($data);

        // Check first if expiry notify is sent by the edit form (not sent in case of bulk edit only).
        if (isset($data->expirynotify)) {
            // In the form we are representing 2 db columns with one field.
            if ($data->expirynotify == 2) {
                $data->expirynotify = 1;
                $data->notifyall = 1;
            } else {
                $data->notifyall = 0;
            }

            // Keep previous/default value of disabled expirythreshold option.
            if (!$data->expirynotify) {
                $data->expirythreshold = $instance->expirythreshold;
            }
        }

        if (!empty($data->availabilityconditionsjson)) {
            $data->customtext2 = $data->availabilityconditionsjson;
        }

        if (is_object($data)) {
            if (isset($data->customtext4_editor)) {
                $data->customtext4 = is_array($data->customtext4_editor) ? ($data->customtext4_editor['text'] ?? '') : (string)$data->customtext4_editor;
            }
            if (isset($data->targetregion) || isset($data->cardcolor)) {
                $existingmeta = \enrol_wallet\local\utils\geo::unpack_card_meta($instance->customchar1 ?? '');
                $region = $data->targetregion ?? $existingmeta['region'];
                $color = $data->cardcolor ?? $existingmeta['color'];
                $data->customchar1 = \enrol_wallet\local\utils\geo::pack_card_meta($region, $color);
            }
        } else if (is_array($data)) {
            if (isset($data['customtext4_editor'])) {
                $data['customtext4'] = is_array($data['customtext4_editor']) ? ($data['customtext4_editor']['text'] ?? '') : (string)$data['customtext4_editor'];
            }
            if (isset($data['targetregion']) || isset($data['cardcolor'])) {
                $existingmeta = \enrol_wallet\local\utils\geo::unpack_card_meta($instance->customchar1 ?? '');
                $region = $data['targetregion'] ?? $existingmeta['region'];
                $color = $data['cardcolor'] ?? $existingmeta['color'];
                $data['customchar1'] = \enrol_wallet\local\utils\geo::pack_card_meta($region, $color);
            }
        }

        // Add previous value of newenrols if disabled.
        if (!isset($data->customint6)) {
            $data->customint6 = $instance->customint6;
        }

        if ($instance instanceof instance) {
            $instance = $instance->get_instance();
        }

        return parent::update_instance($instance, $data);
    }

    /**
     * Get the enrol wallet instance by id.
     * @param  int       $instanceid
     * @return ?instance
     */
    public function get_instance_by_id($instanceid): ?instance {
        $instance = $this->get_helper($instanceid);

        return $instance;
    }

    /**
     * Get the course object by enrol wallet instance id.
     * @param  ?int          $instanceid
     * @return bool|stdClass
     */
    public function get_course_by_instance_id(?int $instanceid) {
        if (empty($instanceid) || (!$instance = $this->get_helper($instanceid))) {
            return false;
        }

        return $instance->get_course();
    }

    /**
     * Get the "from" contact which the email will be sent from.
     *
     * @param  int            $sendoption send email from constant ENROL_SEND_EMAIL_FROM_*
     * @param  object         $context    context where the user will be fetched
     * @return array|stdClass the contact user object.
     */
    public function get_welcome_email_contact($sendoption, $context) {
        global $CFG;

        $contact = null;

        // Send as the first user assigned as the course contact.
        if ($sendoption == ENROL_SEND_EMAIL_FROM_COURSE_CONTACT) {
            $rusers = [];

            if (!empty($CFG->coursecontact)) {
                $croles = explode(',', $CFG->coursecontact);
                [$sort, $sortparams] = users_order_by_sql('u');
                // We only use the first user.
                $i = 0;

                do {
                    if (class_exists('\core_user\fields')) {
                        $userfieldsapi = \core_user\fields::for_name();
                        $allnames = $userfieldsapi->get_sql('u', false, '', '', false)->selects;
                    } else {
                        $allnames = 'u.firstname, ' .
                                    'u.lastname, ' .
                                    'u.middlename, ' .
                                    'u.firstnamephonetic, ' .
                                    'u.lastnamephonetic, ' .
                                    'u.alternatename';
                    }

                    $rusers = get_role_users($croles[$i], $context, true, 'u.id,  u.confirmed, u.username, ' . $allnames . ',
                    u.email, r.sortorder, ra.id', 'r.sortorder, ra.id ASC, ' . $sort, false, '', '', '', '', $sortparams);
                    $i++;
                } while (empty($rusers) && !empty($croles[$i]));
            }

            if ($rusers) {
                $contact = array_values($rusers)[0];
            }
        }

        // If send welcome email option is set to no reply or if none of the previous options have
        // returned a contact send welcome message as noreplyuser.
        if ($sendoption == ENROL_SEND_EMAIL_FROM_NOREPLY || empty($contact)) {
            $contact = core_user::get_noreply_user();
        }

        return $contact;
    }

    /**
     * Check if there is coupon code in session or as a parameter.
     * @return string|null return the coupon code, or null if not found.
     */
    public static function check_discount_coupon(): ?string {
        return coupons::check_discount_coupon();
    }

    /**
     * Get percentage discount for a user from custom profile field and coupon code.
     * Calculate the cost of the course after discount.
     *
     * @param  int      $userid
     * @param  stdClass $instance
     * @param  bool     $recalculate
     * @return float    the cost after discount.
     */
    public function get_cost_after_discount(int $userid, stdClass $instance, bool $recalculate = false): ?float {
        if (!$recalculate && isset($this->costafter[$instance->id])) {
            return $this->costafter[$instance->id];
        }

        if (!($instance instanceof instance) || $instance->get_userid() != $userid) {
            $instance = $this->get_helper($instance, $userid);
        }

        if ($recalculate) {
            $instance->mark_as_dirty();
            $this->costafter = [];
        }
        $costafter = $instance->get_cost_after_discount();

        $this->costafter[$instance->id] = $costafter;

        return $costafter;
    }

    /**
     * Generates payment information to display on enrol/info page.
     *
     * @param  stdClass $instance
     * @return string
     */
    public static function show_payment_info(stdClass $instance): string {
        $renderinfo = new payment_info($instance);
        $renderer = \enrol_wallet\output\helper::get_wallet_renderer();

        return $renderer->render($renderinfo);
    }
}

/*  A reference to remind me with the instance object.
    id:              the instance id (int)
    enrol:           wallet "fixed for each plugin" (string)
    status:          is the instance enabled or disabled (int)
    courseid:        the course id (int)
    sortorder:       "Don't override" the order of this instance in the course (int)
    name:            the name of the instance (string)
    enrolperiod:     duration of enrolment (int)
    enrolstartdate:  start date (int)
    enrolenddate:    end date (int)
    expirynotify:    Whom to notify about expiration? (int)
    expirythreshold: When to send notification? (int)
    notifyall:       if to notify enrolled and enroller or not, (overridden by expirynotify) (int) - bool
    password:        "Not used"
    cost:            The cost (float)
    currency:        The currency (sting)
    roleid:          the id of the role, by default student role (int)
    customint1:      Payment Account id (int)
    customint2:      long time no see (unenrol inactive after) (int)
    customint3:      Max enrolled users (int)
    customint4:      Send welcome email (int) - bool
    customint5:      Cohort restriction id (int)
    customint6:      Allow new enrol (int) - bool
    customint7:      Min number or required courses (int)
    customint8:      Enable Awards (int) - bool
    customchar1:     "not used"
    customchar2:     "not used"
    customchar3:     ids of the courses required for enrol restriction (string) integers imploded by ','
    customdec1:      condition for award (percentage) (int) 0 - 99
    customdec2:      Award value per each raw mark above the condition (float)
    customtext1:     Welcome email content (string)
    customtext2:     restriction rules (JSON).
    customtext3:     offers rules (JSON).
    customtext4:     "not used"
    timecreated:     the time at which the instance created (int)
    timemodified:    the time at which the instance modified (int)
    */
