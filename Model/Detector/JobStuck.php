<?php
/**
 * SMCstylus_CronManager – Detector: job stuck running.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model\Detector;

class JobStuck extends AbstractJobDetector
{
    protected const TYPE = 'job_stuck';

    protected function problems(\DateTimeImmutable $now, array $codes): array
    {
        $db = $this->resource->getConnection();
        $rows = $db->fetchPairs(
            $db->select()->from($this->table('cron_schedule'), ['job_code', 'MIN(executed_at)'])
                ->where('status = ?', 'running')
                ->where('executed_at < ?', $this->utc($now, $this->config->getStuckMinutes()))
                ->where('job_code IN (?)', $codes)->group('job_code')
        );
        return array_map(static fn($since) => 'Running since ' . $since . ' UTC', $rows);
    }
}
