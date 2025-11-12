<?php
/**
 * Get Active Cases with Filters & Pagination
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

    // Build WHERE clause
    $whereConditions = [];
    $params = [];

    if (!empty($search)) {
        $whereConditions[] = "(ac.case_number LIKE ? 
                              OR ac.case_title LIKE ? 
                              OR CONCAT(u.first_name, ' ', u.last_name) LIKE ? 
                              OR s.student_number LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    if (!empty($type)) {
        $whereConditions[] = "ac.case_type = ?";
        $params[] = $type;
    }

    if (!empty($severity)) {
        if ($severity === 'critical') {
            $whereConditions[] = "ac.severity IN ('High', 'Critical')";
        } else {
            $whereConditions[] = "ac.severity = ?";
            $params[] = $severity;
        }
    }

    if (!empty($status)) {
        $whereConditions[] = "ac.status = ?";
        $params[] = $status;
    }

    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // Get total count
    $countSql = "SELECT COUNT(*) as total 
                 FROM tbl_active_cases ac
                 JOIN tbl_students s ON ac.student_id = s.student_id
                 JOIN tbl_users u ON s.user_id = u.user_id
                 $whereClause";

    $stmtCount = $conn->prepare($countSql);
    $stmtCount->execute($params);
    $totalRecords = $stmtCount->fetch()['total'];
    $totalPages = ceil($totalRecords / $perPage);

    // Get cases
    $sql = "SELECT 
                ac.case_id,
                ac.case_number,
                ac.case_title,
                ac.case_type,
                ac.severity,
                ac.status,
                ac.sessions_count,
                ac.last_update,
                CONCAT(u.first_name, ' ', u.last_name) as student_name,
                s.student_number,
                CONCAT(uc.first_name, ' ', uc.last_name) as counselor_name,
                DATE_FORMAT(ac.last_update, '%b %d, %Y') as last_update_formatted
            FROM tbl_active_cases ac
            JOIN tbl_students s ON ac.student_id = s.student_id
            JOIN tbl_users u ON s.user_id = u.user_id
            JOIN tbl_counselors c ON ac.counselor_id = c.counselor_id
            JOIN tbl_users uc ON c.user_id = uc.user_id
            $whereClause
            ORDER BY 
                CASE ac.severity
                    WHEN 'Critical' THEN 1
                    WHEN 'High' THEN 2
                    WHEN 'Medium' THEN 3
                    WHEN 'Low' THEN 4
                END,
                ac.created_at DESC
            LIMIT ? OFFSET ?";

    $params[] = $perPage;
    $params[] = $offset;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $cases = $stmt->fetchAll();

    // Pagination info
    $from = $totalRecords > 0 ? $offset + 1 : 0;
    $to = min($offset + $perPage, $totalRecords);

    echo json_encode([
        'success' => true,
        'data' => $cases,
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