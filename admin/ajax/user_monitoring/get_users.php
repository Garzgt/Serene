<?php
/**
 * Get Users with Filters & Pagination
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
    $role = isset($_GET['role']) ? trim($_GET['role']) : '';
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';

    // Build WHERE clause
    $whereConditions = [];
    $params = [];

    if (!empty($search)) {
        $whereConditions[] = "(u.first_name LIKE ? 
                              OR u.last_name LIKE ? 
                              OR u.email LIKE ? 
                              OR s.student_number LIKE ?
                              OR c.employee_number LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    if (!empty($role)) {
        $whereConditions[] = "u.role = ?";
        $params[] = $role;
    }

    if (!empty($status)) {
        $whereConditions[] = "u.status = ?";
        $params[] = $status;
    }

    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // Get total count
    $countSql = "SELECT COUNT(DISTINCT u.user_id) as total 
                 FROM tbl_users u
                 LEFT JOIN tbl_students s ON u.user_id = s.user_id
                 LEFT JOIN tbl_counselors c ON u.user_id = c.user_id
                 $whereClause";

    $stmtCount = $conn->prepare($countSql);
    $stmtCount->execute($params);
    $totalRecords = $stmtCount->fetch()['total'];
    $totalPages = ceil($totalRecords / $perPage);

    // Get users
    $sql = "SELECT 
                u.*,
                s.student_number,
                c.employee_number,
                DATE_FORMAT(u.last_login, '%b %d, %Y %h:%i %p') as last_login_formatted,
                CASE WHEN u.last_login >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 ELSE 0 END as is_recent_login
            FROM tbl_users u
            LEFT JOIN tbl_students s ON u.user_id = s.user_id
            LEFT JOIN tbl_counselors c ON u.user_id = c.user_id
            $whereClause
            ORDER BY u.created_at DESC
            LIMIT ? OFFSET ?";

    $params[] = $perPage;
    $params[] = $offset;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    // Pagination info
    $from = $totalRecords > 0 ? $offset + 1 : 0;
    $to = min($offset + $perPage, $totalRecords);

    echo json_encode([
        'success' => true,
        'data' => $users,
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