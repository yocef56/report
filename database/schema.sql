-- EduMind Reports Database Schema
-- Create database
CREATE DATABASE IF NOT EXISTS edumind_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE edumind_db;

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'teacher', 'admin') NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create reports table
CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    teacher_id INT DEFAULT NULL,
    quiz VARCHAR(255) DEFAULT NULL,
    lesson VARCHAR(255) DEFAULT NULL,
    type VARCHAR(100) NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'Pending',
    content TEXT NOT NULL,
    admin_feedback TEXT DEFAULT NULL,
    admin_rating INT DEFAULT NULL COMMENT '1-5 star rating',
    created_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_date DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_student_id (student_id),
    INDEX idx_teacher_id (teacher_id),
    INDEX idx_type (type),
    INDEX idx_created_date (created_date),
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default users (password: password123 for all)
-- Note: Run setup_database.php to generate proper password hashes
-- These are example hashes - setup_database.php will generate fresh ones
INSERT INTO users (username, email, password, role, full_name) VALUES
('admin', 'admin@edumind.com', '$2y$10$SynG1bAqWjSiRW6WF2y5ve9QKedDKYLk9xZrFH6g66pWQvhPITTBK', 'admin', 'Admin User'),
('teacher1', 'teacher1@edumind.com', '$2y$10$SynG1bAqWjSiRW6WF2y5ve9QKedDKYLk9xZrFH6g66pWQvhPITTBK', 'teacher', 'Teacher One'),
('student1', 'student1@edumind.com', '$2y$10$SynG1bAqWjSiRW6WF2y5ve9QKedDKYLk9xZrFH6g66pWQvhPITTBK', 'student', 'Student One'),
('student2', 'student2@edumind.com', '$2y$10$SynG1bAqWjSiRW6WF2y5ve9QKedDKYLk9xZrFH6g66pWQvhPITTBK', 'student', 'Student Two');

-- Insert sample data (optional)
-- Note: Using student_id instead of student name
INSERT INTO reports (student_id, quiz, lesson, type, status, content, created_date) VALUES
(3, 'Math Quiz 1', NULL, 'Performance', 'Pending', 'Review', '2025-11-11 23:04:00'),
(3, NULL, 'History Lesson 1', 'Performance', 'Pending', 'PERFORMANCE SUMMARY REPORT Generated on: 2025-11-11. This report contains detailed analysis of student performance metrics.', '2025-11-11 22:25:00'),
(4, NULL, 'Science Lesson 2', 'Performance', 'Pending', 'PERFORMANCE SUMMARY REPORT Generated on: 2025-11-11. This report contains detailed analysis of student performance metrics.', '2025-11-11 22:20:00');

