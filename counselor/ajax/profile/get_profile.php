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
$counselor_id = $_SESSION['counselor_id'] ?? 0;

try {
    // Get user and counselor data
    $stmt = $conn->prepare("
        SELECT 
            u.first_name,
            u.last_name,
            u.middle_name,
            u.email,
            u.contact_number,
            u.last_login,
            u.created_at,
            c.employee_number,
            c.specialization,
            c.position,
            c.office_location
        FROM tbl_users u
        LEFT JOIN tbl_counselors c ON u.user_id = c.user_id
        WHERE u.user_id = ?
    ");
    
    $stmt->execute([$user_id]);
    $data = $stmt->fetch();

    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }

    // Get statistics
    // Total unique students helped
    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT student_id) as total
        FROM (
            SELECT student_id FROM tbl_student_concerns WHERE assigned_counselor_id = ?
            UNION
            SELECT student_id FROM tbl_active_cases WHERE counselor_id = ?
            UNION
            SELECT student_id FROM tbl_appointments WHERE counselor_id = ?
        ) as students
    ");
    $stmt->execute([$counselor_id, $counselor_id, $counselor_id]);
    $total_students = $stmt->fetch()['total'] ?? 0;

    // Active cases
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total FROM tbl_active_cases 
        WHERE counselor_id = ? AND status = 'Active'
    ");
    $stmt->execute([$counselor_id]);
    $active_cases = $stmt->fetch()['total'] ?? 0;

    // Appointments this month
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total FROM tbl_appointments 
        WHERE counselor_id = ? 
        AND MONTH(appointment_date) = MONTH(CURRENT_DATE())
        AND YEAR(appointment_date) = YEAR(CURRENT_DATE())
    ");
    $stmt->execute([$counselor_id]);
    $appointments_month = $stmt->fetch()['total'] ?? 0;

    // Total sessions
    $stmt = $conn->prepare("
        SELECT SUM(sessions_count) as total FROM tbl_active_cases 
        WHERE counselor_id = ?
    ");
    $stmt->execute([$counselor_id]);
    $total_sessions = $stmt->fetch()['total'] ?? 0;

    // Get recent activity (last 10 actions)
    $activity = [];
    
    // Recent concerns
    $stmt = $conn->prepare("
        SELECT 'concern' as type, 
               CONCAT('Assigned to ', concern_type, ' concern from student') as title,
               submitted_at as created_at
        FROM tbl_student_concerns
        WHERE assigned_counselor_id = ?
        ORDER BY submitted_at DESC
        LIMIT 5
    ");
    $stmt->execute([$counselor_id]);
    $activity = array_merge($activity, $stmt->fetchAll());

    // Recent appointments
    $stmt = $conn->prepare("
        SELECT 'appointment' as type,
               CONCAT('Appointment scheduled - ', appointment_type) as title,
               created_at
        FROM tbl_appointments
        WHERE counselor_id = ?
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$counselor_id]);
    $activity = array_merge($activity, $stmt->fetchAll());

    // Sort by date and limit to 10
    usort($activity, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    $activity = array_slice($activity, 0, 10);

    echo json_encode([
        'success' => true,
        'data' => $data,
        'stats' => [
            'total_students' => (int)$total_students,
            'active_cases' => (int)$active_cases,
            'appointments_month' => (int)$appointments_month,
            'total_sessions' => (int)$total_sessions
        ],
        'activity' => $activity
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>