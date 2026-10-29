<?php
/**
 * SMCstylus_CronManager – Alert emails.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model;

use Magento\Backend\Model\UrlInterface as BackendUrl;
use Magento\Framework\App\Area;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface;
use SMCstylus\MainCore\Logger\LoggerManager;

class Notifier
{
    private const MAX_LINES = 50;
    private const DIGEST_TEMPLATE = 'smc_cron_manager_digest_email_template';

    /** @var Config */
    private Config $config;
    /** @var TransportBuilder */
    private TransportBuilder $transportBuilder;
    /** @var StateInterface */
    private StateInterface $inlineTranslation;
    /** @var BackendUrl */
    private BackendUrl $backendUrl;
    /** @var CacheInterface */
    private CacheInterface $cache;
    /** @var LoggerManager */
    private LoggerManager $loggerManager;

    /**
     * @param Config $config
     * @param TransportBuilder $transportBuilder
     * @param StateInterface $inlineTranslation
     * @param BackendUrl $backendUrl
     * @param CacheInterface $cache
     * @param LoggerManager $loggerManager
     */
    public function __construct(
        Config $config,
        TransportBuilder $transportBuilder,
        StateInterface $inlineTranslation,
        BackendUrl $backendUrl,
        CacheInterface $cache,
        LoggerManager $loggerManager
    ) {
        $this->config = $config;
        $this->transportBuilder = $transportBuilder;
        $this->inlineTranslation = $inlineTranslation;
        $this->backendUrl = $backendUrl;
        $this->cache = $cache;
        $this->loggerManager = $loggerManager;
    }

    /**
     * @param array<string, mixed> $incident
     */
    public function sendOpened(array $incident): bool
    {
        return $this->send($this->config->getEmailTemplate(), $this->alertVars($incident, false));
    }

    /**
     * @param array<string, mixed> $incident
     */
    public function sendResolved(array $incident): bool
    {
        return $this->send($this->config->getEmailTemplate(), $this->alertVars($incident, true));
    }

    /**
     * One mail for several newly opened incidents.
     *
     * @param array<int, array<string, mixed>> $incidents
     */
    public function sendOpenedBatch(array $incidents): bool
    {
        return $this->batch($incidents, false);
    }

    /**
     * One mail for several recoveries.
     *
     * @param array<int, array<string, mixed>> $incidents
     */
    public function sendResolvedBatch(array $incidents): bool
    {
        return $this->batch($incidents, true);
    }

    /**
     * @param array<int, array<string, mixed>> $incidents open ones
     */
    public function sendDigest(array $incidents): bool
    {
        $lines = [];
        foreach ($incidents as $i) {
            $lines[] = sprintf('%s: %s (%s UTC)', $this->label($i), $this->subjectOf($i), $i['opened_at']);
        }
        return $this->send(self::DIGEST_TEMPLATE, [
            'subject' => (string)__('Cron Manager: %1 open incident(s)', count($incidents)),
            'headline' => (string)__('%1 incident(s) are still open.', count($incidents)),
            'lines' => implode("\n", $lines),
            'jobs_url' => $this->jobsUrl(),
        ]);
    }

    /**
     * @param array<int, array<string, mixed>> $incidents
     */
    private function batch(array $incidents, bool $resolved): bool
    {
        $count = count($incidents);
        $lines = [];
        foreach (array_slice($incidents, 0, self::MAX_LINES) as $i) {
            $line = sprintf('%s: %s (%s UTC)', $this->label($i), $this->subjectOf($i), $i['opened_at']);
            $details = trim(mb_substr((string)$i['details'], 0, 120));
            $lines[] = $details === '' ? $line : $line . ' - ' . $details;
        }
        if ($count > self::MAX_LINES) {
            $lines[] = (string)__('and %1 more', $count - self::MAX_LINES);
        }
        $site = rtrim((string)preg_replace('#^https?://#', '', $this->backendUrl->getBaseUrl()), '/');
        return $this->send(self::DIGEST_TEMPLATE, [
            'subject' => (string)($resolved
                ? __('[Cron Manager] %1 recovered on %2', $count, $site)
                : __('[Cron Manager] %1 problems on %2', $count, $site)),
            'headline' => (string)($resolved ? __('%1 problems are back to normal.', $count) : __('%1 new problems.', $count)),
            'lines' => implode("\n", $lines),
            'jobs_url' => $this->jobsUrl(),
        ]);
    }

    private function send(string $template, array $vars): bool
    {
        $to = $this->validRecipients();
        if (!$to) {
            return false;
        }
        $this->inlineTranslation->suspend();
        try {
            $builder = $this->transportBuilder
                ->setTemplateIdentifier($template)
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => 0])
                ->setTemplateVars($vars)
                ->setFromByScope($this->config->getSender(), 0);
            foreach ($to as $address) {
                $builder->addTo($address);
            }
            $builder->getTransport()->sendMessage();
            return true;
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_CronManager')->error('Alert email not sent: ' . $e->getMessage());
            return false;
        } finally {
            $this->inlineTranslation->resume();
        }
    }

    /**
     * @return string[]
     */
    private function validRecipients(): array
    {
        $valid = [];
        $bad = [];
        foreach ($this->config->getRecipients() as $address) {
            filter_var($address, FILTER_VALIDATE_EMAIL) ? $valid[] = $address : $bad[] = $address;
        }
        if ($bad) {
            // once a day, not on every 5-minute run
            $key = 'smc_cron_manager_bad_recipients_' . md5(implode('|', $bad));
            if (!$this->cache->load($key)) {
                $this->cache->save('1', $key, [], 86400);
                $this->loggerManager->getForModule('SMCstylus_CronManager')
                    ->error('Invalid alert recipient(s) skipped: ' . implode(', ', $bad));
            }
        }
        return $valid;
    }

    /**
     * @param array<string, mixed> $i
     */
    private function alertVars(array $i, bool $resolved): array
    {
        $what = $this->subjectOf($i);
        $label = $this->label($i);
        return [
            'subject' => (string)($resolved ? __('Recovered: %1', $label) : __('Cron alert: %1', $label)),
            'headline' => $resolved ? (string)__('%1 is back to normal.', $what) : $what,
            'summary' => $this->summary($i, $what),
            'status_label' => (string)($resolved ? __('Resolved') : __('Open')),
            'opened_at' => (string)$i['opened_at'],
            'resolved_at' => $resolved ? (string)$i['resolved_at'] : '',
            'details' => mb_substr((string)$i['details'], 0, 500),
            'jobs_url' => $this->jobsUrl(),
        ];
    }

    private function jobsUrl(): string
    {
        try {
            return $this->backendUrl->getUrl('smccronmanager/jobs/index');
        } catch (\Throwable $e) {
            return $this->backendUrl->getUrl('smccronmanager/jobs/index', ['_nosecret' => true]);
        }
    }

    /**
     * @param array<string, mixed> $i
     */
    private function subjectOf(array $i): string
    {
        return (string)($i['job_code'] ?: $i['subject_key'] ?: __('Cron'));
    }

    /**
     * @param array<string, mixed> $i
     */
    private function label(array $i): string
    {
        $labels = [
            'cron_stopped' => __('Cron has stopped'),
            'job_failing' => __('Job keeps failing'),
            'job_stuck' => __('Job is stuck'),
            'job_missed' => __('Job misses its schedule'),
            'job_partial' => __('Job fails on some items'),
            'feed_stale' => __('Feed is late'),
        ];
        return (string)($labels[$i['type']] ?? $i['type']);
    }

    /**
     * @param array<string, mixed> $i
     */
    private function summary(array $i, string $what): string
    {
        $texts = [
            'cron_stopped' => __('No cron job has run for a while, so nothing scheduled is running.'),
            'job_failing' => __('The last runs of %1 all ended in an error.', $what),
            'job_stuck' => __('%1 has been running far longer than it should.', $what),
            'job_missed' => __('%1 has missed several scheduled runs in the last hour.', $what),
            'job_partial' => __('The runs of %1 finish, but some items fail every time.', $what),
            'feed_stale' => __('The feed %1 was not generated on time.', $what),
        ];
        return (string)($texts[$i['type']] ?? $what);
    }
}
