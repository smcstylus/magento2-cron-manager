<?php
/**
 * SMCstylus_CronManager – Overview page block.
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
use SMCstylus\CronManager\Model\Config;
use SMCstylus\CronManager\Model\Detector\CronStopped;
use SMCstylus\CronManager\Model\IncidentRepository;

class Overview extends Base
{
    /** @var CronStopped */
    private CronStopped $cronStopped;
    /** @var Config */
    private Config $config;
    /** @var IncidentRepository */
    private IncidentRepository $incidents;
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * @param Context $context
     * @param CronStopped $cronStopped
     * @param Config $config
     * @param IncidentRepository $incidents
     * @param ResourceConnection $resource
     * @param array $data
     */
    public function __construct(
        Context $context,
        CronStopped $cronStopped,
        Config $config,
        IncidentRepository $incidents,
        ResourceConnection $resource,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->cronStopped = $cronStopped;
        $this->config = $config;
        $this->incidents = $incidents;
        $this->resource = $resource;
    }

    /**
     * @return array{ok: bool, never: bool, threshold: int, last: ?int, ago: int}
     */
    public function status(): array
    {
        $threshold = $this->config->getStoppedThresholdMinutes();
        $raw = $this->cronStopped->lastExecutedAt();
        $last = $raw === null ? null : strtotime($raw . ' UTC');
        $ago = $last === null ? 0 : max(0, time() - $last);
        return ['ok' => $last !== null && $ago <= $threshold * 60, 'never' => $last === null,
            'threshold' => $threshold, 'last' => $last ?: null, 'ago' => $ago];
    }

    public function hasRecipients(): bool
    {
        return $this->config->getRecipients() !== [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function openIncidents(): array
    {
        return $this->incidents->openIncidents();
    }

    /**
     * @param string $type
     * @return string
     */
    public function incidentLabel(string $type): string
    {
        $labels = [
            'cron_stopped' => __('Cron stopped'), 'job_failing' => __('Job failing'), 'job_stuck' => __('Job stuck'),
            'job_missed' => __('Job missed'), 'job_partial' => __('Job partial'), 'feed_stale' => __('Feed stale'),
        ];
        return (string)($labels[$type] ?? $type);
    }

    /**
     * Five slowest successful jobs over the last 24 hours, by average duration.
     *
     * @return list<array{code: string, seconds: float, runs: int}>
     */
    public function slowest(): array
    {
        $db = $this->resource->getConnection();
        $rows = $db->fetchAll(
            'SELECT job_code, AVG(TIMESTAMPDIFF(SECOND, executed_at, finished_at)) AS secs, COUNT(*) AS runs FROM '
            . $this->resource->getTableName('cron_schedule')
            . " WHERE status = 'success' AND finished_at IS NOT NULL AND executed_at >= ? GROUP BY job_code ORDER BY secs DESC, job_code LIMIT 5",
            [gmdate('Y-m-d H:i:s', time() - 86400)]
        );
        return array_map(static fn($r) => ['code' => (string)$r['job_code'], 'seconds' => (float)$r['secs'], 'runs' => (int)$r['runs']], $rows);
    }

    /**
     * @param float $s
     * @return string
     */
    public function duration(float $s): string
    {
        return $s >= 90 ? sprintf('%d min %02d s', intdiv((int)$s, 60), (int)$s % 60) : number_format($s, 1) . ' s';
    }
}
