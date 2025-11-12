<?php
/**
 * Save User Preferences
 * SERENE System - Admin
 */

session_start();
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../../config/db.php';

try {
    $user_id = $_SESSION['user_id'];

    // Prepare preferences data
    $preferences = [
        'email_notifications' => isset($_POST['email_notifications']) ? (int)$_POST['email_notifications'] : 1,
        'critical_alerts' => isset($_POST['critical_alerts']) ? (int)$_POST['critical_alerts'] : 1,
        'new_submissions' => isset($_POST['new_submissions']) ? (int)$_POST['new_submissions'] : 1,
        'weekly_reports' => isset($_POST['weekly_reports']) ? (int)$_POST['weekly_reports'] : 0,
        'items_per_page' => isset($_POST['items_per_page']) ? (int)$_POST['items_per_page'] : 10,
        'date_format' => isset($_POST['date_format']) ? $_POST['date_format'] : 'MM/DD/YYYY'
    ];

    // Convert to JSON
    $preferences_json = json_encode($preferences);

    // Check if user preferences already exist
    $stmt = $conn->prepare("SELECT setting_id FROM tbl_system_settings WHERE setting_key = ?");
    $setting_key = "user_preferences_{$user_id}";
    $stmt->execute([$setting_key]);

    if ($stmt->fetch()) {
        // Update existing preferences
        $stmt = $conn->prepare("UPDATE tbl_system_settings SET setting_value = ? WHERE setting_key = ?");
        $stmt->execute([$preferences_json, $setting_key]);
    } else {
        // Insert new preferences
        $stmt = $conn->prepare("INSERT INTO tbl_system_settings (setting_key, setting_value, setting_type) VALUES (?, ?, 'json')");
        $stmt->execute([$setting_key, $preferences_json]);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Preferences saved successfully'
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to save preferences: ' . $e->getMessage()
    ]);
}
?>