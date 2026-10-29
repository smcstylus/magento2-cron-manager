<?php
/**
 * SMCstylus_CronManager – Feed schedule math shared by the sources.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model\Feed;

class FeedSchedule
{
    private const MARGIN = 7200;

    /**
     * Last scheduled moment at or before $now. Days 0 = Sunday, times in minutes after midnight, in $tz.
     *
     * @param int[] $days
     * @param int[] $times
     */
    public function lastMoment(array $days, array $times, \DateTimeImmutable $now, \DateTimeZone $tz): ?\DateTimeImmutable
    {
        $local = $now->setTimezone($tz);
        $best = null;
        for ($back = 0; $back <= 7; $back++) {
            $day = $local->modify("-$back day")->setTime(0, 0);
            if (!in_array((int)$day->format('w'), $days, true)) {
                continue;
            }
            foreach ($times as $minutes) {
                $moment = $day->modify("+$minutes minutes");
                if ($moment <= $now && ($best === null || $moment > $best)) {
                    $best = $moment;
                }
            }
        }
        return $best;
    }

    /**
     * Unscheduled: manual when generated in the last 30 days, else unused. Scheduled: late when the last
     * scheduled moment passed more than 2 h ago without a generation after it.
     *
     * @param int[] $days
     * @param int[] $times
     * @return array{0: string, 1: ?\DateTimeImmutable} state, expectedBy
     */
    public function state(
        array $days,
        array $times,
        ?\DateTimeImmutable $last,
        \DateTimeImmutable $now,
        \DateTimeZone $tz
    ): array {
        if (!$days || !$times) {
            return [$last && $last > $now->modify('-30 day') ? 'manual' : 'unused', null];
        }
        $moment = $this->lastMoment($days, $times, $now, $tz);
        if ($moment === null) {
            return ['used', null];
        }
        $expected = $moment->modify('+' . self::MARGIN . ' seconds');
        $late = ($last === null || $last < $moment) && $now > $expected;
        return [$late ? 'late' : 'used', $expected];
    }

    /**
     * @param int[] $days
     * @param int[] $times
     */
    public function text(array $days, array $times, string $tzLabel): string
    {
        if (!$days || !$times) {
            return 'manual';
        }
        sort($times);
        $at = implode(', ', array_map(static fn($m) => sprintf('%02d:%02d', intdiv($m, 60), $m % 60), $times));
        if (count($days) === 7) {
            return (string)__('Daily at %1 %2', $at, $tzLabel);
        }
        $names = [__('Sun'), __('Mon'), __('Tue'), __('Wed'), __('Thu'), __('Fri'), __('Sat')];
        $list = implode(', ', array_map(static fn($d) => (string)($names[$d] ?? $d), $days));
        return (string)__('%1 at %2 %3', $list, $at, $tzLabel);
    }
}
