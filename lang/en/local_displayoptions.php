<?php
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
 * Strings for local_displayoptions.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['answeredkeep'] = 'These options are kept on this device for {$a} days from the last visit.';
$string['answerednowaccount'] = 'This device keeps nothing. The options stay in your account.';
$string['answerednowvisitor'] = 'These options end when you close the browser.';
$string['boxclearerletters'] = 'Clearer letters';
$string['boxclearerlettersinfo'] = 'A capital i and a small L look different';
$string['boxhighcontrast'] = 'High contrast';
$string['boxhighcontrastinfo'] = 'Light text on black';
$string['boxlargertext'] = 'Larger text';
$string['boxlargertextinfo'] = 'About a third bigger';
$string['boxlessmovement'] = 'Less movement';
$string['boxlessmovementinfo'] = 'Fewer animations on the page';
$string['changeoptions'] = 'Change the options';
$string['copiedatlogin'] = 'The accessibility options in use here before you logged in are now in your account.';
$string['deleteall'] = 'Delete everything';
$string['deletedall'] = 'Everything that was kept was deleted';
$string['devicekept'] = 'This device keeps a copy too, so that pages look like this before you log in. The copy lasts {$a} days from your last visit.';
$string['devicenotkept'] = 'This device keeps no copy of your options, so they do not apply before you log in.';
$string['dismiss'] = 'Dismiss';
$string['engineunavailable'] = 'No accessibility options are available on this site at the moment.';
$string['entry'] = 'Accessibility';
$string['forgotten'] = 'This device no longer keeps your options';
$string['keep'] = 'Keep';
$string['keepondevice'] = 'Keep on this device';
$string['keepquestion'] = 'Keep these accessibility options on this device?';
$string['keepquestionaccount'] = 'They are in your account. Kept here, they also apply before you log in, for {$a} days from your last visit. On a computer that other people use, choose "Only now".';
$string['keepquestionvisitor'] = 'Kept here, they apply to everybody who opens this site in this browser, for {$a} days from the last visit. On a computer that other people use, choose "Only now".';
$string['keptasked'] = 'Your account also keeps a note that you were asked once how the pages should look. The note does not say what you answered. "Delete everything" leaves it, so that you are not asked again.';
$string['keptheading'] = 'What is kept';
$string['keptinaccount'] = 'Your account keeps the options you choose and any colours you make yourself, so they are here on every device you log in on. Your profile does not show them to anybody.';
$string['keptnow'] = 'This device now keeps your options';
$string['keptuntiloff'] = 'Turning all off removes them.';
$string['onlynow'] = 'Only now';
$string['optionson'] = '{$a} options are on';
$string['optionsonnone'] = 'No options are on';
$string['optionsonnoneinfo'] = 'Pages are shown the way this site sets them.';
$string['optionsonone'] = 'One option is on';
$string['pluginname'] = 'Display options';
$string['preferencespage'] = 'Accessibility options';
$string['privacy:metadata:cookie'] = 'Cookies in the browser of a person who uses accessibility options. They are not stored on the server.';
$string['privacy:metadata:cookie:kept'] = 'When the person asks to keep the options on the device: a mark that recognises the same account on the next login and does not show whose it is.';
$string['privacy:metadata:cookie:options'] = 'The options themselves, in the cookie of the plugin that provides them.';
$string['privacy:metadata:cookie:visit'] = 'Until the browser closes: which options were changed, and the answer about keeping them.';
$string['privacy:metadata:preference:asked'] = 'That the question about how the pages should look was shown to the person. It does not say whether they answered, or what. It stays when the person deletes their options, so that they are not asked again.';
$string['privacy:metadata:preference:tab'] = 'Where the person put the button on the edge of the page, and whether they hid it.';
$string['question'] = 'Ask how the pages should look';
$string['question_desc'] = 'One optional question about larger text, high contrast, clearer letters and less movement, asked once. What a person chooses becomes an accessibility option of their account, which they can change or erase at any time.

* **Off**: nobody is asked.
* **After a registration**: the question has a page of its own, right after the account is created and before the person goes on. Only registrations made in the plugin auth_loginsteps have it.
* **Also on the first page, for accounts created from now on**: as above, and whoever creates an account in another way, or missed that page, gets a notice on the Dashboard, My courses, the home page, a category or a course, whichever they open first. "From now on" is the moment you save this value.
* **Also on the first page, for everybody**: as above, for the accounts that exist already too. On the day you save this, each person starts seeing the notice, one time.

The notice does not appear to somebody who has already opened the options or changed one.

An option such as high contrast can suggest a health condition. Before turning this on, show it to whoever answers for personal data in your institution, and check what your privacy notice says. The README of this plugin lists what is stored and who can read it.';
$string['questionafterregistration'] = 'After a registration';
$string['questionall'] = 'See all the options';
$string['questioneverybody'] = 'Also on the first page, for everybody';
$string['questionheading'] = 'Would you like to adjust how the pages look?';
$string['questionkept'] = 'Optional. We do not ask why, and your profile does not show it. What you tick is kept in your account. To erase it: Preferences, Accessibility options.';
$string['questionlead'] = 'Tick what helps you, or just continue. You can change it at any time in your profile menu.';
$string['questionnewaccounts'] = 'Also on the first page, for accounts created from now on';
$string['questionnotice'] = 'Larger text, more contrast, less movement. This question appears once; the options stay in your profile menu.';
$string['questionoff'] = 'Off';
$string['questionskip'] = 'Skip';
$string['questionsubtitle'] = 'One optional question';
$string['questiontitle'] = 'Your account is ready';
$string['rowmany'] = '{$a} on';
$string['rowone'] = 'One on';
$string['seeoptions'] = 'See the options';
$string['showtab'] = 'Show the button';
$string['stopkeeping'] = 'Stop keeping on this device';
$string['tabdown'] = 'Move down';
$string['tabhidden'] = 'The button is hidden, and your options stay on. To bring it back, open your preferences:';
$string['tabhiddenlink'] = 'Accessibility options';
$string['tabhide'] = 'Hide the button';
$string['tabishidden'] = 'The button on the edge of the page is hidden.';
$string['tablabel'] = 'Accessibility options, {$a} on';
$string['tablabelone'] = 'Accessibility options, one on';
$string['tabotherside'] = 'Move to the other side';
$string['tabshown'] = 'The button is on the edge of the page while an option is on';
$string['tabthis'] = 'This button';
$string['tabup'] = 'Move up';
$string['turnalloff'] = 'Turn all off';
$string['turnedoff'] = 'All options were turned off';
$string['undo'] = 'Undo';
