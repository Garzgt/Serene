<?php
/**
 * SERENE System - Login Authentication
 * Processes login and redirects based on role
 */

session_start();

// Include database connection
require_once '../config/db.php';

// Set JSON header for AJAX response
header('Content-Type: application/json');

// Get POST data
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$remember = isset($_POST['remember']) && $_POST['remember'] === 'true'; // Convert to boolean

// Validation
if (empty($email) || empty($password)) {
    echo json_encode([
        'success' => false,
        'message' => 'Please enter both email and password'
    ]);
    exit;
}

try {
    // Query user from database
    $sql = "SELECT 
                u.user_id,
                u.email,
                u.password,
                u.role,
                u.first_name,
                u.last_name,
                u.middle_name,
                u.status,
                u.profile_picture,
                s.student_id,
                s.student_number,
                s.agreed_to_confidentiality,
                c.counselor_id
            FROM tbl_users u
            LEFT JOIN tbl_students s ON u.user_id = s.user_id
            LEFT JOIN tbl_counselors c ON u.user_id = c.user_id
            WHERE u.email = :email
            LIMIT 1";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    // Check if user exists
    if (!$user) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid email or password'
        ]);
        exit;
    }

    // Check if account is active
    if ($user['status'] !== 'active') {
        echo json_encode([
            'success' => false,
            'message' => 'Your account has been deactivated. Please contact the guidance office.'
        ]);
        exit;
    }

    // Verify password
    if (!password_verify($password, $user['password'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid email or password'
        ]);
        exit;
    }

    // ✅ Login successful - Create session
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['full_name'] = trim($user['first_name'] . ' ' . ($user['middle_name'] ? $user['middle_name'] . ' ' : '') . $user['last_name']);
    $_SESSION['profile_picture'] = $user['profile_picture'];
    $_SESSION['logged_in'] = true;

    // Role-specific session data
    if ($user['role'] === 'student') {
        $_SESSION['student_id'] = $user['student_id'];
        $_SESSION['student_number'] = $user['student_number'];
        $_SESSION['agreed_to_confidentiality'] = $user['agreed_to_confidentiality'];
    } elseif ($user['role'] === 'counselor') {
        $_SESSION['counselor_id'] = $user['counselor_id'];
    }

    // ✅ REMEMBER ME FUNCTIONALITY
    if ($remember) {
        // Generate secure random token
        $token = bin2hex(random_bytes(32)); // 64 character token
        $expiry = date('Y-m-d H:i:s', strtotime('+30 days')); // Valid for 30 days
        
        // Store token in database
        $rememberSql = "UPDATE tbl_users 
                        SET remember_token = :token, 
                            remember_token_expiry = :expiry 
                        WHERE user_id = :user_id";
        $rememberStmt = $conn->prepare($rememberSql);
        $rememberStmt->execute([
            ':token' => hash('sha256', $token), // Store hashed token for security
            ':expiry' => $expiry,
            ':user_id' => $user['user_id']
        ]);
        
        // Set cookie (store plain token in cookie, hashed in DB)
        setcookie(
            'serene_remember',           // Cookie name
            $token,                      // Plain token value
            time() + (30 * 24 * 60 * 60), // 30 days
            '/',                         // Path
            '',                          // Domain (empty = current domain)
            false,                       // Secure (set true if using HTTPS)
            true                         // HTTP only (prevent JavaScript access)
        );
    } else {
        // Clear remember me if unchecked
        $clearRememberSql = "UPDATE tbl_users 
                             SET remember_token = NULL, 
                                 remember_token_expiry = NULL 
                             WHERE user_id = :user_id";
        $clearRememberStmt = $conn->prepare($clearRememberSql);
        $clearRememberStmt->execute([':user_id' => $user['user_id']]);
        
        // Delete cookie if exists
        if (isset($_COOKIE['serene_remember'])) {
            setcookie('serene_remember', '', time() - 3600, '/');
        }
    }

    // Update last login
    $updateLogin = $conn->prepare("UPDATE tbl_users SET last_login = NOW() WHERE user_id = :user_id");
    $updateLogin->execute([':user_id' => $user['user_id']]);

    // Log audit trail
    $auditSql = "INSERT INTO tbl_audit_logs (user_id, action, action_type, ip_address, user_agent) 
                 VALUES (:user_id, 'User logged in', 'login', :ip, :user_agent)";
    $auditStmt = $conn->prepare($auditSql);
    $auditStmt->execute([
        ':user_id' => $user['user_id'],
        ':ip' => $_SERVER['REMOTE_ADDR'],
        ':user_agent' => $_SERVER['HTTP_USER_AGENT']
    ]);

    // Determine redirect URL based on role
    $redirect_url = '';
    
    switch ($user['role']) {
        case 'student':
            // Check if student agreed to confidentiality
            if ($user['agreed_to_confidentiality']) {
                $redirect_url = 'student/index_student.php';
            } else {
                $redirect_url = 'auth/confidentiality.php';
            }
            break;
            
        case 'counselor':
            $redirect_url = 'counselor/index_counselor.php';
            break;
            
        case 'admin':
            $redirect_url = 'admin/index_admin.php';
            break;
            
        default:
            $redirect_url = 'index.php';
    }

    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Login successful! Redirecting to your dashboard...',
        'redirect' => $redirect_url,
        'user' => [
            'name' => $user['first_name'],
            'role' => $user['role']
        ]
    ]);

} catch (PDOException $e) {
    // Log error
    error_log("Login error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred during login. Please try again.'
    ]);
}
?>