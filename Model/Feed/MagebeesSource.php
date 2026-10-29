<?php
/**
 * SMCstylus_CronManager – Magebees ProductFeed source (read-only).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model\Feed;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\CronManager\Model\Config;
use SMCstylus\CronManager\Model\Data\FeedRow;

/**
 * Reads magebees_productfeed_feed only. Its cron uses PHP date() under a UTC Magento, so schedule times
 * are minutes after midnight UTC; days 0 = Sunday.
 */
class MagebeesSource implements FeedSourceInterface
{
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly ModuleManager $modules,
        private readonly StoreManagerInterface $stores,
        private readonly Config $config,
        private readonly FeedSchedule $schedule
    ) {
    }

    public function code(): string
    {
        return 'magebees';
    }

    public function isAvailable(): bool
    {
        return $this->config->showMagebeesFeed() && $this->modules->isEnabled('Magebees_Productfeed')
            && $this->resource->getConnection()->isTableExists($this->resource->getTableName('magebees_productfeed_feed'));
    }

    public function feeds(\DateTimeImmutable $now): array
    {
        $utc = new \DateTimeZone('UTC');
        $out = [];
        $rows = $this->resource->getConnection()->fetchAll('SELECT id, name, storeview, lastgeneratedate, enable_schedule, schedule FROM '
            . $this->resource->getTableName('magebees_productfeed_feed') . ' ORDER BY id');
        foreach ($rows as $r) {
            $days = $times = [];
            if ((int)$r['enable_schedule']) {
                $s = json_decode((string)$r['schedule'], true);
                $days = array_map('intval', (array)($s['days'] ?? []));
                $times = array_map('intval', (array)($s['times'] ?? []));
            }
            $last = $r['lastgeneratedate'] ? new \DateTimeImmutable($r['lastgeneratedate'], $utc) : null;
            [$state, $expected] = $this->schedule->state($days, $times, $last, $now, $utc);
            $out[] = new FeedRow('magebees', (int)$r['id'], (string)$r['name'], $this->storeCodes((string)$r['storeview']),
                $this->schedule->text($days, $times, 'UTC'), $last, $expected, $state);
        }
        return $out;
    }

    private function storeCodes(string $ids): string
    {
        $codes = [];
        foreach (array_filter(explode(',', $ids), 'strlen') as $id) {
            try {
                $codes[] = (int)$id === 0 ? 'all' : $this->stores->getStore((int)$id)->getCode();
            } catch (\Throwable) {
                $codes[] = '#' . $id;
            }
        }
        return implode(', ', $codes);
    }
}
