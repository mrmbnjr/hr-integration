-- RAM-YUM WMS: Reliever attendance synchronization
-- Run once in the active RAM-YUM-WMS database.
-- Employee IDs are values such as EMP007, so replacement columns must be VARCHAR.

ALTER TABLE schedule_replacements
    MODIFY original_employee_id VARCHAR(30) NOT NULL,
    MODIFY reliever_employee_id VARCHAR(30) NOT NULL;

-- attendance should contain only one row per employee per attendance date.
-- Check for duplicates before running this index statement:
-- SELECT employee_id, attendance_date, COUNT(*) AS row_count
-- FROM attendance
-- GROUP BY employee_id, attendance_date
-- HAVING COUNT(*) > 1;
-- If the query returns no rows and the unique index is missing, run:
-- ALTER TABLE attendance
--     ADD UNIQUE KEY unique_employee_attendance (employee_id, attendance_date);
