@theme @theme_kenda
Feature: Quizzes, assignments and forums for every role
  In order to rely on what I see
  As a person with any role
  I need additions that fit what I may do in this course

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | tutor1   | Tam       | Tutor    |
      | manager1 | Max       | Manager  |
      | mentor1  | Mel       | Mentor   |
      | mixed1   | Mia       | Mixed    |
      | student1 | Sam       | Student  |
    And the following "courses" exist:
      | fullname  | shortname |
      | Biology   | BIO       |
      | Chemistry | CHE       |
    And the following "roles" exist:
      | shortname | name   | archetype |
      | mentor    | Mentor | teacher   |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | BIO    | editingteacher |
      | tutor1   | BIO    | teacher        |
      | mentor1  | BIO    | mentor         |
      | mixed1   | BIO    | student        |
      | mixed1   | CHE    | editingteacher |
      | student1 | BIO    | student        |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |
    And the following config values are set as admin:
      | theme | kenda |
    And the following "activities" exist:
      | activity | name   | course | idnumber | timelimit | attempts | assignsubmission_onlinetext_enabled |
      | quiz     | Check  | BIO    | check    | 1800      | 3        |                                     |
      | assign   | Report | BIO    | report   |           |          | 1                                   |
      | forum    | Ideas  | BIO    | ideas    |           |          |                                     |
    And the following "mod_forum > discussions" exist:
      | user     | forum | name   | message         |
      | student1 | ideas | Cells  | What is a cell? |
    And the following "mod_forum > posts" exist:
      | user    | parentsubject | subject | message       |
      | mentor1 | Cells         | Answer  | A small unit. |
      | mixed1  | Answer        | Thanks  | Now I know.   |

  Scenario Outline: The additions fit the role in this course
    When I am on the "check" "Activity" page logged in as "<user>"
    Then I should see "30 mins" in the ".kenda-brief" "css_element"
    And I am on the "report" "Activity" page
    And ".kenda-steps" "css_element" <steps> exist
    And I am on the "ideas" "Activity" page
    And I follow "Cells"
    And ".kenda-forum-teacher" "css_element" should exist in the "//header[contains(., 'Mel Mentor')]" "xpath_element"
    And ".kenda-forum-teacher" "css_element" should not exist in the "//header[contains(., 'Mia Mixed')]" "xpath_element"
    And ".kenda-forum-teacher" "css_element" should not exist in the "//header[contains(., 'Sam Student')]" "xpath_element"

    Examples:
      | user     | steps      |
      | student1 | should     |
      | mixed1   | should     |
      | tutor1   | should not |
      | mentor1  | should not |
      | teacher1 | should not |
      | manager1 | should not |
      | admin    | should not |

  Scenario: A guest reads the pages without anything to hand in
    Given I log in as "admin"
    And I am on the "Biology" "enrolment methods" page
    And I click on "Enable" "link" in the "Guest access" "table_row"
    And I log out
    When I log in as "guest"
    And I am on the "check" "Activity" page
    Then I should see "Check"
    And "Attempt quiz" "button" should not exist
    And I am on the "report" "Activity" page
    And I should see "Report"
    And ".kenda-steps" "css_element" should not exist
    And I am on the "ideas" "Activity" page
    And I follow "Cells"
    And ".kenda-forum-teacher" "css_element" should exist in the "//header[contains(., 'Mel Mentor')]" "xpath_element"

  Scenario: A teacher sees the steps after switching to the role of a student
    Given I am on the "Biology" "course" page logged in as "teacher1"
    When I follow "Switch role to..." in the user menu
    And I press "Student"
    And I am on the "check" "Activity" page
    Then I should see "30 mins" in the ".kenda-brief" "css_element"
    And I am on the "report" "Activity" page
    And ".kenda-steps" "css_element" should exist
