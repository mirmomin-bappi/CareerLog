-- ============================================================================
-- CareerLog: Drop Condition B Tuned Indexes (Restore Condition A Baseline)
-- File: database/schema/04_drop_indexes.sql
-- Description: Idempotently removes all non-structural benchmark indexes
--              so Condition A (Baseline) vs. Condition B (Tuned) experiments
--              can be toggled cleanly without errors.
-- ============================================================================

USE careerlog_db;

DROP PROCEDURE IF EXISTS sp_drop_index_if_exists;

DELIMITER $$

CREATE PROCEDURE sp_drop_index_if_exists(
    IN p_table_name VARCHAR(64),
    IN p_index_name VARCHAR(64)
)
BEGIN
    DECLARE v_exists INT DEFAULT 0;

    SELECT COUNT(*) INTO v_exists
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = p_table_name
      AND INDEX_NAME = p_index_name;

    IF v_exists > 0 THEN
        SET @drop_sql = CONCAT('DROP INDEX `', p_index_name, '` ON `', p_table_name, '`');
        PREPARE stmt FROM @drop_sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$

DELIMITER ;

CALL sp_drop_index_if_exists('applications', 'idx_applications_applied_date');
CALL sp_drop_index_if_exists('applications', 'idx_applications_status_date_job');
CALL sp_drop_index_if_exists('interviews', 'idx_interviews_outcome_scheduled');
CALL sp_drop_index_if_exists('application_status_history', 'idx_history_app_status_changed');
CALL sp_drop_index_if_exists('application_status_history', 'idx_history_new_status_changed');
CALL sp_drop_index_if_exists('companies', 'idx_companies_industry');
CALL sp_drop_index_if_exists('jobs', 'idx_jobs_employment_mode');
CALL sp_drop_index_if_exists('jobs', 'ft_jobs_title_description');

DROP PROCEDURE IF EXISTS sp_drop_index_if_exists;

ANALYZE TABLE companies, jobs, skills, job_skills, statuses,
              applications, application_status_history,
              interviews, interview_technical_details, interview_hr_details;
