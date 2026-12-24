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
 * The tabs of the wallet page were anchors (wallet.php#linkoffers), so old links and bookmarks still have them.
 *
 * @module     enrol_wallet/oldtabs
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Open the page that replaced the tab of the anchor.
 *
 * @param {Object} urls the new url of each old anchor.
 */
export const init = (urls) => {
    const url = urls[window.location.hash.substring(1)];

    if (url) {
        window.location.replace(url);
    }
};
