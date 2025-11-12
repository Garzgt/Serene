<?php
/**
 * Dashboard Stats AJAX Endpoint
 * Returns real-time statistics for dashboard refresh
 */

session_start();
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../config/db.php';

try {
    // Get statistics
    $stats = [];

    // Total Users
    $stmt = $conn->query("SELECT 
        (SELECT COUNT(*) FROM tbl_students) + 
        (SELECT COUNT(*) FROM tbl_counselors) + 
        (SELECT COUNT(*) FROM tbl_users WHERE role = 'admin') as total_users
    ");
    $stats['total_users'] = (int)$stmt->fetch()['total_users'];

    // Total Incidents
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_incidents");
    $stats['total_incidents'] = (int)$stmt->fetch()['total'];

    // Total Concerns
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_student_concerns");
    $stats['total_concerns'] = (int)$stmt->fetch()['total'];

    // Pending Concerns
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_student_concerns WHERE status = 'Pending'");
    $stats['pending_concerns'] = (int)$stmt->fetch()['total'];

    // Active Cases
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_active_cases WHERE status = 'Active'");
    $stats['total_active_cases'] = (int)$stmt->fetch()['total'];

    // Critical MH Cases
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_mental_health_assessments 
                          WHERE severity_level IN ('Severe', 'Moderately Severe') 
                          AND status = 'pending'");
    $stats['critical_mh_cases'] = (int)$stmt->fetch()['total'];

    echo json_encode([
        'success' => true,
        'data' => $stats,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>