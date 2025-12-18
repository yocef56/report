<?php
/**
 * Report Controller
 */
require_once __DIR__ . '/../models/Report.php';
require_once __DIR__ . '/../core/Session.php';

class ReportController {
    private $reportModel;
    
    public function __construct() {
        $this->reportModel = new Report();
    }
    
    /**
     * Get all reports (with role-based filtering)
     * @param string|null $status Filter by status
     * @param string|null $category Filter by category: 'teacher-to-student' or 'student-to-teacher'
     * @param string|null $studentName Filter by student name
     * @param string|null $teacherName Filter by teacher name
     * @param string|null $dateFrom Filter by date from
     * @param string|null $dateTo Filter by date to
     */
    public function getAll($status = null, $category = null, $studentName = null, $teacherName = null, $dateFrom = null, $dateTo = null) {
        try {
            $userRole = Session::getUserRole();
            $userId = Session::get('user_id');
            
            if ($userRole === 'student') {
                // Students can only see their own reports
                $reports = $this->reportModel->getByStudentId($userId);
                return [
                    'success' => true,
                    'data' => $reports ? $reports : []
                ];
            }
            
            // Teachers and admins can see all reports with advanced filtering
            $reports = $this->reportModel->getAll($status, $category, $studentName, $teacherName, $dateFrom, $dateTo);
            return [
                'success' => true,
                'data' => $reports ? $reports : []
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error fetching reports: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Get report by ID
     */
    public function getById($id) {
        $report = $this->reportModel->findById($id);
        
        if (!$report) {
            return [
                'success' => false,
                'message' => 'Report not found'
            ];
        }
        
        $userRole = Session::getUserRole();
        $userId = Session::get('user_id');
        
        // Students can only view their own reports
        if ($userRole === 'student' && $report['student_id'] != $userId) {
            return [
                'success' => false,
                'message' => 'Unauthorized access'
            ];
        }
        
        return [
            'success' => true,
            'data' => $report
        ];
    }
    
    /**
     * Create new report
     */
    public function create($data) {
        $userRole = Session::getUserRole();
        $userId = Session::get('user_id');
        
        // Students and teachers can create reports
        if ($userRole !== 'student' && $userRole !== 'teacher') {
            return [
                'success' => false,
                'message' => 'Only students and teachers can create reports'
            ];
        }
        
        // Validate required fields
        if (empty($data['type']) || empty($data['content'])) {
            return [
                'success' => false,
                'message' => 'Type and content are required'
            ];
        }
        
        // For Test Feedback, teacher_id is required. For other types, quiz/lesson is required
        if ($data['type'] === 'Test Feedback') {
            if (empty($data['teacher_id'])) {
                return [
                    'success' => false,
                    'message' => 'Teacher selection is required for Test Feedback'
                ];
            }
        } else {
            // For teacher-to-student reports, at least one of quiz or lesson must be provided
            if (empty($data['quiz']) && empty($data['lesson'])) {
                return [
                    'success' => false,
                    'message' => 'Either quiz or lesson must be provided'
                ];
            }
        }
        
        // For students, use their own ID. For teachers, use the provided student_id or their own
        if ($userRole === 'student') {
            $data['student_id'] = $userId;
        } else {
            // Teachers can create reports for students
            // If student_id is provided, use it; otherwise, use teacher's ID
            if (!isset($data['student_id']) || empty($data['student_id'])) {
                $data['student_id'] = $userId; // Teacher creates report for themselves
            }
        }
        
        $data['status'] = 'Pending';
        
        try {
            $id = $this->reportModel->create($data);
            return [
                'success' => true,
                'message' => 'Report created successfully',
                'data' => ['id' => $id]
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to create report: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Update report
     */
    public function update($id, $data) {
        $userRole = Session::getUserRole();
        $userId = Session::get('user_id');
        
        $report = $this->reportModel->findById($id);
        if (!$report) {
            return [
                'success' => false,
                'message' => 'Report not found'
            ];
        }
        
        // Students can only update their own reports
        if ($userRole === 'student' && $report['student_id'] != $userId) {
            return [
                'success' => false,
                'message' => 'Unauthorized access'
            ];
        }
        
        // Admins cannot update reports (only add feedback)
        if ($userRole === 'admin' && isset($data['content'])) {
            unset($data['content']); // Remove content from update for admin
        }
        
        try {
            $this->reportModel->update($id, $data);
            return [
                'success' => true,
                'message' => 'Report updated successfully'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to update report: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Delete report
     */
    public function delete($id) {
        $userRole = Session::getUserRole();
        
        // Only teachers can delete reports
        if ($userRole !== 'teacher') {
            return [
                'success' => false,
                'message' => 'Only teachers can delete reports'
            ];
        }
        
        $report = $this->reportModel->findById($id);
        if (!$report) {
            return [
                'success' => false,
                'message' => 'Report not found'
            ];
        }
        
        try {
            $this->reportModel->delete($id);
            return [
                'success' => true,
                'message' => 'Report deleted successfully'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to delete report: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Add admin feedback with rating
     */
    public function addFeedback($id, $feedback, $rating = null) {
        $userRole = Session::getUserRole();
        
        // Only admins can add feedback
        if ($userRole !== 'admin') {
            return [
                'success' => false,
                'message' => 'Only admins can add feedback'
            ];
        }
        
        $report = $this->reportModel->findById($id);
        if (!$report) {
            return [
                'success' => false,
                'message' => 'Report not found'
            ];
        }
        
        try {
            $updateData = ['admin_feedback' => $feedback];
            if ($rating !== null && $rating >= 1 && $rating <= 5) {
                $updateData['admin_rating'] = intval($rating);
            }
            $this->reportModel->update($id, $updateData);
            return [
                'success' => true,
                'message' => 'Feedback added successfully'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to add feedback: ' . $e->getMessage()
            ];
        }
    }
}

