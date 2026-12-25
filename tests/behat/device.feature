@local @local_displayoptions @javascript
Feature: What a device keeps of the accessibility options
  In order to read comfortably before and after I log in
  As somebody who may share this computer
  I need my options to follow me and to decide whether they stay here

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student1 | Sam       | Student  |
      | student2 | Alex      | Student  |
    And the following config values are set as admin:
      | forcelogin | 0 |

  Scenario: Options chosen before the login enter the account, and can be taken back
    Given I am on site homepage
    When I click on "Accessibility settings" "button"
    And I click on "Links, Standard" "button"
    And I click on "[data-feature='links'][data-value='outline']" "css_element"
    And I should not see "Keep these accessibility options on this device?"
    And I press the escape key
    And I press the escape key
    Then I should see "Keep these accessibility options on this device?"
    When I click on "Only now" "button"
    Then I should see "These options end when you close the browser."
    When I log in as "student1"
    Then I should see "The accessibility options in use here before you logged in are now in your account."
    And the page root should have attribute "data-a11y-links" with value "outline"
    When I click on "Undo" "button"
    Then I should not see "The accessibility options in use here before you logged in"
    And the page root should not have attribute "data-a11y-links"

  Scenario: Options kept on the device are there after the logout, until they are deleted
    Given I log in as "student1"
    When I click on "Accessibility settings" "button"
    And I click on "Links, Standard" "button"
    And I click on "[data-feature='links'][data-value='outline']" "css_element"
    And I press the escape key
    And I press the escape key
    And I click on "Keep" "button"
    Then I should see "These options are kept on this device for 60 days from the last visit."
    When I log out
    Then the page root should have attribute "data-a11y-links" with value "outline"
    When I log in as "student1"
    And I follow "Preferences" in the user menu
    And I click on "Accessibility options" "link"
    And I click on "Delete everything" "button"
    Then I should see "Everything that was kept was deleted"
    And I should see "No options are on"
    When I log out
    Then the page root should not have attribute "data-a11y-links"

  Scenario: A page left open does not take for its own what somebody else kept in the meantime
    Given I am on site homepage
    And I open a tab named "other" on the current page
    And I switch to "other" tab
    And I log in as "student1"
    And I click on "Accessibility settings" "button"
    And I click on "Links, Standard" "button"
    And I click on "[data-feature='links'][data-value='outline']" "css_element"
    And I press the escape key
    And I press the escape key
    And I click on "Keep" "button"
    And I should see "These options are kept on this device for 60 days from the last visit."
    And I log out
    When I switch to the main tab
    And I log in as "student2"
    Then I should not see "The accessibility options in use here before you logged in"
    And the page root should not have attribute "data-a11y-links"
