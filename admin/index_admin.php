<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../index.php');
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

require_once '../config/db.php';

// Get admin info
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT first_name, last_name, email, profile_picture FROM tbl_users WHERE user_id = ?");
$stmt->execute([$user_id]);
$admin = $stmt->fetch();

$admin_name = $admin['first_name'] . ' ' . $admin['last_name'];
$admin_email = $admin['email'];
$admin_picture = $admin['profile_picture'] ?? 'default-avatar.png';

// Get statistics for sidebar badges
try {
    // Pending Concerns
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_student_concerns WHERE status = 'Pending'");
    $pending_concerns = $stmt->fetch()['total'];

    // Mental Health Assessments (Pending Review)
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_mental_health_assessments WHERE status = 'pending'");
    $pending_assessments = $stmt->fetch()['total'];

    // Unread Notifications
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    $unread_notifications = $stmt->fetch()['total'];
} catch (PDOException $e) {
    $pending_concerns = 0;
    $pending_assessments = 0;
    $unread_notifications = 0;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SERENE</title>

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
    <link rel="stylesheet" href="index_admin.css">
</head>

<body>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo-container">
                <div class="logo-icon">
                    <i class="fas fa-heart-pulse"></i>
                </div>
                <div class="logo-text">
                    <h4>SERENE</h4>
                    <span>Admin Portal</span>
                </div>
            </div>
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="sidebar-menu">
            <nav>
                <ul>
                    <li class="menu-item active" data-page="dashboard">
                        <a href="#dashboard">
                            <i class="fas fa-home"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="menu-item" data-page="incidents">
                        <a href="#incidents">
                            <i class="fas fa-file-alt"></i>
                            <span>Incident Management</span>
                        </a>
                    </li>
                    <li class="menu-item" data-page="mental-health">
                        <a href="#mental-health">
                            <i class="fas fa-brain"></i>
                            <span>Mental Health Concerns</span>
                            <?php if ($pending_assessments > 0): ?>
                                <span class="badge-notification"><?= $pending_assessments ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="menu-item" data-page="student-concerns">
                        <a href="#student-concerns">
                            <i class="fas fa-comment-dots"></i>
                            <span>Student Concerns</span>
                            <?php if ($pending_concerns > 0): ?>
                                <span class="badge-notification"><?= $pending_concerns ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="menu-item" data-page="active-cases">
                        <a href="#active-cases">
                            <i class="fas fa-folder-open"></i>
                            <span>Active Cases</span>
                        </a>
                    </li>
                    <li class="menu-item" data-page="user-monitoring">
                        <a href="#user-monitoring">
                            <i class="fas fa-users"></i>
                            <span>User Monitoring</span>
                        </a>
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

                    <li class="menu-divider"></li>

                    <li class="menu-item" data-page="settings">
                        <a href="#settings">
                            <i class="fas fa-cog"></i>
                            <span>Settings</span>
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

        <div class="sidebar-footer">
            <div class="admin-profile">
                <div class="admin-avatar">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="admin-info">
                    <h6><?= htmlspecialchars($admin_name) ?></h6>
                    <span>Administrator</span>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">

        <!-- Top Navbar -->
        <nav class="top-navbar">
            <div class="navbar-left">
                <button class="menu-toggle" id="menuToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="page-title">
                    <h5 id="currentPageTitle">Dashboard</h5>
                    <span class="breadcrumb" id="breadcrumb">Home / Dashboard</span>
                </div>
            </div>

            <div class="navbar-right">
                <!-- Search Bar -->
                <div class="search-bar">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Search..." id="searchInput">
                </div>

                <!-- Notifications -->
                <div class="nav-item dropdown">
                    <button class="icon-button" id="notificationBtn">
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
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <div class="profile-text">
                            <span class="profile-name"><?= htmlspecialchars($admin['first_name']) ?></span>
                            <span class="profile-role">Admin</span>
                        </div>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="dropdown-menu" id="profileDropdownMenu">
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
        </nav>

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
    <script src="index_admin.js"></script>

</body>

</html>