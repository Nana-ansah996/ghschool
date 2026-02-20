-- Insert sample assessment data for testing
USE ghschool;

-- Get subject IDs first (assuming subjects exist)
-- Insert assessments for students 1-5 across multiple subjects

-- Student 1: Kwame Asante (Class 6) - Good performer
INSERT INTO assessments (student_id, subject_id, class_id, score, max_score, assessment_type, term, academic_year, date_recorded) VALUES
(1, 1, 6, 85.00, 100.00, 'exam', '1', 2026, '2026-01-15'),
(1, 2, 6, 78.00, 100.00, 'exam', '1', 2026, '2026-01-16'),
(1, 3, 6, 92.00, 100.00, 'test', '1', 2026, '2026-01-17'),
(1, 4, 6, 88.00, 100.00, 'exam', '1', 2026, '2026-01-18'),
(1, 5, 6, 75.00, 100.00, 'test', '1', 2026, '2026-01-19');

-- Student 2: Ama Mensah (Class 5) - Excellent performer
INSERT INTO assessments (student_id, subject_id, class_id, score, max_score, assessment_type, term, academic_year, date_recorded) VALUES
(2, 1, 5, 95.00, 100.00, 'exam', '1', 2026, '2026-01-15'),
(2, 2, 5, 92.00, 100.00, 'exam', '1', 2026, '2026-01-16'),
(2, 3, 5, 98.00, 100.00, 'test', '1', 2026, '2026-01-17'),
(2, 4, 5, 90.00, 100.00, 'exam', '1', 2026, '2026-01-18'),
(2, 5, 5, 88.00, 100.00, 'test', '1', 2026, '2026-01-19');

-- Student 3: Kofi Osei (Class 7) - Average performer
INSERT INTO assessments (student_id, subject_id, class_id, score, max_score, assessment_type, term, academic_year, date_recorded) VALUES
(3, 1, 7, 65.00, 100.00, 'exam', '1', 2026, '2026-01-15'),
(3, 2, 7, 70.00, 100.00, 'exam', '1', 2026, '2026-01-16'),
(3, 3, 7, 68.00, 100.00, 'test', '1', 2026, '2026-01-17'),
(3, 4, 7, 72.00, 100.00, 'exam', '1', 2026, '2026-01-18'),
(3, 5, 7, 66.00, 100.00, 'test', '1', 2026, '2026-01-19');

-- Student 4: Abena Boateng (Class 6) - Good performer
INSERT INTO assessments (student_id, subject_id, class_id, score, max_score, assessment_type, term, academic_year, date_recorded) VALUES
(4, 1, 6, 82.00, 100.00, 'exam', '1', 2026, '2026-01-15'),
(4, 2, 6, 87.00, 100.00, 'exam', '1', 2026, '2026-01-16'),
(4, 3, 6, 79.00, 100.00, 'test', '1', 2026, '2026-01-17'),
(4, 4, 6, 85.00, 100.00, 'exam', '1', 2026, '2026-01-18'),
(4, 5, 6, 80.00, 100.00, 'test', '1', 2026, '2026-01-19');

-- Student 5: Yaw Frimpong (Class 8) - Below average
INSERT INTO assessments (student_id, subject_id, class_id, score, max_score, assessment_type, term, academic_year, date_recorded) VALUES
(5, 1, 8, 58.00, 100.00, 'exam', '1', 2026, '2026-01-15'),
(5, 2, 8, 62.00, 100.00, 'exam', '1', 2026, '2026-01-16'),
(5, 3, 8, 55.00, 100.00, 'test', '1', 2026, '2026-01-17'),
(5, 4, 8, 60.00, 100.00, 'exam', '1', 2026, '2026-01-18'),
(5, 5, 8, 52.00, 100.00, 'test', '1', 2026, '2026-01-19');

-- Add more students (6-20) with varying performance
INSERT INTO assessments (student_id, subject_id, class_id, score, max_score, assessment_type, term, academic_year, date_recorded) 
SELECT 
    s.id,
    (FLOOR(RAND() * 12) + 1) as subject_id,
    s.class_id,
    (FLOOR(RAND() * 40) + 50) as score,
    100.00,
    'test',
    '1',
    2026,
    DATE_ADD('2026-01-15', INTERVAL FLOOR(RAND() * 10) DAY)
FROM students s
WHERE s.id BETWEEN 6 AND 20 AND s.status = 'active';

SELECT 'Assessment data inserted successfully!' as status;
SELECT COUNT(*) as total_assessments FROM assessments;
