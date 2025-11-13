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
    $severity = $_POST['severity'] ?? '';
    $status = $_POST['status'] ?? '';

    // Build query
    $query = "
        SELECT 
            ac.case_id,
            ac.case_number,
            ac.case_title,
            ac.case_type,
            ac.severity,
            ac.status,
            ac.sessions_count,
            ac.last_update,
            ac.created_at,
            u.first_name,
            u.last_name,
            s.student_number,
            s.course,
            s.year_level,
            s.section
        FROM tbl_active_cases ac
        INNER JOIN tbl_students s ON ac.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE ac.counselor_id = ?
    ";

    $params = [$counselor_id];

    // Apply search filter
    if (!empty($search)) {
        $query .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR s.student_number LIKE ? OR ac.case_title LIKE ? OR ac.case_number LIKE ?)";
        $searchParam = "%{$search}%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    // Apply type filter
    if (!empty($type)) {
        $query .= " AND ac.case_type = ?";
        $params[] = $type;
    }

    // Apply severity filter
    if (!empty($severity)) {
        $query .= " AND ac.severity = ?";
        $params[] = $severity;
    }

    // Apply status filter
    if (!empty($status)) {
        $query .= " AND ac.status = ?";
        $params[] = $status;
    }

    $query .= " ORDER BY 
        CASE ac.status 
            WHEN 'Active' THEN 1 
            WHEN 'Follow-up Required' THEN 2 
            WHEN 'On-hold' THEN 3 
            ELSE 4 
        END,
        CASE ac.severity 
            WHEN 'Critical' THEN 1 
            WHEN 'High' THEN 2 
            WHEN 'Medium' THEN 3 
            WHEN 'Low' THEN 4 
        END,
        ac.last_update DESC";

    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $data = $stmt->fetchAll();

    // Get statistics
    $statsQuery = "
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN severity = 'Critical' THEN 1 ELSE 0 END) as critical,
            SUM(CASE WHEN status = 'Follow-up Required' THEN 1 ELSE 0 END) as followup,
            SUM(sessions_count) as total_sessions
        FROM tbl_active_cases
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
            'active' => (int)$stats['active'],
            'critical' => (int)$stats['critical'],
            'followup' => (int)$stats['followup'],
            'total_sessions' => (int)$stats['total_sessions']
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>