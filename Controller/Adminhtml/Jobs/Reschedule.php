<?php
/**
 * SMCstylus_CronManager – Jobs: reschedule / reset.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Controller\Adminhtml\Jobs;

use Magento\Framework\Phrase;

class Reschedule extends AbstractAction
{
    /**
     * An empty expression resets the job to the schedule of its module.
     */
    protected function perform(string $job, string $user): Phrase
    {
        $expr = trim((string)$this->getRequest()->getParam('expr'));
        $this->actions->reschedule($job, $expr === '' ? null : $expr, $user);
        return $expr === ''
            ? __('"%1" is back on the schedule of its module.', $job)
            : __('"%1" is rescheduled to "%2".', $job, $expr);
    }
}
