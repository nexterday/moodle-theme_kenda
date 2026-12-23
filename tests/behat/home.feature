@theme @theme_kenda
Feature: Know the next step with the Kenda theme
  In order to go on without searching
  As a person who learns
  I need to see where I am and what comes next

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student1 | Sam       | Student  |
      | teacher1 | Terry     | Teacher  |
    And the following "courses" exist:
      | fullname | shortname | enablecompletion |
      | Biology  | BIO       | 1                |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | BIO    | student        |
      | teacher1 | BIO    | editingteacher |
    And the following "activities" exist:
      | activity | name            | course | idnumber | section | completion | duedate       |
      | page     | What is a cell? | BIO    | cell     | 1       | 1          |               |
      | page     | Draw a cell     | BIO    | draw     | 1       | 1          |               |
      | assign   | Report          | BIO    | report   | 2       | 1          | ##+3 days##   |
    And the following config values are set as admin:
      | theme | kenda |

  @javascript @accessibility
  Scenario: The next step follows what I have done
    Given I log in as "student1"
    And I should see "What is a cell?" in the ".kenda-hero" "css_element"
    And I should see "Report" in the ".kenda-home-lists" "css_element"
    And I should see "0%" in the ".kenda-home-lists" "css_element"
    And the page should meet accessibility standards with "best-practice" extra tests
    When I click on "Continue" "link" in the ".kenda-hero" "css_element"
    Then I should see "Unit 1 of 2, step 1 of 2" in the ".kenda-line" "css_element"
    And I should see "0 of 3 steps done" in the ".kenda-line" "css_element"
    And ".kenda-line-next" "css_element" should not exist
    And I press "Mark as done"
    And I reload the page
    And I should see "1 of 3 steps done" in the ".kenda-line" "css_element"
    And I should see "Step done." in the ".kenda-line" "css_element"
    And the page should meet accessibility standards
    And I click on "Draw a cell" "link" in the ".kenda-line" "css_element"
    And I should see "Unit 1 of 2, step 2 of 2" in the ".kenda-line" "css_element"
    And I follow "Dashboard"
    And I should see "Draw a cell" in the ".kenda-hero" "css_element"

  Scenario: People who teach keep their dashboard
    When I log in as "teacher1"
    Then ".kenda-home" "css_element" should not exist
    And I am on the "cell" "Activity" page
    And ".kenda-line" "css_element" should exist
    And I should not see "steps done"

  @javascript
  Scenario: Activities have a button for their blocks
    Given the following "blocks" exist:
      | blockname    | contextlevel    | reference | pagetypepattern | defaultregion |
      | online_users | Activity module | cell      | mod-page-view   | side-pre      |
    And the following "user preferences" exist:
      | user     | preference               | value |
      | student1 | behat_keep_drawer_closed | 1     |
    When I am on the "cell" "Activity" page logged in as "student1"
    Then ".block_online_users" "css_element" should not be visible
    And I press "Blocks (1)"
    And ".block_online_users" "css_element" should be visible

  @javascript
  Scenario: Small blocks share a row of the dashboard
    Given the following "blocks" exist:
      | blockname     | contextlevel | reference | pagetypepattern | defaultregion |
      | online_users  | System       | 1         | my-index        | content       |
      | private_files | System       | 1         | my-index        | content       |
    And I change window size to "large"
    When I log in as "student1"
    Then the "#block-region-content .block_online_users" element should be next to "#block-region-content .block_private_files"

  Scenario: The site turns the next step off
    Given the following config values are set as admin:
      | home | 0 | theme_kenda |
    When I log in as "student1"
    Then ".kenda-home" "css_element" should not exist

  @javascript @accessibility
  Scenario: I choose a goal for my week
    Given I am on the "cell" "Activity" page logged in as "student1"
    And I press "Mark as done"
    And I follow "Dashboard"
    And I should see "Steps done this week: 1" in the ".kenda-home-goal" "css_element"
    When I set the field "Goal for the week" to "3 steps"
    Then I should see "1 of 3 steps done" in the ".kenda-home-goal" "css_element"
    And the page should meet accessibility standards with "best-practice" extra tests
    And I reload the page
    And I should see "1 of 3 steps done" in the ".kenda-home-goal" "css_element"
