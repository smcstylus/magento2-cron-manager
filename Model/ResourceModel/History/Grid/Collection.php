<?php
/**
 * SMCstylus_CronManager – History grid collection (cron_schedule).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model\ResourceModel\History\Grid;

use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;

class Collection extends SearchResult
{
    /**
     * @inheritdoc
     */
    protected function _initSelect()
    {
        parent::_initSelect();
        $this->getSelect()->columns([
            'duration' => new \Zend_Db_Expr('TIMESTAMPDIFF(SECOND, main_table.executed_at, main_table.finished_at)'),
        ]);
        return $this;
    }

    /**
     * The duration is a computed column: filter and sort it on its expression.
     *
     * @inheritdoc
     */
    public function addFieldToFilter($field, $condition = null)
    {
        if ($field === 'duration') {
            $field = new \Zend_Db_Expr('TIMESTAMPDIFF(SECOND, main_table.executed_at, main_table.finished_at)');
        }
        return parent::addFieldToFilter($field, $condition);
    }
}
