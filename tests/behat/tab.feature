@local @local_displayoptions @javascript
Feature: The button on the edge of the page while an accessibility option is on
  In order to change what helps me read without looking for it
  As somebody with an option on
  I need a small button that I can move, hide and bring back

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student1 | Sam       | Student  |
    And I log in as "student1"
    And "[data-region='local_displayoptions-tab']" "css_element" should not be visible
    And I click on "Accessibility settings" "button"
    And I click on "Links, Standard" "button"
    And I click on "[data-feature='links'][data-value='outline']" "css_element"
    And I press the escape key
    And I press the escape key
    And I click on "Only now" "button"

  Scenario: It is moved, and is where it was put on the next page
    Given "Accessibility options, one on" "button" should be visible
    And "[data-region='local_displayoptions-tab'][data-side='end']" "css_element" should exist
    When I click on "Accessibility options, one on" "button"
    And I click on "Move to the other side" "menuitem"
    And I click on "Move up" "menuitem"
    Then "[data-region='local_displayoptions-tab'][data-side='start']" "css_element" should exist
    When I reload the page
    Then "[data-region='local_displayoptions-tab'][data-side='start'][style*='30%']" "css_element" should exist
    And "Accessibility options, one on" "button" should be visible

  Scenario: It is hidden, brought back at once, and brought back later from Preferences
    When I click on "Accessibility options, one on" "button"
    And I click on "Hide the button" "menuitem"
    Then I should see "The button is hidden, and your options stay on."
    And "[data-region='local_displayoptions-tab']" "css_element" should not be visible
    When I click on "Undo" "button"
    Then "Accessibility options, one on" "button" should be visible
    When I click on "Accessibility options, one on" "button"
    And I click on "Hide the button" "menuitem"
    And I click on "Accessibility options" "link" in the "[data-region='local_displayoptions-notice']" "css_element"
    Then I should see "The button on the edge of the page is hidden."
    And "[data-region='local_displayoptions-tab']" "css_element" should not be visible
    When I click on "Show the button" "button"
    Then "Accessibility options, one on" "button" should be visible

  Scenario: It changes the options and turns them off
    When I click on "Accessibility options, one on" "button"
    And I click on "Change the options" "menuitem"
    Then "local-accessibility-panel" "region" should be visible
    And "[data-region='local_displayoptions-tab']" "css_element" should not be visible
    When I click on "Text size, 100%" "button"
    And I click on "[data-feature='size'][data-value='125']" "css_element"
    And I press the escape key
    And I press the escape key
    Then the focused element is "Accessibility options, 2 on" "button"
    When I click on "Accessibility options, 2 on" "button"
    And I click on "Turn all off" "menuitem"
    Then I should see "All options were turned off"
    And the page root should not have attribute "data-a11y-links"
    And "[data-region='local_displayoptions-tab']" "css_element" should not be visible
