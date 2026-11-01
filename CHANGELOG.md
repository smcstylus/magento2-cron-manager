# Changelog

All notable changes to this module are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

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
