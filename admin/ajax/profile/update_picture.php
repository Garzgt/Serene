<?php
/**
 * Update Admin Profile Picture (BLOB)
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
    // Check if file was uploaded
    if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
        exit;
    }

    $file = $_FILES['profile_picture'];

    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, GIF allowed']);
        exit;
    }

    // Validate file size (max 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'File size too large. Maximum 5MB']);
        exit;
    }

    // Read file as binary data
    $imageData = file_get_contents($file['tmp_name']);

    // Update database with BLOB
    $stmt = $conn->prepare("
        UPDATE tbl_users 
        SET profile_picture_blob = ?,
            updated_at = CURRENT_TIMESTAMP
        WHERE user_id = ? AND role = 'admin'
    ");
    
    $stmt->execute([$imageData, $user_id]);

    // Return base64 encoded image for immediate display
    $base64Image = 'data:' . $mimeType . ';base64,' . base64_encode($imageData);

    echo json_encode([
        'success' => true,
        'message' => 'Profile picture updated successfully!',
        'image_data' => $base64Image
    ]);

} catch (PDOException $e) {
    error_log("Profile Picture Update Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
} catch (Exception $e) {
    error_log("Profile Picture Update Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while uploading']);
}
?>