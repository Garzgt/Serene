<?php
/**
 * Create New User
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
    if (empty($_POST['email']) || empty($_POST['password']) || 
        empty($_POST['first_name']) || empty($_POST['last_name']) || 
        empty($_POST['role'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Please fill all required fields'
        ]);
        exit;
    }

    // Check if email already exists
    $stmt = $conn->prepare("SELECT user_id FROM tbl_users WHERE email = ?");
    $stmt->execute([$_POST['email']]);
    if ($stmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'Email already exists'
        ]);
        exit;
    }

    $conn->beginTransaction();

    // Hash password
    $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Insert user
    $sql = "INSERT INTO tbl_users (
                email,
                password,
                role,
                first_name,
                middle_name,
                last_name,
                contact_number,
                status,
                email_verified
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $_POST['email'],
        $hashedPassword,
        $_POST['role'],
        $_POST['first_name'],
        $_POST['middle_name'] ?? null,
        $_POST['last_name'],
        $_POST['contact_number'] ?? null,
        $_POST['status'] ?? 'active',
        $_POST['email_verified'] ?? 0
    ]);

    $user_id = $conn->lastInsertId();

    // Insert role-specific data
    if ($_POST['role'] === 'student') {
        // Validate student fields
        if (empty($_POST['student_number']) || empty($_POST['course']) || 
            empty($_POST['year_level']) || empty($_POST['section'])) {
            $conn->rollBack();
            echo json_encode([
                'success' => false,
                'message' => 'Please fill all student information fields'
            ]);
            exit;
        }

        // Check if student number already exists
        $stmt = $conn->prepare("SELECT student_id FROM tbl_students WHERE student_number = ?");
        $stmt->execute([$_POST['student_number']]);
        if ($stmt->fetch()) {
            $conn->rollBack();
            echo json_encode([
                'success' => false,
                'message' => 'Student number already exists'
            ]);
            exit;
        }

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

    } elseif ($_POST['role'] === 'counselor') {
        // Check if employee number already exists (if provided)
        if (!empty($_POST['employee_number'])) {
            $stmt = $conn->prepare("SELECT counselor_id FROM tbl_counselors WHERE employee_number = ?");
            $stmt->execute([$_POST['employee_number']]);
            if ($stmt->fetch()) {
                $conn->rollBack();
                echo json_encode([
                    'success' => false,
                    'message' => 'Employee number already exists'
                ]);
                exit;
            }
        }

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

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'User created successfully',
        'user_id' => $user_id
    ]);

} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create user: ' . $e->getMessage()
    ]);
}
?>