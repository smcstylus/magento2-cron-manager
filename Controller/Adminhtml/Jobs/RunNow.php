<?php
/**
 * SMCstylus_CronManager – Jobs: run now.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Controller\Adminhtml\Jobs;

use Magento\Framework\Phrase;

class RunNow extends AbstractAction
{
    /**
     * @inheritdoc
     */
    protected function perform(string $job, string $user): Phrase
    {
        $this->actions->runNow($job);
        return __('"%1" is queued: the next cron run (within a minute) picks it up.', $job);
    }
}
