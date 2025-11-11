<?php
/**
 * Student Search Handler
 * Searches: Concerns, Appointments, Notifications
 */

session_start();

// Security check
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../config/db.php';

// Get search query
$query = isset($_POST['query']) ? trim($_POST['query']) : '';

if (empty($query)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a search term']);
    exit;
}

// Get student_id
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT student_id FROM tbl_students WHERE user_id = ?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

if (!$student) {
    echo json_encode(['success' => false, 'message' => 'Student not found']);
    exit;
}

$student_id = $student['student_id'];
$searchTerm = "%{$query}%";

$results = [
    'concerns' => [],
    'appointments' => [],
    'notifications' => [],
    'total' => 0
];

try {
    // Search Student Concerns
    $stmt = $conn->prepare("
        SELECT 
            concern_id,
            concern_type,
            concern_title,
            description,
            status,
            urgency,
            DATE_FORMAT(submitted_at, '%M %d, %Y') as date
        FROM tbl_student_concerns
        WHERE student_id = ? 
        AND (
            concern_type LIKE ? OR 
            concern_title LIKE ? OR 
            description LIKE ? OR
            status LIKE ?
        )
        ORDER BY submitted_at DESC
        LIMIT 10
    ");
    $stmt->execute([$student_id, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results['concerns'] = $stmt->fetchAll();

    // Search Appointments
    $stmt = $conn->prepare("
        SELECT 
            a.appointment_id,
            a.appointment_type,
            a.reason,
            a.status,
            DATE_FORMAT(a.appointment_date, '%M %d, %Y') as date,
            a.appointment_time,
            CONCAT(u.first_name, ' ', u.last_name) as counselor_name
        FROM tbl_appointments a
        LEFT JOIN tbl_counselors c ON a.counselor_id = c.counselor_id
        LEFT JOIN tbl_users u ON c.user_id = u.user_id
        WHERE a.student_id = ?
        AND (
            a.appointment_type LIKE ? OR
            a.reason LIKE ? OR
            a.status LIKE ?
        )
        ORDER BY a.appointment_date DESC
        LIMIT 10
    ");
    $stmt->execute([$student_id, $searchTerm, $searchTerm, $searchTerm]);
    $results['appointments'] = $stmt->fetchAll();

    // Search Notifications
    $stmt = $conn->prepare("
        SELECT 
            notification_id,
            title,
            message,
            type,
            is_read,
            DATE_FORMAT(created_at, '%M %d, %Y %h:%i %p') as date
        FROM tbl_notifications
        WHERE user_id = (SELECT user_id FROM tbl_students WHERE student_id = ?)
        AND (
            title LIKE ? OR
            message LIKE ?
        )
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$student_id, $searchTerm, $searchTerm]);
    $results['notifications'] = $stmt->fetchAll();

    // Calculate total results
    $results['total'] = count($results['concerns']) + count($results['appointments']) + count($results['notifications']);

    echo json_encode([
        'success' => true,
        'query' => $query,
        'results' => $results
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
?>