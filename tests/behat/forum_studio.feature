@theme @theme_kenda
Feature: Read and answer in a discussion
  In order to follow a discussion
  As a person in a course
  I need to know who teaches, to fold replies and to read while I write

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
      | activity | name  | course | idnumber |
      | forum    | Ideas | BIO    | ideas    |
    And the following "mod_forum > discussions" exist:
      | user     | forum | name  | message         |
      | student1 | ideas | Cells | What is a cell? |
    And the following "mod_forum > posts" exist:
      | user     | parentsubject | subject | message          |
      | tutor1   | Cells         | Answer  | A small unit.    |
      | student2 | Answer        | Thanks  | Now I know.      |
      | student1 | Thanks        | Me too  | So do I.         |

  Scenario Outline: Teachers are marked for everybody
    When I am on the "ideas" "Activity" page logged in as "<user>"
    And I follow "Cells"
    Then I should see "Teacher" in the "//article[.//h3[contains(., 'Answer')]][not(.//article[.//h3[contains(., 'Answer')]])]//header[contains(., 'Tam Tutor')]" "xpath_element"
    And ".kenda-forum-teacher" "css_element" should not exist in the "//header[contains(., 'Sky Student')]" "xpath_element"

    Examples:
      | user     |
      | student1 |
      | tutor1   |
      | teacher1 |

  @javascript
  Scenario: I fold replies
    Given I am on the "ideas" "Activity" page logged in as "student1"
    And I follow "Cells"
    When I click on "Hide 2 replies" "button"
    Then I should not see "Now I know."
    And I should see "A small unit."
    And I click on "Show 2 replies" "button"
    And I should see "So do I."

  @javascript
  Scenario Outline: I read the discussion while I write a quick reply
    Given I change window size to "<size>"
    And I am on the "ideas" "Activity" page logged in as "student2"
    And I follow "Cells"
    When I click on "Reply" "link" in the "//div[@data-content='forum-post'][.//h3[contains(., 'Answer')]]" "xpath_element"
    Then I should see "Your reply to" in the ".kenda-forum-dock" "css_element"
    And I set the field "Write your reply..." to "Units of what?"
    And I click on "Reply" "link" in the "//div[@data-content='forum-post'][.//h3[contains(., 'Me too')]]" "xpath_element"
    And ".kenda-forum-dock .kenda-forum-dock" "css_element" should not exist
    And I should see "Me too" in the ".kenda-forum-dock" "css_element"
    And I click on "Cancel" "button" in the ".kenda-forum-dock" "css_element"
    And "body.kenda-forum-replying" "css_element" should not exist
    And I click on "Post to forum" "button" in the "//div[@data-content='forum-post'][.//h3[contains(., 'Answer')]]" "xpath_element"
    And I should see "Units of what?"

    Examples:
      | size   |
      | large  |
      | mobile |

  @javascript @accessibility
  Scenario: The discussion can be used by everybody
    Given I am on the "ideas" "Activity" page logged in as "student2"
    And I follow "Cells"
    When I click on "Reply" "link" in the "//div[@data-content='forum-post'][.//h3[contains(., 'Answer')]]" "xpath_element"
    And I should see "Your reply to" in the ".kenda-forum-dock" "css_element"
    Then the page should meet accessibility standards
