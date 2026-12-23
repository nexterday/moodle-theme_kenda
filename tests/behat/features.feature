@theme @theme_kenda
Feature: Features that a site can switch on and off
  In order to give everybody what helps them
  As an administrator
  I need notices, a check for courses, a view as a student and a list of what is new, each with a switch

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | tutor1   | Tam       | Tutor    |
      | student1 | Sam       | Student  |
    And the following "courses" exist:
      | fullname | shortname | enablecompletion | numsections | initsections |
      | Biology  | BIO       | 1                | 2           | 1            |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | BIO    | editingteacher |
      | tutor1   | BIO    | teacher        |
      | student1 | BIO    | student        |
    And the following "activities" exist:
      | activity | name          | course | section | completion | visible |
      | page     | Look at cells | BIO    | 1       | 1          | 1       |
      | page     | Answers       | BIO    | 1       | 1          | 0       |
    And the following config values are set as admin:
      | theme | kenda |

  Scenario: An administrator writes a notice, and people close it
    Given I log in as "admin"
    And I visit "/theme/kenda/notices.php"
    And I should see "There are no notices."
    When I follow "Write a notice"
    And I should see "There is no draft"
    And I set the following fields to these values:
      | Message | Maintenance on Friday |
      | Kind    | Important             |
    And I press "Save changes"
    Then I should see "Shown now" in the "Maintenance on Friday" "table_row"
    And I log out
    And I should not see "Maintenance on Friday"
    And I log in as "student1"
    And I should see "Important:" in the ".kenda-notices" "css_element"
    And I should see "Maintenance on Friday" in the ".kenda-notices" "css_element"
    And I press "Close: Maintenance on Friday"
    And I should not see "Maintenance on Friday"
    And I am on "Biology" course homepage
    And I should not see "Maintenance on Friday"

  @javascript @accessibility
  Scenario: Closing a notice does not load the page again
    Given I log in as "admin"
    And I visit "/theme/kenda/notices.php"
    And I follow "Write a notice"
    And I set the following fields to these values:
      | Message  | The library is open |
      | Visitors | 1                   |
    And I press "Save changes"
    And I follow "Write a notice"
    And I set the field "Message" to "Exams start on Monday"
    And I press "Save changes"
    And the "region-main" "region" should meet accessibility standards
    And I am on the "BIO" "course editing" page
    And the ".kenda-notices" "css_element" should meet accessibility standards
    And Kenda should have nothing at the bottom of the window
    When I set the field "Course full name" to "Not saved yet"
    And I press "Close: Exams start on Monday"
    Then I should not see "Exams start on Monday"
    And the field "Course full name" matches value "Not saved yet"
    And the focused element is "Close: The library is open" "button"
    And I am on site homepage
    And I should see "The library is open"
    And I should not see "Exams start on Monday"

  Scenario: A teacher sees the course as a student and goes back
    Given I am on the "Look at cells" "page activity" page logged in as "teacher1"
    When I press "See it as a student"
    Then I should see "You see this course as: Student."
    And I should see "Look at cells"
    And I am on "Biology" course homepage
    And I should not see "Answers"
    And "See it as a student" "button" should not exist
    And I press "Back to my own role"
    And I should see "Answers"
    And I should not see "You see this course as"

  @javascript @accessibility
  Scenario: A teacher checks the course and changes what was found
    Given I am on the "BIO" "Course" page logged in as "teacher1"
    When I click on "Check this course" "link"
    Then I should see "2 things to look at"
    And the "region-main" "region" should meet accessibility standards
    And I should see "Section 2" in the "[data-check=sections]" "css_element"
    And I click on "Edit Answers" "link" in the "[data-check=hidden]" "css_element"
    And I expand all fieldsets
    And I set the field "Availability" to "Show on course page"
    And I press "Save and return to course"
    And I click on "Check this course" "link"
    And I should see "1 thing to look at"

  Scenario Outline: The tools for teaching fit the role in the course
    When I am on the "BIO" "Course" page logged in as "<user>"
    Then "Check this course" "link" <check> exist
    And "See it as a student" "button" <view> exist

    Examples:
      | user     | check      | view       |
      | admin    | should     | should     |
      | teacher1 | should     | should     |
      | tutor1   | should not | should not |
      | student1 | should not | should not |

  @javascript @accessibility
  Scenario: A student finds what changed since the last visit
    Given the following "last access times" exist:
      | user     | course | lastaccess     |
      | student1 | BIO    | ##yesterday##  |
    And I am on the "Look at cells" "page activity editing" page logged in as "teacher1"
    And I press "Save and return to course"
    And ".kenda-new" "css_element" should not exist
    And I log out
    When I am on the "BIO" "Course" page logged in as "student1"
    And I click on "New since your last visit: 1" "text"
    Then I should see "Look at cells" in the ".kenda-new" "css_element"
    And the ".kenda-new" "css_element" should meet accessibility standards

  @javascript @accessibility
  Scenario: An administrator switches features off on one page
    Given I log in as "admin"
    And I visit "/admin/settings.php?section=themesettingkenda"
    And I click on "Features" "link"
    And I should see "Everything that Kenda adds"
    And the "region-main" "region" should meet accessibility standards
    When I set the following fields to these values:
      | See it as a student | 0 |
      | Check this course   | 0 |
    And I press "Save changes"
    And I should see "Changes saved"
    And the field "See it as a student" matches value "0"
    And I am on "Biology" course homepage
    Then "Check this course" "link" should not exist
    And "See it as a student" "button" should not exist

  @javascript @accessibility
  Scenario: The links of the site are at the end of the page and on the sign-in page
    Given the following config values are set as admin:
      | footerlinks | Accessibility statement\|https://example.com/a | theme_kenda |
    When I am on the "BIO" "Course" page logged in as "student1"
    Then I should see "Accessibility statement" in the ".kenda-footer" "css_element"
    And the ".kenda-footer" "css_element" should meet accessibility standards
    And Kenda should have nothing at the bottom of the window
    And I log out
    And I visit "/login/index.php"
    And I should see "Accessibility statement"

  @javascript @accessibility
  Scenario: The login of the organisation comes first on the sign-in page
    Given the following config values are set as admin:
      | auth           | shibboleth     |                 |
      | user_attribute | mail           | auth_shibboleth |
      | login_name     | School account | auth_shibboleth |
      | auth_logo      |                | auth_shibboleth |
      | signinmain     | School account | theme_kenda     |
    When I visit "/login/index.php"
    Then I should see "Sign in with School account" in the ".kenda-signin" "css_element"
    And I should see "Other ways to sign in"
    And the page should meet accessibility standards
    And I set the field "Username" to "student1"
    And I set the field "Password" to "student1"
    And I press "Log in"
    And I should see "Sam"

  @javascript
  Scenario: Raw SCSS needs a tick, and says so on every tab
    Given I log in as "admin"
    And I visit "/admin/settings.php?section=themesettingkenda#theme_kenda_advanced"
    And I set the field "s_theme_kenda_scss" to "body { outline: 0; }"
    When I press "Save changes"
    Then I should see "Raw SCSS: This was not saved."
    And I click on "Advanced settings" "link"
    And I set the field "s_theme_kenda_scss" to "body { outline: 0; }"
    And I set the field "id_s_theme_kenda_scss_confirm" to "1"
    And I press "Save changes"
    And I should see "Changes saved"
