<?php
/**
 * SMCstylus_CronManager – Overview timeline block.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Block\Adminhtml;

use Magento\Backend\Block\Template\Context;
use Magento\Framework\App\ResourceConnection;

class Timeline extends Base
{
    public const RANGES = ['6h' => 21600, '24h' => 86400, '7d' => 604800];
    public const MAX_LANES = 60;
    private const BUCKETS = ['6h' => 120, '24h' => 300, '7d' => 900];
    /** worst status wins inside a bucket */
    private const RANK = ['success' => 0, 'running' => 1, 'missed' => 2, 'error' => 3];

    /** @var ResourceConnection */
    private ResourceConnection $resource;
    /** @var int jobs with runs in the last window, before the lane cap */
    private int $totalLanes = 0;

    /**
     * @param Context $context
     * @param ResourceConnection $resource
     * @param array $data
     */
    public function __construct(Context $context, ResourceConnection $resource, array $data = [])
    {
        parent::__construct($context, $data);
        $this->resource = $resource;
    }

    /**
     * @return string 6h, 24h or 7d
     */
    public function getRange(): string
    {
        $r = (string)$this->getRequest()->getParam('range');
        return isset(self::RANGES[$r]) ? $r : '24h';
    }

    /**
     * @param string $range
     * @return int seconds shown
     */
    public function span(string $range): int
    {
        return self::RANGES[$range] ?? self::RANGES['24h'];
    }

    /**
     * @return int
     */
    public function getTotalLanes(): int
    {
        return $this->totalLanes;
    }

    /**
     * @param string $range
     * @return int bucket length in seconds: 2 min for 6h, 5 min for 24h, 15 min for 7d
     */
    public function bucketSeconds(string $range): int
    {
        return self::BUCKETS[$range] ?? self::BUCKETS['24h'];
    }

    /**
     * Busiest jobs first, at most MAX_LANES. Runs are collapsed into buckets, the worst status wins.
     *
     * @param string $range 6h, 24h or 7d
     * @param int|null $now unix time, for tests
     * @return array<string, list<array{start: int, end: int, status: string}>>
     */
    public function lanes(string $range, ?int $now = null): array
    {
        $now ??= time();
        $from = $now - $this->span($range);
        $size = $this->bucketSeconds($range);
        $byJob = [];
        $runs = [];
        foreach ($this->rows($from, $now, $size) as $r) {
            $b = intdiv((int)$r['start'], $size) * $size;
            $job = $r['job_code'];
            $runs[$job] = ($runs[$job] ?? 0) + (int)($r['n'] ?? 1);
            if (!isset($byJob[$job][$b]) || self::RANK[$r['status']] > self::RANK[$byJob[$job][$b]]) {
                $byJob[$job][$b] = $r['status'];
            }
        }
        $this->totalLanes = count($byJob);
        uksort($byJob, static fn($a, $b) => [$runs[$b], $a] <=> [$runs[$a], $b]);
        $lanes = [];
        foreach (array_slice($byJob, 0, self::MAX_LANES, true) as $job => $cells) {
            $lanes[$job] = $this->merge($cells, $size, $from, $now);
        }
        return $lanes;
    }

    /**
     * Grouped in SQL: one row per job, bucket and status.
     *
     * @param int $from
     * @param int $to
     * @param int $size bucket seconds
     * @return array<int, array{job_code: string, status: string, start: int, n: int}>
     */
    protected function rows(int $from, int $to, int $size): array
    {
        $db = $this->resource->getConnection();
        $out = [];
        // seconds since the epoch computed without the session time zone: cron_schedule is UTC
        $rows = $db->fetchAll(
            'SELECT job_code, status, FLOOR(TIMESTAMPDIFF(SECOND, \'1970-01-01\', scheduled_at) / ' . (int)$size . ') * ' . (int)$size
            . ' AS start, COUNT(*) AS n FROM ' . $this->resource->getTableName('cron_schedule')
            . " WHERE status IN ('success', 'error', 'running', 'missed') AND scheduled_at BETWEEN ? AND ?"
            . ' GROUP BY job_code, status, start',
            [gmdate('Y-m-d H:i:s', $from), gmdate('Y-m-d H:i:s', $to)]
        );
        foreach ($rows as $r) {
            $out[] = ['job_code' => (string)$r['job_code'], 'status' => (string)$r['status'], 'start' => (int)$r['start'], 'n' => (int)$r['n']];
        }
        return $out;
    }

    /**
     * @param array<int, string> $cells bucket start => status
     * @param int $size
     * @param int $from
     * @param int $to
     * @return list<array{start: int, end: int, status: string}> adjacent buckets of one status merged
     */
    private function merge(array $cells, int $size, int $from, int $to): array
    {
        ksort($cells);
        $out = [];
        foreach ($cells as $b => $status) {
            $last = count($out) - 1;
            if ($last >= 0 && $out[$last]['status'] === $status && $out[$last]['end'] === $b) {
                $out[$last]['end'] = $b + $size;
            } else {
                $out[] = ['start' => $b, 'end' => $b + $size, 'status' => $status];
            }
        }
        foreach ($out as &$o) {
            $o['start'] = max($from, $o['start']);
            $o['end'] = min($to, $o['end']);
        }
        return $out;
    }
}
