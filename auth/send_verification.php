<?php
session_start();
header('Content-Type: application/json');

// Get POST data - Get the email from the hidden field
$email = trim($_POST['email'] ?? '');
$first_name = trim($_POST['first_name'] ?? 'Student');

// Validate email
if (empty($email)) {
    echo json_encode([
        'success' => false,
        'message' => 'Email is required'
    ]);
    exit;
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid email format'
    ]);
    exit;
}

// Validate email domain
if (!str_ends_with($email, '@pampangastateu.edu.ph')) {
    echo json_encode([
        'success' => false,
        'message' => 'Must use PamSU email (@pampangastateu.edu.ph)'
    ]);
    exit;
}

// Generate 6-digit verification code
$verification_code = sprintf("%06d", mt_rand(0, 999999));

// Store in session with expiry time (10 minutes)
$_SESSION['verification_code'] = $verification_code;
$_SESSION['verification_email'] = $email;
$_SESSION['verification_expiry'] = time() + (10 * 60); // 10 minutes
$_SESSION['verification_attempts'] = 0;
$_SESSION['registration_data'] = $_POST; // Store all form data

// Debug log (remove after fixing)
error_log("Verification Code Generated: " . $verification_code);
error_log("Email: " . $email);
error_log("Session ID: " . session_id());

// Brevo API Configuration
$apiKey = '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';
$senderEmail = 'nochesky711@gmail.com'; // Your verified sender
$senderName = 'SERENE System - PamSU';

// Create professional HTML email template
$htmlContent = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background: linear-gradient(135deg, #800000 0%, #5C0000 100%);
            color: white;
            padding: 30px;
            text-align: center;
            border-radius: 10px 10px 0 0;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
        }
        .content {
            background: #ffffff;
            padding: 30px;
            border: 1px solid #e0e0e0;
            border-radius: 0 0 10px 10px;
        }
        .verification-box {
            background: #f8f9fa;
            border: 2px dashed #800000;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            margin: 25px 0;
        }
        .code {
            font-size: 32px;
            font-weight: bold;
            color: #800000;
            letter-spacing: 5px;
            margin: 10px 0;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
            color: #666;
            font-size: 12px;
        }
        .warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 10px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>🎓 SERENE System</h1>
            <p>Mental Health & Guidance Counseling</p>
        </div>
        <div class='content'>
            <h2>Hello, {$first_name}! 👋</h2>
            <p>Welcome to SERENE! You're just one step away from completing your registration.</p>
            
            <div class='verification-box'>
                <p style='margin: 0 0 10px 0; font-size: 14px; color: #666;'>
                    Your verification code is:
                </p>
                <div class='code'>{$verification_code}</div>
                <p style='margin: 10px 0 0 0; font-size: 12px; color: #999;'>
                    Valid for 10 minutes
                </p>
            </div>
            
            <div class='warning'>
                <strong>⚠️ Important:</strong><br>
                • This code will expire in 10 minutes<br>
                • Do not share this code with anyone<br>
                • If you didn't request this, please ignore this email
            </div>
            
            <p>Enter this code in the verification window to complete your registration and access:</p>
            <ul>
                <li>Mental Health Assessments (PHQ-9 & GAD-7)</li>
                <li>Confidential Counseling Support</li>
                <li>Online Appointment Booking</li>
                <li>Progress Tracking Tools</li>
            </ul>
        </div>
        <div class='footer'>
            <p>
                <strong>Pampanga State University - Sto. Tomas Campus</strong><br>
                Office of Student Affairs - Guidance Office<br>
                📧 guidance@pampangastateu.edu.ph
            </p>
            <p>
                This is an automated message. Please do not reply to this email.
            </p>
        </div>
    </div>
</body>
</html>
";

// Plain text version (fallback)
$textContent = "
SERENE System - Email Verification

Hello {$first_name},

Your verification code is: {$verification_code}

This code will expire in 10 minutes.

Enter this code in the verification window to complete your registration.

If you didn't request this, please ignore this email.

---
Pampanga State University - Sto. Tomas Campus
SERENE Mental Health & Guidance System
";

// Prepare the data for Brevo API
$data = [
    "sender" => [
        "name" => $senderName,
        "email" => $senderEmail
    ],
    "to" => [
        [
            "email" => $email,
            "name" => $first_name
        ]
    ],
    "subject" => "SERENE Registration - Verification Code: {$verification_code}",
    "htmlContent" => $htmlContent,
    "textContent" => $textContent
];

// Initialize cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://api.brevo.com/v3/smtp/email");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "api-key: $apiKey",
    "Content-Type: application/json"
]);

// Execute and get the response
$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Output the result
if ($httpcode == 201) {
    echo json_encode([
        'success' => true,
        'message' => 'Verification code sent to your email!',
        'email' => $email
    ]);
} else {
    // Log error for debugging
    error_log("Brevo API Error: " . $response);
    
    echo json_encode([
        'success' => false,
        'message' => 'Failed to send verification email. Please try again.'
    ]);
}
?>