<?php
/**
 * SMCstylus_CronManager – Detector: runs that finish with failed items.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model\Detector;

use Magento\Framework\App\ResourceConnection;
use SMCstylus\CronManager\Model\Config;
use SMCstylus\CronManager\Model\IncidentRepository;
use SMCstylus\CronManager\Model\JobCatalog;
use SMCstylus\CronManager\Model\RunReportRepository;

class JobPartial extends AbstractJobDetector
{
    protected const TYPE = 'job_partial';

    /** @var RunReportRepository */
    private RunReportRepository $reports;

    /**
     * @param JobCatalog $catalog
     * @param Config $config
     * @param IncidentRepository $incidents
     * @param ResourceConnection $resource
     * @param RunReportRepository $reports
     */
    public function __construct(
        JobCatalog $catalog,
        Config $config,
        IncidentRepository $incidents,
        ResourceConnection $resource,
        RunReportRepository $reports
    ) {
        parent::__construct($catalog, $config, $incidents, $resource);
        $this->reports = $reports;
    }

    protected function problems(\DateTimeImmutable $now, array $codes): array
    {
        $db = $this->resource->getConnection();
        $n = $this->config->getFailingRuns();
        $candidates = $db->fetchCol(
            $db->select()->distinct()->from($this->table('smcstylus_cron_run_report'), 'job_code')
                ->where('failed > 0')->where('job_code IN (?)', $codes)
        );
        $out = [];
        foreach ($candidates as $code) {
            $rows = $this->reports->latest($code, $n);
            if (count($rows) === $n && count(array_filter($rows, static fn($r) => (int)$r['failed'] > 0)) === $n) {
                $out[$code] = sprintf('Last run: %d of %d items failed', $rows[0]['failed'], $rows[0]['claimed']);
            }
        }
        return $out;
    }
}
