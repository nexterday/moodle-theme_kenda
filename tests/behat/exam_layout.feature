@theme @theme_kenda @javascript
Feature: Take a quiz without distractions
  In order to concentrate on an exam
  As a student
  I need a page with my questions and nothing that leads out of the attempt

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | idnumber  |
      | teacher1 | Terry     | Teacher  |           |
      | student1 | Sam       | Student  | 2026-0042 |
    And the following "courses" exist:
      | fullname | shortname |
      | Biology  | BIO       |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | BIO    | editingteacher |
      | student1 | BIO    | student        |
    And the following "activities" exist:
      | activity | name       | course | idnumber | browsersecurity | questionsperpage |
      | quiz     | Final exam | BIO    | exam     | securewindow    | 1                |
    And the following "question categories" exist:
      | contextlevel | reference | name    |
      | Course       | BIO       | Biology |
    And the following "questions" exist:
      | questioncategory | qtype     | name   | questiontext        |
      | Biology          | truefalse | Cells  | Cells have a wall   |
      | Biology          | truefalse | Plants | Plants need light   |
    And quiz "Final exam" contains the following questions:
      | question | page |
      | Cells    | 1    |
      | Plants   | 2    |
    And the following config values are set as admin:
      | theme | kenda |

  Scenario: A teacher previews the exam page and finishes the attempt from the quiz navigation
    Given I am on the "Final exam" "quiz activity" page logged in as "teacher1"
    When I press "Preview quiz"
    Then ".kenda-exam-bar" "css_element" should exist
    And I should see "Terry Teacher" in the ".kenda-exam-bar" "css_element"
    And I should not see "teacher1" in the ".kenda-exam-bar" "css_element"
    And I should not see "ID number" in the ".kenda-exam-bar" "css_element"
    And "a" "css_element" should not exist in the ".kenda-exam-bar" "css_element"
    And ".primary-navigation" "css_element" should not exist
    And ".breadcrumb" "css_element" should not exist
    And I should see "Cells have a wall"
    And "Quiz navigation" "block" should not be visible
    And I should not see "Finish attempt ..." in the "#page" "css_element"
    And I click on "Questions" "button"
    And I follow "Finish attempt ..."
    And I should see "Summary of attempt"
    And ".kenda-exam-bar" "css_element" should exist

  Scenario: A student is shown with name and ID number and can move between the questions
    Given user "student1" has started an attempt at quiz "Final exam"
    When I am on the "Final exam" "mod_quiz > View" page logged in as "student1"
    And I press "Continue your attempt"
    And I switch to a second window
    Then I should see "Sam Student" in the ".kenda-exam-bar" "css_element"
    And I should see "2026-0042" in the ".kenda-exam-bar" "css_element"
    And I should see "Cells have a wall"
    And I press "Next page"
    And I should see "Plants need light"
    And "Quiz navigation" "block" should exist
    And I click on "Questions" "button"
    And "Quiz navigation" "block" should be visible
    And I click on "Question 1" "link" in the "Quiz navigation" "block"
    And I should see "Cells have a wall"
