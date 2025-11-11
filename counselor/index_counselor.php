<?php
session_start();

// Check if user is logged in and is counselor
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../index.php');
    exit;
}

if ($_SESSION['role'] !== 'counselor') {
    header('Location: ../index.php');
    exit;
}

require_once '../config/db.php';

// Get counselor info
$user_id = $_SESSION['user_id'];

try {
    $stmt = $conn->prepare("
        SELECT u.first_name, u.last_name, u.email, u.profile_picture,
               c.counselor_id, c.employee_number, c.specialization, c.position, c.availability_status
        FROM tbl_users u
        INNER JOIN tbl_counselors c ON u.user_id = c.user_id
        WHERE u.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $counselor = $stmt->fetch();

    // Check if counselor data exists
    if (!$counselor) {
        session_destroy();
        header('Location: ../index.php?error=invalid_user');
        exit;
    }

    // Store in session for future use
    $_SESSION['first_name'] = $counselor['first_name'];
    $_SESSION['last_name'] = $counselor['last_name'];

    $counselor_name = $counselor['first_name'] . ' ' . $counselor['last_name'];
    $counselor_id = $counselor['counselor_id'];
    $employee_number = $counselor['employee_number'] ?? 'N/A';
    $specialization = $counselor['specialization'] ?? 'General Counseling';
    $position = $counselor['position'] ?? 'Guidance Counselor';

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

// Get statistics
$pending_assessments = 0;
$flagged_assessments = 0;
$my_concerns = 0;
$pending_appointments = 0;
$today_appointments = 0;
$active_cases = 0;
$unread_notifications = 0;

try {
    // Pending Mental Health Assessments
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_mental_health_assessments WHERE status = 'pending'");
    $result = $stmt->fetch();
    $pending_assessments = $result ? (int)$result['total'] : 0;

    // Flagged Assessments
    $stmt = $conn->query("SELECT COUNT(*) as total FROM tbl_mental_health_assessments WHERE severity_level IN ('Moderately Severe', 'Severe') AND status = 'pending'");
    $result = $stmt->fetch();
    $flagged_assessments = $result ? (int)$result['total'] : 0;

    // My Concerns
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_student_concerns WHERE assigned_counselor_id = ? AND status IN ('Pending', 'In Progress')");
    $stmt->execute([$counselor_id]);
    $result = $stmt->fetch();
    $my_concerns = $result ? (int)$result['total'] : 0;

    // Pending Appointments
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_appointments WHERE counselor_id = ? AND status = 'Pending'");
    $stmt->execute([$counselor_id]);
    $result = $stmt->fetch();
    $pending_appointments = $result ? (int)$result['total'] : 0;

    // Today's Appointments
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_appointments WHERE counselor_id = ? AND appointment_date = CURDATE()");
    $stmt->execute([$counselor_id]);
    $result = $stmt->fetch();
    $today_appointments = $result ? (int)$result['total'] : 0;

    // Active Cases
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_active_cases WHERE counselor_id = ? AND status = 'Active'");
    $stmt->execute([$counselor_id]);
    $result = $stmt->fetch();
    $active_cases = $result ? (int)$result['total'] : 0;

    // Unread Notifications
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tbl_notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    $unread_notifications = $result ? (int)$result['total'] : 0;

} catch (PDOException $e) {
    // Silent fail for statistics
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Counselor Dashboard - SERENE</title>
    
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
    <link rel="stylesheet" href="index_counselor.css">
</head>
<body>

    <!-- Top Navbar -->
    <nav class="top-navbar">
        <div class="navbar-container">
            <div class="navbar-left">
                <button class="sidebar-toggle-btn" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                
                <div class="brand-section">
                    <div class="brand-logo">
                        <i class="fas fa-heart-pulse"></i>
                    </div>
                    <div class="brand-text">
                        <h4>SERENE</h4>
                        <span>Counselor Portal</span>
                    </div>
                </div>
            </div>
            
            <div class="navbar-center">
                <div class="page-title-section">
                    <h5 id="currentPageTitle">Dashboard</h5>
                    <span class="breadcrumb" id="breadcrumb">Home / Dashboard</span>
                </div>
            </div>
            
            <div class="navbar-right">
                <!-- Search -->
                <div class="search-container">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Search students, concerns...">
                </div>

                <!-- Notifications -->
                <button class="nav-icon-btn" id="notificationBtn" title="Notifications">
                    <i class="fas fa-bell"></i>
                    <?php if($unread_notifications > 0): ?>
                        <span class="notification-badge"><?= $unread_notifications ?></span>
                    <?php endif; ?>
                </button>

                <!-- Profile Dropdown -->
                <div class="profile-dropdown">
                    <button class="profile-btn" id="profileBtn">
                        <div class="profile-avatar">
                            <i class="fas fa-user-md"></i>
                        </div>
                        <div class="profile-details">
                            <span class="profile-name"><?= htmlspecialchars($counselor['first_name']) ?></span>
                            <span class="profile-role">Counselor</span>
                        </div>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="profile-menu" id="profileMenu">
                        <div class="profile-menu-header">
                            <div class="profile-menu-avatar">
                                <i class="fas fa-user-md"></i>
                            </div>
                            <div class="profile-menu-info">
                                <strong><?= htmlspecialchars($counselor_name) ?></strong>
                                <small><?= htmlspecialchars($employee_number) ?></small>
                                <small class="text-muted"><?= htmlspecialchars($position) ?></small>
                            </div>
                        </div>
                        <div class="profile-menu-divider"></div>
                        <a href="#" class="profile-menu-item menu-link-profile">
                            <i class="fas fa-user"></i> My Profile
                        </a>
                        <a href="#" class="profile-menu-item menu-link-settings">
                            <i class="fas fa-cog"></i> Settings
                        </a>
                        <div class="profile-menu-divider"></div>
                        <a href="#" class="profile-menu-item logout-link">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        
        <!-- Counselor Info Card -->
        <div class="counselor-card">
            <div class="counselor-avatar">
                <i class="fas fa-user-md"></i>
            </div>
            <h6><?= htmlspecialchars($counselor_name) ?></h6>
            <p class="counselor-title"><?= htmlspecialchars($position) ?></p>
            <p class="counselor-spec"><i class="fas fa-star"></i> <?= htmlspecialchars($specialization) ?></p>
            <div class="availability-badge">
                <span class="status-indicator status-available"></span>
                <span>Available</span>
            </div>
        </div>

        <!-- Navigation Menu -->
        <nav class="sidebar-nav">
            <ul class="nav-list">
                <li class="nav-item active" data-page="dashboard">
                    <a href="#dashboard">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <li class="nav-divider">
                    <span>Student Support</span>
                </li>
                
                <li class="nav-item" data-page="mental-health-reports">
                    <a href="#mental-health-reports">
                        <i class="fas fa-brain"></i>
                        <span>Mental Health Reports</span>
                        <?php if($flagged_assessments > 0): ?>
                            <span class="nav-badge badge-danger"><?= $flagged_assessments ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                
                <li class="nav-item" data-page="student-concerns">
                    <a href="#student-concerns">
                        <i class="fas fa-comment-dots"></i>
                        <span>Student Concerns</span>
                        <?php if($my_concerns > 0): ?>
                            <span class="nav-badge badge-warning"><?= $my_concerns ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                
                <li class="nav-item" data-page="appointments">
                    <a href="#appointments">
                        <i class="fas fa-calendar-check"></i>
                        <span>Appointments</span>
                        <?php if($pending_appointments > 0): ?>
                            <span class="nav-badge badge-info"><?= $pending_appointments ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                
                <li class="nav-divider">
                    <span>Case Management</span>
                </li>
                
                <li class="nav-item" data-page="incident-reports">
                    <a href="#incident-reports">
                        <i class="fas fa-file-alt"></i>
                        <span>Incident Reports</span>
                    </a>
                </li>
                
                <li class="nav-item" data-page="active-cases">
                    <a href="#active-cases">
                        <i class="fas fa-folder-open"></i>
                        <span>Active Cases</span>
                        <?php if($active_cases > 0): ?>
                            <span class="nav-badge badge-success"><?= $active_cases ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                
                <li class="nav-divider">
                    <span>Communication</span>
                </li>
                
                <li class="nav-item" data-page="notifications">
                    <a href="#notifications">
                        <i class="fas fa-bell"></i>
                        <span>Notifications</span>
                        <?php if($unread_notifications > 0): ?>
                            <span class="nav-badge badge-primary"><?= $unread_notifications ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                
                <li class="nav-divider"></li>
                
                <li class="nav-item">
                    <a href="#" class="logout-link">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Quick Stats -->
        <div class="quick-stats">
            <h6>Today's Overview</h6>
            <div class="stat-item">
                <i class="fas fa-calendar-day"></i>
                <div>
                    <strong><?= $today_appointments ?></strong>
                    <span>Appointments Today</span>
                </div>
            </div>
            <div class="stat-item">
                <i class="fas fa-tasks"></i>
                <div>
                    <strong><?= $my_concerns ?></strong>
                    <span>Active Concerns</span>
                </div>
            </div>
        </div>

    </aside>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <div class="content-container">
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
    <script src="index_counselor.js"></script>

</body>
</html>