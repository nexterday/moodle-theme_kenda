# Kenda

A theme for Moodle, based on Boost.

A course page in Moodle can be a long list of activities. Kenda puts one thing first: the next step that is open and not yet done.
A line of stops shows where the person is in the course. The full course page stays below, so nothing is lost.

Kenda is a hobby project, inspired by watching a little kid navigate a Moodle LMS. Version 0.18.1 is a development version and
**not ready for production**.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/figure-1-dark.svg"><img src="docs/images/figure-1-light.svg" width="100%" alt="Figure 1. Left, the course page in Boost with a course index 285 pixels wide and a list of units. Right, the same page in Kenda with a rail 88 pixels wide. The next step and the progress come first, the units follow below."></picture>

*Figure 1. The next step comes before the list. Both windows are 1440 pixels wide; in Kenda, the course
index is closed.*

> [!IMPORTANT]
> **Which plugins are needed.** The theme works on its own. The [Kenda engine](https://github.com/nexterday/moodle-local_kenda)
> (`local_kenda`) adds presets, the Studio, an inbox and overviews. Three optional blocks need theme and engine:
> [Next step](https://github.com/nexterday/moodle-block_kenda_nextup),
> [Your teachers](https://github.com/nexterday/moodle-block_kenda_instructor) and
> [Quick links](https://github.com/nexterday/moodle-block_kenda_vault). Install the theme first, then the engine, then the blocks.

## For each role

**Students** see what comes next, what is due this week and their last feedback. Books, forums, assignments and quizzes have
clearer pages. In an exam, the page shows little more than the questions and the time.

**Teachers** can add and move activities without waiting for the page. A check of the course finds old dates, empty sections and
pictures without a description.

**Administrators** can switch each feature on or off. A new site works without any setting.

![Course page with the next step, the line of all steps, and the units](docs/screenshots/course.png)

*Figure 2. A course page with all Kenda plugins. The school and its people are made up.*

## Design

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/table-design-dark.svg"><img src="docs/images/table-design-light.svg" width="100%" alt="Keep the page structure of Boost. Reason: Other plugins rely on it. Cost: Faults of Boost remain visible. Take progress from Moodle&#x27;s completion tracking. Reason: No second record of what students do. Cost: Courses without it show no next step. Nothing floats at the bottom of the window. Reason: Forms and plugins have their buttons there. Cost: On phones, the menu is behind a button at the top."></picture>

## Scope

Kenda changes how pages look, not what people may do. It loads nothing from other servers. It does not prevent cheating in exams. The course check is not a full test
for accessibility. Dark mode needs Moodle 5.3, where it is still an experiment. The [reference](docs/reference.md) lists all
features, settings and limits.

## Evidence

Version 0.18.1 passes 273 unit tests and 123 browser scenarios on Moodle 5.0 and 5.3, with PostgreSQL and Chrome. It was also
tried with eleven other plugins.

Not tested: Safe Exam Browser, real phones, screen readers, MySQL and most other plugins. Try it on a copy of your site first.
The [test plan](docs/TEST_PLAN.md) says how to repeat the tests.

## Operation

Kenda needs Moodle 5.0 to 5.3 and PHP 8.2 or later.

1. Copy the theme to `theme/kenda` (`public/theme/kenda` from Moodle 5.1).
2. Open **Site administration > Notifications** and follow the steps.
3. Choose Kenda under **Site administration > Appearance > Themes**.

Kenda stores a few personal choices, such as text size and the goal for the week. Details are under
[Privacy](docs/reference.md#privacy).

Further reading: [upgrading](UPGRADING.md), [changes](CHANGELOG.md), [support](SUPPORT.md), [contributing](CONTRIBUTING.md).
Please report security problems as described in the [security policy](SECURITY.md).

## Colophon

| Checks on `main` | Current release | Moodle | Licence |
|:--|:--|:--|:--|
| [![Result of the latest checks](https://img.shields.io/github/actions/workflow/status/nexterday/moodle-theme_kenda/ci.yml?branch=main&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-theme_kenda/actions/workflows/ci.yml) | [![Latest release](https://img.shields.io/github/v/release/nexterday/moodle-theme_kenda?include_prereleases&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-theme_kenda/releases) | 5.0 to 5.3 | [GNU GPL v3 or later](LICENSE) |

Copyright 2026 [Nexterday](https://github.com/nexterday). Use at your own risk.

The theme contains the font [Atkinson Hyperlegible Next](https://github.com/googlefonts/atkinson-hyperlegible-next), copyright
2020-2024 The Atkinson Hyperlegible Next Project Authors, under the [SIL Open Font License 1.1](fonts/OFL.txt).
