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
 * Observers for enrol_wallet.
 *
 * @package    enrol_wallet
 * @copyright  2023 Mo Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_wallet;

use enrol_wallet\local\config;
use enrol_wallet\local\referral\hold;
use enrol_wallet\local\restriction\cleanup;
use enrol_wallet\local\urls\actions;
use enrol_wallet\local\utils\timedate;
use enrol_wallet\local\wallet\balance;
use enrol_wallet\local\wallet\balance_op;

/**
 * Observer class for enrol_wallet.
 *
 * @package    enrol_wallet
 * @copyright  2023 Mo Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * This is a callback function after a user completed a course with an instance of wallet enrollment.
     * the student will be awarded with a certain amount according to its grade also if exceeds a certain grade.
     *
     * @param  \core\event\course_completed $event
     * @return void
     */
    public static function wallet_completion_awards(\core\event\course_completed $event) {
        global $CFG, $DB;
        $siteaward = config::make()->awardssite;

        if (empty($siteaward)) {
            return;
        }

        $userid = $event->relateduserid;
        $courseid = $event->courseid;

        // If the user already rewarded for this course, ignore the event.
        if ($DB->record_exists('enrol_wallet_awards', ['userid' => $userid, 'courseid' => $courseid])) {
            return;
        }

        require_once($CFG->dirroot . '/grade/querylib.php');
        require_once($CFG->libdir . '/gradelib.php');

        $grades = grade_get_course_grade($userid, $courseid);
        $maxgrade = (float)$grades->item->grademax;
        $usergrade = (float)$grades->grade;

        if ($maxgrade <= 0 || $usergrade <= 0) {
            return;
        }

        $percentage = min(($usergrade / $maxgrade) * 100, 100);

        // Getting the enrol wallet instance in the course.
        $instances = enrol_get_instances($courseid, true);
        $instance = null;
        $ta = 0; // Estimated Total award (Just for check and not used again).

        foreach ($instances as $inst) {
            // Check for multiple wallet instances and get the higher award available.
            // Check if awards enabled in this instance & if the condition applied and the student deserve the award.
            if (
                $inst->enrol === 'wallet' // Wallet enrollments only.
                && !empty($inst->customint8) // Awards enabled.
                && $inst->customdec1 <= $percentage // Condition for award applied.
                && $inst->customdec2 * ($percentage - $inst->customdec1) > $ta // Maximum award available.
            ) {
                $instance = $inst;
                $ta = $inst->customdec2 * ($percentage - $inst->customdec1);
            }
        }

        // Check if wallet enrolment instance found in this course.
        if (null === $instance) {
            return;
        }

        $condition = $instance->customdec1;

        // Award per each grade.
        $awardper = $instance->customdec2;

        // Calculating the total award.
        $award = ($percentage - $condition) * $maxgrade * $awardper / 100;

        if ($award <= 0) {
            return;
        }

        $course = get_course($courseid);
        $coursename = $course->shortname;

        $a = new \stdClass();
        $a->courseshortname = $coursename;
        $a->amount = $award;
        $a->usergrade = $usergrade;
        $a->maxgrade = $maxgrade;

        $desc = get_string('awardingdesc', 'enrol_wallet', $a);

        // The credit and the record of the award are saved together. The credit locks the balance of the student, so a
        // second event for the same course (a double click on a completion, a retry) waits, then finds the record and
        // gives nothing.
        $transaction = $DB->start_delegated_transaction();

        try {
            $op = new balance_op($userid, $course->category);
            $op->credit($award, $op::C_AWARD, $courseid, $desc, false);

            // A locking read: it sees what a request that ended while we waited has saved.
            $lock = \in_array($DB->get_dbfamily(), ['mysql', 'postgres'], true) ? ' FOR UPDATE' : '';
            $already = $DB->get_records_sql(
                'SELECT id FROM {enrol_wallet_awards} WHERE userid = :userid AND courseid = :courseid' . $lock,
                ['userid' => $userid, 'courseid' => $courseid],
                0,
                $lock === '' || $DB->get_dbfamily() !== 'postgres' ? 0 : 1
            );

            if (!empty($already)) {
                $transaction->rollback(new \moodle_exception('awardalreadygiven', 'enrol_wallet'));
            }

            // Insert the record.
            $data = [
                'userid'      => $userid,
                'courseid'    => $courseid,
                'grade'       => $usergrade,
                'maxgrade'    => $maxgrade,
                'percent'     => $percentage,
                'amount'      => $award,
                'timecreated' => timedate::time(),
            ];
            $id = $DB->insert_record('enrol_wallet_awards', $data);
            $transaction->allow_commit();
        } catch (\moodle_exception $e) {
            if ($e->errorcode === 'awardalreadygiven') {
                return;
            }

            throw $e;
        }

        // Trigger award event.
        $eventdata = [
            'context'       => \context_course::instance($courseid),
            'userid'        => $userid,
            'relateduserid' => $userid,
            'objectid'      => $id,
            'courseid'      => $courseid,
            'other'         => [
                'grade'  => number_format($percentage, 2),
                'amount' => $award,
            ],
        ];
        $event = \enrol_wallet\event\award_granted::create($eventdata);
        $event->trigger();
    }

    /** This is a callback function when user created,
     * and send him a gift on his wallet if the setting is enabled.
     * @param  \core\event\user_created $event
     * @return void
     */
    public static function wallet_gifting_new_user(\core\event\user_created $event) {
        $userid = $event->relateduserid;

        $config = config::make();
        // First check if we gifting new users.
        $giftenabled = $config->newusergift;

        if (!empty($giftenabled)) {
            $time = $event->timecreated;
            $giftvalue = $config->newusergiftvalue;
            $balanceop = new balance_op($userid);
            $balance = $balanceop->get_main_balance();

            if (!is_numeric($balance) || $balance == 0) {
                $a = new \stdClass();
                $a->userid = $userid;
                $a->time = userdate($time);
                $a->amount = $giftvalue;
                $desc = get_string('giftdesc', 'enrol_wallet', $a);

                $balanceop->credit($giftvalue, balance_op::C_ACCOUNT_GIFT, 0, $desc, false, false);
                $id = $balanceop->get_transaction_id();
                // Trigger gifts event.
                $eventdata = [
                    'context'       => \context_system::instance(),
                    'userid'        => $userid,
                    'relateduserid' => $userid,
                    'objectid'      => $id,
                    'other'         => [
                        'amount' => $giftvalue,
                    ],
                ];
                $giftevent = \enrol_wallet\event\newuser_gifted::create($eventdata);
                $giftevent->trigger();
            }
        }
    }

    /**
     * Callback function to apply conditional discount rule.
     * The conditional discount acts like this, for example a discount 25% for 200 cost
     * the user pay 150 then this function credit him by 50.
     *
     * @param  \enrol_wallet\event\transactions_triggered $event
     * @return void
     */
    public static function conditional_discount_charging(\enrol_wallet\event\transactions_triggered $event) {
    }

    /**
     * Release referral gift after making sure that the referred user is an active user and enrolled in a course already.
     * @param  \core\event\user_enrolment_created $event
     * @return void
     */
    public static function release_referral_gift(\core\event\user_enrolment_created $event) {
        global $DB;

        $courseid = $event->courseid;
        $enrolmethod = $event->other['enrol'];
        $userid = $event->relateduserid;

        $config = config::make();
        // Check if referral system is enabled.

        $enabled = $config->referral_enabled;

        if (!$enabled) {
            return;
        }

        $plugins = explode(',', $config->referral_plugins);

        if (empty($plugins) || !\in_array($enrolmethod, $plugins, true)) {
            return;
        }

        $referred = \core_user::get_user($userid, 'username,firstname');

        $hold = hold::get_by_referred($referred->username);

        if (empty($hold) || !empty($hold->released)) {
            return;
        }

        $referrer = \core_user::get_user($hold->referrer, 'id,firstname');

        // Both gifts and the release of the hold are saved together: before, a failure between the two credits left
        // one user paid and the hold open, so the gift was paid again at the next enrolment.
        $transaction = $DB->start_delegated_transaction();

        try {
            // A locking read: a second enrolment event at the same time waits here, then finds the hold released.
            $lock = \in_array($DB->get_dbfamily(), ['mysql', 'postgres'], true) ? ' FOR UPDATE' : '';
            $released = $DB->get_field_sql(
                'SELECT released FROM {' . hold::TABLE . '} WHERE id = :id' . $lock,
                ['id' => $hold->get('id')]
            );

            if (!empty($released)) {
                $transaction->allow_commit();

                return;
            }

            // TopUp the referred user.
            $desc = get_string('referral_gift', 'enrol_wallet', $referrer->firstname);
            $op = new balance_op($userid);
            $op->credit($hold->amount, $op::C_REFERRAL, $referrer->id, $desc, false);

            // TopUp the referrer user.
            $refdesc = get_string('referral_topup', 'enrol_wallet', $referred->firstname);
            $op = new balance_op($referrer->id);
            $op->credit($hold->amount, $op::C_REFERRAL, $userid, $refdesc, false);

            // Updating the hold_gift record.
            $hold->released = 1;
            $hold->courseid = $courseid;
            $hold->update();
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            $transaction->rollback($e);
        }
    }

    /**
     * This is a callback function after a user is logged in successfully
     * to login user in wordpress website.
     *
     * @param  \core\event\user_loggedin $event
     * @return void
     */
    public static function login_to_wordpress(\core\event\user_loggedin $event) {
        global $SESSION;
        $userid = $event->userid;
        $config = config::make();
        $walletsource = $config->walletsource;

        if ($walletsource != balance::WP) {
            return;
        }

        $user = \core_user::get_user($userid);

        if (!$user || isguestuser($user) || !empty($user->deleted) || !empty($user->suspended)) {
            return;
        }

        // Double check that is the same user.
        $usernameevent = $event->other['username'];
        $username = $user->username;

        if ($username != $usernameevent) {
            return;
        }

        $wordpressurl = $config->wordpress_url;
        $wordpressurl = clean_param($wordpressurl, PARAM_URL);
        $allowed = $config->wordpressloggins;

        if (empty($allowed) || empty($wordpressurl)) {
            return;
        }

        // Clone the old wantsurl.
        $params = [];

        if (isset($SESSION->wantsurl)) {
            $params['wantsurl'] = $SESSION->wantsurl;
            unset($SESSION->wantsurl);
        }

        $params['userid'] = $userid;
        $params['action'] = 'login';

        // Using the observer to set redirect page so the operation done on foreground client side.
        $SESSION->wantsurl = actions::WP_LOGIN->out($params);
    }

    /**
     * This is a callback function after a user is logged out successfully
     * to logout user from wordpress website.
     *
     * @param  \core\event\user_loggedout $event
     * @return void
     */
    public static function logout_from_wordpress(\core\event\user_loggedout $event) {
        global  $redirect;
        $config = config::make();
        $walletsource = $config->walletsource;

        if ($walletsource != balance::WP) {
            return;
        }

        $wordpressurl = $config->wordpress_url;
        $wordpressurl = clean_param($wordpressurl, PARAM_URL);
        $allowed = $config->wordpressloggins;

        if (empty($allowed) || empty($wordpressurl)) {
            return;
        }

        $userid = $event->userid;

        $user = \core_user::get_user($userid);

        if (!$user || isguestuser($user)) {
            return;
        }

        $params = [];

        if (!empty($redirect)) {
            $params['redirect'] = $redirect;
        }

        $params['userid'] = $userid;
        $params['action'] = 'logout';

        // Using the observer to set redirect page so the operation done on foreground client side.
        $redirect = actions::WP_LOGIN->url($params);
    }

    /**
     * A course was deleted: remove it from the course restrictions.
     * @param  \core\event\course_deleted $event
     * @return void
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        cleanup::course_deleted((int)$event->objectid);
    }

    /**
     * A cohort was deleted: remove the cohort restrictions and overrides.
     * @param  \core\event\cohort_deleted $event
     * @return void
     */
    public static function cohort_deleted(\core\event\cohort_deleted $event): void {
        cleanup::cohort_deleted((int)$event->objectid);
    }

    /**
     * An activity was deleted: remove the completion conditions on it.
     * @param  \core\event\course_module_deleted $event
     * @return void
     */
    public static function course_module_deleted(\core\event\course_module_deleted $event): void {
        cleanup::availability([(int)$event->objectid]);
    }

    /**
     * A grade item was deleted: remove the grade conditions on it.
     * @param  \core\event\grade_item_deleted $event
     * @return void
     */
    public static function grade_item_deleted(\core\event\grade_item_deleted $event): void {
        cleanup::availability([], [(int)$event->objectid]);
    }
}
