-- ============================================================================
-- CareerLog: Database Integrity & Constraint Verification Test Suite
-- File: database/queries/integrity_tests.sql
-- Purpose: Empirically verify RQ1 (PK, FK, UNIQUE, CHECK, Trigger & Disjoint
--          Subtype enforcement). Run in MySQL Workbench or CLI against a fresh
--          database seeded with seed_reference_data.sql.
-- ============================================================================

USE careerlog_db;

-- Helper procedure that runs negative/positive tests inside isolated transactions
-- and outputs a structured PASS/FAIL matrix.
DROP PROCEDURE IF EXISTS sp_run_integrity_tests;

DELIMITER $$

CREATE PROCEDURE sp_run_integrity_tests()
BEGIN
    DECLARE v_company_id INT UNSIGNED;
    DECLARE v_job_id INT UNSIGNED;
    DECLARE v_app_id INT UNSIGNED;
    DECLARE v_tech_iv_id INT UNSIGNED;
    DECLARE v_hr_iv_id INT UNSIGNED;
    DECLARE v_history_cnt INT DEFAULT 0;
    DECLARE v_failed BOOLEAN DEFAULT FALSE;

    DROP TEMPORARY TABLE IF EXISTS tmp_test_results;
    CREATE TEMPORARY TABLE tmp_test_results (
        test_id VARCHAR(10),
        test_name VARCHAR(120),
        expected_behavior VARCHAR(60),
        actual_result VARCHAR(20),
        notes VARCHAR(255)
    );

    -- Setup baseline valid records
    INSERT INTO companies (name, industry, headquarters_city, country, company_size, website_url)
    VALUES ('Kyoto Systems Lab', 'Software', 'Kyoto', 'Japan', 'SME (51-250)', 'https://kyotosystems.example.com');
    SET v_company_id = LAST_INSERT_ID();

    INSERT INTO jobs (company_id, title, location, work_mode, employment_type, salary_min, salary_max, posted_date, deadline_date)
    VALUES (v_company_id, 'Backend PHP Engineer', 'Kyoto', 'Hybrid', 'Full-time', 5000000, 7000000, '2026-12-01', '2026-12-31');
    SET v_job_id = LAST_INSERT_ID();

    -- ------------------------------------------------------------------------
    -- T01: UNIQUE constraint on companies(name, headquarters_city)
    -- ------------------------------------------------------------------------
    BEGIN
        DECLARE CONTINUE HANDLER FOR SQLEXCEPTION SET v_failed = TRUE;
        SET v_failed = FALSE;
        INSERT INTO companies (name, industry, headquarters_city)
        VALUES ('Kyoto Systems Lab', 'Software', 'Kyoto');
    END;
    INSERT INTO tmp_test_results VALUES (
        'T01', 'Duplicate Company (name + city)', 'REJECT (UNIQUE)',
        IF(v_failed, 'PASS', 'FAIL'),
        'Prevents redundant company rows in the same city'
    );

    -- ------------------------------------------------------------------------
    -- T02: CHECK constraint on jobs (salary_min <= salary_max)
    -- ------------------------------------------------------------------------
    BEGIN
        DECLARE CONTINUE HANDLER FOR SQLEXCEPTION SET v_failed = TRUE;
        SET v_failed = FALSE;
        INSERT INTO jobs (company_id, title, location, salary_min, salary_max)
        VALUES (v_company_id, 'Invalid Salary Role', 'Tokyo', 9000000, 5000000);
    END;
    INSERT INTO tmp_test_results VALUES (
        'T02', 'Job salary_min > salary_max', 'REJECT (CHECK)',
        IF(v_failed, 'PASS', 'FAIL'),
        'Enforces logical salary range boundary'
    );

    -- ------------------------------------------------------------------------
    -- T03: CHECK constraint on jobs (deadline_date >= posted_date)
    -- ------------------------------------------------------------------------
    BEGIN
        DECLARE CONTINUE HANDLER FOR SQLEXCEPTION SET v_failed = TRUE;
        SET v_failed = FALSE;
        INSERT INTO jobs (company_id, title, location, posted_date, deadline_date)
        VALUES (v_company_id, 'Invalid Deadline Role', 'Osaka', '2026-12-20', '2026-12-01');
    END;
    INSERT INTO tmp_test_results VALUES (
        'T03', 'Job deadline_date < posted_date', 'REJECT (CHECK)',
        IF(v_failed, 'PASS', 'FAIL'),
        'Prevents impossible application deadlines'
    );

    -- ------------------------------------------------------------------------
    -- T04: Stored Procedure + AFTER INSERT Trigger populates status history
    -- ------------------------------------------------------------------------
    CALL sp_submit_application(v_job_id, '2026-12-05', 'LinkedIn', 'High', 'v2.1', 6200000, 'Integrity test app', v_app_id);
    SELECT COUNT(*) INTO v_history_cnt FROM application_status_history WHERE application_id = v_app_id;
    INSERT INTO tmp_test_results VALUES (
        'T04', 'Auto Status Audit on INSERT (Trigger)', 'ACCEPT + 1 History Row',
        IF(v_history_cnt = 1, 'PASS', 'FAIL'),
        CONCAT('History rows recorded: ', v_history_cnt)
    );

    -- ------------------------------------------------------------------------
    -- T05: AFTER UPDATE Trigger logs status transition
    -- ------------------------------------------------------------------------
    UPDATE applications
    SET status_id = (SELECT status_id FROM statuses WHERE status_name = 'Screening')
    WHERE application_id = v_app_id;
    SELECT COUNT(*) INTO v_history_cnt FROM application_status_history WHERE application_id = v_app_id;
    INSERT INTO tmp_test_results VALUES (
        'T05', 'Auto Status Audit on UPDATE (Trigger)', 'ACCEPT + 2 History Rows',
        IF(v_history_cnt = 2, 'PASS', 'FAIL'),
        CONCAT('History rows recorded: ', v_history_cnt)
    );

    -- ------------------------------------------------------------------------
    -- T06: FK ON DELETE RESTRICT prevents deleting company with linked jobs
    -- ------------------------------------------------------------------------
    BEGIN
        DECLARE CONTINUE HANDLER FOR SQLEXCEPTION SET v_failed = TRUE;
        SET v_failed = FALSE;
        DELETE FROM companies WHERE company_id = v_company_id;
    END;
    INSERT INTO tmp_test_results VALUES (
        'T06', 'Delete Company with Active Jobs', 'REJECT (FK RESTRICT)',
        IF(v_failed, 'PASS', 'FAIL'),
        'Protects referential integrity against accidental deletion'
    );

    -- ------------------------------------------------------------------------
    -- T07: EERM Disjoint Subtype Enforcement (HR details rejected on TECHNICAL interview)
    -- ------------------------------------------------------------------------
    CALL sp_schedule_interview(
        v_app_id, 'TECHNICAL', 1, '2026-12-10 14:00:00', 60, 'Online', 'Prep for SQL & Indexing',
        'HackerRank', 'SQL & Indexing', TRUE, NULL, FALSE, FALSE, v_tech_iv_id
    );
    BEGIN
        DECLARE CONTINUE HANDLER FOR SQLEXCEPTION SET v_failed = TRUE;
        SET v_failed = FALSE;
        INSERT INTO interview_hr_details (interview_id, interviewer_role, culture_fit_rating)
        VALUES (v_tech_iv_id, 'HR Manager', 5);
    END;
    INSERT INTO tmp_test_results VALUES (
        'T07', 'Insert HR Subtype for TECHNICAL Interview', 'REJECT (Trigger 45000)',
        IF(v_failed, 'PASS', 'FAIL'),
        'Enforces EERM disjoint specialization constraint'
    );

    -- ------------------------------------------------------------------------
    -- T08: CHECK constraint on technical_score (0..100)
    -- ------------------------------------------------------------------------
    BEGIN
        DECLARE CONTINUE HANDLER FOR SQLEXCEPTION SET v_failed = TRUE;
        SET v_failed = FALSE;
        UPDATE interview_technical_details SET technical_score = 125.00 WHERE interview_id = v_tech_iv_id;
    END;
    INSERT INTO tmp_test_results VALUES (
        'T08', 'Technical Score > 100', 'REJECT (CHECK)',
        IF(v_failed, 'PASS', 'FAIL'),
        'Enforces valid percentage score domain'
    );

    -- ------------------------------------------------------------------------
    -- T09: Valid HR Interview Scheduling via Stored Procedure
    -- ------------------------------------------------------------------------
    CALL sp_schedule_interview(
        v_app_id, 'HR', 2, '2026-12-15 10:00:00', 45, 'Online', 'HR culture discussion',
        NULL, NULL, FALSE, 'Engineering Recruiter', TRUE, TRUE, v_hr_iv_id
    );
    INSERT INTO tmp_test_results VALUES (
        'T09', 'Schedule Valid HR Subtype Interview', 'ACCEPT',
        IF(v_hr_iv_id IS NOT NULL, 'PASS', 'FAIL'),
        CONCAT('Created HR interview_id = ', v_hr_iv_id)
    );

    -- ------------------------------------------------------------------------
    -- T10: BEFORE UPDATE Trigger blocks conflicting interview_type change
    -- ------------------------------------------------------------------------
    BEGIN
        DECLARE CONTINUE HANDLER FOR SQLEXCEPTION SET v_failed = TRUE;
        SET v_failed = FALSE;
        UPDATE interviews SET interview_type = 'HR' WHERE interview_id = v_tech_iv_id;
    END;
    INSERT INTO tmp_test_results VALUES (
        'T10', 'Change TECHNICAL Interview Type While Tech Details Exist', 'REJECT (Trigger 45000)',
        IF(v_failed, 'PASS', 'FAIL'),
        'Prevents orphaned subtype records on interview_type updates'
    );

    -- ------------------------------------------------------------------------
    -- T11: ON DELETE CASCADE cleans up interviews & history when application deleted
    -- ------------------------------------------------------------------------
    DELETE FROM applications WHERE application_id = v_app_id;
    SELECT COUNT(*) INTO v_history_cnt FROM application_status_history WHERE application_id = v_app_id;
    INSERT INTO tmp_test_results VALUES (
        'T11', 'Cascade Delete Application -> History & Interviews', '0 Orphan Rows',
        IF(v_history_cnt = 0 AND NOT EXISTS(SELECT 1 FROM interviews WHERE application_id = v_app_id), 'PASS', 'FAIL'),
        'Confirms clean cascade removal of weak/dependent records'
    );

    -- Cleanup test job & company
    DELETE FROM jobs WHERE job_id = v_job_id;
    DELETE FROM companies WHERE company_id = v_company_id;

    -- Display final test matrix
    SELECT * FROM tmp_test_results ORDER BY test_id;
    DROP TEMPORARY TABLE IF EXISTS tmp_test_results;
END$$

DELIMITER ;

-- Execute the test suite
CALL sp_run_integrity_tests();
