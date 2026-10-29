<?php
/**
 * SMCstylus_CronManager – Detector: cron has stopped.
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

class CronStopped implements DetectorInterface
{
    private const TYPE = 'cron_stopped';

    /** @var Config */
    private Config $config;
    /** @var IncidentRepository */
    private IncidentRepository $incidents;
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * @param Config $config
     * @param IncidentRepository $incidents
     * @param ResourceConnection $resource
     */
    public function __construct(Config $config, IncidentRepository $incidents, ResourceConnection $resource)
    {
        $this->config = $config;
        $this->incidents = $incidents;
        $this->resource = $resource;
    }

    public function run(\DateTimeImmutable $now): void
    {
        $cutoff = $now->getTimestamp() - $this->config->getStoppedThresholdMinutes() * 60;
        $last = $this->lastExecuted();
        if ($last === null) {
            // nothing ever ran: only a fault once the module has been installed longer than the threshold
            $installed = $this->config->getInstalledAt();
            $stopped = $installed !== null && $installed <= $cutoff;
            $details = 'No job has run since the module was installed.';
        } else {
            $stopped = strtotime($last . ' UTC') < $cutoff;
            $details = 'The last job ran at ' . $last . ' UTC.';
        }
        if ($stopped) {
            $this->incidents->open(self::TYPE, null, '', $details);
        } else {
            $this->incidents->resolve(self::TYPE, null, '');
        }
    }

    /**
     * Latest execution time (UTC) of any job but the watch job, for the health URL and admin message.
     */
    public function lastExecutedAt(): ?string
    {
        return $this->lastExecuted();
    }

    protected function lastExecuted(): ?string
    {
        $db = $this->resource->getConnection();
        // ponytail: stock cron_schedule has no index leading with executed_at/scheduled_at, so this is a scan
        // (~10 ms at 16k rows, Magento's own history cleanup bounds it); add an index only if it ever shows
        // the watch job is stamped before it runs, so it can never prove cron is alive
        $value = $db->fetchOne(
            'SELECT MAX(executed_at) FROM ' . $this->resource->getTableName('cron_schedule') . ' WHERE job_code <> ?',
            ['smcstylus_cronmanager_watch']
        );
        return $value === false || $value === null ? null : (string)$value;
    }
}
