-- ============================================================================
-- CareerLog: Benchmark Query Suite (Q1 - Q6)
-- File: benchmarks/queries_benchmark.sql
-- Purpose: Reference SQL workloads executed under Condition A (Baseline)
--          and Condition B (Tuned Indexes) at 1,000 / 10,000 / 100,000 rows.
-- ============================================================================

USE careerlog_db;

-- Q1: Date Range + Sort (tests idx_applications_applied_date vs Full Table Scan + filesort)
EXPLAIN ANALYZE
SELECT application_id, job_id, status_id, applied_date, priority
FROM applications
WHERE applied_date BETWEEN '2025-06-01' AND '2025-08-31'
ORDER BY applied_date DESC
LIMIT 100;

-- Q2: Composite Filter + Sort (tests idx_applications_status_date_job)
EXPLAIN ANALYZE
SELECT a.application_id, a.applied_date, j.title, c.name AS company_name
FROM applications a
INNER JOIN jobs j      ON a.job_id = j.job_id
INNER JOIN companies c ON j.company_id = c.company_id
WHERE a.status_id = 3
  AND a.applied_date >= '2025-04-01'
ORDER BY a.applied_date DESC
LIMIT 50;

-- Q3: Multi-Table Aggregation (monthly applications & offer rate by industry)
EXPLAIN ANALYZE
SELECT
    c.industry,
    DATE_FORMAT(a.applied_date, '%Y-%m') AS app_month,
    COUNT(*) AS total_apps,
    SUM(CASE WHEN s.status_name = 'Offer' THEN 1 ELSE 0 END) AS offers
FROM applications a
INNER JOIN jobs j      ON a.job_id = j.job_id
INNER JOIN companies c ON j.company_id = c.company_id
INNER JOIN statuses s  ON a.status_id = s.status_id
WHERE a.applied_date >= '2025-01-01'
GROUP BY c.industry, DATE_FORMAT(a.applied_date, '%Y-%m')
ORDER BY app_month DESC, total_apps DESC;

-- Q4: CTE + Window Function Funnel (tests idx_history_app_status_changed)
EXPLAIN ANALYZE
WITH stage_reach AS (
    SELECT
        h.application_id,
        MAX(CASE WHEN h.new_status_id = 2 THEN 1 ELSE 0 END) AS reached_screening,
        MAX(CASE WHEN h.new_status_id IN (3, 4, 5) THEN 1 ELSE 0 END) AS reached_interview,
        MAX(CASE WHEN h.new_status_id = 6 THEN 1 ELSE 0 END) AS reached_offer
    FROM application_status_history h
    GROUP BY h.application_id
)
SELECT
    COUNT(*) AS total_apps,
    SUM(reached_screening) AS screened,
    SUM(reached_interview) AS interviewed,
    SUM(reached_offer) AS offers
FROM stage_reach;

-- Q5a (Condition A - Baseline): Leading-wildcard LIKE search on jobs
EXPLAIN ANALYZE
SELECT job_id, title, location, work_mode
FROM jobs
WHERE title LIKE '%Optimization%' OR description LIKE '%Optimization%'
LIMIT 50;

-- Q5b (Condition B - Tuned): FULLTEXT MATCH...AGAINST search on jobs
EXPLAIN ANALYZE
SELECT job_id, title, location, work_mode
FROM jobs
WHERE MATCH(title, description) AGAINST('Optimization' IN NATURAL LANGUAGE MODE)
LIMIT 50;
