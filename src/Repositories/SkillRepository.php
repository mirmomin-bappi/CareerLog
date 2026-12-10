<?php

declare(strict_types=1);

namespace CareerLog\Repositories;

use Database;
use PDO;

final class SkillRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function all(): array
    {
        return $this->pdo
            ->query('SELECT skill_id, skill_name, category FROM skills ORDER BY category ASC, skill_name ASC')
            ->fetchAll();
    }

    public function forJob(int $jobId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT s.skill_id, s.skill_name, s.category, js.requirement_level
             FROM job_skills js
             INNER JOIN skills s ON js.skill_id = s.skill_id
             WHERE js.job_id = :job_id
             ORDER BY js.requirement_level ASC, s.skill_name ASC'
        );
        $stmt->execute([':job_id' => $jobId]);
        return $stmt->fetchAll();
    }

    public function skillIdsForJob(int $jobId): array
    {
        $stmt = $this->pdo->prepare('SELECT skill_id FROM job_skills WHERE job_id = :job_id');
        $stmt->execute([':job_id' => $jobId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function create(string $skillName, string $category): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO skills (skill_name, category) VALUES (:name, :category)'
        );
        $stmt->execute([
            ':name'     => $skillName,
            ':category' => $category,
        ]);
        return (int) $this->pdo->lastInsertId();
    }
}
