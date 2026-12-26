moodle-local_displayoptions
===========================

The accessibility options of a person, in Moodle's own pages: a way in before and after the login, one place under
Preferences, and a rule for what the device keeps.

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


The ways in
-----------

For somebody who is not logged in, "Accessibility" is a link in the page itself:

- **On Moodle's login pages** (login, forgotten password, sign-up), at the top, before the form in the reading order.
- **On the screens of `auth_loginsteps`**, where that plugin is installed, in the band at the top.
- **On the pages that can be seen without logging in**, in the navbar, beside "Log in". On a phone it is the icon alone.

**The engine's floating button is hidden while one of these links is in sight**, and only then. It stays in a quiz in a secure
window, and comes back where a theme hides its navbar, because it is then the only way in.

For somebody who is logged in, the way in is the engine's own entry in the user menu. In the theme `theme_dimensions`, that
entry is in the "Display" group of the profile menu, with how many options are on.

The engine does nothing on the screens of `auth_loginsteps`, because their page layout is the one activities are framed in.
This plugin has it draw its panel there, until the engine has a way for a page to ask for it.


The button on the edge of the page
----------------------------------

- **It is there only while an option is on**, for a logged-in person who has opened the panel, or who changed something in
  it before logging in. Options the engine turned on by itself, because the device asks for less motion or more contrast,
  draw no button before that.
- It is a narrow tab of 28 by 48 pixels at the edge, away from the corners where Moodle and the themes keep their own
  buttons. It steps aside when it is over what has the focus, and is not there in print, under a dialog or while the
  panel is open.
- **Its menu does everything dragging does**: "Change the options", "Turn all off", "Move to the other side", "Move up",
  "Move down", "Hide the button". The arrow keys, Home, End and Escape work as in Moodle's own menus.
- **A hidden button comes back** with "Undo", or later from "Accessibility options" in Preferences. "Hide the button" is
  not offered while the user menu is off the screen, which happens on a phone with large text in some themes: the way
  back would not be in sight.
- Its place is kept in the account, and the pages open in the same browser follow it at once.


One question, asked once
-----------------------

A person may be asked, once in the life of the account, how the pages should look. **It is off as installed**, and the
setting "Ask how the pages should look" says who is asked.

**After a registration.** On a site with `auth_loginsteps`, somebody who has just created an account there gets a page of
its own, after the account exists and before the person goes on, so nothing depends on the answer.

| Box | What it sets | Value |
|---|---|---|
| Larger text | Text size | 130 % |
| High contrast | Colours | High contrast: light text on black |
| Clearer letters | Font | Atkinson Hyperlegible |
| Less movement | Motion | Stopped |

- A box is there only while the person may change its option on this site, and while it is not everybody's default. With no
  box left there is no question.
- "Continue" changes only the boxes the person changed. An option the device asked for (less motion, more contrast) is drawn
  ticked. "See all the options" opens the engine's panel, and what is chosen there stays.
- "Skip", "Continue" with nothing ticked, and closing the page have the same result. The web server's own log, like that of any
  page, shows that the page was opened and that one of the two buttons was pressed; not which, nor what was ticked.
- Somebody who already chose something in the panel of the registration is not asked.
- The question is asked in the session that created the account. A second factor or a site policy that comes in between leaves
  it out, and so does an account confirmed in another browser.

**On the first page.** Everybody that page does not reach can get a notice: who registers in Moodle's own form, comes from
another login or was added by an administrator, and, if the site wants, who already had an account.

- It is a box at the top of the Dashboard, My courses, the home page, a category or the main page of a course, whichever the
  person opens first. Never in an activity, in a page the app opened or in a "Log in as" session.
- "See the options" opens the engine's panel, and "Dismiss" closes the box. It counts as asked when a button is pressed, or
  after four seconds on the screen. Somebody who leaves the page before that gets it on the next one.
- Whoever was asked after the registration, opened the panel, or has an option or colours of their own, does not get it. Less
  motion or high contrast alone do not count, because the engine takes those two from the device by itself. After "Delete
  everything" nothing is left that says somebody had found the options, and who was never asked is asked once.
- "Accounts created from now on" counts from the moment the value is saved on the settings page. A value written in another way
  (the command line, `config.php`) has no such moment, and then nobody is asked on the first page.

Both the page and the notice say that the options are in the profile menu. That is the engine's setting "How users open the
panel", at any value with the user menu.

**Before turning it on**, show this section and the next to whoever answers for personal data in the institution. An
option such as high contrast can suggest a health condition, and some laws treat data that reveals health as sensitive.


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

- Update the page by itself: after a change made in the panel, the count in Preferences and in the profile menu is right on
  the next load.


Requirements
------------

- Moodle 5.3.
- `local_accessibility` 3.0.11 (2026121300) or later. Moodle refuses to install this plugin without it.


Installation
------------

Install the engine first, then this plugin in `/local/displayoptions`. Nothing has to be configured: which options
exist, their defaults and their locks are settings of the engine. As installed, the engine also shows its floating button to
people who are logged in; its setting "How users open the panel", at "User menu only", takes it away.

See http://docs.moodle.org/en/Installing_plugins for details on installing Moodle plugins.


Capabilities and settings
-------------------------

One setting, in "Site administration", "Plugins", "Local plugins", "Display options":

| Setting | Values | As installed |
|---|---|---|
| `local_displayoptions/question`, "Ask how the pages should look" | Off; After a registration; Also on the first page, for accounts created from now on; Also on the first page, for everybody | Off |

No capabilities. The pages need an account: visitors and the guest are refused, and so is a "Log in as" session confined to a
course, as in core's own preference pages. The right to edit one's profile is not needed.


Data stored
-----------

On the server, two user preferences, described and exported through the Privacy API:

| Preference | What it holds | How long |
|---|---|---|
| `local_displayoptions_tab` | Where the button on the edge of the page is, and whether the person hid it | From the first time they open the panel, or tick a box of the question, until "Delete everything" |
| `local_displayoptions_asked` | That the question was shown, after the registration or on the first page. One value for everybody: not whether they answered, nor what, nor when | From when the question is shown until the account is deleted. "Delete everything" leaves it, or the question would come back |

There is no table and no file, and no log or report of the answers.
Four ways of Moodle's own show a person's preferences, the engine's included, to somebody else: a course backup with user
data that is not anonymous, "Log in as", the web service for whoever may configure the site, and the file of a data request
for whoever may download everybody's. The options are user preferences of the engine, which
describes and exports them itself. During a session, the server remembers which
options a login copied, for "Undo". Besides the setting above, the plugin keeps a secret created when it is installed, and
the moment from which accounts count as new.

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
