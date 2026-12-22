# Upgrading

Notes for administrators and developers. Changes for users are in [CHANGELOG.md](CHANGELOG.md).

## 0.2.0

- The accent colour and the rounded corners are empty by default. A site that saved the old defaults keeps them; clear the
  two settings to follow the preset of `local_kenda`.
- Plugins can answer the hook `theme_kenda\hook\site_tokens`. Call `theme_reset_all_caches()` when the answer changes.

## 0.1.0

First development version, nothing to upgrade from. Settings, SCSS variables and class names may still change before 1.0.0.
