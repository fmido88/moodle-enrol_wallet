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

namespace enrol_wallet\local\restriction;

use enrol_wallet\local\config;
use enrol_wallet\local\utils\testing;

/**
 * Restrictions on deleted courses, cohorts, activities and grade items.
 *
 * @package    enrol_wallet
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_wallet\local\restriction\cleanup
 * @covers     \enrol_wallet\local\restriction\cohorts
 * @covers     \enrol_wallet\local\restriction\tree
 * @covers     \enrol_wallet\observer
 */
final class cleanup_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/cohort/lib.php');
        require_once($CFG->dirroot . '/course/lib.php');
        $CFG->enablecompletion = 1;
    }

    /**
     * A new wallet instance, as a record of the enrol table.
     * @param  array     $fields
     * @return \stdClass
     */
    private function instance(array $fields = []): \stdClass {
        global $DB;
        $instance = testing::get_generator()->create_instance();
        $DB->update_record('enrol', (object)(['id' => $instance->id] + $fields));

        return $DB->get_record('enrol', ['id' => $instance->id]);
    }

    /**
     * Delete an activity (cmactions from Moodle 5.2, the old function before).
     * @param  \stdClass $course
     * @param  int       $cmid
     * @return void
     */
    private function delete_cm(\stdClass $course, int $cmid): void {
        if (
            class_exists(\core_courseformat\local\cmactions::class)
                && method_exists(\core_courseformat\local\cmactions::class, 'delete')
        ) {
            \core_courseformat\formatactions::cm($course)->delete($cmid);
        } else {
            course_delete_module($cmid);
        }
    }

    /**
     * A cohort whose context is gone does not break the restriction.
     */
    public function test_cohort_with_missing_context(): void {
        global $DB;
        $category = $this->getDataGenerator()->create_category();
        $cohort = $this->getDataGenerator()->create_cohort(['contextid' => \context_coursecat::instance($category->id)->id,
            'name' => 'Lost cohort']);
        $DB->delete_records('context', ['id' => $cohort->contextid]);
        \core\context_helper::reset_caches();

        $instance = $this->instance(['customint5' => $cohort->id]);
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertStringContainsString('Lost cohort', cohorts::is_restricted($instance));
    }

    /**
     * Deleting a cohort removes the restriction and its overrides.
     */
    public function test_cohort_deleted(): void {
        global $DB;
        $cohort = $this->getDataGenerator()->create_cohort();
        $other = $this->getDataGenerator()->create_cohort();
        $instance = $this->instance(['customint5' => $cohort->id]);
        $kept = $this->instance(['customint5' => $other->id]);
        overrides::override_instance($instance->id, $cohort->id, true);

        cohort_delete_cohort($cohort);

        $this->assertEquals(0, $DB->get_field('enrol', 'customint5', ['id' => $instance->id]));
        $this->assertEquals($other->id, $DB->get_field('enrol', 'customint5', ['id' => $kept->id]));
        $this->assertFalse($DB->record_exists(overrides::TABLE, ['cohortid' => $cohort->id]));
    }

    /**
     * Deleting a course removes it from the required courses.
     */
    public function test_course_deleted(): void {
        global $DB;
        $c1 = $this->getDataGenerator()->create_course();
        $c2 = $this->getDataGenerator()->create_course();
        $c11 = $this->getDataGenerator()->create_course(['shortname' => 'c11']);
        $instance = $this->instance(['customchar3' => "$c1->id,$c2->id,$c11->id", 'customint7' => 3]);

        delete_course($c1, false);

        $record = $DB->get_record('enrol', ['id' => $instance->id]);
        $this->assertEquals("$c2->id,$c11->id", $record->customchar3);
        $this->assertEquals(2, $record->customint7);

        delete_course($c2, false);
        delete_course($c11, false);
        $record = $DB->get_record('enrol', ['id' => $instance->id]);
        $this->assertEquals('', $record->customchar3);
        $this->assertEquals(0, $record->customint7);
        $this->assertFalse(courses::is_restricted($record));
    }

    /**
     * Deleting activities and grade items removes their conditions.
     */
    public function test_activity_and_grade_item_deleted(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $page1 = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'completion' => 1]);
        $page2 = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'completion' => 1]);
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);
        $gradeitem = \grade_item::fetch(['itemtype' => 'mod', 'itemmodule' => 'assign', 'iteminstance' => $assign->id,
            'courseid' => $course->id]);

        $structure = [
            'op'    => '&',
            'showc' => [true, false, true],
            'c'     => [
                ['type' => 'completion', 'cm' => (int)$page1->cmid, 'e' => 1],
                ['type' => 'completion', 'cm' => (int)$page2->cmid, 'e' => 1],
                ['op' => '|', 'c' => [['type' => 'grade', 'id' => (int)$gradeitem->id, 'min' => 50]]],
            ],
        ];
        $instance = $this->instance(['customtext2' => json_encode($structure)]);

        $this->delete_cm($course, $page2->cmid);
        $saved = json_decode($DB->get_field('enrol', 'customtext2', ['id' => $instance->id]));
        $this->assertCount(2, $saved->c);
        $this->assertEquals([true, true], $saved->showc);
        $this->assertEquals($page1->cmid, $saved->c[0]->cm);

        // Deleting the assignment deletes its grade item: the sub-tree is empty and goes too.
        $this->delete_cm($course, $assign->cmid);
        $saved = json_decode($DB->get_field('enrol', 'customtext2', ['id' => $instance->id]));
        $this->assertCount(1, $saved->c);
        $this->assertEquals([true], $saved->showc);

        $this->delete_cm($course, $page1->cmid);
        $this->assertNull($DB->get_field('enrol', 'customtext2', ['id' => $instance->id]));
    }

    /**
     * A condition on an activity removed without any event is skipped, not an error.
     */
    public function test_missing_activity_is_skipped(): void {
        global $DB;
        config::make()->availability_plugins = 'completion,grade';
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $page1 = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'completion' => 1]);
        $structure = [
            'op'   => '|',
            'show' => true,
            'c'    => [['type' => 'completion', 'cm' => (int)$page1->cmid, 'e' => 1],
                ['type' => 'grade', 'id' => 999999, 'min' => 50]],
        ];
        $instance = $this->instance(['customtext2' => json_encode($structure)]);
        $this->setUser($this->getDataGenerator()->create_user());

        // The activity is not completed: restricted.
        $info = new info($instance);
        $this->assertFalse($info->is_available($reason));

        // Both targets missing: nothing left to check, so not restricted.
        $DB->delete_records('course_modules', ['id' => $page1->cmid]);
        $info = new info($instance);
        $this->assertTrue($info->is_available($reason));

        // The upgrade sweep removes both conditions.
        cleanup::all();
        $this->assertNull($DB->get_field('enrol', 'customtext2', ['id' => $instance->id]));
    }

    /**
     * The upgrade sweep removes courses and cohorts deleted before.
     */
    public function test_all(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $instance = $this->instance(['customchar3' => "$course->id,999999", 'customint7' => 2, 'customint5' => 999998]);

        cleanup::all();

        $record = $DB->get_record('enrol', ['id' => $instance->id]);
        $this->assertEquals((string)$course->id, $record->customchar3);
        $this->assertEquals(1, $record->customint7);
        $this->assertEquals(0, $record->customint5);
    }
}
