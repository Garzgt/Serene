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

$incident_id = $_POST['incident_id'] ?? 0;

if (empty($incident_id)) {
    echo json_encode(['success' => false, 'message' => 'Incident ID required']);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT 
            i.*,
            u.first_name,
            u.last_name,
            u.email,
            u.contact_number,
            s.student_id,
            s.student_number,
            s.course,
            s.year_level,
            s.section
        FROM tbl_incidents i
        INNER JOIN tbl_students s ON i.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE i.incident_id = ?
    ");

    $stmt->execute([$incident_id]);
    $data = $stmt->fetch();

    if ($data) {
        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Incident not found'
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>