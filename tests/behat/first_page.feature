@local @local_displayoptions @javascript
Feature: One question about how the pages should look, on the first page of somebody who was never asked
  In order to know that the site can be adjusted to me
  As somebody who already had an account, or got one in another way
  I need to be told once, inside the page, and left alone after that

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student1 | Sam       | Student  |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |
    And the following config values are set as admin:
      | question | everybody | local_displayoptions |

  @accessibility
  Scenario: It is dismissed, and does not come back
    When I log in as "student1"
    Then I should see "Would you like to adjust how the pages look?" in the "#user-notifications" "css_element"
    And I should see "This question appears once" in the "#user-notifications" "css_element"
    And the "[data-region='local_displayoptions-notice']" "css_element" should meet accessibility standards
    When I click on "Dismiss" "button" in the "#user-notifications" "css_element"
    Then I should not see "Would you like to adjust how the pages look?"
    When I am on "Course 1" course homepage
    Then I should not see "Would you like to adjust how the pages look?"
    When I visit "/local/displayoptions/preferences.php"
    Then I should see "you were asked once"

  Scenario: It opens the options, and the question about the device takes its place
    When I log in as "student1"
    And I click on "See the options" "link" in the "#user-notifications" "css_element"
    Then "local-accessibility-panel" "region" should be visible
    When I click on "Links, Standard" "button"
    And I click on "[data-feature='links'][data-value='outline']" "css_element"
    And I press the escape key
    And I press the escape key
    Then I should see "Keep these accessibility options on this device?"
    And I should not see "Would you like to adjust how the pages look?"
    When I am on "Course 1" course homepage
    Then I should not see "Would you like to adjust how the pages look?"

  Scenario: Seen and ignored, it does not come back either
    When I log in as "student1"
    Then I should see "Would you like to adjust how the pages look?"
    When I reload the page
    Then I should not see "Would you like to adjust how the pages look?"
