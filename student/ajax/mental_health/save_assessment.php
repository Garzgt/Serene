<?php
session_start();
require_once '../../../config/db.php';

header('Content-Type: application/json');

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
        echo json_encode(['success' => false, 'message' => 'Student not found']);
        exit;
    }
    
    $student_id = $student['student_id'];
    
    // Get POST data
    $type = $_POST['type'] ?? '';
    $score = intval($_POST['score'] ?? 0);
    $severity = $_POST['severity'] ?? '';
    $send_to_counselor = $_POST['send_to_counselor'] ?? 0;
    
    // Validate
    if (!in_array($type, ['PHQ-9', 'GAD-7'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid assessment type']);
        exit;
    }
    
    // Prepare question values
    $q1 = intval($_POST['q1'] ?? 0);
    $q2 = intval($_POST['q2'] ?? 0);
    $q3 = intval($_POST['q3'] ?? 0);
    $q4 = intval($_POST['q4'] ?? 0);
    $q5 = intval($_POST['q5'] ?? 0);
    $q6 = intval($_POST['q6'] ?? 0);
    $q7 = intval($_POST['q7'] ?? 0);
    $q8 = ($type === 'PHQ-9') ? intval($_POST['q8'] ?? 0) : null;
    $q9 = ($type === 'PHQ-9') ? intval($_POST['q9'] ?? 0) : null;
    
    // Insert assessment
    $sql = "INSERT INTO tbl_mental_health_assessments 
            (student_id, assessment_type, q1, q2, q3, q4, q5, q6, q7, q8, q9, 
             total_score, severity_level, sent_to_counselor) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $student_id, $type, $q1, $q2, $q3, $q4, $q5, $q6, $q7, $q8, $q9,
        $score, $severity, $send_to_counselor
    ]);
    
    $assessment_id = $conn->lastInsertId();
    
    // If sent to counselor and score is concerning, create notification
    if ($send_to_counselor && $score >= 10) {
        // Get admin users
        $stmt = $conn->prepare("SELECT user_id FROM tbl_users WHERE role = 'admin'");
        $stmt->execute();
        $admins = $stmt->fetchAll();
        
        // Create notification for each admin
        foreach ($admins as $admin) {
            $title = "Critical Mental Health Assessment";
            $message = "Student requires immediate attention - $type score: $score ($severity)";
            
            $stmt = $conn->prepare("
                INSERT INTO tbl_notifications 
                (user_id, title, message, type, related_to, related_id, priority) 
                VALUES (?, ?, ?, 'danger', 'assessment', ?, 'urgent')
            ");
            $stmt->execute([$admin['user_id'], $title, $message, $assessment_id]);
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Assessment saved successfully',
        'assessment_id' => $assessment_id
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>