-- Fix column mismatches in students table
-- This will rename columns to match what the API expects

USE ghschool;

-- Check if we need to rename columns
-- The schema has: student_id, enrollment_date
-- The API expects: admission_number, admission_date

-- Rename student_id to admission_number
ALTER TABLE students 
CHANGE COLUMN student_id admission_number VARCHAR(20) NOT NULL UNIQUE;

-- Rename enrollment_date to admission_date
ALTER TABLE students 
CHANGE COLUMN enrollment_date admission_date DATE NOT NULL;

-- Show table structure to confirm
DESCRIBE students;
