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
 * The common part of the scripts of the Moodle app. The server puts it before the script of the page.
 * "this" gives access to the services of the app, and WALLET_STRINGS is added by the server.
 *
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const context = this;

// The app draws a page again only after code that runs in its zone, and "await" in a script of a plugin leaves the zone.
const appZone = window.Zone ? window.Zone.current : null;

/**
 * Load the content of this page again, and draw it at once.
 */
const refreshPage = () => {
    const refresh = () => context.refreshContent(false);

    if (appZone) {
        appZone.run(refresh);
    } else {
        refresh();
    }
};

/**
 * Escape a text for the message of an alert.
 *
 * @param {string} value
 * @return {string}
 */
const escapeText = (value) => String(value)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');

/**
 * Get a string with its value.
 *
 * @param {string} name
 * @param {string} value
 * @return {string}
 */
const text = (name, value = '') => WALLET_STRINGS[name].split('%a%').join(value);

/**
 * Call a web service while a loading message is displayed. The answer is never taken from the cache.
 *
 * @param {string} name
 * @param {Object} params
 * @return {Promise<Object>}
 */
const callService = async(name, params) => {
    const modal = await context.CoreDomUtilsProvider.showModalLoading();

    try {
        return await context.CoreSitesProvider.getCurrentSite().write(name, params);
    } finally {
        modal.dismiss();
    }
};

/**
 * The balance changed: the wallet pages, the offers and the wallet block must not come from the cache, with any arguments.
 * The pages that are open already load again when the user goes back to them, see refresh.js.
 *
 * @return {Promise<void>}
 */
const forgetBalance = async() => {
    window.enrolWalletChanged = Date.now();

    const site = context.CoreSitesProvider.getCurrentSite();
    const pages = ['enrol_wallet:mobile_wallet', 'enrol_wallet:mobile_offers', 'block_wallet:mobile_block'];

    await Promise.all(pages.map((page) =>
        site.invalidateWsCacheForKeyStartingWith('CoreSitePlugins:content:' + page + ':').catch(() => null)
    ));
};
