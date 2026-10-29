<?php
/**
 * SMCstylus_CronManager – Records an Amasty Feed export as a run report.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use SMCstylus\CronManager\Model\RunReportRepository;
use SMCstylus\MainCore\Logger\LoggerManager;

/**
 * Listens to amfeed_export_end without depending on Amasty: the feed is a plain object.
 */
class RecordAmastyFeedExport implements ObserverInterface
{
    /** @var RunReportRepository */
    private RunReportRepository $reports;
    /** @var LoggerManager */
    private LoggerManager $loggerManager;

    /**
     * @param RunReportRepository $reports
     * @param LoggerManager $loggerManager
     */
    public function __construct(RunReportRepository $reports, LoggerManager $loggerManager)
    {
        $this->reports = $reports;
        $this->loggerManager = $loggerManager;
    }

    public function execute(Observer $observer): void
    {
        try {
            $feed = $observer->getData('feed');
            if (!is_object($feed) || !is_callable([$feed, 'getId']) || $feed->getId() === null) {
                return;
            }
            $this->reports->add('amfeed_export:' . $feed->getId(), null, 0, 0, 0, 'export_end', 0.0);
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_CronManager')->error('Feed export report failed: ' . $e->getMessage());
        }
    }
}
