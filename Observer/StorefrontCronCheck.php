<?php
/**
 * SMCstylus_CronManager – Storefront cron-stopped check.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Observer;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Lock\LockManagerInterface;
use SMCstylus\CronManager\Model\Config;
use SMCstylus\CronManager\Model\Detector\CronStopped;
use SMCstylus\CronManager\Model\IncidentRepository;
use SMCstylus\CronManager\Model\Notifier;
use SMCstylus\CronManager\Model\Shutdown;
use SMCstylus\MainCore\Logger\LoggerManager;

/**
 * Runs on visitor requests, so cron stopping is noticed without cron. While the cache marker
 * exists it costs one cache read and nothing else; the mail goes out after the response.
 */
class StorefrontCronCheck implements ObserverInterface
{
    private const MARKER = 'smc_cron_manager_last_check';
    private const LOCK = 'smc_cron_manager_stopped_notify';
    private const HEALTH_MODULE = 'smccron';

    /** @var Config */
    private Config $config;
    /** @var CacheInterface */
    private CacheInterface $cache;
    /** @var CronStopped */
    private CronStopped $cronStopped;
    /** @var IncidentRepository */
    private IncidentRepository $incidents;
    /** @var Notifier */
    private Notifier $notifier;
    /** @var Shutdown */
    private Shutdown $shutdown;
    /** @var LockManagerInterface */
    private LockManagerInterface $lockManager;
    /** @var LoggerManager */
    private LoggerManager $loggerManager;

    /**
     * @param Config $config
     * @param CacheInterface $cache
     * @param CronStopped $cronStopped
     * @param IncidentRepository $incidents
     * @param Notifier $notifier
     * @param Shutdown $shutdown
     * @param LockManagerInterface $lockManager
     * @param LoggerManager $loggerManager
     */
    public function __construct(
        Config $config,
        CacheInterface $cache,
        CronStopped $cronStopped,
        IncidentRepository $incidents,
        Notifier $notifier,
        Shutdown $shutdown,
        LockManagerInterface $lockManager,
        LoggerManager $loggerManager
    ) {
        $this->config = $config;
        $this->cache = $cache;
        $this->cronStopped = $cronStopped;
        $this->incidents = $incidents;
        $this->notifier = $notifier;
        $this->shutdown = $shutdown;
        $this->lockManager = $lockManager;
        $this->loggerManager = $loggerManager;
    }

    public function execute(Observer $observer): void
    {
        try {
            if (!$this->config->isEnabled() || !$this->config->isStorefrontCheckEnabled()) {
                return;
            }
            $request = $observer->getData('request');
            if ($request && $request->getModuleName() === self::HEALTH_MODULE) {
                return;
            }
            if ($this->cache->load(self::MARKER) !== false) {
                return;
            }
            // marker first: concurrent requests and a failing check both stay quiet until the next interval
            $this->cache->save('1', self::MARKER, [], $this->config->getStorefrontCheckIntervalMinutes() * 60);
            $this->cronStopped->run(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
            if ($this->due()) {
                $this->shutdown->register(fn() => $this->notify());
            }
        } catch (\Throwable $e) {
            $this->log($e);
        }
    }

    /**
     * Sends after the response is out; never throws.
     */
    public function notify(): void
    {
        try {
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }
            // two simultaneous requests must not both mail
            if (!$this->lockManager->lock(self::LOCK, 0)) {
                return;
            }
            try {
                foreach ($this->due() as $incident) {
                    $id = (int)$incident['incident_id'];
                    if (!$this->incidents->markNotified($id)) {
                        continue;
                    }
                    $sent = false;
                    try {
                        $sent = $incident['resolved_at'] !== null
                            ? $this->notifier->sendResolved($incident)
                            : $this->notifier->sendOpened($incident);
                    } finally {
                        if (!$sent) {
                            $this->incidents->releaseNotified($id);
                        }
                    }
                }
            } finally {
                $this->lockManager->unlock(self::LOCK);
            }
        } catch (\Throwable $e) {
            $this->log($e);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function due(): array
    {
        return array_values(array_filter(
            $this->incidents->unnotified(),
            static fn($i) => $i['type'] === 'cron_stopped'
        ));
    }

    private function log(\Throwable $e): void
    {
        try {
            $this->loggerManager->getForModule('SMCstylus_CronManager')->error('Storefront cron check failed: ' . $e->getMessage());
        } catch (\Throwable $ignored) {
            // a visitor request must not break over logging
        }
    }
}
