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
 * Functions to handle all coupons operations.
 *
 * @package    enrol_wallet
 * @copyright  2023 Mo Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_wallet\local\coupons;

use core\exception\coding_exception;
use enrol_wallet\local\config;
use enrol_wallet\local\coupons\areas\empty_area;
use enrol_wallet\local\entities\instance;
use enrol_wallet\local\utils\timedate;
use enrol_wallet\local\wallet\balance;

/**
 * Class to handle coupons operations.
 */
class coupons {
    /**
     * Applying coupon on enrol area.
     * @deprecated Please use coupons\areas\enrol::AREA
     */
    public const AREA_ENROL = areas\enrol::AREA;

    /**
     * Applying coupon on cm (for availability_wallet).
     * @deprecated Please use coupons\areas\cm::AREA
     */
    public const AREA_CM = areas\cm::AREA;

    /**
     * Applying coupon on section (for availability_wallet).
     * @deprecated Please use coupons\areas\section::AREA
     */
    public const AREA_SECTION = areas\section::AREA;

    /**
     * Applying coupon in topping up form.
     * @deprecated Please use coupons\areas\topup::AREA
     */
    public const AREA_TOPUP = areas\topup::AREA;

    /**
     * The coupon code.
     * @var string
     */
    protected string $code;

    /**
     * The user id.
     * @var int
     */
    protected int $userid;

    /**
     * Is the coupon valid?
     * @var bool
     */
    protected bool $valid;

    /**
     * Error string.
     * @var string
     */
    protected string $error;

    /**
     * The coupons source.
     * @var int
     */
    private int $source;

    /**
     * Applying area.
     * @var areas\base
     */
    public areas\base $area;

    /**
     * Coupon type.
     * @var types\base
     */
    public types\base $coupon;

    /**
     * Constructor function for coupons operations, This will retrieve the coupon data and validate it.
     * @param string $code   the coupon code.
     * @param int    $userid The id of the user checking for the coupon, 0 means the current user.
     */
    public function __construct(string $code, int $userid = 0) {
        global $USER;
        $this->source = config::make()->walletsource;
        $this->code = $code;
        $this->userid = empty($userid) ? $USER->id : $userid;

        $this->set_coupon_data($code, $this->userid);
        // Default area.
        $this->area = new empty_area();
    }

    /**
     * Check the coupon's data and cashing it.
     * @param string $coupon the coupon code to check.
     * @param int    $userid
     */
    protected function set_coupon_data(string $coupon, int $userid): void {
        global $DB;

        if (!$this->check_enabled()) {
            $this->coupon = new types\null_type($coupon);

            return;
        }

        if ($this->source === balance::WP) {
            $notice = 'The connection with wordpress is not supported any more';
            $notice .= 'and may cause errors and future versions will be removed';
            debugging($notice, DEBUG_NONE);
            $wordpress = new \enrol_wallet\wordpress();
            $coupondata = $wordpress->get_coupon($coupon, $userid, 0, false);

            if (!\is_array($coupondata)) {
                // Error from wordpress.
                $this->valid = false;
                $this->error = $coupondata;
                $this->coupon = new types\null_type($coupon);

                return;
            }
            $this->coupon = types\base::make((object)$coupondata);
        } else {
            // If it is on moodle website.
            // Get the coupon data from the database.
            $couponrecord = $DB->get_record('enrol_wallet_coupons', ['code' => $coupon]);

            if (!$couponrecord) {
                $this->valid = false;
                $this->error = get_string('coupon_notexist', 'enrol_wallet');
                $this->coupon = new types\null_type($coupon);

                return;
            }

            $this->coupon = types\base::make($couponrecord);
        }
    }

    /**
     * Check if the current coupon type is enabled.
     * @return bool
     */
    protected function check_enabled(): bool {
        if (!$this->is_enabled()) {
            // This means that coupons is disabled in the site.
            $this->valid = false;
            $this->error = 'Coupons are disabled in this site.';

            return false;
        }

        // First check if this type is enabled in the website.
        if (!$this->is_enabled_type()) {
            $name = $this->coupon->get_visible_name();
            $this->error = get_string('coupon_disabled', 'enrol_wallet', $name);
            $this->valid = false;

            return false;
        }

        return true;
    }

    /**
     * Check if the current type is enabled or not.
     * @return bool
     */
    public function is_enabled_type(): bool {
        if (empty($this->coupon)) {
            // Not initialized yet no need to un-validate.
            return $this->is_enabled();
        }

        return $this->coupon->is_enabled();
    }

    /**
     * Check if coupons is enabled on this site or not.
     * @return bool
     */
    public static function is_enabled() {
        return !empty(types\base::get_enabled_types());
    }

    /**
     * Set the area of applying the coupon and its id.
     * @param int|string $area the area code.
     * @param int        $id   The instance, cm or section id.
     */
    protected function set_area(int|string $area, int $id = 0) {
        $this->area = areas\base::make($area, $id);
    }

    /**
     * Return the type as string as to be stored in database.
     * @param  bool       $string
     * @return string|int
     */
    public function get_type(bool $string = true): string|int {
        if ($string) {
            return $this->coupon->type;
        }

        return $this->coupon::TYPE;
    }

    /**
     * Validate the coupon's record (time usage, number of usage ...).
     * @return bool
     */
    protected function validate_record(): bool {
        if (!empty($this->error)) {
            $this->valid = false;

            return false;
        }

        $valid = $this->coupon->is_valid_record($this->userid, $error);

        if (!$valid) {
            $this->error = $error;
            $this->valid = false;
        }

        return $valid;
    }

    /**
     * Check if the area is valid for applying this coupon.
     * MUST CALL ::set_area before using this method.
     * @return bool
     */
    protected function validate_area(): bool {
        if (!$this->area->record_exists()) {
            $area = $this->area::get_visible_name();
            $this->error = get_string('couponareanotexist', 'enrol_wallet', ['area' => $area, 'id' => $this->area->areaid]);
            $this->valid = false;

            return false;
        }

        $notvalid = empty($this->coupon) || !empty($this->error);
        $notvalid = $notvalid || !$this->area->is_valid_for_type($this->coupon);

        if ($notvalid) {
            $this->error = get_string('coupon_applynothere', 'enrol_wallet');
            $this->valid = false;

            return false;
        }

        return true;
    }

    /**
     * Check if the area to be validated is the same stored here.
     * @param  ?int             $area
     * @param  int              $areaid
     * @throws coding_exception
     * @return bool
     */
    protected function is_same_area_input(?int $area, int $areaid): bool {

        if ($area === null) {
            return true;
        }

        if (!\in_array($area, areas\base::get_areas())) {
            throw new coding_exception("Non recognized coupon apply area $area");
        }

        if ($area === $this->area::AREA && ($area === areas\topup::AREA || $areaid === $this->area->areaid)) {
            return true;
        }

        return false;
    }

    /**
     * Check if the coupon is valid to be used in this area.
     * returns string on error and true if valid.
     * @param  ?int        $area   code, value, type, courses, category
     * @param  int         $areaid the area at which the coupon applied (instanceid, cmid, sectionid)
     * @return true|string
     */
    public function validate_coupon(?int $area = null, int $areaid = 0): bool|string {
        if ($this->is_same_area_input($area, $areaid) && !empty($this->error)) {
            return $this->error;
        }
        // Why the coupon was not loaded: coupons are disabled, or the message of the external source.
        $loaderror = $this->error ?? '';
        unset($this->error);

        if (isguestuser($this->userid) || empty($this->userid)) {
            $this->valid = false;
            $this->error = get_string('guestnousecoupons', 'enrol_wallet');

            return $this->error;
        }

        if (self::is_throttled($this->userid)) {
            $this->valid = false;
            $this->error = get_string('coupon_throttled', 'enrol_wallet');

            return $this->error;
        }

        $this->valid = true;

        if ($area !== null) {
            $this->set_area($area, $areaid);
        }

        if ($this->coupon instanceof types\null_type) {
            self::count_failed_attempt($this->userid);
            $this->valid = false;
            $this->error = $loaderror ?: get_string('coupon_notexist', 'enrol_wallet');

            return $this->error;
        }

        if (!$this->check_enabled() || !$this->validate_record()) {
            return $this->error;
        }

        $this->validate_area();

        if (!empty($this->error)) {
            return $this->error;
        }

        $this->valid = $this->coupon->validate_coupon($this->area, $this->userid, $error);

        if ($error) {
            $this->error = $error;
        }

        if (!empty($this->error)) {
            return $this->error;
        }

        return $this->valid;
    }

    /**
     * Return the value of this coupon.
     * @return float
     */
    public function get_value(): float {
        return $this->coupon->value;
    }

    /**
     * Get the code of the coupon.
     * @return string
     */
    public function get_code(): string {
        return $this->code;
    }

    /**
     * Return the error due to validation process.
     * false if there is none and the coupon is valid.
     * @return bool
     */
    public function has_error(): bool {
        $this->check_validation();

        return !empty($this->error) || !$this->valid;
    }

    /**
     * Return the last error when applying the coupon if
     * any existed.
     * @return string|null
     */
    public function get_error(): ?string {
        $this->check_validation();

        return $this->error ?? null;
    }

    /**
     * Is the coupon valid or not?
     * @return bool
     */
    public function is_valid(): bool {
        $this->check_validation();

        return $this->valid;
    }

    /**
     * Check if the coupon has been validated or not.
     * @throws coding_exception
     * @return void
     */
    protected function check_validation(): void {
        if (!isset($this->valid)) {
            throw new coding_exception('Cannot check error or valid status before call ::validate_coupoun()');
        }
    }

    /**
     * Apply the coupon for enrolment or topping up the wallet.
     *
     * @param  int  $area
     * @param  int  $areaid
     * @return bool true if the coupon was used: its value was added, or it enrolled the user.
     */
    public function apply_coupon(int $area = areas\topup::AREA, int $areaid = 0): bool {
        global $DB;

        if (!isset($this->valid)) {
            $this->validate_coupon($area, $areaid);
        }

        if (!$this->valid) {
            \core\notification::error($this->error ?? get_string('error', 'error'));

            return false;
        }

        $used = false;
        // The credit and the use of the coupon are saved together: a use refused at the end (the coupon was used up
        // by a request at the same time) cancels the credit too.
        $transaction = $DB->start_delegated_transaction();

        try {
            $used = $this->coupon->apply_coupon($this->area, $this->userid);

            if ($used) {
                // Mark the coupon as used.
                $this->mark_coupon_used();
            }

            $transaction->allow_commit();
        } catch (\Throwable $e) {
            try {
                $transaction->rollback($e);
            } catch (\moodle_exception $e) {
                if ($e->errorcode !== 'coupon_used_up') {
                    throw $e;
                }
                // Used up by a request at the same time: nothing was credited.
                $this->valid = false;
                $this->error = get_string('coupon_used_up', 'enrol_wallet');
                \core\notification::error($this->error);
                $used = false;
            }
        }

        return $used;
    }

    /**
     * Clean a code typed in a form of the website. The Arabic and Persian digits are changed to 0-9 first,
     * because PARAM_ALPHANUMEXT removes them.
     *
     * @param  string $input
     * @return string empty if nothing of the input can be in a code.
     */
    public static function clean_code(string $input): string {
        return clean_param(self::convert_digits($input), PARAM_ALPHANUMEXT);
    }

    /**
     * Change the Arabic and Persian digits to 0-9.
     *
     * @param  string $input
     * @return string
     */
    private static function convert_digits(string $input): string {
        static $map = null;

        if ($map === null) {
            $map = [];

            for ($i = 0; $i <= 9; $i++) {
                // Arabic digits start at U+0660, and the Persian ones at U+06F0.
                $map[mb_chr(0x0660 + $i, 'UTF-8')] = (string)$i;
                $map[mb_chr(0x06F0 + $i, 'UTF-8')] = (string)$i;
            }
        }

        return strtr($input, $map);
    }

    /**
     * Get the code to look for from what the user typed: a code can be written in groups ("AB12-CD34" or "AB12_CD34") for
     * easy reading and printing, and the separators and spaces are not part of it. A code saved with its own separators
     * is still found as typed. Arabic and Persian digits are read as 0-9.
     *
     * @param  string $input
     * @return string
     */
    public static function resolve_code(string $input): string {
        global $DB;

        $typed = trim($input);
        $input = self::convert_digits($typed);

        if ($input === '' || $DB->record_exists('enrol_wallet_coupons', ['code' => $input])) {
            return $input;
        }

        if ($typed !== $input && $DB->record_exists('enrol_wallet_coupons', ['code' => $typed])) {
            // A code that was saved with these digits.
            return $typed;
        }

        return preg_replace('/[\s_\-]+/u', '', $input);
    }

    /**
     * How many codes that do not exist a user may try before waiting.
     * @var int
     */
    public const MAX_FAILED_ATTEMPTS = 5;

    /**
     * Seconds the failed attempts are counted in, and the waiting time after too many of them.
     * @var int
     */
    public const THROTTLE_WINDOW = 900;

    /**
     * Count a try of a code that does not exist, to slow down guessing of coupon codes.
     *
     * @param  int  $userid
     * @return void
     */
    public static function count_failed_attempt(int $userid): void {
        if (empty($userid)) {
            return;
        }
        $now = timedate::time();
        [$count, $since] = self::get_failed_attempts($userid);

        if ($count == 0 || $now - $since > self::THROTTLE_WINDOW) {
            $count = 0;
            $since = $now;
        }
        set_user_preference('enrol_wallet_couponfails', ($count + 1) . ':' . $since, $userid);
    }

    /**
     * Is the user waiting because of too many tries of codes that do not exist?
     *
     * @param  int  $userid
     * @return bool
     */
    public static function is_throttled(int $userid): bool {
        [$count, $since] = self::get_failed_attempts($userid);

        return $count >= self::MAX_FAILED_ATTEMPTS && (timedate::time() - $since) <= self::THROTTLE_WINDOW;
    }

    /**
     * The failed tries of a user and when the counting started.
     *
     * @param  int   $userid
     * @return int[] [count, since]
     */
    private static function get_failed_attempts(int $userid): array {
        $value = get_user_preferences('enrol_wallet_couponfails', '', $userid);

        if (!\is_string($value) || !preg_match('/^(\d+):(\d+)$/', $value, $matches)) {
            return [0, 0];
        }

        return [(int)$matches[1], (int)$matches[2]];
    }

    /**
     * Called when the coupon get used and mark it as used.
     * MUSN'T be called before validation.
     * @return void
     */
    public function mark_coupon_used() {
        global $DB;

        if (PHPUNIT_TEST && !isset($this->valid)) {
            $this->validate_coupon();
        }

        if (!isset($this->valid)) {
            throw new \coding_exception('cannot be called before validation');
        }

        if (!$this->valid) {
            if (PHPUNIT_TEST) {
                debugging('Cannot mark an invalid coupon as used.');
            }

            return;
        }

        // Unset the session coupon to make sure not used again.
        self::unset_session_coupon();

        $instanceid = $this->area->get_instance_id();

        if ($this->source === balance::WP) {
            if ($this->coupon::get_type() === 'discount') {
                // It is already included in the wordpress plugin code.
                $wordpress = new \enrol_wallet\wordpress();
                $wordpress->get_coupon($this->code, $this->userid, $instanceid, true);
            }
        } else {
            // One statement raises the counter, so two requests at the same time never write the same number,
            // and the row stays locked until the end of the transaction: the check of the limit that follows is exact.
            $transaction = $DB->start_delegated_transaction();
            $DB->execute(
                'UPDATE {enrol_wallet_coupons} SET usetimes = usetimes + 1, lastuse = :now WHERE id = :id',
                ['now' => timedate::time(), 'id' => $this->coupon->id]
            );
            $fresh = $DB->get_record('enrol_wallet_coupons', ['id' => $this->coupon->id], 'id, usetimes, maxusage', MUST_EXIST);
            $olduse = $DB->count_records('enrol_wallet_coupons_usage', ['code' => $this->get_code()]);
            $usage = max((int)$fresh->usetimes, $olduse + 1);

            if (!empty($fresh->maxusage) && $usage > $fresh->maxusage) {
                $transaction->rollback(new \moodle_exception('coupon_used_up', 'enrol_wallet'));
            }

            if ($usage != $fresh->usetimes) {
                $DB->set_field('enrol_wallet_coupons', 'usetimes', $usage, ['id' => $fresh->id]);
            }
            $this->coupon->usetimes = $usage;
            $this->coupon->lastuse = timedate::time();
            $transaction->allow_commit();
        }

        // Logging the usage in the coupon usage table.
        $logdata = [
            'code'       => $this->get_code(),
            'type'       => $this->coupon->get_type(),
            'value'      => $this->get_value(),
            'userid'     => $this->userid,
            'area'       => $this->area::AREA,
            'areaid'     => $this->area->areaid,
            'instanceid' => $instanceid,
            'timeused'   => timedate::time(),
        ];
        $id = $DB->insert_record('enrol_wallet_coupons_usage', (object)$logdata);

        unset($logdata['userid'], $logdata['timeused']);
        $eventdata = [
            'userid'        => $this->userid,
            'relateduserid' => $this->userid,
            'objectid'      => !empty($id) ? $id : null,
            'other'         => $logdata,
        ];

        $eventdata['context'] = $this->area->get_context();

        $event = \enrol_wallet\event\coupon_used::create($eventdata);
        $event->trigger();
    }

    /**
     * Give one use of a coupon back (refunded or cancelled order), the reverse of mark_coupon_used().
     *
     * Deletes the newest usage row matching code, user, area and instance, lowers the use counter
     * of the coupon (never below zero) and triggers the coupon_released event.
     *
     * @param  string $code       the coupon code.
     * @param  int    $userid     the user who used it.
     * @param  int    $area       the area code (areas\base::AREA of the area where it was used).
     * @param  int    $instanceid the instance id saved at usage (for example the order id).
     * @return bool   false if no usage row matched.
     */
    public static function release_usage(string $code, int $userid, int $area, int $instanceid): bool {
        global $DB;

        $params = ['code' => $code, 'userid' => $userid, 'area' => $area, 'instanceid' => $instanceid];

        $transaction = $DB->start_delegated_transaction();

        $rows = $DB->get_records('enrol_wallet_coupons_usage', $params, 'id DESC', '*', 0, 1);
        if (empty($rows)) {
            $transaction->allow_commit();
            return false;
        }
        $usage = reset($rows);

        $DB->delete_records('enrol_wallet_coupons_usage', ['id' => $usage->id]);

        if (config::make()->walletsource != balance::WP) {
            $DB->execute(
                "UPDATE {enrol_wallet_coupons}
                    SET usetimes = CASE WHEN usetimes > 0 THEN usetimes - 1 ELSE 0 END
                  WHERE code = :code",
                ['code' => $code]
            );
        }

        $transaction->allow_commit();

        \enrol_wallet\event\coupon_released::create([
            'context'       => \context_system::instance(),
            'userid'        => $userid,
            'relateduserid' => $userid,
            'objectid'      => $usage->id,
            'other'         => [
                'code'       => $code,
                'type'       => $usage->type,
                'value'      => $usage->value,
                'area'       => $area,
                'instanceid' => $instanceid,
            ],
        ])->trigger();

        return true;
    }

    /**
     * Check if there is coupon code in session or as a parameter.
     * @return string|null return the coupon code, or null if not found.
     */
    public static function check_discount_coupon(): ?string {
        global $SESSION;
        $coupon = !empty($SESSION->enrol_wallet_coupon)
                  ? clean_param($SESSION->enrol_wallet_coupon, PARAM_ALPHANUM)
                  : null;

        return $coupon;
    }

    /**
     * Set coupon in the session.
     * @param string $code the coupon code.
     */
    public static function set_session_coupon(string $code) {
        global $SESSION;
        $SESSION->enrol_wallet_coupon = $code;
        instance::reset_static_cache();
    }

    /**
     * Unset any session coupons.
     */
    public static function unset_session_coupon(): void {
        global $SESSION;
        $SESSION->enrol_wallet_coupon = null;
        instance::reset_static_cache();
    }
}
