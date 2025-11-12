<?php
/**
 * Get Mental Health Assessments with Filters & Pagination
 * SERENE System - Admin
 */

session_start();
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../../config/db.php';

try {
    // Get parameters
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $perPage = 10;
    $offset = ($page - 1) * $perPage;

    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $type = isset($_GET['type']) ? trim($_GET['type']) : '';
    $severity = isset($_GET['severity']) ? trim($_GET['severity']) : '';
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';
    $sent_to_counselor = isset($_GET['sent_to_counselor']) ? trim($_GET['sent_to_counselor']) : '';

    // Build WHERE clause
    $whereConditions = [];
    $params = [];

    if (!empty($search)) {
        $whereConditions[] = "(CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR s.student_number LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    if (!empty($type)) {
        $whereConditions[] = "mha.assessment_type = ?";
        $params[] = $type;
    }

    if (!empty($severity)) {
        if ($severity === 'critical') {
            $whereConditions[] = "mha.severity_level IN ('Severe', 'Moderately Severe')";
        } else {
            $whereConditions[] = "mha.severity_level = ?";
            $params[] = $severity;
        }
    }

    if (!empty($status)) {
        $whereConditions[] = "mha.status = ?";
        $params[] = $status;
    }

    if ($sent_to_counselor !== '') {
        $whereConditions[] = "mha.sent_to_counselor = ?";
        $params[] = (int)$sent_to_counselor;
    }

    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // Get total count
    $countSql = "SELECT COUNT(*) as total 
                 FROM tbl_mental_health_assessments mha
                 JOIN tbl_students s ON mha.student_id = s.student_id
                 JOIN tbl_users u ON s.user_id = u.user_id
                 $whereClause";

    $stmtCount = $conn->prepare($countSql);
    $stmtCount->execute($params);
    $totalRecords = $stmtCount->fetch()['total'];
    $totalPages = ceil($totalRecords / $perPage);

    // Get assessments
    $sql = "SELECT 
                mha.assessment_id,
                mha.assessment_type,
                mha.total_score,
                mha.severity_level,
                mha.sent_to_counselor,
                mha.status,
                mha.submitted_at,
                CONCAT(u.first_name, ' ', u.last_name) as student_name,
                s.student_number,
                CONCAT(uc.first_name, ' ', uc.last_name) as counselor_name,
                DATE_FORMAT(mha.submitted_at, '%b %d, %Y %h:%i %p') as submitted_at_formatted
            FROM tbl_mental_health_assessments mha
            JOIN tbl_students s ON mha.student_id = s.student_id
            JOIN tbl_users u ON s.user_id = u.user_id
            LEFT JOIN tbl_counselors c ON mha.reviewed_by_counselor = c.counselor_id
            LEFT JOIN tbl_users uc ON c.user_id = uc.user_id
            $whereClause
            ORDER BY 
                CASE mha.severity_level
                    WHEN 'Severe' THEN 1
                    WHEN 'Moderately Severe' THEN 2
                    WHEN 'Moderate' THEN 3
                    WHEN 'Mild' THEN 4
                    WHEN 'Minimal' THEN 5
                END,
                mha.submitted_at DESC
            LIMIT ? OFFSET ?";

    $params[] = $perPage;
    $params[] = $offset;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $assessments = $stmt->fetchAll();

    // Pagination info
    $from = $totalRecords > 0 ? $offset + 1 : 0;
    $to = min($offset + $perPage, $totalRecords);

    echo json_encode([
        'success' => true,
        'data' => $assessments,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total' => $totalRecords,
            'per_page' => $perPage,
            'from' => $from,
            'to' => $to
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>