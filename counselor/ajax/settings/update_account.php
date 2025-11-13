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

// Get form data
$first_name = $_POST['first_name'] ?? '';
$last_name = $_POST['last_name'] ?? '';
$middle_name = $_POST['middle_name'] ?? '';
$contact_number = $_POST['contact_number'] ?? '';
$specialization = $_POST['specialization'] ?? '';
$position = $_POST['position'] ?? '';
$office_location = $_POST['office_location'] ?? '';

// Validate required fields
if (empty($first_name) || empty($last_name)) {
    echo json_encode([
        'success' => false,
        'message' => 'First name and last name are required'
    ]);
    exit;
}

try {
    $conn->beginTransaction();

    // Update tbl_users
    $stmt = $conn->prepare("
        UPDATE tbl_users 
        SET first_name = ?,
            last_name = ?,
            middle_name = ?,
            contact_number = ?,
            updated_at = CURRENT_TIMESTAMP
        WHERE user_id = ?
    ");
    
    $stmt->execute([
        $first_name,
        $last_name,
        $middle_name,
        $contact_number,
        $user_id
    ]);

    // Update tbl_counselors
    $stmt = $conn->prepare("
        UPDATE tbl_counselors 
        SET specialization = ?,
            position = ?,
            office_location = ?,
            updated_at = CURRENT_TIMESTAMP
        WHERE user_id = ?
    ");
    
    $stmt->execute([
        $specialization,
        $position,
        $office_location,
        $user_id
    ]);

    $conn->commit();

    // Update session
    $_SESSION['first_name'] = $first_name;
    $_SESSION['last_name'] = $last_name;

    echo json_encode([
        'success' => true,
        'message' => 'Account updated successfully',
        'updated_name' => true
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>