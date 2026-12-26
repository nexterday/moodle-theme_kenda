# Kenda

A theme for Moodle, based on Boost. A hobby project, inspired by watching a little kid navigate a Moodle LMS.

> [!IMPORTANT]
> **Make Kenda complete.** The theme works on its own. These plugins add the rest:
>
> - **[Kenda engine](https://github.com/nexterday/moodle-local_kenda)** (`local_kenda`): presets for kids, school, university, training, enterprise and medicine, the Studio, your own links, the inbox and the overviews for teaching and administration
> - **[Next step](https://github.com/nexterday/moodle-block_kenda_nextup)** (`block_kenda_nextup`): a block with what comes next in a course
> - **[Your teachers](https://github.com/nexterday/moodle-block_kenda_instructor)** (`block_kenda_instructor`): a block with the teachers, their office hours and a button to write to them
> - **[Quick links](https://github.com/nexterday/moodle-block_kenda_vault)** (`block_kenda_vault`): a block with links and icons
>
> The blocks need the engine. Install the theme first, then the engine, then the blocks.

**Status:** development version 0.18.1, not ready for production.

![Dashboard with the next step](docs/screenshots/dashboard.png)

## What it does

- **The next step first.** The dashboard starts with what comes next, a line with the next seven days, the courses with their progress
  and the last feedback. Later dates and overdue work are behind a click. If something is not open yet, it says what is missing.
- **A home page and a sign-in page of its own.** The home page starts with the name of the site and the way in, and shows courses as
  lines. The sign-in page has one clear form. What Moodle and other plugins add to both pages stays, and each can be switched off.
- **A goal for the week, if you want one.** Choose how many steps you want to do. Only you see it, and nothing is lost in a week
  that goes differently.
- **What waits for you when you teach.** With the companion plugin `local_kenda`, the dashboard for teaching starts with the work to
  grade and the people to check on, and the one for administration with what is worth a look.
- **Where you are in a course.** One line shows the units, the steps that are done and the open one, and offers the next step as
  soon as this one is finished. A short line of text says when a step or a unit is complete. Nobody is compared with others.
- **A course is a line with stops.** The same line shows the way through a course on the dashboard, on the course page and beside every
  unit. Steps say when they are due.
- **Courses that start with what comes next.** Choose one of three layouts for the site or for a course: units that open one after
  the other, a playlist beside the next step, or a board with columns for now, later and done. The page of the course format always
  follows below, complete.
- **Simple view.** For people who are new to online courses: the next step, and a few places that never move, which are home,
  text size and help. On a phone, they are at the start of the page. **Get help** writes to a teacher and names the page.
  Everything else is under **More**.
- **Pictures, if you want them.** Four small drawings beside the next step, for younger people. They are off on a new site.
- **One place to start from.** A slim rail on the left leads to the dashboard, courses, dates and grades. Everything else in the
  main menu, plugins included, is under **More**. On a phone, the menu button at the top opens all of it.
- **Your own links at the top.** The custom menu of Moodle stays in the bar at the top, with its lists.
- **Nothing in the way.** Nothing of Kenda floats or sticks at the bottom of the window, where forms and plugins have their buttons.
  There are no keyboard shortcuts that could get in the way of others.
- **Spaces for what you do.** People who teach or manage the site can switch between learning, teaching and administration.
  A space is only a view: it never changes what a person may do.
- **Your courses, from anywhere.** The course drawer lists the courses visited last. **Course at a glance** shows the outline,
  the progress and the next dates of a course without leaving the page.
- **Search from anywhere.** Press the button at the top, and type a part of a name. The search finds
  pages of the navigation, tabs, activities of the course, courses, people to write to and, for administrators, pages and settings.
  It also does things: add an activity, open the gradebook, grade an assignment, or turn editing on. People who
  manage the site can purge caches or add a user from there. It only offers what you may
  open or do.
- **Always a way back.** The breadcrumbs start at the first page of the space. On a phone, they are a single step back.
- **Room for the work.** In the **focus view**, an activity has the whole window, with a slim bar that leads back. It only opens
  with its button. Going in and out never loads a tool again, and navigation that an activity adds as a block, such as the one
  of a quiz, stays within reach.
- **Blocks as cards.** Small blocks of the dashboard stand next to each other, all others have the whole width. In activities,
  a button with the number of blocks opens them.
- **Your colours, few settings.** Choose a brand colour, an accent colour, how round the corners are, and the letters. Links get
  a darker shade if the brand colour is hard to read.
- **Quiet exams.** A quiz in Safe Exam Browser or in a full-screen window shows a bar with the name and the ID number of the
  student and the questions in full width. The quiz navigation opens with a button, the text can be larger, and the remaining
  time stays calm until it gets short. Nothing of Kenda leads out of the attempt.
- **Quizzes that say what is coming.** Before an attempt, a card shows the time, the attempts and, once the quiz is open, the number of
  questions.
- **Assignments step by step.** Students see where their work stands, from working on it to feedback, and check it against the
  rubric or marking guide before they hand it in.
- **Forums that stay readable.** Replies can be folded, and posts of teachers have a mark.
- **Building a course without waiting.** Press **Add to the course**, type what you want to add, and choose the place. Hiding,
  showing, indenting and moving show at once and can be undone. If the site does not accept a change, the page goes back and
  says so.
- **Shorter forms.** In the settings of activities and courses, the sections that Moodle keeps closed are behind **More settings**.
- **Reading in comfort.** Pages and books have an outline, the time it takes to read them, and text the way you like it: other
  letters, larger, with more space, or one paragraph at a time.
- **Books that lead on.** Every chapter ends with how far you are and a button to the next one.
- **What is new.** On the page of a course, people who learn can open a list of what was added or changed since their last visit.
- **A check for your course.** For people who build it: old dates, empty sections, hidden items, missing completion rules and pictures
  without a description, each with a link to change it. The check changes nothing.
- **See it as a student.** One click in a course or activity, a clear bar while it lasts, and one click back.
- **Notices.** Tell everybody about the maintenance on Friday, with a start, an end and a button to close. Never during an attempt at a
  quiz.
- **A clear sign-in page.** The login of your organisation can come first, with all other ways below. Help, policies and links of your
  own, such as an accessibility statement, are at the end of every page.
- **A switch for everything.** One page lists all features. A new site works without opening it.
- **Friendly to plugins.** Standard pages keep the structure of Boost, and the rules of Kenda only address its own elements,
  so most plugins should look as they do in Boost. If the navigation of Kenda fails, the page shows the one of Boost.
- **Dark mode.** On Moodle 5.3, Kenda follows the colour mode of Boost if the site allows it.
- **Nothing from outside.** No external fonts, scripts or services.

![Home page with the name of the site, the way in, and the courses as lines](docs/screenshots/home.png)

![Sign-in page with the login of the school first](docs/screenshots/login.png)

![Course page with the next step, the line with all steps, and the units](docs/screenshots/course.png)

![Book with the line of the course, the time to read it and the way on](docs/screenshots/book.png)

![Discussion in a forum, with a mark for the teacher](docs/screenshots/forum.png)

![Assignment with its steps from working on it to feedback](docs/screenshots/assignment.png)

![Site administration, with the companion plugin](docs/screenshots/admin.png)

![Simple view on a phone, with the next step and a picture](docs/screenshots/simple-view.png)

The pictures show a made-up school with made-up people, and all plugins of Kenda.

## Requirements

- Moodle 5.0 to 5.3
- PHP 8.2 or later, as required by your Moodle version
- The Boost theme, which is part of Moodle

## Tested with

In December 2026, with automatic tests and by looking at pictures of the main pages. "Not tested" does not mean that it fails, only that nobody has tried.

| | Tested | Not tested |
| --- | --- | --- |
| Moodle | 5.0.12 and 5.3.2 | 5.1, 5.2 |
| PHP | 8.3 | 8.2, 8.4 |
| Database | MariaDB 11.4, PostgreSQL 17 | MySQL |
| Browser | Firefox 162 with Moodle 5.3, Chromium 156 with Moodle 5.0 and 5.3, both on Linux | Safari, Edge, Chrome on Windows and macOS |
| Device | Windows of the size of a computer and of a phone | Real phones and tablets, the Moodle app |
| Accessibility | The automatic checks of Moodle, on some pages | People with screen readers or other aids |
| Exams | The full-screen window of Moodle | The program Safe Exam Browser |
| AI tools of Moodle | The drawer for pages opens and closes, also on phones and in the focus view | Real answers of an AI service |
| Other plugins | Eleven: two question types, a rule and a report for quizzes, an activity, a course format, a block, three local plugins and an admin tool | All others. Try yours on a copy of your site first |

## Quality

| What | How much (version 0.18.1) |
| --- | --- |
| Unit tests | 273 tests with up to 1,881 checks, on Moodle 5.0 and 5.3 with PostgreSQL |
| Browser tests | 123 scenarios with 1,815 steps in Chrome, on Moodle 5.0 and 5.3 |

Not tested: Safe Exam Browser, real phones, screen readers, and most other plugins. These numbers do not replace a trial on your own site. The [test plan](docs/TEST_PLAN.md) says how to repeat the tests.

## Installation

1. Copy the theme to `theme/kenda` (`public/theme/kenda` in Moodle 5.1 and later).
2. Open **Site administration > Notifications** and follow the steps.
3. Choose Kenda under **Site administration > Appearance > Themes**.

## Settings

**Site administration > Appearance > Themes > Kenda**

| Setting | What it changes |
| --- | --- |
| Features | A switch for each feature, in groups. All are on, except Simple view for everybody and pictures. |
| Brand colour | Buttons, links and active items |
| Accent colour | A second colour, used sparingly |
| Rounded corners | Cards and panels; buttons and fields are a little less round |
| Letters | Those of Moodle, clear and wide ones, or like in a book |
| Background image, login page background image | As in Boost |
| Unneeded blocks | Blocks left out of the "Add a block" menu |
| Focus view | For every activity: whether it has the button |
| Layout of the course page | How courses start that did not choose a layout in their own settings |
| Small blocks | Blocks that share a row on the dashboard |
| What comes first on the sign-in page | One of the logins that your site offers, such as OAuth 2; the form of Moodle until you choose |
| More links at the end of the page | Up to 8, one per line: `Name\|https://example.com` |
| Raw initial SCSS, raw SCSS | Your own variables and rules. They can break any page, so a change needs a tick |

If raw SCSS makes the site unusable, run these on the server, with `scsspre` for the initial SCSS:

```
php admin/cli/cfg.php --component=theme_kenda --name=scss --set=
php admin/cli/purge_caches.php
```

Notices are written on their own page: **Site administration > Appearance > Notices of Kenda**. There is no draft, they show as soon
as they start.

Leave colours, corners and letters empty to use the preset of the companion plugin `local_kenda`, if it is installed. The theme works
without it. With it, the preset can also decide which features are on, and
switch off the quiet time in exams, and the site chooses the entries of the
navigation, how courses start, a bar at the top instead of the rail, links of its own, pinned pages and an inbox. It can also give
Simple view to the courses of some categories or to the members of some cohorts. Its Studio changes most of these settings in a draft,
with a preview and older versions to go back to, and adds a logo.

The "My courses" page is switched off on new sites since Moodle 5.3. The course drawer works without it; its link to all
courses then leads to the course categories.

Whether the login information and the language menu appear during an exam is decided by Moodle, under
**Site administration > Appearance**.

## Privacy

The layout of a course is stored with the course and is part of its backups. When an activity was changed is stored without the
person who did it. Kenda stores these user preferences: the space that a person chose last, the goal for the week, the notices they
closed, the size of the text for exams and Simple view, and how text looks for reading. A question that somebody writes under **Get
help** is a message of Moodle and stays with the other messages. The browser remembers until its tab is closed how much of a course
was done, to notice the next step. What students tick in the list for checking their work is not stored. Preferences for the drawers
and the colour mode belong to Boost.

Versions 0.8 to 0.10 had notes beside the text. They are in a database of the browser and were never sent to the site. Pages, books,
files and links show a message to people who still have some, with a button to save them as a file and then one to delete them.

## Limitations

- **New since the last visit** starts from the visit before a person signed in this time. A change is that somebody saved the settings or
  changed the visibility. New chapters, posts and questions do not count, and neither do changes from before the feature was on, or
  from before a course was restored or copied.
- The check of a course looks at five things. It is not a test for accessibility: it does not look at quiz questions, files, H5P or
  captions, and it cannot say whether a description is good.
- **See it as a student** is the role switch of Moodle. Grades, groups and completion stay those of the teacher.
- Kenda shows the legal links that you give it. It does not know which ones your country asks for.
- Images with places to drop something keep their size when the text gets larger. Boxes for dragged words get the new size on
  the next page of the exam.
- The next step and the progress need completion tracking in the course. Without it, the line only says which activity is open.
- The layouts list up to 150 steps, and link to the unit after that. They are not shown while the course is edited, on the page of a
  single section, or in a course without activities.
- Undo is for the last change since the page was opened. What Moodle deletes is in its recycle bin, if the site has one.
- Course formats that do not use the course editor of Moodle have no window for adding and no undo.
- What is locked for a person and hidden completely by the teacher is not counted before it opens.
- Simple view does not apply to people in courses that they teach, to pages for administration, or while a page is edited. They can
  open a preview under **More**.
- Kenda does not decide who may take an exam, and it does not prevent cheating. It only changes how the page looks. Safe Exam Browser,
  the quiz settings and supervision are for that.
- The settings of the theme have no draft: changes show at once. The Studio of `local_kenda` has one.
- With a brand colour that is nearly black, links in a text look almost like the text, as in Boost on Moodle 5.0. Choose a colour that
  can be told from black.
- Dark mode needs Moodle 5.3, where it is an experiment of Moodle. In it, some questions with words or pictures to drag have light
  letters on a light background, with Boost as well. Kenda does not change what questions look like, so try your exams in dark mode
  first, or leave it off.
- The course drawer lists up to 50 courses, and the look into a course is an extract of long courses.
- Tools that choose their height once, when they load, keep it in the focus view.
- The search does not offer people if the site lets everybody write to everybody (`messagingallusers`): it would be slow on large sites.
- The search looks for names, not for text inside activities, and shows up to eight results of each kind, or five people. Activities
  are found in the course that is open.
- A person who teaches their first course may have to wait up to five minutes, or log in again, to be offered the space for
  teaching.
- The list for checking the work needs a rubric or marking guide that students may see before they are graded.
- The experimental nested view of forums has no marks and no folding.
- The clear letters cover Latin scripts. Other scripts use a font of the device.
- The look of the text is inherited, so content with its own fonts or sizes keeps them. PDF files and pages in frames do, too.
- An entry of the menu at the top that has a list only opens the list, as in Boost. On small screens and in Simple view, the
  links of the menu are in the panel **More**.

- Steps that were done and then undone do not count for the week.

## Contributing and support

See [CONTRIBUTING.md](CONTRIBUTING.md) and [SUPPORT.md](SUPPORT.md). Report security problems as described in
[SECURITY.md](SECURITY.md).

## License

Copyright 2026 [Nexterday](https://github.com/Nexterday). GNU GPL v3 or later, see [LICENSE](LICENSE).
Use at your own risk.

The theme contains the font [Atkinson Hyperlegible Next](https://github.com/googlefonts/atkinson-hyperlegible-next), copyright
2020-2024 The Atkinson Hyperlegible Next Project Authors, under the [SIL Open Font License 1.1](fonts/OFL.txt).
