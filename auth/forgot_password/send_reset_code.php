<?php
session_start();
header('Content-Type: application/json');

// Include database
require_once '../../config/db.php';

// Check if $conn exists
if (!isset($conn)) {
    echo json_encode(['success' => false, 'message' => 'Database connection error']);
    exit;
}

$email = trim($_POST['email'] ?? '');

// Validate email
if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Email is required']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

if (!str_ends_with($email, '@pampangastateu.edu.ph')) {
    echo json_encode(['success' => false, 'message' => 'Must use PamSU email']);
    exit;
}

// Check if email exists in database
try {
    $stmt = $conn->prepare("SELECT user_id, first_name, role FROM tbl_users WHERE email = ? AND status = 'active'");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Email not found or account is inactive']);
        exit;
    }
    
    // Only allow students to reset password (optional - remove if all roles can reset)
    if ($user['role'] !== 'student') {
        echo json_encode(['success' => false, 'message' => 'Password reset is only available for students. Please contact admin.']);
        exit;
    }
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
    exit;
}

// Generate 6-digit code
$reset_code = sprintf("%06d", mt_rand(0, 999999));

// Store in session
$_SESSION['reset_code'] = $reset_code;
$_SESSION['reset_email'] = $email;
$_SESSION['reset_user_id'] = $user['user_id'];
$_SESSION['reset_expiry'] = time() + (10 * 60); // 10 minutes
$_SESSION['reset_attempts'] = 0;

error_log("Reset Code Generated: " . $reset_code . " for " . $email);

// Send email via Brevo
$apiKey = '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';
$senderEmail = 'nochesky711@gmail.com';
$senderName = 'SERENE System - PamSU';

$htmlContent = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #800000 0%, #5C0000 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
        .header h1 { margin: 0; font-size: 28px; }
        .content { background: #ffffff; padding: 30px; border: 1px solid #e0e0e0; border-radius: 0 0 10px 10px; }
        .verification-box { background: #f8f9fa; border: 2px dashed #800000; border-radius: 8px; padding: 20px; text-align: center; margin: 25px 0; }
        .code { font-size: 32px; font-weight: bold; color: #800000; letter-spacing: 5px; margin: 10px 0; }
        .footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #e0e0e0; color: #666; font-size: 12px; }
        .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 10px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>🔐 SERENE System</h1>
            <p>Password Reset Request</p>
        </div>
        <div class='content'>
            <h2>Hello, {$user['first_name']}! 👋</h2>
            <p>We received a request to reset your password. Use the code below to proceed:</p>
            
            <div class='verification-box'>
                <p style='margin: 0 0 10px 0; font-size: 14px; color: #666;'>
                    Your password reset code is:
                </p>
                <div class='code'>{$reset_code}</div>
                <p style='margin: 10px 0 0 0; font-size: 12px; color: #999;'>
                    Valid for 10 minutes
                </p>
            </div>
            
            <div class='warning'>
                <strong>⚠️ Important:</strong><br>
                • This code will expire in 10 minutes<br>
                • Do not share this code with anyone<br>
                • If you didn't request this, please ignore this email and your password will remain unchanged
            </div>
        </div>
        <div class='footer'>
            <p>
                <strong>Pampanga State University - Sto. Tomas Campus</strong><br>
                SERENE Mental Health & Guidance System
            </p>
        </div>
    </div>
</body>
</html>
";

$data = [
    "sender" => ["name" => $senderName, "email" => $senderEmail],
    "to" => [["email" => $email, "name" => $user['first_name']]],
    "subject" => "SERENE - Password Reset Code: {$reset_code}",
    "htmlContent" => $htmlContent
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://api.brevo.com/v3/smtp/email");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "api-key: $apiKey",
    "Content-Type: application/json"
]);

$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpcode == 201) {
    echo json_encode([
        'success' => true, 
        'message' => 'Reset code sent to your email'
    ]);
} else {
    error_log("Brevo API Error: " . $response);
    echo json_encode([
        'success' => false, 
        'message' => 'Failed to send email. Please try again.'
    ]);
}
?>