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
use SMCstylus\CronManager\Model\OverrideRepository;
use SMCstylus\MainCore\Logger\LoggerManager;

/**
 * Applies disable and schedule overrides. Must never throw: cron depends on it.
 */
class ConfigPlugin
{
    /** @var OverrideRepository */
    private OverrideRepository $overrides;
    /** @var LoggerManager */
    private LoggerManager $loggerManager;
    /** @var bool */
    private bool $logged = false;

    /**
     * @param OverrideRepository $overrides
     * @param LoggerManager $loggerManager
     */
    public function __construct(OverrideRepository $overrides, LoggerManager $loggerManager)
    {
        $this->overrides = $overrides;
        $this->loggerManager = $loggerManager;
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
