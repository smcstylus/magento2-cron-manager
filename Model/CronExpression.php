<?php
/**
 * SMCstylus_CronManager – Cron expression helper.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model;

use Magento\Cron\Model\Schedule;
use Magento\Cron\Model\ScheduleFactory;

class CronExpression
{
    private const MAX_MINUTES = 44640; // 31 days

    /** @var ScheduleFactory */
    private ScheduleFactory $scheduleFactory;

    /**
     * @param ScheduleFactory $scheduleFactory
     */
    public function __construct(ScheduleFactory $scheduleFactory)
    {
        $this->scheduleFactory = $scheduleFactory;
    }

    /**
     * @param string $expr
     * @return bool
     */
    public function isValid(string $expr): bool
    {
        return $this->parse($expr) !== null;
    }

    /**
     * Next run times (UTC) after $from, minute by minute, up to 31 days ahead.
     *
     * @param string $expr
     * @param int $count
     * @param \DateTimeImmutable $from
     * @return \DateTimeImmutable[]
     */
    public function nextRuns(string $expr, int $count, \DateTimeImmutable $from): array
    {
        $schedule = $count < 1 ? null : $this->parse($expr);
        if ($schedule === null) {
            return [];
        }
        $utc = new \DateTimeZone('UTC');
        $ts = intdiv($from->getTimestamp(), 60) * 60;
        $runs = [];
        for ($i = 0; $i < self::MAX_MINUTES && count($runs) < $count; $i++) {
            $ts += 60;
            $schedule->setScheduledAt($ts);
            if ($schedule->trySchedule()) {
                $runs[] = (new \DateTimeImmutable('@' . $ts))->setTimezone($utc);
            }
        }
        return $runs;
    }

    /**
     * Schedule holding the expression, or null when invalid. Every field is checked on its
     * own (min and max of its range) so the result never depends on the current time.
     *
     * @param string $expr
     * @return Schedule|null
     */
    private function parse(string $expr): ?Schedule
    {
        try {
            $schedule = $this->scheduleFactory->create()->setCronExpr($expr);
            $fields = $schedule->getCronExprArr();
            if (count($fields) !== 5) {
                return null;
            }
            foreach ([[0, 59], [0, 23], [1, 31], [1, 12], [0, 6]] as $i => $range) {
                if (preg_match('#/0+(,|$)#', $fields[$i])) {
                    return null;
                }
                foreach ($range as $v) {
                    $schedule->matchCronExpression($fields[$i], $v);
                }
            }
            return $schedule;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
