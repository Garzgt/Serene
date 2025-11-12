<?php
/**
 * Get Notifications with Filters & Pagination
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
    $user_id = $_SESSION['user_id'];

    // Get parameters
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $perPage = 10;
    $offset = ($page - 1) * $perPage;

    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $type = isset($_GET['type']) ? trim($_GET['type']) : '';
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';
    $priority = isset($_GET['priority']) ? trim($_GET['priority']) : '';
    $related = isset($_GET['related']) ? trim($_GET['related']) : '';

    // Build WHERE clause
    $whereConditions = ["user_id = ?"];
    $params = [$user_id];

    if (!empty($search)) {
        $whereConditions[] = "(title LIKE ? OR message LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    if (!empty($type)) {
        $whereConditions[] = "type = ?";
        $params[] = $type;
    }

    if (!empty($status)) {
        $is_read = $status === 'read' ? 1 : 0;
        $whereConditions[] = "is_read = ?";
        $params[] = $is_read;
    }

    if (!empty($priority)) {
        $whereConditions[] = "priority = ?";
        $params[] = $priority;
    }

    if (!empty($related)) {
        $whereConditions[] = "related_to = ?";
        $params[] = $related;
    }

    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

    // Get total count
    $countSql = "SELECT COUNT(*) as total FROM tbl_notifications $whereClause";
    $stmtCount = $conn->prepare($countSql);
    $stmtCount->execute($params);
    $totalRecords = $stmtCount->fetch()['total'];
    $totalPages = ceil($totalRecords / $perPage);

    // Get notifications
    $sql = "SELECT 
                *,
                CASE 
                    WHEN created_at >= NOW() - INTERVAL 1 MINUTE THEN 'Just now'
                    WHEN created_at >= NOW() - INTERVAL 1 HOUR THEN CONCAT(TIMESTAMPDIFF(MINUTE, created_at, NOW()), ' minutes ago')
                    WHEN created_at >= NOW() - INTERVAL 1 DAY THEN CONCAT(TIMESTAMPDIFF(HOUR, created_at, NOW()), ' hours ago')
                    WHEN created_at >= NOW() - INTERVAL 7 DAY THEN CONCAT(TIMESTAMPDIFF(DAY, created_at, NOW()), ' days ago')
                    ELSE DATE_FORMAT(created_at, '%b %d, %Y')
                END as time_ago
            FROM tbl_notifications
            $whereClause
            ORDER BY 
                is_read ASC,
                CASE priority
                    WHEN 'urgent' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'normal' THEN 3
                    WHEN 'low' THEN 4
                END,
                created_at DESC
            LIMIT ? OFFSET ?";

    $params[] = $perPage;
    $params[] = $offset;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $notifications = $stmt->fetchAll();

    // Pagination info
    $from = $totalRecords > 0 ? $offset + 1 : 0;
    $to = min($offset + $perPage, $totalRecords);

    echo json_encode([
        'success' => true,
        'data' => $notifications,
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