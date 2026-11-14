# Changelog

All notable changes to this module are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.2.0] - 2026-11-14

### Added

- Admin: a tab bar at the top of every page of the module, with the same entries as its menu and in the same order (also on its Settings page in Stores > Configuration). The current page is marked, and an admin only sees the tabs of the pages their role may open.
- Requires SMCstylus_MainCore 1.30.5 or later (the tab bar, with the page buttons on the same row).

### Changed

- Admin menu: "Configuration" is now "Settings", like in the other SMCstylus modules.

## [1.1.2] - 2026-11-14

### Changed

- Jobs page in the same card style as Overview, Feeds and SMCstylus: the filters sit in the card bar with the admin's own select boxes, the table has the light header and roomy rows of Feeds, and the actions line up (Run now and Disable side by side, then the schedule field and Reschedule).
- The schedule expression and the next run date stay on one line; long job codes and class names wrap instead of widening the table, so nothing runs off the page on a 1024 px screen.

## [1.1.1] - 2026-11-03

### Changed

- Missed Runs per Hour is 20 by default instead of 5. Jobs that run every minute (the index jobs) miss a few runs whenever a long reindex holds them up; with 5 that opened an alert and a recovery email several times a day although nothing was wrong. A shop that already saved its own value keeps it.
- Help: the "Job misses its schedule" state refers to that setting instead of a fixed number.

## [1.1.0] - 2026-11-02

### Added

- Jobs whose class or method does not exist (for example a leftover from an older Magento in the configuration) are stopped automatically: they are left out of the cron schedule and their waiting rows are removed. The Jobs page lists them as **Broken**, with the reason.
- Jobs page: **Off in settings** for a job without a schedule because its feature is switched off. Both new states are in the status filter.
- Help: what every state means, and that Magento does not retry a missed or failed run.

### Changed

- "Never" is now **No record**, with the reason: Magento deletes successful runs after the Success History Lifetime (60 minutes by default).

## [1.0.1] - 2026-11-01

### Fixed

- Other admin grids (CMS pages, customers, sales orders, ...) failed with "Not registered handle" once this module was installed: the History grid's data source was registered in the admin-area DI, which replaced Magento's global list of grid data sources instead of adding to it. It is now registered globally.

## [1.0.0] - 2026-10-29

First public release, under the MIT licence. Needs SMCstylus Main Core 1.14.0 or later.

- Overview page: cron status, open problems, slowest jobs and a 6 h / 24 h / 7 d timeline.
- Jobs page: every cron job with schedule, next and last run, duration and success rate; Run now, Disable / Enable and Change schedule (validated, with a preview of the next runs).
- History page: filterable grid over the cron runs with full error messages, bulk delete and Mark as failed for stuck runs.
- Feeds page: a tab per product feed module found (Amasty Feed, Magebees ProductFeed) showing which feeds are used, late, manual or unused. Nothing in those modules is changed.
- SMCstylus page: a card per SMCstylus module with its jobs, latest run reports and open problems.
- Email alerts, one per problem and one when it is over: cron stopped, job failing, stuck, missing its schedule, finishing with failed items, feed late; several problems starting together come in one email. Optional daily digest. Alerts go only to the addresses set in Recipients; with none set, nothing is sent.
- Cron-stopped detection that works without cron: a check from storefront requests (mail sent after the page is delivered), a red admin message and the token-protected health URL `/smccron/health/check`.
- Settings under Stores > Configuration > SMCstylus > Cron Manager, a Help page, an About page, and translations in English, Romanian, French, German and Italian.
