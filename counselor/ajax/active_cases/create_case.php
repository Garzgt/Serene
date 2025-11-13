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

$counselor_id = $_SESSION['counselor_id'] ?? 0;

// Get form data
$student_id = $_POST['student_id'] ?? '';
$case_type = $_POST['case_type'] ?? '';
$case_title = $_POST['case_title'] ?? '';
$severity = $_POST['severity'] ?? '';
$status = $_POST['status'] ?? 'Active';
$case_description = $_POST['case_description'] ?? '';
$intervention_plan = $_POST['intervention_plan'] ?? '';
$goals = $_POST['goals'] ?? '';
$next_session_date = $_POST['next_session_date'] ?? null;

// Generate case number
$case_number = 'CASE-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

try {
    $stmt = $conn->prepare("
        INSERT INTO tbl_active_cases (
            student_id,
            counselor_id,
            case_number,
            case_title,
            case_type,
            case_description,
            severity,
            progress,
            intervention_plan,
            goals,
            status,
            next_session_date,
            last_update
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $student_id,
        $counselor_id,
        $case_number,
        $case_title,
        $case_type,
        $case_description,
        $severity,
        '', // Initial progress empty
        $intervention_plan,
        $goals,
        $status,
        $next_session_date
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Case created successfully',
        'case_number' => $case_number
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>