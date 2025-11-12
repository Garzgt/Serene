<?php
/**
 * Update Account Information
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
    // Validate required fields
    if (empty($_POST['first_name']) || empty($_POST['last_name']) || empty($_POST['email'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Please fill all required fields'
        ]);
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name'] ?? '');
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $contact_number = trim($_POST['contact_number'] ?? '');

    // Check if email already exists for other users
    $stmt = $conn->prepare("SELECT user_id FROM tbl_users WHERE email = ? AND user_id != ?");
    $stmt->execute([$email, $user_id]);
    if ($stmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'Email address already in use by another account'
        ]);
        exit;
    }

    // Update user account
    $sql = "UPDATE tbl_users 
            SET first_name = ?,
                middle_name = ?,
                last_name = ?,
                email = ?,
                contact_number = ?
            WHERE user_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $first_name,
        $middle_name,
        $last_name,
        $email,
        $contact_number,
        $user_id
    ]);

    if ($stmt->rowCount() > 0) {
        // Update session variables
        $_SESSION['first_name'] = $first_name;
        $_SESSION['last_name'] = $last_name;
        $_SESSION['email'] = $email;

        echo json_encode([
            'success' => true,
            'message' => 'Account information updated successfully',
            'updated_name' => true
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'message' => 'No changes were made'
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update account: ' . $e->getMessage()
    ]);
}
?>