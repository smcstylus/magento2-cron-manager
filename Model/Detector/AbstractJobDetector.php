<?php
/**
 * SMCstylus_CronManager – Per-job detector base.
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

/**
 * Subclasses find the jobs that have the problem right now; this opens an incident for each,
 * and resolves the open ones that are over, or whose job is now excluded, disabled or gone.
 */
abstract class AbstractJobDetector implements DetectorInterface
{
    protected const TYPE = '';

    /** @var JobCatalog */
    protected JobCatalog $catalog;
    /** @var Config */
    protected Config $config;
    /** @var IncidentRepository */
    protected IncidentRepository $incidents;
    /** @var ResourceConnection */
    protected ResourceConnection $resource;

    /**
     * @param JobCatalog $catalog
     * @param Config $config
     * @param IncidentRepository $incidents
     * @param ResourceConnection $resource
     */
    public function __construct(
        JobCatalog $catalog,
        Config $config,
        IncidentRepository $incidents,
        ResourceConnection $resource
    ) {
        $this->catalog = $catalog;
        $this->config = $config;
        $this->incidents = $incidents;
        $this->resource = $resource;
    }

    /**
     * @param \DateTimeImmutable $now
     * @param string[] $codes jobs worth evaluating
     * @return array<string, string> job code => details, for the jobs with the problem
     */
    abstract protected function problems(\DateTimeImmutable $now, array $codes): array;

    public function run(\DateTimeImmutable $now): void
    {
        $excluded = $this->config->getExcludedJobs();
        $eligible = [];
        $dropped = [];
        foreach ($this->catalog->all() as $code => $job) {
            $code = (string)$code;
            if ($job->disabled || in_array($code, $excluded, true)) {
                $dropped[$code] = true;
            } else {
                $eligible[$code] = true;
            }
        }
        $problems = $eligible ? $this->problems($now, array_map('strval', array_keys($eligible))) : [];
        foreach ($problems as $code => $details) {
            $this->incidents->open(static::TYPE, (string)$code, '', $details);
        }
        foreach ($this->incidents->openIncidents() as $incident) {
            $code = (string)$incident['job_code'];
            if ($incident['type'] === static::TYPE
                && (!isset($eligible[$code]) || !isset($problems[$code]))
            ) {
                $this->incidents->resolve(static::TYPE, $code, (string)$incident['subject_key']);
            }
        }
    }

    protected function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }

    protected function utc(\DateTimeImmutable $at, int $minutesAgo = 0): string
    {
        return $at->setTimezone(new \DateTimeZone('UTC'))->modify("-$minutesAgo minutes")->format('Y-m-d H:i:s');
    }
}
