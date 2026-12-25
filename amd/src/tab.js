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
 * The button on the edge of the page while an option is on: its menu, its place, and when it steps aside.
 *
 * Everything a drag does has an item in the menu. The place is kept in the account, by core's own service.
 *
 * @module     local_displayoptions/tab
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import Notification from 'core/notification';
import {getString} from 'core/str';
import {setUserPreference} from 'core_user/repository';
import {Dropdown} from 'bootstrap';
import {ask, getOptions, reload, show} from 'local_displayoptions/page';

const SELECTORS = {
    TAB: '[data-region="local_displayoptions-tab"]',
    DROPDOWN: '[data-region="local_displayoptions-tab-dropdown"]',
    BUTTON: '[data-bs-toggle="dropdown"]',
    MENU: '[data-region="local_displayoptions-tab-menu"]',
    COUNT: '[data-region="local_displayoptions-tab-count"]',
    PROFILE: '#user-menu-toggle',
    NAVBAR: '.navbar.fixed-top',
};

/** @type {string} The preference, as in classes/local/tab.php. */
const PREFERENCE = 'local_displayoptions_tab';

/** @type {string} The channel between the open pages of this browser: what one keeps, the others show. */
const CHANNEL = 'local_displayoptions_tab';

/**
 * @type {Object} How near the ends of the window the button is drawn, in rem, whatever its height says: as in
 *     styles.css. In a short window the limits of the height are out of reach.
 */
const ENDS = {top: 8, bottom: 11};

/** @type {number} How far one press of "Move up" or "Move down" goes, in hundredths of the window. */
const STEP = 8;

/** @type {number} How far a pointer moves before a press is a drag, in pixels. */
const DRAG_AFTER = 6;

/** @type {number} What is left between the menu and the edge of the window, in pixels. */
const MENU_MARGIN = 8;

/** @type {number} How long after a drag its click comes, at most, in milliseconds. */
const CLICK_WITHIN = 300;

let options;
let panel;
let tab;
let button;

/** @type {Object} Where it is: side, height, ishidden and isknown, and the limits highest and lowest. */
let place;

/** @type {Object} The account's options, as far as this page knows them. */
let choice;

/** @type {boolean} Whether "Change the options" opened the panel, which then gives the focus back here. */
let hasOpenedPanel = false;

/** @type {{id: number, y: number, x: number, isDrag: boolean}|null} The press that may become a drag. */
let press = null;

/** @type {Promise} The last save, so that they reach the server in order. */
let saved = Promise.resolve();

/** @type {BroadcastChannel|null} */
let channel = null;

/**
 * How many options are on, counted as the page in Preferences counts them.
 *
 * @returns {number}
 */
const count = () => new Set(Object.keys(options.defaults)
    .filter((id) => (choice[id] ?? options.defaults[id]) !== options.defaults[id])
    .map((id) => options.optionof[id])).size;

/**
 * Keep the place in the account, and tell the other pages that are open.
 */
const save = () => {
    const value = place.side + '-' + place.height + (place.ishidden ? '-hidden' : '');
    saved = saved.then(() => setUserPreference(PREFERENCE, value)).catch(Notification.exception);
    channel?.postMessage({account: options.account, place});
};

/**
 * The limits of the height in this window, in hundredths of it.
 *
 * @returns {{highest: number, lowest: number}}
 */
const limits = () => {
    const rem = parseFloat(getComputedStyle(document.documentElement).fontSize) / window.innerHeight * 100;
    const highest = Math.max(place.highest, Math.ceil(ENDS.top * rem));
    return {highest, lowest: Math.max(highest, Math.min(place.lowest, Math.floor(100 - ENDS.bottom * rem)))};
};

/**
 * Put the button where it belongs, or out of the page.
 */
const draw = () => {
    tab.dataset.side = place.side;
    // The menu opens towards the page.
    const dropdown = tab.querySelector(SELECTORS.DROPDOWN);
    dropdown.classList.toggle('dropstart', place.side === 'end');
    dropdown.classList.toggle('dropend', place.side === 'start');
    tab.style.setProperty('--local-displayoptions-tab-height', place.height + '%');
    tab.hidden = !place.isknown || place.ishidden || !panel.hidden || !count();
    const {highest, lowest} = limits();
    // Not Bootstrap's "disabled": its arrow keys lose their way from an item that becomes so while it has the focus.
    tab.querySelector('[data-action="up"]').setAttribute('aria-disabled', place.height <= highest);
    tab.querySelector('[data-action="down"]').setAttribute('aria-disabled', place.height >= lowest);
};

/**
 * Name the button after how many options are on.
 */
const name = async() => {
    const n = count();
    if (!n) {
        return;
    }
    const component = 'local_displayoptions';
    const [label, heading] = await Promise.all(n === 1
        ? [getString('tablabelone', component), getString('optionsonone', component)]
        : [getString('tablabel', component, n), getString('optionson', component, n)]);
    if (n !== count()) {
        // Changed again while the words came: a later call has the right ones.
        return;
    }
    button.setAttribute('aria-label', label);
    button.title = label;
    tab.querySelector(SELECTORS.MENU).setAttribute('aria-label', label);
    tab.querySelector(SELECTORS.COUNT).textContent = heading;
};

/**
 * Move it, inside the limits, and keep that.
 *
 * @param {string} side 'start' or 'end'
 * @param {number} height in hundredths of the window
 */
const move = (side, height) => {
    const {highest, lowest} = limits();
    const to = Math.min(lowest, Math.max(highest, Math.round(height)));
    if (side !== place.side || to !== place.height) {
        place = {...place, side, height: to};
        draw();
        save();
    }
};

/**
 * Where it is drawn, which in a short window is not where its height says.
 *
 * @returns {number} in hundredths of the window
 */
const height = () => tab.getBoundingClientRect().top / window.innerHeight * 100;

/**
 * Whether the button that opens a person's own menu is on the screen: without it, the way to Preferences, where a hidden
 * tab comes back, is not in sight.
 *
 * @returns {boolean}
 */
const isProfileInSight = () => {
    const rect = document.querySelector(SELECTORS.PROFILE)?.getBoundingClientRect();
    return !!rect && rect.width > 0 && rect.left >= 0 && rect.right <= document.documentElement.clientWidth;
};

/**
 * Hide it, and say where it comes back.
 */
const hide = () => {
    place.ishidden = true;
    draw();
    save();
    const notice = show('hidden');
    notice?.focus();
    notice?.querySelector('[data-action="show"]').addEventListener('click', () => {
        place.ishidden = false;
        draw();
        save();
        notice.remove();
        if (!tab.hidden) {
            button.focus();
        }
    });
};

/**
 * Turn everything off. The page loads again, because a colour is in all of it.
 */
const turnAllOff = async() => {
    await ask('turn_all_off');
    reload();
};

/**
 * What each item of the menu does. "Change the options" is a link to the panel, which its own script opens.
 */
const ACTIONS = {
    change: () => {
        hasOpenedPanel = true;
    },
    turnalloff: () => turnAllOff().catch(Notification.exception),
    otherside: () => move(place.side === 'end' ? 'start' : 'end', place.height),
    up: () => move(place.side, height() - STEP),
    down: () => move(place.side, height() + STEP),
    hide,
};

/**
 * How far from the top of the window the page begins to be seen, under a navbar that stays.
 *
 * @returns {number} in pixels
 */
const roomFrom = () => Math.max(0, document.querySelector(SELECTORS.NAVBAR)?.getBoundingClientRect().bottom || 0);

/**
 * The menu: the items about the place leave it open, to be pressed again.
 */
const initMenu = () => {
    const menu = tab.querySelector(SELECTORS.MENU);
    // Bootstrap takes this one when the button is pressed. The navbar is over the menu, so the menu stays under it.
    const dropdown = new Dropdown(button, {popperConfig: (config) => ({
        ...config,
        modifiers: [...config.modifiers, {
            name: 'preventOverflow',
            options: {padding: {top: roomFrom() + MENU_MARGIN, bottom: MENU_MARGIN}},
        }],
    })});
    const markMore = () => {
        const last = [...menu.querySelectorAll('[role="menuitem"]')].pop();
        const isUnder = last.getBoundingClientRect().bottom > menu.getBoundingClientRect().bottom;
        menu.classList.toggle('has-more', isUnder);
    };
    menu.addEventListener('scroll', markMore);
    button.addEventListener('shown.bs.dropdown', markMore);
    button.addEventListener('show.bs.dropdown', () => {
        const room = window.innerHeight - roomFrom() - 2 * MENU_MARGIN;
        tab.style.setProperty('--local-displayoptions-tab-room', room + 'px');
        const item = tab.querySelector('[data-action="hide"]');
        item.hidden = !isProfileInSight();
        // Core's arrow keys go to every item that says it is one.
        item.setAttribute('role', item.hidden ? 'none' : 'menuitem');
    });
    menu.addEventListener('click', (e) => {
        const item = e.target.closest('[data-action]');
        if (!item) {
            return;
        }
        const action = item.dataset.action;
        if (action !== 'change') {
            e.preventDefault();
        }
        dropdown.hide();
        ACTIONS[action]();
        if (['up', 'down', 'otherside'].includes(action)) {
            // Opened anew, because the side it opens on is decided then.
            dropdown.show();
            item.focus();
        }
    });
};

/**
 * Dragging it, to either side and any height.
 */
const initDrag = () => {
    const end = () => {
        press = null;
        tab.classList.remove('is-dragged');
        tab.style.removeProperty('transform');
    };
    button.addEventListener('pointerdown', (e) => {
        // The first finger; another one on the button changes nothing.
        if (e.button === 0 && !press) {
            press = {id: e.pointerId, x: e.clientX, y: e.clientY, isDrag: false};
            // A quick finger leaves so narrow a button before the first move is seen.
            button.setPointerCapture(e.pointerId);
        }
    });
    button.addEventListener('pointermove', (e) => {
        if (press?.id !== e.pointerId) {
            return;
        }
        const [x, y] = [e.clientX - press.x, e.clientY - press.y];
        if (!press.isDrag && Math.hypot(x, y) > DRAG_AFTER) {
            press.isDrag = true;
            Dropdown.getInstance(button)?.hide();
            tab.classList.add('is-dragged');
        }
        if (press.isDrag) {
            tab.style.transform = 'translate(' + x + 'px, ' + y + 'px)';
        }
    });
    button.addEventListener('pointerup', (e) => {
        if (press?.id !== e.pointerId) {
            return;
        }
        if (!press.isDrag) {
            press = null;
            return;
        }
        const to = height();
        const isRight = e.clientX > window.innerWidth / 2;
        const isRtl = document.documentElement.dir === 'rtl';
        end();
        move(isRight === isRtl ? 'start' : 'end', to);
        // The click that follows is of the drag, and opens no menu. Bootstrap hears clicks on the document, before the
        // button does.
        const stop = (click) => {
            if (tab.contains(click.target)) {
                click.preventDefault();
                click.stopImmediatePropagation();
            }
        };
        window.addEventListener('click', stop, {capture: true, once: true});
        setTimeout(() => window.removeEventListener('click', stop, {capture: true}), CLICK_WITHIN);
    });
    button.addEventListener('pointercancel', end);
};

/**
 * Step aside when it is over what has the focus.
 */
const initAside = () => {
    document.addEventListener('focusin', (e) => {
        if (tab.hidden || tab.contains(e.target)) {
            tab.classList.remove('is-aside');
            return;
        }
        tab.classList.remove('is-aside');
        const [mine, theirs] = [button.getBoundingClientRect(), e.target.getBoundingClientRect()];
        tab.classList.toggle('is-aside', theirs.right > mine.left && theirs.left < mine.right
            && theirs.bottom > mine.top && theirs.top < mine.bottom);
    });
};

/**
 * Follow the panel: the button is not there while it is open, and comes back with what is on by then.
 */
const initPanel = () => {
    const opened = () => {
        if (!place.isknown) {
            // The first time this account opens it: from now on what is on is a choice.
            place.isknown = true;
            save();
        }
    };
    document.addEventListener(options.opened, opened);
    if (!panel.hidden) {
        opened();
    }
    document.addEventListener(options.changed, (e) => {
        choice = {...choice, [e.detail.feature]: e.detail.value};
        name().catch(Notification.exception);
        draw();
    });
    // A click elsewhere closes the panel too, and the focus stays where the person clicked.
    let isClickElsewhere = false;
    window.addEventListener('click', (e) => {
        isClickElsewhere = !panel.contains(e.target);
        setTimeout(() => {
            isClickElsewhere = false;
        });
    }, {capture: true});
    new MutationObserver(() => {
        draw();
        const active = document.activeElement;
        const isLost = !active || active === document.body || active.matches(SELECTORS.PROFILE);
        if (panel.hidden && hasOpenedPanel && isLost && !isClickElsewhere) {
            // The link that opened it is in a closed menu, so the panel could not give the focus back to it.
            button.focus();
        }
        hasOpenedPanel = hasOpenedPanel && !panel.hidden;
    }).observe(panel, {attributes: true, attributeFilter: ['hidden']});
};

/**
 * Follow the other pages of this browser: hidden in one, it is hidden in all, and the next move here starts from there.
 */
const initChannel = () => {
    if (!('BroadcastChannel' in window)) {
        return;
    }
    channel = new BroadcastChannel(CHANNEL);
    channel.addEventListener('message', (e) => {
        if (e.data?.account === options.account) {
            place = {...place, ...e.data.place};
            draw();
        }
    });
};

/**
 * Initialise.
 */
export const init = () => {
    options = getOptions();
    tab = document.querySelector(SELECTORS.TAB);
    if (!tab) {
        return;
    }
    if (!options) {
        // A page inside another: the panel works in the outer one only, and so does this.
        tab.hidden = true;
        return;
    }
    panel = document.getElementById(options.panel);
    button = tab.querySelector(SELECTORS.BUTTON);
    choice = options.choice;
    place = options.tab;
    initMenu();
    initDrag();
    initAside();
    initPanel();
    initChannel();
    window.addEventListener('resize', draw);
    draw();
};
