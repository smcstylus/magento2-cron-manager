<?php
/**
 * SMCstylus_CronManager – Detector: job keeps failing.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model\Detector;

class JobFailing extends AbstractJobDetector
{
    protected const TYPE = 'job_failing';

    protected function problems(\DateTimeImmutable $now, array $codes): array
    {
        $db = $this->resource->getConnection();
        $table = $this->table('cron_schedule');
        $n = $this->config->getFailingRuns();
        $candidates = $db->fetchCol(
            $db->select()->distinct()->from($table, 'job_code')->where('status = ?', 'error')->where('job_code IN (?)', $codes)
        );
        $out = [];
        foreach ($candidates as $code) {
            $rows = $db->fetchAll(
                $db->select()->from($table, ['status', 'messages'])->where('job_code = ?', $code)
                    ->where('status IN (?)', ['success', 'error'])
                    ->order(['scheduled_at DESC', 'schedule_id DESC'])->limit($n)
            );
            if (count($rows) === $n && count(array_filter($rows, static fn($r) => $r['status'] === 'error')) === $n) {
                $out[$code] = mb_substr(trim((string)$rows[0]['messages']), 0, 300);
            }
        }
        return $out;
    }
}
