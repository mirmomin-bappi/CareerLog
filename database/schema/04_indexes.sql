-- ============================================================================
-- CareerLog: Tuned Secondary, Composite, Covering & FULLTEXT Indexes (Condition B)
-- File: database/schema/04_indexes.sql
-- Description:
--   Apply AFTER measuring Condition A (Baseline) benchmarks.
--   Each index explicitly targets non-FK filter, sort, range, or text workloads.
-- ============================================================================

USE careerlog_db;

-- Q1 (Date Range + Sort) & Q3 (Monthly Aggregation):
-- Supports range scans and index-ordered retrieval on applications.applied_date
CREATE INDEX idx_applications_applied_date
    ON applications (applied_date DESC);

-- Q2 (Composite Filter + Sort):
-- Leading equality on status_id + range/order on applied_date avoids filesort
CREATE INDEX idx_applications_status_date_job
    ON applications (status_id, applied_date DESC, job_id);

-- Upcoming interviews & outcome analytics:
-- Composite covering filter on (outcome, scheduled_at)
CREATE INDEX idx_interviews_outcome_scheduled
    ON interviews (outcome, scheduled_at);

-- Q4 (CTE Conversion Funnel & Time-in-Stage Analytics):
-- Composite covering index on application_status_history
CREATE INDEX idx_history_app_status_changed
    ON application_status_history (application_id, new_status_id, changed_at);

CREATE INDEX idx_history_new_status_changed
    ON application_status_history (new_status_id, changed_at);

-- Multi-criteria job filtering by company industry & employment type:
CREATE INDEX idx_companies_industry
    ON companies (industry);

CREATE INDEX idx_jobs_employment_mode
    ON jobs (employment_type, work_mode, deadline_date);

-- Q5 (Keyword Search Benchmark):
-- Replaces unindexable leading-wildcard LIKE '%keyword%' with FULLTEXT search
CREATE FULLTEXT INDEX ft_jobs_title_description
    ON jobs (title, description);

-- Refresh InnoDB optimizer statistics after index creation
ANALYZE TABLE companies, jobs, skills, job_skills, statuses,
              applications, application_status_history,
              interviews, interview_technical_details, interview_hr_details;
