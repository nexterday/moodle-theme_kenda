# Changelog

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
