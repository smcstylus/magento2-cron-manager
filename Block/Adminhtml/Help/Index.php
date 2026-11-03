<?php
/**
 * SMCstylus_CronManager – Help page block.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Block\Adminhtml\Help;

use SMCstylus\MainCore\Block\Adminhtml\AbstractHelp;

class Index extends AbstractHelp
{
    /**
     * @inheritdoc
     */
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_CronManager';
    }

    /**
     * @inheritdoc
     */
    public function getIconClass(): string
    {
        return 'ri-timer-line';
    }

    /**
     * @inheritdoc
     */
    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_cron_manager']);
    }

    /**
     * @inheritdoc
     */
    public function getAboutUrl(): ?string
    {
        return $this->getUrl('smccronmanager/about/index');
    }

    /**
     * @inheritdoc
     */
    public function getDocSections(): array
    {
        return [
            [
                'id' => 'overview',
                'title' => (string)__('1. Overview'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('SMCstylus Tools > Cron Manager > Overview is the first page to open. The top card says whether cron is running ("Cron OK" or "stopped for X minutes"), when a job last started, how many problems are open and which jobs were the slowest in the last 24 hours.')],
                    ['type' => 'p', 'text' => (string)__('Below it a timeline shows one row per job and one bar per run, coloured by status: success, error, missed and running. Switch between the last 6 hours, 24 hours and 7 days. Overlapping bars and long bars show which jobs compete for the same time.')],
                ],
            ],
            [
                'id' => 'jobs',
                'title' => (string)__('2. Jobs'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Every job in the cron configuration of Magento and of all modules: group, code, class, schedule, next run, last run and its status, average duration and success rate over 7 days. Filter by module, group, status or "only with problems".')],
                    ['type' => 'ul', 'items' => [
                        (string)__('Run now: queues the job for the next cron run, within a minute. It runs under the usual Magento locks, outside the web request, so it cannot time out the page.'),
                        (string)__('Disable / Enable: a disabled job is left out of the cron configuration and no longer runs. Its waiting rows are removed, because Magento would otherwise leave them waiting forever. Run now is off for a disabled job: enable it first.'),
                        (string)__('Change schedule: a new cron expression, checked before it is saved, with a preview of the next 5 runs. Reset goes back to the schedule written by the module.'),
                    ]],
                    ['type' => 'table', 'head' => [(string)__('State'), (string)__('Meaning')], 'rows' => [
                        [(string)__('Success'), (string)__('The last run finished without an error.')],
                        [(string)__('Error'), (string)__('The last run ended with an error; the message is in History.')],
                        [(string)__('Missed'), (string)__('Cron did not start the run in time, for example because cron was stopped.')],
                        [(string)__('Broken'), (string)__('The job points to a class or method that does not exist, often a leftover in the configuration from an older Magento. It could never run, so Cron Manager leaves it out of the cron schedule: it no longer runs and no longer fails.')],
                        [(string)__('Off in settings'), (string)__('The job has no schedule because its feature is switched off in the settings of its module. Magento never starts it; switch the feature on to run it.')],
                        [(string)__('Disabled'), (string)__('Disabled here, in Cron Manager.')],
                        [(string)__('No record'), (string)__('No run is in the cron history. Magento deletes successful runs after the Success History Lifetime of System > Cron, so a job that ran earlier can show this.')],
                    ]],
                    ['type' => 'note', 'text' => (string)__('Magento does not retry a missed or failed run: the job runs again at its next scheduled time. Use Run now to run it at once.')],
                    ['type' => 'warn', 'text' => (string)__('Indexers, the message queue consumers, quote cleanup, the newsletter queue and the cron history cleanup ask for one more confirmation before they are disabled or changed. They are not blocked.')],
                ],
            ],
            [
                'id' => 'history',
                'title' => (string)__('3. History'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Every run recorded by Magento in the cron_schedule table, with filters by job, status and period, the full error message and delete in bulk. A run that is still "running" long after it should have ended can be released with Mark as failed. Magento itself keeps the table tidy; the cleanup times are in System > Cron (Scheduled Tasks).')],
                ],
            ],
            [
                'id' => 'feeds',
                'title' => (string)__('4. Feeds'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('One tab for each product feed module installed and switched on in the settings. A feed is Used (scheduled and generated on time), Late (scheduled, but not generated after its last scheduled time plus 2 hours), Manual (no schedule, generated in the last 30 days) or Unused (no schedule and not generated for more than 30 days). The page shows the used feeds first; a switch shows all.')],
                    ['type' => 'note', 'text' => (string)__('"Used" means scheduled and generated. Who downloads a feed from outside (Google, Facebook) cannot be seen from Magento; the web server logs show that.')],
                ],
            ],
            [
                'id' => 'smcstylus',
                'title' => (string)__('5. SMCstylus modules'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('A card for each active SMCstylus module that has cron jobs or run reports: its jobs with schedule, last run and status, the latest run reports (taken, processed, failed, why the run stopped, duration) and its open problems. A run that ends as a success while some items failed is visible here.')],
                ],
            ],
            [
                'id' => 'alerts',
                'title' => (string)__('6. Alerts'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Each problem sends one email when it starts and one when it is over, never one per minute. When several problems start together they come in a single email. Every threshold is in Stores > Configuration > SMCstylus > Cron Manager > Alerts.')],
                    ['type' => 'table', 'head' => [(string)__('Problem'), (string)__('When it opens (default values, set in the settings)')], 'rows' => [
                        [(string)__('Cron has stopped'), (string)__('No job has started for 15 minutes.')],
                        [(string)__('Job keeps failing'), (string)__('The last 3 runs of the same job all ended in an error.')],
                        [(string)__('Job is stuck'), (string)__('A run has been "running" for more than 60 minutes.')],
                        [(string)__('Job misses its schedule'), (string)__('At least as many runs as Missed Runs per Hour (20 by default) were missed within the last hour.')],
                        [(string)__('Job fails on some items'), (string)__('The last 3 run reports of the job all have failed items.')],
                        [(string)__('Feed is late'), (string)__('A scheduled feed was not generated within 2 hours of its scheduled time.')],
                    ]],
                    ['type' => 'p', 'text' => (string)__('A problem closes by itself when its cause is gone, with a "recovered" email. Jobs can be left out of the alerts in the settings, one code per line. An optional daily digest lists the problems still open and arrives with the first cron run after 08:00.')],
                    ['type' => 'warn', 'text' => (string)__('Alerts go to the addresses in Recipients; when it is empty, nothing is sent. Set the recipients before turning the module on. The first time it is turned on, one email may list problems that already exist.')],
                ],
            ],
            [
                'id' => 'stopped',
                'title' => (string)__('7. When cron itself stops'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('A cron job cannot report that cron is dead, so the module watches in three independent ways:')],
                    ['type' => 'ol', 'items' => [
                        (string)__('From the storefront: while visitors browse, at most once every 10 minutes (setting), the last start of any job is read. If it is older than the threshold, the problem opens and the email is sent after the page has been delivered, so the visitor never waits for the mail server. Admin, API and CLI requests do nothing.'),
                        (string)__('In the admin: a red system message on every page for as long as the problem is open.'),
                        (string)__('From outside: the health URL, for a monitor such as UptimeRobot.'),
                    ]],
                    ['type' => 'p', 'text' => (string)__('The health URL is /smccron/health/check?token=YOUR_TOKEN on the store. It answers 200 when cron runs and 503 when it stopped, with a short JSON (ok, last_executed_at, open_incidents), and it is never cached. Without a token in the settings the URL answers 404 for everyone; a wrong token also gets 404.')],
                    ['type' => 'note', 'text' => (string)__('The storefront check needs visitors, and the health URL needs a monitor. A shop nobody visits and nobody monitors can only be caught by the admin message.')],
                ],
            ],
            [
                'id' => 'settings',
                'title' => (string)__('8. Settings'),
                'blocks' => [
                    ['type' => 'ul', 'items' => [
                        (string)__('General: Enabled turns off all checks and emails; the screens stay available.'),
                        (string)__('Alerts: recipients, sender, email template, the thresholds above, jobs left out and the daily digest.'),
                        (string)__('Check from the Storefront: on or off, and how often.'),
                        (string)__('Health URL: the token. Use a long random value.'),
                        (string)__('Sources: switches for the Feeds tabs and for the SMCstylus page. A switch set to No also stops the alerts of that source.'),
                        (string)__('Retention: how long the run reports are kept (30 days). The history of runs follows the Magento cron settings.'),
                    ]],
                ],
            ],
            [
                'id' => 'integration',
                'title' => (string)__('9. Other modules'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The module needs none of them and changes none of them; the tabs appear only when the other module is active.')],
                    ['type' => 'ul', 'items' => [
                        (string)__('Amasty Feed: read from its own tables (feeds, schedules, last generation). Each finished generation is noted through its "amfeed_export_end" event, which also closes a late-feed problem.'),
                        (string)__('Magebees ProductFeed: read from its feed table (schedule and last generation). It sends no event, so only the reading applies.'),
                        (string)__('SMCstylus modules: a module that processes items in batches through MainCore\'s BoundedRun is reported automatically, under the job code it passes as the last argument (by default the name of its lock). Any other module can report a run itself by dispatching the "smcstylus_job_run_after" event with job_code and summary (claimed, processed, failed, stoppedBy, seconds).'),
                    ]],
                ],
            ],
            [
                'id' => 'limits',
                'title' => (string)__('10. What it does not do'),
                'blocks' => [
                    ['type' => 'ul', 'items' => [
                        (string)__('It does not replace the cron entry of the server and never edits the crontab.'),
                        (string)__('It does not manage the message queue consumers.'),
                        (string)__('It does not generate feeds; that stays with the feed module.'),
                        (string)__('It does not count who downloads a feed.'),
                        (string)__('It does not delete data of other modules.'),
                    ]],
                ],
            ],
        ];
    }
}
