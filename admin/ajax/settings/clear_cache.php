<?php
/**
 * Clear System Cache
 * SERENE System - Admin
 */

session_start();
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    // Clear PHP session data (except current session)
    $cleared_items = 0;

    // Clear old session files (if using file-based sessions)
    $session_path = session_save_path();
    if (!empty($session_path) && is_dir($session_path)) {
        $files = glob($session_path . '/sess_*');
        $current_session_id = session_id();
        
        foreach ($files as $file) {
            if (is_file($file) && strpos($file, $current_session_id) === false) {
                // Only delete sessions older than 24 hours
                if (time() - filemtime($file) > 86400) {
                    unlink($file);
                    $cleared_items++;
                }
            }
        }
    }

    // You can add more cache clearing logic here
    // For example: Clear temp files, clear compiled views, etc.

    echo json_encode([
        'success' => true,
        'message' => "Cache cleared successfully. {$cleared_items} old session(s) removed.",
        'items_cleared' => $cleared_items
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to clear cache: ' . $e->getMessage()
    ]);
}
?>