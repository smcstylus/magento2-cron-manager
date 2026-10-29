<?php
/**
 * SMCstylus_CronManager – Read-only list of the native cron history lifetimes.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */

declare(strict_types=1);

namespace SMCstylus\CronManager\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Cron\Model\ConfigInterface;
use Magento\Framework\Data\Form\Element\AbstractElement;

class CronHistory extends Field
{
    /** @var ConfigInterface */
    private ConfigInterface $cronConfig;

    /**
     * @param Context $context
     * @param ConfigInterface $cronConfig
     * @param array $data
     */
    public function __construct(Context $context, ConfigInterface $cronConfig, array $data = [])
    {
        $this->cronConfig = $cronConfig;
        parent::__construct($context, $data);
    }

    /**
     * @inheritdoc
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $rows = '';
        foreach (array_keys($this->cronConfig->getJobs()) as $group) {
            $base = 'system/cron/' . $group . '/';
            $rows .= sprintf(
                '<li><strong>%s</strong>: %s / %s</li>',
                $this->escapeHtml($group),
                $this->escapeHtml((string)__('success %1 min', (int)$this->_scopeConfig->getValue($base . 'history_success_lifetime'))),
                $this->escapeHtml((string)__('failure %1 min', (int)$this->_scopeConfig->getValue($base . 'history_failure_lifetime')))
            );
        }
        $url = $this->getUrl('adminhtml/system_config/edit', ['section' => 'system']);
        return '<ul>' . $rows . '</ul><a href="' . $this->escapeUrl($url) . '">'
            . $this->escapeHtml((string)__('System > Cron (Scheduled Tasks)')) . '</a>';
    }
}
