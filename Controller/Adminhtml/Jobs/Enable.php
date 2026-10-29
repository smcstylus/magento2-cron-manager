<?php
/**
 * SMCstylus_CronManager – Jobs: enable.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Controller\Adminhtml\Jobs;

use Magento\Framework\Phrase;

class Enable extends AbstractAction
{
    /**
     * @inheritdoc
     */
    protected function perform(string $job, string $user): Phrase
    {
        $this->actions->enable($job, $user);
        return __('"%1" is enabled.', $job);
    }
}
