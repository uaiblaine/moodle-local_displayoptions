# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## Unreleased

### Added

- The adapter to `local_accessibility` (3.0.11 or later), the only class that names it, and the contract test that
  names the member, string, cookie, event or id a new version of it changed.
- "Accessibility options" under Preferences, "User account": how many options are on and which, "Change the options",
  "Turn all off", and what is kept and where.
- What a device keeps: a visitor's choice ends with the browser, or lasts 60 days from the last visit after "Keep",
  asked once in a visit. Moodle's cookie for Light and Dark gets the same time while a colour of the engine is on.
- At login, options chosen on the device in this visit enter an account that has none, with a notice and "Undo"; the
  device forgets them unless the person asked to keep them.
- A button on the edge of the page while an option is on, with a menu that changes the options, turns them off, moves the
  button and hides it. Its place is kept in the account, and a hidden one comes back from Preferences.
- A link to the options for people who are not logged in: on Moodle's login pages, on the screens of `auth_loginsteps`, and
  in the navbar of the pages that can be seen without logging in. The engine's floating button is hidden while one is in
  sight.
- A row in the profile menu of `theme_dimensions`, with how many options are on.
- In Preferences, "Keep on this device", "Stop keeping on this device" and "Delete everything".
- The privacy statement: one user preference, the place of the button, and two cookies in the browser.
