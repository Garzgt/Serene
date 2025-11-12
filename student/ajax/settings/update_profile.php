<?php
/**
 * Update Profile - Student Settings
 */

require_once '../../../config/db.php';
session_start();

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Get student_id
    $stmt = $conn->prepare("SELECT student_id FROM tbl_students WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $student = $stmt->fetch();
    
    if (!$student) {
        echo json_encode(['success' => false, 'message' => 'Student record not found']);
        exit;
    }
    
    $student_id = $student['student_id'];
    
    // Update user table
    $stmt = $conn->prepare("
        UPDATE tbl_users 
        SET contact_number = ? 
        WHERE user_id = ?
    ");
    $stmt->execute([
        $_POST['contact_number'] ?? null,
        $user_id
    ]);
    
    // Update student table
    $stmt = $conn->prepare("
        UPDATE tbl_students 
        SET 
            date_of_birth = ?,
            gender = ?,
            address = ?,
            city = ?,
            province = ?,
            zip_code = ?,
            emergency_contact_name = ?,
            emergency_contact_number = ?,
            emergency_contact_relationship = ?,
            parent_guardian_name = ?,
            parent_guardian_contact = ?
        WHERE student_id = ?
    ");
    
    $stmt->execute([
        $_POST['date_of_birth'] ?? null,
        $_POST['gender'] ?? null,
        $_POST['address'] ?? null,
        $_POST['city'] ?? null,
        $_POST['province'] ?? null,
        $_POST['zip_code'] ?? null,
        $_POST['emergency_contact_name'] ?? null,
        $_POST['emergency_contact_number'] ?? null,
        $_POST['emergency_contact_relationship'] ?? null,
        $_POST['parent_guardian_name'] ?? null,
        $_POST['parent_guardian_contact'] ?? null,
        $student_id
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Profile updated successfully'
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>