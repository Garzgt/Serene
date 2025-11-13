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

$appointment_id = $_POST['appointment_id'] ?? 0;
$status = $_POST['status'] ?? '';

if (empty($appointment_id) || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Validate status
$valid_statuses = ['Pending', 'Approved', 'Rejected', 'Completed', 'Cancelled', 'No Show'];
if (!in_array($status, $valid_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

try {
    $conn->beginTransaction();

    // Update appointment status
    $stmt = $conn->prepare("UPDATE tbl_appointments SET status = ? WHERE appointment_id = ?");
    $stmt->execute([$status, $appointment_id]);

    // Update specific timestamp based on status
    if ($status === 'Approved') {
        $stmt = $conn->prepare("UPDATE tbl_appointments SET approved_at = NOW() WHERE appointment_id = ?");
        $stmt->execute([$appointment_id]);
    } elseif ($status === 'Completed') {
        $stmt = $conn->prepare("UPDATE tbl_appointments SET completed_at = NOW() WHERE appointment_id = ?");
        $stmt->execute([$appointment_id]);
    } elseif ($status === 'Cancelled') {
        $stmt = $conn->prepare("UPDATE tbl_appointments SET cancelled_at = NOW() WHERE appointment_id = ?");
        $stmt->execute([$appointment_id]);
    }

    // Get student user_id for notification
    $stmt = $conn->prepare("
        SELECT u.user_id, u.first_name
        FROM tbl_appointments a
        INNER JOIN tbl_students s ON a.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE a.appointment_id = ?
    ");
    $stmt->execute([$appointment_id]);
    $student = $stmt->fetch();

    if ($student) {
        // Create notification
        $counselor_name = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
        $title = "Appointment {$status}";
        $message = "Your appointment has been {$status} by {$counselor_name}.";
        
        $stmt = $conn->prepare("
            INSERT INTO tbl_notifications (user_id, title, message, type, related_to, related_id)
            VALUES (?, ?, ?, ?, 'appointment', ?)
        ");
        
        $notificationType = $status === 'Approved' ? 'success' : ($status === 'Rejected' ? 'danger' : 'info');
        $stmt->execute([$student['user_id'], $title, $message, $notificationType, $appointment_id]);
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => "Appointment {$status} successfully"
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>