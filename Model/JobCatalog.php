<?php
/**
 * SMCstylus_CronManager – Job catalog (cron config + overrides + run stats).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model;

use Magento\Cron\Model\Config\Data as CronConfigData;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use SMCstylus\CronManager\Model\Data\JobRow;

class JobCatalog
{
    /** @var CronConfigData */
    private CronConfigData $cronData;
    /** @var ResourceConnection */
    private ResourceConnection $resource;
    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;
    /** @var CronExpression */
    private CronExpression $cronExpression;
    /** @var OverrideRepository */
    private OverrideRepository $overrides;
    /** @var JobRunnable */
    private JobRunnable $runnable;

    /**
     * @param CronConfigData $cronData
     * @param ResourceConnection $resource
     * @param ScopeConfigInterface $scopeConfig
     * @param CronExpression $cronExpression
     * @param OverrideRepository $overrides
     * @param JobRunnable $runnable
     */
    public function __construct(
        CronConfigData $cronData,
        ResourceConnection $resource,
        ScopeConfigInterface $scopeConfig,
        CronExpression $cronExpression,
        OverrideRepository $overrides,
        JobRunnable $runnable
    ) {
        $this->cronData = $cronData;
        $this->resource = $resource;
        $this->scopeConfig = $scopeConfig;
        $this->cronExpression = $cronExpression;
        $this->overrides = $overrides;
        $this->runnable = $runnable;
    }

    /**
     * @return JobRow[] keyed by job code
     */
    public function all(): array
    {
        $overrides = $this->overrides->all();
        $stats = $this->stats();
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        $rows = [];
        foreach ($this->cronData->getJobs() as $group => $jobs) {
            foreach ($jobs as $code => $job) {
                $configExpr = $job['schedule'] ?? null;
                if (($configExpr === null || $configExpr === '') && !empty($job['config_path'])) {
                    $configExpr = (string)$this->scopeConfig->getValue($job['config_path']);
                }
                $configExpr = ($configExpr === null || $configExpr === '') ? null : (string)$configExpr;
                $ov = $overrides[$code] ?? null;
                $override = $ov['cron_expr'] ?? null;
                $overridden = $override !== null && $override !== '';
                $effective = $overridden ? $override : $configExpr;
                $disabled = $ov !== null && $ov['is_disabled'];
                $s = $stats[$code] ?? [];

                $next = null;
                if (!$disabled) {
                    $next = !empty($s['next_pending']) ? $this->utc($s['next_pending'])
                        : ($effective !== null ? ($this->cronExpression->nextRuns($effective, 1, $now)[0] ?? null) : null);
                }
                $rows[$code] = new JobRow(
                    (string)$code,
                    (string)$group,
                    (string)($job['instance'] ?? ''),
                    (string)($job['method'] ?? ''),
                    $configExpr,
                    $effective,
                    $overridden,
                    $disabled,
                    $this->module((string)($job['instance'] ?? '')),
                    $next,
                    !empty($s['last_run']) ? $this->utc($s['last_run']) : null,
                    $s['last_status'] ?? null,
                    isset($s['avg_seconds']) ? (float)$s['avg_seconds'] : null,
                    isset($s['ok']) && ($s['ok'] + $s['err']) > 0 ? $s['ok'] / ($s['ok'] + $s['err']) : null,
                    $this->isRunnable((string)($job['instance'] ?? ''), (string)($job['method'] ?? ''))
                );
            }
        }
        return $rows;
    }

    /**
     * @param string $jobCode
     * @return JobRow|null
     */
    public function get(string $jobCode): ?JobRow
    {
        return $this->all()[$jobCode] ?? null;
    }

    /**
     * Run stats per job from cron_schedule: two queries in total, not per job.
     *
     * @return array<string, array>
     */
    private function stats(): array
    {
        $db = $this->resource->getConnection();
        $t = $this->resource->getTableName('cron_schedule');
        $since = gmdate('Y-m-d H:i:s', time() - 7 * 86400);
        $stats = [];
        foreach ($db->fetchAll("SELECT job_code,
                MIN(CASE WHEN status = 'pending' AND scheduled_at >= :now THEN scheduled_at END) AS next_pending,
                MAX(executed_at) AS last_run,
                AVG(CASE WHEN status = 'success' AND executed_at >= :since
                    THEN TIMESTAMPDIFF(SECOND, executed_at, finished_at) END) AS avg_seconds,
                SUM(status = 'success' AND executed_at >= :since) AS ok,
                SUM(status = 'error' AND executed_at >= :since) AS err
            FROM $t GROUP BY job_code", ['since' => $since, 'now' => gmdate('Y-m-d H:i:s')]) as $r) {
            $stats[$r['job_code']] = $r;
        }
        // newest settled row by scheduled_at: Magento writes missed rows without executed_at
        foreach ($db->fetchAll("SELECT s.job_code, MAX(s.status) AS status, MAX(COALESCE(s.executed_at, s.scheduled_at)) AS last_run
            FROM $t s
            JOIN (SELECT job_code, MAX(scheduled_at) AS m FROM $t
                  WHERE status IN ('success', 'error', 'missed', 'running') GROUP BY job_code) l
              ON l.job_code = s.job_code AND l.m = s.scheduled_at
            WHERE s.status IN ('success', 'error', 'missed', 'running') GROUP BY s.job_code") as $r) {
            $stats[$r['job_code']]['last_status'] = $r['status'];
            $stats[$r['job_code']]['last_run'] = $r['last_run'];
        }
        return $stats;
    }

    /**
     * @param string $instance
     * @param string $method
     * @return bool
     */
    public function isRunnable(string $instance, string $method): bool
    {
        return $this->runnable->isRunnable($instance, $method);
    }

    private function utc(string $dt): \DateTimeImmutable
    {
        return new \DateTimeImmutable($dt, new \DateTimeZone('UTC'));
    }

    private function module(string $instance): string
    {
        $parts = explode('\\', ltrim($instance, '\\'));
        return count($parts) >= 2 ? $parts[0] . '_' . $parts[1] : $parts[0];
    }
}
