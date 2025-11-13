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

$assessment_id = $_POST['assessment_id'] ?? 0;

if (empty($assessment_id)) {
    echo json_encode(['success' => false, 'message' => 'Assessment ID required']);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT 
            mha.*,
            u.first_name,
            u.last_name,
            s.student_number,
            s.course,
            s.year_level,
            s.section
        FROM tbl_mental_health_assessments mha
        INNER JOIN tbl_students s ON mha.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE mha.assessment_id = ?
    ");

    $stmt->execute([$assessment_id]);
    $data = $stmt->fetch();

    if ($data) {
        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Assessment not found'
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>