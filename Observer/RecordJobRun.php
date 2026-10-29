<?php
/**
 * SMCstylus_CronManager – Records the report of a SMCstylus bounded job run.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Observer;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use SMCstylus\CronManager\Model\RunReportRepository;
use SMCstylus\MainCore\Logger\LoggerManager;

class RecordJobRun implements ObserverInterface
{
    /** @var RunReportRepository */
    private RunReportRepository $reports;
    /** @var ResourceConnection */
    private ResourceConnection $resource;
    /** @var LoggerManager */
    private LoggerManager $loggerManager;

    /**
     * @param RunReportRepository $reports
     * @param ResourceConnection $resource
     * @param LoggerManager $loggerManager
     */
    public function __construct(RunReportRepository $reports, ResourceConnection $resource, LoggerManager $loggerManager)
    {
        $this->reports = $reports;
        $this->resource = $resource;
        $this->loggerManager = $loggerManager;
    }

    public function execute(Observer $observer): void
    {
        try {
            $code = (string)$observer->getData('job_code');
            $s = $observer->getData('summary');
            if ($code === '' || $s === null) {
                return;
            }
            $db = $this->resource->getConnection();
            $id = $db->fetchOne(
                $db->select()->from($this->resource->getTableName('cron_schedule'), 'schedule_id')
                    ->where('job_code = ?', $code)->where('status = ?', 'running')
                    ->order('schedule_id DESC')->limit(1)
            );
            $this->reports->add(
                $code,
                $id === false ? null : (int)$id,
                (int)$s->claimed,
                (int)$s->processed,
                (int)$s->failed,
                (string)$s->stoppedBy,
                (float)$s->seconds
            );
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_CronManager')->error('Run report failed: ' . $e->getMessage());
        }
    }
}
