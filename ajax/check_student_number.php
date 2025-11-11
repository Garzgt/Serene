<?php
require_once '../config/db.php';

header('Content-Type: application/json');

$student_number = trim($_POST['student_number'] ?? '');

if (empty($student_number)) {
    echo json_encode(['exists' => false]);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM tbl_students WHERE student_number = :student_number");
    $stmt->execute([':student_number' => $student_number]);
    $count = $stmt->fetchColumn();
    
    echo json_encode(['exists' => $count > 0]);
    
} catch (PDOException $e) {
    echo json_encode(['exists' => false]);
}
?>