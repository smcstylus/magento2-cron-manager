<?php
/**
 * SMCstylus_CronManager – SMCstylus modules page block.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Block\Adminhtml;

use Magento\Backend\Block\Template\Context;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Module\ModuleListInterface;
use SMCstylus\CronManager\Model\Config;
use SMCstylus\CronManager\Model\Data\JobRow;
use SMCstylus\CronManager\Model\IncidentRepository;
use SMCstylus\CronManager\Model\JobCatalog;
use SMCstylus\CronManager\Model\RunReportRepository;

class SmcModules extends Base
{
    private const PREFIX = 'SMCstylus_';
    private const REPORTS = 5;

    /** @var Config */
    private Config $config;
    /** @var JobCatalog */
    private JobCatalog $catalog;
    /** @var IncidentRepository */
    private IncidentRepository $incidents;
    /** @var RunReportRepository */
    private RunReportRepository $reports;
    /** @var ResourceConnection */
    private ResourceConnection $resource;
    /** @var ModuleListInterface */
    private ModuleListInterface $moduleList;

    /**
     * @param Context $context
     * @param Config $config
     * @param JobCatalog $catalog
     * @param IncidentRepository $incidents
     * @param RunReportRepository $reports
     * @param ResourceConnection $resource
     * @param ModuleListInterface $moduleList
     * @param array $data
     */
    public function __construct(
        Context $context,
        Config $config,
        JobCatalog $catalog,
        IncidentRepository $incidents,
        RunReportRepository $reports,
        ResourceConnection $resource,
        ModuleListInterface $moduleList,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->config = $config;
        $this->catalog = $catalog;
        $this->incidents = $incidents;
        $this->reports = $reports;
        $this->resource = $resource;
        $this->moduleList = $moduleList;
    }

    /**
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->config->showSmcModules();
    }

    /**
     * @return string
     */
    public function settingsUrl(): string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_cron_manager']);
    }

    /**
     * @return array<string, array{jobs: JobRow[], reports: array<int, array<string, mixed>>, incidents: array<int, array<string, mixed>>}>
     */
    public function modules(): array
    {
        if (!$this->isEnabled()) {
            return [];
        }
        $mods = [];
        $codes = [];
        $catalog = $this->catalog->all();
        foreach ($catalog as $code => $row) {
            if (str_starts_with($row->module, self::PREFIX)) {
                $mods[$row->module]['jobs'][] = $row;
                $codes[$row->module][$code] = true;
            }
        }
        $known = [];
        foreach (array_merge(array_keys($mods), $this->moduleList->getNames()) as $m) {
            if (str_starts_with($m, self::PREFIX)) {
                $known[strtolower(str_replace('_', '', substr($m, strlen(self::PREFIX))))] = $m;
            }
        }
        foreach ($this->reportCodes() as $code) {
            if (!isset($catalog[$code]) && ($m = $this->guessModule($code, $known)) !== null) {
                $mods[$m]['jobs'] ??= [];
                $codes[$m][$code] = true;
            }
        }
        $open = $this->incidents->openIncidents();
        ksort($mods);
        foreach ($mods as $m => &$card) {
            $card['jobs'] ??= [];
            $merged = [];
            foreach (array_keys($codes[$m]) as $code) {
                $merged = array_merge($merged, $this->reports->latest((string)$code, self::REPORTS));
            }
            usort($merged, static fn($a, $b) => [$b['created_at'], $b['report_id']] <=> [$a['created_at'], $a['report_id']]);
            $card['reports'] = array_slice($merged, 0, self::REPORTS);
            $card['incidents'] = array_values(array_filter($open, static fn($i) => isset($codes[$m][(string)$i['job_code']])));
        }
        return $mods;
    }

    /**
     * @param string $createdAt UTC
     * @return string admin timezone
     */
    public function reportTime(string $createdAt): string
    {
        return $this->showTs((int)strtotime($createdAt . ' UTC'), 'm-d H:i');
    }

    /**
     * @return string[] job codes that only run reports know about
     */
    private function reportCodes(): array
    {
        $db = $this->resource->getConnection();
        return $db->fetchCol($db->select()->distinct()->from($this->resource->getTableName('smcstylus_cron_run_report'), 'job_code'));
    }

    /**
     * smcstylus_webp_convert and smc_webp_x point at SMCstylus_Webp; a token that matches no installed
     * SMCstylus module is skipped, never invented.
     *
     * @param string $code
     * @param array<string, string> $known lower-case module suffix => module
     * @return string|null
     */
    private function guessModule(string $code, array $known): ?string
    {
        if (!preg_match('/^smc(?:stylus)?_?([a-z0-9]+)/', $code, $m)) {
            return null;
        }
        return $known[$m[1]] ?? null;
    }
}
