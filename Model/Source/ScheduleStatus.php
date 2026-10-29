<?php
/**
 * SMCstylus_CronManager – Cron schedule statuses.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

class ScheduleStatus implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        $out = [];
        foreach (['pending', 'running', 'success', 'missed', 'error'] as $s) {
            $out[] = ['value' => $s, 'label' => __(ucfirst($s))];
        }
        return $out;
    }
}
