<?php
/**
 * Get Single Incident Details
 * SERENE System - Admin
 */

session_start();
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../../config/db.php';

try {
    if (!isset($_GET['incident_id'])) {
        echo json_encode(['success' => false, 'message' => 'Incident ID required']);
        exit;
    }

    $incident_id = $_GET['incident_id'];

    // Get incident details
    $sql = "SELECT 
                i.*,
                CONCAT(u.first_name, ' ', u.last_name) as student_name,
                s.student_number,
                s.student_id,
                CONCAT(uc.first_name, ' ', uc.last_name) as counselor_name,
                c.counselor_id,
                DATE_FORMAT(i.incident_date, '%b %d, %Y') as incident_date_formatted,
                DATE_FORMAT(i.incident_time, '%h:%i %p') as incident_time_formatted,
                DATE_FORMAT(i.created_at, '%b %d, %Y %h:%i %p') as created_at_formatted
            FROM tbl_incidents i
            JOIN tbl_students s ON i.student_id = s.student_id
            JOIN tbl_users u ON s.user_id = u.user_id
            JOIN tbl_counselors c ON i.counselor_id = c.counselor_id
            JOIN tbl_users uc ON c.user_id = uc.user_id
            WHERE i.incident_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$incident_id]);
    $incident = $stmt->fetch();

    if (!$incident) {
        echo json_encode(['success' => false, 'message' => 'Incident not found']);
        exit;
    }

    // Get persons involved
    $sqlPersons = "SELECT * FROM tbl_incident_persons_involved WHERE incident_id = ?";
    $stmtPersons = $conn->prepare($sqlPersons);
    $stmtPersons->execute([$incident_id]);
    $persons = $stmtPersons->fetchAll();

    $incident['persons_involved'] = $persons;

    echo json_encode([
        'success' => true,
        'data' => $incident
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>