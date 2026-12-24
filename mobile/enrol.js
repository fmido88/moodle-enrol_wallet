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
 * Enrol with the wallet from the course page of the Moodle app.
 * "this" gives access to the services of the app, and WALLET_STRINGS is added by the server.
 *
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const context = this;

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
 * Show the price and wait for the choice of the user.
 *
 * @param {Object} quote
 * @param {string} coupon The coupon used for this price.
 * @return {Promise<Object>} action: cancel, coupon, topup or enrol.
 */
const askUser = async(quote, coupon) => {
    let choice = {action: 'cancel'};
    let price = escapeText(quote.costaftertext);

    if (quote.costafter < quote.cost) {
        price = '<del>' + escapeText(quote.costtext) + '</del> ' + price;
    }

    const lines = [
        escapeText(quote.coursename),
        text('price', price),
        text('yourbalance', escapeText(quote.balancetext)),
    ];

    if (quote.message) {
        lines.push('<strong>' + escapeText(quote.message) + '</strong>');
    }
    if (quote.couponerror) {
        lines.push('<strong>' + escapeText(quote.couponerror) + '</strong>');
    }

    const buttons = [{text: text('cancel'), role: 'cancel'}];
    const inputs = [];
    const getCoupon = (data) => ((data && data.coupon) || '').trim();

    // A coupon helps only if the user can enrol or if just the balance is missing.
    if (quote.coupons && (quote.canenrol || quote.lowbalance)) {
        inputs.push({name: 'coupon', type: 'text', value: coupon, placeholder: text('couponplaceholder')});
        buttons.push({
            text: text('couponapply'),
            handler: (data) => {
                choice = {action: 'coupon', coupon: getCoupon(data)};
            },
        });
    }

    if (quote.lowbalance && quote.topupurl) {
        buttons.push({
            text: text('topupsite'),
            handler: () => {
                choice = {action: 'topup'};
            },
        });
    }

    if (quote.canenrol) {
        buttons.push({
            text: quote.costafter > 0 ? text('enrolfor', quote.costaftertext) : text('enrolfree'),
            handler: (data) => {
                choice = {action: 'enrol', coupon: getCoupon(data)};
            },
        });
    }

    const alert = await context.CoreAlertsService.show({
        header: text('enroltitle'),
        message: lines.join('<br>'),
        inputs: inputs,
        buttons: buttons,
    });

    // The app shows an open alert again instead of a new one with the same text, so wait until it is closed.
    await alert.onDidDismiss();

    return choice;
};

/**
 * Enrol in a course.
 *
 * @param {Object} method The enrolment method.
 * @return {Promise<boolean>} If the user has been enrolled.
 */
const enrol = async(method) => {
    let coupon = '';

    try {
        let quote = await callService('enrol_wallet_mobile_quote', {instanceid: method.id, coupon: coupon});

        for (;;) {
            const choice = await askUser(quote, coupon);

            if (choice.action === 'cancel') {
                return false;
            }

            if (choice.action === 'topup') {
                await context.CoreSitesProvider.getCurrentSite().openInBrowserWithAutoLogin(quote.topupurl);

                return false;
            }

            if (choice.action === 'coupon' || choice.coupon !== coupon) {
                // Another coupon, so another price: show it before anything is paid.
                coupon = choice.coupon;
                quote = await callService('enrol_wallet_mobile_quote', {instanceid: method.id, coupon: coupon});

                if (quote.couponerror) {
                    coupon = '';
                }
                continue;
            }

            const outcome = await callService('enrol_wallet_mobile_enrol', {
                instanceid: method.id,
                expectedcost: quote.costafter,
                coupon: coupon,
            });

            if (outcome.status) {
                // The balance changed: the wallet page must not come from the cache, opened from the menu or from its pager.
                await Promise.all([{}, {page: 0}].map((args) =>
                    context.CoreSitePluginsProvider.invalidateContent('enrol_wallet', 'mobile_wallet', args).catch(() => null)
                ));
                // The same for the wallet block, which has its own arguments in each page.
                await context.CoreSitesProvider.getCurrentSite()
                    .invalidateWsCacheForKeyStartingWith('CoreSitePlugins:content:block_wallet:mobile_block:').catch(() => null);

                return true;
            }

            context.CoreDomUtilsProvider.showAlert('', escapeText(outcome.message || text('error')));

            return false;
        }
    } catch (error) {
        context.CoreDomUtilsProvider.showErrorModalDefault(error, text('error'));

        return false;
    }
};

const result = {enrol: enrol};

// The app takes the value of the last expression.
result;
