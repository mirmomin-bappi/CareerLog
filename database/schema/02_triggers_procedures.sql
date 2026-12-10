-- ============================================================================
-- CareerLog: Triggers & Stored Procedures (MySQL 8.4)
-- File: database/schema/02_triggers_procedures.sql
-- Description:
--   1. Automated temporal status-history audit triggers
--   2. EERM disjoint subtype specialization enforcement triggers
--   3. Transactional stored procedures for atomic workflows
-- ============================================================================

USE careerlog_db;

DROP TRIGGER IF EXISTS trg_applications_after_insert;
DROP TRIGGER IF EXISTS trg_applications_after_update;
DROP TRIGGER IF EXISTS trg_tech_details_before_insert;
DROP TRIGGER IF EXISTS trg_hr_details_before_insert;
DROP TRIGGER IF EXISTS trg_interviews_before_update;
DROP PROCEDURE IF EXISTS sp_submit_application;
DROP PROCEDURE IF EXISTS sp_schedule_interview;

DELIMITER $$

-- ----------------------------------------------------------------------------
-- Trigger 1: Automatically log initial status when a new application is created
-- (Set @skip_status_audit_trigger = 1 only during controlled synthetic seeding)
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_applications_after_insert
AFTER INSERT ON applications
FOR EACH ROW
BEGIN
    IF COALESCE(@skip_status_audit_trigger, 0) = 0 THEN
        INSERT INTO application_status_history (
            application_id,
            old_status_id,
            new_status_id,
            changed_at,
            change_note
        )
        VALUES (
            NEW.application_id,
            NULL,
            NEW.status_id,
            NOW(),
            'Initial application submitted'
        );
    END IF;
END$$

-- ----------------------------------------------------------------------------
-- Trigger 2: Automatically log status transitions on applications.status_id update
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_applications_after_update
AFTER UPDATE ON applications
FOR EACH ROW
BEGIN
    IF COALESCE(@skip_status_audit_trigger, 0) = 0 AND OLD.status_id <> NEW.status_id THEN
        INSERT INTO application_status_history (
            application_id,
            old_status_id,
            new_status_id,
            changed_at,
            change_note
        )
        VALUES (
            NEW.application_id,
            OLD.status_id,
            NEW.status_id,
            NOW(),
            COALESCE(@status_change_note, 'Application status updated')
        );
    END IF;
END$$

-- ----------------------------------------------------------------------------
-- Trigger 3: Enforce EERM Disjoint Specialization for Technical Interviews
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_tech_details_before_insert
BEFORE INSERT ON interview_technical_details
FOR EACH ROW
BEGIN
    DECLARE v_type VARCHAR(20);
    DECLARE v_hr_exists INT DEFAULT 0;

    SELECT interview_type INTO v_type
    FROM interviews
    WHERE interview_id = NEW.interview_id;

    IF v_type IS NULL OR v_type <> 'TECHNICAL' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Disjoint subtype violation: interview_technical_details requires interviews.interview_type = TECHNICAL.';
    END IF;

    SELECT COUNT(*) INTO v_hr_exists
    FROM interview_hr_details
    WHERE interview_id = NEW.interview_id;

    IF v_hr_exists > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Disjoint subtype violation: interview already exists in interview_hr_details.';
    END IF;
END$$

-- ----------------------------------------------------------------------------
-- Trigger 4: Enforce EERM Disjoint Specialization for HR Interviews
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_hr_details_before_insert
BEFORE INSERT ON interview_hr_details
FOR EACH ROW
BEGIN
    DECLARE v_type VARCHAR(20);
    DECLARE v_tech_exists INT DEFAULT 0;

    SELECT interview_type INTO v_type
    FROM interviews
    WHERE interview_id = NEW.interview_id;

    IF v_type IS NULL OR v_type <> 'HR' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Disjoint subtype violation: interview_hr_details requires interviews.interview_type = HR.';
    END IF;

    SELECT COUNT(*) INTO v_tech_exists
    FROM interview_technical_details
    WHERE interview_id = NEW.interview_id;

    IF v_tech_exists > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Disjoint subtype violation: interview already exists in interview_technical_details.';
    END IF;
END$$

-- ----------------------------------------------------------------------------
-- Trigger 5: Prevent changing interviews.interview_type when conflicting subtype rows exist
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_interviews_before_update
BEFORE UPDATE ON interviews
FOR EACH ROW
BEGIN
    DECLARE v_tech_exists INT DEFAULT 0;
    DECLARE v_hr_exists INT DEFAULT 0;

    IF OLD.interview_type <> NEW.interview_type THEN
        SELECT COUNT(*) INTO v_tech_exists
        FROM interview_technical_details
        WHERE interview_id = OLD.interview_id;

        SELECT COUNT(*) INTO v_hr_exists
        FROM interview_hr_details
        WHERE interview_id = OLD.interview_id;

        IF NEW.interview_type <> 'TECHNICAL' AND v_tech_exists > 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Disjoint subtype violation: cannot change interview_type from TECHNICAL while interview_technical_details exists.';
        END IF;

        IF NEW.interview_type <> 'HR' AND v_hr_exists > 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Disjoint subtype violation: cannot change interview_type from HR while interview_hr_details exists.';
        END IF;
    END IF;
END$$

-- ----------------------------------------------------------------------------
-- Stored Procedure 1: Atomically submit a new application
-- ----------------------------------------------------------------------------
CREATE PROCEDURE sp_submit_application(
    IN p_job_id INT UNSIGNED,
    IN p_applied_date DATE,
    IN p_source VARCHAR(30),
    IN p_priority VARCHAR(10),
    IN p_resume_version VARCHAR(60),
    IN p_expected_salary INT UNSIGNED,
    IN p_notes TEXT,
    OUT p_new_application_id INT UNSIGNED
)
BEGIN
    DECLARE v_applied_status_id TINYINT UNSIGNED;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT status_id INTO v_applied_status_id
    FROM statuses
    WHERE status_name = 'Applied'
    LIMIT 1;

    IF v_applied_status_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Reference status "Applied" is missing from statuses table.';
    END IF;

    INSERT INTO applications (
        job_id,
        status_id,
        applied_date,
        application_source,
        priority,
        resume_version,
        expected_salary,
        notes
    )
    VALUES (
        p_job_id,
        v_applied_status_id,
        p_applied_date,
        p_source,
        p_priority,
        p_resume_version,
        p_expected_salary,
        p_notes
    );

    SET p_new_application_id = LAST_INSERT_ID();

    COMMIT;
END$$

-- ----------------------------------------------------------------------------
-- Stored Procedure 2: Atomically schedule an interview + matching subtype row
-- ----------------------------------------------------------------------------
CREATE PROCEDURE sp_schedule_interview(
    IN p_application_id INT UNSIGNED,
    IN p_interview_type ENUM('TECHNICAL', 'HR', 'FINAL'),
    IN p_round_number TINYINT UNSIGNED,
    IN p_scheduled_at DATETIME,
    IN p_duration_minutes SMALLINT UNSIGNED,
    IN p_interview_mode ENUM('Online', 'In-Person', 'Phone'),
    IN p_feedback_notes TEXT,
    IN p_coding_platform VARCHAR(80),
    IN p_primary_topic VARCHAR(120),
    IN p_system_design_included BOOLEAN,
    IN p_interviewer_role VARCHAR(100),
    IN p_salary_discussed BOOLEAN,
    IN p_relocation_discussed BOOLEAN,
    OUT p_new_interview_id INT UNSIGNED
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    INSERT INTO interviews (
        application_id,
        interview_type,
        round_number,
        scheduled_at,
        duration_minutes,
        interview_mode,
        outcome,
        feedback_notes
    )
    VALUES (
        p_application_id,
        p_interview_type,
        p_round_number,
        p_scheduled_at,
        p_duration_minutes,
        p_interview_mode,
        'Scheduled',
        p_feedback_notes
    );

    SET p_new_interview_id = LAST_INSERT_ID();

    IF p_interview_type = 'TECHNICAL' THEN
        INSERT INTO interview_technical_details (
            interview_id,
            coding_platform,
            primary_topic,
            system_design_included
        )
        VALUES (
            p_new_interview_id,
            p_coding_platform,
            COALESCE(p_primary_topic, 'Algorithms & Databases'),
            COALESCE(p_system_design_included, FALSE)
        );
    ELSEIF p_interview_type = 'HR' THEN
        INSERT INTO interview_hr_details (
            interview_id,
            interviewer_role,
            salary_discussed,
            relocation_discussed
        )
        VALUES (
            p_new_interview_id,
            COALESCE(p_interviewer_role, 'HR Recruiter'),
            COALESCE(p_salary_discussed, FALSE),
            COALESCE(p_relocation_discussed, FALSE)
        );
    END IF;

    COMMIT;
END$$

DELIMITER ;
