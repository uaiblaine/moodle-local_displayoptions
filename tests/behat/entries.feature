@local @local_displayoptions @javascript
Feature: A way into the accessibility options before logging in
  In order to read a page of the site before I have an account open
  As a visitor
  I need the options in sight, and nothing floating over the page

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student1 | Sam       | Student  |
    And the following config values are set as admin:
      | forcelogin | 0 |

  Scenario: The login page has them before the form, and asks its question over it
    When I visit "/login/index.php"
    Then "Accessibility" "link" should appear before "Username" "field"
    And "Accessibility settings" "button" should not be visible
    When I click on "Accessibility" "link"
    Then "local-accessibility-panel" "region" should be visible
    When I press the escape key
    Then "local-accessibility-panel" "region" should not be visible
    And the focused element is "Accessibility" "link"
    When I click on "Accessibility" "link"
    And I click on "Links, Standard" "button"
    And I click on "[data-feature='links'][data-value='outline']" "css_element"
    And I press the escape key
    And I press the escape key
    Then I should see "Keep these accessibility options on this device?" in the "[role='main']" "css_element"
    And the page root should have attribute "data-a11y-links" with value "outline"

  Scenario: A public page has them in the navbar, and the focus is not lost when a choice loads the page again
    When I visit "/course/index.php"
    Then "Accessibility" "link" should be visible
    And ".local_displayoptions-navbar" "css_element" should be visible
    And "Accessibility settings" "button" should not be visible
    When I click on "Accessibility" "link"
    And I click on "Colours, Site default" "button"
    And I click on "[data-scheme='highcontrast']" "css_element"
    Then the page root should have attribute "data-a11y-colour" with value "highcontrast"
    And "local-accessibility-panel" "region" should be visible
    When I press the escape key
    And I press the escape key
    Then "local-accessibility-panel" "region" should not be visible
    And the focused element is "Accessibility" "link"

  Scenario: A theme that hides the navbar leaves the floating button
    Given the following config values are set as admin:
      | additionalhtmlhead | <style>.navbar.fixed-top { display: none; }</style> |
    When I visit "/course/index.php"
    And I wait until ".local_displayoptions-has-entry" "css_element" does not exist
    Then "Accessibility settings" "button" should be visible
    And ".local_displayoptions-navbar" "css_element" should not be visible

  Scenario: Somebody who is logged in has the user menu instead
    When I log in as "student1"
    Then ".local_displayoptions-navbar" "css_element" should not exist
    And "Accessibility settings" "button" should be visible
