<?php
/**
 * Export Users to CSV
 * SERENE System - Admin
 */

session_start();

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('HTTP/1.0 403 Forbidden');
    exit('Unauthorized');
}

require_once '../../../config/db.php';

try {
    // Get filter parameters
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $role = isset($_GET['role']) ? trim($_GET['role']) : '';
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';

    // Build WHERE clause
    $whereConditions = [];
    $params = [];

    if (!empty($search)) {
        $whereConditions[] = "(u.first_name LIKE ? 
                              OR u.last_name LIKE ? 
                              OR u.email LIKE ? 
                              OR s.student_number LIKE ?
                              OR c.employee_number LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    if (!empty($role)) {
        $whereConditions[] = "u.role = ?";
        $params[] = $role;
    }

    if (!empty($status)) {
        $whereConditions[] = "u.status = ?";
        $params[] = $status;
    }

    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // Get users
    $sql = "SELECT 
                u.user_id,
                u.first_name,
                u.middle_name,
                u.last_name,
                u.email,
                u.role,
                u.status,
                u.contact_number,
                u.email_verified,
                s.student_number,
                s.course,
                s.year_level,
                s.section,
                c.employee_number,
                c.position,
                c.specialization,
                DATE_FORMAT(u.last_login, '%Y-%m-%d %H:%i:%s') as last_login,
                DATE_FORMAT(u.created_at, '%Y-%m-%d %H:%i:%s') as created_at
            FROM tbl_users u
            LEFT JOIN tbl_students s ON u.user_id = s.user_id
            LEFT JOIN tbl_counselors c ON u.user_id = c.user_id
            $whereClause
            ORDER BY u.created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=users_export_' . date('Y-m-d_His') . '.csv');

    // Create file pointer
    $output = fopen('php://output', 'w');

    // Add UTF-8 BOM for Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // Add headers
    $headers = [
        'User ID',
        'First Name',
        'Middle Name',
        'Last Name',
        'Email',
        'Role',
        'Status',
        'Contact Number',
        'Email Verified',
        'Student Number',
        'Course',
        'Year Level',
        'Section',
        'Employee Number',
        'Position',
        'Specialization',
        'Last Login',
        'Created Date'
    ];
    fputcsv($output, $headers);

    // Add data
    foreach ($users as $user) {
        $row = [
            $user['user_id'],
            $user['first_name'],
            $user['middle_name'] ?? '',
            $user['last_name'],
            $user['email'],
            ucfirst($user['role']),
            ucfirst($user['status']),
            $user['contact_number'] ?? '',
            $user['email_verified'] ? 'Yes' : 'No',
            $user['student_number'] ?? '',
            $user['course'] ?? '',
            $user['year_level'] ?? '',
            $user['section'] ?? '',
            $user['employee_number'] ?? '',
            $user['position'] ?? '',
            $user['specialization'] ?? '',
            $user['last_login'] ?? 'Never',
            $user['created_at']
        ];
        fputcsv($output, $row);
    }

    fclose($output);
    exit;

} catch (PDOException $e) {
    header('HTTP/1.0 500 Internal Server Error');
    exit('Export failed: ' . $e->getMessage());
}
?>