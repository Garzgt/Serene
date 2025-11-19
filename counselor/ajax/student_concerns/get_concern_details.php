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

$concern_id = $_POST['concern_id'] ?? 0;

if (empty($concern_id)) {
    echo json_encode(['success' => false, 'message' => 'Concern ID required']);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT 
            sc.*,
            u.first_name,
            u.last_name,
            u.email,
            u.contact_number,
            s.student_number,
            s.course,
            s.year_level,
            s.section
        FROM tbl_student_concerns sc
        INNER JOIN tbl_students s ON sc.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE sc.concern_id = ?
    ");

    $stmt->execute([$concern_id]);
    $data = $stmt->fetch();

    if ($data) {
        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Concern not found'
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>