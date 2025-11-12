<?php
/**
 * Update Incident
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
    // Validate required fields
    if (empty($_POST['incident_id']) || empty($_POST['student_id']) || 
        empty($_POST['counselor_id']) || empty($_POST['incident_type']) || 
        empty($_POST['incident_category']) || empty($_POST['incident_date']) || 
        empty($_POST['description'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Please fill all required fields'
        ]);
        exit;
    }

    $conn->beginTransaction();

    // Update incident
    $sql = "UPDATE tbl_incidents SET
                student_id = ?,
                counselor_id = ?,
                incident_type = ?,
                incident_category = ?,
                description = ?,
                incident_date = ?,
                incident_time = ?,
                incident_location = ?,
                action_taken = ?,
                witnesses = ?,
                remarks = ?,
                status = ?
            WHERE incident_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $_POST['student_id'],
        $_POST['counselor_id'],
        $_POST['incident_type'],
        $_POST['incident_category'],
        $_POST['description'],
        $_POST['incident_date'],
        $_POST['incident_time'] ?? null,
        $_POST['incident_location'] ?? null,
        $_POST['action_taken'] ?? null,
        $_POST['witnesses'] ?? null,
        $_POST['remarks'] ?? null,
        $_POST['status'] ?? 'Submitted',
        $_POST['incident_id']
    ]);

    // Delete existing persons involved
    $stmt = $conn->prepare("DELETE FROM tbl_incident_persons_involved WHERE incident_id = ?");
    $stmt->execute([$_POST['incident_id']]);

    // Insert updated persons involved
    if (isset($_POST['person_name']) && is_array($_POST['person_name'])) {
        $sqlPerson = "INSERT INTO tbl_incident_persons_involved (
                        incident_id, 
                        person_type, 
                        person_name, 
                        year_section, 
                        role_in_incident
                      ) VALUES (?, ?, ?, ?, ?)";
        
        $stmtPerson = $conn->prepare($sqlPerson);

        foreach ($_POST['person_name'] as $index => $name) {
            if (!empty($name)) {
                $stmtPerson->execute([
                    $_POST['incident_id'],
                    $_POST['person_type'][$index] ?? 'Other',
                    $name,
                    $_POST['person_year_section'][$index] ?? null,
                    $_POST['person_role'][$index] ?? 'Other'
                ]);
            }
        }
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Incident updated successfully'
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update incident: ' . $e->getMessage()
    ]);
}
?>