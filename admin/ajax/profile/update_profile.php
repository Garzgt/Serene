<?php
/**
 * Update Admin Profile Information
 */
session_start();
require_once '../../../config/db.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Get form data
    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');

    // Validate required fields
    if (empty($first_name) || empty($last_name) || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
        exit;
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit;
    }

    // Check if email already exists (exclude current user)
    $stmt = $conn->prepare("SELECT user_id FROM tbl_users WHERE email = ? AND user_id != ?");
    $stmt->execute([$email, $user_id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already in use by another account']);
        exit;
    }

    // Validate contact number (if provided)
    if (!empty($contact_number)) {
        if (!preg_match('/^09\d{9}$/', $contact_number)) {
            echo json_encode(['success' => false, 'message' => 'Invalid contact number format (must be 09XXXXXXXXX)']);
            exit;
        }
    }

    // Update profile
    $stmt = $conn->prepare("
        UPDATE tbl_users 
        SET first_name = ?, 
            middle_name = ?, 
            last_name = ?, 
            email = ?, 
            contact_number = ?,
            updated_at = CURRENT_TIMESTAMP
        WHERE user_id = ? AND role = 'admin'
    ");
    
    $stmt->execute([
        $first_name,
        $middle_name,
        $last_name,
        $email,
        $contact_number,
        $user_id
    ]);

    // Update session data
    $_SESSION['first_name'] = $first_name;
    $_SESSION['last_name'] = $last_name;
    $_SESSION['email'] = $email;

    echo json_encode([
        'success' => true,
        'message' => 'Profile updated successfully!'
    ]);

} catch (PDOException $e) {
    error_log("Profile Update Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>