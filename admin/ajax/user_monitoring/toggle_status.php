<?php
/**
 * Toggle User Status (Active/Inactive)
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
    if (!isset($_POST['user_id']) || !isset($_POST['status'])) {
        echo json_encode(['success' => false, 'message' => 'User ID and status required']);
        exit;
    }

    $user_id = $_POST['user_id'];
    $new_status = $_POST['status'];

    // Validate status
    if (!in_array($new_status, ['active', 'inactive', 'suspended'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        exit;
    }

    // Prevent admin from deactivating themselves
    if ($user_id == $_SESSION['user_id'] && $new_status !== 'active') {
        echo json_encode([
            'success' => false,
            'message' => 'You cannot deactivate your own account'
        ]);
        exit;
    }

    // Update user status
    $stmt = $conn->prepare("UPDATE tbl_users SET status = ? WHERE user_id = ?");
    $stmt->execute([$new_status, $user_id]);

    if ($stmt->rowCount() > 0) {
        $action_text = $new_status === 'active' ? 'activated' : 'deactivated';
        
        echo json_encode([
            'success' => true,
            'message' => "User successfully {$action_text}"
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'User not found or no changes made'
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update status: ' . $e->getMessage()
    ]);
}
?>