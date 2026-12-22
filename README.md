# Kenda

A theme for Moodle, based on Boost. A hobby project, inspired by watching a little kid navigate a Moodle LMS.

**Status:** development version 0.2.0, not ready for production.

![Course page with the Kenda theme](docs/screenshots/course.png)

## What it does

- **Your colours, few settings.** Choose a brand colour, an accent colour and how round the corners are.
- **Quiet exams.** A quiz in Safe Exam Browser or in a full-screen window shows a bar with the name and the ID number of the
  student, the questions and the quiz navigation. Nothing on the page leads out of the attempt.
- **Friendly to plugins.** Standard pages keep the structure of Boost, and the rules of Kenda sit in cascade layers, so the
  stylesheet of a plugin always wins.
- **Dark mode.** On Moodle 5.3, Kenda follows the colour mode of Boost if the site allows it.
- **Nothing from outside.** No external fonts, scripts or services.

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
| Raw initial SCSS, raw SCSS | Your own variables and rules |

Leave colours and corners empty to use the preset of the companion plugin `local_kenda`, if it is installed. The theme works
without it.

Whether the login information and the language menu appear during an exam is decided by Moodle, under
**Site administration > Appearance**.

## Privacy

Kenda stores no personal data. Preferences for the drawers and the colour mode belong to Boost.

## Limitations

- Kenda does not decide who may take an exam. That is the job of Safe Exam Browser and the quiz settings.
- Dark mode needs Moodle 5.3.

## Roadmap

- A new shell with an app rail, a course drawer and clear breadcrumbs
- A distraction-free mode for external tools, H5P and SCORM
- Question overview, text size and canvas tools for exams
- A command palette

## Contributing and support

See [CONTRIBUTING.md](CONTRIBUTING.md) and [SUPPORT.md](SUPPORT.md). Report security problems as described in
[SECURITY.md](SECURITY.md).

## License

Copyright 2026 [Nexterday](https://github.com/Nexterday). GNU GPL v3 or later, see [LICENSE](LICENSE).
Use at your own risk.
