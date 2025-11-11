<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

// Get POST data
$entered_code = $_POST['code'] ?? '';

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

// Verify the code
if ($entered_code !== $_SESSION['verification_code']) {
    $remaining = 3 - $_SESSION['verification_attempts'];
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
        ':middle_name' => $data['middle_name'] ?? null,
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
        ':date_of_birth' => $data['date_of_birth'] ?: null,
        ':gender' => $data['gender'] ?: null,
        ':address' => $data['address'] ?: null,
        ':city' => $data['city'] ?: null,
        ':province' => $data['province'] ?: null,
        ':zip_code' => $data['zip_code'] ?: null,
        ':emergency_contact_name' => $data['emergency_contact_name'] ?: null,
        ':emergency_contact_number' => $data['emergency_contact_number'] ?: null,
        ':emergency_contact_relationship' => $data['emergency_contact_relationship'] ?: null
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
        ':ip' => $_SERVER['REMOTE_ADDR'],
        ':agent' => $_SERVER['HTTP_USER_AGENT']
    ]);
    
    // Commit transaction
    $conn->commit();
    
    // Clear session data
    unset($_SESSION['verification_code']);
    unset($_SESSION['verification_email']);
    unset($_SESSION['registration_data']);
    unset($_SESSION['verification_expiry']);
    unset($_SESSION['verification_attempts']);
    
    echo json_encode([
        'success' => true,
        'message' => 'Registration successful! Redirecting to login...',
        'redirect' => '../../index.php?success=registered'
    ]);
    
} catch (Exception $e) {
    $conn->rollBack();
    
    error_log("Registration error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Registration failed. Please try again.'
    ]);
}
?>