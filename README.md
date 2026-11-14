<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="media/readme/logo-light.svg">
  <img src="media/readme/logo.svg" alt="SMCstylus" width="72">
</picture>

# Cron Manager

**A cron monitor for Magento 2: see every cron job, run, pause or reschedule it from the admin, and get an email when cron stops, a job keeps failing or hangs, or a product feed goes stale.**

[![Magento](https://img.shields.io/badge/Magento-2.4.6%20–%202.4.6--p15%20tested-EE672F?logo=magento&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-8.1%20–%208.4-777BB4?logo=php&logoColor=white)](#requirements)
[![License: MIT](https://img.shields.io/badge/License-MIT-2ea44f)](LICENSE)
![Languages](https://img.shields.io/badge/i18n-en%20·%20ro%20·%20fr%20·%20de%20·%20it-0a7bbb)

[Why](#why) · [What it does](#what-it-does) · [Requirements](#requirements) · [Install](#install) · [Configuration](#configuration)

<br>

<a href="media/readme/overview.png"><img src="media/readme/overview.png" alt="The Cron Overview page: cron is running, no open incidents, the slowest jobs of the last 24 hours and a timeline with one bar per run" width="900"></a>

<sub>Overview: is cron running, what needs attention, the slowest jobs and a timeline of every run (demo store).</sub>

</div>

---

## Why

When Magento's cron stops, nothing says so: emails, indexing and feeds quietly stop for days or
months. A cron job cannot report that cron is dead, and the cron history in the database is a
table nobody opens. Cron Manager watches from outside the cron process, shows the whole picture in
the admin, and tells you.

## What it does

- **Overview:** is cron running, the open problems, the slowest jobs, and a 6 h / 24 h / 7 d timeline with one bar per run.
- **Jobs:** every job of every module with its schedule, next and last run, average duration and success rate. A job whose class no longer exists is stopped automatically and shown as Broken; a job switched off in its module's settings is shown as such. **Run now**, **Disable / Enable**, **Change schedule** (validated, with a preview of the next runs).
- **History:** a filterable grid over `cron_schedule` with full error messages, bulk delete and **Mark as failed** for runs stuck as "running".
- **Feeds:** one tab for each product feed module found (Amasty Feed, Magebees ProductFeed): used, late, manual or unused, with the schedule and the last generation.
- **SMCstylus:** a card per SMCstylus module with its jobs, latest run reports (taken, processed, failed, why it stopped) and open problems.
- **Alerts by email**, one per problem and one when it is over: cron stopped, job failing, stuck, missing its schedule, finishing with failed items, feed late. An optional daily digest.
- **Three ways to learn that cron stopped:** a check from storefront requests (the mail is sent after the page is delivered), a red message in the admin, and a token-protected health URL for an external monitor.

**Jobs**

<a href="media/readme/jobs.png"><img src="media/readme/jobs.png" alt="The Cron Jobs page filtered to one module: schedule, next and last run, average duration, success rate and the Run now, Disable and Reschedule buttons" width="900"></a>

<sub>Every job with its schedule and results; run it now, disable it or give it a new schedule.</sub>

**SMCstylus modules**

<a href="media/readme/smcstylus.png"><img src="media/readme/smcstylus.png" alt="A card for each SMCstylus module with its cron jobs, latest run reports and problems" width="900"></a>

<sub>A card per SMCstylus module: its jobs, the reports of its latest runs and its open problems.</sub>

## Requirements

- Magento Open Source / Adobe Commerce 2.4.6 or later (tested up to 2.4.6-p15)
- PHP 8.1 – 8.4 (tested on 8.1)
- [SMCstylus_MainCore](https://github.com/smcstylus/magento2-main-core) 1.30.5 or later
- A working email transport for the alerts
- No other module is required. Amasty Feed and Magebees ProductFeed are optional and are never modified.

## Install

```bash
composer require smcstylus/module-cron-manager
bin/magento module:enable SMCstylus_CronManager
bin/magento setup:upgrade
bin/magento setup:di:compile   # production mode
bin/magento setup:static-content:deploy <your admin locales>   # production mode
bin/magento cache:flush
```

Then, before relying on the alerts:

1. **Stores → Configuration → SMCstylus → Cron Manager → Alerts → Recipients**: the addresses to warn. Alerts are sent only when at least one valid address is set.
2. Optional: **Health URL → Token**, and point an external monitor at `/smccron/health/check?token=…`.

## Configuration

| Setting | Default |
| --- | --- |
| Enabled | Yes |
| Recipients | empty (no alerts until set) |
| Cron Stopped After (minutes) | 15 |
| Job Failing After (runs in a row) | 3 |
| Job Stuck After (minutes) | 60 |
| Missed Runs per Hour | 5 |
| Jobs Left Out of Alerts | none |
| Daily Digest | No |
| Check from the Storefront / Check Every (minutes) | Yes / 10 |
| Health URL Token | empty (URL off) |
| Show Amasty Feed / Magebees ProductFeed / SMCstylus Modules | Yes |
| Keep Run Reports (days) | 30 |

## Health URL

`GET /smccron/health/check?token=<token>` answers **200** when cron runs and **503** when it has
stopped, with a short JSON (`ok`, `last_executed_at`, `open_incidents`). It is never cached. Without
a token in the settings, or with a wrong one, it answers 404.

## For module developers

A module that processes items in batches through MainCore's `BoundedRun` is reported with no
change. Any other module can report a run by dispatching the `smcstylus_job_run_after` event with
`job_code` and `summary` (`claimed`, `processed`, `failed`, `stoppedBy`, `seconds`).

## What it does not do

It does not replace the server's cron entry or edit the crontab, does not manage the message queue
consumers, does not generate feeds and does not count who downloads them.

## Uninstall

```bash
bin/magento module:disable SMCstylus_CronManager
composer remove smcstylus/module-cron-manager
bin/magento setup:upgrade
```

Left behind: the tables `smcstylus_cron_job_override`, `smcstylus_cron_incident` and
`smcstylus_cron_run_report`, and the settings under `smc_cron_manager/*`. Jobs you disabled
through the module run again as soon as it is disabled.

## Where things are

- **SMCstylus Tools → Cron Manager** — Overview, Jobs, History, Feeds, SMCstylus, Help
- **Stores → Configuration → SMCstylus → Cron Manager**
- Log: `var/log/smcstylus_cronmanager.log`

## Links

- Repository: <https://github.com/smcstylus/magento2-cron-manager>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/magento2-cron-manager/issues>

## License

MIT. See [LICENSE](LICENSE).

© Mihai Calin Simion · [simion.mihai.calin@gmail.com](mailto:simion.mihai.calin@gmail.com) · [smcstylus.com](https://smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)
