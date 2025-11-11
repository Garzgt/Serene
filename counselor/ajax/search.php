<?php
/**
 * Counselor Search Handler
 * Searches: Students, Mental Health Reports, Concerns, Appointments, Incidents, Cases
 */

session_start();

// Security check
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'counselor') {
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

// Get counselor_id
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT counselor_id FROM tbl_counselors WHERE user_id = ?");
$stmt->execute([$user_id]);
$counselor_data = $stmt->fetch();

if (!$counselor_data) {
    echo json_encode(['success' => false, 'message' => 'Counselor not found']);
    exit;
}

$counselor_id = $counselor_data['counselor_id'];
$searchTerm = "%{$query}%";

$results = [
    'students' => [],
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
            u.first_name,
            u.last_name,
            u.email,
            u.contact_number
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
        AND u.status = 'active'
        ORDER BY u.last_name, u.first_name
        LIMIT 10
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results['students'] = $stmt->fetchAll();

    // ============================================
    // 2. SEARCH MENTAL HEALTH REPORTS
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
            CONCAT(u.first_name, ' ', u.last_name) as student_name
        FROM tbl_mental_health_assessments mh
        INNER JOIN tbl_students s ON mh.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE (
            CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR
            s.student_number LIKE ? OR
            mh.assessment_type LIKE ? OR
            mh.severity_level LIKE ?
        )
        ORDER BY mh.submitted_at DESC
        LIMIT 10
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results['mental_health'] = $stmt->fetchAll();

    // ============================================
    // 3. SEARCH STUDENT CONCERNS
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
            CONCAT(u.first_name, ' ', u.last_name) as student_name
        FROM tbl_student_concerns sc
        INNER JOIN tbl_students s ON sc.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE (
            CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR
            s.student_number LIKE ? OR
            sc.concern_type LIKE ? OR
            sc.concern_title LIKE ? OR
            sc.description LIKE ? OR
            sc.status LIKE ?
        )
        ORDER BY sc.submitted_at DESC
        LIMIT 10
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results['concerns'] = $stmt->fetchAll();

    // ============================================
    // 4. SEARCH APPOINTMENTS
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
            CONCAT(u.first_name, ' ', u.last_name) as student_name
        FROM tbl_appointments a
        INNER JOIN tbl_students s ON a.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE (
            CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR
            s.student_number LIKE ? OR
            a.appointment_type LIKE ? OR
            a.reason LIKE ? OR
            a.status LIKE ?
        )
        ORDER BY a.appointment_date DESC
        LIMIT 10
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results['appointments'] = $stmt->fetchAll();

    // ============================================
    // 5. SEARCH INCIDENT REPORTS
    // ============================================
    $stmt = $conn->prepare("
        SELECT 
            i.incident_id,
            i.incident_type,
            i.description,
            i.status,
            DATE_FORMAT(i.incident_date, '%M %d, %Y') as date,
            s.student_number,
            CONCAT(u.first_name, ' ', u.last_name) as student_name
        FROM tbl_incidents i
        INNER JOIN tbl_students s ON i.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE (
            CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR
            s.student_number LIKE ? OR
            i.incident_type LIKE ? OR
            i.description LIKE ? OR
            i.status LIKE ?
        )
        ORDER BY i.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results['incidents'] = $stmt->fetchAll();

    // ============================================
    // 6. SEARCH ACTIVE CASES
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
            CONCAT(u.first_name, ' ', u.last_name) as student_name
        FROM tbl_active_cases ac
        INNER JOIN tbl_students s ON ac.student_id = s.student_id
        INNER JOIN tbl_users u ON s.user_id = u.user_id
        WHERE (
            CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR
            s.student_number LIKE ? OR
            ac.case_number LIKE ? OR
            ac.case_title LIKE ? OR
            ac.case_type LIKE ? OR
            ac.status LIKE ?
        )
        ORDER BY ac.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results['cases'] = $stmt->fetchAll();

    // Calculate total results
    $results['total'] = count($results['students']) + 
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