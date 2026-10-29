<?php
/**
 * SMCstylus_CronManager – About page block.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Block\Adminhtml\About;

use SMCstylus\MainCore\Block\Adminhtml\AbstractAbout;

class Index extends AbstractAbout
{
    /**
     * @inheritdoc
     */
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_CronManager';
    }

    /**
     * @inheritdoc
     */
    public function getIconClass(): string
    {
        return 'ri-timer-line';
    }

    /**
     * @inheritdoc
     */
    public function getHelpUrl(): ?string
    {
        return $this->getUrl('smccronmanager/help/index');
    }

    /**
     * @inheritdoc
     */
    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_cron_manager']);
    }

    /**
     * @inheritdoc
     */
    public function getCapabilityGroups(): array
    {
        return [
            [
                'label' => (string)__('What it does'),
                'items' => [
                    ['icon' => 'ri-timer-line', 'title' => (string)__('See every cron job'), 'text' => (string)__('The jobs of all modules with their schedule, last run and success rate, and a timeline of the last hours.')],
                    ['icon' => 'ri-alarm-warning-line', 'title' => (string)__('Know when cron stops'), 'text' => (string)__('Alerts by email when cron stops, a job keeps failing, hangs or is missed.')],
                    ['icon' => 'ri-play-circle-line', 'title' => (string)__('Control the jobs'), 'text' => (string)__('Run a job now, disable it or change its schedule, without touching the module that owns it.')],
                ],
            ],
        ];
    }
}
