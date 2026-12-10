<?php

declare(strict_types=1);

namespace CareerLog\Repositories;

use Database;
use PDO;

final class ApplicationRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function listStatuses(): array
    {
        return $this->pdo
            ->query('SELECT status_id, status_name, stage_order, is_terminal, badge_color FROM statuses ORDER BY stage_order ASC')
            ->fetchAll();
    }

    public function search(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['q'])) {
            $where[] = '(job_title LIKE :q1 OR company_name LIKE :q2)';
            $kw = '%' . $filters['q'] . '%';
            $params[':q1'] = $kw;
            $params[':q2'] = $kw;
        }
        if (!empty($filters['company_id'])) {
            $where[] = 'company_id = :company_id';
            $params[':company_id'] = (int) $filters['company_id'];
        }
        if (!empty($filters['status_id'])) {
            $where[] = 'status_id = :status_id';
            $params[':status_id'] = (int) $filters['status_id'];
        }
        if (!empty($filters['employment_type'])) {
            $where[] = 'employment_type = :employment_type';
            $params[':employment_type'] = $filters['employment_type'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'applied_date >= :date_from';
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'applied_date <= :date_to';
            $params[':date_to'] = $filters['date_to'];
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM vw_application_summary WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->pdo->prepare(
            "SELECT * FROM vw_application_summary
             WHERE {$whereSql}
             ORDER BY applied_date DESC, application_id DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows'     => $stmt->fetchAll(),
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'pages'    => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public function listOptions(): array
    {
        return $this->pdo->query(
            'SELECT application_id, company_name, job_title, status_name, applied_date
             FROM vw_application_summary
             ORDER BY applied_date DESC, application_id DESC
             LIMIT 200'
        )->fetchAll();
    }

    public function findSummary(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM vw_application_summary WHERE application_id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findRaw(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM applications WHERE application_id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function statusHistory(int $applicationId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT h.history_id, h.changed_at, h.change_note,
                    s_old.status_name AS old_status_name,
                    s_new.status_name AS new_status_name,
                    s_new.badge_color AS new_badge_color
             FROM application_status_history h
             LEFT JOIN statuses s_old ON h.old_status_id = s_old.status_id
             INNER JOIN statuses s_new ON h.new_status_id = s_new.status_id
             WHERE h.application_id = :id
             ORDER BY h.changed_at DESC, h.history_id DESC'
        );
        $stmt->execute([':id' => $applicationId]);
        return $stmt->fetchAll();
    }

    /**
     * Uses the ACID stored procedure sp_submit_application (triggers initial audit row).
     */
    public function submitViaProcedure(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'CALL sp_submit_application(:job_id, :applied_date, :source, :priority, :resume_ver, :expected_salary, :notes, @new_app_id)'
        );
        $stmt->execute([
            ':job_id'          => $data['job_id'],
            ':applied_date'    => $data['applied_date'],
            ':source'          => $data['application_source'],
            ':priority'        => $data['priority'],
            ':resume_ver'      => $data['resume_version'],
            ':expected_salary' => $data['expected_salary'],
            ':notes'           => $data['notes'],
        ]);
        $stmt->closeCursor();

        return (int) $this->pdo->query('SELECT @new_app_id')->fetchColumn();
    }

    public function update(int $id, array $data, ?string $statusChangeNote = null): void
    {
        if ($statusChangeNote !== null && $statusChangeNote !== '') {
            $noteStmt = $this->pdo->prepare('SET @status_change_note = :note');
            $noteStmt->execute([':note' => $statusChangeNote]);
        }

        $stmt = $this->pdo->prepare(
            'UPDATE applications
             SET job_id = :job_id, status_id = :status_id, applied_date = :applied_date,
                 application_source = :source, priority = :priority,
                 resume_version = :resume_ver, expected_salary = :expected_salary, notes = :notes
             WHERE application_id = :id'
        );
        $stmt->execute([
            ':id'              => $id,
            ':job_id'          => $data['job_id'],
            ':status_id'       => $data['status_id'],
            ':applied_date'    => $data['applied_date'],
            ':source'          => $data['application_source'],
            ':priority'        => $data['priority'],
            ':resume_ver'      => $data['resume_version'],
            ':expected_salary' => $data['expected_salary'],
            ':notes'           => $data['notes'],
        ]);

        $this->pdo->exec('SET @status_change_note = NULL');
    }

    public function updateStatus(int $id, int $statusId, ?string $note = null): void
    {
        $noteStmt = $this->pdo->prepare('SET @status_change_note = :note');
        $noteStmt->execute([':note' => $note ?: 'Status updated via timeline']);

        $stmt = $this->pdo->prepare('UPDATE applications SET status_id = :status_id WHERE application_id = :id');
        $stmt->execute([':id' => $id, ':status_id' => $statusId]);

        $this->pdo->exec('SET @status_change_note = NULL');
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM applications WHERE application_id = :id');
        $stmt->execute([':id' => $id]);
    }
}
