<?php
require_once '../config/db.php';

header('Content-Type: application/json');

$email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);

if (!$email) {
    echo json_encode(['exists' => false]);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM tbl_users WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $count = $stmt->fetchColumn();
    
    echo json_encode(['exists' => $count > 0]);
    
} catch (PDOException $e) {
    echo json_encode(['exists' => false]);
}
?>