<?php
/**
 * SMCstylus_CronManager – History mass "Mark as failed".
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Controller\Adminhtml\History;

use Magento\Backend\App\Action\Context;
use Magento\Cron\Model\ResourceModel\Schedule\CollectionFactory;
use Magento\Ui\Component\MassAction\Filter;
use SMCstylus\CronManager\Model\JobActions;

class MassMarkFailed extends AbstractMass
{
    /** @var JobActions */
    private JobActions $actions;

    /**
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     * @param JobActions $actions
     */
    public function __construct(Context $context, Filter $filter, CollectionFactory $collectionFactory, JobActions $actions)
    {
        parent::__construct($context, $filter, $collectionFactory);
        $this->actions = $actions;
    }

    /**
     * @inheritdoc
     */
    protected function apply(array $items): void
    {
        $changed = 0;
        foreach ($items as $item) {
            if ($item->getStatus() === 'running') {
                $this->actions->markFailed((int)$item->getId());
                $changed++;
            }
        }
        $this->messageManager->addSuccessMessage(
            __('%1 of %2 selected row(s) were running and are now marked as failed.', $changed, count($items))
        );
    }
}
