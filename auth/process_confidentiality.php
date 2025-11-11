<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in and is a student
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Check if agree parameter is sent
if (!isset($_POST['agree']) || $_POST['agree'] !== 'true') {
    echo json_encode(['success' => false, 'message' => 'Agreement not confirmed']);
    exit;
}

// Include database
require_once '../config/db.php';

try {
    // Update student's confidentiality agreement status
    $sql = "UPDATE tbl_students 
            SET agreed_to_confidentiality = TRUE, 
                confidentiality_agreed_at = NOW() 
            WHERE student_id = :student_id";
    
    $stmt = $conn->prepare($sql);
    $result = $stmt->execute([':student_id' => $_SESSION['student_id']]);
    
    if ($result) {
        // Update session
        $_SESSION['agreed_to_confidentiality'] = true;
        
        // Log the agreement
        $auditSql = "INSERT INTO tbl_audit_logs (user_id, action, action_type, ip_address, user_agent) 
                     VALUES (:user_id, 'Agreed to confidentiality agreement', 'update', :ip, :user_agent)";
        $auditStmt = $conn->prepare($auditSql);
        $auditStmt->execute([
            ':user_id' => $_SESSION['user_id'],
            ':ip' => $_SERVER['REMOTE_ADDR'],
            ':user_agent' => $_SERVER['HTTP_USER_AGENT']
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Agreement recorded successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to record agreement'
        ]);
    }
    
} catch (PDOException $e) {
    error_log("Confidentiality agreement error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
?>