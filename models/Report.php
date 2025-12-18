<?php
/**
 * Report Model
 */
require_once __DIR__ . '/../config/database.php';

class Report {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDBConnection();
    }
    
    /**
     * Get all reports with advanced filtering
     * @param string|null $status Filter by status
     * @param string|null $category Filter by category: 'teacher-to-student' or 'student-to-teacher'
     * @param string|null $studentName Filter by student name
     * @param string|null $teacherName Filter by teacher name
     * @param string|null $dateFrom Filter by date from
     * @param string|null $dateTo Filter by date to
     */
    public function getAll($status = null, $category = null, $studentName = null, $teacherName = null, $dateFrom = null, $dateTo = null) {
        try {
            $conditions = [];
            $params = [];
            
            // Filter by status
            if ($status && $status !== 'All Reports' && $status !== 'All Status') {
                $conditions[] = "r.status = ?";
                $params[] = $status;
            }
            
            // Filter by category
            if ($category && $category !== 'all') {
                if ($category === 'teacher-to-student') {
                    // Teacher to Student: Performance, Behavioral, Attendance, Progress
                    $conditions[] = "r.type IN ('Performance', 'Behavioral', 'Attendance', 'Progress')";
                } elseif ($category === 'student-to-teacher') {
                    // Student to Teacher: Test Feedback
                    $conditions[] = "r.type = 'Test Feedback'";
                }
            }
            
            // Filter by student name
            if ($studentName) {
                $conditions[] = "(u.full_name LIKE ? OR u.username LIKE ?)";
                $params[] = "%$studentName%";
                $params[] = "%$studentName%";
            }
            
            // Filter by teacher name
            if ($teacherName) {
                $conditions[] = "(t.full_name LIKE ? OR t.username LIKE ?)";
                $params[] = "%$teacherName%";
                $params[] = "%$teacherName%";
            }
            
            // Filter by date range
            if ($dateFrom) {
                $conditions[] = "DATE(r.created_date) >= ?";
                $params[] = $dateFrom;
            }
            if ($dateTo) {
                $conditions[] = "DATE(r.created_date) <= ?";
                $params[] = $dateTo;
            }
            
            $whereClause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";
            
            $stmt = $this->pdo->prepare("
                SELECT r.*, 
                       u.full_name as student_name, 
                       u.username as student_username,
                       t.full_name as teacher_name,
                       t.username as teacher_username
                FROM reports r 
                JOIN users u ON r.student_id = u.id 
                LEFT JOIN users t ON r.teacher_id = t.id
                $whereClause
                ORDER BY r.created_date DESC
            ");
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Report Model Error: " . $e->getMessage());
            throw new Exception("Database error: " . $e->getMessage());
        }
    }
    
    /**
     * Get report by ID
     */
    public function findById($id) {
        $stmt = $this->pdo->prepare("
            SELECT r.*, 
                   u.full_name as student_name, 
                   u.username as student_username,
                   t.full_name as teacher_name,
                   t.username as teacher_username
            FROM reports r 
            JOIN users u ON r.student_id = u.id 
            LEFT JOIN users t ON r.teacher_id = t.id
            WHERE r.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    /**
     * Get reports by student ID
     */
    public function getByStudentId($studentId) {
        $stmt = $this->pdo->prepare("
            SELECT r.*, 
                   u.full_name as student_name, 
                   u.username as student_username,
                   t.full_name as teacher_name,
                   t.username as teacher_username
            FROM reports r 
            JOIN users u ON r.student_id = u.id 
            LEFT JOIN users t ON r.teacher_id = t.id
            WHERE r.student_id = ? 
            ORDER BY r.created_date DESC
        ");
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Create new report
     */
    public function create($data) {
        $stmt = $this->pdo->prepare("
            INSERT INTO reports (student_id, teacher_id, quiz, lesson, type, status, content, created_date) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $createdDate = isset($data['created_date']) ? $data['created_date'] : date('Y-m-d H:i:s');
        
        $stmt->execute([
            $data['student_id'],
            $data['teacher_id'] ?? null,
            $data['quiz'] ?? null,
            $data['lesson'] ?? null,
            $data['type'],
            $data['status'] ?? 'Pending',
            $data['content'],
            $createdDate
        ]);
        
        return $this->pdo->lastInsertId();
    }
    
    /**
     * Update report
     */
    public function update($id, $data) {
        $fields = [];
        $values = [];
        
        $allowedFields = ['quiz', 'lesson', 'type', 'status', 'content', 'admin_feedback', 'admin_rating'];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $values[] = $data[$field];
            }
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $fields[] = "updated_date = NOW()";
        $values[] = $id;
        
        $sql = "UPDATE reports SET " . implode(", ", $fields) . " WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        
        return $stmt->execute($values);
    }
    
    /**
     * Delete report
     */
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM reports WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * Add admin feedback (deprecated - use update method instead)
     */
    public function addFeedback($id, $feedback) {
        $stmt = $this->pdo->prepare("UPDATE reports SET admin_feedback = ?, updated_date = NOW() WHERE id = ?");
        return $stmt->execute([$feedback, $id]);
    }
}

