<?php

declare(strict_types=1);

namespace CareerLog\Repositories;

use Database;
use PDO;
use Throwable;

final class JobRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function hasFulltextIndex(): bool
    {
        $stmt = $this->pdo->query(
            "SELECT COUNT(*) FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'jobs'
               AND INDEX_NAME = 'ft_jobs_title_description'"
        );
        return (int) $stmt->fetchColumn() > 0;
    }

    public function search(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $where = ['1=1'];
        $params = [];
        $usedFulltext = false;

        if (!empty($filters['q'])) {
            $mode = $filters['search_mode'] ?? 'like';
            if ($mode === 'fulltext' && $this->hasFulltextIndex()) {
                $where[] = 'MATCH(j.title, j.description) AGAINST(:ft_q IN NATURAL LANGUAGE MODE)';
                $params[':ft_q'] = $filters['q'];
                $usedFulltext = true;
            } else {
                $where[] = '(j.title LIKE :q1 OR j.description LIKE :q2 OR c.name LIKE :q3)';
                $kw = '%' . $filters['q'] . '%';
                $params[':q1'] = $kw;
                $params[':q2'] = $kw;
                $params[':q3'] = $kw;
            }
        }
        if (!empty($filters['company_id'])) {
            $where[] = 'j.company_id = :company_id';
            $params[':company_id'] = (int) $filters['company_id'];
        }
        if (!empty($filters['employment_type'])) {
            $where[] = 'j.employment_type = :employment_type';
            $params[':employment_type'] = $filters['employment_type'];
        }
        if (!empty($filters['work_mode'])) {
            $where[] = 'j.work_mode = :work_mode';
            $params[':work_mode'] = $filters['work_mode'];
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM jobs j INNER JOIN companies c ON j.company_id = c.company_id WHERE {$whereSql}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT j.*, c.name AS company_name, c.industry,
                       (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.job_id) AS application_count,
                       (SELECT GROUP_CONCAT(s.skill_name ORDER BY s.skill_name SEPARATOR ', ')
                        FROM job_skills js INNER JOIN skills s ON js.skill_id = s.skill_id
                        WHERE js.job_id = j.job_id) AS skill_list
                FROM jobs j
                INNER JOIN companies c ON j.company_id = c.company_id
                WHERE {$whereSql}
                ORDER BY j.created_at DESC, j.job_id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows'          => $stmt->fetchAll(),
            'total'         => $total,
            'page'          => $page,
            'per_page'      => $perPage,
            'pages'         => max(1, (int) ceil($total / $perPage)),
            'used_fulltext' => $usedFulltext,
        ];
    }

    public function listOptions(): array
    {
        return $this->pdo->query(
            'SELECT j.job_id, j.title, c.name AS company_name, j.location
             FROM jobs j
             INNER JOIN companies c ON j.company_id = c.company_id
             ORDER BY c.name ASC, j.title ASC'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM jobs WHERE job_id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByCompanyAndTitle(int $companyId, string $title): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM jobs WHERE company_id = :company_id AND title = :title LIMIT 1'
        );
        $stmt->execute([
            ':company_id' => $companyId,
            ':title'      => $title,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createWithSkills(array $data, array $skillIds): int
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO jobs (company_id, title, location, work_mode, employment_type,
                                   salary_min, salary_max, currency, posted_date, deadline_date,
                                   posting_url, description)
                 VALUES (:company_id, :title, :location, :work_mode, :employment_type,
                         :salary_min, :salary_max, :currency, :posted_date, :deadline_date,
                         :posting_url, :description)'
            );
            $stmt->execute([
                ':company_id'      => $data['company_id'],
                ':title'           => $data['title'],
                ':location'        => $data['location'],
                ':work_mode'       => $data['work_mode'],
                ':employment_type' => $data['employment_type'],
                ':salary_min'      => $data['salary_min'],
                ':salary_max'      => $data['salary_max'],
                ':currency'        => $data['currency'],
                ':posted_date'     => $data['posted_date'],
                ':deadline_date'   => $data['deadline_date'],
                ':posting_url'     => $data['posting_url'],
                ':description'     => $data['description'],
            ]);
            $jobId = (int) $this->pdo->lastInsertId();
            $this->syncSkills($jobId, $skillIds);
            $this->pdo->commit();
            return $jobId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function updateWithSkills(int $id, array $data, array $skillIds): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE jobs
                 SET company_id = :company_id, title = :title, location = :location,
                     work_mode = :work_mode, employment_type = :employment_type,
                     salary_min = :salary_min, salary_max = :salary_max, currency = :currency,
                     posted_date = :posted_date, deadline_date = :deadline_date,
                     posting_url = :posting_url, description = :description
                 WHERE job_id = :id'
            );
            $stmt->execute([
                ':id'              => $id,
                ':company_id'      => $data['company_id'],
                ':title'           => $data['title'],
                ':location'        => $data['location'],
                ':work_mode'       => $data['work_mode'],
                ':employment_type' => $data['employment_type'],
                ':salary_min'      => $data['salary_min'],
                ':salary_max'      => $data['salary_max'],
                ':currency'        => $data['currency'],
                ':posted_date'     => $data['posted_date'],
                ':deadline_date'   => $data['deadline_date'],
                ':posting_url'     => $data['posting_url'],
                ':description'     => $data['description'],
            ]);
            $this->syncSkills($id, $skillIds);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM jobs WHERE job_id = :id');
        $stmt->execute([':id' => $id]);
    }

    private function syncSkills(int $jobId, array $skillIds): void
    {
        $del = $this->pdo->prepare('DELETE FROM job_skills WHERE job_id = :job_id');
        $del->execute([':job_id' => $jobId]);

        if ($skillIds === []) {
            return;
        }

        $ins = $this->pdo->prepare(
            'INSERT INTO job_skills (job_id, skill_id, requirement_level) VALUES (:job_id, :skill_id, :level)'
        );
        foreach (array_unique(array_map('intval', $skillIds)) as $skillId) {
            if ($skillId > 0) {
                $ins->execute([
                    ':job_id'   => $jobId,
                    ':skill_id' => $skillId,
                    ':level'    => 'Required',
                ]);
            }
        }
    }
}
