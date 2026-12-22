@theme @theme_kenda
Feature: Hand in and grade an assignment
  In order to know where my work is
  As a person in a course
  I need to see the steps, the criteria and a quick way to grade

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | tutor1   | Tam       | Tutor    |
      | student1 | Sam       | Student  |
      | student2 | Sky       | Student  |
    And the following "courses" exist:
      | fullname | shortname |
      | Biology  | BIO       |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | BIO    | editingteacher |
      | tutor1   | BIO    | teacher        |
      | student1 | BIO    | student        |
      | student2 | BIO    | student        |
    And the following config values are set as admin:
      | theme | kenda |
    And the following "activities" exist:
      | activity | name   | course | idnumber | assignsubmission_onlinetext_enabled | submissiondrafts | advancedgradingmethod_submissions |
      | assign   | Report | BIO    | report   | 1                                   | 1                | rubric                            |

  @javascript @accessibility
  Scenario: A student follows the steps, and a tutor grades with the keys
    Given I am on the "Report" "assign activity" page logged in as "teacher1"
    And I go to "Report" advanced grading definition page
    And I set the following fields to these values:
      | Name | Lab report |
    And I define the following rubric:
      | Structure | Nothing | 1 | Some parts | 2 | All parts   | 3 |
      | Sources   | None    | 1 | A few      | 2 | All of them | 3 |
    And I press "Save rubric and make it ready"
    And I log out
    And I am on the "Report" "assign activity" page logged in as "student1"
    And I should see "Work on it" in the ".kenda-step-current" "css_element"
    When I press "Add submission"
    Then I should see "Check your work before you hand it in"
    And I should see "All parts" in the ".kenda-checklist" "css_element"
    And I set the field "Online text" to "My report"
    And I press "Save changes"
    And I should see "Hand it in" in the ".kenda-step-current" "css_element"
    And I press "Submit assignment"
    And I press "Continue"
    And I should see "Marking" in the ".kenda-step-current" "css_element"
    And the page should meet accessibility standards
    And I log out
    And I am on the "Report" "assign activity" page logged in as "tutor1"
    And I go to "Sam Student" "Report" activity advanced grading page
    And I click on "Keyboard shortcuts" "text"
    And I click on "Use these shortcuts" "checkbox"
    And I click on "Keyboard shortcuts" "text"
    And I press the key "3" on the page
    And I press the key "2" on the page
    And ".criterion.first .level.last.checked" "css_element" should exist
    And ".criterion.last .level.odd.checked" "css_element" should exist
    And I press "Save changes"
    And I log out
    And I am on the "Report" "assign activity" page logged in as "student1"
    And ".kenda-step-current" "css_element" should not exist
    And I should see "Feedback" in the ".kenda-steps" "css_element"
