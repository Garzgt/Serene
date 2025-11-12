<?php
/**
 * Get Users with Filters & Pagination
 * SERENE System - Admin
 * FIXED VERSION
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
    // Get parameters
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $perPage = 10;
    $offset = ($page - 1) * $perPage;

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

    // ============================================
    // FIXED: Get total count
    // ============================================
    $countSql = "SELECT COUNT(DISTINCT u.user_id) as total 
                 FROM tbl_users u
                 LEFT JOIN tbl_students s ON u.user_id = s.user_id
                 LEFT JOIN tbl_counselors c ON u.user_id = c.user_id
                 $whereClause";

    $stmtCount = $conn->prepare($countSql);
    $stmtCount->execute($params);
    $totalRecords = $stmtCount->fetch()['total'];
    $totalPages = ceil($totalRecords / $perPage);

    // ============================================
    // FIXED: Get users with separate params array
    // ============================================
    $sql = "SELECT 
                u.user_id,
                u.email,
                u.role,
                u.first_name,
                u.last_name,
                u.middle_name,
                u.contact_number,
                u.status,
                u.email_verified,
                u.last_login,
                u.created_at,
                s.student_number,
                s.course,
                s.year_level,
                s.section,
                c.employee_number,
                c.specialization,
                c.position,
                DATE_FORMAT(u.last_login, '%b %d, %Y %h:%i %p') as last_login_formatted,
                DATE_FORMAT(u.created_at, '%b %d, %Y') as joined_date,
                CASE WHEN u.last_login >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 ELSE 0 END as is_recent_login
            FROM tbl_users u
            LEFT JOIN tbl_students s ON u.user_id = s.user_id
            LEFT JOIN tbl_counselors c ON u.user_id = c.user_id
            $whereClause
            ORDER BY u.created_at DESC
            LIMIT $perPage OFFSET $offset";

    // ✅ FIX: Use the original $params array (don't add LIMIT/OFFSET to params)
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ============================================
    // Format user data for frontend
    // ============================================
    foreach ($users as &$user) {
        // Add full name
        $user['full_name'] = trim($user['first_name'] . ' ' . ($user['middle_name'] ? $user['middle_name'] . ' ' : '') . $user['last_name']);
        
        // Add role-specific identifier
        if ($user['role'] === 'student') {
            $user['identifier'] = $user['student_number'] ?? 'N/A';
            $user['additional_info'] = ($user['course'] ?? '') . ' ' . ($user['year_level'] ?? '') . '-' . ($user['section'] ?? '');
        } elseif ($user['role'] === 'counselor') {
            $user['identifier'] = $user['employee_number'] ?? 'N/A';
            $user['additional_info'] = $user['position'] ?? $user['specialization'] ?? '';
        } else {
            $user['identifier'] = 'Admin';
            $user['additional_info'] = 'System Administrator';
        }
        
        // Format last login
        if (empty($user['last_login'])) {
            $user['last_login_formatted'] = 'Never';
            $user['is_recent_login'] = 0;
        }
        
        // Email verification badge
        $user['email_verified_badge'] = $user['email_verified'] ? 'Verified' : 'Unverified';
    }

    // Pagination info
    $from = $totalRecords > 0 ? $offset + 1 : 0;
    $to = min($offset + $perPage, $totalRecords);

    // ============================================
    // Success response with complete data
    // ============================================
    echo json_encode([
        'success' => true,
        'data' => $users,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total' => $totalRecords,
            'per_page' => $perPage,
            'from' => $from,
            'to' => $to
        ],
        'filters' => [
            'search' => $search,
            'role' => $role,
            'status' => $status
        ]
    ]);

} catch (PDOException $e) {
    // Log the error for debugging
    error_log("Get Users Error: " . $e->getMessage());
    error_log("SQL Error: " . ($sql ?? 'No SQL'));
    
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred. Please check the logs.',
        'error' => $e->getMessage() // Remove this in production
    ]);
}
?>