<?php
/**
 * SMCstylus_CronManager – Run report storage.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model;

use Magento\Framework\App\ResourceConnection;

class RunReportRepository
{
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(ResourceConnection $resource)
    {
        $this->resource = $resource;
    }

    public function add(
        string $jobCode,
        ?int $scheduleId,
        int $claimed,
        int $processed,
        int $failed,
        string $stoppedBy,
        float $seconds
    ): void {
        $this->resource->getConnection()->insert($this->table(), [
            'job_code' => $jobCode,
            'schedule_id' => $scheduleId,
            'claimed' => $claimed,
            'processed' => $processed,
            'failed' => $failed,
            'stopped_by' => mb_substr($stoppedBy, 0, 32),
            'seconds' => $seconds,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>> newest first
     */
    public function latest(string $jobCode, int $limit): array
    {
        $db = $this->resource->getConnection();
        return $db->fetchAll(
            $db->select()->from($this->table())->where('job_code = ?', $jobCode)
                ->order(['created_at DESC', 'report_id DESC'])->limit(max(1, $limit))
        );
    }

    public function purgeOlderThan(int $days): int
    {
        return (int)$this->resource->getConnection()->delete(
            $this->table(),
            ['created_at < ?' => gmdate('Y-m-d H:i:s', time() - $days * 86400)]
        );
    }

    private function table(): string
    {
        return $this->resource->getTableName('smcstylus_cron_run_report');
    }
}
