@theme @theme_kenda
Feature: Use Simple view of the Kenda theme
  In order to find my way without experience
  As a person who learns
  I need few places that are always the same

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
      | activity | name            | course | idnumber | section | completion |
      | page     | What is a cell? | BIO    | cell     | 1       | 1          |
      | page     | Draw a cell     | BIO    | draw     | 1       | 1          |
    And the following config values are set as admin:
      | theme      | kenda |             |
      | simpleview | 1     | theme_kenda |

  @javascript @accessibility
  Scenario: The next step is the first thing on the page, and nothing is lost
    Given I log in as "student1"
    And I should see "What is a cell?" in the ".kenda-hero" "css_element"
    And I should see "Now" in the ".kenda-pathsteps" "css_element"
    And the page should meet accessibility standards with "best-practice" extra tests
    And "region-main" "region" should exist
    And ".block_timeline" "css_element" should not be visible
    When I press "Show everything on this page"
    Then ".block_timeline" "css_element" should be visible
    And I click on "Continue" "link" in the ".kenda-hero" "css_element"
    And I should see "What is a cell?"
    And ".secondary-navigation" "css_element" should not exist
    And I click on "More" "button" in the ".kenda-rail" "css_element"
    And I should see "Grades" in the ".kenda-panel[open]" "css_element"

  @javascript @accessibility
  Scenario: I choose the size of the text and it stays
    Given I am on the "cell" "Activity" page logged in as "student1"
    When I click on "Text size" "button" in the ".kenda-rail" "css_element"
    And the page should meet accessibility standards with "best-practice" extra tests
    And I click on "125%" "text" in the "#kenda-panel-text" "css_element"
    Then "html[data-kenda-text='125']" "css_element" should exist
    And I am on the "draw" "Activity" page
    And "html[data-kenda-text='125']" "css_element" should exist

  @javascript @accessibility
  Scenario: I ask my teacher for help
    Given I am on the "cell" "Activity" page logged in as "student1"
    When I click on "Get help" "button" in the ".kenda-rail" "css_element"
    And I should see "To Terry Teacher"
    And the page should meet accessibility standards with "best-practice" extra tests
    And I press "Send"
    And I should see "Write your question first."
    And I set the field "What do you need help with?" to "What does membrane mean?"
    And I press "Send"
    Then I should see "Your message is on its way."
    And I log in as "teacher1"
    And I open messaging
    And I select "Sam Student" conversation in messaging
    And I should see "What does membrane mean?"
    And I should see "What is a cell?" in the "Sam Student" "core_message > Message conversation"

  @javascript @accessibility
  Scenario: On a small screen, the places are at the start of the page
    Given I change window size to "mobile"
    When I am on the "cell" "Activity" page logged in as "student1"
    Then I should see "Get help" in the ".kenda-simple-bar" "css_element"
    And I should see "Text size" in the ".kenda-simple-bar" "css_element"
    And Kenda should have nothing at the bottom of the window
    And the page should meet accessibility standards
    And the ".kenda-simple-bar" "css_element" should meet accessibility standards with "best-practice" extra tests
    And I click on "More" "button" in the ".kenda-simple-bar" "css_element"
    And I should see "Grades" in the "#kenda-panel-more" "css_element"

  Scenario: People who teach keep the full navigation and can open a preview
    Given I am on the "Biology" course page logged in as "teacher1"
    And "body.kenda-simple" "css_element" should not exist
    When I press "See Simple view"
    Then "body.kenda-simple" "css_element" should exist
    And I should see "This is a preview of Simple view"
    And I press "End the preview"
    And "body.kenda-simple" "css_element" should not exist
