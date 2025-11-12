<?php
session_start();
require_once '../../../config/db.php';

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
    
    // Get and validate POST data
    $concern_type = $_POST['concern_type'] ?? '';
    $concern_title = $_POST['concern_title'] ?? null;
    $description = $_POST['description'] ?? '';
    $urgency = $_POST['urgency'] ?? 'Medium';
    $preferred_response = $_POST['preferred_response'] ?? 'Face-to-face';
    
    // Validation
    if (empty($concern_type) || empty($description)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
        exit;
    }
    
    if (strlen($description) < 20) {
        echo json_encode(['success' => false, 'message' => 'Description must be at least 20 characters']);
        exit;
    }
    
    // Validate concern type
    $valid_types = ['Academic', 'Personal', 'Social', 'Family', 'Financial', 'Mental Health', 'Career', 'Relationship', 'Others'];
    if (!in_array($concern_type, $valid_types)) {
        echo json_encode(['success' => false, 'message' => 'Invalid concern type']);
        exit;
    }
    
    // Validate urgency
    $valid_urgencies = ['Low', 'Medium', 'High', 'Critical'];
    if (!in_array($urgency, $valid_urgencies)) {
        echo json_encode(['success' => false, 'message' => 'Invalid urgency level']);
        exit;
    }
    
    // Validate preferred response
    $valid_responses = ['Chat', 'Call', 'Face-to-face', 'Email'];
    if (!in_array($preferred_response, $valid_responses)) {
        echo json_encode(['success' => false, 'message' => 'Invalid preferred response']);
        exit;
    }
    
    // Insert concern
    $sql = "INSERT INTO tbl_student_concerns 
            (student_id, concern_type, concern_title, description, urgency, preferred_response, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'Pending')";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $student_id,
        $concern_type,
        $concern_title,
        $description,
        $urgency,
        $preferred_response
    ]);
    
    $concern_id = $conn->lastInsertId();
    
    // Create notification for admins if critical or high urgency
    if ($urgency === 'Critical' || $urgency === 'High') {
        // Get student name
        $stmt = $conn->prepare("SELECT CONCAT(u.first_name, ' ', u.last_name) as name, s.student_number 
                                FROM tbl_users u 
                                JOIN tbl_students s ON u.user_id = s.user_id 
                                WHERE u.user_id = ?");
        $stmt->execute([$user_id]);
        $student_info = $stmt->fetch();
        
        // Get all admin users
        $stmt = $conn->query("SELECT user_id FROM tbl_users WHERE role = 'admin'");
        $admins = $stmt->fetchAll();
        
        // Create notification for each admin
        foreach ($admins as $admin) {
            $title = $urgency === 'Critical' ? "CRITICAL: Student Concern" : "High Priority Student Concern";
            $message = "{$student_info['name']} ({$student_info['student_number']}) submitted a {$urgency} priority {$concern_type} concern";
            $priority = $urgency === 'Critical' ? 'urgent' : 'high';
            
            $stmt = $conn->prepare("
                INSERT INTO tbl_notifications 
                (user_id, title, message, type, related_to, related_id, priority) 
                VALUES (?, ?, ?, 'warning', 'concern', ?, ?)
            ");
            $stmt->execute([$admin['user_id'], $title, $message, $concern_id, $priority]);
        }
    }
    
    // Success response
    $response_message = "Your concern has been submitted successfully. ";
    
    switch($urgency) {
        case 'Critical':
            $response_message .= "Due to the critical nature, a counselor will contact you as soon as possible.";
            break;
        case 'High':
            $response_message .= "A counselor will review your concern with high priority.";
            break;
        case 'Medium':
            $response_message .= "A counselor will review your concern within 24-48 hours.";
            break;
        case 'Low':
            $response_message .= "A counselor will review your concern within 2-3 business days.";
            break;
    }
    
    echo json_encode([
        'success' => true,
        'message' => $response_message,
        'concern_id' => $concern_id
    ]);
    
} catch (PDOException $e) {
    error_log("Database error in submit_concern: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred. Please try again later.'
    ]);
}
?>