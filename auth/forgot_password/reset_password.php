<?php
session_start();
header('Content-Type: application/json');

require_once '../../config/db.php';

$new_password = trim($_POST['new_password'] ?? '');

// Check if code was verified
if (!isset($_SESSION['reset_code_verified']) || !$_SESSION['reset_code_verified']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please verify code first.']);
    exit;
}

if (!isset($_SESSION['reset_user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Session error. Please start over.']);
    exit;
}

// Validate password
if (empty($new_password)) {
    echo json_encode(['success' => false, 'message' => 'Password is required']);
    exit;
}

if (strlen($new_password) < 8) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
    exit;
}

if (!preg_match('/[A-Z]/', $new_password)) {
    echo json_encode(['success' => false, 'message' => 'Password must contain at least one uppercase letter']);
    exit;
}

if (!preg_match('/[a-z]/', $new_password)) {
    echo json_encode(['success' => false, 'message' => 'Password must contain at least one lowercase letter']);
    exit;
}

if (!preg_match('/[0-9]/', $new_password)) {
    echo json_encode(['success' => false, 'message' => 'Password must contain at least one number']);
    exit;
}

// Hash password
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

// Update database
try {
    $stmt = $conn->prepare("UPDATE tbl_users SET password = ?, updated_at = NOW() WHERE user_id = ?");
    $result = $stmt->execute([$hashed_password, $_SESSION['reset_user_id']]);
    
    if ($result) {
        // Clear reset session data
        unset(
            $_SESSION['reset_code'],
            $_SESSION['reset_email'],
            $_SESSION['reset_user_id'],
            $_SESSION['reset_expiry'],
            $_SESSION['reset_attempts'],
            $_SESSION['reset_code_verified']
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'Password reset successfully!'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update password']);
    }
    
} catch (PDOException $e) {
    error_log("Password reset error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>