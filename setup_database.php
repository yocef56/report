<?php
/**
 * Database Setup Script (PDO)
 * Run this file once to create the database and tables
 * Usage: php setup_database.php
 */

require_once __DIR__ . '/config/database.php';

echo "=== EduMind Database Setup (PDO) ===\n\n";

try {
    // Connect without selecting database first
    $dsn = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    echo "✓ Connected to MySQL server\n";
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database '" . DB_NAME . "' created or already exists\n";
    
    // Select database
    $pdo->exec("USE " . DB_NAME);
    echo "✓ Selected database '" . DB_NAME . "'\n";
    
    // Create users table
    $sql = "CREATE TABLE IF NOT EXISTS users (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    echo "✓ Table 'users' created or already exists\n";
    
    // Create reports table
    $sql = "CREATE TABLE IF NOT EXISTS reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        quiz VARCHAR(255) DEFAULT NULL,
        lesson VARCHAR(255) DEFAULT NULL,
        type VARCHAR(100) NOT NULL,
        status VARCHAR(50) NOT NULL DEFAULT 'Pending',
        content TEXT NOT NULL,
        admin_feedback TEXT DEFAULT NULL,
        created_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_date DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_status (status),
        INDEX idx_student_id (student_id),
        INDEX idx_type (type),
        INDEX idx_created_date (created_date),
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    echo "✓ Table 'reports' created or already exists\n";
    
    // Check if users table is empty and insert default users
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $row = $stmt->fetch();
    
    if ($row['count'] == 0) {
        echo "\nInserting default users...\n";
        // Generate password hash for 'password123'
        $passwordHash = password_hash('password123', PASSWORD_DEFAULT);
        
        $users = [
            ['admin', 'admin@edumind.com', $passwordHash, 'admin', 'Admin User'],
            ['teacher1', 'teacher1@edumind.com', $passwordHash, 'teacher', 'Teacher One'],
            ['student1', 'student1@edumind.com', $passwordHash, 'student', 'Student One'],
            ['student2', 'student2@edumind.com', $passwordHash, 'student', 'Student Two']
        ];
        
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, full_name) VALUES (?, ?, ?, ?, ?)");
        
        foreach ($users as $user) {
            $stmt->execute($user);
        }
        
        echo "✓ Default users inserted\n";
        echo "  - Admin: username='admin', password='password123'\n";
        echo "  - Teacher: username='teacher1', password='password123'\n";
        echo "  - Student 1: username='student1', password='password123'\n";
        echo "  - Student 2: username='student2', password='password123'\n";
    } else {
        echo "✓ Users table already contains data (" . $row['count'] . " records)\n";
    }
    
    // Check if reports table is empty and insert sample data
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM reports");
    $row = $stmt->fetch();
    
    if ($row['count'] == 0) {
        echo "\nInserting sample reports...\n";
        
        // Get student IDs
        $stmt = $pdo->query("SELECT id FROM users WHERE role = 'student' ORDER BY id LIMIT 2");
        $students = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (count($students) >= 2) {
            $sampleData = [
                [$students[0], 'Math Quiz 1', NULL, 'Performance', 'Pending', 'Review'],
                [$students[0], NULL, 'History Lesson 1', 'Performance', 'Pending', 'PERFORMANCE SUMMARY REPORT Generated on: 2025-11-11. This report contains detailed analysis of student performance metrics.'],
                [$students[1], NULL, 'Science Lesson 2', 'Performance', 'Pending', 'PERFORMANCE SUMMARY REPORT Generated on: 2025-11-11. This report contains detailed analysis of student performance metrics.']
            ];
            
            $stmt = $pdo->prepare("INSERT INTO reports (student_id, quiz, lesson, type, status, content, created_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            foreach ($sampleData as $data) {
                $createdDate = date('Y-m-d H:i:s', strtotime('-' . rand(1, 10) . ' hours'));
                $stmt->execute([$data[0], $data[1], $data[2], $data[3], $data[4], $data[5], $createdDate]);
            }
            
            echo "✓ Sample reports inserted\n";
        }
    } else {
        echo "✓ Reports table already contains data (" . $row['count'] . " records)\n";
    }
    
    echo "\n=== Setup Complete! ===\n";
    echo "You can now access the application:\n";
    echo "  - Front Office Login: http://localhost:8000/login.php\n";
    echo "  - Back Office Login: http://localhost:8000/admin_login.php\n";
    echo "\nDefault credentials (password: password123):\n";
    echo "  - Admin: admin\n";
    echo "  - Teacher: teacher1\n";
    echo "  - Student: student1 or student2\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "\nPlease check your database configuration in config/database.php\n";
}
