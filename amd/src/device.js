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
 * What this browser keeps of the options, for the moments between two pages: gives a visitor's cookie its time, notes
 * what was changed in this visit, and asks once whether to keep it.
 *
 * The rules are those of classes/local/device.php, which applies them again on the next page. A page claims a change
 * only when the panel said so in that page, or when it follows a click in its own panel: another tab may have logged
 * somebody in and out since, and what is in the cookies then is theirs. For an account the server writes the cookies,
 * from what the account has.
 *
 * @module     local_displayoptions/device
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import Notification from 'core/notification';
import Pending from 'core/pending';
import {setUserPreference} from 'core_user/repository';
import {ask, getOptions, reload, show} from 'local_displayoptions/page';

/** @type {string} The cookie's value when a visitor asks to keep the options; the next page adds what they are. */
const VISITOR = 'visitor';

/** @type {string} sessionStorage: the account and its options on the last page of this tab. */
const LAST = 'local_displayoptions_last';

/** @type {number[]} When to look at the cookie after a change, in milliseconds: the panel saves at once, or after 500. */
const SAVED_AFTER = [100, 800];

/** @type {number} The panel's script opens it again after a reload made from it; the question waits for that. */
const REOPENED_AFTER = 500;

/**
 * @type {number} How long the notice of the first page is there before it counts as seen, in milliseconds. Longer than it
 *     takes the panel's script to save what the device asks for and load the page again, on an account's first visit.
 */
const SEEN_AFTER = 4000;

/**
 * @type {number} How long after a click in the panel the page may be left for it, in seconds. Longer than a save takes,
 *     shorter than it takes to log in, choose and log out in another window.
 */
const SAVES_WITHIN = 10;

let options;
let panel;

/** @type {Object|null} The options of an account, as far as this page knows them. */
let choice;

/** @type {string|null} The mark of this account in the cookie, when it keeps its options here. */
let mark = null;

/** @type {{seconds: number, before: Object|null}|null} The last click in the panel, and a visitor's options at it. */
let click = null;

/** @type {boolean} Whether an account's options changed, here or on the last page of this tab. */
let hasChanged = false;
let hasOpened = false;
let question = null;

/** @type {HTMLElement|null} The notice that asks how the pages should look, once in an account's life. */
let firstPage = null;

/**
 * A cookie's value.
 *
 * @param {string} name
 * @returns {string|null}
 */
const read = (name) => {
    const pair = document.cookie.split('; ').find((p) => p.startsWith(name + '='));
    try {
        return pair ? decodeURIComponent(pair.slice(name.length + 1)) : null;
    } catch (e) {
        return null;
    }
};

/**
 * A cookie's value as an object.
 *
 * @param {string} name
 * @returns {Object|null}
 */
const readObject = (name) => {
    try {
        const value = JSON.parse(read(name));
        return value && typeof value === 'object' && !Array.isArray(value) ? value : null;
    } catch (e) {
        return null;
    }
};

/**
 * Write a cookie.
 *
 * @param {string} name
 * @param {string} value
 * @param {number|null} lifetime in seconds; null for the end of the browser's session
 */
const write = (name, value, lifetime = null) => {
    document.cookie = name + '=' + encodeURIComponent(value) + options.attributes
        + (lifetime === null ? '' : '; Max-Age=' + lifetime);
};

/**
 * What happened since the browser was opened: 'changed' (feature ids), 'panel' (some of it in the panel), 'answer'.
 *
 * @returns {Object}
 */
const visit = () => {
    const value = readObject(options.cookies.visit) || {};
    return {...value, changed: Array.isArray(value.changed) ? value.changed : []};
};

/**
 * Add to what is noted about this visit.
 *
 * @param {Object} more
 */
const note = (more) => write(options.cookies.visit, JSON.stringify({...visit(), ...more}));

/**
 * The value of a feature in a choice, or the site's default. A person's own colours count with their values.
 *
 * @param {Object|null} choice
 * @param {string} feature
 * @returns {string}
 */
const valueOf = (choice, feature) => {
    const value = choice?.[feature] ?? options.defaults[feature];
    return feature === 'colour' && value === 'custom' ? JSON.stringify(['custom', choice.custom]) : value;
};

/**
 * The features in which two choices differ.
 *
 * @param {Object|null} one
 * @param {Object|null} two
 * @returns {string[]}
 */
const differences = (one, two) => Object.keys(options.defaults).filter((id) => valueOf(one, id) !== valueOf(two, id));

/**
 * Whether a visitor keeps options here.
 *
 * @returns {boolean}
 */
const isKeptByVisitor = () => (read(options.cookies.kept) || '').split('-')[0] === VISITOR;

/**
 * Give what is on for a visitor its time: until the browser closes, or longer when this visit answered "Keep".
 */
const limit = () => {
    const now = readObject(options.cookies.options);
    if (!now) {
        return;
    }
    const isKept = visit().answer === 'keep' && isKeptByVisitor() && differences(now, null).length;
    const lifetime = isKept ? options.lifetime : null;
    if (isKept) {
        write(options.cookies.kept, VISITOR, lifetime);
    }
    write(options.cookies.options, JSON.stringify(now), lifetime);
    const mode = read(options.cookies.mode);
    if (mode && (visit().changed.includes('colour') || valueOf(now, 'colour') !== options.defaults.colour)) {
        write(options.cookies.mode, mode, lifetime);
    }
};

/**
 * Note options that a visitor changed in this page, and give them their time.
 *
 * @param {string[]} features
 */
const claim = (features) => {
    if (features.length && readObject(options.cookies.options)) {
        const {changed, panel: inPanel} = visit();
        note({changed: [...new Set([...changed, ...features])], panel: !!inPanel || hasOpened});
        limit();
    }
};

/**
 * A visitor leaves the page. A ready-made colour, a profile and "Reset all" are saved without a word and reload the
 * page with the panel open: what is different since the click is theirs.
 */
const leaveVisitor = () => {
    if (click && !panel.hidden) {
        claim(differences(readObject(options.cookies.options), click.before));
    }
};

/**
 * Core writes its cookie for Light and Dark on every page of an account, for a year, from what the page shows. While
 * that is a colour of the panel, it ends with the browser, or with the copy that is kept here.
 */
const leaveAccount = () => {
    const mode = read(options.cookies.mode);
    if (mode && valueOf(choice, 'colour') !== options.defaults.colour) {
        const isKept = mark !== null && read(options.cookies.kept) === mark;
        write(options.cookies.mode, mode, isKept ? options.lifetime : null);
    }
};

/**
 * Do what was answered.
 *
 * @param {string} answer 'keep' or 'now'
 */
const answerQuestion = async(answer) => {
    if (options.account && answer === 'keep') {
        await ask('keep_on_device');
        mark = read(options.cookies.kept);
    }
    note({answer});
    if (!options.account) {
        if (answer === 'keep' && readObject(options.cookies.options)) {
            write(options.cookies.kept, VISITOR, options.lifetime);
        } else if (answer === 'now' && isKeptByVisitor()) {
            write(options.cookies.kept, '', 0);
        }
        limit();
    }
    show(answer, question);
    question = null;
};

/**
 * Ask whether to keep the options here, once in a visit, after somebody changed them and closed the panel.
 */
const askToKeep = () => {
    const {answer, panel: inPanel} = visit();
    const isDue = options.account ? hasChanged && mark === null : inPanel;
    const now = options.account ? choice : readObject(options.cookies.options);
    if (answer || !isDue || !panel.hidden || question || !differences(now, null).length) {
        return;
    }
    // One question at a time. The panel gave the focus back to what opened it, which may be in the notice that goes.
    question = show('question', firstPage?.contains(document.activeElement) ? firstPage : null);
    firstPage?.remove();
    firstPage = null;
    question?.addEventListener('click', (e) => {
        const chosen = e.target.closest('[data-action]')?.dataset.action;
        if (chosen) {
            answerQuestion(chosen).catch(Notification.exception);
        }
    });
};

/**
 * The panel opened: the question goes, and is asked again when it closes, about what is on by then.
 */
const panelOpened = () => {
    hasOpened = true;
    question?.remove();
    question = null;
};

/**
 * Say that the login copied options into the account, and offer to take them back.
 *
 * @returns {boolean} whether it did
 */
const tellCopy = () => {
    const notice = show('copied');
    notice?.querySelector('[data-action="undo"]').addEventListener('click', () => {
        ask('undo_login_copy').then(reload).catch(Notification.exception);
    });
    return !!notice;
};

/**
 * Ask how the pages should look, on the first page of an account that was never asked, and note that it was.
 *
 * The note is the same whatever is pressed, and it is not written by the server: somebody who left the page at once, or
 * whose page was loaded again by the panel's script, has seen nothing and gets it on the next page.
 */
const askOnce = async() => {
    const notice = options.asked ? show('asked') : null;
    if (!notice) {
        return;
    }
    firstPage = notice;
    const pending = new Pending('local_displayoptions/device:asked');
    notice.querySelector('[data-action="dismiss"]').addEventListener('click', () => notice.remove());
    await new Promise((resolve) => {
        notice.querySelectorAll('.btn').forEach((button) => button.addEventListener('click', resolve));
        setTimeout(resolve, SEEN_AFTER);
    });
    try {
        await setUserPreference(options.asked, 1);
    } catch (e) {
        // Not saved, so the next page asks. That is no reason to interrupt anybody.
    }
    pending.resolve();
};

/**
 * Whether the account's options are not what they were on the last page of this tab. A ready-made colour, a profile
 * and "Reset all" reload the page instead of sending an event.
 *
 * @returns {boolean}
 */
const isChangedSinceLastPage = () => {
    const now = JSON.stringify(choice);
    try {
        const last = JSON.parse(window.sessionStorage.getItem(LAST));
        window.sessionStorage.setItem(LAST, JSON.stringify({account: options.account, choice: now}));
        return !!last && last.account === options.account && last.choice !== now;
    } catch (e) {
        return false;
    }
};

/**
 * Forget what the account's options were on the last page of this tab, so that the next page asks about nothing that was
 * chosen before it.
 */
const startOver = () => {
    try {
        window.sessionStorage.removeItem(LAST);
    } catch (e) {
        // Without the storage the next page has nothing to compare with either.
    }
};

/**
 * Initialise.
 */
export const init = () => {
    options = getOptions();
    if (!options) {
        return;
    }
    choice = options.choice;
    panel = document.getElementById(options.panel);
    if (options.account) {
        mark = options.kept ? read(options.cookies.kept) : null;
        const isTold = tellCopy();
        hasChanged = isChangedSinceLastPage() && !isTold;
        if (options.startsover) {
            startOver();
        }
        askOnce();
    }
    hasOpened = !panel.hidden;
    document.addEventListener(options.opened, panelOpened);
    document.addEventListener(options.changed, (e) => {
        const {feature, value} = e.detail;
        if (options.account) {
            hasChanged = true;
            choice = {...choice, [feature]: value};
        } else {
            SAVED_AFTER.forEach((wait) => {
                const pending = new Pending('local_displayoptions/device:claim');
                setTimeout(() => {
                    claim([feature]);
                    // The panel may have closed in the meantime.
                    askToKeep();
                    pending.resolve();
                }, wait);
            });
        }
    });
    // Before the panel's own listeners, which save.
    panel.addEventListener('click', () => {
        click = {seconds: 0, before: readObject(options.cookies.options)};
    }, true);
    // Counted, not timed: a profile may ask to confirm, and the page stands still while the person reads.
    setInterval(() => {
        if (click && ++click.seconds > SAVES_WITHIN) {
            click = null;
        }
    }, 1000);
    new MutationObserver(() => {
        if (panel.hidden) {
            askToKeep();
        }
    }).observe(panel, {attributes: true, attributeFilter: ['hidden']});
    window.addEventListener('pagehide', options.account ? leaveAccount : leaveVisitor);
    document.addEventListener('visibilitychange', () => {
        // Whatever happens until the next click may be of another tab.
        if (document.hidden) {
            click = null;
        }
    });

    const pending = new Pending('local_displayoptions/device:question');
    setTimeout(() => {
        askToKeep();
        pending.resolve();
    }, REOPENED_AFTER);
};
