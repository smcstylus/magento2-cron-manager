<?php
/**
 * SMCstylus_CronManager – Watch job.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Cron;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Lock\LockManagerInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use SMCstylus\CronManager\Model\Config;
use SMCstylus\CronManager\Model\Detector\DetectorInterface;
use SMCstylus\CronManager\Model\IncidentRepository;
use SMCstylus\CronManager\Model\JobCatalog;
use SMCstylus\CronManager\Model\Notifier;
use SMCstylus\CronManager\Model\OverrideRepository;
use SMCstylus\CronManager\Model\RunReportRepository;
use SMCstylus\MainCore\Logger\LoggerManager;

class Watch
{
    private const DIGEST_KEY = 'smc_cron_manager_last_digest';
    private const DIGEST_HOUR = 8;
    public const LOCK = 'smc_cron_manager_watch';

    /** @var Config */
    private Config $config;
    /** @var DetectorInterface[] */
    private array $detectors;
    /** @var IncidentRepository */
    private IncidentRepository $incidents;
    /** @var Notifier */
    private Notifier $notifier;
    /** @var RunReportRepository */
    private RunReportRepository $reports;
    /** @var OverrideRepository */
    private OverrideRepository $overrides;
    /** @var JobCatalog */
    private JobCatalog $catalog;
    /** @var ResourceConnection */
    private ResourceConnection $resource;
    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;
    /** @var CacheInterface */
    private CacheInterface $cache;
    /** @var TimezoneInterface */
    private TimezoneInterface $timezone;
    /** @var LoggerManager */
    private LoggerManager $loggerManager;
    /** @var LockManagerInterface */
    private LockManagerInterface $lockManager;

    /**
     * @param Config $config
     * @param IncidentRepository $incidents
     * @param Notifier $notifier
     * @param RunReportRepository $reports
     * @param OverrideRepository $overrides
     * @param JobCatalog $catalog
     * @param ResourceConnection $resource
     * @param ScopeConfigInterface $scopeConfig
     * @param CacheInterface $cache
     * @param TimezoneInterface $timezone
     * @param LoggerManager $loggerManager
     * @param LockManagerInterface $lockManager
     * @param DetectorInterface[] $detectors
     */
    public function __construct(
        Config $config,
        IncidentRepository $incidents,
        Notifier $notifier,
        RunReportRepository $reports,
        OverrideRepository $overrides,
        JobCatalog $catalog,
        ResourceConnection $resource,
        ScopeConfigInterface $scopeConfig,
        CacheInterface $cache,
        TimezoneInterface $timezone,
        LoggerManager $loggerManager,
        LockManagerInterface $lockManager,
        array $detectors = []
    ) {
        $this->config = $config;
        $this->incidents = $incidents;
        $this->notifier = $notifier;
        $this->reports = $reports;
        $this->overrides = $overrides;
        $this->catalog = $catalog;
        $this->resource = $resource;
        $this->scopeConfig = $scopeConfig;
        $this->cache = $cache;
        $this->timezone = $timezone;
        $this->loggerManager = $loggerManager;
        $this->lockManager = $lockManager;
        $this->detectors = $detectors;
    }

    /**
     * Never throws: each step fails on its own and is logged.
     */
    public function execute(): void
    {
        try {
            if (!$this->config->isEnabled()) {
                return;
            }
        } catch (\Throwable $e) {
            return;
        }
        // overlapping runs would double-send and open duplicate incidents
        try {
            if (!$this->lockManager->lock(self::LOCK, 0)) {
                return;
            }
        } catch (\Throwable $e) {
            return;
        }
        try {
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            foreach ($this->detectors as $detector) {
                $this->guard(static fn() => $detector->run($now));
            }
            $this->guard(fn() => $this->notify());
            $this->guard(fn() => $this->digest());
            $this->guard(fn() => $this->reports->purgeOlderThan($this->config->getReportRetentionDays()));
            $this->guard(fn() => $this->cleanDisabledJobs($now));
        } finally {
            $this->lockManager->unlock(self::LOCK);
        }
    }

    private function guard(callable $step): void
    {
        try {
            $step();
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_CronManager')->error('Watch step failed: ' . $e->getMessage());
        }
    }

    /**
     * One mail for all newly opened incidents and one for all recoveries, so a storm is one message.
     */
    private function notify(): void
    {
        $opened = [];
        $resolved = [];
        try {
            foreach ($this->incidents->unnotified() as $incident) {
                if (!$this->incidents->markNotified((int)$incident['incident_id'])) {
                    continue;
                }
                $incident['resolved_at'] !== null ? $resolved[] = $incident : $opened[] = $incident;
            }
            $this->deliver($opened, fn($i) => $this->notifier->sendOpened($i), fn($l) => $this->notifier->sendOpenedBatch($l));
            $opened = [];
            $this->deliver($resolved, fn($i) => $this->notifier->sendResolved($i), fn($l) => $this->notifier->sendResolvedBatch($l));
            $resolved = [];
        } finally {
            // anything still listed was claimed but not delivered (a throw before or during a send)
            foreach (array_merge($opened, $resolved) as $incident) {
                $this->incidents->releaseNotified((int)$incident['incident_id']);
            }
        }
    }

    /**
     * @param array<int, array<string, mixed>> $claimed
     */
    private function deliver(array $claimed, callable $single, callable $batch): void
    {
        if (!$claimed) {
            return;
        }
        $sent = false;
        try {
            $sent = count($claimed) === 1 ? $single($claimed[0]) : $batch($claimed);
        } finally {
            if (!$sent) {
                foreach ($claimed as $incident) {
                    $this->incidents->releaseNotified((int)$incident['incident_id']);
                }
            }
        }
    }

    /**
     * Once a day, at the first run after 08:00 store time. The day marker lives in the cache:
     * a full cache flush can repeat one digest, harmless.
     */
    private function digest(): void
    {
        if (!$this->config->isDailyDigestEnabled()) {
            return;
        }
        $local = $this->timezone->date();
        $today = $local->format('Y-m-d');
        if ((int)$local->format('G') < self::DIGEST_HOUR || $this->cache->load(self::DIGEST_KEY) === $today) {
            return;
        }
        $open = $this->incidents->openIncidents();
        if (!$open || $this->notifier->sendDigest($open)) {
            $this->cache->save($today, self::DIGEST_KEY, [], 172800);
        }
    }

    /**
     * Magento's own cleanup skips jobs that are absent from the config, which a disabled job is.
     */
    private function cleanDisabledJobs(\DateTimeImmutable $now): void
    {
        $disabled = array_keys(array_filter($this->overrides->all(), static fn($o) => $o['is_disabled']));
        if (!$disabled) {
            return;
        }
        $db = $this->resource->getConnection();
        $table = $this->resource->getTableName('cron_schedule');
        $jobs = $this->catalog->all();
        $stuckBefore = gmdate('Y-m-d H:i:s', $now->getTimestamp() - $this->config->getStuckMinutes() * 60);
        foreach ($disabled as $code) {
            $group = isset($jobs[$code]) ? $jobs[$code]->group : 'default';
            $raw = $this->scopeConfig->getValue('system/cron/' . $group . '/history_failure_lifetime');
            $lifetime = $raw === null || $raw === '' ? 600 : (int)$raw;
            // 0 means "never delete" in Magento
            if ($lifetime > 0) {
                $db->delete($table, [
                    'job_code = ?' => $code,
                    'status IN (?)' => ['error', 'missed', 'success'],
                    'scheduled_at < ?' => gmdate('Y-m-d H:i:s', $now->getTimestamp() - $lifetime * 60),
                ]);
            }
            $db->update(
                $table,
                ['status' => 'error', 'finished_at' => gmdate('Y-m-d H:i:s'),
                    'messages' => 'Stuck run closed by Cron Manager: the job is disabled'],
                ['job_code = ?' => $code, 'status = ?' => 'running', 'executed_at < ?' => $stuckBefore]
            );
        }
    }
}
