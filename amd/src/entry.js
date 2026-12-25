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
 * The page's link to the options, for somebody without a user menu: hides the engine's floating button while the link is
 * in sight, and gives the link the focus when the panel closes after a reload.
 *
 * The server knows that a link was drawn, not that it can be seen: a theme may hide the navbar, at once or later. The panel
 * returns the focus to what opened it. After a reload made from it (a ready-made colour, a profile, "Reset all") nothing on
 * the page did, and the engine's last resort is its floating button.
 *
 * @module     local_displayoptions/entry
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @type {string} The class of the mark that the styles read: the page has a link in sight. */
const IN_SIGHT = 'local_displayoptions-has-entry';

/**
 * Initialise.
 *
 * @param {string} id of the panel
 * @param {string} opened the event the panel sends when it opens
 */
export const init = (id, opened) => {
    const panel = document.getElementById(id);
    const mark = document.querySelector('.' + IN_SIGHT);
    if (!panel || !mark) {
        return;
    }
    const links = [...document.querySelectorAll('a[href="#' + id + '"]')];
    const findLink = () => links.find((link) => link.getClientRects().length);
    const observer = new ResizeObserver(() => mark.classList.toggle(IN_SIGHT, !!findLink()));
    // The body stands for a page where no link was drawn after all.
    [...links, document.body].forEach((element) => observer.observe(element));

    let isReopened = !panel.hidden;
    let hasActed = false;
    let isLeft = false;
    // Whoever closes the panel with a press on the page goes on from there. A screen reader may send the click alone.
    ['pointerdown', 'click'].forEach((type) => document.addEventListener(type, (e) => {
        hasActed = true;
        isLeft = !panel.contains(e.target);
    }, true));
    document.addEventListener('keydown', () => {
        hasActed = true;
        isLeft = false;
    }, true);
    document.addEventListener(opened, () => {
        isReopened = !hasActed;
    });
    new MutationObserver(() => {
        if (!panel.hidden) {
            return;
        }
        const active = document.activeElement;
        // The browser takes the focus out of what is hidden only when it draws the page again.
        const isLost = !active || active === document.body || panel.contains(active);
        if (isReopened && isLost && !isLeft) {
            findLink()?.focus();
        }
        isReopened = false;
    }).observe(panel, {attributes: true, attributeFilter: ['hidden']});
};
