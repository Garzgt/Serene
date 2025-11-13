<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Security check
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'counselor') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../../config/db.php';

$user_id = $_SESSION['user_id'] ?? 0;

try {
    // Get filters
    $search = $_POST['search'] ?? '';
    $type = $_POST['type'] ?? '';
    $priority = $_POST['priority'] ?? '';
    $status = $_POST['status'] ?? '';

    // Build query
    $query = "
        SELECT 
            notification_id,
            title,
            message,
            type,
            is_read,
            related_to,
            related_id,
            action_url,
            priority,
            created_at
        FROM tbl_notifications
        WHERE user_id = ?
    ";

    $params = [$user_id];

    // Apply search filter
    if (!empty($search)) {
        $query .= " AND (title LIKE ? OR message LIKE ?)";
        $searchParam = "%{$search}%";
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    // Apply type filter
    if (!empty($type)) {
        $query .= " AND related_to = ?";
        $params[] = $type;
    }

    // Apply priority filter
    if (!empty($priority)) {
        $query .= " AND priority = ?";
        $params[] = $priority;
    }

    // Apply status filter
    if (!empty($status)) {
        if ($status === 'unread') {
            $query .= " AND is_read = 0";
        } elseif ($status === 'read') {
            $query .= " AND is_read = 1";
        }
    }

    $query .= " ORDER BY is_read ASC, created_at DESC";

    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $data = $stmt->fetchAll();

    // Get counts
    $countStmt = $conn->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread
        FROM tbl_notifications
        WHERE user_id = ?
    ");
    $countStmt->execute([$user_id]);
    $counts = $countStmt->fetch();

    echo json_encode([
        'success' => true,
        'data' => $data,
        'counts' => [
            'total' => (int)$counts['total'],
            'unread' => (int)$counts['unread']
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>