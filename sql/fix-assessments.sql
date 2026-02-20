-- Fix assessments table to match API expectations
USE ghschool;

-- Add required columns
ALTER TABLE assessments 
ADD COLUMN IF NOT EXISTS score DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER class_id;

ALTER TABLE assessments 
ADD COLUMN IF NOT EXISTS max_score DECIMAL(5,2) NOT NULL DEFAULT 100 AFTER score;

ALTER TABLE assessments 
ADD COLUMN IF NOT EXISTS assessment_type ENUM('class_work', 'homework', 'test', 'exam', 'project') NOT NULL DEFAULT 'test' AFTER max_score;

ALTER TABLE assessments 
ADD COLUMN IF NOT EXISTS term VARCHAR(10) AFTER assessment_type;

ALTER TABLE assessments 
ADD COLUMN IF NOT EXISTS academic_year INT AFTER term;

ALTER TABLE assessments 
ADD COLUMN IF NOT EXISTS date_recorded DATE NOT NULL DEFAULT (CURRENT_DATE) AFTER academic_year;

ALTER TABLE assessments 
ADD COLUMN IF NOT EXISTS created_by INT AFTER date_recorded;

-- Add foreign key if it doesn't exist
-- ALTER TABLE assessments ADD CONSTRAINT fk_assessments_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL;

SELECT 'Migration completed!' as status;
DESCRIBE assessments;
