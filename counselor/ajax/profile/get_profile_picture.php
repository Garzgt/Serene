<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security check
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'counselor') {
    // Return default avatar
    header('Content-Type: image/svg+xml');
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160" viewBox="0 0 160 160">
        <rect width="160" height="160" fill="#800000"/>
        <text x="80" y="80" font-family="Arial" font-size="60" fill="white" text-anchor="middle" dy=".3em">?</text>
    </svg>';
    exit;
}

require_once '../../../config/db.php';

$user_id = $_SESSION['user_id'] ?? 0;

try {
    $stmt = $conn->prepare("SELECT profile_picture_blob FROM tbl_users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if ($user && $user['profile_picture_blob']) {
        // Output the image
        header('Content-Type: image/jpeg');
        header('Cache-Control: max-age=3600'); // Cache for 1 hour
        echo $user['profile_picture_blob'];
    } else {
        // Return default avatar with initials
        $stmt = $conn->prepare("SELECT first_name, last_name FROM tbl_users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        $initials = '?';
        if ($user) {
            $initials = strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1));
        }
        
        header('Content-Type: image/svg+xml');
        echo '<?xml version="1.0" encoding="UTF-8"?>
        <svg xmlns="http://www.w3.org/2000/svg" width="160" height="160" viewBox="0 0 160 160">
            <defs>
                <linearGradient id="grad1" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" style="stop-color:#800000;stop-opacity:1" />
                    <stop offset="100%" style="stop-color:#5C0000;stop-opacity:1" />
                </linearGradient>
            </defs>
            <rect width="160" height="160" fill="url(#grad1)"/>
            <text x="80" y="80" font-family="Arial, sans-serif" font-size="60" font-weight="bold" fill="white" text-anchor="middle" dominant-baseline="central">' . $initials . '</text>
        </svg>';
    }

} catch (PDOException $e) {
    // Return error avatar
    header('Content-Type: image/svg+xml');
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160" viewBox="0 0 160 160">
        <rect width="160" height="160" fill="#dc3545"/>
        <text x="80" y="80" font-family="Arial" font-size="60" fill="white" text-anchor="middle" dy=".3em">!</text>
    </svg>';
}
?>