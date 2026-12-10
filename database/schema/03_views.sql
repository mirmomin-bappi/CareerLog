-- ============================================================================
-- CareerLog: Analytical & Operational SQL Views (MySQL 8.4)
-- File: database/schema/03_views.sql
-- ============================================================================

USE careerlog_db;

-- ----------------------------------------------------------------------------
-- View 1: Comprehensive Application Summary (joins applications, jobs, companies, statuses)
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_application_summary AS
SELECT
    a.application_id,
    a.applied_date,
    a.application_source,
    a.priority,
    a.expected_salary,
    a.resume_version,
    s.status_id,
    s.status_name,
    s.stage_order,
    s.is_terminal,
    s.badge_color,
    j.job_id,
    j.title AS job_title,
    j.location AS job_location,
    j.work_mode,
    j.employment_type,
    j.salary_min,
    j.salary_max,
    j.currency,
    j.deadline_date,
    c.company_id,
    c.name AS company_name,
    c.industry,
    c.headquarters_city,
    c.company_size,
    (SELECT COUNT(*)
     FROM interviews i
     WHERE i.application_id = a.application_id) AS interview_count
FROM applications a
INNER JOIN jobs j      ON a.job_id = j.job_id
INNER JOIN companies c ON j.company_id = c.company_id
INNER JOIN statuses s  ON a.status_id = s.status_id;

-- ----------------------------------------------------------------------------
-- View 2: Upcoming Scheduled Interviews (including EERM subtype details)
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_upcoming_interviews AS
SELECT
    i.interview_id,
    i.application_id,
    i.interview_type,
    i.round_number,
    i.scheduled_at,
    i.duration_minutes,
    i.interview_mode,
    i.outcome,
    j.title AS job_title,
    c.name AS company_name,
    td.coding_platform,
    td.primary_topic,
    td.technical_score,
    hd.interviewer_role,
    hd.culture_fit_rating
FROM interviews i
INNER JOIN applications a ON i.application_id = a.application_id
INNER JOIN jobs j         ON a.job_id = j.job_id
INNER JOIN companies c    ON j.company_id = c.company_id
LEFT JOIN interview_technical_details td ON i.interview_id = td.interview_id
LEFT JOIN interview_hr_details hd        ON i.interview_id = hd.interview_id
WHERE i.outcome = 'Scheduled'
  AND i.scheduled_at >= NOW()
ORDER BY i.scheduled_at ASC;

-- ----------------------------------------------------------------------------
-- View 3: Company Recruitment Pipeline Summary
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_company_pipeline AS
SELECT
    c.company_id,
    c.name AS company_name,
    c.industry,
    c.company_size,
    COUNT(DISTINCT j.job_id) AS total_jobs,
    COUNT(DISTINCT a.application_id) AS total_applications,
    SUM(CASE WHEN s.status_name = 'Offer' THEN 1 ELSE 0 END) AS offers_received,
    SUM(CASE WHEN s.status_name = 'Rejected' THEN 1 ELSE 0 END) AS rejections,
    SUM(CASE WHEN s.is_terminal = FALSE THEN 1 ELSE 0 END) AS active_applications
FROM companies c
LEFT JOIN jobs j         ON c.company_id = j.company_id
LEFT JOIN applications a ON j.job_id = a.job_id
LEFT JOIN statuses s     ON a.status_id = s.status_id
GROUP BY c.company_id, c.name, c.industry, c.company_size;
