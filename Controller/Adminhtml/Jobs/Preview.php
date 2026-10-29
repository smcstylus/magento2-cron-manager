<?php
/**
 * SMCstylus_CronManager – Jobs: next runs of a cron expression, as JSON.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Controller\Adminhtml\Jobs;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use SMCstylus\CronManager\Model\CronExpression;

class Preview extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_CronManager::view';

    /** @var JsonFactory */
    private JsonFactory $jsonFactory;
    /** @var CronExpression */
    private CronExpression $cronExpression;
    /** @var TimezoneInterface */
    private TimezoneInterface $timezone;

    /**
     * @param Context $context
     * @param JsonFactory $jsonFactory
     * @param CronExpression $cronExpression
     * @param TimezoneInterface $timezone
     */
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        CronExpression $cronExpression,
        TimezoneInterface $timezone
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->cronExpression = $cronExpression;
        $this->timezone = $timezone;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $expr = trim((string)$this->getRequest()->getParam('expr'));
        $valid = $expr !== '' && $this->cronExpression->isValid($expr);
        $runs = [];
        if ($valid) {
            foreach ($this->cronExpression->nextRuns($expr, 5, new \DateTimeImmutable('now', new \DateTimeZone('UTC'))) as $d) {
                $runs[] = $this->timezone->date($d)->format('Y-m-d H:i');
            }
        }
        return $this->jsonFactory->create()->setData(['valid' => $valid, 'runs' => $runs]);
    }
}
