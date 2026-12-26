# Claude instructions for `local_displayoptions`

Fleet-wide standards live in `~/dev/CLAUDE.md`; this file keeps only what is true for this plugin.

Plugin context: a Moodle **local** plugin ("Display options"), private and in development, the companion of the
plugin that draws and stores the accessibility options ("the engine": the one dependency in `version.php`). It gives
those options a place in Moodle's own pages and decides how long a device keeps them. Moodle **5.3** only
(`$plugin->supported = [503, 503]`), one job in `.github/workflows/ci.yml`. The approved plan is
`docs/designs/accessibility-options/stage-2.md` in `moodle-dev`, and `stage-3.md` for the question; this repository is
built part by part from them.

## Agent orchestration budget (fleet rule, repeated here on purpose)

Section 6 of `~/dev/CLAUDE.md` (`moodle-dev/CLAUDE.fleet.md`) is the authority and says why.
This short copy reaches sessions that do not load that file: cloud sessions and checkouts
outside `~/dev`. Every subagent gets the model and effort of its role from its agent
definition, and none runs on the session model.

| Role | model | effort | agent |
|---|---|---|---|
| Mechanical sweeps, greps, renames, counts, log reading | `haiku` | `medium` | `fleet-sweeper` |
| Checklists against evidence (handoff counts, spec lines against a sweep log, lang lockstep) | `haiku` | `high` | `fleet-checker` |
| Readers, measurers, graders | `sonnet` | `medium` | `fleet-reader` |
| Refuters and verifiers of a blocking finding | `sonnet` | `high` | `fleet-verifier` |
| Well-scoped implementation (established cause, settled design, written recipe) | `sonnet` | `medium` | `fleet-fixer` |
| Non-trivial implementation (open design, several files, long tasks) | `opus` | `medium`, `high` for tier 3 | `fleet-implementer` |
| Consolidators, critics, estimators, ADR and documentation drafters | `opus` | `medium` | `fleet-synthesist` |

- Launch the `Agent` tool with `subagent_type: "fleet-*"`; the definition carries the role's
  model and effort (`mdl claude-setup` installs them). Where they are not installed, pass
  `model` and `effort`. Aliases only; never `fable`; raise an implementer to `high` for a tier-3
  change (SQL, upgrade steps, privacy, web services, authentication, capabilities, file serving),
  to `xhigh` only for a long-horizon task whose prompt says why; never `xhigh`/`max` on Sonnet or
  Haiku.
- No long command inside a subagent: `mdl ci --matrix`, `mdl mutate` and Behat run from the
  main session in a background Bash command; a subagent runs the fast gate its prompt names and
  reports the command with its counts.
- Workflows only on the user's opt-in, every `agent()` with `agentType: 'fleet-*'`, under 10
  agents. Advisor off by default.
- Check once, in proportion: the tests of what you changed once, the tier's gate once on the
  final head, no benchmark or re-run of a passing test unless asked. Checks a rule requires
  (refusal tests, mutation sweep) stay, and a tier-3 change or a bug that is hard to reproduce
  gets as much checking as it needs.
- Do what was asked; list other work worth doing at the end and leave it alone. The same defect
  at a sibling is part of the fix.
- Think independently: another agent's finding or objection is a claim to check against the
  source, not an order, and only the owner authorises a commit, a push or a merge.

## Commands

```sh
mdl ci moodle-local_displayoptions --only phpcs,phpdoc     # quick static gate
mdl ci moodle-local_displayoptions --matrix                # tier 3 gate
```

## Rules

- **Only `classes/local/engine.php` names the engine**, and neither does this file: a change of the engine is then
  repaired in one class. `tests/every_entry_script_test.php` reads the whole tree. The one exception is the class of its
  floating button in `styles.css`.
- **A page has one entry** (`classes/local/entries.php`): the first place that may have it takes it, and gets the same answer
  when a theme prints it twice.
- **The floating button is hidden only while a link is in sight, and the browser decides that** (`amd/src/entry.js`). The
  server knows that a link was drawn, not that it can be seen: a theme's focus mode hides the navbar by CSS, and a guest
  had neither the link nor the button.
- **The mark that hides it comes before the engine's HTML** (priority 200 on `before_footer_html_generation`), because the
  style reads what comes after it.
- **On the screens of auth_loginsteps the engine's own callbacks run with another layout lent to the page**
  (`engine::draw()`), so nothing of the engine is copied. When the engine lets a page ask for its panel, a contract test
  fails: `login_screens` and `engine::draw()` are deleted that day.
- **A call added to the adapter is added to its `CONTRACT` and to `tests/local/engine_contract_test.php`**; a test
  compares the three. At run time a missing member means "no engine", never an error page.
- **One tile of the engine's panel is one option.** Spacing is three features on one tile with one lock.
- **"On" means different from the site's default.** The engine's panel lights a tile that differs from the feature's
  built-in default instead, so the two disagree where an administrator changed a default.
- **Every page asks for a login and then for one of the two rules of `access`**, held by the same test. The
  entry in Preferences asks the same rule as its page. No page takes a user id.
- **A "Log in as" confined to a course is refused, one of the whole site is not**: core's preference pages do that
  through `has_capability()` at the system context. `moodle/user:editownprofile` itself is not asked for, because this
  page is to be the only way back to a hidden tab.
- **Nothing is drawn for a part that is not built**: no placeholder, no disabled control.
- **The server stores two things about a person**: the preferences `local_displayoptions_tab` and
  `local_displayoptions_asked`. `tests/privacy/provider_test.php` fails on another preference, a table or a file; the
  change that adds one describes it, exports it and deletes it.
- **The question records no answer** (`classes/local/question.php`): its preference is written before the page is drawn, with
  one value, so skipping, continuing with nothing and closing the page are the same in the database. No event, no log, no
  count. "Delete everything" leaves it on purpose, and the page in Preferences says so.
- **The page of the question acts only in the session that was asked**: the way on is in `$SESSION`, put there by the hook of
  auth_loginsteps and never read from the request. It is drawn again in that session, because a colour or a profile chosen in
  the panel loads the page again.
- **The boxes and their values are in `engine::BOXES`**. A box is written when the person changed it *and* its option is still
  what the page said: what was chosen meanwhile in the panel stays.
- **That page completes the login itself** (`device::on_page()` before it decides): what was chosen on the form of the
  registration enters the account on the first page after the login, and core's header is too late for the decision.
- **The notice on the first page is noted by its script, a moment after it is on the screen** (`askOnce()` in
  `amd/src/device.js`), and the page of the question by the server, before it is drawn. The page arrives whole and is drawn
  again when it is loaded again; the notice is not. On an account's first visit the engine's script may save what the device
  asks for and reload the page at once: noted by then, the notice would be lost to the people it is for.
- **`question::is_due_on()` is the one rule for the notice**, and `has_found_the_options()` the one rule for "this person does not
  need to be told", for the page too.
- **"New accounts" needs the day** (`questionsince`), which only the settings page writes. Without it nobody is new: a wrong day
  would ask everybody.
- **That preference also says "this person chose something"**: it is written when the account first opens the panel, or when
  a login copies what a visitor changed in it. Without it the button is never shown.
- **Items of a menu are links.** Core's keyboard handling (`theme_boost/aria`) reads `.text`, which a button does not have,
  and its error stops every other key.
- **A class of Bootstrap's `drop*` never goes on an element this plugin positions**: the theme's sheet comes after a plugin's,
  and those classes set `position: relative`.
- **Bootstrap hears clicks on the document, in the capture phase**: a click is stopped on the window, or not at all.
- **How long a device keeps something is decided in `classes/local/device.php`**, and repeated in `amd/src/device.js` for
  the moments between two pages. A rule changed in one is changed in the other. The three cookies are input.
- **The login only marks the session; the first page after it does the work.** A login that ends in a request from
  another site (SAML) arrives without our `SameSite=Lax` cookies, and `tool_mfa` opens the session on the password.
- **Only what `changed` lists enters an account.** The rest of the engine's cookie may be somebody else's kept options.
- **A page claims only what its own panel changed.** Its state is old as soon as another tab logs somebody in or out:
  `device.js` once compared the cookie with what the page had seen, and a tab left open put one person's kept options
  into the next person's account. Now a claim needs the panel's event, or a click in the panel at most ten seconds
  before the page is left, and compares with the cookie at that click. `document.hasFocus()` is no use there: it is
  already false in `pagehide`.
- **Only the answer "Keep" creates a kept copy, and for an account the server writes it** (`keep_on_device`), from what
  the account has. A page left open that refreshed the copy undid a "Stop keeping" made in another tab.
- **What the engine adopts from the device is recognised by its values** (`engine::ADOPTS`), on the server: its script
  saves and reloads before ours has started.
- **An answer belongs to whoever gave it.** A visitor's "Keep" is not an account's, and a login starts a new visit.
- **The hook that copies runs before the engine's own** (priority 200): its script adopts the device's settings for an
  account that never had an option, and would lay them over the copy.
- **Core writes its Light and Dark cookie on every page of a logged-in person, for a year, from what the page shows**, an
  engine's colour included (`theme/boost/amd/src/colourmode.js`). That is why the logout removes it while one is on.
- **"Log in as" of any kind has no device** (`access::is_own_device()`); the page's account part follows core's rule.

- **Core's `#user-notifications` is beside the form on a login page**, in the same flex row: a notice there is a column of
  one word a line. `amd/src/page.js` lists the places in order.
- **The link in the navbar does not grow with the text on a phone**: at 200 % it pushed "Log in" out of the screen.
- **Boost styles a link of the navbar by `#usernavigation`**: a rule of ours for its size needs that id too.

## Testing notes

- `preferences.php` is `require()`d by `tests/preferences_page_test.php`; a redirect there is the error
  `redirecterrordetected`, so the notice is added before `redirect()` and read with `\core\notification::fetch()`.
- `tests/question_test.php` draws the page on a stand-in for the frame of auth_loginsteps where that plugin is not installed
  (`tests/fixtures/core_page_shell.php`, `tests/fixtures/loginsteps/`). `tests/behat/question.feature` needs the real one and
  skips without it: the repository is private, so only a run on our own machines has it (`.mdl-ci.yml`).
- PHPUnit sends no headers and runs no script: the panel opening from the link is checked in a browser.
- `tests/classes/browser.php` stands in for the cookie class (`\core\di`): it keeps what the plugin sets, and `close()`
  drops what ends with the browser. A test enters by `page()`, `complete_user_login()` and `require_logout()`.
- The hooks of auth_loginsteps and theme_dimensions are the real ones where those plugins are installed, and
  `tests/fixtures/` elsewhere, CI included: run the suite on a site with both when a contract changes.
- Moodle 5.3 sends a visitor from the site's home page to the login page: a scenario about a public page visits
  `/course/index.php`.
- A test of the script that logs in with `fetch()` loses the notice: the redirect it follows is the first page.
