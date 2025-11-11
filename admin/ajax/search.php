<?php
/**
 * Admin Search Handler
 * Searches: Students, Counselors, Users, Mental Health Reports, Concerns, Appointments, Incidents, Cases
 */

session_start();

// Security check
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../config/db.php';

// Get search query
$query = isset($_POST['query']) ? trim($_POST['query']) : '';

if (empty($query)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a search term']);
    exit;
}

$searchTerm = "%{$query}%";

$results = [
    'students' => [],
    'counselors' => [],
    'users' => [],
    'mental_health' => [],
    'concerns' => [],
    'appointments' => [],
    'incidents' => [],
    'cases' => [],
    'total' => 0
];

try {
    // ============================================
    // 1. SEARCH STUDENTS
    // ============================================
    $stmt = $conn->prepare("
        SELECT 
            s.student_id,
            s.student_number,
            s.course,
            s.year_level,
            s.section,
            s.enrollment_status,
            u.user_id,
            u.first_name,
            u.last_name,
            u.email,
            u.contact_number,
            u.status
        FROM tbl_students s
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE (
            u.first_name LIKE ? OR 
            u.last_name LIKE ? OR 
            CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR
            s.student_number LIKE ? OR
            u.email LIKE ? OR
            s.course LIKE ?
        )
        ORDER BY u.last_name, u.first_name
        LIMIT 15
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results['students'] = $stmt->fetchAll();

    // ============================================
    // 2. SEARCH COUNSELORS
    // ============================================
    $stmt = $conn->prepare("
        SELECT 
            c.counselor_id,
            c.employee_number,
            c.specialization,
            c.position,
            c.availability_status,
            u.user_id,
            u.first_name,
            u.last_name,
            u.email,
            u.contact_number,
            u.status
        FROM tbl_counselors c
        INNER JOIN tbl_users u ON c.user_id = u.user_id
        WHERE (
            u.first_name LIKE ? OR 
            u.last_name LIKE ? OR 
            CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR
            c.employee_number LIKE ? OR
            u.email LIKE ? OR
            c.specialization LIKE ? OR
            c.position LIKE ?
        )
        ORDER BY u.last_name, u.first_name
        LIMIT 15
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results['counselors'] = $stmt->fetchAll();

    // ============================================
    // 3. SEARCH ALL USERS
    // ============================================
    $stmt = $conn->prepare("
        SELECT 
            user_id,
            email,
            role,
            first_name,
            last_name,
            contact_number,
            status,
            DATE_FORMAT(created_at, '%M %d, %Y') as joined_date,
            DATE_FORMAT(last_login, '%M %d, %Y %h:%i %p') as last_login_formatted
        FROM tbl_users
        WHERE (
            first_name LIKE ? OR 
            last_name LIKE ? OR 
            CONCAT(first_name, ' ', last_name) LIKE ? OR
            email LIKE ? OR
            role LIKE ?
        )
        ORDER BY last_name, first_name
        LIMIT 15
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results['users'] = $stmt->fetchAll();

    // ============================================
    // 4. SEARCH MENTAL HEALTH REPORTS
    // ============================================
    $stmt = $conn->prepare("
        SELECT 
            mh.assessment_id,
            mh.assessment_type,
            mh.total_score,
            mh.severity_level,
            mh.status,
            DATE_FORMAT(mh.submitted_at, '%M %d, %Y %h:%i %p') as date,
            s.student_number,
            CONCAT(u.first_name, ' ', u.last_name) as student_name,
            CONCAT(c_user.first_name, ' ', c_user.last_name) as reviewed_by
        FROM tbl_mental_health_assessments mh
        INNER JOIN tbl_students s ON mh.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        LEFT JOIN tbl_counselors c ON mh.reviewed_by_counselor = c.counselor_id
        LEFT JOIN tbl_users c_user ON c.user_id = c_user.user_id
        WHERE (
            CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR
            s.student_number LIKE ? OR
            mh.assessment_type LIKE ? OR
            mh.severity_level LIKE ?
        )
        ORDER BY mh.submitted_at DESC
        LIMIT 15
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results['mental_health'] = $stmt->fetchAll();

    // ============================================
    // 5. SEARCH STUDENT CONCERNS
    // ============================================
    $stmt = $conn->prepare("
        SELECT 
            sc.concern_id,
            sc.concern_type,
            sc.concern_title,
            sc.description,
            sc.urgency,
            sc.status,
            DATE_FORMAT(sc.submitted_at, '%M %d, %Y') as date,
            s.student_number,
            CONCAT(u.first_name, ' ', u.last_name) as student_name,
            CONCAT(c_user.first_name, ' ', c_user.last_name) as counselor_name
        FROM tbl_student_concerns sc
        INNER JOIN tbl_students s ON sc.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        LEFT JOIN tbl_counselors c ON sc.assigned_counselor_id = c.counselor_id
        LEFT JOIN tbl_users c_user ON c.user_id = c_user.user_id
        WHERE (
            CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR
            s.student_number LIKE ? OR
            sc.concern_type LIKE ? OR
            sc.concern_title LIKE ? OR
            sc.description LIKE ? OR
            sc.status LIKE ?
        )
        ORDER BY sc.submitted_at DESC
        LIMIT 15
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results['concerns'] = $stmt->fetchAll();

    // ============================================
    // 6. SEARCH APPOINTMENTS
    // ============================================
    $stmt = $conn->prepare("
        SELECT 
            a.appointment_id,
            a.appointment_type,
            a.reason,
            a.status,
            DATE_FORMAT(a.appointment_date, '%M %d, %Y') as date,
            a.appointment_time,
            s.student_number,
            CONCAT(u.first_name, ' ', u.last_name) as student_name,
            CONCAT(c_user.first_name, ' ', c_user.last_name) as counselor_name
        FROM tbl_appointments a
        INNER JOIN tbl_students s ON a.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        LEFT JOIN tbl_counselors c ON a.counselor_id = c.counselor_id
        LEFT JOIN tbl_users c_user ON c.user_id = c_user.user_id
        WHERE (
            CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR
            s.student_number LIKE ? OR
            a.appointment_type LIKE ? OR
            a.reason LIKE ? OR
            a.status LIKE ?
        )
        ORDER BY a.appointment_date DESC
        LIMIT 15
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results['appointments'] = $stmt->fetchAll();

    // ============================================
    // 7. SEARCH INCIDENT REPORTS
    // ============================================
    $stmt = $conn->prepare("
        SELECT 
            i.incident_id,
            i.incident_type,
            i.description,
            i.status,
            i.action_taken,
            DATE_FORMAT(i.incident_date, '%M %d, %Y') as date,
            s.student_number,
            CONCAT(u.first_name, ' ', u.last_name) as student_name,
            CONCAT(c_user.first_name, ' ', c_user.last_name) as counselor_name
        FROM tbl_incidents i
        INNER JOIN tbl_students s ON i.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        INNER JOIN tbl_counselors c ON i.counselor_id = c.counselor_id
        INNER JOIN tbl_users c_user ON c.user_id = c_user.user_id
        WHERE (
            CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR
            s.student_number LIKE ? OR
            i.incident_type LIKE ? OR
            i.description LIKE ? OR
            i.status LIKE ?
        )
        ORDER BY i.created_at DESC
        LIMIT 15
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results['incidents'] = $stmt->fetchAll();

    // ============================================
    // 8. SEARCH ACTIVE CASES
    // ============================================
    $stmt = $conn->prepare("
        SELECT 
            ac.case_id,
            ac.case_number,
            ac.case_title,
            ac.case_type,
            ac.severity,
            ac.status,
            DATE_FORMAT(ac.created_at, '%M %d, %Y') as date,
            s.student_number,
            CONCAT(u.first_name, ' ', u.last_name) as student_name,
            CONCAT(c_user.first_name, ' ', c_user.last_name) as counselor_name
        FROM tbl_active_cases ac
        INNER JOIN tbl_students s ON ac.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        INNER JOIN tbl_counselors c ON ac.counselor_id = c.counselor_id
        INNER JOIN tbl_users c_user ON c.user_id = c_user.user_id
        WHERE (
            CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR
            s.student_number LIKE ? OR
            ac.case_number LIKE ? OR
            ac.case_title LIKE ? OR
            ac.case_type LIKE ? OR
            ac.status LIKE ?
        )
        ORDER BY ac.created_at DESC
        LIMIT 15
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results['cases'] = $stmt->fetchAll();

    // Calculate total results
    $results['total'] = count($results['students']) + 
                        count($results['counselors']) + 
                        count($results['users']) + 
                        count($results['mental_health']) + 
                        count($results['concerns']) + 
                        count($results['appointments']) + 
                        count($results['incidents']) + 
                        count($results['cases']);

    echo json_encode([
        'success' => true,
        'query' => $query,
        'results' => $results
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
}
?>