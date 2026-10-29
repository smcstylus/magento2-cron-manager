<?php
/**
 * SMCstylus_CronManager – Job actions.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;

class JobActions
{
    /** Jobs the UI asks an extra confirmation for before disabling or changing */
    public const CRITICAL = [
        'indexer_reindex_all_invalid',
        'indexer_update_all_views',
        'consumers_runner',
        'sales_clean_quotes',
        'newsletter_send_all',
        'cron_schedule_cleanup',
        'smcstylus_cronmanager_watch',
    ];

    /** @var OverrideRepository */
    private OverrideRepository $overrides;
    /** @var JobCatalog */
    private JobCatalog $catalog;
    /** @var CronExpression */
    private CronExpression $cronExpression;
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * @param OverrideRepository $overrides
     * @param JobCatalog $catalog
     * @param CronExpression $cronExpression
     * @param ResourceConnection $resource
     */
    public function __construct(
        OverrideRepository $overrides,
        JobCatalog $catalog,
        CronExpression $cronExpression,
        ResourceConnection $resource
    ) {
        $this->overrides = $overrides;
        $this->catalog = $catalog;
        $this->cronExpression = $cronExpression;
        $this->resource = $resource;
    }

    public function runNow(string $jobCode): void
    {
        $job = $this->job($jobCode);
        if ($job->disabled) {
            throw new LocalizedException(__('Enable the job first: Magento skips pending rows of a disabled job.'));
        }
        if ($job->effectiveExpr === null || $job->effectiveExpr === '') {
            // Magento deletes pending rows of a job without a schedule
            throw new LocalizedException(__('This job has no schedule and cannot be run from here.'));
        }
        // one second back: the cleanup of rows whose time is not a whole minute then leaves it alone
        $this->resource->getConnection()->insert($this->table(), [
            'job_code' => $jobCode, 'status' => 'pending', 'created_at' => gmdate('Y-m-d H:i:s'),
            'scheduled_at' => gmdate('Y-m-d H:i:s', time() - 1),
        ]);
    }

    public function disable(string $jobCode, string $user): void
    {
        $job = $this->job($jobCode);
        $this->overrides->save($jobCode, true, $job->overridden ? $job->effectiveExpr : null, $user);
        // Magento silently skips pending rows of a job missing from config, so they would linger
        $this->deletePending($jobCode);
    }

    public function enable(string $jobCode, string $user): void
    {
        $job = $this->job($jobCode);
        $this->store($jobCode, false, $job->overridden ? $job->effectiveExpr : null, $user);
    }

    public function reschedule(string $jobCode, ?string $expr, string $user): void
    {
        $job = $this->job($jobCode);
        $expr = $expr === null ? null : trim($expr);
        if ($expr === '') {
            $expr = null;
        }
        if ($expr !== null && !$this->cronExpression->isValid($expr)) {
            throw new LocalizedException(__('Invalid cron expression: %1', $expr));
        }
        $this->store($jobCode, $job->disabled, $expr, $user);
        // old pending rows would still run on the old times
        $this->deletePending($jobCode, true);
    }

    public function markFailed(int $scheduleId): void
    {
        $this->resource->getConnection()->update(
            $this->table(),
            ['status' => 'error', 'messages' => 'Marked as failed in Cron Manager', 'finished_at' => gmdate('Y-m-d H:i:s')],
            ['schedule_id = ?' => $scheduleId, "status = 'running'"]
        );
    }

    /** Nothing left to override: drop the row so the module's own schedule rules. */
    private function store(string $jobCode, bool $disabled, ?string $expr, string $user): void
    {
        if (!$disabled && $expr === null) {
            $this->overrides->delete($jobCode);
            return;
        }
        $this->overrides->save($jobCode, $disabled, $expr, $user);
    }

    private function job(string $jobCode): Data\JobRow
    {
        $job = $this->catalog->get($jobCode);
        if ($job === null) {
            throw new LocalizedException(__('Unknown cron job: %1', $jobCode));
        }
        return $job;
    }

    private function deletePending(string $jobCode, bool $futureOnly = false): void
    {
        $where = ['job_code = ?' => $jobCode, "status = 'pending'"];
        if ($futureOnly) {
            $where['scheduled_at > ?'] = gmdate('Y-m-d H:i:s');
        }
        $this->resource->getConnection()->delete($this->table(), $where);
    }

    private function table(): string
    {
        return $this->resource->getTableName('cron_schedule');
    }
}
