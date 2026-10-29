<?php
/**
 * SMCstylus_CronManager – Base of the Jobs POST actions.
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
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\CronManager\Model\JobActions;
use SMCstylus\MainCore\Logger\LoggerManager;

abstract class AbstractAction extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_CronManager::manage';

    /** @var JobActions */
    protected JobActions $actions;
    /** @var LoggerManager */
    protected LoggerManager $loggerManager;

    /**
     * @param Context $context
     * @param JobActions $actions
     * @param LoggerManager $loggerManager
     */
    public function __construct(Context $context, JobActions $actions, LoggerManager $loggerManager)
    {
        parent::__construct($context);
        $this->actions = $actions;
        $this->loggerManager = $loggerManager;
    }

    /**
     * Runs the action and returns the success message.
     *
     * @param string $job
     * @param string $user
     * @return \Magento\Framework\Phrase
     */
    abstract protected function perform(string $job, string $user): \Magento\Framework\Phrase;

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $job = (string)$this->getRequest()->getParam('job');
        try {
            $this->messageManager->addSuccessMessage($this->perform($job, (string)$this->_auth->getUser()->getUserName()));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_CronManager')->error('Job action failed: ' . $e->getMessage());
            $this->messageManager->addErrorMessage(__('The action failed. See the Cron Manager log.'));
        }
        // back to the page with the filters it had
        parse_str((string)$this->getRequest()->getParam('back'), $query);
        $query = array_filter(
            array_intersect_key($query, array_flip(['module', 'group', 'status', 'problems'])),
            'is_string'
        );
        return $this->resultRedirectFactory->create()->setPath('*/*/index', ['_query' => $query]);
    }
}
