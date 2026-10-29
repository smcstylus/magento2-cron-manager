<?php
/**
 * SMCstylus_CronManager – Admin system message: cron stopped.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model\System;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Notification\MessageInterface;
use Magento\Framework\UrlInterface;
use SMCstylus\CronManager\Model\Config;
use SMCstylus\CronManager\Model\Detector\CronStopped;

class CronStoppedMessage implements MessageInterface
{
    /** @var Config */
    private Config $config;
    /** @var ResourceConnection */
    private ResourceConnection $resource;
    /** @var CronStopped */
    private CronStopped $cronStopped;
    /** @var UrlInterface */
    private UrlInterface $urlBuilder;
    /** @var bool|null */
    private ?bool $displayed = null;
    /** @var array{0: ?string}|null */
    private ?array $last = null;

    /**
     * @param Config $config
     * @param ResourceConnection $resource
     * @param CronStopped $cronStopped
     * @param UrlInterface $urlBuilder
     */
    public function __construct(Config $config, ResourceConnection $resource, CronStopped $cronStopped, UrlInterface $urlBuilder)
    {
        $this->config = $config;
        $this->resource = $resource;
        $this->cronStopped = $cronStopped;
        $this->urlBuilder = $urlBuilder;
    }

    public function getIdentity()
    {
        return 'smc_cron_manager_cron_stopped';
    }

    /**
     * One indexed query per admin page, and none when the module is off.
     */
    public function isDisplayed()
    {
        if ($this->displayed === null) {
            try {
                $db = $this->resource->getConnection();
                $this->displayed = $this->config->isEnabled() && (bool)$db->fetchOne(
                    'SELECT incident_id FROM ' . $this->resource->getTableName('smcstylus_cron_incident')
                    . ' WHERE type = ? AND resolved_at IS NULL LIMIT 1',
                    ['cron_stopped']
                );
            } catch (\Throwable $e) {
                $this->displayed = false;
            }
        }
        return $this->displayed;
    }

    public function getText()
    {
        $this->last ??= [$this->cronStopped->lastExecutedAt()];
        $last = $this->last[0];
        $url = $this->urlBuilder->getUrl('smccronmanager/overview/index');
        if ($last === null) {
            $when = (string)__('No job has run since the module was installed.');
        } else {
            $minutes = max(0, (int)floor((time() - strtotime($last . ' UTC')) / 60));
            $when = (string)__('The last job ran %1 minutes ago.', $minutes);
        }
        return (string)__('Cron has stopped. %1 <a href="%2">Open Cron Manager</a>', $when, $url);
    }

    public function getSeverity()
    {
        return MessageInterface::SEVERITY_CRITICAL;
    }
}
