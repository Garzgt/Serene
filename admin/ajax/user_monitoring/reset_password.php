<?php
/**
 * Reset User Password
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
    if (!isset($_POST['user_id']) || !isset($_POST['password'])) {
        echo json_encode(['success' => false, 'message' => 'User ID and password required']);
        exit;
    }

    $user_id = $_POST['user_id'];
    $new_password = $_POST['password'];

    // Validate password length
    if (strlen($new_password) < 6) {
        echo json_encode([
            'success' => false,
            'message' => 'Password must be at least 6 characters'
        ]);
        exit;
    }

    // Hash the new password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

    // Update password
    $stmt = $conn->prepare("UPDATE tbl_users SET password = ? WHERE user_id = ?");
    $stmt->execute([$hashed_password, $user_id]);

    if ($stmt->rowCount() > 0) {
        // Get user info for notification
        $stmt = $conn->prepare("SELECT email, CONCAT(first_name, ' ', last_name) as name FROM tbl_users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        // Create notification for the user
        $notifSql = "INSERT INTO tbl_notifications (
                        user_id, 
                        title, 
                        message, 
                        type, 
                        priority
                     ) VALUES (?, ?, ?, ?, ?)";
        
        $stmtNotif = $conn->prepare($notifSql);
        $stmtNotif->execute([
            $user_id,
            'Password Reset',
            'Your password has been reset by an administrator. Please login with your new password.',
            'warning',
            'high'
        ]);

        echo json_encode([
            'success' => true,
            'message' => "Password reset successfully for {$user['name']}"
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
        'message' => 'Failed to reset password: ' . $e->getMessage()
    ]);
}
?>