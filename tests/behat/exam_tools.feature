@theme @theme_kenda @javascript
Feature: Work on an exam in comfort
  In order to show what I know
  As a student
  I need quiet surroundings, text that I can read and room for tools

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | student1 | Sam       | Student  |
    And the following "courses" exist:
      | fullname | shortname |
      | Biology  | BIO       |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | BIO    | editingteacher |
      | student1 | BIO    | student        |
    And the following "activities" exist:
      | activity | name       | course | idnumber | browsersecurity | questionsperpage | timelimit |
      | quiz     | Final exam | BIO    | exam     | securewindow    | 0                | 3600      |
    And the following "question categories" exist:
      | contextlevel | reference | name    |
      | Course       | BIO       | Biology |
    And the following "questions" exist:
      | questioncategory | qtype         | name  | template | questiontext                                                                                          |
      | Biology          | shortanswer   | Tool  | frogtoad | Look: <iframe src="/mod/lti/tests/fixtures/tool_provider.php" width="300" height="200" title="Lab"></iframe> |
      | Biology          | truefalse     | Cells |          | Cells have a wall                                                                                     |
      | Biology          | ddimageortext | Image | xsection |                                                                                                       |
    And quiz "Final exam" contains the following questions:
      | question | page |
      | Tool     | 1    |
      | Cells    | 1    |
      | Image    | 1    |
    And the following config values are set as admin:
      | theme | kenda |

  Scenario: The remaining time is quiet until it gets short, and is announced unless I hide it
    Given I am on the "Final exam" "quiz activity" page logged in as "teacher1"
    When I press "Preview quiz"
    And I press "Start attempt"
    Then "#quiz-timer-wrapper[data-kenda-time=enough]" "css_element" should be visible
    And the quiz has "590" seconds left
    And "#quiz-timer-wrapper[data-kenda-time=soon]" "css_element" should exist
    And I should see "10 minutes left" in the "[data-region=kenda-exam-status]" "css_element"
    And I press "Hide"
    And the quiz has "115" seconds left
    And "#quiz-timer-wrapper[data-kenda-time=last]" "css_element" should exist
    And I should see "10 minutes left" in the "[data-region=kenda-exam-status]" "css_element"

  Scenario: The size of the text is the same on every page of the exam
    Given user "student1" has started an attempt at quiz "Final exam"
    And I am on the "Final exam" "mod_quiz > View" page logged in as "student1"
    And I press "Continue your attempt"
    And I switch to a second window
    And "html[data-kenda-text='100']" "css_element" should exist
    When I click on "Larger text" "button"
    And I click on "Larger text" "button"
    Then "html[data-kenda-text='125']" "css_element" should exist
    And the content of the page should have its own coordinates
    And I press "Finish attempt ..."
    And I should see "Summary of attempt"
    And "html[data-kenda-text='125']" "css_element" should exist

  Scenario: A tool fills the window without losing anything
    Given I am on the "Final exam" "quiz activity" page logged in as "teacher1"
    And I press "Preview quiz"
    And I press "Start attempt"
    And I set the field "Answer" in the ".que.shortanswer" "css_element" to "frog"
    And I mark the content of the ".que.shortanswer iframe" frame
    When I click on "Larger work area" "button" in the ".que.shortanswer" "css_element"
    Then ".que.shortanswer.kenda-exam-expanded" "css_element" should be visible
    And the content of the page should have its own coordinates
    And I should see "Terry Teacher" in the ".kenda-exam-bar" "css_element"
    And "Finish attempt ..." "button" should be visible
    And I click on "Back to normal size" "button" in the ".que.shortanswer" "css_element"
    And ".kenda-exam-expanded" "css_element" should not exist
    And the ".que.shortanswer iframe" frame should not have been loaded again
    And the field "Answer" in the ".que.shortanswer" "css_element" matches value "frog"
    And "Larger work area" "button" should not exist in the ".que.ddimageortext" "css_element"
    And "Larger work area" "button" should not exist in the ".que.truefalse" "css_element"

  Scenario: The button for the questions counts the flags
    Given I am on the "Final exam" "quiz activity" page logged in as "teacher1"
    And I press "Preview quiz"
    And I press "Start attempt"
    And I should not see "flagged" in the ".kenda-exam-bar" "css_element"
    When I click on "Flag question" "button" in the ".que.truefalse" "css_element"
    Then I should see "1 flagged" in the ".kenda-exam-bar" "css_element"
