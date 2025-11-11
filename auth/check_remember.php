<?php
/**
 * SERENE System - Remember Me Auto-Login
 * Checks for remember token and auto-logs in user
 */

// Don't start session yet - we'll do it if cookie is valid

// Include database
require_once __DIR__ . '/../config/db.php';

function checkRememberMe() {
    global $conn;
    
    // Check if remember cookie exists
    if (!isset($_COOKIE['serene_remember'])) {
        return false;
    }
    
    $token = $_COOKIE['serene_remember'];
    $hashedToken = hash('sha256', $token);
    
    try {
        // Query user with valid remember token
        $sql = "SELECT 
                    u.user_id,
                    u.email,
                    u.role,
                    u.first_name,
                    u.last_name,
                    u.middle_name,
                    u.status,
                    u.profile_picture,
                    u.remember_token_expiry,
                    s.student_id,
                    s.student_number,
                    s.agreed_to_confidentiality,
                    c.counselor_id
                FROM tbl_users u
                LEFT JOIN tbl_students s ON u.user_id = s.user_id
                LEFT JOIN tbl_counselors c ON u.user_id = c.user_id
                WHERE u.remember_token = :token
                AND u.status = 'active'
                LIMIT 1";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([':token' => $hashedToken]);
        $user = $stmt->fetch();
        
        // Check if user found and token not expired
        if (!$user) {
            // Invalid token - delete cookie
            setcookie('serene_remember', '', time() - 3600, '/');
            return false;
        }
        
        // Check if token expired
        if (strtotime($user['remember_token_expiry']) < time()) {
            // Token expired - delete cookie and clear DB
            setcookie('serene_remember', '', time() - 3600, '/');
            
            $clearSql = "UPDATE tbl_users 
                         SET remember_token = NULL, 
                             remember_token_expiry = NULL 
                         WHERE user_id = :user_id";
            $clearStmt = $conn->prepare($clearSql);
            $clearStmt->execute([':user_id' => $user['user_id']]);
            
            return false;
        }
        
        // ✅ Valid token - Create session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['full_name'] = trim($user['first_name'] . ' ' . ($user['middle_name'] ? $user['middle_name'] . ' ' : '') . $user['last_name']);
        $_SESSION['profile_picture'] = $user['profile_picture'];
        $_SESSION['logged_in'] = true;
        $_SESSION['auto_login'] = true; // Flag to indicate auto-login
        
        // Role-specific session data
        if ($user['role'] === 'student') {
            $_SESSION['student_id'] = $user['student_id'];
            $_SESSION['student_number'] = $user['student_number'];
            $_SESSION['agreed_to_confidentiality'] = $user['agreed_to_confidentiality'];
        } elseif ($user['role'] === 'counselor') {
            $_SESSION['counselor_id'] = $user['counselor_id'];
        }
        
        // Update last login
        $updateLogin = $conn->prepare("UPDATE tbl_users SET last_login = NOW() WHERE user_id = :user_id");
        $updateLogin->execute([':user_id' => $user['user_id']]);
        
        // Log auto-login
        $auditSql = "INSERT INTO tbl_audit_logs (user_id, action, action_type, ip_address, user_agent) 
                     VALUES (:user_id, 'User auto-logged in via Remember Me', 'login', :ip, :user_agent)";
        $auditStmt = $conn->prepare($auditSql);
        $auditStmt->execute([
            ':user_id' => $user['user_id'],
            ':ip' => $_SERVER['REMOTE_ADDR'],
            ':user_agent' => $_SERVER['HTTP_USER_AGENT']
        ]);
        
        // Determine redirect URL
        switch ($user['role']) {
            case 'student':
                $redirect = $user['agreed_to_confidentiality'] ? 'student/dashboard.php' : 'auth/confidentiality.php';
                break;
            case 'counselor':
                $redirect = 'counselor/dashboard.php';
                break;
            case 'admin':
                $redirect = 'admin/dashboard.php';
                break;
            default:
                $redirect = 'index.php';
        }
        
        // Redirect to dashboard
        header('Location: ' . $redirect);
        exit;
        
    } catch (PDOException $e) {
        error_log("Remember me error: " . $e->getMessage());
        return false;
    }
}

// Execute check
checkRememberMe();
?>