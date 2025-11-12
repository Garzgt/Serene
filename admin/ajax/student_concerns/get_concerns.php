<?php
/**
 * Get Student Concerns with Filters & Pagination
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
    $urgency = isset($_GET['urgency']) ? trim($_GET['urgency']) : '';
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';

    // Build WHERE clause
    $whereConditions = [];
    $params = [];

    if (!empty($search)) {
        $whereConditions[] = "(CONCAT(u.first_name, ' ', u.last_name) LIKE ? 
                              OR s.student_number LIKE ? 
                              OR sc.description LIKE ?
                              OR sc.concern_title LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    if (!empty($type)) {
        $whereConditions[] = "sc.concern_type = ?";
        $params[] = $type;
    }

    if (!empty($urgency)) {
        if ($urgency === 'critical') {
            $whereConditions[] = "sc.urgency IN ('High', 'Critical')";
        } else {
            $whereConditions[] = "sc.urgency = ?";
            $params[] = $urgency;
        }
    }

    if (!empty($status)) {
        $whereConditions[] = "sc.status = ?";
        $params[] = $status;
    }

    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // Get total count
    $countSql = "SELECT COUNT(*) as total 
                 FROM tbl_student_concerns sc
                 JOIN tbl_students s ON sc.student_id = s.student_id
                 JOIN tbl_users u ON s.user_id = u.user_id
                 $whereClause";

    $stmtCount = $conn->prepare($countSql);
    $stmtCount->execute($params);
    $totalRecords = $stmtCount->fetch()['total'];
    $totalPages = ceil($totalRecords / $perPage);

    // Get concerns
    $sql = "SELECT 
                sc.concern_id,
                sc.concern_type,
                sc.concern_title,
                sc.urgency,
                sc.preferred_response,
                sc.status,
                sc.submitted_at,
                CONCAT(u.first_name, ' ', u.last_name) as student_name,
                s.student_number,
                CONCAT(uc.first_name, ' ', uc.last_name) as counselor_name,
                DATE_FORMAT(sc.submitted_at, '%b %d, %Y %h:%i %p') as submitted_at_formatted
            FROM tbl_student_concerns sc
            JOIN tbl_students s ON sc.student_id = s.student_id
            JOIN tbl_users u ON s.user_id = u.user_id
            LEFT JOIN tbl_counselors c ON sc.assigned_counselor_id = c.counselor_id
            LEFT JOIN tbl_users uc ON c.user_id = uc.user_id
            $whereClause
            ORDER BY 
                CASE sc.urgency
                    WHEN 'Critical' THEN 1
                    WHEN 'High' THEN 2
                    WHEN 'Medium' THEN 3
                    WHEN 'Low' THEN 4
                END,
                sc.submitted_at DESC
            LIMIT ? OFFSET ?";

    $params[] = $perPage;
    $params[] = $offset;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $concerns = $stmt->fetchAll();

    // Pagination info
    $from = $totalRecords > 0 ? $offset + 1 : 0;
    $to = min($offset + $perPage, $totalRecords);

    echo json_encode([
        'success' => true,
        'data' => $concerns,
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