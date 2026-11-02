<?php
/**
 * SMCstylus_CronManager – Shared helpers of the admin page blocks.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Block\Adminhtml;

use Magento\Backend\Block\Template;
use SMCstylus\CronManager\Model\Data\JobRow;

abstract class Base extends Template
{
    /**
     * The state shown in the pill and matched by the status filter.
     *
     * @param JobRow $r
     * @return string
     */
    public function statusOf(JobRow $r): string
    {
        if ($r->disabled) {
            return 'disabled';
        }
        if (!$r->runnable) {
            return 'broken';
        }
        // no schedule: the feature behind the job is switched off in its settings, Magento never starts it
        return $r->effectiveExpr === null ? 'off' : ($r->lastStatus ?? 'never');
    }

    /**
     * Why a job shows the given state, for the line under the pill.
     *
     * @param JobRow $r
     * @param string $status
     * @return string
     */
    public function statusHint(JobRow $r, string $status): string
    {
        switch ($status) {
            case 'broken':
                return (string)__('The class %1 does not exist, so this job is stopped automatically: it is no longer scheduled.', ltrim($r->instance, '\\') . '::' . $r->method);
            case 'off':
                return (string)__('No schedule: its feature is switched off in the settings, so Magento never starts it.');
            case 'never':
                $minutes = (int)$this->_scopeConfig->getValue('system/cron/' . $r->group . '/history_success_lifetime');
                return $minutes > 0
                    ? (string)__('Magento keeps a successful run only %1 minutes, so an older run is not on record.', $minutes)
                    : '';
        }
        return '';
    }

    /**
     * @param JobRow $r
     * @return string
     */
    public function pillClass(JobRow $r): string
    {
        return $this->pillFor($this->statusOf($r));
    }

    /**
     * @param string $status
     * @return string pill colour class: ok, warn, bad or off
     */
    public function pillFor(string $status): string
    {
        $map = ['success' => 'ok', 'error' => 'bad', 'broken' => 'bad', 'missed' => 'warn', 'running' => 'warn'];
        return $map[$status] ?? 'off';
    }

    /**
     * @param string $status
     * @return string translated pill text
     */
    public function statusLabel(string $status): string
    {
        $labels = [
            'success' => __('Success'), 'error' => __('Error'), 'missed' => __('Missed'),
            'running' => __('Running'), 'disabled' => __('Disabled'), 'never' => __('No record'),
            'broken' => __('Broken'), 'off' => __('Off in settings'),
        ];
        return (string)($labels[$status] ?? $status);
    }

    /**
     * @param \DateTimeImmutable|null $d
     * @return string admin timezone, empty when unknown
     */
    public function showDate(?\DateTimeImmutable $d): string
    {
        return $d === null ? '' : $this->_localeDate->date($d)->format('Y-m-d H:i');
    }

    /**
     * @param int $ts
     * @param string $format
     * @return string admin timezone
     */
    public function showTs(int $ts, string $format = 'Y-m-d H:i'): string
    {
        return $this->_localeDate->date((new \DateTimeImmutable())->setTimestamp($ts))->format($format);
    }

    /**
     * @param int $seconds
     * @return string
     */
    public function ago(int $seconds): string
    {
        $min = intdiv(max(0, $seconds), 60);
        if ($min < 1) {
            return (string)__('just now');
        }
        if ($min < 90) {
            return (string)__('%1 min ago', $min);
        }
        return $min < 2880 ? (string)__('%1 h ago', intdiv($min, 60)) : (string)__('%1 days ago', intdiv($min, 1440));
    }
}
