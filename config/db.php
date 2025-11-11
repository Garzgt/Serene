<?php
/**
 * SERENE System - Database Connection
 * PamSU - Sto. Tomas Campus
 */

// Database credentials
$host = "localhost";
$dbname = "serene_db";
$username = "root";
$password = ""; 

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
    // ✅ Connected successfully — SERENE database ready
echo "Connection Success!";
} catch (PDOException $e) {
    // 🔒 Log error silently
    file_put_contents(
        __DIR__ . '/pdo_error.log',
        date('Y-m-d H:i:s ') . $e->getMessage() . PHP_EOL,
        FILE_APPEND
    );

    // Send a JSON error if requested by frontend
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed.'
    ]);
    exit;
}
?>