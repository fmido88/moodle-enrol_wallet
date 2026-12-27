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

namespace enrol_wallet\local\utils;

/**
 * The check of the values given to the trait {@see discount}.
 *
 * It is not a method of the trait: as a private one that changed the array by reference, PHP 8.2 stopped sometimes with a
 * segmentation fault in it, when the offers page was opened.
 *
 * @package    enrol_wallet
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class discount_values {
    /**
     * The same array with all values as floats.
     *
     * @param  array                                      $values
     * @throws \core\exception\invalid_parameter_exception if a value is not a number.
     * @return float[]
     */
    public static function to_floats(array $values): array {
        $floats = [];

        foreach ($values as $key => $value) {
            $floats[$key] = \validate_param($value, PARAM_FLOAT);
        }

        return $floats;
    }
}
