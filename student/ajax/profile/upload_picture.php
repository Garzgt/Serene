<?php
/**
 * Upload Profile Picture - Student
 * Stores image as BLOB in database
 */

require_once '../../../config/db.php';
session_start();

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Check if file was uploaded
if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit;
}

$user_id = $_SESSION['user_id'];
$file = $_FILES['profile_picture'];

// Validate file type
$allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
$fileType = $file['type'];

if (!in_array($fileType, $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and GIF allowed']);
    exit;
}

// Validate file size (max 2MB)
if ($file['size'] > 2 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'File size must be less than 2MB']);
    exit;
}

try {
    // Read file content
    $imageData = file_get_contents($file['tmp_name']);
    
    if ($imageData === false) {
        echo json_encode(['success' => false, 'message' => 'Failed to read image file']);
        exit;
    }
    
    // Update database with BLOB
    $stmt = $conn->prepare("
        UPDATE tbl_users 
        SET profile_picture_blob = ?,
            profile_picture = ?
        WHERE user_id = ?
    ");
    
    $fileName = 'profile_' . $user_id . '_' . time() . '.jpg';
    
    $stmt->execute([
        $imageData,  // BLOB data
        $fileName,   // File name reference
        $user_id
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Profile picture updated successfully'
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>