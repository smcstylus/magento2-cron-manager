<?php
/**
 * SMCstylus_CronManager – Incident storage.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-cron-manager
 */
declare(strict_types=1);

namespace SMCstylus\CronManager\Model;

use Magento\Framework\App\ResourceConnection;

/**
 * notified_at is "the owner knows the current state": set after the alert, cleared when an
 * alerted incident resolves (the recovered mail is then due), set at once when an incident
 * resolves without ever having been alerted (nothing to tell).
 */
class IncidentRepository
{
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(ResourceConnection $resource)
    {
        $this->resource = $resource;
    }

    /**
     * Opens an incident unless one is already open for the key, then only refreshes it.
     *
     * @return array{id: int, new: bool}
     */
    public function open(string $type, ?string $jobCode, string $subjectKey, string $details): array
    {
        $db = $this->resource->getConnection();
        $now = gmdate('Y-m-d H:i:s');
        $details = mb_substr($details, 0, 2000);
        $id = $this->findOpen($type, $jobCode, $subjectKey);
        if ($id !== null) {
            $db->update($this->table(), ['last_seen_at' => $now, 'details' => $details], ['incident_id = ?' => $id]);
            return ['id' => $id, 'new' => false];
        }
        $db->insert($this->table(), [
            'type' => $type, 'job_code' => $jobCode, 'subject_key' => $subjectKey,
            'opened_at' => $now, 'last_seen_at' => $now, 'details' => $details,
        ]);
        return ['id' => (int)$db->lastInsertId($this->table()), 'new' => true];
    }

    /**
     * @return int|null id of the incident that was open
     */
    public function resolve(string $type, ?string $jobCode, string $subjectKey): ?int
    {
        $id = $this->findOpen($type, $jobCode, $subjectKey);
        if ($id === null) {
            return null;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->resource->getConnection()->update(
            $this->table(),
            [
                'resolved_at' => $now,
                'notified_at' => new \Zend_Db_Expr('IF(notified_at IS NULL, ' . $this->resource->getConnection()->quote($now) . ', NULL)'),
            ],
            ['incident_id = ?' => $id]
        );
        return $id;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function openIncidents(): array
    {
        $db = $this->resource->getConnection();
        return $db->fetchAll($db->select()->from($this->table())->where('resolved_at IS NULL')->order('incident_id ASC'));
    }

    /**
     * Open incidents never alerted, and resolved ones whose recovered mail is due.
     *
     * @return array<int, array<string, mixed>>
     */
    public function unnotified(): array
    {
        $db = $this->resource->getConnection();
        return $db->fetchAll($db->select()->from($this->table())->where('notified_at IS NULL')->order('incident_id ASC'));
    }

    /**
     * Claims the mail for this incident: true for exactly one caller until released.
     */
    public function markNotified(int $id): bool
    {
        return $this->resource->getConnection()->update(
            $this->table(),
            ['notified_at' => gmdate('Y-m-d H:i:s')],
            ['incident_id = ?' => $id, 'notified_at IS NULL']
        ) > 0;
    }

    /**
     * Gives a claim back after a failed send, so the next run retries.
     */
    public function releaseNotified(int $id): void
    {
        $this->resource->getConnection()->update($this->table(), ['notified_at' => null], ['incident_id = ?' => $id]);
    }

    private function findOpen(string $type, ?string $jobCode, string $subjectKey): ?int
    {
        $db = $this->resource->getConnection();
        $select = $db->select()->from($this->table(), 'incident_id')
            ->where('type = ?', $type)->where('subject_key = ?', $subjectKey)->where('resolved_at IS NULL')->limit(1);
        $jobCode === null ? $select->where('job_code IS NULL') : $select->where('job_code = ?', $jobCode);
        $id = $db->fetchOne($select);
        return $id === false ? null : (int)$id;
    }

    private function table(): string
    {
        return $this->resource->getTableName('smcstylus_cron_incident');
    }
}
