<?php
/**
 * SMCstylus_CronManager – Jobs page block.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Block\Adminhtml;

use Magento\Backend\Block\Template\Context;
use SMCstylus\CronManager\Model\Data\JobRow;
use SMCstylus\CronManager\Model\IncidentRepository;
use SMCstylus\CronManager\Model\JobActions;
use SMCstylus\CronManager\Model\JobCatalog;

class Jobs extends Base
{
    /** @var JobCatalog */
    private JobCatalog $catalog;
    /** @var IncidentRepository */
    private IncidentRepository $incidents;

    /**
     * @param Context $context
     * @param JobCatalog $catalog
     * @param IncidentRepository $incidents
     * @param array $data
     */
    public function __construct(Context $context, JobCatalog $catalog, IncidentRepository $incidents, array $data = [])
    {
        parent::__construct($context, $data);
        $this->catalog = $catalog;
        $this->incidents = $incidents;
    }

    /**
     * @param array{module?: string, group?: string, status?: string, problems?: bool} $filters
     * @return JobRow[] keyed by job code
     */
    public function getRows(array $filters): array
    {
        $withIncident = [];
        if (!empty($filters['problems'])) {
            foreach ($this->incidents->openIncidents() as $i) {
                $withIncident[(string)$i['job_code']] = true;
            }
        }
        return array_filter($this->catalog->all(), function (JobRow $r) use ($filters, $withIncident) {
            $status = $filters['status'] ?? '';
            return (($filters['module'] ?? '') === '' || $r->module === $filters['module'])
                && (($filters['group'] ?? '') === '' || $r->group === $filters['group'])
                && ($status === '' || $this->statusOf($r) === $status)
                && (empty($filters['problems']) || isset($withIncident[$r->code]) || in_array($r->lastStatus, ['error', 'missed'], true) || $this->statusOf($r) === 'broken');
        });
    }

    /**
     * @return array{module: string, group: string, status: string, problems: bool}
     */
    public function getFilters(): array
    {
        $req = $this->getRequest();
        return [
            'module' => (string)$req->getParam('module'),
            'group' => (string)$req->getParam('group'),
            'status' => (string)$req->getParam('status'),
            'problems' => (bool)$req->getParam('problems'),
        ];
    }

    /**
     * @return string[]
     */
    public function getStatuses(): array
    {
        return ['success', 'error', 'missed', 'running', 'broken', 'off', 'disabled', 'never'];
    }

    /**
     * @return array{modules: string[], groups: string[]}
     */
    public function getFilterChoices(): array
    {
        $all = $this->catalog->all();
        $modules = array_unique(array_map(static fn(JobRow $r) => $r->module, $all));
        $groups = array_unique(array_map(static fn(JobRow $r) => $r->group, $all));
        sort($modules);
        sort($groups);
        return ['modules' => $modules, 'groups' => $groups];
    }

    /**
     * @param string $code
     * @return bool
     */
    public function isCritical(string $code): bool
    {
        return in_array($code, JobActions::CRITICAL, true);
    }

    /**
     * @return bool
     */
    public function canManage(): bool
    {
        return $this->_authorization->isAllowed('SMCstylus_CronManager::manage');
    }
}
