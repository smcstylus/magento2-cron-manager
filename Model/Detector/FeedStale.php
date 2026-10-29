<?php
/**
 * SMCstylus_CronManager – Detector: feed not generated on time.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model\Detector;

use SMCstylus\CronManager\Model\Feed\FeedSourceInterface;
use SMCstylus\CronManager\Model\IncidentRepository;
use SMCstylus\MainCore\Logger\LoggerManager;

class FeedStale implements DetectorInterface
{
    private const TYPE = 'feed_stale';

    /** @var FeedSourceInterface[] */
    private array $sources;
    /** @var IncidentRepository */
    private IncidentRepository $incidents;
    /** @var LoggerManager */
    private LoggerManager $loggerManager;

    /**
     * @param IncidentRepository $incidents
     * @param LoggerManager $loggerManager
     * @param FeedSourceInterface[] $sources
     */
    public function __construct(IncidentRepository $incidents, LoggerManager $loggerManager, array $sources = [])
    {
        $this->incidents = $incidents;
        $this->loggerManager = $loggerManager;
        $this->sources = $sources;
    }

    public function run(\DateTimeImmutable $now): void
    {
        $late = [];
        $read = [];
        foreach ($this->sources as $source) {
            try {
                // a source that is off or gone counts as read with no feeds: its incidents close
                $feeds = $source->isAvailable() ? $source->feeds($now) : [];
            } catch (\Throwable $e) {
                $this->loggerManager->getForModule('SMCstylus_CronManager')
                    ->error('Feed source ' . $source->code() . ' failed: ' . $e->getMessage());
                continue;
            }
            $read[$source->code()] = true;
            foreach ($feeds as $feed) {
                if ($feed->state !== 'late') {
                    continue;
                }
                $key = $feed->source . ':' . $feed->id;
                $late[$key] = true;
                $this->incidents->open(self::TYPE, null, $key, sprintf(
                    '%s (%s): last generated %s, expected by %s',
                    $feed->name,
                    $feed->store,
                    $feed->lastGenerated ? $feed->lastGenerated->format('Y-m-d H:i') . ' UTC' : 'never',
                    $feed->expectedBy ? $feed->expectedBy->format('Y-m-d H:i') . ' UTC' : 'n/a'
                ));
            }
        }
        foreach ($this->incidents->openIncidents() as $incident) {
            $key = (string)$incident['subject_key'];
            if ($incident['type'] === self::TYPE && isset($read[strstr($key, ':', true)]) && !isset($late[$key])) {
                $this->incidents->resolve(self::TYPE, null, $key);
            }
        }
    }
}
