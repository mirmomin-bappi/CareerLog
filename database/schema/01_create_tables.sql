-- ============================================================================
-- CareerLog: Database Schema Definition (MySQL 8.4 / InnoDB)
-- File: database/schema/01_create_tables.sql
-- Description: Normalized 3NF/BCNF schema implementing EERM constructs
--              (M:N associative entity, temporal audit entity, disjoint subtypes).
--              Baseline configuration contains ONLY structural PK, UNIQUE, and FK indexes.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS careerlog_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE careerlog_db;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS interview_hr_details;
DROP TABLE IF EXISTS interview_technical_details;
DROP TABLE IF EXISTS interviews;
DROP TABLE IF EXISTS application_status_history;
DROP TABLE IF EXISTS applications;
DROP TABLE IF EXISTS job_skills;
DROP TABLE IF EXISTS skills;
DROP TABLE IF EXISTS jobs;
DROP TABLE IF EXISTS statuses;
DROP TABLE IF EXISTS companies;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. companies (Strong Entity)
-- ----------------------------------------------------------------------------
CREATE TABLE companies (
    company_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name               VARCHAR(150) NOT NULL,
    industry           VARCHAR(100) NOT NULL,
    headquarters_city  VARCHAR(100) NOT NULL,
    country            VARCHAR(100) NOT NULL DEFAULT 'Japan',
    company_size       ENUM('Startup (1-50)', 'SME (51-250)', 'Mid-Market (251-1000)', 'Enterprise (1000+)')
                       NOT NULL DEFAULT 'SME (51-250)',
    website_url        VARCHAR(255) NULL,
    notes              TEXT NULL,
    created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_companies_name_city UNIQUE (name, headquarters_city),
    CONSTRAINT chk_companies_website CHECK (website_url IS NULL OR website_url REGEXP '^https?://')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. statuses (Lookup Entity)
-- ----------------------------------------------------------------------------
CREATE TABLE statuses (
    status_id    TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    status_name  VARCHAR(50) NOT NULL,
    stage_order  TINYINT UNSIGNED NOT NULL,
    is_terminal  BOOLEAN NOT NULL DEFAULT FALSE,
    badge_color  VARCHAR(20) NOT NULL DEFAULT 'secondary',
    CONSTRAINT uq_statuses_name UNIQUE (status_name),
    CONSTRAINT uq_statuses_order UNIQUE (stage_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. jobs (Strong Entity)
-- ----------------------------------------------------------------------------
CREATE TABLE jobs (
    job_id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_id       INT UNSIGNED NOT NULL,
    title            VARCHAR(150) NOT NULL,
    location         VARCHAR(120) NOT NULL,
    work_mode        ENUM('On-site', 'Hybrid', 'Remote') NOT NULL DEFAULT 'Hybrid',
    employment_type  ENUM('Full-time', 'Part-time', 'Contract', 'Internship') NOT NULL DEFAULT 'Full-time',
    salary_min       INT UNSIGNED NULL,
    salary_max       INT UNSIGNED NULL,
    currency         CHAR(3) NOT NULL DEFAULT 'JPY',
    posted_date      DATE NULL,
    deadline_date    DATE NULL,
    posting_url      VARCHAR(255) NULL,
    description      TEXT NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_jobs_company FOREIGN KEY (company_id)
        REFERENCES companies(company_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT chk_jobs_salary CHECK (salary_min IS NULL OR salary_max IS NULL OR salary_min <= salary_max),
    CONSTRAINT chk_jobs_dates CHECK (posted_date IS NULL OR deadline_date IS NULL OR deadline_date >= posted_date),
    CONSTRAINT chk_jobs_url CHECK (posting_url IS NULL OR posting_url REGEXP '^https?://')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. skills (Strong Entity)
-- ----------------------------------------------------------------------------
CREATE TABLE skills (
    skill_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    skill_name  VARCHAR(80) NOT NULL,
    category    ENUM('Language', 'Framework', 'Database', 'Cloud/DevOps', 'Soft Skill', 'Other')
                NOT NULL DEFAULT 'Other',
    CONSTRAINT uq_skills_name UNIQUE (skill_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. job_skills (M:N Associative Entity resolving jobs <-> skills)
-- ----------------------------------------------------------------------------
CREATE TABLE job_skills (
    job_id             INT UNSIGNED NOT NULL,
    skill_id           INT UNSIGNED NOT NULL,
    requirement_level  ENUM('Required', 'Preferred') NOT NULL DEFAULT 'Required',
    PRIMARY KEY (job_id, skill_id),
    CONSTRAINT fk_job_skills_job FOREIGN KEY (job_id)
        REFERENCES jobs(job_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_job_skills_skill FOREIGN KEY (skill_id)
        REFERENCES skills(skill_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. applications (Strong Entity)
-- ----------------------------------------------------------------------------
CREATE TABLE applications (
    application_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id              INT UNSIGNED NOT NULL,
    status_id           TINYINT UNSIGNED NOT NULL,
    applied_date        DATE NOT NULL,
    application_source  ENUM('Company Portal', 'LinkedIn', 'Indeed', 'Referral', 'University Career Center', 'Recruiter', 'Other')
                        NOT NULL DEFAULT 'Company Portal',
    priority            ENUM('Low', 'Medium', 'High') NOT NULL DEFAULT 'Medium',
    resume_version      VARCHAR(60) NULL,
    expected_salary     INT UNSIGNED NULL,
    notes               TEXT NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_applications_job_date UNIQUE (job_id, applied_date),
    CONSTRAINT fk_applications_job FOREIGN KEY (job_id)
        REFERENCES jobs(job_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_applications_status FOREIGN KEY (status_id)
        REFERENCES statuses(status_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. application_status_history (Weak / Temporal Audit Entity)
-- ----------------------------------------------------------------------------
CREATE TABLE application_status_history (
    history_id      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id  INT UNSIGNED NOT NULL,
    old_status_id   TINYINT UNSIGNED NULL,
    new_status_id   TINYINT UNSIGNED NOT NULL,
    changed_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    change_note     VARCHAR(255) NULL,
    CONSTRAINT fk_history_application FOREIGN KEY (application_id)
        REFERENCES applications(application_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_history_old_status FOREIGN KEY (old_status_id)
        REFERENCES statuses(status_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_history_new_status FOREIGN KEY (new_status_id)
        REFERENCES statuses(status_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. interviews (EERM Supertype Entity)
-- ----------------------------------------------------------------------------
CREATE TABLE interviews (
    interview_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id    INT UNSIGNED NOT NULL,
    interview_type    ENUM('TECHNICAL', 'HR', 'FINAL') NOT NULL,
    round_number      TINYINT UNSIGNED NOT NULL DEFAULT 1,
    scheduled_at      DATETIME NOT NULL,
    duration_minutes  SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    interview_mode    ENUM('Online', 'In-Person', 'Phone') NOT NULL DEFAULT 'Online',
    outcome           ENUM('Scheduled', 'Passed', 'Failed', 'Cancelled', 'No-Show')
                      NOT NULL DEFAULT 'Scheduled',
    feedback_notes    TEXT NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_interviews_application FOREIGN KEY (application_id)
        REFERENCES applications(application_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT chk_interviews_round CHECK (round_number >= 1),
    CONSTRAINT chk_interviews_duration CHECK (duration_minutes BETWEEN 10 AND 480)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. interview_technical_details (EERM Disjoint Subtype of interviews)
-- ----------------------------------------------------------------------------
CREATE TABLE interview_technical_details (
    interview_id            INT UNSIGNED PRIMARY KEY,
    coding_platform         VARCHAR(80) NULL,
    primary_topic           VARCHAR(120) NOT NULL,
    technical_score         DECIMAL(5,2) NULL,
    system_design_included  BOOLEAN NOT NULL DEFAULT FALSE,
    CONSTRAINT fk_tech_details_interview FOREIGN KEY (interview_id)
        REFERENCES interviews(interview_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT chk_tech_details_score CHECK (technical_score IS NULL OR (technical_score >= 0 AND technical_score <= 100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. interview_hr_details (EERM Disjoint Subtype of interviews)
-- ----------------------------------------------------------------------------
CREATE TABLE interview_hr_details (
    interview_id          INT UNSIGNED PRIMARY KEY,
    interviewer_role      VARCHAR(100) NOT NULL,
    culture_fit_rating    TINYINT UNSIGNED NULL,
    salary_discussed      BOOLEAN NOT NULL DEFAULT FALSE,
    relocation_discussed  BOOLEAN NOT NULL DEFAULT FALSE,
    CONSTRAINT fk_hr_details_interview FOREIGN KEY (interview_id)
        REFERENCES interviews(interview_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT chk_hr_details_rating CHECK (culture_fit_rating IS NULL OR (culture_fit_rating BETWEEN 1 AND 5))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
