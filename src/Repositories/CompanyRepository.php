<?php

declare(strict_types=1);

namespace CareerLog\Repositories;

use Database;
use PDO;

final class CompanyRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function allWithPipeline(?string $search = null, ?string $industry = null): array
    {
        $sql = 'SELECT c.*, p.total_jobs, p.total_applications, p.offers_received, p.active_applications
                FROM companies c
                LEFT JOIN vw_company_pipeline p ON c.company_id = p.company_id
                WHERE 1=1';
        $params = [];

        if ($search !== null && $search !== '') {
            $sql .= ' AND (c.name LIKE :search OR c.headquarters_city LIKE :search_city)';
            $params[':search'] = '%' . $search . '%';
            $params[':search_city'] = '%' . $search . '%';
        }
        if ($industry !== null && $industry !== '') {
            $sql .= ' AND c.industry = :industry';
            $params[':industry'] = $industry;
        }

        $sql .= ' ORDER BY c.name ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function listOptions(): array
    {
        return $this->pdo
            ->query('SELECT company_id, name, headquarters_city FROM companies ORDER BY name ASC')
            ->fetchAll();
    }

    public function listIndustries(): array
    {
        return $this->pdo
            ->query('SELECT DISTINCT industry FROM companies ORDER BY industry ASC')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM companies WHERE company_id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByNameAndCity(string $name, string $city): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM companies WHERE name = :name AND headquarters_city = :city LIMIT 1'
        );
        $stmt->execute([':name' => $name, ':city' => $city]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByName(string $name): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM companies WHERE name = :name LIMIT 1');
        $stmt->execute([':name' => $name]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO companies (name, industry, headquarters_city, country, company_size, website_url, notes)
             VALUES (:name, :industry, :city, :country, :size, :website, :notes)'
        );
        $stmt->execute([
            ':name'     => $data['name'],
            ':industry' => $data['industry'],
            ':city'     => $data['headquarters_city'],
            ':country'  => $data['country'],
            ':size'     => $data['company_size'],
            ':website'  => $data['website_url'],
            ':notes'    => $data['notes'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE companies
             SET name = :name, industry = :industry, headquarters_city = :city,
                 country = :country, company_size = :size, website_url = :website, notes = :notes
             WHERE company_id = :id'
        );
        $stmt->execute([
            ':id'       => $id,
            ':name'     => $data['name'],
            ':industry' => $data['industry'],
            ':city'     => $data['headquarters_city'],
            ':country'  => $data['country'],
            ':size'     => $data['company_size'],
            ':website'  => $data['website_url'],
            ':notes'    => $data['notes'],
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM companies WHERE company_id = :id');
        $stmt->execute([':id' => $id]);
    }
}
