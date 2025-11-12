<?php
/**
 * Get Incidents with Filters & Pagination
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
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';
    $type = isset($_GET['type']) ? trim($_GET['type']) : '';
    $category = isset($_GET['category']) ? trim($_GET['category']) : '';

    // Build WHERE clause
    $whereConditions = [];
    $params = [];

    if (!empty($search)) {
        $whereConditions[] = "(CONCAT(u.first_name, ' ', u.last_name) LIKE ? 
                              OR s.student_number LIKE ? 
                              OR CONCAT(uc.first_name, ' ', uc.last_name) LIKE ?
                              OR i.incident_type LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    if (!empty($status)) {
        $whereConditions[] = "i.status = ?";
        $params[] = $status;
    }

    if (!empty($type)) {
        $whereConditions[] = "i.incident_type = ?";
        $params[] = $type;
    }

    if (!empty($category)) {
        $whereConditions[] = "i.incident_category = ?";
        $params[] = $category;
    }

    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // Get total count
    $countSql = "SELECT COUNT(*) as total 
                 FROM tbl_incidents i
                 JOIN tbl_students s ON i.student_id = s.student_id
                 JOIN tbl_users u ON s.user_id = u.user_id
                 JOIN tbl_counselors c ON i.counselor_id = c.counselor_id
                 JOIN tbl_users uc ON c.user_id = uc.user_id
                 $whereClause";

    $stmtCount = $conn->prepare($countSql);
    $stmtCount->execute($params);
    $totalRecords = $stmtCount->fetch()['total'];
    $totalPages = ceil($totalRecords / $perPage);

    // Get incidents
    $sql = "SELECT 
                i.incident_id,
                i.incident_type,
                i.incident_category,
                i.incident_date,
                i.status,
                CONCAT(u.first_name, ' ', u.last_name) as student_name,
                s.student_number,
                CONCAT(uc.first_name, ' ', uc.last_name) as counselor_name,
                DATE_FORMAT(i.incident_date, '%b %d, %Y') as incident_date_formatted
            FROM tbl_incidents i
            JOIN tbl_students s ON i.student_id = s.student_id
            JOIN tbl_users u ON s.user_id = u.user_id
            JOIN tbl_counselors c ON i.counselor_id = c.counselor_id
            JOIN tbl_users uc ON c.user_id = uc.user_id
            $whereClause
            ORDER BY i.created_at DESC
            LIMIT ? OFFSET ?";

    $params[] = $perPage;
    $params[] = $offset;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $incidents = $stmt->fetchAll();

    // Pagination info
    $from = $totalRecords > 0 ? $offset + 1 : 0;
    $to = min($offset + $perPage, $totalRecords);

    echo json_encode([
        'success' => true,
        'data' => $incidents,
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