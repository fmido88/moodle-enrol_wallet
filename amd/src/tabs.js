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
 * Load the content of a tab without a new page. See the template enrol_wallet/ajax_tabs.
 *
 * The tabs are links with a url of their own: it is shown in the address bar, so a reload, a bookmark and the back button
 * give the same tab, and if something fails the browser opens it as a page.
 *
 * @module     enrol_wallet/tabs
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Fragment from 'core/fragment';
import Pending from 'core/pending';
import Templates from 'core/templates';

/**
 * Get the content of a tab from the server.
 *
 * @param {DOMStringMap} settings
 * @param {URL} url
 * @return {Promise<{html: string, js: string}>}
 */
const getContent = async({page}, url) => {
    const params = [...url.searchParams].map(([name, value]) => ({name, value}));
    const {html, javascript} = await Ajax.call([{methodname: 'enrol_wallet_get_tab', args: {page, params}}])[0];

    return {html, js: Fragment.processCollectedJavascript(javascript)};
};

/**
 * Get the url without the anchor.
 *
 * @param {URL} url
 * @return {string}
 */
const withoutHash = (url) => url.origin + url.pathname + url.search;

/**
 * Get the url of a form that is sent with the method get, with only the fields of the page.
 *
 * @param {HTMLFormElement} form
 * @return {URL}
 */
const getFormUrl = (form) => {
    const url = new URL(form.action);

    new FormData(form).forEach((value, name) => {
        if (value !== '' && !['sesskey', 'submitbutton'].includes(name) && !name.startsWith('_qf__')) {
            url.searchParams.set(name, value);
        }
    });

    return url;
};

export const init = (id) => {
    const root = document.getElementById(id);
    const region = root.querySelector('[data-region="tab-content"]');
    const param = root.dataset.param;
    const loading = root.querySelector('[data-region="tab-loading"]');
    let current = new URL(root.dataset.url);
    let requests = 0;

    /**
     * Mark the tab of the url as the open one.
     *
     * @param {URL} url
     */
    const activate = (url) => {
        const links = [...root.querySelectorAll('[data-region="tabs"] .nav-link')];
        const getTab = (link) => new URL(link.href).searchParams.get(param);
        const active = links.find((link) => getTab(link) === url.searchParams.get(param)) || links[0];

        links.forEach((link) => {
            link.classList.toggle('active', link === active);

            if (link === active) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });

        // Another form of the page, such as the period of the report, keeps the open tab.
        document.querySelectorAll('form input[type="hidden"][name="' + param + '"]').forEach((input) => {
            input.value = getTab(active) || '';
        });
    };

    /**
     * Show or hide the loading icon over the old content.
     *
     * @param {boolean} isloading
     */
    const setLoading = (isloading) => {
        region.setAttribute('aria-busy', isloading ? 'true' : 'false');
        region.classList.toggle('opacity-25', isloading);
        loading.classList.toggle('d-none', !isloading);
    };

    /**
     * Open a url in the tabs.
     *
     * @param {URL} url
     * @param {boolean} addhistory
     */
    const open = async(url, addhistory) => {
        const pending = new Pending('enrol_wallet/tabs');
        const request = ++requests;

        activate(url);
        setLoading(true);

        try {
            const {html, js} = await getContent(root.dataset, url);

            // Only the last tab that was clicked is shown.
            if (request === requests) {
                current = url;

                // Before the scripts of the tab, they could use the address.
                if (addhistory) {
                    window.history.pushState({url: url.href}, '', url);
                }

                await Templates.replaceNodeContents(region, html, js);
                setLoading(false);

                if (url.hash) {
                    document.getElementById(url.hash.substring(1))?.scrollIntoView();
                }
            }
        } catch (e) {
            // The page shows what is wrong, for example that the session has ended.
            window.location.assign(url);
        }

        pending.resolve();
    };

    window.history.replaceState({url: current.href}, '');

    window.addEventListener('popstate', (e) => {
        const url = new URL(e.state?.url || window.location.href);

        // An anchor in the same tab is not another tab.
        if (withoutHash(url) !== withoutHash(current)) {
            open(url, false);
        }
    });

    document.addEventListener('click', (e) => {
        const link = e.target.closest(
            '#' + id + ' [data-region="tabs"] a.nav-link, #' + id
                + ' [data-region="tab-links"] a[href], a[data-tablink="' + id + '"]'
        );

        if (!link || e.ctrlKey || e.metaKey || e.shiftKey) {
            return;
        }

        const url = new URL(link.href);

        if (url.origin + url.pathname !== current.origin + current.pathname) {
            return;
        }

        // The browser scrolls to an anchor of the open tab.
        if (url.hash && withoutHash(url) === withoutHash(current)) {
            return;
        }

        e.preventDefault();
        open(url, true);
    });

    region.addEventListener('submit', (e) => {
        if (e.target.closest('[data-region="tab-form"]')) {
            e.preventDefault();
            open(getFormUrl(e.target), true);
        }
    });
};
