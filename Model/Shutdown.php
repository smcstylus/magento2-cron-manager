<?php
/**
 * SMCstylus_CronManager – Shutdown hook.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model;

/**
 * Thin wrapper so tests can capture the callback instead of running it at exit.
 */
class Shutdown
{
    public function register(callable $callback): void
    {
        register_shutdown_function($callback);
    }
}
