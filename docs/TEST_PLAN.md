# Test plan

Tester: ______  Date: ______  Version: ______  Moodle: ______  Browser and device: ______

## Setup

- Moodle 5.0 to 5.3 with Kenda as the theme of the site. For most cases without `local_kenda`, for the cases marked **with companion**
  with it
- A second browser window with the Boost theme, to compare: add `?theme=boost` to the address and allow themes in the address under
  **Appearance > Advanced theme settings**

| Test data | |
| --- | --- |
| Course "Arts & Crafts" | 6 sections, 25 activities, completion on, start page of Moodle |
| Course with a name of 120 characters | for lines that break |
| Student Lena, student Noah | Noah has completed nothing |
| Teacher, non-editing teacher, manager | |
| A book with 8 chapters, a forum with 20 replies, a quiz with 40 questions, an assignment with a rubric | |

## Automatic tests

| What | Command from the Moodle root |
| --- | --- |
| Unit tests | `vendor/bin/phpunit --testsuite theme_kenda_testsuite` |
| Browser tests | `php admin/tool/behat/cli/run.php --tags=@theme_kenda` |
| Styles and scripts | `npx grunt --root=theme/kenda` |

After a change of styles, run `admin/tool/behat/cli/init.php` again. The test site keeps the old styles otherwise.

## Short round

- [ ] TP-01 Dashboard as Lena: the next step is on top and its button leads to it.
- [ ] TP-02 Complete the step. The line of the course moves on and offers the next one.
- [ ] TP-03 Open the search at the top, type "arts". The course is offered. Type "gradebook" as a student: nothing is offered.
- [ ] TP-04 Open the book, go to the last chapter. Every chapter says how far it is.
- [ ] TP-05 Start the quiz, open another page of it, submit. No element of Kenda leads out of the attempt.
- [ ] TP-06 As a teacher, turn editing on, add a page with **Add to the course**, hide it, undo.
- [ ] TP-07 **See it as a student** and back with one click.
- [ ] TP-08 Phone, 390 pixels wide: dashboard, course, forum, grades. Nothing has to be scrolled sideways except wide tables.
- [ ] TP-09 Dark mode on Moodle 5.3: the same four pages, all texts are readable.
- [ ] TP-10 Switch to Boost and back. Courses and blocks are where they were.

## Learning

- [ ] TP-20 Each of the three layouts of a course, for Lena in the middle of the course, for Noah at the start, and with everything done.
- [ ] TP-21 A step that opens tomorrow: the dashboard says what is missing instead of offering a dead link.
- [ ] TP-22 Goal for the week: set 3, complete 3, wait for the new week. Nobody else sees it.
- [ ] TP-23 Assignment: write, submit, get feedback. The steps on top are right at every point.
- [ ] TP-24 Fold and unfold replies in the forum, answer in the middle, use the browser's back button.
- [ ] TP-25 Larger letters and one paragraph at a time in a page. The choice is still there after a new login.
- [ ] TP-26 Simple view on a phone: the places stay where they are on every page, **Get help** names the page.

## Teaching

- [ ] TP-30 Move an activity with the mouse and with the keyboard, then reload. The order is the same.
- [ ] TP-31 Turn off the network and hide an activity. The page goes back and says so.
- [ ] TP-32 The check for the course finds an old date, an empty section and a picture without description.
- [ ] TP-33 The non-editing teacher sees no buttons to edit.

## Administration

- [ ] TP-40 Turn off each group of features once. The page falls back to what Boost shows.
- [ ] TP-41 A very light brand colour: links are darker and still readable.
- [ ] TP-42 Raw SCSS with a mistake: the site stays usable, or can be repaired with the two commands under "Settings" in the [reference](reference.md#settings).
- [ ] TP-43 A notice from now until in five minutes. It appears, can be closed, stays closed, and never shows in a quiz.
- [ ] TP-44 **With companion**: the preset decides about the features, and an own choice wins.

## Accessibility

- [ ] TP-50 Dashboard, course and quiz only with the keyboard. The focus is always visible and is never lost behind a drawer.
- [ ] TP-51 The same with a screen reader: headings in order, buttons with names, a finished step is announced.
- [ ] TP-52 Zoom to 400% in a window of 1280 pixels.
- [ ] TP-53 System setting for less movement: nothing slides.

## Exams

- [ ] TP-60 A quiz with 40 questions in a full-screen window: name, ID number, navigation, larger text, remaining time.
- [ ] TP-61 The same in Safe Exam Browser. No link leads out, reloading keeps the answers.

## Real test

1. A copy of a real site with all of its plugins.
2. Open the 30 most visited kinds of pages in Boost and in Kenda, at 390, 768, 1366 and 1920 pixels.
3. For each difference decide: wanted, or a fault. Look at buttons of plugins at the bottom and at wide tables.
4. Five people work with it for a week. Ask what they did not find.
5. Pass: no function of Moodle or of a plugin is missing or covered.

## Figures

| Version | What | Value |
| --- | --- | --- |
| 0.18.1 | Behat scenarios with Chrome, Moodle 5.3 and PostgreSQL | 123 scenarios, 1815 steps |

## Tracing a problem

- First look at the same page in Boost. If it is wrong there, too, the cause is somewhere else.
- Old colours after a change: Moodle builds the stylesheet in the background. Purge the caches, and wait for a minute.
- A button does nothing: read the browser console. A message that names `theme_kenda/` belongs in the report.
- The navigation of Boost appears instead of that of Kenda: developer debugging shows the error that caused it.
- A report needs the page, the width of the window, the role, light or dark mode, and the format of the course.
