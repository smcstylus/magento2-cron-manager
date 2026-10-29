<?php
/**
 * SMCstylus_CronManager – Detector: job misses its schedule.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model\Detector;

class JobMissed extends AbstractJobDetector
{
    protected const TYPE = 'job_missed';

    protected function problems(\DateTimeImmutable $now, array $codes): array
    {
        $db = $this->resource->getConnection();
        $rows = $db->fetchPairs(
            $db->select()->from($this->table('cron_schedule'), ['job_code', 'COUNT(*)'])
                ->where('status = ?', 'missed')->where('scheduled_at >= ?', $this->utc($now, 60))
                ->where('job_code IN (?)', $codes)->group('job_code')
                ->having('COUNT(*) >= ?', $this->config->getMissedPerHour())
        );
        return array_map(static fn($count) => $count . ' missed runs in the last hour', $rows);
    }
}
