# Kenda

A theme for Moodle, based on Boost. A hobby project, inspired by watching a little kid navigate a Moodle LMS.

**Status:** development version 0.10.0, not ready for production.

![Dashboard with the next step](docs/screenshots/dashboard.png)

## What it does

- **The next step first.** The dashboard starts with what comes next, the dates of the week, the courses with their progress and
  the last feedback. If something is not open yet, it says what is missing.
- **Where you are in a course.** One line shows the units, the steps that are done and the open one, and offers the next step as
  soon as this one is finished. A short line of text says when a step or a unit is complete. Nobody is compared with others.
- **Courses that start with what comes next.** Choose one of three layouts for the site or for a course: units that open one after
  the other, a playlist beside the next step, or a board with columns for now, later and done. The page of the course format always
  follows below, complete.
- **Simple view.** For people who are new to online courses: the next step, and a few places that never move, which are home,
  text size, listening and help. **Get help** writes to a teacher and names the page. Everything else is under **More**.
- **One place to start from.** A slim rail on the left, or a bar at the bottom of a phone, leads to the dashboard, courses,
  dates and grades. Everything else in the main menu, plugins included, is under **More**.
- **Spaces for what you do.** People who teach or manage the site can switch between learning, teaching and administration.
  Press Alt+1, Alt+2 or Alt+3, or use the buttons. A space is only a view: it never changes what a person may do.
- **Your courses, from anywhere.** The course drawer lists the courses visited last. **Course at a glance** shows the outline,
  the progress and the next dates of a course without leaving the page.
- **Search from anywhere.** Press Ctrl+K (Cmd+K on a Mac) or the button at the top, and type a part of a name. The search finds
  pages of the navigation, tabs, activities of the course, courses, people to write to and, for administrators, pages and settings.
  It also does things: add an activity, open the gradebook, grade an assignment, or turn editing on. It only offers what you may
  open or do.
- **Always a way back.** The breadcrumbs start at the first page of the space. On a phone, they are a single step back.
- **Room for the work.** In the **focus view**, an activity has the whole window, with a slim bar that leads back. External
  tools, H5P and SCORM packages open in it by themselves; all other activities have a button. Going in and out never loads a
  tool again, and navigation that an activity adds as a block, such as the one of a quiz, stays within reach.
- **Blocks as cards.** Small blocks of the dashboard stand next to each other, all others have the whole width. In activities,
  a button with the number of blocks opens them.
- **Your colours, few settings.** Choose a brand colour, an accent colour and how round the corners are.
- **Quiet exams.** A quiz in Safe Exam Browser or in a full-screen window shows a bar with the name and the ID number of the
  student and the questions in full width. The quiz navigation opens with a button, the text can be larger, the remaining time
  stays calm until it gets short, and questions with a drawing area can fill the window. Nothing of Kenda leads out of the
  attempt.
- **Quizzes that say what is coming.** Before an attempt, a card shows the number of questions, the time and the attempts.
- **Assignments step by step.** Students see where their work stands, from working on it to feedback, and check it against the
  rubric or marking guide before they hand it in.
- **Forums that stay readable.** Replies can be folded, posts of teachers have a mark, and a quick reply stays at the bottom of
  the window while you read on.
- **Building a course without waiting.** Press / in the content, type what you want to add, and choose the place. Hiding, showing,
  indenting and moving show at once and can be undone. If the site does not accept a change, the page goes back and says so.
- **Shorter forms.** In the settings of activities and courses, the sections that Moodle keeps closed are behind **More settings**.
- **Keys for quizzes, grading, books and courses.** Choose answers and rubric levels with the number keys, and go to the next page, person
  or chapter without the mouse. They are off until you turn them on under **Keyboard shortcuts**.
- **Reading in comfort.** Pages and books have an outline, the time it takes to read them, and text the way you like it: other
  letters, larger, with more space, or one paragraph at a time. On devices with a voice for the language, you can listen.
- **Notes beside the text.** Write while you read a page, book, file or link. Notes stay in your browser; save them as a file or
  print them.
- **Books that lead on.** Every chapter ends with how far you are and a button to the next one.
- **Friendly to plugins.** Standard pages keep the structure of Boost, and the rules of Kenda only address its own elements,
  so plugins look the way they were made. If the navigation of Kenda fails, the page shows the one of Boost.
- **Dark mode.** On Moodle 5.3, Kenda follows the colour mode of Boost if the site allows it.
- **Nothing from outside.** No external fonts, scripts or services.

![Course page with the line that shows the place](docs/screenshots/course.png)

![Quiz attempt in a full-screen window](docs/screenshots/exam.png)

## Requirements

- Moodle 5.0 to 5.3
- PHP 8.2 or later, as required by your Moodle version
- The Boost theme, which is part of Moodle

## Installation

1. Copy the theme to `theme/kenda` (`public/theme/kenda` in Moodle 5.1 and later).
2. Open **Site administration > Notifications** and follow the steps.
3. Choose Kenda under **Site administration > Appearance > Themes**.

## Settings

**Site administration > Appearance > Themes > Kenda**

| Setting | What it changes |
| --- | --- |
| Brand colour | Buttons, links and active items |
| Accent colour | A second colour, used sparingly |
| Rounded corners | Cards and panels; buttons and fields are a little less round |
| Background image, login page background image | As in Boost |
| Unneeded blocks | Blocks left out of the "Add a block" menu |
| Focus view | For every activity: opens by itself, always or only with a large tool, has a button, or is off |
| Clearer activities | Whether quizzes, assignments, forums, things to read, the building of courses, and long forms have the additions of Kenda |
| Layout of the course page | How courses start that did not choose a layout in their own settings |
| Next step on the dashboard | Whether people who learn see it above the blocks |
| Say when a step is done | The short line of text after a step or a unit |
| Simple view | For everybody who learns on the site; off until you turn it on |
| Small blocks | Blocks that share a row on the dashboard |
| Raw initial SCSS, raw SCSS | Your own variables and rules |

Leave colours and corners empty to use the preset of the companion plugin `local_kenda`, if it is installed. The theme works
without it. With it, the preset can also switch off the quiet time and the larger work area in exams, and the site chooses
the entries of the navigation, how courses start, a bar at the top instead of the rail, links of its own, pinned pages and an inbox. It can also
give Simple view to the courses of some categories or to the members of some cohorts.

The "My courses" page is switched off on new sites since Moodle 5.3. The course drawer works without it; its link to all
courses then leads to the course categories.

Whether the login information and the language menu appear during an exam is decided by Moodle, under
**Site administration > Appearance**.

## Privacy

The layout of a course is stored with the course and is part of its backups. Kenda stores these user preferences: the space that a person chose last, the size of the text for exams and Simple view,
whether the keyboard shortcuts are on, and how text looks for reading. Notes are kept in a database of the browser and never
sent to the site, so they are not part of data exports or backups of the site. People who share a user account of a computer
could find them with the tools of the browser. Listening only uses voices that work on the device itself. A question that
somebody writes under **Get help** is a message of Moodle and stays with the other messages. The browser remembers until its
tab is closed how much of a course was done, to notice the next step. What students tick in the list for checking their work is
not stored. Preferences for the drawers and the colour mode belong to Boost. The browser remembers until its tab is closed for
which activities you left the focus view.

## Limitations

- Images with places to drop something keep their size when the text gets larger. Boxes for dragged words get the new size on
  the next page of the exam.
- The next step and the progress need completion tracking in the course. Without it, the line only says which activity is open.
- The layouts list up to 150 steps, and link to the unit after that. They are not shown while the course is edited, on the page of a
  single section, or in a course without activities.
- Undo is for the last change since the page was opened. What Moodle deletes is in its recycle bin, if the site has one.
- Course formats that do not use the course editor of Moodle have no window for adding, no undo and no keyboard shortcuts.
- What is locked for a person and hidden completely by the teacher is not counted before it opens.
- Simple view does not apply to people in courses that they teach, to pages for administration, or while a page is edited. They can
  open a preview under **More**.
- Kenda does not decide who may take an exam. That is the job of Safe Exam Browser and the quiz settings.
- Dark mode needs Moodle 5.3.
- A plugin with a floating button at the bottom of the page can cover a part of the bar on phones. The menu button at the top
  has the same entries.
- The course drawer lists up to 50 courses, and the look into a course is an extract of long courses.
- Tools that choose their height once, when they load, keep it in the focus view.
- The search looks for names, not for text inside activities, and shows up to eight results of each kind, or five people. Activities
  are found in the course that is open.
- A person who teaches their first course may have to wait up to five minutes, or log in again, to be offered the space for
  teaching.

- The list for checking the work needs a rubric or marking guide that students may see before they are graded.
- The experimental nested view of forums has no marks and no folding.
- Notes do not move to another browser or device. Guests, and administrators who are logged in as somebody else, have none.
- The clear letters cover Latin scripts. Other scripts use a font of the device.
- The look of the text is inherited, so content with its own fonts or sizes keeps them. PDF files and pages in frames do, too.
- The keyboard shortcuts are not part of exams in Safe Exam Browser or in a full-screen window.

## Roadmap

- Start pages for people who teach or manage: what waits for them, and who needs help

## Contributing and support

See [CONTRIBUTING.md](CONTRIBUTING.md) and [SUPPORT.md](SUPPORT.md). Report security problems as described in
[SECURITY.md](SECURITY.md).

## License

Copyright 2026 [Nexterday](https://github.com/Nexterday). GNU GPL v3 or later, see [LICENSE](LICENSE).
Use at your own risk.

The theme contains the font [Atkinson Hyperlegible Next](https://github.com/googlefonts/atkinson-hyperlegible-next), copyright
2020-2024 The Atkinson Hyperlegible Next Project Authors, under the [SIL Open Font License 1.1](fonts/OFL.txt).
