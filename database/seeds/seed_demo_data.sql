-- ============================================================================
-- CareerLog: Realistic Demo Dataset (for UI Walkthrough & Live Presentation)
-- File: database/seeds/seed_demo_data.sql
-- Prerequisites: Run 01_create_tables.sql, 02_triggers_procedures.sql,
--                03_views.sql, and seed_reference_data.sql first.
-- ============================================================================

USE careerlog_db;

SET @skip_status_audit_trigger = 1;

-- Companies (10 realistic Japan/Global tech employers)
INSERT INTO companies (name, industry, headquarters_city, country, company_size, website_url, notes) VALUES
    ('Kyoto Cloud Works',        'Cloud & SaaS',       'Kyoto',     'Japan', 'SME (51-250)',         'https://kyotocloud.example.jp',    'Strong PHP and MySQL engineering team near Kyoto Station.'),
    ('Kansai FinTech Systems',   'FinTech',            'Osaka',     'Japan', 'Mid-Market (251-1000)','https://kansaifintech.example.jp', 'High-throughput payment ledger platform.'),
    ('Sakura Commerce Tech',     'E-Commerce',         'Tokyo',     'Japan', 'Enterprise (1000+)',   'https://sakuracommerce.example.jp','Large marketplace; English-friendly engineering org.'),
    ('Nihon Data Analytics',     'Data & AI',          'Tokyo',     'Japan', 'SME (51-250)',         'https://nihondata.example.jp',     'SQL-heavy BI and analytics consultancy.'),
    ('Kamo River Studios',       'Web Development',    'Kyoto',     'Japan', 'Startup (1-50)',       'https://kamostudios.example.jp',   'Boutique web agency building SaaS dashboards.'),
    ('Shinkansen Mobility Lab',  'Mobility & IoT',     'Nagoya',    'Japan', 'Enterprise (1000+)',   'https://shinkansenlab.example.jp', 'Connected telemetry & database infrastructure.'),
    ('Osaka HealthTech',         'HealthTech',         'Osaka',     'Japan', 'Mid-Market (251-1000)','https://osakahealthtech.example.jp','Electronic medical records web platform.'),
    ('Pacific DevOps Corp',      'Cloud & SaaS',       'Tokyo',     'Japan', 'Mid-Market (251-1000)','https://pacificdevops.example.jp', 'Remote-first cloud tooling company.')
ON DUPLICATE KEY UPDATE notes = VALUES(notes);

-- Jobs (12 realistic roles)
INSERT INTO jobs (company_id, title, location, work_mode, employment_type, salary_min, salary_max, currency, posted_date, deadline_date, posting_url, description)
SELECT c.company_id, v.title, v.location, v.work_mode, v.employment_type, v.salary_min, v.salary_max, 'JPY', v.posted_date, v.deadline_date, v.posting_url, v.description
FROM (
    SELECT 'Kyoto Cloud Works' AS cname, 'Backend PHP & MySQL Engineer' AS title, 'Kyoto' AS location, 'Hybrid' AS work_mode, 'Full-time' AS employment_type, 5200000 AS salary_min, 7200000 AS salary_max, '2026-09-01' AS posted_date, '2026-12-30' AS deadline_date, 'https://kyotocloud.example.jp/jobs/101' AS posting_url, 'Build scalable Core PHP and MySQL 8.4 microservices with strict query optimization.' AS description
    UNION ALL SELECT 'Kyoto Cloud Works',      'Database Performance Engineer',     'Kyoto',  'Hybrid',  'Full-time',  6000000, 8500000, '2026-09-15', '2027-01-15', 'https://kyotocloud.example.jp/jobs/102', 'Optimize InnoDB B+Tree indexes, partitioning, and SQL analytics pipelines.'
    UNION ALL SELECT 'Kansai FinTech Systems', 'Junior Web Systems Developer',      'Osaka',  'On-site', 'Full-time',  4800000, 6200000, '2026-09-20', '2026-12-20', 'https://kansaifintech.example.jp/jobs/201', 'Develop secure financial web portals using PHP PDO, SQL, and Bootstrap.'
    UNION ALL SELECT 'Kansai FinTech Systems', 'SQL & Reporting Specialist',        'Osaka',  'Hybrid',  'Full-time',  5500000, 7500000, '2026-10-01', '2026-12-28', 'https://kansaifintech.example.jp/jobs/202', 'Write complex CTEs, window functions, and regulatory reporting views.'
    UNION ALL SELECT 'Sakura Commerce Tech',   'Full-Stack Web Developer',          'Tokyo',  'Remote',  'Full-time',  6200000, 8800000, '2026-10-05', '2027-01-10', 'https://sakuracommerce.example.jp/jobs/301', 'End-to-end e-commerce platform engineering with PHP, MySQL, JavaScript, and Redis.'
    UNION ALL SELECT 'Sakura Commerce Tech',   'Software Engineering Intern',       'Tokyo',  'Hybrid',  'Internship', 2400000, 3000000, '2026-10-10', '2026-12-18', 'https://sakuracommerce.example.jp/jobs/302', 'Graduate internship focused on relational database migration and API design.'
    UNION ALL SELECT 'Nihon Data Analytics',   'Data & SQL Engineer',               'Tokyo',  'Remote',  'Full-time',  5800000, 7800000, '2026-10-12', '2027-01-05', 'https://nihondata.example.jp/jobs/401', 'Design normalized data marts and analytical SQL dashboards for enterprise clients.'
    UNION ALL SELECT 'Kamo River Studios',     'Web Application Developer (PHP)',   'Kyoto',  'Hybrid',  'Full-time',  4500000, 6000000, '2026-10-18', '2026-12-25', 'https://kamostudios.example.jp/jobs/501', 'Craft responsive Bootstrap, JavaScript, and PHP web applications for startups.'
    UNION ALL SELECT 'Shinkansen Mobility Lab','Relational Database Developer',     'Nagoya', 'Hybrid',  'Full-time',  6500000, 9000000, '2026-10-22', '2027-01-20', 'https://shinkansenlab.example.jp/jobs/601', 'Manage high-volume telemetry ingestion and MySQL query performance tuning.'
    UNION ALL SELECT 'Osaka HealthTech',       'Backend Systems Engineer',          'Osaka',  'Hybrid',  'Full-time',  5400000, 7200000, '2026-11-01', '2027-01-12', 'https://osakahealthtech.example.jp/jobs/701', 'Build HIPAA/APPI-compliant healthcare records systems with strict audit triggers.'
    UNION ALL SELECT 'Pacific DevOps Corp',    'Cloud Backend Engineer',            'Tokyo',  'Remote',  'Full-time',  6800000, 9200000, '2026-11-05', '2027-01-30', 'https://pacificdevops.example.jp/jobs/801', 'Docker, AWS, Linux, and MySQL automation for multi-tenant SaaS infrastructure.'
    UNION ALL SELECT 'Kamo River Studios',     'Frontend & Charting Specialist',    'Kyoto',  'Remote',  'Contract',   4200000, 5600000, '2026-11-10', '2027-01-18', 'https://kamostudios.example.jp/jobs/502', 'Interactive data visualization using JavaScript, Chart.js, and REST APIs.'
) AS v
INNER JOIN companies c ON c.name = v.cname;

-- Tag skills to jobs (M:N job_skills)
INSERT IGNORE INTO job_skills (job_id, skill_id, requirement_level)
SELECT j.job_id, s.skill_id, 'Required'
FROM jobs j
INNER JOIN skills s ON s.skill_name IN ('PHP', 'MySQL', 'SQL', 'Git')
WHERE j.title LIKE '%PHP%' OR j.title LIKE '%Web%';

INSERT IGNORE INTO job_skills (job_id, skill_id, requirement_level)
SELECT j.job_id, s.skill_id, 'Required'
FROM jobs j
INNER JOIN skills s ON s.skill_name IN ('MySQL', 'SQL', 'System Design')
WHERE j.title LIKE '%Database%' OR j.title LIKE '%SQL%' OR j.title LIKE '%Data%';

INSERT IGNORE INTO job_skills (job_id, skill_id, requirement_level)
SELECT j.job_id, s.skill_id, 'Preferred'
FROM jobs j
INNER JOIN skills s ON s.skill_name IN ('Docker', 'AWS', 'JavaScript', 'REST API')
WHERE j.job_id % 2 = 0;

-- Applications (12 applications spanning Sept - Dec 2026 across all lifecycle stages)
INSERT IGNORE INTO applications (job_id, status_id, applied_date, application_source, priority, resume_version, expected_salary, notes)
SELECT j.job_id, s.status_id, a.applied_date, a.source, a.priority, a.resume_ver, a.exp_sal, a.notes
FROM (
    SELECT 'Backend PHP & MySQL Engineer' AS jtitle, 'Offer' AS st, '2026-09-10' AS applied_date, 'University Career Center' AS source, 'High' AS priority, 'CV_v2.0_JP' AS resume_ver, 6200000 AS exp_sal, 'Received verbal & written offer after technical round.' AS notes
    UNION ALL SELECT 'Database Performance Engineer',   'Technical Interview', '2026-09-25', 'LinkedIn',       'High',   'CV_v2.1', 7000000, 'Preparing B+Tree and EXPLAIN ANALYZE deep dive.'
    UNION ALL SELECT 'Junior Web Systems Developer',    'Rejected',            '2026-09-28', 'Indeed',         'Medium', 'CV_v2.0', 5500000, 'Rejected after initial screening due to JLPT N1 requirement.'
    UNION ALL SELECT 'SQL & Reporting Specialist',      'HR Interview',        '2026-10-08', 'Company Portal', 'High',   'CV_v2.2', 6500000, 'Passed SQL live coding; HR culture round next.'
    UNION ALL SELECT 'Full-Stack Web Developer',        'Final Interview',     '2026-10-14', 'Referral',       'High',   'CV_v2.2', 7500000, 'Strong referral from KCGI alumnus.'
    UNION ALL SELECT 'Software Engineering Intern',     'Offer',               '2026-10-16', 'University Career Center', 'Medium', 'CV_v2.1', 2800000, 'Part-time winter internship offer.'
    UNION ALL SELECT 'Data & SQL Engineer',             'Screening',           '2026-10-24', 'LinkedIn',       'Medium', 'CV_v2.3', 6800000, 'Recruiter reviewing portfolio and GitHub repository.'
    UNION ALL SELECT 'Web Application Developer (PHP)', 'Technical Interview', '2026-11-02', 'Company Portal', 'High',   'CV_v2.3', 5400000, 'Take-home PDO project submitted.'
    UNION ALL SELECT 'Relational Database Developer',   'Applied',             '2026-11-12', 'Recruiter',      'High',   'CV_v2.4', 7600000, 'Submitted via technical recruiter.'
    UNION ALL SELECT 'Backend Systems Engineer',        'Screening',           '2026-11-18', 'Company Portal', 'Medium', 'CV_v2.4', 6400000, 'Initial resume screen passed.'
    UNION ALL SELECT 'Cloud Backend Engineer',          'Applied',             '2026-11-26', 'LinkedIn',       'Medium', 'CV_v2.4', 7800000, 'Remote role with AWS & MySQL.'
    UNION ALL SELECT 'Frontend & Charting Specialist',  'Withdrawn',           '2026-11-29', 'Indeed',         'Low',    'CV_v2.4', 5000000, 'Withdrew to focus on full-time backend roles.'
) AS a
INNER JOIN jobs j ON j.title = a.jtitle
INNER JOIN statuses s ON s.status_name = a.st;

-- Realistic multi-stage status history for conversion funnel analytics
INSERT INTO application_status_history (application_id, old_status_id, new_status_id, changed_at, change_note)
SELECT a.application_id, NULL, s_app.status_id, TIMESTAMP(a.applied_date, '09:30:00'), 'Initial application submitted'
FROM applications a
INNER JOIN statuses s_app ON s_app.status_name = 'Applied';

INSERT INTO application_status_history (application_id, old_status_id, new_status_id, changed_at, change_note)
SELECT a.application_id, s_app.status_id, s_scr.status_id, TIMESTAMP(DATE_ADD(a.applied_date, INTERVAL 4 DAY), '11:00:00'), 'Moved to resume screening'
FROM applications a
INNER JOIN statuses cur   ON a.status_id = cur.status_id
INNER JOIN statuses s_app ON s_app.status_name = 'Applied'
INNER JOIN statuses s_scr ON s_scr.status_name = 'Screening'
WHERE cur.stage_order >= 2 AND cur.status_name <> 'Withdrawn';

INSERT INTO application_status_history (application_id, old_status_id, new_status_id, changed_at, change_note)
SELECT a.application_id, s_scr.status_id, s_tech.status_id, TIMESTAMP(DATE_ADD(a.applied_date, INTERVAL 10 DAY), '14:00:00'), 'Invited to technical interview'
FROM applications a
INNER JOIN statuses cur    ON a.status_id = cur.status_id
INNER JOIN statuses s_scr  ON s_scr.status_name = 'Screening'
INNER JOIN statuses s_tech ON s_tech.status_name = 'Technical Interview'
WHERE cur.stage_order BETWEEN 3 AND 6;

INSERT INTO application_status_history (application_id, old_status_id, new_status_id, changed_at, change_note)
SELECT a.application_id, s_tech.status_id, a.status_id, TIMESTAMP(DATE_ADD(a.applied_date, INTERVAL 18 DAY), '16:30:00'), 'Progressed to current stage'
FROM applications a
INNER JOIN statuses cur    ON a.status_id = cur.status_id
INNER JOIN statuses s_tech ON s_tech.status_name = 'Technical Interview'
WHERE cur.stage_order IN (4, 5, 6);

SET @skip_status_audit_trigger = 0;

-- Interviews (Technical + HR EERM subtypes, including upcoming scheduled ones)
INSERT INTO interviews (application_id, interview_type, round_number, scheduled_at, duration_minutes, interview_mode, outcome, feedback_notes)
SELECT a.application_id, 'TECHNICAL', 1, '2026-09-22 14:00:00', 60, 'Online', 'Passed', 'Strong SQL normalization and PDO architecture answers.'
FROM applications a INNER JOIN jobs j ON a.job_id = j.job_id WHERE j.title = 'Backend PHP & MySQL Engineer' LIMIT 1;

INSERT INTO interview_technical_details (interview_id, coding_platform, primary_topic, technical_score, system_design_included)
SELECT LAST_INSERT_ID(), 'HackerRank', 'MySQL Indexing & PHP PDO', 92.50, TRUE;

INSERT INTO interviews (application_id, interview_type, round_number, scheduled_at, duration_minutes, interview_mode, outcome, feedback_notes)
SELECT a.application_id, 'HR', 2, '2026-09-29 10:30:00', 45, 'Online', 'Passed', 'Great alignment with Kyoto engineering culture.'
FROM applications a INNER JOIN jobs j ON a.job_id = j.job_id WHERE j.title = 'Backend PHP & MySQL Engineer' LIMIT 1;

INSERT INTO interview_hr_details (interview_id, interviewer_role, culture_fit_rating, salary_discussed, relocation_discussed)
SELECT LAST_INSERT_ID(), 'VP of People', 5, TRUE, FALSE;

INSERT INTO interviews (application_id, interview_type, round_number, scheduled_at, duration_minutes, interview_mode, outcome, feedback_notes)
SELECT a.application_id, 'TECHNICAL', 1, '2026-12-10 15:00:00', 75, 'Online', 'Scheduled', 'Upcoming B+Tree & EXPLAIN ANALYZE live session.'
FROM applications a INNER JOIN jobs j ON a.job_id = j.job_id WHERE j.title = 'Database Performance Engineer' LIMIT 1;

INSERT INTO interview_technical_details (interview_id, coding_platform, primary_topic, technical_score, system_design_included)
SELECT LAST_INSERT_ID(), 'CoderPad', 'Query Optimization & InnoDB', NULL, TRUE;

INSERT INTO interviews (application_id, interview_type, round_number, scheduled_at, duration_minutes, interview_mode, outcome, feedback_notes)
SELECT a.application_id, 'HR', 2, '2026-12-12 11:00:00', 45, 'In-Person', 'Scheduled', 'Meet HR lead in Osaka office.'
FROM applications a INNER JOIN jobs j ON a.job_id = j.job_id WHERE j.title = 'SQL & Reporting Specialist' LIMIT 1;

INSERT INTO interview_hr_details (interview_id, interviewer_role, culture_fit_rating, salary_discussed, relocation_discussed)
SELECT LAST_INSERT_ID(), 'Senior Technical Recruiter', NULL, TRUE, TRUE;

INSERT INTO interviews (application_id, interview_type, round_number, scheduled_at, duration_minutes, interview_mode, outcome, feedback_notes)
SELECT a.application_id, 'TECHNICAL', 1, '2026-12-15 13:30:00', 60, 'Online', 'Scheduled', 'Code review of PHP take-home assignment.'
FROM applications a INNER JOIN jobs j ON a.job_id = j.job_id WHERE j.title = 'Web Application Developer (PHP)' LIMIT 1;

INSERT INTO interview_technical_details (interview_id, coding_platform, primary_topic, technical_score, system_design_included)
SELECT LAST_INSERT_ID(), 'GitHub Codespaces', 'Core PHP MVC & Security', NULL, FALSE;
