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
 * Load the page again when the user goes back to it after the balance changed in another page.
 * The functions used here are in common.js.
 *
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const loadedAt = Date.now();

// The app calls this each time the page is displayed. It is added only after the page is created: the app keeps an earlier call
// until then, and stops with an error when it finds the function ("params is not iterable").
setTimeout(() => {
    this.ionViewWillEnter = () => {
        if ((window.enrolWalletChanged || 0) > loadedAt) {
            refreshPage();
        }
    };
});
