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
$counselor_name = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];

// Get form data
$incident_id = $_POST['incident_id'] ?? null;
$student_id = $_POST['student_id'] ?? '';
$incident_type = $_POST['incident_type'] ?? '';
$incident_category = $_POST['incident_category'] ?? '';
$incident_date = $_POST['incident_date'] ?? '';
$incident_time = $_POST['incident_time'] ?? '';
$incident_location = $_POST['incident_location'] ?? '';
$description = $_POST['description'] ?? '';
$action_taken = $_POST['action_taken'] ?? '';
$witnesses = $_POST['witnesses'] ?? '';
$remarks = $_POST['remarks'] ?? '';
$status = $_POST['status'] ?? 'Draft';

try {
    if ($incident_id) {
        // Update existing incident
        $stmt = $conn->prepare("
            UPDATE tbl_incidents SET
                student_id = ?,
                incident_type = ?,
                incident_category = ?,
                incident_date = ?,
                incident_time = ?,
                incident_location = ?,
                description = ?,
                action_taken = ?,
                witnesses = ?,
                remarks = ?,
                status = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE incident_id = ? AND counselor_id = ?
        ");
        
        $stmt->execute([
            $student_id,
            $incident_type,
            $incident_category,
            $incident_date,
            $incident_time,
            $incident_location,
            $description,
            $action_taken,
            $witnesses,
            $remarks,
            $status,
            $incident_id,
            $counselor_id
        ]);

        $message = 'Incident report updated successfully';
    } else {
        // Create new incident
        $stmt = $conn->prepare("
            INSERT INTO tbl_incidents (
                student_id,
                counselor_id,
                incident_type,
                incident_category,
                incident_date,
                incident_time,
                incident_location,
                description,
                action_taken,
                witnesses,
                remarks,
                prepared_by,
                status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $student_id,
            $counselor_id,
            $incident_type,
            $incident_category,
            $incident_date,
            $incident_time,
            $incident_location,
            $description,
            $action_taken,
            $witnesses,
            $remarks,
            $counselor_name,
            $status
        ]);

        $message = 'Incident report created successfully';
    }

    echo json_encode([
        'success' => true,
        'message' => $message
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>