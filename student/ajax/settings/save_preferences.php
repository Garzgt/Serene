<?php
/**
 * Save Preferences - Student Settings
 * (Simple version - stores in session or database)
 */

require_once '../../../config/db.php';
session_start();

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// For now, just store in session
// In production, you might want to add a preferences table
$_SESSION['preferences'] = [
    'notif_appointments' => isset($_POST['notif_appointments']) && $_POST['notif_appointments'] === 'true',
    'notif_concerns' => isset($_POST['notif_concerns']) && $_POST['notif_concerns'] === 'true',
    'notif_mental_health' => isset($_POST['notif_mental_health']) && $_POST['notif_mental_health'] === 'true',
    'notif_announcements' => isset($_POST['notif_announcements']) && $_POST['notif_announcements'] === 'true'
];

echo json_encode([
    'success' => true,
    'message' => 'Preferences saved successfully',
    'preferences' => $_SESSION['preferences']
]);
?>