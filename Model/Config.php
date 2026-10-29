<?php
/**
 * SMCstylus_CronManager – Settings reader.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

class Config
{
    private const PREFIX = 'smc_cron_manager/';

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'general/enabled');
    }

    /**
     * Alert recipients; none means no alert is sent.
     *
     * @return string[]
     */
    public function getRecipients(): array
    {
        return $this->list((string)$this->value('alerts/recipients'), ',');
    }

    public function getSender(): string
    {
        return (string)$this->value('alerts/sender') ?: 'general';
    }

    public function getEmailTemplate(): string
    {
        return (string)$this->value('alerts/email_template') ?: 'smc_cron_manager_alerts_email_template';
    }

    public function getStoppedThresholdMinutes(): int
    {
        return max(1, (int)$this->value('alerts/stopped_threshold'));
    }

    public function getFailingRuns(): int
    {
        return max(1, (int)$this->value('alerts/failing_runs'));
    }

    public function getStuckMinutes(): int
    {
        return max(1, (int)$this->value('alerts/stuck_minutes'));
    }

    public function getMissedPerHour(): int
    {
        return max(1, (int)$this->value('alerts/missed_per_hour'));
    }

    /**
     * Job codes left out of alerts.
     *
     * @return string[]
     */
    public function getExcludedJobs(): array
    {
        return $this->list((string)$this->value('alerts/excluded_jobs'), "\n");
    }

    public function isDailyDigestEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'alerts/daily_digest');
    }

    public function isStorefrontCheckEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'storefront/check_enabled');
    }

    public function getStorefrontCheckIntervalMinutes(): int
    {
        return max(1, (int)$this->value('storefront/check_interval'));
    }

    public function getHealthToken(): string
    {
        return trim((string)$this->value('health/token'));
    }

    public function getReportRetentionDays(): int
    {
        return max(1, (int)$this->value('retention/report_days'));
    }

    public function showAmastyFeed(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'sources/show_amasty_feed');
    }

    public function showMagebeesFeed(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'sources/show_magebees_feed');
    }

    public function showSmcModules(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . 'sources/show_smc_modules');
    }

    /**
     * Unix time the module was installed, null when not recorded.
     */
    public function getInstalledAt(): ?int
    {
        $value = (int)$this->value('general/installed_at');
        return $value > 0 ? $value : null;
    }

    private function value(string $path)
    {
        return $this->scopeConfig->getValue(self::PREFIX . $path);
    }

    /**
     * @return string[]
     */
    private function list(string $raw, string $separator): array
    {
        $items = array_map('trim', explode($separator, $raw));
        return array_values(array_unique(array_filter($items, static fn($item) => $item !== '')));
    }
}
