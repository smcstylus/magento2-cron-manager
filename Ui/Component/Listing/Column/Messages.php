<?php
/**
 * SMCstylus_CronManager – History grid: truncated message with the full text one click (or key press) away.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Ui\Component\Listing\Column;

use Magento\Framework\Escaper;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

class Messages extends Column
{
    private const SHORT = 90;

    /** @var Escaper */
    private Escaper $escaper;

    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param Escaper $escaper
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        Escaper $escaper,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
        $this->escaper = $escaper;
    }

    /**
     * @inheritdoc
     */
    public function prepareDataSource(array $dataSource)
    {
        foreach ($dataSource['data']['items'] ?? [] as $k => $item) {
            $full = (string)($item['messages'] ?? '');
            if ($full === '') {
                continue;
            }
            $esc = $this->escaper;
            $dataSource['data']['items'][$k]['messages'] = mb_strlen($full) <= self::SHORT
                ? $esc->escapeHtml($full)
                : '<details class="smc-cron-msg"><summary>' . $esc->escapeHtml(mb_substr($full, 0, self::SHORT)) . '…</summary>'
                    . '<div class="smc-cron-msg-full">' . $esc->escapeHtml($full) . '</div></details>';
        }
        return $dataSource;
    }
}
