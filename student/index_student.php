<?php
session_start();

// Check if user is logged in and is student
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../index.php');
    exit;
}

if ($_SESSION['role'] !== 'student') {
    header('Location: ../index.php');
    exit;
}

require_once '../config/db.php';

// Get student info WITH PROFILE PICTURE BLOB
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("
    SELECT u.first_name, u.last_name, u.email, u.profile_picture, u.profile_picture_blob,
           s.student_id, s.student_number, s.course, s.year_level, s.section
    FROM tbl_users u
    INNER JOIN tbl_students s ON u.user_id = s.user_id
    WHERE u.user_id = ?
");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

// Check if student exists
if (!$student) {
    session_destroy();
    header('Location: ../index.php');
    exit;
}

// Extract student data
$student_name = $student['first_name'] . ' ' . $student['last_name'];
$student_email = $student['email'];
$student_number = $student['student_number'];
$student_id = $student['student_id'];
$course = $student['course'];
$year_section = $student['year_level'] . '-' . $student['section'];

// ✅ PROCESS PROFILE PICTURE (BLOB PRIORITY)
$profilePicture = 'default-avatar.png';
if (!empty($student['profile_picture_blob'])) {
    // Use BLOB data (newly uploaded pictures)
    $profilePicture = 'data:image/jpeg;base64,' . base64_encode($student['profile_picture_blob']);
} elseif (!empty($student['profile_picture']) && $student['profile_picture'] !== 'default-avatar.png') {
    // Use file path (legacy pictures)
    $profilePicture = 'uploads/profiles/' . $student['profile_picture'];
}

// Store in session for use in loaded pages
$_SESSION['student_id'] = $student_id;
$_SESSION['first_name'] = $student['first_name'];
$_SESSION['last_name'] = $student['last_name'];
$_SESSION['profile_picture'] = $profilePicture;

// Get statistics for student dashboard
try {
    // Pending Concerns
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_student_concerns WHERE student_id = ? AND status = 'Pending'");
    $stmt->execute([$student_id]);
    $pending_concerns = $stmt->fetch()['total'];

    // Total Concerns
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_student_concerns WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $total_concerns = $stmt->fetch()['total'];

    // Pending Appointments
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_appointments WHERE student_id = ? AND status = 'Pending'");
    $stmt->execute([$student_id]);
    $pending_appointments = $stmt->fetch()['total'];

    // Total Appointments
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_appointments WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $total_appointments = $stmt->fetch()['total'];

    // Unread Notifications
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    $unread_notifications = $stmt->fetch()['total'];
} catch (PDOException $e) {
    $pending_concerns = 0;
    $total_concerns = 0;
    $pending_appointments = 0;
    $total_appointments = 0;
    $unread_notifications = 0;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - SERENE</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.0/dist/sweetalert2.min.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="index_student.css">
</head>

<body>

    <!-- Top Navbar -->
    <nav class="top-navbar">
        <div class="navbar-container">
            <div class="navbar-left">
                <button class="menu-toggle" id="menuToggle">
                    <i class="fas fa-bars"></i>
                </button>

                <div class="brand-logo">
                    <div class="logo-icon">
                        <i class="fas fa-heart-pulse"></i>
                    </div>
                    <div class="logo-text">
                        <h4>SERENE</h4>
                        <span>Student Portal</span>
                    </div>
                </div>
            </div>

            <div class="navbar-right">
                <!-- Search Bar -->
                <div class="search-bar">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Search..." id="searchInput">
                </div>

                <!-- Notifications -->
                <div class="nav-item">
                    <button class="icon-button" id="notificationBtn" title="Notifications">
                        <i class="fas fa-bell"></i>
                        <?php if ($unread_notifications > 0): ?>
                            <span class="notification-badge"><?= $unread_notifications ?></span>
                        <?php endif; ?>
                    </button>
                </div>

                <!-- Profile Dropdown -->
                <div class="nav-item dropdown">
                    <button class="profile-button" id="profileDropdown">
                        <div class="profile-avatar">
                            <?php if ($profilePicture !== 'default-avatar.png'): ?>
        <img src="<?= $profilePicture ?>" alt="Profile" class="profile-avatar-img">
    <?php else: ?>
        <i class="fas fa-user-graduate"></i>
    <?php endif; ?>
                        </div>
                        <div class="profile-info">
                            <span class="profile-name"><?= htmlspecialchars($student['first_name']) ?></span>
                            <span class="profile-role">Student</span>
                        </div>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="dropdown-menu" id="profileDropdownMenu">
                        <div class="dropdown-header">
                            <div class="dropdown-avatar">
    <?php if ($profilePicture !== 'default-avatar.png'): ?>
        <img src="<?= $profilePicture ?>" alt="Profile" class="profile-avatar-img-small">
    <?php else: ?>
        <i class="fas fa-user-graduate"></i>
    <?php endif; ?>
</div>
                            <div class="dropdown-info">
                                <strong><?= htmlspecialchars($student_name) ?></strong>
                                <small><?= htmlspecialchars($student_number) ?></small>
                            </div>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a href="#profile" class="menu-link-profile">
                            <i class="fas fa-user"></i> My Profile
                        </a>
                        <a href="#settings" class="menu-link-settings">
                            <i class="fas fa-cog"></i> Settings
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="#" class="logout-link">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">

        <!-- Student Profile Card -->
        <div class="student-profile-card">
            <div class="profile-avatar-large">
    <?php if ($profilePicture !== 'default-avatar.png'): ?>
        <img src="<?= $profilePicture ?>" alt="Profile" class="profile-avatar-img">
    <?php else: ?>
        <i class="fas fa-user-graduate"></i>
    <?php endif; ?>
</div>
            <h6><?= htmlspecialchars($student_name) ?></h6>
            <p class="student-number"><?= htmlspecialchars($student_number) ?></p>
            <p class="course-info"><?= htmlspecialchars($course) ?> <?= htmlspecialchars($year_section) ?></p>
        </div>

        <!-- Sidebar Menu -->
        <div class="sidebar-menu">
            <nav>
                <ul>
                    <li class="menu-item active" data-page="dashboard">
                        <a href="#dashboard">
                            <i class="fas fa-home"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>

                    <li class="menu-section-title">
                        <span>Mental Health</span>
                    </li>

                    <li class="menu-item" data-page="mental-health-checker">
                        <a href="#mental-health-checker">
                            <i class="fas fa-brain"></i>
                            <span>Mental Health Checker</span>
                        </a>
                    </li>

                    <li class="menu-section-title">
                        <span>Support & Help</span>
                    </li>

                    <li class="menu-item" data-page="submit-concern">
                        <a href="#submit-concern">
                            <i class="fas fa-comment-medical"></i>
                            <span>Submit Concern</span>
                        </a>
                    </li>

                    <li class="menu-item" data-page="my-submissions">
                        <a href="#my-submissions">
                            <i class="fas fa-clipboard-list"></i>
                            <span>My Submissions</span>
                            <?php if ($pending_concerns > 0): ?>
                                <span class="badge-notification"><?= $pending_concerns ?></span>
                            <?php endif; ?>
                        </a>
                    </li>

                    <li class="menu-section-title">
                        <span>Appointments</span>
                    </li>

                    <li class="menu-item" data-page="book-appointment">
                        <a href="#book-appointment">
                            <i class="fas fa-calendar-plus"></i>
                            <span>Book Appointment</span>
                        </a>
                    </li>

                    <li class="menu-item" data-page="my-appointments">
                        <a href="#my-appointments">
                            <i class="fas fa-calendar-check"></i>
                            <span>My Appointments</span>
                            <?php if ($pending_appointments > 0): ?>
                                <span class="badge-notification"><?= $pending_appointments ?></span>
                            <?php endif; ?>
                        </a>
                    </li>

                    <li class="menu-section-title">
                        <span>Account</span>
                    </li>

                    <li class="menu-item" data-page="notifications">
                        <a href="#notifications">
                            <i class="fas fa-bell"></i>
                            <span>Notifications</span>
                            <?php if ($unread_notifications > 0): ?>
                                <span class="badge-notification"><?= $unread_notifications ?></span>
                            <?php endif; ?>
                        </a>
                    </li>

                    <li class="menu-item">
                        <a href="#" class="logout-link">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>

        <!-- Sidebar Footer -->
        <div class="sidebar-footer">
            <div class="help-card">
                <i class="fas fa-question-circle"></i>
                <div>
                    <strong>Need Help?</strong>
                    <p>Contact the Guidance Office</p>
                </div>
            </div>
        </div>

    </aside>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">

        <!-- Page Header -->
        <div class="page-header">
            <div class="page-title-section">
                <h5 id="currentPageTitle">Dashboard</h5>
                <span class="breadcrumb" id="breadcrumb">Home / Dashboard</span>
            </div>
        </div>

        <!-- Content Area - AJAX Content Will Load Here -->
        <div class="content-wrapper">
            <div id="pageContent">
                <!-- Pages will be loaded here via AJAX -->
                <div class="text-center py-5">
                    <div class="spinner-border text-maroon" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-3 text-muted">Loading dashboard...</p>
                </div>
            </div>
        </div>

    </main>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner-border text-light" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.0/dist/sweetalert2.all.min.js"></script>

    <!-- Custom JS -->
    <script src="index_student.js"></script>

</body>

</html>