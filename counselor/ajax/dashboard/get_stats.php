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
    // Critical Mental Health Cases (Severe/Moderately Severe)
    $stmt = $conn->query("
        SELECT COUNT(*) as total 
        FROM tbl_mental_health_assessments 
        WHERE severity_level IN ('Severe', 'Moderately Severe') 
        AND status = 'pending'
    ");
    $critical_cases = $stmt->fetch()['total'] ?? 0;

    // New Student Concerns (assigned to me)
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total 
        FROM tbl_student_concerns 
        WHERE assigned_counselor_id = ? 
        AND status IN ('Pending', 'In Progress')
    ");
    $stmt->execute([$counselor_id]);
    $new_concerns = $stmt->fetch()['total'] ?? 0;

    // Pending Appointments (assigned to me)
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total 
        FROM tbl_appointments 
        WHERE counselor_id = ? 
        AND status = 'Pending'
    ");
    $stmt->execute([$counselor_id]);
    $pending_appointments = $stmt->fetch()['total'] ?? 0;

    // Today's Appointments
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total 
        FROM tbl_appointments 
        WHERE counselor_id = ? 
        AND appointment_date = CURDATE()
        AND status IN ('Approved', 'Pending')
    ");
    $stmt->execute([$counselor_id]);
    $today_appointments = $stmt->fetch()['total'] ?? 0;

    // Active Cases
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total 
        FROM tbl_active_cases 
        WHERE counselor_id = ? 
        AND status = 'Active'
    ");
    $stmt->execute([$counselor_id]);
    $active_cases = $stmt->fetch()['total'] ?? 0;

    echo json_encode([
        'success' => true,
        'data' => [
            'critical_cases' => (int)$critical_cases,
            'new_concerns' => (int)$new_concerns,
            'pending_appointments' => (int)$pending_appointments,
            'today_appointments' => (int)$today_appointments,
            'active_cases' => (int)$active_cases
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>