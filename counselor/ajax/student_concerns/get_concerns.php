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
    $urgency = $_POST['urgency'] ?? '';
    $status = $_POST['status'] ?? '';

    // Build query
    $query = "
        SELECT 
            sc.concern_id,
            sc.concern_type,
            sc.concern_title,
            sc.description,
            sc.urgency,
            sc.preferred_response,
            sc.status,
            sc.submitted_at,
            u.first_name,
            u.last_name,
            s.student_number,
            s.course,
            s.year_level,
            s.section
        FROM tbl_student_concerns sc
        INNER JOIN tbl_students s ON sc.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE sc.assigned_counselor_id = ?
    ";

    $params = [$counselor_id];

    // Apply search filter
    if (!empty($search)) {
        $query .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR s.student_number LIKE ? OR sc.description LIKE ?)";
        $searchParam = "%{$search}%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    // Apply type filter
    if (!empty($type)) {
        $query .= " AND sc.concern_type = ?";
        $params[] = $type;
    }

    // Apply urgency filter
    if (!empty($urgency)) {
        $query .= " AND sc.urgency = ?";
        $params[] = $urgency;
    }

    // Apply status filter
    if (!empty($status)) {
        $query .= " AND sc.status = ?";
        $params[] = $status;
    }

    $query .= " ORDER BY 
        CASE sc.urgency 
            WHEN 'Critical' THEN 1 
            WHEN 'High' THEN 2 
            WHEN 'Medium' THEN 3 
            WHEN 'Low' THEN 4 
        END, 
        sc.submitted_at DESC";

    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $data = $stmt->fetchAll();

    // ✅ UPDATED: Get statistics including "On Hold"
    $statsQuery = "
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN urgency = 'Critical' THEN 1 ELSE 0 END) as critical,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN status = 'On Hold' THEN 1 ELSE 0 END) as on_hold,
            SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved
        FROM tbl_student_concerns
        WHERE assigned_counselor_id = ?
    ";
    
    $statsStmt = $conn->prepare($statsQuery);
    $statsStmt->execute([$counselor_id]);
    $stats = $statsStmt->fetch();

    echo json_encode([
        'success' => true,
        'data' => $data,
        'stats' => [
            'total' => (int)$stats['total'],
            'critical' => (int)$stats['critical'],
            'pending' => (int)$stats['pending'],
            'in_progress' => (int)$stats['in_progress'],
            'on_hold' => (int)$stats['on_hold'],  // ✅ ADDED
            'resolved' => (int)$stats['resolved']
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>