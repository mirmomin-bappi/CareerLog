<?php

declare(strict_types=1);

namespace CareerLog\Repositories;

use Database;
use PDO;
use Throwable;

final class InterviewRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function all(?string $type = null, ?string $outcome = null): array
    {
        $sql = 'SELECT i.*, j.title AS job_title, c.name AS company_name,
                       td.coding_platform, td.primary_topic, td.technical_score, td.system_design_included,
                       hd.interviewer_role, hd.culture_fit_rating, hd.salary_discussed, hd.relocation_discussed
                FROM interviews i
                INNER JOIN applications a ON i.application_id = a.application_id
                INNER JOIN jobs j         ON a.job_id = j.job_id
                INNER JOIN companies c    ON j.company_id = c.company_id
                LEFT JOIN interview_technical_details td ON i.interview_id = td.interview_id
                LEFT JOIN interview_hr_details hd        ON i.interview_id = hd.interview_id
                WHERE 1=1';
        $params = [];

        if ($type !== null && $type !== '') {
            $sql .= ' AND i.interview_type = :type';
            $params[':type'] = $type;
        }
        if ($outcome !== null && $outcome !== '') {
            $sql .= ' AND i.outcome = :outcome';
            $params[':outcome'] = $outcome;
        }

        $sql .= ' ORDER BY i.scheduled_at DESC LIMIT 100';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function forApplication(int $applicationId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT i.*,
                    td.coding_platform, td.primary_topic, td.technical_score, td.system_design_included,
                    hd.interviewer_role, hd.culture_fit_rating, hd.salary_discussed, hd.relocation_discussed
             FROM interviews i
             LEFT JOIN interview_technical_details td ON i.interview_id = td.interview_id
             LEFT JOIN interview_hr_details hd        ON i.interview_id = hd.interview_id
             WHERE i.application_id = :app_id
             ORDER BY i.round_number ASC, i.scheduled_at ASC'
        );
        $stmt->execute([':app_id' => $applicationId]);
        return $stmt->fetchAll();
    }

    public function upcoming(int $limit = 8): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM vw_upcoming_interviews LIMIT :limit');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT i.*,
                    td.coding_platform, td.primary_topic, td.technical_score, td.system_design_included,
                    hd.interviewer_role, hd.culture_fit_rating, hd.salary_discussed, hd.relocation_discussed
             FROM interviews i
             LEFT JOIN interview_technical_details td ON i.interview_id = td.interview_id
             LEFT JOIN interview_hr_details hd        ON i.interview_id = hd.interview_id
             WHERE i.interview_id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Uses ACID stored procedure sp_schedule_interview to atomically insert
     * into interviews + matching EERM disjoint subtype table.
     */
    public function scheduleViaProcedure(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'CALL sp_schedule_interview(
                :app_id, :type, :round, :scheduled_at, :duration, :mode, :notes,
                :coding_platform, :primary_topic, :system_design,
                :interviewer_role, :salary_discussed, :relocation_discussed,
                @new_iv_id
            )'
        );
        $stmt->execute([
            ':app_id'               => $data['application_id'],
            ':type'                 => $data['interview_type'],
            ':round'                => $data['round_number'],
            ':scheduled_at'         => $data['scheduled_at'],
            ':duration'             => $data['duration_minutes'],
            ':mode'                 => $data['interview_mode'],
            ':notes'                => $data['feedback_notes'],
            ':coding_platform'      => $data['coding_platform'],
            ':primary_topic'        => $data['primary_topic'],
            ':system_design'        => $data['system_design_included'],
            ':interviewer_role'     => $data['interviewer_role'],
            ':salary_discussed'     => $data['salary_discussed'],
            ':relocation_discussed' => $data['relocation_discussed'],
        ]);
        $stmt->closeCursor();

        return (int) $this->pdo->query('SELECT @new_iv_id')->fetchColumn();
    }

    public function update(int $id, array $data): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE interviews
                 SET round_number = :round, scheduled_at = :scheduled_at,
                     duration_minutes = :duration, interview_mode = :mode,
                     outcome = :outcome, feedback_notes = :notes
                 WHERE interview_id = :id'
            );
            $stmt->execute([
                ':id'           => $id,
                ':round'        => $data['round_number'],
                ':scheduled_at' => $data['scheduled_at'],
                ':duration'     => $data['duration_minutes'],
                ':mode'         => $data['interview_mode'],
                ':outcome'      => $data['outcome'],
                ':notes'        => $data['feedback_notes'],
            ]);

            if ($data['interview_type'] === 'TECHNICAL') {
                $tStmt = $this->pdo->prepare(
                    'INSERT INTO interview_technical_details (interview_id, coding_platform, primary_topic, technical_score, system_design_included)
                     VALUES (:id, :platform, :topic, :score, :sys_design)
                     ON DUPLICATE KEY UPDATE
                        coding_platform = VALUES(coding_platform),
                        primary_topic = VALUES(primary_topic),
                        technical_score = VALUES(technical_score),
                        system_design_included = VALUES(system_design_included)'
                );
                $tStmt->execute([
                    ':id'         => $id,
                    ':platform'   => $data['coding_platform'],
                    ':topic'      => $data['primary_topic'] ?: 'Algorithms & Databases',
                    ':score'      => $data['technical_score'],
                    ':sys_design' => $data['system_design_included'],
                ]);
            } elseif ($data['interview_type'] === 'HR') {
                $hStmt = $this->pdo->prepare(
                    'INSERT INTO interview_hr_details (interview_id, interviewer_role, culture_fit_rating, salary_discussed, relocation_discussed)
                     VALUES (:id, :role, :rating, :salary, :relocation)
                     ON DUPLICATE KEY UPDATE
                        interviewer_role = VALUES(interviewer_role),
                        culture_fit_rating = VALUES(culture_fit_rating),
                        salary_discussed = VALUES(salary_discussed),
                        relocation_discussed = VALUES(relocation_discussed)'
                );
                $hStmt->execute([
                    ':id'         => $id,
                    ':role'       => $data['interviewer_role'] ?: 'HR Recruiter',
                    ':rating'     => $data['culture_fit_rating'],
                    ':salary'     => $data['salary_discussed'],
                    ':relocation' => $data['relocation_discussed'],
                ]);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM interviews WHERE interview_id = :id');
        $stmt->execute([':id' => $id]);
    }
}
