<?php
/**
 * SMCstylus_CronManager – Amasty Feed source (read-only).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model\Feed;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\CronManager\Model\Config;
use SMCstylus\CronManager\Model\Data\FeedRow;

/**
 * Reads amasty_feed_entity / amasty_feed_schedule only. cron_day 0-6 = Sunday-Saturday, 7 = every day;
 * cron_time = minutes after midnight in the store timezone; execute_mode 'schedule' = by schedule.
 */
class AmastySource implements FeedSourceInterface
{
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly ModuleManager $modules,
        private readonly StoreManagerInterface $stores,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly Config $config,
        private readonly FeedSchedule $schedule
    ) {
    }

    public function code(): string
    {
        return 'amasty';
    }

    public function isAvailable(): bool
    {
        return $this->config->showAmastyFeed() && $this->modules->isEnabled('Amasty_Feed')
            && $this->resource->getConnection()->isTableExists($this->resource->getTableName('amasty_feed_entity'))
            && $this->resource->getConnection()->isTableExists($this->resource->getTableName('amasty_feed_schedule'));
    }

    public function feeds(\DateTimeImmutable $now): array
    {
        $db = $this->resource->getConnection();
        $slots = [];
        foreach ($db->fetchAll('SELECT feed_id, cron_day, cron_time FROM ' . $this->resource->getTableName('amasty_feed_schedule')) as $s) {
            $slots[(int)$s['feed_id']][] = [(int)$s['cron_day'], (int)$s['cron_time']];
        }
        // Amasty matches the day in UTC and the time in the store timezone; the math takes both in the store timezone
        $tz = new \DateTimeZone((string)$this->scopeConfig->getValue('general/locale/timezone') ?: 'UTC');
        $out = [];
        $rows = $db->fetchAll('SELECT entity_id, name, is_active, store_id, execute_mode, generated_at FROM '
            . $this->resource->getTableName('amasty_feed_entity') . ' WHERE is_template = 0 OR is_template IS NULL ORDER BY entity_id');
        foreach ($rows as $r) {
            $id = (int)$r['entity_id'];
            $days = $times = [];
            if ($r['execute_mode'] === 'schedule' && (int)$r['is_active']) {
                foreach ($slots[$id] ?? [] as [$d, $t]) {
                    $days = array_merge($days, $d === 7 ? [0, 1, 2, 3, 4, 5, 6] : [$d]);
                    $times[] = $t;
                }
                $days = array_values(array_unique($days));
                $times = array_values(array_unique($times));
            }
            $last = $r['generated_at'] ? new \DateTimeImmutable($r['generated_at'], new \DateTimeZone('UTC')) : null;
            [$state, $expected] = $this->schedule->state($days, $times, $last, $now, $tz);
            $out[] = new FeedRow('amasty', $id, (string)$r['name'], $this->storeCodes((string)$r['store_id']),
                $this->schedule->text($days, $times, $tz->getName()), $last, $expected, $state);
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
