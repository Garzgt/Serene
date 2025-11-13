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

try {
    // Get filters
    $search = $_POST['search'] ?? '';
    $type = $_POST['type'] ?? '';
    $severity = $_POST['severity'] ?? '';
    $status = $_POST['status'] ?? '';

    // Build query
    $query = "
        SELECT 
            mha.assessment_id,
            mha.assessment_type,
            mha.total_score,
            mha.severity_level,
            mha.status,
            mha.submitted_at,
            u.first_name,
            u.last_name,
            s.student_number,
            s.course,
            s.year_level,
            s.section
        FROM tbl_mental_health_assessments mha
        INNER JOIN tbl_students s ON mha.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE 1=1
    ";

    $params = [];

    // Apply search filter
    if (!empty($search)) {
        $query .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR s.student_number LIKE ?)";
        $searchParam = "%{$search}%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    // Apply type filter
    if (!empty($type)) {
        $query .= " AND mha.assessment_type = ?";
        $params[] = $type;
    }

    // Apply severity filter
    if (!empty($severity)) {
        $query .= " AND mha.severity_level = ?";
        $params[] = $severity;
    }

    // Apply status filter
    if (!empty($status)) {
        $query .= " AND mha.status = ?";
        $params[] = $status;
    }

    $query .= " ORDER BY mha.submitted_at DESC";

    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $data = $stmt->fetchAll();

    // Get statistics
    $statsQuery = "
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN severity_level IN ('Severe', 'Moderately Severe') THEN 1 ELSE 0 END) as critical,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) as reviewed
        FROM tbl_mental_health_assessments
    ";
    
    $statsStmt = $conn->query($statsQuery);
    $stats = $statsStmt->fetch();

    echo json_encode([
        'success' => true,
        'data' => $data,
        'stats' => [
            'total' => (int)$stats['total'],
            'critical' => (int)$stats['critical'],
            'pending' => (int)$stats['pending'],
            'reviewed' => (int)$stats['reviewed']
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>