<?php

declare(strict_types=1);

namespace CareerLog\Services;

/**
 * Server-side validation mirroring MySQL 8.4 CHECK and domain constraints
 * so users receive clear field-level messages before DB constraint errors fire.
 */
final class ValidationService
{
    /** @return string[] */
    public static function validateCompany(array $data): array
    {
        $errors = [];
        if ($data['name'] === '') {
            $errors[] = 'Company name is required.';
        }
        if ($data['industry'] === '') {
            $errors[] = 'Industry is required.';
        }
        if ($data['headquarters_city'] === '') {
            $errors[] = 'Headquarters city is required.';
        }
        if ($data['website_url'] !== null && !preg_match('#^https?://#i', $data['website_url'])) {
            $errors[] = 'Website URL must start with http:// or https://.';
        }
        return $errors;
    }

    /** @return string[] */
    public static function validateJob(array $data): array
    {
        $errors = [];
        if (($data['company_id'] ?? 0) <= 0) {
            $errors[] = 'Please select a valid company.';
        }
        if ($data['title'] === '') {
            $errors[] = 'Job title is required.';
        }
        if ($data['location'] === '') {
            $errors[] = 'Job location is required.';
        }
        if ($data['salary_min'] !== null && $data['salary_max'] !== null && $data['salary_min'] > $data['salary_max']) {
            $errors[] = 'Minimum salary cannot exceed maximum salary.';
        }
        if ($data['posted_date'] !== null && $data['deadline_date'] !== null && $data['deadline_date'] < $data['posted_date']) {
            $errors[] = 'Application deadline cannot be earlier than the posted date.';
        }
        if ($data['posting_url'] !== null && !preg_match('#^https?://#i', $data['posting_url'])) {
            $errors[] = 'Posting URL must start with http:// or https://.';
        }
        return $errors;
    }

    /** @return string[] */
    public static function validateApplication(array $data): array
    {
        $errors = [];
        if (($data['job_id'] ?? 0) <= 0) {
            $errors[] = 'Please select a valid job position.';
        }
        if ($data['applied_date'] === '') {
            $errors[] = 'Applied date is required.';
        }
        return $errors;
    }

    /** @return string[] */
    public static function validateInterview(array $data): array
    {
        $errors = [];
        if (($data['application_id'] ?? 0) <= 0) {
            $errors[] = 'Please select an application.';
        }
        if ($data['scheduled_at'] === '') {
            $errors[] = 'Interview date & time is required.';
        }
        if ($data['duration_minutes'] < 10 || $data['duration_minutes'] > 480) {
            $errors[] = 'Duration must be between 10 and 480 minutes.';
        }
        if ($data['round_number'] < 1) {
            $errors[] = 'Round number must be at least 1.';
        }
        if ($data['interview_type'] === 'TECHNICAL' && $data['technical_score'] !== null) {
            if ($data['technical_score'] < 0 || $data['technical_score'] > 100) {
                $errors[] = 'Technical score must be between 0 and 100.';
            }
        }
        if ($data['interview_type'] === 'HR' && $data['culture_fit_rating'] !== null) {
            if ($data['culture_fit_rating'] < 1 || $data['culture_fit_rating'] > 5) {
                $errors[] = 'Culture-fit rating must be between 1 and 5.';
            }
        }
        return $errors;
    }
}
