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

    if ($data) {
        // Get preferences from system settings table or set defaults
        $prefsStmt = $conn->prepare("
            SELECT setting_key, setting_value 
            FROM tbl_system_settings 
            WHERE setting_key LIKE CONCAT('user_', ?, '_%')
        ");
        $prefsStmt->execute([$user_id]);
        $prefs = $prefsStmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // Merge preferences with defaults
        $data['email_notifications'] = $prefs["user_{$user_id}_email_notifications"] ?? '1';
        $data['critical_alerts'] = $prefs["user_{$user_id}_critical_alerts"] ?? '1';
        $data['appointment_reminders'] = $prefs["user_{$user_id}_appointment_reminders"] ?? '1';
        $data['compact_view'] = $prefs["user_{$user_id}_compact_view"] ?? '0';
        $data['remember_me'] = $prefs["user_{$user_id}_remember_me"] ?? '0';
        $data['items_per_page'] = $prefs["user_{$user_id}_items_per_page"] ?? '25';
        $data['auto_refresh'] = $prefs["user_{$user_id}_auto_refresh"] ?? '30';

        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'User not found'
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>