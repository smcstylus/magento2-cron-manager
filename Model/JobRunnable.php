<?php
/**
 * SMCstylus_CronManager – tells whether cron can call a job.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model;

use Magento\Framework\ObjectManager\ConfigInterface as DiConfig;

class JobRunnable
{
    /** @var DiConfig */
    private DiConfig $diConfig;

    /**
     * @param DiConfig $diConfig
     */
    public function __construct(DiConfig $diConfig)
    {
        $this->diConfig = $diConfig;
    }

    /**
     * True when cron can call the job: the instance is a class, a DI virtual type or an interface with a preference,
     * and the method exists. False for leftovers such as a Magento 1 "log/cron" in core_config_data.
     *
     * @param string $instance
     * @param string $method
     * @return bool
     */
    public function isRunnable(string $instance, string $method): bool
    {
        $instance = ltrim($instance, '\\');
        if ($instance === '' || $method === '') {
            return false;
        }
        // virtual type -> its class, interface -> its preference, as the object manager does when cron creates it
        $class = ltrim((string)$this->diConfig->getPreference($this->diConfig->getInstanceType($instance)), '\\');
        return (class_exists($class) || interface_exists($class)) && method_exists($class, $method);
    }
}
