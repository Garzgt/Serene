<?php
/**
 * Cancel Appointment
 */

session_start();
header('Content-Type: application/json');

require_once '../../../config/db.php';

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit;
}

// Validate input
if (!isset($_POST['appointment_id']) || empty($_POST['appointment_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Appointment ID is required'
    ]);
    exit;
}

$appointment_id = filter_var($_POST['appointment_id'], FILTER_VALIDATE_INT);
$cancellation_reason = isset($_POST['cancellation_reason']) ? trim($_POST['cancellation_reason']) : null;

if (!$appointment_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid appointment ID'
    ]);
    exit;
}

try {
    $conn->beginTransaction();
    
    // Get student_id
    $stmt = $conn->prepare("SELECT student_id FROM tbl_students WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $student_data = $stmt->fetch();
    
    if (!$student_data) {
        $conn->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Student record not found'
        ]);
        exit;
    }
    
    $student_id = $student_data['student_id'];
    
    // Check if appointment exists and belongs to student
    $stmt = $conn->prepare("
        SELECT appointment_id, status, counselor_id 
        FROM tbl_appointments 
        WHERE appointment_id = ? AND student_id = ?
    ");
    $stmt->execute([$appointment_id, $student_id]);
    $appointment = $stmt->fetch();
    
    if (!$appointment) {
        $conn->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Appointment not found'
        ]);
        exit;
    }
    
    // Check if appointment can be cancelled
    if (!in_array($appointment['status'], ['Pending', 'Approved'])) {
        $conn->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Only pending or approved appointments can be cancelled'
        ]);
        exit;
    }
    
    // Update appointment status
    $stmt = $conn->prepare("
        UPDATE tbl_appointments 
        SET status = 'Cancelled',
            cancellation_reason = ?,
            cancelled_at = NOW(),
            updated_at = NOW()
        WHERE appointment_id = ?
    ");
    
    $stmt->execute([$cancellation_reason, $appointment_id]);
    
    // Send notification to counselor (if assigned)
    if ($appointment['counselor_id']) {
        $stmt = $conn->prepare("SELECT user_id FROM tbl_counselors WHERE counselor_id = ?");
        $stmt->execute([$appointment['counselor_id']]);
        $counselor = $stmt->fetch();
        
        if ($counselor) {
            $student_name = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
            
            $stmt = $conn->prepare("
                INSERT INTO tbl_notifications 
                (user_id, title, message, type, related_to, related_id, priority, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $counselor['user_id'],
                'Appointment Cancelled',
                "Student {$student_name} has cancelled their appointment (ID: #{$appointment_id})." . 
                ($cancellation_reason ? " Reason: {$cancellation_reason}" : ""),
                'warning',
                'appointment',
                $appointment_id,
                'normal'
            ]);
        }
    }
    
    // Send notification to admin
    $stmt = $conn->query("SELECT user_id FROM tbl_users WHERE role = 'admin' AND status = 'active'");
    $admins = $stmt->fetchAll();
    
    foreach ($admins as $admin) {
        $student_name = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
        
        $stmt = $conn->prepare("
            INSERT INTO tbl_notifications 
            (user_id, title, message, type, related_to, related_id, priority, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $admin['user_id'],
            'Appointment Cancelled by Student',
            "Student {$student_name} cancelled appointment #{$appointment_id}." .
            ($cancellation_reason ? " Reason: {$cancellation_reason}" : ""),
            'info',
            'appointment',
            $appointment_id,
            'normal'
        ]);
    }
    
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Appointment cancelled successfully'
    ]);
    
} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Failed to cancel appointment'
    ]);
}
?>