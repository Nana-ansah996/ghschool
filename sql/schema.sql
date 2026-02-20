-- School Management System Database Schema
-- Ghana Basic School

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS ghschool CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ghschool;

-- Users (for authentication)
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'teacher', 'accountant') NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Academic Years
CREATE TABLE IF NOT EXISTS academic_years (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(20) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_current BOOLEAN DEFAULT FALSE
) ENGINE=InnoDB;

-- Terms
CREATE TABLE IF NOT EXISTS terms (
    id INT PRIMARY KEY AUTO_INCREMENT,
    academic_year_id INT NOT NULL,
    name VARCHAR(20) NOT NULL,
    start_date DATE,
    end_date DATE,
    is_current BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Classes
CREATE TABLE IF NOT EXISTS classes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    capacity INT DEFAULT 40,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Subjects
CREATE TABLE IF NOT EXISTS subjects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20),
    description TEXT
) ENGINE=InnoDB;

-- Class-Subject mapping
CREATE TABLE IF NOT EXISTS class_subjects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    UNIQUE KEY unique_class_subject (class_id, subject_id)
) ENGINE=InnoDB;

-- Students
CREATE TABLE IF NOT EXISTS students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admission_number VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(150) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    other_names VARCHAR(50),
    dob DATE NOT NULL,
    gender ENUM('male', 'female') NOT NULL,
    address TEXT,
    class_id INT,
    admission_date DATE NOT NULL,
    expected_fees DECIMAL(10, 2) DEFAULT 0,
    status ENUM('active', 'graduated', 'withdrawn') DEFAULT 'active',
    photo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
    INDEX idx_class (class_id),
    INDEX idx_status (status),
    INDEX idx_admission_number (admission_number)
) ENGINE=InnoDB;

-- Guardians
CREATE TABLE IF NOT EXISTS guardians (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    relationship VARCHAR(50) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    alt_phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    occupation VARCHAR(100),
    is_primary BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Teachers
CREATE TABLE IF NOT EXISTS teachers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    staff_id VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    qualification VARCHAR(100),
    hire_date DATE,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Teacher-Class-Subject assignments (unified table)
CREATE TABLE IF NOT EXISTS teacher_class_subject (
    id INT PRIMARY KEY AUTO_INCREMENT,
    teacher_id INT NOT NULL,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    academic_year INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    UNIQUE KEY unique_teacher_class_subject (teacher_id, class_id, subject_id, academic_year),
    INDEX idx_teacher (teacher_id),
    INDEX idx_class (class_id)
) ENGINE=InnoDB;

-- Attendance
CREATE TABLE IF NOT EXISTS attendance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('present', 'absent', 'late', 'excused') NOT NULL,
    remarks TEXT,
    recorded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_attendance (student_id, date),
    INDEX idx_date (date),
    INDEX idx_class_date (class_id, date)
) ENGINE=InnoDB;

-- Fee Categories
CREATE TABLE IF NOT EXISTS fee_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    amount DECIMAL(10,2) NOT NULL,
    academic_year_id INT,
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Fee Payments (simplified structure)
CREATE TABLE IF NOT EXISTS fee_payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    fee_type ENUM('tuition', 'pta', 'feeding', 'other') NOT NULL,
    payment_date DATE NOT NULL,
    payment_method ENUM('cash', 'mobile_money', 'bank_transfer', 'cheque') DEFAULT 'cash',
    reference_number VARCHAR(50),
    recorded_by INT,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_student (student_id),
    INDEX idx_payment_date (payment_date),
    INDEX idx_fee_type (fee_type)
) ENGINE=InnoDB;

-- Assessments (simplified structure)
CREATE TABLE IF NOT EXISTS assessments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    class_id INT,
    assessment_type ENUM('class_work', 'homework', 'test', 'exam', 'project') NOT NULL,
    score DECIMAL(5,2) NOT NULL,
    max_score DECIMAL(5,2) NOT NULL DEFAULT 100,
    term VARCHAR(10),
    academic_year INT,
    date_recorded DATE NOT NULL,
    created_by INT,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_student (student_id),
    INDEX idx_subject (subject_id),
    INDEX idx_academic_year (academic_year),
    INDEX idx_date (date_recorded)
) ENGINE=InnoDB;

-- Promotions tracking
CREATE TABLE IF NOT EXISTS promotions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    from_class_id INT,
    to_class_id INT,
    academic_year INT NOT NULL,
    status ENUM('promoted', 'retained', 'graduated') NOT NULL,
    remarks TEXT,
    promotion_date DATE NOT NULL,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (from_class_id) REFERENCES classes(id) ON DELETE SET NULL,
    FOREIGN KEY (to_class_id) REFERENCES classes(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_student (student_id),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB;

-- Activity Logs (updated table name)
CREATE TABLE IF NOT EXISTS activity_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_created (created_at),
    INDEX idx_action (action)
) ENGINE=InnoDB;

-- Insert default admin user (password: Admin@123)
-- Default admin password: Admin@123
INSERT INTO users (username, email, password, role, full_name) VALUES
('admin', 'admin@school.gh', '$2y$10$whuo4XjO/Hyl1pObTHq18eT.T72dcEyS4/cmjWQmjdAqPHVMe50se', 'admin', 'System Administrator');

-- Insert default academic year
INSERT INTO academic_years (name, start_date, end_date, is_current) VALUES
('2025/2026', '2025-09-01', '2026-07-31', TRUE);

-- Insert default terms
INSERT INTO terms (academic_year_id, name, start_date, end_date, is_current) VALUES
(1, 'Term 1', '2025-09-01', '2025-12-20', FALSE),
(1, 'Term 2', '2026-01-06', '2026-04-10', TRUE),
(1, 'Term 3', '2026-04-27', '2026-07-31', FALSE);

-- Insert default classes (Ghana basic school structure)
INSERT INTO classes (name, description, capacity) VALUES
('Creche', 'Pre-school class for ages 2-3', 25),
('Nursery 1', 'Nursery class 1 for ages 3-4', 30),
('Nursery 2', 'Nursery class 2 for ages 4-5', 30),
('KG 1', 'Kindergarten 1', 35),
('KG 2', 'Kindergarten 2', 35),
('Basic 1', 'Primary class 1', 40),
('Basic 2', 'Primary class 2', 40),
('Basic 3', 'Primary class 3', 40),
('Basic 4', 'Primary class 4', 40),
('Basic 5', 'Primary class 5', 40),
('Basic 6', 'Primary class 6', 40),
('JHS 1', 'Junior High School year 1', 45),
('JHS 2', 'Junior High School year 2', 45),
('JHS 3', 'Junior High School year 3', 45);

-- Insert default subjects
INSERT INTO subjects (name, code, description) VALUES
('English Language', 'ENG', 'English reading, writing, and comprehension'),
('Mathematics', 'MATH', 'Basic to advanced mathematics'),
('Science', 'SCI', 'General science and nature studies'),
('Social Studies', 'SOC', 'History, civics, and social education'),
('Religious and Moral Education', 'RME', 'Religious studies and moral values'),
('Creative Arts', 'ART', 'Art, music, and creative expression'),
('Ghanaian Language', 'GHL', 'Local language studies'),
('French', 'FRN', 'French language studies'),
('ICT', 'ICT', 'Information and Communication Technology'),
('Physical Education', 'PE', 'Physical fitness and sports');

-- Insert default fee categories
INSERT INTO fee_categories (name, description, amount, academic_year_id) VALUES
('Tuition', 'School tuition fees per term', 500.00, 1),
('PTA Dues', 'Parent Teacher Association contribution', 50.00, 1),
('Feeding', 'School feeding program', 200.00, 1),
('Examination', 'Examination fees', 30.00, 1),
('Sports & Culture', 'Sports and cultural activities', 25.00, 1);
