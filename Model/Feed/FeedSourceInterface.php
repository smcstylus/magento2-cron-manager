<?php
/**
 * SMCstylus_CronManager – Feed source contract.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model\Feed;

use SMCstylus\CronManager\Model\Data\FeedRow;

interface FeedSourceInterface
{
    public function code(): string;

    /**
     * Module enabled, table present and the settings switch on.
     */
    public function isAvailable(): bool;

    /**
     * @param \DateTimeImmutable $now
     * @return FeedRow[]
     */
    public function feeds(\DateTimeImmutable $now): array;
}
