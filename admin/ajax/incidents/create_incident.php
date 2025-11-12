<?php
/**
 * Create New Incident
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
    if (empty($_POST['student_id']) || empty($_POST['counselor_id']) || 
        empty($_POST['incident_type']) || empty($_POST['incident_category']) || 
        empty($_POST['incident_date']) || empty($_POST['description'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Please fill all required fields'
        ]);
        exit;
    }

    $conn->beginTransaction();

    // Get admin name for prepared_by
    $stmt = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) as name FROM tbl_users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $admin_name = $stmt->fetch()['name'];

    // Insert incident
    $sql = "INSERT INTO tbl_incidents (
                student_id, 
                counselor_id, 
                incident_type, 
                incident_category,
                description, 
                incident_date, 
                incident_time,
                incident_location,
                action_taken, 
                witnesses,
                remarks,
                prepared_by, 
                status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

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
        $admin_name,
        $_POST['status'] ?? 'Submitted'
    ]);

    $incident_id = $conn->lastInsertId();

    // Insert persons involved (if any)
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
                    $incident_id,
                    $_POST['person_type'][$index] ?? 'Other',
                    $name,
                    $_POST['person_year_section'][$index] ?? null,
                    $_POST['person_role'][$index] ?? 'Other'
                ]);
            }
        }
    }

    // Create notification for counselor
    $notifSql = "INSERT INTO tbl_notifications (
                    user_id, 
                    title, 
                    message, 
                    type, 
                    related_to, 
                    related_id
                 ) VALUES (?, ?, ?, ?, ?, ?)";
    
    $stmtNotif = $conn->prepare($notifSql);
    
    // Get counselor user_id
    $stmt = $conn->prepare("SELECT user_id FROM tbl_counselors WHERE counselor_id = ?");
    $stmt->execute([$_POST['counselor_id']]);
    $counselor_user_id = $stmt->fetch()['user_id'];

    $stmtNotif->execute([
        $counselor_user_id,
        'New Incident Assigned',
        'A new incident has been assigned to you by admin.',
        'info',
        'incident',
        $incident_id
    ]);

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Incident created successfully',
        'incident_id' => $incident_id
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create incident: ' . $e->getMessage()
    ]);
}
?>