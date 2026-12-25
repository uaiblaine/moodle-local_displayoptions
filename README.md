moodle-local_displayoptions
===========================

One page, under Preferences, for the accessibility options a person has on.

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
- It says what is kept, and where. Colours a person made and is not using are kept too, and do not count as an option
  that is on: until "Delete everything" exists, only the engine's own "Reset all" removes them on their own.
- When the engine is switched off (`$CFG->local_accessibility_disabled`), has no feature enabled or is a version this
  plugin does not know, the page says in one sentence that no options are available.


What it does not do yet
-----------------------

- Put an entry on the login screens or in a theme's profile menu.
- Show a tab on the page while an option is on.
- Keep a visitor's choice on the device, or carry it into the account at login.
- Delete everything that is kept about a person in one step.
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

None: no table, user preference, cookie or file of its own. The options are user preferences of the engine, which
describes and exports them through the Privacy API.


Translations
------------

The English strings and the Brazilian Portuguese translation (`lang/pt_br`) are maintained in this repository. The
names of the options are the engine's strings, in the languages it has.


License
-------

This plugin is licensed under the [GNU GPL v3 or later](http://www.gnu.org/copyleft/gpl.html).

Copyright: 2026 Anderson Blaine
