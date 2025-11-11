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
                            <a href="auth/forgot_password.php" class="forgot-link">Forgot Password?</a>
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

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="script.js"></script>

</body>
</html>