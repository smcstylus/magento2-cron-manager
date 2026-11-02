<?php
/**
 * SMCstylus_CronManager – Cron configuration plugin.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Plugin\Cron;

use Magento\Cron\Model\Config;
use Magento\Framework\App\ResourceConnection;
use SMCstylus\CronManager\Model\JobRunnable;
use SMCstylus\CronManager\Model\OverrideRepository;
use SMCstylus\MainCore\Logger\LoggerManager;

/**
 * Leaves out the jobs cron cannot call (their class or method does not exist, e.g. Magento 1 leftovers in
 * core_config_data), then applies disable and schedule overrides. Must never throw: cron depends on it.
 */
class ConfigPlugin
{
    /** @var OverrideRepository */
    private OverrideRepository $overrides;
    /** @var LoggerManager */
    private LoggerManager $loggerManager;
    /** @var JobRunnable */
    private JobRunnable $runnable;
    /** @var ResourceConnection */
    private ResourceConnection $resource;
    /** @var bool */
    private bool $logged = false;
    /** @var bool waiting rows of left-out jobs are removed once per process */
    private bool $cleaned = false;

    /**
     * @param OverrideRepository $overrides
     * @param LoggerManager $loggerManager
     * @param JobRunnable $runnable
     * @param ResourceConnection $resource
     */
    public function __construct(
        OverrideRepository $overrides,
        LoggerManager $loggerManager,
        JobRunnable $runnable,
        ResourceConnection $resource
    ) {
        $this->overrides = $overrides;
        $this->loggerManager = $loggerManager;
        $this->runnable = $runnable;
        $this->resource = $resource;
    }

    /**
     * @param Config $subject
     * @param mixed $result
     * @return mixed
     */
    public function afterGetJobs(Config $subject, $result)
    {
        try {
            if (!is_array($result)) {
                return $result;
            }
            $out = $result;
            $broken = [];
            foreach ($out as $group => $jobs) {
                foreach (is_array($jobs) ? $jobs : [] as $code => $job) {
                    if (!$this->runnable->isRunnable((string)($job['instance'] ?? ''), (string)($job['method'] ?? ''))) {
                        unset($out[$group][$code]);
                        $broken[] = (string)$code;
                    }
                }
            }
            if ($broken && !$this->cleaned) {
                // Magento would leave their waiting rows waiting forever
                $this->cleaned = true;
                $this->resource->getConnection()->delete(
                    $this->resource->getTableName('cron_schedule'),
                    ['status = ?' => 'pending', 'job_code IN (?)' => $broken]
                );
            }
            foreach ($this->overrides->all() as $code => $ov) {
                foreach ($out as $group => $jobs) {
                    if (!is_array($jobs) || !isset($jobs[$code])) {
                        continue;
                    }
                    if ($ov['is_disabled']) {
                        unset($out[$group][$code]);
                    } elseif ($ov['cron_expr'] !== null) {
                        $out[$group][$code]['schedule'] = $ov['cron_expr'];
                        unset($out[$group][$code]['config_path']);
                    }
                }
            }
            return $out;
        } catch (\Throwable $e) {
            if (!$this->logged) {
                $this->logged = true;
                try {
                    $this->loggerManager->getForModule('SMCstylus_CronManager')
                        ->error('Cron overrides not applied: ' . $e->getMessage());
                } catch (\Throwable $ignored) {
                    // logging must not break cron either
                }
            }
            return $result;
        }
    }
}
