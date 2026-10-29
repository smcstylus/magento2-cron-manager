<?php
/**
 * SMCstylus_CronManager – Feed row.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model\Data;

class FeedRow
{
    /**
     * @param string $source amasty|magebees
     * @param int $id
     * @param string $name
     * @param string $store store view code(s)
     * @param string $schedule human text, "manual" when unscheduled
     * @param \DateTimeImmutable|null $lastGenerated
     * @param \DateTimeImmutable|null $expectedBy
     * @param string $state used|late|manual|unused
     */
    public function __construct(
        public readonly string $source,
        public readonly int $id,
        public readonly string $name,
        public readonly string $store,
        public readonly string $schedule,
        public readonly ?\DateTimeImmutable $lastGenerated,
        public readonly ?\DateTimeImmutable $expectedBy,
        public readonly string $state
    ) {
    }
}
