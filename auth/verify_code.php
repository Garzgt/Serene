<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

// Get POST data
$entered_code = trim($_POST['code'] ?? '');

// Debug logging (remove after fixing)
error_log("Verification attempt - Entered: " . $entered_code);
error_log("Session Code: " . ($_SESSION['verification_code'] ?? 'NOT SET'));
error_log("Session ID: " . session_id());

// Check if session data exists
if (!isset($_SESSION['verification_code']) || !isset($_SESSION['verification_email'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Verification session expired. Please register again.'
    ]);
    exit;
}

// Check if code has expired
if (time() > $_SESSION['verification_expiry']) {
    unset($_SESSION['verification_code']);
    unset($_SESSION['verification_email']);
    unset($_SESSION['registration_data']);
    
    echo json_encode([
        'success' => false,
        'message' => 'Verification code has expired. Please register again.'
    ]);
    exit;
}

// Check attempts
if (!isset($_SESSION['verification_attempts'])) {
    $_SESSION['verification_attempts'] = 0;
}

$_SESSION['verification_attempts']++;

if ($_SESSION['verification_attempts'] > 3) {
    unset($_SESSION['verification_code']);
    unset($_SESSION['verification_email']);
    unset($_SESSION['registration_data']);
    
    echo json_encode([
        'success' => false,
        'message' => 'Too many failed attempts. Please register again.'
    ]);
    exit;
}

// Verify the code (use strict comparison)
if ($entered_code !== $_SESSION['verification_code']) {
    $remaining = 3 - $_SESSION['verification_attempts'];
    
    error_log("Code mismatch - Expected: " . $_SESSION['verification_code'] . ", Got: " . $entered_code);
    
    echo json_encode([
        'success' => false,
        'message' => "Incorrect code. {$remaining} attempts remaining."
    ]);
    exit;
}

// Code is correct! Process registration
try {
    // Get registration data from session
    $data = $_SESSION['registration_data'];
    
    // Validate required data
    if (empty($data['email']) || empty($data['student_number']) || empty($data['password'])) {
        throw new Exception('Missing required registration data');
    }
    
    // Start transaction
    $conn->beginTransaction();
    
    // Insert into tbl_users
    $sql = "INSERT INTO tbl_users (
                email, password, role, first_name, last_name, middle_name, 
                contact_number, status, email_verified
            ) VALUES (
                :email, :password, 'student', :first_name, :last_name, :middle_name,
                :contact_number, 'active', TRUE
            )";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':email' => $data['email'],
        ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
        ':first_name' => $data['first_name'],
        ':last_name' => $data['last_name'],
        ':middle_name' => !empty($data['middle_name']) ? $data['middle_name'] : null,
        ':contact_number' => $data['contact_number']
    ]);
    
    $user_id = $conn->lastInsertId();
    
    // Insert into tbl_students
    $sql2 = "INSERT INTO tbl_students (
                user_id, student_number, course, year_level, section,
                date_of_birth, gender, address, city, province, zip_code,
                emergency_contact_name, emergency_contact_number, 
                emergency_contact_relationship
            ) VALUES (
                :user_id, :student_number, :course, :year_level, :section,
                :date_of_birth, :gender, :address, :city, :province, :zip_code,
                :emergency_contact_name, :emergency_contact_number,
                :emergency_contact_relationship
            )";
    
    $stmt2 = $conn->prepare($sql2);
    $stmt2->execute([
        ':user_id' => $user_id,
        ':student_number' => $data['student_number'],
        ':course' => $data['course'],
        ':year_level' => $data['year_level'],
        ':section' => $data['section'],
        ':date_of_birth' => !empty($data['date_of_birth']) ? $data['date_of_birth'] : null,
        ':gender' => !empty($data['gender']) ? $data['gender'] : null,
        ':address' => !empty($data['address']) ? $data['address'] : null,
        ':city' => !empty($data['city']) ? $data['city'] : null,
        ':province' => !empty($data['province']) ? $data['province'] : null,
        ':zip_code' => !empty($data['zip_code']) ? $data['zip_code'] : null,
        ':emergency_contact_name' => !empty($data['emergency_contact_name']) ? $data['emergency_contact_name'] : null,
        ':emergency_contact_number' => !empty($data['emergency_contact_number']) ? $data['emergency_contact_number'] : null,
        ':emergency_contact_relationship' => !empty($data['emergency_contact_relationship']) ? $data['emergency_contact_relationship'] : null
    ]);
    
    // Create welcome notification
    $sql3 = "INSERT INTO tbl_notifications (user_id, title, message, type, related_to) 
             VALUES (:user_id, 'Welcome to SERENE!', 
                     'Your account has been successfully created. Please complete the confidentiality agreement to access all features.',
                     'success', 'account')";
    
    $stmt3 = $conn->prepare($sql3);
    $stmt3->execute([':user_id' => $user_id]);
    
    // Audit log
    $sql4 = "INSERT INTO tbl_audit_logs (user_id, action, action_type, ip_address, user_agent) 
             VALUES (:user_id, 'New student registration', 'create', :ip, :agent)";
    
    $stmt4 = $conn->prepare($sql4);
    $stmt4->execute([
        ':user_id' => $user_id,
        ':ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
        ':agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
    ]);
    
    // Commit transaction
    $conn->commit();
    
    error_log("Registration successful for user_id: " . $user_id);
    
    // Clear session data
    unset($_SESSION['verification_code']);
    unset($_SESSION['verification_email']);
    unset($_SESSION['registration_data']);
    unset($_SESSION['verification_expiry']);
    unset($_SESSION['verification_attempts']);
    
    // Make sure no output before this
    $response = [
        'success' => true,
        'message' => 'Registration successful! Redirecting to login...',
        'redirect' => '../../index.php?success=registered'
    ];
    
    error_log("Sending success response: " . json_encode($response));
    
    echo json_encode($response);
    exit; // Important: stop execution here
    
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    
    error_log("Registration error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    $errorResponse = [
        'success' => false,
        'message' => 'Registration failed: ' . $e->getMessage()
    ];
    
    error_log("Sending error response: " . json_encode($errorResponse));
    
    echo json_encode($errorResponse);
    exit; // Important: stop execution here
}
?>