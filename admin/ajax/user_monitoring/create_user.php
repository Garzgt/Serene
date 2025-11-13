<?php
/**
 * Create New User with Email Notification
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
    if (empty($_POST['email']) || empty($_POST['password']) || 
        empty($_POST['first_name']) || empty($_POST['last_name']) || 
        empty($_POST['role'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Please fill all required fields'
        ]);
        exit;
    }

    // Validate email format
    if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid email format'
        ]);
        exit;
    }

    // Check if email already exists
    $stmt = $conn->prepare("SELECT user_id FROM tbl_users WHERE email = ?");
    $stmt->execute([$_POST['email']]);
    if ($stmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'Email already exists'
        ]);
        exit;
    }

    // ⭐ STORE PLAIN PASSWORD BEFORE HASHING (for email)
    $plainPassword = $_POST['password'];
    $userEmail = $_POST['email'];
    $firstName = $_POST['first_name'];
    $lastName = $_POST['last_name'];
    $role = $_POST['role'];

    $conn->beginTransaction();

    // Hash password
    $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

    // Insert user
    $sql = "INSERT INTO tbl_users (
                email,
                password,
                role,
                first_name,
                middle_name,
                last_name,
                contact_number,
                status,
                email_verified
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $userEmail,
        $hashedPassword,
        $role,
        $firstName,
        $_POST['middle_name'] ?? null,
        $lastName,
        $_POST['contact_number'] ?? null,
        $_POST['status'] ?? 'active',
        $_POST['email_verified'] ?? 0
    ]);

    $user_id = $conn->lastInsertId();

    // Variables for email template
    $roleSpecificInfo = '';
    $studentNumber = '';
    $employeeNumber = '';
    $course = '';
    $yearSection = '';

    // Insert role-specific data
    if ($role === 'student') {
        // Validate student fields
        if (empty($_POST['student_number']) || empty($_POST['course']) || 
            empty($_POST['year_level']) || empty($_POST['section'])) {
            $conn->rollBack();
            echo json_encode([
                'success' => false,
                'message' => 'Please fill all student information fields'
            ]);
            exit;
        }

        // Check if student number already exists
        $stmt = $conn->prepare("SELECT student_id FROM tbl_students WHERE student_number = ?");
        $stmt->execute([$_POST['student_number']]);
        if ($stmt->fetch()) {
            $conn->rollBack();
            echo json_encode([
                'success' => false,
                'message' => 'Student number already exists'
            ]);
            exit;
        }

        $sqlStudent = "INSERT INTO tbl_students (
                        user_id,
                        student_number,
                        course,
                        year_level,
                        section
                      ) VALUES (?, ?, ?, ?, ?)";

        $stmtStudent = $conn->prepare($sqlStudent);
        $stmtStudent->execute([
            $user_id,
            $_POST['student_number'],
            $_POST['course'],
            $_POST['year_level'],
            $_POST['section']
        ]);

        // Store for email
        $studentNumber = $_POST['student_number'];
        $course = $_POST['course'];
        $yearSection = $_POST['year_level'] . '-' . $_POST['section'];

    } elseif ($role === 'counselor') {
        // Check if employee number already exists (if provided)
        if (!empty($_POST['employee_number'])) {
            $stmt = $conn->prepare("SELECT counselor_id FROM tbl_counselors WHERE employee_number = ?");
            $stmt->execute([$_POST['employee_number']]);
            if ($stmt->fetch()) {
                $conn->rollBack();
                echo json_encode([
                    'success' => false,
                    'message' => 'Employee number already exists'
                ]);
                exit;
            }
        }

        $sqlCounselor = "INSERT INTO tbl_counselors (
                            user_id,
                            employee_number,
                            position,
                            specialization,
                            license_number
                         ) VALUES (?, ?, ?, ?, ?)";

        $stmtCounselor = $conn->prepare($sqlCounselor);
        $stmtCounselor->execute([
            $user_id,
            $_POST['employee_number'] ?? null,
            $_POST['position'] ?? 'Guidance Counselor',
            $_POST['specialization'] ?? null,
            $_POST['license_number'] ?? null
        ]);

        // Store for email
        $employeeNumber = $_POST['employee_number'] ?? 'N/A';
    }

    // ============================================
    // 📧 SEND WELCOME EMAIL WITH CREDENTIALS
    // ============================================
    
    $emailSent = sendWelcomeEmail(
        $userEmail, 
        $firstName, 
        $lastName, 
        $plainPassword, 
        $role,
        $studentNumber,
        $employeeNumber,
        $course,
        $yearSection
    );

    $conn->commit();

    // Success response
    if ($emailSent) {
        echo json_encode([
            'success' => true,
            'message' => 'User created successfully! Login credentials have been sent to ' . $userEmail,
            'user_id' => $user_id,
            'email_sent' => true
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'message' => 'User created successfully, but failed to send email. Please provide credentials manually.',
            'user_id' => $user_id,
            'email_sent' => false,
            'email' => $userEmail,
            'password' => $plainPassword
        ]);
    }

} catch (PDOException $e) {
    if (isset($conn)) {
        $conn->rollBack();
    }
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create user: ' . $e->getMessage()
    ]);
}

// ============================================
// 📧 EMAIL SENDING FUNCTION
// ============================================
function sendWelcomeEmail($email, $firstName, $lastName, $password, $role, $studentNumber = '', $employeeNumber = '', $course = '', $yearSection = '') {
    
    // Brevo API Configuration
    $apiKey = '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';
    $senderEmail = 'nochesky711@gmail.com';
    $senderName = 'SERENE System - PamSU';

    // Determine portal URL and role-specific content
    $portalUrl = '';
    $roleTitle = '';
    $roleIcon = '';
    $roleColor = '#800000'; // Default maroon
    $additionalInfo = '';

    switch ($role) {
        case 'student':
            $portalUrl = 'http://localhost/serene/student/';
            $roleTitle = 'Student Portal';
            $roleIcon = '🎓';
            $roleColor = '#800000';
            $additionalInfo = "
                <div style='background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 20px 0;'>
                    <h4 style='color: #800000; margin-top: 0;'>📋 Your Student Information</h4>
                    <table style='width: 100%; border-collapse: collapse;'>
                        <tr>
                            <td style='padding: 8px 0; color: #666;'><strong>Student Number:</strong></td>
                            <td style='padding: 8px 0; color: #333;'>{$studentNumber}</td>
                        </tr>
                        <tr>
                            <td style='padding: 8px 0; color: #666;'><strong>Course:</strong></td>
                            <td style='padding: 8px 0; color: #333;'>{$course}</td>
                        </tr>
                        <tr>
                            <td style='padding: 8px 0; color: #666;'><strong>Year & Section:</strong></td>
                            <td style='padding: 8px 0; color: #333;'>{$yearSection}</td>
                        </tr>
                    </table>
                </div>
                <div style='background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0;'>
                    <strong>⚠️ Important First Steps:</strong><br><br>
                    1. <strong>Change your password</strong> immediately after first login<br>
                    2. <strong>Read and agree</strong> to the confidentiality agreement<br>
                    3. <strong>Complete your profile</strong> information<br>
                    4. <strong>Explore available features:</strong>
                    <ul style='margin-top: 10px;'>
                        <li>Mental Health Checker (PHQ-9 & GAD-7)</li>
                        <li>Submit Concerns Confidentially</li>
                        <li>Book Counseling Appointments</li>
                        <li>Track Your Submissions</li>
                    </ul>
                </div>
            ";
            break;

        case 'counselor':
            $portalUrl = 'http://localhost/serene/counselor/';
            $roleTitle = 'Counselor Portal';
            $roleIcon = '🩺';
            $roleColor = '#28a745';
            $additionalInfo = "
                <div style='background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 20px 0;'>
                    <h4 style='color: #28a745; margin-top: 0;'>👨‍⚕️ Your Counselor Information</h4>
                    <table style='width: 100%; border-collapse: collapse;'>
                        <tr>
                            <td style='padding: 8px 0; color: #666;'><strong>Employee Number:</strong></td>
                            <td style='padding: 8px 0; color: #333;'>{$employeeNumber}</td>
                        </tr>
                        <tr>
                            <td style='padding: 8px 0; color: #666;'><strong>Position:</strong></td>
                            <td style='padding: 8px 0; color: #333;'>Guidance Counselor</td>
                        </tr>
                    </table>
                </div>
                <div style='background: #d1ecf1; border-left: 4px solid #0c5460; padding: 15px; margin: 20px 0;'>
                    <strong>📌 Your Responsibilities:</strong><br><br>
                    <ul style='margin-top: 10px;'>
                        <li>Review student mental health assessments</li>
                        <li>Respond to student concerns</li>
                        <li>Manage counseling appointments</li>
                        <li>Create and manage incident reports</li>
                        <li>Track active cases and follow-ups</li>
                    </ul>
                </div>
            ";
            break;

        case 'admin':
            $portalUrl = 'http://localhost/serene/admin/';
            $roleTitle = 'Administrator Portal';
            $roleIcon = '⚙️';
            $roleColor = '#dc3545';
            $additionalInfo = "
                <div style='background: #f8d7da; border-left: 4px solid #dc3545; padding: 15px; margin: 20px 0;'>
                    <strong>🔐 Administrator Access Granted</strong><br><br>
                    You have full system access with the following capabilities:
                    <ul style='margin-top: 10px;'>
                        <li>User Management (Create, Edit, Deactivate)</li>
                        <li>Monitor All System Activities</li>
                        <li>Assign Counselors to Cases</li>
                        <li>Generate System Reports</li>
                        <li>Manage Incidents and Concerns</li>
                        <li>System Configuration & Settings</li>
                    </ul>
                </div>
            ";
            break;
    }

    // Create HTML email template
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
                background: linear-gradient(135deg, {$roleColor} 0%, " . darkenColor($roleColor, 20) . " 100%);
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
            .credentials-box {
                background: #f8f9fa;
                border: 2px solid {$roleColor};
                border-radius: 8px;
                padding: 20px;
                margin: 25px 0;
            }
            .credential-item {
                background: white;
                padding: 12px;
                margin: 10px 0;
                border-radius: 5px;
                border-left: 4px solid {$roleColor};
            }
            .credential-label {
                font-size: 12px;
                color: #666;
                text-transform: uppercase;
                margin-bottom: 5px;
            }
            .credential-value {
                font-size: 16px;
                font-weight: bold;
                color: #333;
                word-break: break-all;
            }
            .button {
                display: inline-block;
                padding: 15px 30px;
                background: {$roleColor};
                color: white;
                text-decoration: none;
                border-radius: 5px;
                font-weight: bold;
                margin: 20px 0;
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
                padding: 15px;
                margin: 20px 0;
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>{$roleIcon} SERENE System</h1>
                <p>Welcome to {$roleTitle}</p>
            </div>
            <div class='content'>
                <h2>Hello, {$firstName} {$lastName}! 👋</h2>
                <p>Welcome to <strong>SERENE</strong> - PamSU's Mental Health & Guidance Counseling System!</p>
                <p>Your account has been successfully created by the system administrator. Below are your login credentials:</p>
                
                <div class='credentials-box'>
                    <h3 style='margin-top: 0; color: {$roleColor};'>🔑 Your Login Credentials</h3>
                    
                    <div class='credential-item'>
                        <div class='credential-label'>Email / Username</div>
                        <div class='credential-value'>{$email}</div>
                    </div>
                    
                    <div class='credential-item'>
                        <div class='credential-label'>Password</div>
                        <div class='credential-value'>{$password}</div>
                    </div>
                </div>

                {$additionalInfo}
                
                <div class='warning'>
                    <strong>🔒 Security Reminder:</strong><br><br>
                    • <strong>Change your password immediately</strong> after first login<br>
                    • Never share your password with anyone<br>
                    • Log out when using shared computers<br>
                    • Contact the guidance office if you suspect unauthorized access
                </div>

                <div style='text-align: center;'>
                    <a href='{$portalUrl}' class='button'>
                        🚀 Access {$roleTitle}
                    </a>
                </div>

                <p style='margin-top: 30px;'>If you have any questions or need assistance, please contact the Guidance Office.</p>
            </div>
            <div class='footer'>
                <p>
                    <strong>Pampanga State University - Sto. Tomas Campus</strong><br>
                    Office of Student Affairs - Guidance Office<br>
                    📧 guidance@pampangastateu.edu.ph | 📞 (045) 123-4567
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
    SERENE System - Welcome to {$roleTitle}

    Hello {$firstName} {$lastName},

    Your account has been created successfully!

    LOGIN CREDENTIALS:
    Email: {$email}
    Password: {$password}

    Portal URL: {$portalUrl}

    IMPORTANT:
    - Change your password immediately after first login
    - Never share your password with anyone
    - Contact the guidance office if you need assistance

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
                "name" => $firstName . ' ' . $lastName
            ]
        ],
        "subject" => "🎓 Welcome to SERENE - Your Login Credentials ({$roleTitle})",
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

    // Log for debugging
    error_log("Welcome Email Sent to: {$email} | HTTP Code: {$httpcode}");

    // Return true if email sent successfully
    return ($httpcode == 201);
}

// ============================================
// HELPER FUNCTION: Darken Color for Gradient
// ============================================
function darkenColor($hex, $percent) {
    $hex = str_replace('#', '', $hex);
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    
    $r = max(0, $r - ($r * $percent / 100));
    $g = max(0, $g - ($g * $percent / 100));
    $b = max(0, $b - ($b * $percent / 100));
    
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}
?>