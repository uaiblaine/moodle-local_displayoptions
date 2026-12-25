// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * What the scripts of this plugin share on a page: what the server told them, its services and its notices.
 *
 * @module     local_displayoptions/page
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {call} from 'core/ajax';
import Pending from 'core/pending';

const ROOT = 'local_displayoptions-device';

/**
 * @type {string[]} Where a notice goes, the first that the page has. Core's own place is beside the form on a login page,
 *     in the same row, and above the whole screen in auth_loginsteps.
 */
const PLACES = [
    '.auth-loginsteps-shell__body',
    '.pagelayout-login [role="main"]',
    '#user-notifications',
    '[role="main"]',
];

/**
 * What the server told the scripts.
 *
 * @returns {Object|null} null on a page inside another, and on one without the panel.
 */
export const getOptions = () => {
    const root = document.getElementById(ROOT);
    const options = root && window === window.top ? JSON.parse(root.dataset.options) : null;
    return options && document.getElementById(options.panel) ? options : null;
};

/**
 * Call a web service of this plugin.
 *
 * @param {string} name
 * @returns {Promise<Object>}
 */
export const ask = async(name) => {
    const pending = new Pending('local_displayoptions/page:' + name);
    try {
        return await call([{methodname: 'local_displayoptions_' + name, args: {}}])[0];
    } finally {
        pending.resolve();
    }
};

/**
 * Load the page again.
 *
 * @returns {Pending} never resolved: until the page is gone, whoever waits for it sees that something is under way
 */
export const reload = () => {
    const pending = new Pending('local_displayoptions/page:reload');
    window.location.reload();
    return pending;
};

/**
 * Put a notice at the top of the page's content.
 *
 * @param {string} name
 * @param {HTMLElement|null} instead the notice it takes the place of
 * @returns {HTMLElement|null}
 */
export const show = (name, instead = null) => {
    const template = document.getElementById(ROOT).querySelector('template[data-notice="' + name + '"]');
    const place = PLACES.map((selector) => document.querySelector(selector)).find((element) => element);
    if (!template || !place) {
        return null;
    }
    const notice = template.content.firstElementChild.cloneNode(true);
    if (instead) {
        instead.replaceWith(notice);
        // The button that had the focus is gone.
        notice.focus();
    } else {
        place.prepend(notice);
    }
    return notice;
};
