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

// Get preferences
$preferences = [
    'email_notifications' => $_POST['email_notifications'] ?? '0',
    'critical_alerts' => $_POST['critical_alerts'] ?? '0',
    'appointment_reminders' => $_POST['appointment_reminders'] ?? '0',
    'compact_view' => $_POST['compact_view'] ?? '0',
    'remember_me' => $_POST['remember_me'] ?? '0',
    'items_per_page' => $_POST['items_per_page'] ?? '25',
    'auto_refresh' => $_POST['auto_refresh'] ?? '30'
];

try {
    $conn->beginTransaction();

    // Delete existing preferences
    $stmt = $conn->prepare("
        DELETE FROM tbl_system_settings 
        WHERE setting_key LIKE CONCAT('user_', ?, '_%')
    ");
    $stmt->execute([$user_id]);

    // Insert new preferences
    $stmt = $conn->prepare("
        INSERT INTO tbl_system_settings (setting_key, setting_value, setting_type, description)
        VALUES (?, ?, 'text', ?)
    ");

    foreach ($preferences as $key => $value) {
        $setting_key = "user_{$user_id}_{$key}";
        $description = "User preference: {$key}";
        $stmt->execute([$setting_key, $value, $description]);
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Preferences saved successfully'
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>