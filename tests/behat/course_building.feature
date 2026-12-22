@theme @theme_kenda
Feature: Building a course takes few steps
  In order to spend my time on the content
  As a teacher
  I need to add, change and undo things without waiting and without long forms

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | tutor1   | Tina      | Tutor    |
      | student1 | Sam       | Student  |
    And the following "courses" exist:
      | fullname  | shortname | enablecompletion | numsections | initsections |
      | Biology   | BIO       | 1                | 2           | 1            |
      | Chemistry | CHE       | 1                | 2           | 1            |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | BIO    | editingteacher |
      | teacher1 | CHE    | editingteacher |
      | tutor1   | BIO    | teacher        |
      | tutor1   | CHE    | teacher        |
      | student1 | BIO    | student        |
    And the following "activities" exist:
      | activity | name   | course | section |
      | page     | First  | BIO    | 1       |
      | page     | Second | BIO    | 1       |
      | page     | Third  | BIO    | 2       |
    And the following config values are set as admin:
      | theme | kenda |

  @javascript
  Scenario: A teacher adds an activity after another one with the keyboard
    Given I am on the "BIO" "Course" page logged in as "teacher1"
    And I turn editing mode on
    When I press "Add to the course"
    And I set the field "Where" to "After First"
    And I set the field "What do you want to add?" to "url"
    And I should not see "Quiz" in the "#kenda-insert-list" "css_element"
    And I press the enter key
    And I set the field "Name" to "Between"
    And I set the field "External URL" to "https://moodle.org"
    And I press "Save and return to course"
    Then the activities of section "1" should be "First, Between, Second"

  @javascript
  Scenario: The key for adding works in the content without the other shortcuts
    Given I am on the "BIO" "Course" page logged in as "teacher1"
    And I turn editing mode on
    When I press the key "/" on the page
    Then "#kenda-panel-insert" "css_element" should not be visible
    And I click on ".course-section-header" "css_element" in the "#section-2" "css_element"
    And I press the key "/" on the page
    And "#kenda-panel-insert" "css_element" should be visible
    And the field "Where" matches value "At the end of Section 2"
    And I set the field "What do you want to add?" to "new section"
    And I press the enter key
    And I should see "New section" in the ".course-content" "css_element"

  @javascript
  Scenario: Changes show at once and can be undone
    Given I am on the "BIO" "Course" page logged in as "teacher1"
    And I turn editing mode on
    When hiding the activity "Second" shows before the site has answered
    Then I should see "Hidden: Second" in the ".kenda-undo" "css_element"
    And I should see "Hidden from students" in the "Second" "activity"
    And I press "Undo"
    And I should not see "Hidden from students" in the "Second" "activity"
    And I open "First" actions menu
    And I click on "Move" "link" in the "First" "activity"
    And I click on "Section 2" "link" in the ".modal-body" "css_element"
    And the activities of section "1" should be "Second"
    And the activities of section "2" should be "First, Third"
    And I should see "Moved: First" in the ".kenda-undo" "css_element"
    And I press "Undo"
    And the activities of section "1" should be "First, Second"
    And I reload the page
    And the activities of section "1" should be "First, Second"
    And the activities of section "2" should be "Third"

  @javascript
  Scenario: The page goes back if the site does not accept a change
    Given I am on the "BIO" "Course" page logged in as "teacher1"
    And I turn editing mode on
    And the site refuses changes on the course page
    When hiding the activity "Second" shows before the site has answered
    Then I should see "This could not be saved" in the ".kenda-undo" "css_element"
    And ".hiddenactivity" "css_element" should not exist in the ".course-content" "css_element"
    And I open "First" actions menu
    And I click on "Move" "link" in the "First" "activity"
    And I click on "Section 2" "link" in the ".modal-body" "css_element"
    And I should see "This could not be saved" in the ".kenda-undo" "css_element"
    And the activities of section "1" should be "First, Second"
    And the activities of section "2" should be "Third"

  @javascript
  Scenario: Shortcuts work on the chosen activity once they are switched on
    Given I am on the "BIO" "Course" page logged in as "teacher1"
    And I turn editing mode on
    When I press the key "j" on the page
    Then ".kenda-chosen" "css_element" should not exist
    And I click on "Keyboard shortcuts" "text" in the ".kenda-tools" "css_element"
    And I click on "[data-action=kenda-keys-toggle]" "css_element"
    And I click on "Keyboard shortcuts" "text" in the ".kenda-tools" "css_element"
    And I press the key "j" on the page
    And I press the key "j" on the page
    And I should see "Second" in the ".kenda-chosen" "css_element"
    And I press the key "h" on the page
    And I should see "Hidden from students" in the "Second" "activity"
    And I press the key "z" on the page
    And I should not see "Hidden from students" in the "Second" "activity"
    And I press the key "d" on the page
    And the activities of section "1" should be "First, Second, Second (copy)"
    And I press the key "x" on the page
    And I should see "1 selected" in the "sticky-footer" "region"
    And I click on "Completion" "button" in the "sticky-footer" "region"
    And I should see "Second"
    And I should not see "Third" in the "region-main" "region"

  @javascript
  Scenario: An empty course says how to start
    Given I am on the "CHE" "Course" page logged in as "teacher1"
    When I click on "Add an activity" "link" in the ".kenda-empty" "css_element"
    Then "#kenda-panel-insert" "css_element" should be visible
    And I should see "Quiz" in the "#kenda-insert-list" "css_element"
    And I log out
    And I am on the "CHE" "Course" page logged in as "tutor1"
    And ".kenda-empty" "css_element" should not exist
    And I am on the "BIO" "Course" page logged in as "student1"
    And ".kenda-tools" "css_element" should not exist

  @javascript
  Scenario: The rest of a long form is behind a button
    Given I am on the "First" "page activity editing" page logged in as "teacher1"
    When "#id_modstandardelshdr" "css_element" should not be visible
    And I click on "More settings" "button"
    And "#id_modstandardelshdr" "css_element" should be visible
    And I am on the "Third" "page activity editing" page
    And "#id_modstandardelshdr" "css_element" should not be visible
    And I expand all fieldsets
    And I set the field "ID number" to "third"
    And I press "Save and return to course"
    And I am on the "Third" "page activity editing" page
    And I expand all fieldsets
    Then the field "ID number" matches value "third"

  @javascript
  Scenario: The search offers actions and switches editing on
    Given I am on the "BIO" "Course" page logged in as "teacher1"
    When I press the ctrl k key
    And I should see "Open the gradebook" in the "#kenda-palette-list" "css_element"
    And I set the field "Search for a page, a course or an activity" to "turn editing"
    And I click on "Turn editing on" "link" in the "#kenda-palette-list" "css_element"
    Then I should see "Add to the course"

  @javascript @accessibility
  Scenario: The tools can be used by everybody
    Given I am on the "BIO" "Course" page logged in as "teacher1"
    And I turn editing mode on
    When hiding the activity "Second" shows before the site has answered
    Then the ".kenda-undo" "css_element" should meet accessibility standards
    And the ".kenda-tools" "css_element" should meet accessibility standards
    And I press "Add to the course"
    And I should see "Quiz" in the "#kenda-insert-list" "css_element"
    And the "#kenda-panel-insert" "css_element" should meet accessibility standards
