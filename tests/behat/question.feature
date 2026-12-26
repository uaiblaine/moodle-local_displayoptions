@local @local_displayoptions @javascript
Feature: One optional question about how the pages should look, right after an account is created
  In order to read the site comfortably from the first page
  As somebody who has just created an account
  I need to be offered the options once, without having to say why

  Background:
    Given the "auth_loginsteps" plugin is installed
    And the following config values are set as admin:
      | auth         | email,loginsteps |
      | registerauth | loginsteps       |
      | noemailever  | 0                |
    And the following config values are set as admin:
      | enableregistration    | 1            | auth_loginsteps      |
      | registrationflow      | classic      | auth_loginsteps      |
      | registrationconfirm   | 0            | auth_loginsteps      |
      | registrationrecaptcha | 0            | auth_loginsteps      |
      | registration_mxcheck  | 0            | auth_loginsteps      |
      | question              | registration | local_displayoptions |
    And I visit "/auth/loginsteps/register.php"
    And I set the following fields to these values:
      | CPF           | 529.982.247-25    |
      | First name    | Maria             |
      | Last name     | Silva             |
      | Email address | maria@example.com |
    And I press "Create my account"

  @accessibility
  Scenario: What is ticked is on from the next page, and nothing else is asked there
    Then I should see "Your account is ready"
    And the page should meet accessibility standards
    And I should see "Would you like to adjust how the pages look?"
    When I click on "See all the options" "link"
    Then "local-accessibility-panel" "region" should be visible
    When I press the escape key
    Then "local-accessibility-panel" "region" should not be visible
    When I set the field "High contrast" to "1"
    And I set the field "Less movement" to "1"
    And I press "Continue"
    Then I should see "Dashboard"
    And the page root should have attribute "data-a11y-colour" with value "highcontrast"
    And ".local_displayoptions-tab" "css_element" should be visible
    And I should not see "Keep these accessibility options on this device?"
    When I visit "/local/displayoptions/preferences.php"
    Then I should see "2 options are on"
    And I should see "you were asked once"

  Scenario: Skipping leaves the pages as the site sets them
    Then I should see "Your account is ready"
    When I set the field "High contrast" to "1"
    And I press "Skip"
    Then I should see "Dashboard"
    And ".local_displayoptions-tab" "css_element" should not be visible
    When I visit "/local/displayoptions/preferences.php"
    Then I should see "No options are on"
    When I visit "/auth/loginsteps/signin.php"
    Then I should not see "Your account is ready"
