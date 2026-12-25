moodle-local_displayoptions
===========================

The accessibility options of a person, in Moodle's own pages: one place under Preferences, and a rule for what the
device keeps.

The options themselves (text size, spacing, colours, a reading guide and others) are drawn, applied and
stored by another plugin,
[`local_accessibility`](https://github.com/adamjenkins/moodle-local_accessibility), "the engine" below. This plugin is
its companion: it gives those options a place in Moodle's own pages, so that nobody needs a button floating over
every page to find them.

**Private and in development.** Nothing here is released, and it is not in the Moodle plugins directory.


What it does today
------------------

- Adds "Accessibility options" to Preferences, under "User account". Each person sees their own; an administrator
  looking at somebody else's preferences does not see the entry for that person.
- The page says how many options are on and which, in the engine's own words. An option is on when its value is not
  the site's default and the administrator has not locked it. The three spacings (lines, letters and words) are one
  option, as they are one tile in the engine's panel.
- "Change the options" opens the engine's panel over the page.
- "Turn all off" clears the options of the account with the engine's own reset, colours the person made included.
- It says what is kept, and where, with "Keep on this device" or "Stop keeping on this device", and "Delete
  everything", which clears the account and this device. Colours a person made and is not using are kept too, and do not
  count as an option that is on.
- When the engine is switched off (`$CFG->local_accessibility_disabled`), has no feature enabled or is a version this
  plugin does not know, the page says in one sentence that no options are available.


What a device keeps
-------------------

The engine keeps the options of somebody who is not logged in in a cookie, for a year. This plugin gives them a time:

- **A choice ends with the browser**, unless the person answers "Keep" to one question, asked once in a visit after they
  changed something and closed the panel. "Keep" means 60 days from the last visit. A browser set to reopen its tabs
  also restores what would have ended with it.
- **At login, the account wins.** When it has options, nothing is written. When it has none, the ones changed on this
  device in this visit are copied into it, on the first page after the login, with a notice and "Undo". Options that
  were already kept on the device belong to whoever kept them, and never enter another account. The settings of the
  device itself that the engine adopts by itself (less motion, more contrast) count as changed in this visit.
- **After the login, a device that was not asked to keep them forgets them**, on the first page.
- **A kept device follows the account that kept it**, on the next page or at logout, also when an option is changed
  somewhere else. A visitor's "Keep" is about the options on the page, for everybody who uses the browser. It is no
  answer for other options, nor for an account that logs in later: that person is asked about theirs.
- **A visit is the browser's session.** Two people who use one open browser as visitors, one after the other, are one
  visit: what the first chose is in use for the second, and enters the second's account at login, with the notice and
  "Undo". Closing the browser, or logging in and out, ends it.
- **Moodle's own cookie for Light and Dark** gets the same time while a colour of the engine is on, because it then holds
  that colour's light or dark. A Light or Dark chosen in Moodle's own control is not touched.

Nothing is copied by the Moodle App's automatic login, by a guest, before a second factor (`tool_mfa`) has passed, or in
a "Log in as" session, for which this plugin neither reads nor changes the device.


What it does not do yet
-----------------------

- Put an entry on the login screens or in a theme's profile menu.
- Show a tab on the page while an option is on.
- Update the page by itself: after a change made in the panel, the count is right on the next load.


Requirements
------------

- Moodle 5.3.
- `local_accessibility` 3.0.11 (2026121300) or later. Moodle refuses to install this plugin without it.


Installation
------------

Install the engine first, then this plugin in `/local/displayoptions`. There is nothing to configure: which options
exist, their defaults and their locks are settings of the engine.

See http://docs.moodle.org/en/Installing_plugins for details on installing Moodle plugins.


Capabilities and settings
-------------------------

None. The page needs an account: visitors and the guest are refused, and so is a "Log in as" session confined to a
course, as in core's own preference pages. The right to edit one's profile is not needed.


Data stored
-----------

On the server, nothing about a person: no table, user preference or file of its own. The options are user preferences of
the engine, which describes and exports them through the Privacy API. During a session, the server remembers which
options a login copied, for "Undo". The plugin keeps one setting, a secret created when it is installed.

In the browser, two cookies, described through the Privacy API:

| Cookie | What it holds | How long |
|---|---|---|
| `local_displayoptions_kept` | That the options are kept, and for whom: `visitor`, or a mark made from the account and the site's secret, which recognises the same account and does not show whose it is. A short digest of the options they agreed to keep: other options in the same browser are not kept by it | 60 days from the last visit, only after "Keep" |
| `local_displayoptions_visit` | Which options were changed in this visit, and the answer to the question | Until the browser closes or the person logs out |

It also sets how long the engine's cookie (`local_accessibility`) and Moodle's (`theme_boost_colourmode`) last. None of
them is needed for the site to work, and each exists only for somebody who uses the options.


Translations
------------

The English strings and the Brazilian Portuguese translation (`lang/pt_br`) are maintained in this repository. The
names of the options are the engine's strings, in the languages it has.


License
-------

This plugin is licensed under the [GNU GPL v3 or later](http://www.gnu.org/copyleft/gpl.html).

Copyright: 2026 Anderson Blaine
