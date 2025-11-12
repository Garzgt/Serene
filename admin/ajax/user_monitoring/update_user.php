<?php
/**
 * Update User Information
 * SERENE System - Admin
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
    // Validate required fields
    if (empty($_POST['user_id']) || empty($_POST['email']) || 
        empty($_POST['first_name']) || empty($_POST['last_name']) || 
        empty($_POST['role'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Please fill all required fields'
        ]);
        exit;
    }

    $user_id = $_POST['user_id'];

    // Check if email already exists (for other users)
    $stmt = $conn->prepare("SELECT user_id FROM tbl_users WHERE email = ? AND user_id != ?");
    $stmt->execute([$_POST['email'], $user_id]);
    if ($stmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'Email already exists'
        ]);
        exit;
    }

    $conn->beginTransaction();

    // Build update query
    $sql = "UPDATE tbl_users SET
                email = ?,
                role = ?,
                first_name = ?,
                middle_name = ?,
                last_name = ?,
                contact_number = ?,
                status = ?,
                email_verified = ?";
    
    $params = [
        $_POST['email'],
        $_POST['role'],
        $_POST['first_name'],
        $_POST['middle_name'] ?? null,
        $_POST['last_name'],
        $_POST['contact_number'] ?? null,
        $_POST['status'],
        $_POST['email_verified'] ?? 0
    ];

    // Update password if provided
    if (!empty($_POST['password'])) {
        $sql .= ", password = ?";
        $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
    }

    $sql .= " WHERE user_id = ?";
    $params[] = $user_id;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    // Handle role-specific data
    if ($_POST['role'] === 'student') {
        // Check if student record exists
        $stmt = $conn->prepare("SELECT student_id FROM tbl_students WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $studentExists = $stmt->fetch();

        if ($studentExists) {
            // Update existing student record
            $sqlStudent = "UPDATE tbl_students SET
                            student_number = ?,
                            course = ?,
                            year_level = ?,
                            section = ?
                          WHERE user_id = ?";

            $stmtStudent = $conn->prepare($sqlStudent);
            $stmtStudent->execute([
                $_POST['student_number'],
                $_POST['course'],
                $_POST['year_level'],
                $_POST['section'],
                $user_id
            ]);
        } else {
            // Insert new student record
            $sqlStudent = "INSERT INTO tbl_students (
                            user_id,
                            student_number,
                            course,
                            year_level,
                            section
                          ) VALUES (?, ?, ?, ?, ?)";

            $stmtStudent = $conn->prepare($sqlStudent);
            $stmtStudent->execute([
                $user_id,
                $_POST['student_number'],
                $_POST['course'],
                $_POST['year_level'],
                $_POST['section']
            ]);
        }

        // Delete counselor record if exists (role changed)
        $stmt = $conn->prepare("DELETE FROM tbl_counselors WHERE user_id = ?");
        $stmt->execute([$user_id]);

    } elseif ($_POST['role'] === 'counselor') {
        // Check if counselor record exists
        $stmt = $conn->prepare("SELECT counselor_id FROM tbl_counselors WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $counselorExists = $stmt->fetch();

        if ($counselorExists) {
            // Update existing counselor record
            $sqlCounselor = "UPDATE tbl_counselors SET
                              employee_number = ?,
                              position = ?,
                              specialization = ?,
                              license_number = ?
                            WHERE user_id = ?";

            $stmtCounselor = $conn->prepare($sqlCounselor);
            $stmtCounselor->execute([
                $_POST['employee_number'] ?? null,
                $_POST['position'] ?? 'Guidance Counselor',
                $_POST['specialization'] ?? null,
                $_POST['license_number'] ?? null,
                $user_id
            ]);
        } else {
            // Insert new counselor record
            $sqlCounselor = "INSERT INTO tbl_counselors (
                              user_id,
                              employee_number,
                              position,
                              specialization,
                              license_number
                            ) VALUES (?, ?, ?, ?, ?)";

            $stmtCounselor = $conn->prepare($sqlCounselor);
            $stmtCounselor->execute([
                $user_id,
                $_POST['employee_number'] ?? null,
                $_POST['position'] ?? 'Guidance Counselor',
                $_POST['specialization'] ?? null,
                $_POST['license_number'] ?? null
            ]);
        }

        // Delete student record if exists (role changed)
        $stmt = $conn->prepare("DELETE FROM tbl_students WHERE user_id = ?");
        $stmt->execute([$user_id]);

    } else {
        // Admin role - delete both student and counselor records if exist
        $stmt = $conn->prepare("DELETE FROM tbl_students WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        $stmt = $conn->prepare("DELETE FROM tbl_counselors WHERE user_id = ?");
        $stmt->execute([$user_id]);
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'User updated successfully'
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update user: ' . $e->getMessage()
    ]);
}
?>