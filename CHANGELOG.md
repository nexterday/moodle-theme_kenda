# Changelog

## 0.18.1 (2026-12-25)

- Long names of courses and activities no longer make the dashboard or the line of a course wider than the window. On tablets, the
  dashboard was also too wide with short names.
- The site has an icon in the tab of the browser again if nobody has set one. It is the one that comes with Moodle.
- **Get help**: the button to send is easy to see, and a long name of a page wraps.
- **Focus view** and **Blocks** have the colour of links in the dark mode, too, so they are easy to read.
- On phones, the bar for reading no longer covers the links to the previous and the next activity.
- The mark for "Now" on the line of a course is no longer partly covered by the next stop.
- In the search, the name of a course beside a long result no longer breaks after every letter.
- The links at the end of a page and the tools for editing a course are in line with the heading, the place in the course wraps without
  an indent, and the link to the start page is large enough to tap.
- In a low window, the word "Dashboard" in the menu at the side no longer breaks before its last letter.
- The dashboard reads the grade settings of all courses at once, so it is faster for people with many courses.

## 0.18.0

- The sign-in page has a design of its own: a panel with the name of the site and the lines of its courses, beside a form with large fields. New accounts and lost passwords use it, too. A background image for the sign-in page takes the place of the lines.
- The home page of the site starts with its name, its summary and the way in.
- Courses on the home page and in the categories are lines with a stop, and not boxes.
- Both pages can be switched off with the other features.

## 0.17.0

- The dashboard for people who learn needs two database reads less.
- The mark of teachers in a forum uses the word of the preset, if `local_kenda` has one.
- The sign-in page also keeps the name and the logo of the site on older versions of Moodle when another login comes first.
- Tested with the drawer for the AI tools of Moodle on 5.0 and 5.3.

## 0.16.0

- **A look of its own**: a course is a line with stops, on the dashboard, on the course page, beside each unit and for progress. Strong
  and thin lines keep areas apart instead of boxes and shadows.
- **Course page**: the place, the next step and the line with all steps are one header. Units show their own steps, and steps say when
  they are due, unless the course hides dates.
- **Dashboard**: the next seven days as a line, "Today" and "Tomorrow", and later dates and overdue work behind a click.
- In exams, a logo takes the place of the name of the site, which stays there for screen readers.
- In dark mode, the entries of lists are no longer underlined.
- **Warnings beside choices**: raw SCSS, colours that are hard to read, settings without a draft, Simple view for everybody, and courses
  that do not track completion. Each says "Note", "Warning" or "Danger" in words, and stays as long as the choice does.
- A change of the raw SCSS needs a tick, and the page says how to take it back on the server.
- On Moodle 5.0 to 5.2, the settings say that there is no dark mode.
- On phones, the bar for reading no longer covers the drawers for messages and AI.
- Two status checks: whether the site has SCSS of its own, and whether `local_kenda` is too old for the theme.
- The number of questions of a quiz only shows once the quiz is open, and not to guests.
- The last grade on the dashboard respects that a course hides grades in the user report.
- **Get help** respects who may see profiles, and groups with hidden members.
- The search leaves people out if everybody on the site can write to everybody, because that search can be slow.
- **Get help** says who reads the message, and undo says what it is for.

## 0.15.0

- **Pictures beside the next step**: four small drawings for the dashboard of people who learn. Off until the site or its preset wants
  them. They are decorations, so screen readers skip them.

## 0.14.0

- **Features**: one page in the settings with a switch for everything that Kenda adds. A feature follows the preset of the site until
  somebody decides something else.
- **New since the last visit**: people who learn see what was added or changed in a course.
- **Check this course**: people who build a course find old dates, empty sections, hidden items, missing completion rules and pictures
  without a description.
- **See it as a student**: one click there and one back, with a bar that says so.
- **Notices** of the site with a start, an end and a button to close, also for visitors.
- The login of the organisation can come first on the sign-in page.
- Links to help, policies and data retention at the end of pages, and links of the site's own.
- The hook `theme_kenda\hook\feature_defaults` lets plugins choose which features are on.

## 0.13.0

- **Letters**: a setting for the font of the whole site, from the site itself or the device.
- Links get a darker shade if the brand colour is hard to read on white.
- The search offers actions for administration: add a user or a course, purge caches, maintenance mode, updates, and install a plugin.
- The hook `theme_kenda\hook\build_logo` lets plugins choose the logo for a page, and `shell_config` has the option `above` for something
  between the header and the content.

## 0.12.0

- **Your week**: people who learn can choose how many steps they want to do in a week, and see how many are done. Only they see it.
  There is no history and nothing to lose. The setting **Goal for the week** switches it off.
- With `local_kenda`, the dashboard of people who teach or manage starts with an overview.
- The hook `theme_kenda\hook\build_home` lets plugins add an overview to the dashboard for teaching and administration.
- `shell_config` has the option `cards` for what comes below the next step.

## 0.11.0

- The custom menu of the site is in the bar at the top again, with its lists. On small screens and in Simple view, its links are in
  the panel **More**. Entries of plugins stay in **More**, and nothing is listed twice.
- On small screens, the menu button at the top opens everything, and the bar at the bottom is gone. Simple view has its places at the
  start of the page.
- Nothing of Kenda floats or sticks at the bottom of the window any more. The buttons of quizzes and exams and the quick reply of
  forums are where Moodle has them. After a change on a course page, a notification of Moodle offers to undo it.
- Removed: all keyboard shortcuts, **Listen**, the notes beside the text, and the larger work area in exams. People who took notes
  see a message that lets them save the notes as a file and delete them.
- The focus view only opens with its button.
- `shell_config` has the option `menu` for links in the bar at the top, and `shell_item` has `children` and `newtab`. The option
  `stagemodes` and `exam_config::$expandcanvas` are gone.

## 0.10.0

- Three layouts for the start of a course page: **Units**, **Playlist** and **Board**. The setting **Layout of the course page** is for
  the site, and every course can choose its own. The choice is part of backups. The page of the course format follows below.
- **Add to the course**: a window that finds activities by name and puts them in a chosen place. The key / opens it in the content of
  the course.
- Showing, hiding, indenting and moving activities and sections shows at once, and the last change can be undone. If the site does
  not accept a change, the page goes back to how it was.
- The bar for changing several activities has the button **Completion**.
- Keyboard shortcuts for building a course, off until a person turns them on.
- An empty course says how to start: add something, copy from another course, or choose the format.
- Long forms start with the sections that are open. All others are behind **More settings**.
- The search offers what a person can do, the activities opened last, and people to write to.
- What an activity is waiting for looks like a label.
- `shell_config` has the option `courselayout` and the features `courseline`, `coursenext` and `quickadd` for plugins.

## 0.9.0

- The dashboard starts with the next step for people who learn, then the dates of the week, the courses with their progress and the
  last feedback. Courses in which everything open is done say what the next step waits for.
- Courses, activities and the grades in a course have a line with the units, the steps and the place of the person. As soon as an
  activity is done, it offers the next one. During an attempt of a quiz it is not there.
- A short line of text when a step or a unit is complete. It respects reduced motion and can be switched off.
- **Simple view** for people who learn, off until the site turns it on: next step, few fixed places, text size, listening
  and **Get help** with a message to a teacher. People who teach or manage can open a preview.
- Blocks are cards. Small ones share a row on the dashboard, the setting **Small blocks** says which. Activities have a button
  with the number of blocks for their drawer.
- `shell_config` has the options `simple` and `simplepreview` for plugins, and pages have a class for their kind, such as
  `kenda-pattern-list`.

## 0.8.0

- Pages and books have a bar with an outline or the chapters, the time for reading, and choices for the text: letters, size, space
  between lines, and one paragraph at a time. The choices are user preferences.
  The clear letters are the font Atkinson Hyperlegible Next, which comes with the theme.
- **Listen** reads the text aloud on devices with a voice for its language. Voices that need a service are not used.
- **Notes** beside pages, books, files and links. They stay in the browser and can be saved as a Markdown file or printed.
- Chapters of a book end with the progress and a button to the next chapter, or back to the course. The arrow keys turn the
  pages for people who use the keyboard shortcuts.
- New choice for pages, books, files and links under **Clearer activities**.

## 0.7.0

- Quizzes: a card with the number of questions, the time and the attempts before an attempt starts.
- Assignments: the steps from working on it to feedback, and a list for checking the work against the rubric or marking guide on
  the page for handing it in. Ticks are not stored.
- Forums: replies can be folded, posts of people who can see all grades of the forum have the mark **Teacher**, and the quick reply
  stays at the bottom of the window.
- Keyboard shortcuts for attempts and for grading, off until a person turns them on: 1 to 9 choose an answer or a rubric level, F
  flags a question, N and P change the page, J and K the person, and Ctrl+Enter (Cmd+Enter on a Mac) saves and shows the next one.
- New setting **Clearer activities** to switch these additions off for quizzes, assignments or forums.

## 0.6.0

- **Search** in the bar at the top, or with Ctrl+K (Cmd+K on a Mac): the navigation, pinned pages, the tabs of the page and
  the menu of the person, activities of the course, courses, and pages and settings of the site administration. It only finds
  what a person may open, and works in the focus view too. Exams do not have it.
- `shell_config` has the new feature `commandpalette` for plugins that switch the search off.
- In a low window, the list at the side scrolls and leaves the corner at the bottom to the floating buttons of plugins.
- Entries of the navigation that belong to a page, such as the inbox of `local_kenda`, are marked when that page is open.

## 0.5.0

- Exams have the whole width for the questions. The quiz navigation opens with the button **Questions** in the bar, which also
  counts the flagged questions.
- The remaining time has quiet colours until ten minutes are left, changes again at two minutes, and is announced to screen
  readers at both moments unless it is hidden.
- Larger and smaller text in exams. The choice is a user preference, so it is the same on every page and computer.
- **Larger work area** for questions with a drawing area or an embedded tool. Answers are kept and tools are not loaded again.
- The buttons to the previous and the next page stay in view.
- New hook `theme_kenda\hook\build_exam` for plugins that switch the quiet time or the larger work area off.

## 0.4.0

- Focus view for activities: the navigation steps aside, and a slim bar has the way back to the course, **Course at a glance**
  and the button to leave. Tools in frames are not loaded again.
- External tools, H5P and SCORM packages open in it by themselves. A setting changes that for every activity.
- Alt+1, Alt+2 and Alt+3 do nothing in the focus view, so that they do not lead away from the work in a tool.
- `shell_config` has the new value `stagemodes` for plugins that choose which activities open in the focus view.

## 0.3.0

- New navigation: a rail on large screens, a bar at the bottom of small ones, and a **More** panel with everything else that is
  in the main menu.
- Spaces for learning, teaching and administration, offered to the people they are of use to. Alt+1, Alt+2 and Alt+3 switch
  between them.
- Course drawer with the courses visited last, and **Course at a glance** with the outline, progress and next dates.
- Breadcrumbs with a link to the start of the space and, on small screens, one step back.
- Languages that are written from right to left get the complete styles, also on the page for exams.
- New hook `theme_kenda\hook\build_shell` for plugins that change the navigation.

## 0.2.0

- Brand colour, accent colour and rounded corners can stay empty. They then come from the preset of the companion plugin
  `local_kenda`, or from the defaults of Kenda.
- New hook `theme_kenda\hook\site_tokens` for plugins that provide the colours and corners of the site.

## 0.1.0

- Kenda as a child theme of Boost for Moodle 5.0 to 5.3. Standard pages keep the structure of Boost.
- Settings for the brand colour, an accent colour, rounded corners, background images and your own SCSS.
- Page for quizzes in Safe Exam Browser or in a full-screen window: a bar with the name and the ID number of the student,
  the quiz navigation and no links out of the attempt.
