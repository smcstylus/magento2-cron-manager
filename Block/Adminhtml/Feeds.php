<?php
/**
 * SMCstylus_CronManager – Feeds page block.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Block\Adminhtml;

use Magento\Backend\Block\Template\Context;
use SMCstylus\CronManager\Model\Data\FeedRow;
use SMCstylus\CronManager\Model\Feed\FeedSourceInterface;

class Feeds extends Base
{
    private const NAMES = ['amasty' => 'Amasty Feed', 'magebees' => 'Magebees ProductFeed'];

    /** @var FeedSourceInterface[] */
    private array $sources;
    /** @var FeedRow[]|null */
    private ?array $all = null;

    /**
     * @param Context $context
     * @param FeedSourceInterface[] $sources
     * @param array $data
     */
    public function __construct(Context $context, array $sources = [], array $data = [])
    {
        parent::__construct($context, $data);
        $this->sources = $sources;
    }

    /**
     * Sources whose switch is on and whose module is installed.
     *
     * @return FeedSourceInterface[] keyed by code
     */
    public function sources(): array
    {
        $out = [];
        foreach ($this->sources as $s) {
            if ($s->isAvailable()) {
                $out[$s->code()] = $s;
            }
        }
        return $out;
    }

    /**
     * @param string $code
     * @return string
     */
    public function sourceName(string $code): string
    {
        return self::NAMES[$code] ?? ucfirst($code);
    }

    /**
     * @return string code of the tab shown, empty without sources
     */
    public function activeCode(): string
    {
        $codes = array_keys($this->sources());
        $want = (string)$this->getRequest()->getParam('source');
        return in_array($want, $codes, true) ? $want : ($codes[0] ?? '');
    }

    /**
     * @return bool
     */
    public function showAll(): bool
    {
        return (bool)($this->getData('show_all') ?? $this->getRequest()->getParam('all'));
    }

    /**
     * @return FeedRow[] feeds of the active tab after the "only used" filter
     */
    public function rows(): array
    {
        return array_values(array_filter($this->allRows(), fn(FeedRow $r) => $this->showAll() || in_array($r->state, ['used', 'late'], true)));
    }

    /**
     * @return int feeds the "only used" filter keeps out
     */
    public function hiddenCount(): int
    {
        return count($this->allRows()) - count($this->rows());
    }

    /**
     * @return int
     */
    public function lateCount(): int
    {
        return count(array_filter($this->allRows(), static fn(FeedRow $r) => $r->state === 'late'));
    }

    /**
     * @param string $state
     * @return array{0: string, 1: string} pill class and text
     */
    public function statePill(string $state): array
    {
        return [
            'used' => ['ok', (string)__('On schedule')], 'late' => ['bad', (string)__('Late')],
            'manual' => ['off', (string)__('Manual')], 'unused' => ['off', (string)__('Unused')],
        ][$state] ?? ['off', $state];
    }

    /**
     * @return string
     */
    public function settingsUrl(): string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_cron_manager']);
    }

    /**
     * @return FeedRow[]
     */
    private function allRows(): array
    {
        if ($this->all === null) {
            $s = $this->sources()[$this->activeCode()] ?? null;
            $this->all = $s === null ? [] : $s->feeds(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        }
        return $this->all;
    }
}
