<?php
/**
 * Get User Preferences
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
    $setting_key = "user_preferences_{$user_id}";

    // Get preferences from database
    $stmt = $conn->prepare("SELECT setting_value FROM tbl_system_settings WHERE setting_key = ?");
    $stmt->execute([$setting_key]);
    $result = $stmt->fetch();

    if ($result) {
        $preferences = json_decode($result['setting_value'], true);
        
        echo json_encode([
            'success' => true,
            'data' => $preferences
        ]);
    } else {
        // Return default preferences
        echo json_encode([
            'success' => true,
            'data' => [
                'email_notifications' => 1,
                'critical_alerts' => 1,
                'new_submissions' => 1,
                'weekly_reports' => 0,
                'items_per_page' => 10,
                'date_format' => 'MM/DD/YYYY'
            ]
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load preferences: ' . $e->getMessage()
    ]);
}
?>