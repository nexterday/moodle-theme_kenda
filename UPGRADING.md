# Upgrading

Notes for administrators and developers. Changes for users are in [CHANGELOG.md](CHANGELOG.md).

## 0.16.0

- Upgrade `local_kenda` to 0.13.0 together with the theme, if you use it.
- Raw SCSS is only saved in the form with the tick below it. `admin/cli/cfg.php` works as before.

## 0.15.0

- Upgrade `local_kenda` to 0.12.0 together with the theme, if you use it.
- The new feature `pictures` is off, unless the preset of the site switches it on.

## 0.14.0

- Upgrade `local_kenda` to 0.11.0 together with the theme, if you use it.
- New tables `theme_kenda_notices` and `theme_kenda_updates`, and a new user preference `theme_kenda_notices`.
- The new features are on. Look at the tab **Features** before you upgrade a site with many people, and switch off what you do not want.
  Nothing changes on the sign-in page but the links at its end, until you choose a login that comes first.
- The setting `studios` (**Clearer activities**) is now one setting for each: `studio_quiz`, `studio_assign`, `studio_forum`,
  `studio_reader`, `studio_course` and `studio_form`. What was switched off stays off. In scripts and `config.php`, use the new names.
- Features have the value `1`, `0`, or nothing for "as in the preset". Read them with `theme_kenda\local\features::is_enabled()`.

## 0.13.0

- Upgrade `local_kenda` to 0.10.0 together with the theme, if you use it.
- Sites with a light brand colour get darker links. Set `$link-color` under **Raw initial SCSS** to choose the colour yourself.
- `theme_kenda\local\tokens` has a fourth value, the font. Plugins that create it without one keep the font of Moodle.

## 0.12.0

- Upgrade `local_kenda` to 0.9.0 together with the theme, if you use it.
- New user preference `theme_kenda_goal`. The goal is on; it only appears for people in courses with completion tracking.
- With a goal, the dashboard lists three courses instead of five. **My courses** leads to all of them.
- Plugins can choose the cards below the next step with `cards` in `shell_config`: `deadlines`, `grades`, `courses` and `goal`.

## 0.11.0

- Upgrade `local_kenda` to 0.8.0 together with the theme, if you use it.
- The preference `theme_kenda_shortcuts` is deleted. In the setting **Focus view**, "always" and "by itself" become the button.
- Tell people who took notes to open a page, book, file or link in the browser they used, and to save the notes there.
- Plugins that create `shell_config` with `stagemodes`, or `exam_config` with a second value, have to leave these out.
- Behat tests find the links of the main menu in the rail or in the panel **More**, and those of the custom menu in the bar at the top.

## 0.10.0

- New table `theme_kenda_courses` for the layout that a course chose.
- The theme alone does not change how courses start. With `local_kenda`, courses get the layout of the preset. Choose **Course format
  only** under **Layout of the course page** to keep them as they are.
- The help for building courses and the shorter forms are switched on for sites that use at least one of the **Clearer activities**.
  Switch them off there.
- The course page wraps some functions of the course editor of Moodle, such as `cmMove` and `cmHide`. The original functions still make
  every change. A course format that brings its own keeps them if it adds them before the state of the course is ready.
- Behat tests that open closed sections of a form have to use "I expand all fieldsets", or press **More settings** first.
- Behat tests that look for the name of an activity on a course page may find it in the layout as well.

## 0.9.0

- The next step on the dashboard is on. Switch it off under **Learning** in the settings of the theme if a block or plugin already
  does this job. It does not appear on dashboards that a plugin brings.
- Behat tests that look for the name of an activity may find it in the line above the page as well.
- In activities, the button without a text for the drawer with the blocks is replaced by one next to the breadcrumbs. It uses the
  same script and the same drawer.
- Blocks have the classes `kenda-card` and `kenda-card-small` or `kenda-card-wide`. Their markup is not changed.

## 0.8.0

- The reader is switched on for sites that use at least one of the **Clearer activities**. Switch it off there.
- The bar comes before the content of the page, and the end of a chapter after it. Their classes start with `kenda-`; the content
  and the navigation of the book are not changed, except that headings without an id get one for the outline.
- Behat tests that look for the title of the next chapter find it in the list of chapters and at the end of the chapter, too.

## 0.7.0

- The theme now has its own renderers for `mod_quiz`, `mod_assign` and `mod_forum`. They add to what the renderers of Moodle
  return and do not replace templates. If an addition fails, the page is the one of Moodle, with a message for developers.
- On the first page of a quiz, the card replaces the message about the time limit only if that message is the one of Moodle.
  Messages of access rules stay as they are.
- Switch the additions off under **Clearer activities** in the settings of the theme.

## 0.6.0

- The bar at the top has a button for the search, in front of what plugins add there. Ctrl+K and Cmd+K open it, except while
  typing. A plugin that uses the same keys keeps them if it calls `preventDefault()`.
- The search reads the links of the page when it opens. Entries that a plugin adds to the main menu, the tabs or the menu of
  the person are found without any changes.

## 0.5.0

- In exams, the blocks are a panel that the button **Questions** opens. Tell students before the first exam. Behat tests that
  use the quiz navigation in the `secure` layout have to open it first.
- The blocks column of the `secure` layout has the id `kenda-exam-questions`. Its place in the page has not changed.
- Plugins can answer the hook `theme_kenda\hook\build_exam` with a `theme_kenda\local\exam_config`. If an answer fails, the
  exam has the options of the theme.

## 0.4.0

- External tools, H5P and SCORM packages now open in the focus view. Change that under **Focus view** in the settings of the
  theme, or with the preset of `local_kenda`.

## 0.3.0

- The main menu of Boost is replaced by the navigation of Kenda. Custom menu items and entries of plugins move to **More**.
- Plugins can answer the hook `theme_kenda\hook\build_shell` with a `theme_kenda\local\shell_config`. An answer that fails
  leaves the page with the navigation of Boost and a message for developers.
- The rules of Kenda are no longer in the cascade layers `kenda-tokens` and `kenda-shell`. Your own SCSS comes after them
  and wins with the same selector.
- Kenda moves the drawers of Boost beside its rail. SCSS that positions them should use `--kenda-rail-space`.

## 0.2.0

- The accent colour and the rounded corners are empty by default. A site that saved the old defaults keeps them; clear the
  two settings to follow the preset of `local_kenda`.
- Plugins can answer the hook `theme_kenda\hook\site_tokens`. Call `theme_reset_all_caches()` when the answer changes.

## 0.1.0

First development version, nothing to upgrade from. Settings, SCSS variables and class names may still change before 1.0.0.
