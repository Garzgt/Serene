<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Security check
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'counselor') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../../config/db.php';

$counselor_id = $_SESSION['counselor_id'] ?? 0;

try {
    // Get filters
    $search = $_POST['search'] ?? '';
    $date_range = $_POST['date_range'] ?? '';
    $type = $_POST['type'] ?? '';
    $status = $_POST['status'] ?? '';
    $mode = $_POST['mode'] ?? '';

    // Base query
    $baseQuery = "
        FROM tbl_appointments a
        INNER JOIN tbl_students s ON a.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE a.counselor_id = ?
    ";

    $params = [$counselor_id];

    // Apply search filter
    if (!empty($search)) {
        $baseQuery .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR s.student_number LIKE ? OR a.reason LIKE ?)";
        $searchParam = "%{$search}%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    // Apply date range filter
    if (!empty($date_range)) {
        switch($date_range) {
            case 'today':
                $baseQuery .= " AND a.appointment_date = CURDATE()";
                break;
            case 'tomorrow':
                $baseQuery .= " AND a.appointment_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY)";
                break;
            case 'this_week':
                $baseQuery .= " AND WEEK(a.appointment_date) = WEEK(CURDATE())";
                break;
            case 'next_week':
                $baseQuery .= " AND WEEK(a.appointment_date) = WEEK(DATE_ADD(CURDATE(), INTERVAL 1 WEEK))";
                break;
            case 'this_month':
                $baseQuery .= " AND MONTH(a.appointment_date) = MONTH(CURDATE())";
                break;
        }
    }

    // Apply type filter
    if (!empty($type)) {
        $baseQuery .= " AND a.appointment_type = ?";
        $params[] = $type;
    }

    // Apply status filter for ALL tab
    if (!empty($status)) {
        $baseQuery .= " AND a.status = ?";
        $params[] = $status;
    }

    // Apply mode filter
    if (!empty($mode)) {
        $baseQuery .= " AND a.meeting_mode = ?";
        $params[] = $mode;
    }

    // Select fields
    $selectFields = "
        SELECT 
            a.appointment_id,
            a.appointment_date,
            a.appointment_time,
            a.appointment_type,
            a.reason,
            a.meeting_mode,
            a.status,
            a.created_at,
            u.first_name,
            u.last_name,
            u.contact_number,
            s.student_number,
            s.course,
            s.year_level,
            s.section
    ";

    // Get pending appointments
    $pendingQuery = $selectFields . $baseQuery . " AND a.status = 'Pending' ORDER BY a.appointment_date ASC, a.appointment_time ASC";
    $stmt = $conn->prepare($pendingQuery);
    $pendingParams = array_merge($params, ['Pending']);
    array_pop($pendingParams); // Remove the duplicate 'Pending'
    if (!empty($status) && $status !== 'Pending') {
        $pendingData = [];
    } else {
        $stmt = $conn->prepare($pendingQuery);
        $stmt->execute($params);
        $pendingData = $stmt->fetchAll();
    }

    // Get upcoming appointments (Approved, future dates)
    $upcomingQuery = $selectFields . $baseQuery . " AND a.status = 'Approved' AND a.appointment_date >= CURDATE() ORDER BY a.appointment_date ASC, a.appointment_time ASC";
    if (!empty($status) && $status !== 'Approved') {
        $upcomingData = [];
    } else {
        $stmt = $conn->prepare($upcomingQuery);
        $stmt->execute($params);
        $upcomingData = $stmt->fetchAll();
    }

    // Get all appointments
    $allQuery = $selectFields . $baseQuery . " ORDER BY a.appointment_date DESC, a.appointment_time DESC";
    $stmt = $conn->prepare($allQuery);
    $stmt->execute($params);
    $allData = $stmt->fetchAll();

    // Get statistics
    $statsQuery = "
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN appointment_date = CURDATE() THEN 1 ELSE 0 END) as today,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed
        FROM tbl_appointments
        WHERE counselor_id = ?
    ";
    
    $statsStmt = $conn->prepare($statsQuery);
    $statsStmt->execute([$counselor_id]);
    $stats = $statsStmt->fetch();

    echo json_encode([
        'success' => true,
        'pending' => $pendingData,
        'upcoming' => $upcomingData,
        'all' => $allData,
        'stats' => [
            'total' => (int)$stats['total'],
            'today' => (int)$stats['today'],
            'pending' => (int)$stats['pending'],
            'approved' => (int)$stats['approved'],
            'completed' => (int)$stats['completed']
        ],
        'counts' => [
            'pending' => count($pendingData),
            'upcoming' => count($upcomingData)
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>