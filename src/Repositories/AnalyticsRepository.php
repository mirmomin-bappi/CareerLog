<?php

declare(strict_types=1);

namespace CareerLog\Repositories;

use Database;
use PDO;

/**
 * Executes the advanced analytical SQL queries (CTEs, Window Functions,
 * Subqueries, M:N Aggregations, and EERM Subtype Summaries).
 */
final class AnalyticsRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function dashboardKpis(): array
    {
        $sql = "SELECT
                    COUNT(*) AS total_applications,
                    SUM(CASE WHEN s.is_terminal = FALSE THEN 1 ELSE 0 END) AS active_applications,
                    SUM(CASE WHEN s.status_name = 'Offer' THEN 1 ELSE 0 END) AS offers,
                    SUM(CASE WHEN s.status_name = 'Rejected' THEN 1 ELSE 0 END) AS rejections,
                    (SELECT COUNT(*) FROM companies) AS total_companies,
                    (SELECT COUNT(*) FROM jobs) AS total_jobs,
                    (SELECT COUNT(*) FROM interviews WHERE outcome = 'Scheduled' AND scheduled_at >= NOW()) AS upcoming_interviews
                FROM applications a
                INNER JOIN statuses s ON a.status_id = s.status_id";
        return $this->pdo->query($sql)->fetch() ?: [];
    }

    public function statusBreakdown(): array
    {
        $sql = 'SELECT s.status_name, s.badge_color, COUNT(a.application_id) AS app_count
                FROM statuses s
                LEFT JOIN applications a ON s.status_id = a.status_id
                GROUP BY s.status_id, s.status_name, s.badge_color, s.stage_order
                ORDER BY s.stage_order ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    /** AQ1: Conversion Funnel (CTE + Conditional Aggregation on status history) */
    public function conversionFunnel(): array
    {
        $sql = "WITH stage_reach AS (
                    SELECT
                        h.application_id,
                        MAX(CASE WHEN s.status_name = 'Applied' THEN 1 ELSE 0 END) AS reached_applied,
                        MAX(CASE WHEN s.status_name = 'Screening' THEN 1 ELSE 0 END) AS reached_screening,
                        MAX(CASE WHEN s.status_name IN ('Technical Interview', 'HR Interview', 'Final Interview') THEN 1 ELSE 0 END) AS reached_interview,
                        MAX(CASE WHEN s.status_name = 'Offer' THEN 1 ELSE 0 END) AS reached_offer
                    FROM application_status_history h
                    INNER JOIN statuses s ON h.new_status_id = s.status_id
                    GROUP BY h.application_id
                )
                SELECT
                    COUNT(*) AS total_applications,
                    COALESCE(SUM(reached_screening), 0) AS screened_count,
                    COALESCE(ROUND(100.0 * SUM(reached_screening) / NULLIF(COUNT(*), 0), 2), 0) AS screening_rate_pct,
                    COALESCE(SUM(reached_interview), 0) AS interviewed_count,
                    COALESCE(ROUND(100.0 * SUM(reached_interview) / NULLIF(COUNT(*), 0), 2), 0) AS interview_rate_pct,
                    COALESCE(SUM(reached_offer), 0) AS offer_count,
                    COALESCE(ROUND(100.0 * SUM(reached_offer) / NULLIF(COUNT(*), 0), 2), 0) AS offer_rate_pct
                FROM stage_reach";
        return $this->pdo->query($sql)->fetch() ?: [];
    }

    /** AQ2: Monthly Application Trend + Cumulative Running Total & 3-Month Rolling Avg (Window Functions) */
    public function monthlyTrends(): array
    {
        $sql = "WITH monthly_stats AS (
                    SELECT
                        DATE_FORMAT(a.applied_date, '%Y-%m') AS app_month,
                        COUNT(*) AS monthly_applications,
                        SUM(CASE WHEN s.status_name = 'Offer' THEN 1 ELSE 0 END) AS monthly_offers
                    FROM applications a
                    INNER JOIN statuses s ON a.status_id = s.status_id
                    GROUP BY DATE_FORMAT(a.applied_date, '%Y-%m')
                )
                SELECT
                    app_month,
                    monthly_applications,
                    SUM(monthly_applications) OVER (ORDER BY app_month) AS cumulative_applications,
                    monthly_offers,
                    ROUND(AVG(monthly_applications) OVER (
                        ORDER BY app_month
                        ROWS BETWEEN 2 PRECEDING AND CURRENT ROW
                    ), 2) AS rolling_3mo_avg
                FROM monthly_stats
                ORDER BY app_month ASC";
        return $this->pdo->query($sql)->fetchAll();
    }

    /** AQ3: Top Companies Ranked by Interview Conversion Rate (DENSE_RANK) */
    public function topCompaniesByInterviewRate(int $minApps = 1, int $limit = 10): array
    {
        $sql = 'WITH company_metrics AS (
                    SELECT
                        c.company_id,
                        c.name AS company_name,
                        c.industry,
                        COUNT(DISTINCT a.application_id) AS total_apps,
                        COUNT(DISTINCT i.application_id) AS apps_with_interview
                    FROM companies c
                    INNER JOIN jobs j         ON c.company_id = j.company_id
                    INNER JOIN applications a ON j.job_id = a.job_id
                    LEFT JOIN interviews i    ON a.application_id = i.application_id
                    GROUP BY c.company_id, c.name, c.industry
                    HAVING COUNT(DISTINCT a.application_id) >= :min_apps
                )
                SELECT
                    DENSE_RANK() OVER (ORDER BY (apps_with_interview / total_apps) DESC, total_apps DESC) AS company_rank,
                    company_name,
                    industry,
                    total_apps,
                    apps_with_interview,
                    ROUND(100.0 * apps_with_interview / total_apps, 2) AS interview_conversion_pct
                FROM company_metrics
                ORDER BY company_rank ASC, total_apps DESC
                LIMIT :limit';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':min_apps', $minApps, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** AQ4: Average Days from Application Submission to First Interview */
    public function avgDaysToFirstInterview(): array
    {
        $sql = "SELECT
                    c.industry,
                    COUNT(*) AS interviewed_applications,
                    ROUND(AVG(DATEDIFF(DATE(first_iv.first_interview_at), a.applied_date)), 1) AS avg_days_to_first_interview,
                    MIN(DATEDIFF(DATE(first_iv.first_interview_at), a.applied_date)) AS fastest_response_days,
                    MAX(DATEDIFF(DATE(first_iv.first_interview_at), a.applied_date)) AS slowest_response_days
                FROM applications a
                INNER JOIN jobs j      ON a.job_id = j.job_id
                INNER JOIN companies c ON j.company_id = c.company_id
                INNER JOIN (
                    SELECT application_id, MIN(scheduled_at) AS first_interview_at
                    FROM interviews
                    WHERE outcome <> 'Cancelled'
                    GROUP BY application_id
                ) AS first_iv ON a.application_id = first_iv.application_id
                WHERE DATEDIFF(DATE(first_iv.first_interview_at), a.applied_date) >= 0
                GROUP BY c.industry
                ORDER BY avg_days_to_first_interview ASC";
        return $this->pdo->query($sql)->fetchAll();
    }

    /** AQ5: Top In-Demand Skills (M:N Join) */
    public function topSkills(int $limit = 12): array
    {
        $sql = "SELECT
                    sk.skill_name,
                    sk.category,
                    COUNT(DISTINCT js.job_id) AS jobs_requiring_skill,
                    COUNT(DISTINCT a.application_id) AS applications_submitted,
                    SUM(CASE WHEN st.status_name = 'Offer' THEN 1 ELSE 0 END) AS offers_won,
                    ROUND(AVG((j.salary_min + j.salary_max) / 2), 0) AS avg_midpoint_salary
                FROM skills sk
                INNER JOIN job_skills js ON sk.skill_id = js.skill_id
                INNER JOIN jobs j        ON js.job_id = j.job_id
                LEFT JOIN applications a ON j.job_id = a.job_id
                LEFT JOIN statuses st    ON a.status_id = st.status_id
                GROUP BY sk.skill_id, sk.skill_name, sk.category
                ORDER BY jobs_requiring_skill DESC, offers_won DESC
                LIMIT :limit";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** AQ6: Technical vs. HR Interview Outcome Summary (EERM Subtypes) */
    public function interviewSubtypeSummary(): array
    {
        $sql = "SELECT
                    i.interview_type,
                    COUNT(*) AS total_interviews,
                    SUM(CASE WHEN i.outcome = 'Passed' THEN 1 ELSE 0 END) AS passed_count,
                    ROUND(100.0 * SUM(CASE WHEN i.outcome = 'Passed' THEN 1 ELSE 0 END) / NULLIF(COUNT(*), 0), 2) AS pass_rate_pct,
                    ROUND(AVG(td.technical_score), 2) AS avg_technical_score,
                    ROUND(AVG(hd.culture_fit_rating), 2) AS avg_hr_culture_rating
                FROM interviews i
                LEFT JOIN interview_technical_details td ON i.interview_id = td.interview_id
                LEFT JOIN interview_hr_details hd        ON i.interview_id = hd.interview_id
                GROUP BY i.interview_type";
        return $this->pdo->query($sql)->fetchAll();
    }
}
