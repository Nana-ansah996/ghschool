-- Migration: Fix fee_payments table to match API expectations
-- The API expects: amount, fee_type (enum)
-- The database has: amount_paid, fee_category_id (FK)

USE ghschool;

-- Step 1: Add new columns with correct names
ALTER TABLE fee_payments 
ADD COLUMN amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER student_id,
ADD COLUMN fee_type ENUM('tuition', 'pta', 'feeding', 'other') NOT NULL DEFAULT 'tuition' AFTER amount;

-- Step 2: Copy data from old columns to new columns
UPDATE fee_payments SET amount = amount_paid;

-- Step 3: Get fee_type from fee_categories (if there's data)
-- UPDATE fee_payments fp
-- JOIN fee_categories fc ON fp.fee_category_id = fc.id
-- SET fp.fee_type = CASE 
--     WHEN fc.name LIKE '%tuition%' THEN 'tuition'
--     WHEN fc.name LIKE '%pta%' THEN 'pta'
--     WHEN fc.name LIKE '%feeding%' THEN 'feeding'
--     ELSE 'other'
-- END;

-- Step 4: Add reference_number if it doesn't exist (API expects it)
-- Check if it exists first
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'ghschool' 
    AND TABLE_NAME = 'fee_payments' 
    AND COLUMN_NAME = 'reference_number');

SET @query = IF(@col_exists = 0, 
    'ALTER TABLE fee_payments ADD COLUMN reference_number VARCHAR(50) AFTER payment_method', 
    'SELECT "reference_number already exists"');
PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Step 5: Drop receipt_number if it exists (we're using reference_number)
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'ghschool' 
    AND TABLE_NAME = 'fee_payments' 
    AND COLUMN_NAME = 'receipt_number');

SET @query = IF(@col_exists > 0, 
    'ALTER TABLE fee_payments DROP COLUMN receipt_number', 
    'SELECT "receipt_number does not exist"');
PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Show final structure
DESCRIBE fee_payments;

SELECT 'Migration completed successfully!' as status;
