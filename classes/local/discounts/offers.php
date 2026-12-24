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
 * Enrol wallet offers.
 *
 * Contains classes and methods that handles offers rules.
 *
 * @package    enrol_wallet
 * @copyright  2024 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_wallet\local\discounts;

use core\exception\coding_exception;
use enrol_wallet\hook\extend_offer_types;
use enrol_wallet\local\config;
use enrol_wallet\local\discounts\offers\course_enrol_count_offer;
use enrol_wallet\local\discounts\offers\courses_enrol_same_cat_offer;
use enrol_wallet\local\discounts\offers\geo_location_offer;
use enrol_wallet\local\discounts\offers\offer_item;
use enrol_wallet\local\discounts\offers\offers_set;
use enrol_wallet\local\discounts\offers\other_category_courses_offer;
use enrol_wallet\local\discounts\offers\profile_field_offer;
use enrol_wallet\local\discounts\offers\time_offer;
use enrol_wallet\local\utils\discount;
use enrol_wallet\local\utils\timedate;
use stdClass;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->libdir . '/formslib.php');

use core_course_category;
use MoodleQuickForm;

/**
 * Class offers.
 *
 * Contain all methods that handles offers rules, validation and it's edit
 * form elements.
 *
 * @package    enrol_wallet
 * @copyright  2024 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class offers {
    use discount;

    /**
     * Offers codes
     * time - time based offers
     * geo - geolocation based offers
     * pf - profiled field data based offer
     * ce - another course enrolment based offer
     * nc - number of enrolment in same category
     * otherc - number of courses in another category.
     */

    /**
     * Time based type.
     * @var string
     */
    public const TIME = 'time';

    /**
     * Profile field based offer.
     * @var string
     */
    public const PROFILE_FIELD = 'pf';

    /**
     * Geo location based offer.
     * @var string
     */
    public const GEO_LOCATION = 'geo';

    /**
     * Other category enrollment count offer.
     * @var string
     */
    public const OTHER_CATEGORY_COURSES = 'otherc';

    /**
     * Other course enrolment required.
     * @var string
     */
    public const COURSES_ENROL_SAME_CAT = 'ce';

    /**
     * Number of courses in same category base offer.
     * @var string
     */
    public const COURSE_ENROL_COUNT = 'nc';

    /**
     * The raw offers data for the instance.
     * @var array
     * */
    private array $offers;

    /**
     * The enrol wallet instance.
     * @var \stdClass
     */
    public stdClass $instance;

    /**
     * The user id.
     * @var int
     */
    protected int $userid;

    /**
     * All calculated discounts.
     * @var float[]
     */
    protected array $discounts;

    /**
     * create an instance of offer helper class to get, calculate and validate the
     * offers rules.
     * @param \stdClass $instance A stdClass with courseid and (offers or customtext3) json offers.
     * @param int       $userid
     */
    public function __construct(stdClass $instance, int $userid = 0) {
        global $USER;
        $this->instance = $instance;

        $this->userid = match (true) {
            !empty($userid) => $userid,
            default         => $USER->id,
        };

        $offers = match (true) {
            !empty($instance->customtext3)                             => (array)json_decode($instance->customtext3),
            !empty($instance->offers) && \is_string($instance->offers) => (array)json_decode($instance->offers),
            !empty($instance->offers) && \is_array($instance->offers)  => $instance->offers,
            default                                                    => []
        };

        if (!self::is_valid_structure($offers)) {
            ob_start();
            var_dump($offers);
            $error = 'Invalid offers structure: ' . ob_get_clean();
            PHPUNIT_TEST ? throw new coding_exception($error) : debugging($error, DEBUG_DEVELOPER);
            $offers = [];
        }
        $this->offers = array_values($offers);
    }

    /**
     * Validate the whole structures.
     * @param  array $offers
     * @return bool
     */
    protected static function is_valid_structure(array $offers): bool {
        foreach ($offers as $offer) {
            if (!\is_object($offer)) {
                return false;
            }

            if (!isset($offer->type) || !isset($offer->discount)) {
                return false;
            }

            $class = self::get_offer_class_name($offer->type);

            if (!$class) {
                continue;
            }

            if (!$class::is_valid_structure($offer)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get list of all available offer item classes.
     * @return offer_item[]|string[]
     */
    public static function get_offer_classes(): array {
        static $singleton;

        if (isset($singleton)) {
            return $singleton;
        }
        $classes = [
            offers_set::class,
            time_offer::class,
            course_enrol_count_offer::class,
            other_category_courses_offer::class,
            courses_enrol_same_cat_offer::class,
            profile_field_offer::class,
            geo_location_offer::class,
        ];
        $hook = new extend_offer_types();
        $hook->add_classes($classes);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);

        $singleton = $hook->get_classes();

        return $singleton;
    }

    /**
     * Get the offer item class name.
     * @param  string      $type
     * @return ?offer_item
     */
    public static function get_offer_class_name(string $type): ?string {
        $classes = self::get_offer_classes();

        if (!\array_key_exists($type, $classes)) {
            return null;
        }

        return $classes[$type];
    }

    /**
     * Get instance of offer item.
     * @param  stdClass        $offer
     * @return offer_item|null
     */
    public function get_offer_item(stdClass $offer): ?offer_item {
        $class = $this->get_offer_class_name($offer->type);

        if (!$class) {
            return null;
        }

        return new $class($offer, $this->instance->courseid, $this->userid);
    }

    /**
     * Get instances of all offer items.
     * @return offer_item[]
     */
    public function get_offers_items(): array {
        $classes = [];

        foreach ($this->offers as $offer) {
            $class = $this->get_offer_item($offer);

            if (!$class) {
                continue;
            }
            $classes[] = $class;
        }

        return $classes;
    }

    /**
     * Get the raw discount rules,.
     * @return array of objects
     */
    public function get_raw_offers(): array {
        return $this->offers;
    }

    /**
     * Return array of offers rules in a certain instance with description.
     * @param  bool  $availableonly
     * @return array
     */
    public function get_detailed_offers(bool $availableonly = false): array {
        $descriptions = [];

        if (empty($this->offers)) {
            return $descriptions;
        }

        foreach ($this->offers as $offer) {
            $class = $this->get_offer_item($offer);

            if (!$class) {
                continue;
            }

            if ($availableonly && $class->is_hidden()) {
                continue;
            }

            if (!$discription = $class->get_description($availableonly)) {
                continue;
            }
            $descriptions[] = [
                'description' => $discription,
                'valid'       => $class->validate_offer(),
            ];
        }

        return $descriptions;
    }

    /**
     * Get a formatted description for this instance to be displayed.
     * @param  bool   $availableonly
     * @return string
     */
    public function format_offers_descriptions(bool $availableonly = false): string {
        global $OUTPUT;
        $descriptions = $this->get_detailed_offers($availableonly);

        if (empty($descriptions)) {
            return '';
        }

        $offers = [];

        foreach ($descriptions as $key => $description) {
            if (!\array_key_exists($key, (array)$this->offers)) {
                continue;
            }
            $offers[] = $description;
        }

        return $OUTPUT->render_from_template('enrol_wallet/offers-description', ['offers' => $offers]);
    }

    /**
     * Return the max discount at all no matter if it is valid
     * for the user or not.
     * @return float
     */
    public function get_max_discount(): float {
        if (empty($this->offers)) {
            return 0;
        }

        $discounts = [];

        foreach ($this->offers as $obj) {
            $class = $this->get_offer_item($obj);

            if (!$class || $class->is_hidden()) {
                // Nothing the user could do to obtain this offer
                // so don't add it to max discount he can get.
                continue;
            }
            $discounts[] = (float)$obj->discount;
        }

        if (empty($discounts)) {
            return 0;
        }

        $behavior = (int)config::instance()->discount_behavior;

        return match ($behavior) {
            self::const('max') => self::calculate_max_discount($discounts, true),
            self::const('sum') => self::calculate_sum_discount($discounts, true),
            self::const('seq') => self::calculate_sequential_discount($discounts, true),
        };
    }

    /**
     * Return the max discount valid for the passed user.
     * @return float
     */
    public function get_max_valid_discount(): float {
        if (!isset($this->discounts)) {
            $this->discounts = $this->get_available_discounts();
        }

        return self::calculate_max_discount($this->discounts, true);
    }

    /**
     * Get the over all discount after check all offers conditions.
     * @return float
     */
    public function get_sum_discounts(): float {
        if (!isset($this->discounts)) {
            $this->discounts = $this->get_available_discounts();
        }

        return self::calculate_sum_discount($this->discounts, true);
    }

    /**
     * Get the discount calculated sequentially.
     * @return float
     */
    public function get_seq_discounts(): float {
        if (!isset($this->discounts)) {
            $this->discounts = $this->get_available_discounts();
        }

        return self::calculate_sequential_discount($this->discounts, true);
    }

    /**
     * Calculate sequential discount from array of discount values.
     * @param array $discounts
     * @deprecated Use calculate_sequential_discount if needed.
     * @return float|int
     */
    protected static function calculate_sequential(array $discounts): float {
        if (empty($discounts)) {
            return 0;
        }
        \core_collator::asort($discounts, \core_collator::SORT_NUMERIC);
        $discounts = array_reverse($discounts);

        $seq = 0;

        foreach ($discounts as $d) {
            $d /= 100;
            // Original value (100%)
            // - The value after discount (100% - current discount) * the next discounted value (100% - next discount).
            $seq = 1 - (1 - $seq) * (1 - $d);
        }

        return min(1, $seq) * 100;
    }

    /**
     * Return array with available valid discounts for the passed user.
     * @return float[]
     */
    public function get_available_discounts(): array {
        $discounts = [];

        if (empty($this->offers)) {
            return $discounts;
        }

        if (isset($this->discounts)) {
            return $this->discounts;
        }

        foreach ($this->offers as $key => $offer) {
            $class = $this->get_offer_item($offer);

            if (!$class) {
                continue;
            }

            if ($class->is_hidden() || !$class->validate_offer()) {
                continue;
            }
            $discounts[$key] = $class->get_discount();
        }
        $this->discounts = $discounts;

        return $this->discounts;
    }

    /**
     * Get offers options.
     * @return array[string]
     */
    public static function get_offer_options(): array {
        $classes = self::get_offer_classes();

        if (empty($classes)) {
            return [];
        }

        $options = [
            '' => get_string('offers_please_select', 'enrol_wallet'),
        ];

        foreach ($classes as $key => $class) {
            $options[$key] = $class::get_visible_name();
        }

        return $options;
    }

    /**
     * Add forms elements for offers.
     * @param MoodleQuickForm $mform
     */
    public function get_form_offers_elements(MoodleQuickForm &$mform): void {
        global $PAGE;
        $mform->addElement('header', 'wallet_offers', get_string('offers', 'enrol_wallet'));

        $options = self::get_offer_options();

        $mform->addElement('select', 'add_offer', get_string('add'), $options);

        $courseid = $this->instance->courseid;

        $offers = $this->get_stored_offers();

        $inc = 0;

        if (!empty($offers)) {
            foreach ($offers as $i => $offer) {
                $class = self::get_offer_class_name($offer->type);

                if (!$class) {
                    continue;
                }
                $i = max($inc, $i);
                $class::add_form_fragment($i, $courseid, $mform, $offer);
                $class::after_edit_form_definition($mform, $offer, $i);
                $inc++;
            }
        }

        $PAGE->requires->js_call_amd('enrol_wallet/offers', 'init', ['cid' => $courseid, 'inc' => $i ?? 0]);
    }

    /**
     * Render a form fragment for certain type of offers.
     * used by ajax to inject the elements in the user side.
     *
     * time - time based offers
     * geo - geolocation based offers
     * pf - profiled field data based offer
     * ce - another course enrolment based offer
     * nc - number of enrolment in same category
     * otherc - number of courses in another category
     * @param  string      $type      time - geo - pf - ce - nc
     * @param  int         $i         increment number
     * @param  int         $courseid
     * @param  string|null $parentset
     * @return string
     */
    public static function render_form_fragment(string $type, int $i, int $courseid, ?string $parentset = null): string {
        $mform = new MoodleQuickForm('tempName', 'get', '');

        $class = self::get_offer_class_name($type);

        if (!$class) {
            return '';
        }

        $issuboffer = !empty($parentset);
        $wrapper = null;

        if ($parentset) {
            $k = $parentset;

            // Recursively add wrappers.
            while (!empty($k)) {
                [$k, $inc, $settype] = static::analyze_element_key($k);

                $pclass = static::get_offer_class_name($settype);
                $wrapper = $pclass::get_wrapper($inc, $wrapper);
            }
        }
        $class::add_form_fragment($i, $courseid, $mform, null, !$issuboffer, $wrapper);

        ob_start();
        $mform->display();
        $out = ob_get_clean();

        // Remove the <form> tags from the form output.
        $out = preg_replace('/<form[^>]*>|<\/form>/', '', $out);

        return $out;
    }

    /**
     * Add a form fragment directly for certain type of offers.
     * Used in server side directly.
     *
     * time - time based offers
     * geo - geolocation based offers
     * pf - profiled field data based offer
     * ce - another course enrolment based offer
     * nc - number of enrolment in same category
     * otherc - number of courses in another category
     * @param stdClass        $offer    time - geo - pf - ce - nc
     * @param int             $i        increment number
     * @param int             $courseid
     * @param MoodleQuickForm $mform
     */
    public static function add_form_fragment(stdClass $offer, int $i, int $courseid, MoodleQuickForm $mform): void {
        $class = self::get_offer_class_name($offer->type);

        if (!$class) {
            return;
        }
        $class::add_form_fragment($i, $courseid, $mform, $offer);
    }

    /**
     * This is not used anymore, just keep it for now for
     * phpunit testing.
     * @param  string $type
     * @param  string $key
     * @param  int    $inc
     * @return string
     */
    public static function fname(string $type, string $key, int $inc) {
        $class = static::get_offer_class_name($type);

        return $class::fname($key, $inc);
    }

    /**
     * parse the submitted data in form of json to be saved
     * in the data base.
     * @param \stdClass|array $data
     */
    public static function parse_data(stdClass|array &$data): void {
        $isarray = \is_array($data) ? true : false;

        $offers = self::get_offers_from_submitted_data($data, $hasoffersdata);

        if (
            !$hasoffersdata
            && (
                ($isarray && !isset($data['customtext3']))
                || (!$isarray && !isset($data->add_offer))
            )
        ) {
            return; // No offers parsed.
        }

        if ($isarray) {
            $data['customtext3'] = json_encode($offers);
            unset($data['add_offer']);
        } else {
            $data->customtext3 = json_encode($offers);
            unset($data->add_offer);
        }
    }

    /**
     * Validate submitted offers values from the form.
     *
     * @param array $data the submitted data
     * @return array[string]
     */
    public static function validate(array $data): array {
        $errors = [];
        $offers = self::get_offers_from_submitted_data($data);

        foreach ($offers as $i => $offer) {
            $discount = $offer->discount ?? null;
            $type = $offer->type;
            $class = self::get_offer_class_name($type);

            if (
                empty($discount)
                || !is_numeric($discount)
                || $discount < 0 || $discount > 100
            ) {
                $n = $class::fname('discount', $i);
                $errors[$n] = get_string('offers_error_discountvalue', 'enrol_wallet');
            }

            if (!$class) {
                $errors[$class::fname('discount', $i)] = get_string('offer_type_not_available', 'enrol_wallet', $type);
                continue;
            }
            $class::validate_submitted_offer($offer, $i, $errors);
        }

        return $errors;
    }

    /**
     * Extract the offers from the submitted form data.
     * @param \stdClass|array $data
     * @param ?bool           $hasoffersdata
     * @return array[\stdClass]
     */
    protected static function get_offers_from_submitted_data(\stdClass|array $data, ?bool &$hasoffersdata = null): array {
        $data = (object)(array)$data;
        $offers = [];

        $hasoffersdata = false;

        // Remove all keys not starting with 'offer_' because they may be belong to deleted offer.
        foreach ($data as $key => $value) {
            if (strpos($key, 'offer_') === 0) {
                unset($data->$key);
                $hasoffersdata = true;
            }
        }

        foreach ($_POST as $key => $value) {
            if (isset($data->$key)) {
                // Already included and cleaned from the submitted form data.
                continue;
            }

            if (strpos($key, 'offer_') !== 0) {
                // Not ours.
                continue;
            }

            $hasoffersdata = true;
            // Will be cleaned later after determine its type.
            $data->$key = $value;
        }

        foreach ($data as $key => $value) {
            if (strpos($key, 'offer_') !== 0) {
                continue;
            }

            [$k, $i, $type] = static::analyze_element_key($key);

            if (!$class = self::get_offer_class_name($type)) {
                continue;
            }

            if (!isset($offers[$i])) {
                $offers[$i] = new stdClass();
                $offers[$i]->type = $type;
            }

            // Cleaning the values.
            $class::clean_submitted_value($k, $value);
            $class::pre_save_submitted_data($offers, $i, $k, $value);
        }

        return array_values($offers);
    }

    /**
     * Get the element name, increment and offers type from the form element name.
     * @param  string            $elementkey
     * @return array<int|string> [$k, $i, $type]
     */
    public static function analyze_element_key(string $elementkey) {
        // ... offer_<type>_<key>_<increment>.
        $chars = explode('_', $elementkey);

        // Remove offer_.
        do {
            $intro = array_shift($chars);
        } while (!\in_array($intro, [null, 'offer'], true));

        $i = (int)array_pop($chars);
        $type = array_shift($chars);

        $k = implode('_', $chars);

        return [$k, $i, $type];
    }

    /**
     * Get stored offers from database, submitted data or temporary
     * stored ones from session.
     * @return array
     */
    private function get_stored_offers(): array {
        $return = [];

        $offers = (array)self::get_offers_from_submitted_data([]);

        if (!empty($offers)) {
            return $offers;
        }

        if (!empty($this->offers) && \count((array)$this->offers) > 0) {
            $offers = (array)$this->offers;

            if (!empty($offers)) {
                $return = $offers;
            }
        }

        if (!empty($this->instance->customtext3)) {
            $offers = (array)json_decode($this->instance->customtext3);

            if (!empty($offers)) {
                $return += (array)$offers;
                $this->offers = $return;
            }
        }

        return $return;
    }

    /**
     * Get all courses with offers and add it to course object $course->offers as array keyed with
     * instance id and each contain array with offers details. $course->descriptions has the text of each offer.
     * @param  int   $categoryid
     * @return array
     */
    public static function get_courses_with_offers($categoryid = 0): array {
        global $DB;
        $notempty = $DB->sql_isnotempty('enrol', 'e.customtext3', true, true);

        $costfield = $DB->sql_cast_char2real('e.cost');
        $notemptycost = '(' . $DB->sql_isnotempty('enrol', 'e.cost', true, false);
        $notemptycost .= ' AND e.cost IS NOT NULL)';

        $sql = "SELECT e.id as instanceid, c.*, e.customtext3, e.cost
                From {course} c
                JOIN {enrol} e ON e.courseid = c.id
                WHERE e.status = :stat
                  AND (e.enrolstartdate < :time1 OR e.enrolstartdate = 0)
                  AND (e.enrolenddate > :time2 OR e.enrolenddate = 0)
                  AND e.enrol = :wallet
                  AND c.visible = 1
                  AND (($notemptycost AND $costfield = :zero) OR $notempty)";
        $order = ' ORDER BY c.timecreated DESC';
        $params = [
            'stat'   => ENROL_INSTANCE_ENABLED,
            'time1'  => timedate::time(),
            'time2'  => timedate::time(),
            'wallet' => 'wallet',
            'zero'   => '0',
        ];

        if (!empty($categoryid)) {
            $category = core_course_category::get($categoryid, IGNORE_MISSING);
            $catids = [];

            if ($category) {
                $catids = $category->get_all_children_ids();
            }
            $catids[] = $categoryid;

            [$in, $inparams] = $DB->get_in_or_equal($catids, SQL_PARAMS_NAMED);
            $sql .= " AND c.category $in";
            $params = $params + $inparams;
        }
        $courses = $DB->get_records_sql($sql . $order, $params);

        $final = [];

        foreach ($courses as $instanceid => $course) {
            $instance = new stdClass();
            $instance->id = $instanceid;
            $instance->courseid = $course->id;
            $instance->customtext3 = $course->customtext3;

            $zero = is_number($course->cost) && $course->cost == 0;
            $class = new static($instance);

            $rawoffers = (array)@$class->get_raw_offers();

            foreach ($rawoffers as $k => $offer) {
                if ($offer->type == self::TIME) {
                    // Expired offer.
                    if (timedate::time() > $offer->to) {
                        unset($rawoffers[$k]);
                    }
                }
            }

            if (empty($rawoffers) && !$zero) {
                continue;
            }

            if (!isset($final[$course->id])) {
                $final[$course->id] = $course;
                $final[$course->id]->free = $zero;
                $final[$course->id]->hasoffer = !$zero;
                $final[$course->id]->offers = [];
                $final[$course->id]->descriptions = [];
                $final[$course->id]->maxdiscount = 0;
                unset($final[$course->id]->instanceid, $final[$course->id]->customtext3, $final[$course->id]->cost);
            }
            $final[$course->id]->offers[$instanceid] = $class->format_offers_descriptions(true);
            array_push($final[$course->id]->descriptions, ...array_column($class->get_detailed_offers(true), 'description'));
            $final[$course->id]->maxdiscount = max($final[$course->id]->maxdiscount, $class->get_max_discount());
        }

        return $final;
    }
}
