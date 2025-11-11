<?php
session_start();

// Include database
require_once '../config/db.php';

// Clear remember token from database if user is logged in
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $conn->prepare("UPDATE tbl_users 
                                SET remember_token = NULL, 
                                    remember_token_expiry = NULL 
                                WHERE user_id = :user_id");
        $stmt->execute([':user_id' => $_SESSION['user_id']]);
    } catch (PDOException $e) {
        error_log("Logout error: " . $e->getMessage());
    }
}

// Delete remember cookie
if (isset($_COOKIE['serene_remember'])) {
    setcookie('serene_remember', '', time() - 3600, '/');
}

// Destroy session
session_unset();
session_destroy();

// Redirect to login
header('Location: ../index.php?success=logout');
exit;
?>