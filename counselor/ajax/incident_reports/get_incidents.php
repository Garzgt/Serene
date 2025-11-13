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

$counselor_id = $_SESSION['counselor_id'] ?? 0;

try {
    // Get filters
    $search = $_POST['search'] ?? '';
    $type = $_POST['type'] ?? '';
    $category = $_POST['category'] ?? '';
    $status = $_POST['status'] ?? '';

    // Build query
    $query = "
        SELECT 
            i.incident_id,
            i.incident_type,
            i.incident_category,
            i.incident_date,
            i.incident_time,
            i.incident_location,
            i.status,
            i.created_at,
            u.first_name,
            u.last_name,
            s.student_number,
            s.course,
            s.year_level,
            s.section
        FROM tbl_incidents i
        INNER JOIN tbl_students s ON i.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE i.counselor_id = ?
    ";

    $params = [$counselor_id];

    // Apply search filter
    if (!empty($search)) {
        $query .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR s.student_number LIKE ? OR i.description LIKE ? OR i.incident_location LIKE ?)";
        $searchParam = "%{$search}%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    // Apply type filter
    if (!empty($type)) {
        $query .= " AND i.incident_type = ?";
        $params[] = $type;
    }

    // Apply category filter
    if (!empty($category)) {
        $query .= " AND i.incident_category = ?";
        $params[] = $category;
    }

    // Apply status filter
    if (!empty($status)) {
        $query .= " AND i.status = ?";
        $params[] = $status;
    }

    $query .= " ORDER BY i.incident_date DESC, i.incident_time DESC";

    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $data = $stmt->fetchAll();

    // Get statistics
    $statsQuery = "
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'Draft' THEN 1 ELSE 0 END) as draft,
            SUM(CASE WHEN status = 'Submitted' THEN 1 ELSE 0 END) as submitted,
            SUM(CASE WHEN incident_category = 'Critical' THEN 1 ELSE 0 END) as critical
        FROM tbl_incidents
        WHERE counselor_id = ?
    ";
    
    $statsStmt = $conn->prepare($statsQuery);
    $statsStmt->execute([$counselor_id]);
    $stats = $statsStmt->fetch();

    echo json_encode([
        'success' => true,
        'data' => $data,
        'stats' => [
            'total' => (int)$stats['total'],
            'draft' => (int)$stats['draft'],
            'submitted' => (int)$stats['submitted'],
            'critical' => (int)$stats['critical']
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>