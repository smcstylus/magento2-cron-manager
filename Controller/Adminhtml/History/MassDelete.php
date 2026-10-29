<?php
/**
 * SMCstylus_CronManager – History mass delete.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Controller\Adminhtml\History;

class MassDelete extends AbstractMass
{
    /**
     * @inheritdoc
     */
    protected function apply(array $items): void
    {
        foreach ($items as $item) {
            $item->delete();
        }
        $this->messageManager->addSuccessMessage(__('%1 history row(s) deleted.', count($items)));
    }
}
