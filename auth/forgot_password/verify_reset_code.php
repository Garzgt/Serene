<?php
session_start();
header('Content-Type: application/json');

$code = trim($_POST['code'] ?? '');

// Check if session has reset data
if (!isset($_SESSION['reset_code']) || !isset($_SESSION['reset_email'])) {
    echo json_encode(['success' => false, 'message' => 'Session expired. Please start over.']);
    exit;
}

// Check expiry
if (time() > $_SESSION['reset_expiry']) {
    unset($_SESSION['reset_code'], $_SESSION['reset_email'], $_SESSION['reset_expiry']);
    echo json_encode(['success' => false, 'message' => 'Code has expired. Please request a new one.']);
    exit;
}

// Check attempts
if (!isset($_SESSION['reset_attempts'])) {
    $_SESSION['reset_attempts'] = 0;
}

if ($_SESSION['reset_attempts'] >= 5) {
    unset($_SESSION['reset_code'], $_SESSION['reset_email'], $_SESSION['reset_expiry']);
    echo json_encode(['success' => false, 'message' => 'Too many failed attempts. Please request a new code.']);
    exit;
}

// Verify code
if ($code !== $_SESSION['reset_code']) {
    $_SESSION['reset_attempts']++;
    $remaining = 5 - $_SESSION['reset_attempts'];
    echo json_encode(['success' => false, 'message' => "Invalid code. {$remaining} attempts remaining."]);
    exit;
}

// Code is valid
$_SESSION['reset_code_verified'] = true;
echo json_encode(['success' => true, 'message' => 'Code verified successfully']);
?>