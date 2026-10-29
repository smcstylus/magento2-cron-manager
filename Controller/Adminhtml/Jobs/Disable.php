<?php
/**
 * SMCstylus_CronManager – Jobs: disable.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Controller\Adminhtml\Jobs;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use SMCstylus\CronManager\Model\JobActions;

class Disable extends AbstractAction
{
    /**
     * @inheritdoc
     */
    protected function perform(string $job, string $user): Phrase
    {
        if (in_array($job, JobActions::CRITICAL, true) && $this->getRequest()->getParam('confirm_critical') !== '1') {
            throw new LocalizedException(__('"%1" is a critical job: confirm twice to disable it.', $job));
        }
        $this->actions->disable($job, $user);
        return __('"%1" is disabled and its pending runs were removed.', $job);
    }
}
