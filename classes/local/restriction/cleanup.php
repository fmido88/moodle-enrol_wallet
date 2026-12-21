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

/**
 * Removes deleted courses, cohorts, activities and grade items from the restrictions of the wallet instances.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup {
    /**
     * A course was deleted: drop it from the required courses, and drop the
     * conditions on its activities and grade items.
     * @param  int  $courseid
     * @return void
     */
    public static function course_deleted(int $courseid): void {
        global $DB;
        $like = $DB->sql_like('customchar3', ':ids');
        $instances = $DB->get_records_select(
            'enrol',
            "enrol = 'wallet' AND $like",
            ['ids' => '%' . $courseid . '%'],
            '',
            'id, customchar3, customint7'
        );

        foreach ($instances as $instance) {
            $ids = array_filter(array_map('trim', explode(',', (string)$instance->customchar3)), 'strlen');
            $left = array_values(array_filter($ids, fn($id) => (int)$id !== $courseid));

            if (count($left) === count($ids)) {
                continue;
            }
            $DB->update_record('enrol', (object)[
                'id'          => $instance->id,
                'customchar3' => implode(',', $left),
                'customint7'  => min((int)$instance->customint7, count($left)),
            ]);
        }

        self::availability();
    }

    /**
     * Clean the restrictions of all the wallet instances from what was deleted before (upgrade).
     * @return void
     */
    public static function all(): void {
        global $DB;
        // Missing required courses.
        $instances = $DB->get_records_select(
            'enrol',
            "enrol = 'wallet' AND customchar3 IS NOT NULL AND customchar3 <> ''",
            null,
            '',
            'id, customchar3, customint7'
        );

        foreach ($instances as $instance) {
            $ids = array_filter(array_map('trim', explode(',', (string)$instance->customchar3)), 'strlen');
            $left = array_values(array_filter($ids, fn($id) => $DB->record_exists('course', ['id' => (int)$id])));

            if (count($left) !== count($ids)) {
                $DB->update_record('enrol', (object)[
                    'id'          => $instance->id,
                    'customchar3' => implode(',', $left),
                    'customint7'  => min((int)$instance->customint7, count($left)),
                ]);
            }
        }

        // Missing cohorts.
        $sql = "SELECT DISTINCT e.customint5
                  FROM {enrol} e
             LEFT JOIN {cohort} c ON c.id = e.customint5
                 WHERE e.enrol = 'wallet' AND e.customint5 > 0 AND c.id IS NULL";

        foreach ($DB->get_fieldset_sql($sql) as $cohortid) {
            self::cohort_deleted((int)$cohortid);
        }

        self::availability();
    }

    /**
     * A cohort was deleted: remove the cohort restriction and the overrides of this cohort.
     * @param  int  $cohortid
     * @return void
     */
    public static function cohort_deleted(int $cohortid): void {
        global $DB;
        $DB->set_field('enrol', 'customint5', 0, ['enrol' => 'wallet', 'customint5' => $cohortid]);
        $DB->delete_records(overrides::TABLE, ['cohortid' => $cohortid]);
    }

    /**
     * Drop the availability conditions (customtext2) on activities and grade items which no longer exist.
     * @param  int[] $deletedcms        ids of course modules being deleted (treated as missing)
     * @param  int[] $deletedgradeitems ids of grade items being deleted (treated as missing)
     * @return void
     */
    public static function availability(array $deletedcms = [], array $deletedgradeitems = []): void {
        global $DB;
        $select = "enrol = 'wallet' AND (" . $DB->sql_like('customtext2', ':completion') . ' OR '
            . $DB->sql_like('customtext2', ':grade') . ')';
        $params = ['completion' => '%"completion"%', 'grade' => '%"grade"%'];
        $instances = $DB->get_records_select('enrol', $select, $params, '', 'id, customtext2');

        foreach ($instances as $instance) {
            $structure = json_decode((string)$instance->customtext2);

            if (!is_object($structure) || !isset($structure->c) || !is_array($structure->c)) {
                continue;
            }

            if (!self::clean_tree($structure, $deletedcms, $deletedgradeitems)) {
                continue;
            }
            $json = empty($structure->c) ? null : json_encode($structure);
            $DB->set_field('enrol', 'customtext2', $json, ['id' => $instance->id]);
        }
    }

    /**
     * Remove the conditions on missing activities and grade items from a tree (recursively).
     * @param  \stdClass $tree
     * @param  int[]     $deletedcms
     * @param  int[]     $deletedgradeitems
     * @return bool      true if the tree changed
     */
    private static function clean_tree(\stdClass $tree, array $deletedcms, array $deletedgradeitems): bool {
        global $DB;
        $changed = false;
        $children = [];
        $showc = [];

        foreach ($tree->c as $index => $child) {
            $keep = true;

            if (isset($child->c) && is_array($child->c)) {
                // A sub-tree: clean it, drop it if empty.
                $changed = self::clean_tree($child, $deletedcms, $deletedgradeitems) || $changed;
                $keep = !empty($child->c);
            } else if (($child->type ?? '') === 'completion' && ($child->cm ?? 0) > 0) {
                $cmid = (int)$child->cm;
                $keep = !in_array($cmid, $deletedcms) && $DB->record_exists('course_modules', ['id' => $cmid]);
            } else if (($child->type ?? '') === 'grade') {
                $itemid = (int)($child->id ?? 0);
                $keep = !in_array($itemid, $deletedgradeitems) && $DB->record_exists('grade_items', ['id' => $itemid]);
            }

            if ($keep) {
                $children[] = $child;

                if (isset($tree->showc[$index])) {
                    $showc[] = $tree->showc[$index];
                }
            } else {
                $changed = true;
            }
        }

        if ($changed) {
            $tree->c = $children;

            if (isset($tree->showc)) {
                $tree->showc = $showc;
            }
        }

        return $changed;
    }
}
