<?php
/**
 * SMCstylus_CronManager – Detector contract.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model\Detector;

interface DetectorInterface
{
    /**
     * Opens and resolves the incidents of its own type.
     */
    public function run(\DateTimeImmutable $now): void;
}
