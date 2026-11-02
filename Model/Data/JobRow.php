<?php
/**
 * SMCstylus_CronManager – Cron job row.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model\Data;

class JobRow
{
    /**
     * @param string $code
     * @param string $group
     * @param string $instance
     * @param string $method
     * @param string|null $configExpr
     * @param string|null $effectiveExpr
     * @param bool $overridden
     * @param bool $disabled
     * @param string $module
     * @param \DateTimeImmutable|null $nextRun
     * @param \DateTimeImmutable|null $lastRun
     * @param string|null $lastStatus
     * @param float|null $avgSeconds
     * @param float|null $successRate
     * @param bool $runnable false when the instance (class or DI virtual type) or the method does not exist
     */
    public function __construct(
        public readonly string $code,
        public readonly string $group,
        public readonly string $instance,
        public readonly string $method,
        public readonly ?string $configExpr,
        public readonly ?string $effectiveExpr,
        public readonly bool $overridden,
        public readonly bool $disabled,
        public readonly string $module,
        public readonly ?\DateTimeImmutable $nextRun,
        public readonly ?\DateTimeImmutable $lastRun,
        public readonly ?string $lastStatus,
        public readonly ?float $avgSeconds,
        public readonly ?float $successRate,
        public readonly bool $runnable = true
    ) {
    }
}
