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
    
    // ============================================
    // ✅ NOTIFY ALL ADMINS (FOR ALL SUBMISSIONS)
    // ============================================
    
    // Get student info
    $stmt = $conn->prepare("
        SELECT 
            CONCAT(u.first_name, ' ', u.last_name) as student_name, 
            s.student_number,
            s.course,
            s.year_level,
            s.section
        FROM tbl_users u 
        JOIN tbl_students s ON u.user_id = s.user_id 
        WHERE u.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $student_info = $stmt->fetch();
    
    // Get all active admin users
    $stmt = $conn->prepare("SELECT user_id FROM tbl_users WHERE role = 'admin' AND status = 'active'");
    $stmt->execute();
    $admins = $stmt->fetchAll();
    
    // ✅ Create notification for each admin based on urgency
    foreach ($admins as $admin) {
        
        // Determine notification details based on urgency
        switch($urgency) {
            case 'Critical':
                $title = "🚨 CRITICAL: Student Concern Submitted";
                $notif_type = 'danger';
                $priority = 'urgent';
                break;
            case 'High':
                $title = "⚠️ High Priority: Student Concern Submitted";
                $notif_type = 'warning';
                $priority = 'high';
                break;
            case 'Medium':
                $title = "📝 New Student Concern Submitted";
                $notif_type = 'info';
                $priority = 'normal';
                break;
            case 'Low':
                $title = "📋 Student Concern Submitted";
                $notif_type = 'info';
                $priority = 'normal';
                break;
            default:
                $title = "📝 New Student Concern Submitted";
                $notif_type = 'info';
                $priority = 'normal';
        }
        
        // Build notification message
        $message = "{$student_info['student_name']} ({$student_info['student_number']}) from {$student_info['course']} {$student_info['year_level']}-{$student_info['section']} submitted a {$urgency} priority {$concern_type} concern";
        
        if ($concern_title) {
            $message .= ": \"{$concern_title}\"";
        }
        
        $message .= ". Preferred response: {$preferred_response}.";
        
        // Insert notification
        $stmt = $conn->prepare("
            INSERT INTO tbl_notifications 
            (user_id, title, message, type, related_to, related_id, priority, created_at) 
            VALUES (?, ?, ?, ?, 'concern', ?, ?, NOW())
        ");
        $stmt->execute([
            $admin['user_id'], 
            $title, 
            $message, 
            $notif_type, 
            $concern_id, 
            $priority
        ]);
    }
    
    // ============================================
    // SUCCESS RESPONSE
    // ============================================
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