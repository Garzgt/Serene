<?php
session_start();

// Check if already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    // Redirect based on role
    switch ($_SESSION['role']) {
        case 'student':
            header('Location: student/index_student.php');
            exit;
        case 'counselor':
            header('Location: counselor/index_counselor.php');
            exit;
        case 'admin':
            header('Location: admin/index_admin.php');
            exit;
    }
}

// Check for Remember Me cookie
require_once 'auth/check_remember.php';
?>





<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SERENE - Mental Health & Guidance System | PamSU</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- Main Container -->
    <div class="landing-container">
        
        <!-- Left Side - Information -->
        <div class="info-side">
            <div class="info-content">
                
                <!-- Logo & Brand -->
                <div class="brand-section">
                    <div class="logo-circle">
                        <i class="fas fa-heart-pulse"></i>
                    </div>
                    <h1 class="brand-title">SERENE</h1>
                    <p class="brand-subtitle">Student Excellence & Resource for Emotional and Navigational Empowerment</p>
                </div>

                <!-- Description -->
                <div class="description-section">
                    <h2 class="info-title">Welcome to Mental Wellness</h2>
                    <p class="info-text">
                        A comprehensive web-based guidance counseling and mental health monitoring system 
                        designed exclusively for <strong>PamSU - Sto. Tomas Campus</strong> students.
                    </p>
                </div>

                <!-- Features Grid -->
                <div class="features-grid">
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-brain"></i>
                        </div>
                        <div class="feature-text">
                            <h4>Mental Health Check</h4>
                            <p>PHQ-9 & GAD-7 assessments</p>
                        </div>
                    </div>

                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <div class="feature-text">
                            <h4>Confidential Support</h4>
                            <p>Private & secure counseling</p>
                        </div>
                    </div>

                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="feature-text">
                            <h4>Easy Scheduling</h4>
                            <p>Book appointments online</p>
                        </div>
                    </div>

                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="feature-text">
                            <h4>Progress Tracking</h4>
                            <p>Monitor your wellness journey</p>
                        </div>
                    </div>
                </div>

                <!-- Footer Info -->
                <div class="footer-info">
                    <p class="university-name">
                        <i class="fas fa-university"></i>
                        Pamantasan ng Silangan University
                    </p>
                    <p class="campus-name">Sto. Tomas Campus - Office of Student Affairs</p>
                </div>

            </div>
        </div>

        <!-- Right Side - Login Form -->
        <div class="login-side">
            <div class="login-content">
                
                <!-- Login Card -->
                <div class="login-card">
                    
                    <!-- Header -->
                    <div class="login-header">
                        <h2>Welcome Back!</h2>
                        <p>Sign in to access your account</p>
                    </div>

                    <!-- Alert Messages -->
                    <div id="alertMessage" class="alert-container" style="display: none;">
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <span id="alertText"></span>
                        </div>
                    </div>

                    <!-- Login Form -->
                    <form id="loginForm" action="auth/authenticate.php" method="POST">
                        
                        <!-- Email Input -->
                        <div class="form-group">
                            <label for="email" class="form-label">
                                <i class="fas fa-envelope me-2"></i>Email Address
                            </label>
                            <input 
                                type="email" 
                                class="form-control" 
                                id="email" 
                                name="email" 
                                placeholder="your.email@example.com"
                                required
                                autocomplete="email"
                            >
                            <div class="invalid-feedback">
                                Please enter a valid email address.
                            </div>
                        </div>

                        <!-- Password Input -->
                        <div class="form-group">
                            <label for="password" class="form-label">
                                <i class="fas fa-lock me-2"></i>Password
                            </label>
                            <div class="password-wrapper">
                                <input 
                                    type="password" 
                                    class="form-control" 
                                    id="password" 
                                    name="password" 
                                    placeholder="Enter your password"
                                    required
                                    autocomplete="current-password"
                                >
                                <button type="button" class="password-toggle" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback">
                                Password is required.
                            </div>
                        </div>

                        <!-- Remember Me & Forgot Password -->
                        <div class="form-options">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="rememberMe" name="remember">
                                <label class="form-check-label" for="rememberMe">
                                    Remember me
                                </label>
                            </div>
                            <a href="#forgotPassword" class="forgot-link" id="forgotPasswordLink">Forgot Password?</a>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" class="btn-login" id="loginBtn">
                            <span class="btn-text">Sign In</span>
                            <span class="btn-loader" style="display: none;">
                                <i class="fas fa-spinner fa-spin"></i> Signing in...
                            </span>
                        </button>

                    </form>

                    <!-- Divider -->
                    <div class="divider">
                        <span>OR</span>
                    </div>

                    <!-- Register Link -->
                    <div class="register-section">
                        <p>Don't have an account?</p>
                       <a href="auth/register/register.php" class="btn-register">
                            <i class="fas fa-user-plus me-2"></i>Register as Student
                        </a>
                    </div>

                    <!-- Help Links -->
                    <div class="help-links">
                        <a href="#" data-bs-toggle="modal" data-bs-target="#helpModal">
                            <i class="fas fa-question-circle me-1"></i>Need Help?
                        </a>
                        <span class="separator">•</span>
                        <a href="#" data-bs-toggle="modal" data-bs-target="#privacyModal">
                            <i class="fas fa-shield-alt me-1"></i>Privacy Policy
                        </a>
                    </div>

                </div>

            </div>
        </div>

    </div>

    <!-- Help Modal -->
    <div class="modal fade" id="helpModal" tabindex="-1" aria-labelledby="helpModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="helpModalLabel">
                        <i class="fas fa-info-circle me-2"></i>Need Help?
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h6><strong>How to Login:</strong></h6>
                    <ol>
                        <li>Enter your registered email address</li>
                        <li>Enter your password</li>
                        <li>Click "Sign In"</li>
                    </ol>
                    
                    <h6 class="mt-3"><strong>Don't have an account?</strong></h6>
                    <p>Click on "Register as Student" to create a new account.</p>
                    
                    <h6 class="mt-3"><strong>Forgot your password?</strong></h6>
                    <p>Click on "Forgot Password?" link below the password field.</p>
                    
                    <h6 class="mt-3"><strong>Contact Guidance Office:</strong></h6>
                    <p>
                        <i class="fas fa-envelope me-2"></i>guidance@pamsu.edu.ph<br>
                        <i class="fas fa-phone me-2"></i>(043) XXX-XXXX<br>
                        <i class="fas fa-map-marker-alt me-2"></i>Student Affairs Office, PamSU - Sto. Tomas Campus
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Privacy Modal -->
    <div class="modal fade" id="privacyModal" tabindex="-1" aria-labelledby="privacyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="privacyModalLabel">
                        <i class="fas fa-shield-alt me-2"></i>Privacy & Confidentiality
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h6><strong>Your Privacy Matters</strong></h6>
                    <p>
                        All information shared through the SERENE system is strictly confidential 
                        and will only be accessed by authorized guidance counselors and administrators.
                    </p>
                    
                    <h6 class="mt-3"><strong>Data Protection</strong></h6>
                    <ul>
                        <li>All data is encrypted and securely stored</li>
                        <li>Mental health assessments are private and confidential</li>
                        <li>Only you and assigned counselors can view your records</li>
                        <li>Your personal information will not be shared with third parties</li>
                    </ul>
                    
                    <h6 class="mt-3"><strong>Your Rights</strong></h6>
                    <ul>
                        <li>Right to access your data</li>
                        <li>Right to request data correction</li>
                        <li>Right to confidential counseling services</li>
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>





    <!-- ============================================ -->
    <!-- FORGOT PASSWORD MODALS - ADD THIS SECTION -->
    <!-- ============================================ -->

    <!-- Modal 1: Enter Email -->
    <div class="modal fade" id="forgotPasswordModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-maroon text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-key me-2"></i>Forgot Password
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <div class="forgot-icon">
                            <i class="fas fa-lock"></i>
                        </div>
                        <p class="text-muted mt-3">
                            Enter your registered PamSU email address and we'll send you a verification code to reset your password.
                        </p>
                    </div>
                    
                    <form id="forgotPasswordForm">
                        <div class="mb-3">
                            <label for="forgot_email" class="form-label">PamSU Email Address</label>
                            <input 
                                type="email" 
                                class="form-control" 
                                id="forgot_email" 
                                name="forgot_email" 
                                placeholder="your.email@pampangastateu.edu.ph"
                                required
                            >
                            <div class="invalid-feedback">Please enter a valid PamSU email</div>
                        </div>
                        
                        <div id="forgotEmailError" class="alert alert-danger" style="display: none;">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <span id="forgotEmailErrorText"></span>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-maroon" id="sendResetCodeBtn">
                        <span class="btn-text">
                            <i class="fas fa-paper-plane me-1"></i>Send Code
                        </span>
                        <span class="btn-loader" style="display: none;">
                            <i class="fas fa-spinner fa-spin"></i> Sending...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal 2: Verify Code -->
    <div class="modal fade" id="verifyResetCodeModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-maroon text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-shield-check me-2"></i>Verify Code
                    </h5>
                </div>
                <div class="modal-body text-center">
                    <div class="mb-4">
                        <div class="verification-icon">
                            <i class="fas fa-envelope-circle-check"></i>
                        </div>
                        <h5 class="mt-3">Enter Verification Code</h5>
                        <p class="text-muted">
                            We've sent a 6-digit code to:<br>
                            <strong id="resetEmailDisplay"></strong>
                        </p>
                    </div>
                    
                    <!-- Code Input -->
                    <div class="verification-input-group">
                        <input type="text" class="reset-code-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                        <input type="text" class="reset-code-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                        <input type="text" class="reset-code-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                        <input type="text" class="reset-code-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                        <input type="text" class="reset-code-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                        <input type="text" class="reset-code-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                    </div>
                    
                    <!-- Error Message -->
                    <div id="resetCodeError" class="alert alert-danger mt-3" style="display: none;">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <span id="resetCodeErrorText"></span>
                    </div>
                    
                    <!-- Timer -->
                    <div class="mt-3">
                        <p class="text-muted mb-2">
                            <i class="fas fa-clock me-1"></i>
                            Code expires in: <span id="resetTimer" class="text-danger fw-bold">10:00</span>
                        </p>
                    </div>
                    
                    <!-- Resend Link -->
                    <div class="mt-2">
                        <button type="button" class="btn btn-link btn-sm" id="resendResetCode" disabled>
                            <i class="fas fa-redo me-1"></i>Resend Code
                        </button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="backToEmailStep">
                        <i class="fas fa-arrow-left me-1"></i>Back
                    </button>
                    <button type="button" class="btn btn-maroon" id="verifyResetCodeBtn">
                        <span class="verify-text">Verify Code</span>
                        <span class="verify-loader" style="display: none;">
                            <i class="fas fa-spinner fa-spin"></i> Verifying...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal 3: Reset Password -->
    <div class="modal fade" id="resetPasswordModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-maroon text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-lock-open me-2"></i>Create New Password
                    </h5>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <div class="forgot-icon">
                            <i class="fas fa-check-circle text-success"></i>
                        </div>
                        <p class="text-muted mt-3">
                            Code verified! Now create your new password.
                        </p>
                    </div>
                    
                    <form id="newPasswordForm">
                        <!-- New Password -->
                        <div class="mb-3">
                            <label for="new_password" class="form-label">
                                New Password <span class="text-danger">*</span>
                            </label>
                            <div class="password-wrapper">
                                <input 
                                    type="password" 
                                    class="form-control" 
                                    id="new_password" 
                                    name="new_password" 
                                    placeholder="Enter new password"
                                    required
                                >
                                <button type="button" class="password-toggle" id="toggleNewPassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength mt-2">
                                <div class="password-strength-bar" id="newStrengthBar"></div>
                            </div>
                            <div class="password-requirements mt-2">
                                <small><strong>Password must contain:</strong></small>
                                <ul id="newPasswordReqs" style="font-size: 12px; margin-top: 5px; list-style: none; padding-left: 0;">
                                    <li id="new-req-length"><i class="fas fa-circle"></i> At least 8 characters</li>
                                    <li id="new-req-uppercase"><i class="fas fa-circle"></i> One uppercase letter</li>
                                    <li id="new-req-lowercase"><i class="fas fa-circle"></i> One lowercase letter</li>
                                    <li id="new-req-number"><i class="fas fa-circle"></i> One number</li>
                                </ul>
                            </div>
                        </div>

                        <!-- Confirm New Password -->
                        <div class="mb-3">
                            <label for="confirm_new_password" class="form-label">
                                Confirm New Password <span class="text-danger">*</span>
                            </label>
                            <div class="password-wrapper">
                                <input 
                                    type="password" 
                                    class="form-control" 
                                    id="confirm_new_password" 
                                    name="confirm_new_password" 
                                    placeholder="Re-enter new password"
                                    required
                                >
                                <button type="button" class="password-toggle" id="toggleConfirmNewPassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback">Passwords do not match</div>
                        </div>
                        
                        <div id="resetPasswordError" class="alert alert-danger" style="display: none;">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <span id="resetPasswordErrorText"></span>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-maroon w-100" id="resetPasswordBtn">
                        <span class="btn-text">
                            <i class="fas fa-check me-1"></i>Reset Password
                        </span>
                        <span class="btn-loader" style="display: none;">
                            <i class="fas fa-spinner fa-spin"></i> Resetting...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Modal Styles -->
    <style>
    .bg-maroon {
        background: linear-gradient(135deg, #800000 0%, #5C0000 100%);
    }

    .btn-maroon {
        background: linear-gradient(135deg, #800000 0%, #5C0000 100%);
        color: white;
        border: none;
        padding: 10px 20px;
        font-weight: 500;
        transition: all 0.3s ease;
    }

    .btn-maroon:hover {
        background: linear-gradient(135deg, #5C0000 0%, #800000 100%);
        color: white;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(128, 0, 0, 0.3);
    }

    .forgot-icon {
        width: 80px;
        height: 80px;
        background: rgba(128, 0, 0, 0.1);
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 40px;
        color: #800000;
    }

    .verification-icon {
        width: 100px;
        height: 100px;
        background: rgba(128, 0, 0, 0.1);
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 48px;
        color: #800000;
    }

    .verification-input-group {
        display: flex;
        gap: 10px;
        justify-content: center;
        margin: 20px 0;
    }

    .reset-code-input {
        width: 50px;
        height: 60px;
        text-align: center;
        font-size: 24px;
        font-weight: bold;
        border: 2px solid #dee2e6;
        border-radius: 8px;
        transition: all 0.3s ease;
    }

    .reset-code-input:focus {
        outline: none;
        border-color: #800000;
        box-shadow: 0 0 0 3px rgba(128, 0, 0, 0.1);
    }

    .reset-code-input.error {
        border-color: #dc3545;
        animation: shake 0.5s;
    }

    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
        20%, 40%, 60%, 80% { transform: translateX(5px); }
    }

    .password-strength {
        height: 5px;
        background: #e0e0e0;
        border-radius: 3px;
        overflow: hidden;
    }

    .password-strength-bar {
        height: 100%;
        width: 0%;
        transition: all 0.3s ease;
    }

    .password-strength-bar.strength-weak {
        width: 33%;
        background: #dc3545;
    }

    .password-strength-bar.strength-medium {
        width: 66%;
        background: #ffc107;
    }

    .password-strength-bar.strength-strong {
        width: 100%;
        background: #28a745;
    }

    .password-requirements li {
        color: #999;
        font-size: 13px;
        margin: 5px 0;
    }

    .password-requirements li.valid {
        color: #28a745;
    }

    .password-requirements li i {
        font-size: 10px;
        margin-right: 5px;
    }
    </style>



    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="script.js"></script>

</body>
</html>