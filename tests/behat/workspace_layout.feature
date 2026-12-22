@theme @theme_kenda
Feature: Use the site with the Kenda theme
  In order to find my way
  As a person with one or more roles
  I need every page to show what my role allows, like in Boost

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | tutor1   | Tam       | Tutor    |
      | student1 | Sam       | Student  |
      | both1    | Bo        | Both     |
    And the following "courses" exist:
      | fullname  | shortname |
      | Biology   | BIO       |
      | Chemistry | CHE       |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | BIO    | editingteacher |
      | tutor1   | BIO    | teacher        |
      | student1 | BIO    | student        |
      | both1    | BIO    | editingteacher |
      | both1    | CHE    | student        |
    And the following "activities" exist:
      | activity | name    | course |
      | page     | Reading | BIO    |
      | page     | Reading | CHE    |
    And the following config values are set as admin:
      | theme | kenda |

  Scenario Outline: People see the course with the tools of their role
    When I am on the "Biology" course page logged in as "<user>"
    Then "body.kenda.kenda-workspace" "css_element" should exist
    And "#region-main" "css_element" should exist
    And I should see "Reading" in the "region-main" "region"
    And "Participants" "link" <participants> in current page administration
    And "Settings" "link" <settings> in current page administration

    Examples:
      | user     | participants | settings         |
      | teacher1 | should exist | should exist     |
      | tutor1   | should exist | should not exist |
      | student1 | should exist | should not exist |
      | admin    | should exist | should exist     |

  Scenario: A person who teaches one course and studies in another
    Given I am on the "Biology" course page logged in as "both1"
    And "Settings" "link" should exist in current page administration
    When I am on "Chemistry" course homepage
    Then I should see "Reading" in the "region-main" "region"
    And "Settings" "link" should not exist in current page administration

  @javascript
  Scenario: A teacher changes the course and looks at it as a student
    Given I am on the "Biology" course page logged in as "teacher1"
    And I turn editing mode on
    And "body.editing" "css_element" should exist
    And "#theme_boost-drawers-courseindex" "css_element" should exist
    When I follow "Switch role to..." in the user menu
    And I press "Student"
    Then I should see "Reading" in the "region-main" "region"
    And "body.editing" "css_element" should not exist

  Scenario: Visitors get the home and the login page
    Given the following config values are set as admin:
      | forcelogin      | 0 |
      | defaulthomepage | 0 |
      | enablemyhome    | 1 |
    When I am on site homepage
    Then "body.kenda.kenda-workspace" "css_element" should exist
    And I follow "Log in"
    And "body.kenda" "css_element" should exist
    And "body.kenda-workspace" "css_element" should not exist

  Scenario: An administrator finds the settings of the theme
    Given I log in as "admin"
    When I navigate to "Appearance > Themes" in site administration
    And I click on "Edit theme settings 'Kenda'" "link" in the "#theme-card-kenda" "css_element"
    Then I should see "Brand colour"
    And I should see "Rounded corners"
    And I set the field "Rounded corners" to "8 pixels"
    And I press "Save changes"
    And I should see "Changes saved"
