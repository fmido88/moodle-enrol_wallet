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
 * Copy the referral code or the sign up link in the referral page of the Moodle app.
 * The functions used here are in common.js.
 *
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The buttons of the page call this. The app shows a message when it is copied.
this.walletCopyReferral = (name) =>
    // Older versions of the app have the function in another service.
    (context.CoreText?.copyToClipboard ? context.CoreText : context.CoreUtilsProvider).copyToClipboard(text(name));
