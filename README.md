# Kenda

A theme for Moodle that puts the next step first.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/overview-dark.svg"><img src="docs/images/overview-light.svg" width="100%" alt="The same course page twice. A usual course page is a list of activities, and the next step is somewhere in it. With Kenda, the next step comes first with a button to continue, then a line that shows 4 of 11 steps done, then the units of the course."></picture>

Kenda is based on Boost, the standard theme of Moodle. It is for schools, universities and training sites, and changes the dashboard,
courses, activities, exams and the sign-in page. The page of the course format stays below, so nothing is lost.

Kenda is a hobby project, inspired by watching a little kid navigate a Moodle LMS. Version 0.18.1 is a development version and
**not ready for production**.

> [!IMPORTANT]
> **Which plugins are needed.** The theme works on its own. The others need it:
>
> - [Kenda engine](https://github.com/nexterday/moodle-local_kenda) (`local_kenda`), optional: own looks for faculties, a draft before
>   publishing, a list of work to grade, an inbox.
> - Three optional blocks, which need theme and engine: [Next step](https://github.com/nexterday/moodle-block_kenda_nextup) shows a student
>   what to do next, [Your teachers](https://github.com/nexterday/moodle-block_kenda_instructor) shows whom to ask, and
>   [Quick links](https://github.com/nexterday/moodle-block_kenda_vault) leads to the library or the timetable.
>
> Install the theme first, then the engine, then the blocks.

## What happens when ...

Five cases, each in the same window: the menu on the left, the page beside it. Names, dates and numbers are examples.

### ... a student finishes a step?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-1-dark.svg"><img src="docs/images/scene-1-light.svg" width="100%" alt="Three steps. Lena reads the page Light and leaves, and 2 of 6 steps are done. When the page is done, the line moves on and offers the next step, Draw a plant cell. With one click it opens."></picture>

**Student:** clicks once. **Teacher:** turns on completion tracking in the course. Without it, there is no next step.

### ... an exam starts?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-2-dark.svg"><img src="docs/images/scene-2-light.svg" width="100%" alt="Three steps. Before a quiz, a card shows 40 questions, 60 minutes and 0 of 1 attempts used. During the exam the menu of the site is gone, and a bar shows the name and the ID number. In the last ten minutes the remaining time stands out."></picture>

**Teacher:** sets the quiz to Safe Exam Browser or to a full-screen window. The page then changes by itself. It is only quieter: this
does not prevent cheating.

### ... a change in a course cannot be saved?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-3-dark.svg"><img src="docs/images/scene-3-light.svg" width="100%" alt="Three steps. A teacher hides the cell quiz, and the page shows it at once. The network fails before the change is saved. The page goes back to how it was and says that the change could not be saved."></picture>

**Teacher:** makes the change again when the network is back. If a change was saved but was a mistake, **Undo** takes it back, as
long as the message about it is open.

### ... last year's course is used again?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-4-dark.svg"><img src="docs/images/scene-4-light.svg" width="100%" alt="Three steps. A course starts on 1 March 2027, but a task in it is still due on 12 May 2026. The check finds one old date, one empty section and two pictures without a description. Each entry has a link to change it."></picture>

**Teacher:** opens **Check this course** and decides what to change. The check knows [five kinds of problems](docs/reference.md#limitations). It
is not a full test for accessibility.

### ... a feature does not fit your school?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-5-dark.svg"><img src="docs/images/scene-5-light.svg" width="100%" alt="Three steps. All features of Kenda are on. An administrator switches the changes to forums off. Forums look as in Boost again, and quizzes and the focus view stay as they are."></picture>

**Administrator:** uses the page **Features** in the settings of the theme. Changes show at once for everybody.
A new site works without any setting.

## A real course page

![Course page with the next step, the line of all steps, and the units](docs/screenshots/course.png)

*All Kenda plugins together: the theme on the left and in the middle, the three blocks on the right. The school and its people are made up.*

## What it cannot do

- **It does not change what people may do.** Kenda changes how pages look. Rights, grades and groups are those of Moodle.
- **It does not repair Boost.** It keeps the page structure of Boost, because other plugins rely on it.
- **Dark mode needs Moodle 5.3,** where it is still an experiment.
- **The settings of the theme have no draft.** The engine adds one.

Kenda loads nothing from other servers. More is under [limitations](docs/reference.md#limitations).

## Evidence

Version 0.18.1 passes 273 unit tests and 123 browser scenarios on Moodle 5.0 and 5.3, with PostgreSQL and Chrome. It was also
tried with eleven other plugins.

Not tested: Safe Exam Browser, real phones, screen readers, MySQL and most other plugins. Try it on a copy of your site first.
The [test plan](docs/TEST_PLAN.md) says how to repeat the tests.

## Set it up

Kenda needs Moodle 5.0 to 5.3 and PHP 8.2 or later.

1. Copy the theme to `theme/kenda` (`public/theme/kenda` from Moodle 5.1).
2. Open **Site administration > Notifications** and follow the steps.
3. Choose Kenda under **Site administration > Appearance > Themes**.

Kenda stores a few personal choices, such as text size and the goal for the week. Details are under
[Privacy](docs/reference.md#privacy).

## Read more

| You want to | Page |
|:--|:--|
| See every feature, with pictures | [Reference](docs/reference.md#what-it-does) |
| Change colours, letters or features | [Settings](docs/reference.md#settings) |
| Know why it is built like this | [Design decisions](docs/reference.md#design-decisions) |
| Install a new version | [Upgrading](UPGRADING.md), [changes](CHANGELOG.md) |
| Ask for help or take part | [Support](SUPPORT.md), [contributing](CONTRIBUTING.md) |
| Report a security problem | [Security policy](SECURITY.md) |

## Colophon

| Checks on `main` | Current release | Moodle | Licence |
|:--|:--|:--|:--|
| [![Result of the latest checks](https://img.shields.io/github/actions/workflow/status/nexterday/moodle-theme_kenda/ci.yml?branch=main&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-theme_kenda/actions/workflows/ci.yml) | [![Latest release](https://img.shields.io/github/v/release/nexterday/moodle-theme_kenda?include_prereleases&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-theme_kenda/releases) | 5.0 to 5.3 | [GNU GPL v3 or later](LICENSE) |

Copyright 2026 [Nexterday](https://github.com/nexterday). Use at your own risk.

The theme contains the font [Atkinson Hyperlegible Next](https://github.com/googlefonts/atkinson-hyperlegible-next), copyright
2020-2024 The Atkinson Hyperlegible Next Project Authors, under the [SIL Open Font License 1.1](fonts/OFL.txt).
