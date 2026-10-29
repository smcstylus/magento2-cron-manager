<?php
/**
 * SMCstylus_CronManager – Job overrides storage.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model;

use Magento\Framework\App\Cache\Type\Config as ConfigCache;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\ResourceConnection;

class OverrideRepository
{
    public const CACHE_TAG = 'smc_cron_manager_overrides';
    private const CACHE_ID = 'smc_cron_manager_overrides';

    /** @var ResourceConnection */
    private ResourceConnection $resource;
    /** @var ConfigCache */
    private ConfigCache $cache;
    /** @var CacheInterface */
    private CacheInterface $appCache;
    /** @var array|null per-process memo, also keeps a missing table from being re-queried */
    private ?array $memo = null;
    /** @var \Throwable|null */
    private ?\Throwable $memoError = null;

    /**
     * @param ResourceConnection $resource
     * @param ConfigCache $cache
     * @param CacheInterface $appCache
     */
    public function __construct(ResourceConnection $resource, ConfigCache $cache, CacheInterface $appCache)
    {
        $this->resource = $resource;
        $this->cache = $cache;
        $this->appCache = $appCache;
    }

    /**
     * @return array<string, array{is_disabled: bool, cron_expr: ?string}>
     */
    public function all(): array
    {
        if ($this->memoError !== null) {
            throw $this->memoError;
        }
        return $this->memo ??= $this->load();
    }

    private function load(): array
    {
        $cached = $this->cache->load(self::CACHE_ID);
        if (is_string($cached) && ($data = json_decode($cached, true)) !== null && is_array($data)) {
            return $data;
        }
        $out = [];
        try {
            $db = $this->resource->getConnection();
            $rows = $db->fetchAll('SELECT job_code, is_disabled, cron_expr FROM '
            . $this->resource->getTableName('smcstylus_cron_job_override'));
        } catch (\Throwable $e) {
            $this->memoError = $e;
            throw $e;
        }
        foreach ($rows as $r) {
            $expr = trim((string)$r['cron_expr']);
            $out[$r['job_code']] = ['is_disabled' => (bool)$r['is_disabled'], 'cron_expr' => $expr === '' ? null : $expr];
        }
        $this->cache->save((string)json_encode($out), self::CACHE_ID, [self::CACHE_TAG]);
        return $out;
    }

    public function save(string $jobCode, bool $disabled, ?string $expr, string $user): void
    {
        $this->resource->getConnection()->insertOnDuplicate(
            $this->resource->getTableName('smcstylus_cron_job_override'),
            ['job_code' => $jobCode, 'is_disabled' => (int)$disabled, 'cron_expr' => $expr, 'updated_by' => $user],
            ['is_disabled', 'cron_expr', 'updated_by']
        );
        $this->flush();
    }

    public function delete(string $jobCode): void
    {
        $this->resource->getConnection()->delete(
            $this->resource->getTableName('smcstylus_cron_job_override'),
            ['job_code = ?' => $jobCode]
        );
        $this->flush();
    }

    private function flush(): void
    {
        $this->memo = null;
        $this->memoError = null;
        // the observer's "last schedule generated at" markers carry the crontab tag: without
        // cleaning it a changed job gets no pending rows until they expire (15 min)
        $this->appCache->clean(['crontab']);
        $this->cache->clean(\Zend_Cache::CLEANING_MODE_MATCHING_ANY_TAG, [self::CACHE_TAG]);
    }
}
